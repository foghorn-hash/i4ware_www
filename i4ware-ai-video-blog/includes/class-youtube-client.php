<?php
/**
 * YouTube Data API v3 OAuth 2.0 (youtube.upload) and idempotent Resumable Upload client.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_YouTube_Client {

	const OAUTH_AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
	const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
	const UPLOAD_ENDPOINT = 'https://www.googleapis.com/upload/youtube/v3/videos';
	const UPLOAD_SCOPE    = 'https://www.googleapis.com/auth/youtube.upload';
	const TOKEN_SLOT      = 'youtube_oauth_tokens';
	const STATE_TRANSIENT = 'i4ware_aivb_yt_oauth_state_';
	const CHUNK_SIZE      = 2097152; // 2 MB (strict multiple of 256 KB).

	/** @var I4ware_AIVB_Config */
	private $config;

	public function __construct( I4ware_AIVB_Config $config ) {
		$this->config = $config;
	}

	/**
	 * Whether a YouTube channel OAuth refresh/access token is connected.
	 *
	 * @return bool
	 */
	public function is_connected() {
		$tokens = $this->get_stored_tokens();
		return ! empty( $tokens['refresh_token'] ) || ! empty( $tokens['access_token'] );
	}

	/**
	 * Build Google OAuth 2.0 authorization URL for "Yhdistä YouTube-kanava".
	 *
	 * @return string|WP_Error
	 */
	public function get_authorization_url() {
		$client_id = trim( (string) $this->config->get( 'youtube_client_id' ) );
		if ( '' === $client_id ) {
			return new WP_Error( 'yt_client_id_missing', __( 'YouTube OAuth Client ID puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$state = wp_generate_password( 32, false, false );
		set_transient( self::STATE_TRANSIENT . get_current_user_id(), $state, 600 );

		$params = array(
			'client_id'             => $client_id,
			'redirect_uri'          => $this->config->get_youtube_redirect_uri(),
			'response_type'         => 'code',
			'scope'                 => self::UPLOAD_SCOPE,
			'access_type'           => 'offline',
			'prompt'                => 'consent',
			'include_granted_scopes' => 'true',
			'state'                 => $state,
		);

		return self::OAUTH_AUTH_URL . '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Handle OAuth 2.0 callback code exchange and store encrypted tokens.
	 *
	 * @param string $code
	 * @param string $state
	 * @return true|WP_Error
	 */
	public function handle_oauth_callback( $code, $state ) {
		$expected_state = get_transient( self::STATE_TRANSIENT . get_current_user_id() );
		delete_transient( self::STATE_TRANSIENT . get_current_user_id() );

		if ( ! is_string( $expected_state ) || '' === $expected_state || ! hash_equals( $expected_state, (string) $state ) ) {
			return new WP_Error( 'yt_oauth_invalid_state', __( 'YouTube OAuth -vahvistustila (state) ei täsmää. Yritä yhdistämistä uudelleen.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$client_id     = trim( (string) $this->config->get( 'youtube_client_id' ) );
		$client_secret = trim( (string) $this->config->get( 'youtube_client_secret' ) );
		if ( '' === $client_id || '' === $client_secret ) {
			return new WP_Error( 'yt_oauth_creds_missing', __( 'YouTube Client ID tai Client Secret puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 30,
				'body'    => array(
					'code'          => (string) $code,
					'client_id'     => $client_id,
					'client_secret' => $client_secret,
					'redirect_uri'  => $this->config->get_youtube_redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'yt_token_exchange_http', $this->config->redact_secrets( $response->get_error_message() ) );
		}

		$http_code = (int) wp_remote_retrieve_response_code( $response );
		$data      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $http_code < 200 || $http_code >= 300 || empty( $data['access_token'] ) ) {
			$err = isset( $data['error_description'] ) ? (string) $data['error_description'] : 'HTTP ' . $http_code;
			return new WP_Error( 'yt_token_exchange_failed', __( 'YouTube OAuth -tunnusten vaihto epäonnistui: ', I4WARE_AIVB_TEXT_DOMAIN ) . $this->config->redact_secrets( $err ) );
		}

		$existing = $this->get_stored_tokens();
		$tokens   = array(
			'access_token'  => (string) $data['access_token'],
			'refresh_token' => ! empty( $data['refresh_token'] ) ? (string) $data['refresh_token'] : (string) ( $existing['refresh_token'] ?? '' ),
			'expires_at'    => time() + max( 60, (int) ( $data['expires_in'] ?? 3600 ) - 120 ),
			'connected_at'  => current_time( 'mysql', true ),
		);

		$this->config->set_secret_blob( self::TOKEN_SLOT, wp_json_encode( $tokens ) );
		return true;
	}

	/**
	 * Disconnect stored YouTube OAuth tokens.
	 *
	 * @return void
	 */
	public function disconnect() {
		$this->config->set_secret_blob( self::TOKEN_SLOT, '' );
	}

	/**
	 * Initiate a resumable upload session and return the Google Location session URI.
	 *
	 * @param array<string, mixed> $job
	 * @param string               $file_path
	 * @return array{session_uri: string, total_bytes: int}|WP_Error
	 */
	public function initiate_resumable_upload( array $job, $file_path ) {
		if ( ! I4ware_AIVB_Storage::file_is_readable( $file_path ) ) {
			return new WP_Error( 'yt_file_missing', __( 'Ladattavaa MP4-tiedostoa ei löydy levyltä.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$total_bytes = (int) filesize( $file_path );
		if ( $total_bytes <= 0 ) {
			return new WP_Error( 'yt_file_empty', __( 'Ladattava MP4-tiedosto on tyhjä.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		if ( ! empty( $job['is_simulated'] ) || $this->config->is_simulation_mode() ) {
			return array(
				'session_uri' => 'https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&upload_id=sim_' . (int) $job['id'],
				'total_bytes' => $total_bytes,
			);
		}

		$access_token = $this->get_valid_access_token();
		if ( is_wp_error( $access_token ) ) {
			return $access_token;
		}

		$script   = is_array( $job['script'] ) ? $job['script'] : array();
		$yt_meta  = isset( $script['youtube'] ) && is_array( $script['youtube'] ) ? $script['youtube'] : array();
		$privacy  = in_array( $job['youtube_privacy'] ?? 'private', array( 'private', 'unlisted', 'public' ), true )
			? (string) $job['youtube_privacy']
			: 'private';
		$lang     = (string) ( $job['language'] ?? 'fi' );
		$metadata = array(
			'snippet' => array(
				'title'                => mb_substr( (string) ( $yt_meta['title'] ?? $job['product_name'] ), 0, 100 ),
				'description'          => mb_substr( (string) ( $yt_meta['description'] ?? '' ), 0, 5000 ),
				'tags'                 => isset( $yt_meta['tags'] ) && is_array( $yt_meta['tags'] ) ? array_values( $yt_meta['tags'] ) : array(),
				'categoryId'           => '28', // Science & Technology.
				'defaultLanguage'      => $lang,
				'defaultAudioLanguage' => $lang,
			),
			'status'  => array(
				'privacyStatus'           => $privacy,
				'selfDeclaredMadeForKids' => false,
			),
		);

		$url      = self::UPLOAD_ENDPOINT . '?uploadType=resumable&part=snippet,status';
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 45,
				'headers' => array(
					'Authorization'           => 'Bearer ' . $access_token,
					'Content-Type'            => 'application/json; charset=UTF-8',
					'X-Upload-Content-Length' => (string) $total_bytes,
					'X-Upload-Content-Type'   => 'video/mp4',
				),
				'body'    => wp_json_encode( $metadata ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'yt_init_http_error', $this->config->redact_secrets( $response->get_error_message() ), array( 'transient' => true ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			$body      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			$err_msg   = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
			$transient = in_array( $code, array( 429, 500, 502, 503, 504 ), true );
			return new WP_Error(
				'yt_init_failed',
				sprintf( __( 'YouTube-latausistunnon aloitus epäonnistui (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ), $code, $this->config->redact_secrets( $err_msg ) ),
				array( 'transient' => $transient )
			);
		}

		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( is_array( $location ) ) {
			$location = reset( $location );
		}
		$location = trim( (string) $location );

		if ( '' === $location ) {
			return new WP_Error( 'yt_missing_location', __( 'YouTube ei palauttanut jatkettavan latauksen Location-osoitetta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return array(
			'session_uri' => $location,
			'total_bytes' => $total_bytes,
		);
	}

	/**
	 * Upload the next chunk (or query 308 resume offset first) for an existing resumable upload session.
	 *
	 * @param array<string, mixed> $job
	 * @param string               $session_uri
	 * @param string               $file_path
	 * @param int                  $offset
	 * @return array{completed: bool, bytes_uploaded: int, video_id?: string, video_url?: string, actual_privacy?: string}|WP_Error
	 */
	public function upload_next_chunk( array $job, $session_uri, $file_path, $offset = 0 ) {
		if ( ! I4ware_AIVB_Storage::file_is_readable( $file_path ) ) {
			return new WP_Error( 'yt_file_missing', __( 'Ladattavaa MP4-tiedostoa ei löydy levyltä.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$total_bytes = (int) filesize( $file_path );

		if ( ! empty( $job['is_simulated'] ) || $this->config->is_simulation_mode() ) {
			$video_id = 'simYT' . substr( hash( 'sha256', 'i4ware_aivb_job_' . (int) $job['id'] ), 0, 6 );
			$privacy  = in_array( $job['youtube_privacy'] ?? 'private', array( 'private', 'unlisted', 'public' ), true )
				? (string) $job['youtube_privacy']
				: 'private';
			return array(
				'completed'      => true,
				'bytes_uploaded' => $total_bytes,
				'video_id'       => $video_id,
				'video_url'      => 'https://www.youtube.com/watch?v=' . $video_id,
				'actual_privacy' => $privacy,
			);
		}

		$access_token = $this->get_valid_access_token();
		if ( is_wp_error( $access_token ) ) {
			return $access_token;
		}

		// When resuming an existing session after a pause/retry, query Google's exact received byte offset first.
		if ( $offset > 0 || ! empty( $job['retry_count'] ) ) {
			$probe = $this->query_upload_status( $session_uri, $total_bytes, $access_token );
			if ( is_wp_error( $probe ) ) {
				return $probe;
			}
			if ( ! empty( $probe['completed'] ) ) {
				return $probe;
			}
			$offset = (int) $probe['bytes_uploaded'];
		}

		$fp = fopen( $file_path, 'rb' );
		if ( false === $fp ) {
			return new WP_Error( 'yt_file_open_failed', __( 'MP4-tiedoston avaaminen latausta varten epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		fseek( $fp, $offset );
		$chunk_len = min( self::CHUNK_SIZE, max( 0, $total_bytes - $offset ) );
		$chunk     = $chunk_len > 0 ? fread( $fp, $chunk_len ) : '';
		fclose( $fp );

		if ( false === $chunk || strlen( $chunk ) !== $chunk_len ) {
			return new WP_Error( 'yt_chunk_read_failed', __( 'MP4-tiedoston osaluku epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$end_byte = $offset + $chunk_len - 1;

		$response = wp_remote_request(
			$session_uri,
			array(
				'method'  => 'PUT',
				'timeout' => 120,
				'headers' => array(
					'Authorization'  => 'Bearer ' . $access_token,
					'Content-Type'   => 'video/mp4',
					'Content-Length' => (string) $chunk_len,
					'Content-Range'  => sprintf( 'bytes %d-%d/%d', $offset, $end_byte, $total_bytes ),
				),
				'body'    => $chunk,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'yt_chunk_http_error', $this->config->redact_secrets( $response->get_error_message() ), array( 'transient' => true ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		// 308 Resume Incomplete -> parse Range header and advance.
		if ( 308 === $code ) {
			$next_offset = $this->parse_range_next_offset( wp_remote_retrieve_header( $response, 'range' ), $end_byte + 1 );
			return array(
				'completed'      => false,
				'bytes_uploaded' => $next_offset,
			);
		}

		// 200 OK or 201 Created -> upload finished!
		if ( 200 === $code || 201 === $code ) {
			return $this->parse_completed_video_response( (string) wp_remote_retrieve_body( $response ), $total_bytes );
		}

		$body      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$err_msg   = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
		$transient = in_array( $code, array( 429, 500, 502, 503, 504 ), true );

		return new WP_Error(
			'yt_chunk_upload_failed',
			sprintf( __( 'YouTube-lataus epäonnistui (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ), $code, $this->config->redact_secrets( $err_msg ) ),
			array(
				'transient'       => $transient,
				'session_expired' => in_array( $code, array( 404, 410 ), true ),
			)
		);
	}

	/**
	 * Send empty PUT with Content-Range: bytes * / {total} to determine exact server byte offset.
	 *
	 * @param string $session_uri
	 * @param int    $total_bytes
	 * @param string $access_token
	 * @return array<string, mixed>|WP_Error
	 */
	private function query_upload_status( $session_uri, $total_bytes, $access_token ) {
		$response = wp_remote_request(
			$session_uri,
			array(
				'method'  => 'PUT',
				'timeout' => 30,
				'headers' => array(
					'Authorization'  => 'Bearer ' . $access_token,
					'Content-Length' => '0',
					'Content-Range'  => 'bytes */' . $total_bytes,
				),
				'body'    => '',
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'yt_status_http_error', $this->config->redact_secrets( $response->get_error_message() ), array( 'transient' => true ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code || 201 === $code ) {
			return $this->parse_completed_video_response( (string) wp_remote_retrieve_body( $response ), $total_bytes );
		}
		if ( 308 === $code ) {
			$range       = wp_remote_retrieve_header( $response, 'range' );
			$next_offset = $this->parse_range_next_offset( $range, 0 );
			return array(
				'completed'      => false,
				'bytes_uploaded' => $next_offset,
			);
		}

		return new WP_Error(
			'yt_status_query_failed',
			sprintf( __( 'YouTube-latausistunnon tilakysely palautti virheen (HTTP %d).', I4WARE_AIVB_TEXT_DOMAIN ), $code ),
			array(
				'transient'       => in_array( $code, array( 429, 500, 502, 503, 504 ), true ),
				'session_expired' => in_array( $code, array( 404, 410 ), true ),
			)
		);
	}

	/**
	 * Parse final YouTube Videos:insert JSON response.
	 *
	 * @param string $raw_body
	 * @param int    $total_bytes
	 * @return array<string, mixed>|WP_Error
	 */
	private function parse_completed_video_response( $raw_body, $total_bytes ) {
		$data     = json_decode( $raw_body, true );
		$video_id = isset( $data['id'] ) ? sanitize_text_field( (string) $data['id'] ) : '';
		if ( '' === $video_id ) {
			return new WP_Error( 'yt_missing_video_id', __( 'YouTube-lataus valmistui, mutta videotunnus puuttui vastauksesta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$actual_privacy = isset( $data['status']['privacyStatus'] )
			? sanitize_key( (string) $data['status']['privacyStatus'] )
			: 'private';

		return array(
			'completed'      => true,
			'bytes_uploaded' => $total_bytes,
			'video_id'       => $video_id,
			'video_url'      => 'https://www.youtube.com/watch?v=' . $video_id,
			'actual_privacy' => $actual_privacy,
		);
	}

	/**
	 * Refresh OAuth 2.0 access token automatically when expired.
	 *
	 * @return string|WP_Error
	 */
	private function get_valid_access_token() {
		$tokens = $this->get_stored_tokens();
		if ( empty( $tokens ) ) {
			return new WP_Error( 'yt_not_connected', __( 'YouTube-kanavaa ei ole yhdistetty. Yhdistä kanava asetuksissa.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		if ( ! empty( $tokens['access_token'] ) && ! empty( $tokens['expires_at'] ) && time() < (int) $tokens['expires_at'] ) {
			return (string) $tokens['access_token'];
		}

		if ( empty( $tokens['refresh_token'] ) ) {
			return new WP_Error( 'yt_refresh_missing', __( 'YouTube OAuth refresh token puuttuu. Yhdistä YouTube-kanava uudelleen asetuksissa.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$client_id     = trim( (string) $this->config->get( 'youtube_client_id' ) );
		$client_secret = trim( (string) $this->config->get( 'youtube_client_secret' ) );

		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 30,
				'body'    => array(
					'client_id'     => $client_id,
					'client_secret' => $client_secret,
					'refresh_token' => (string) $tokens['refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'yt_refresh_http', $this->config->redact_secrets( $response->get_error_message() ), array( 'transient' => true ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || empty( $data['access_token'] ) ) {
			$err = isset( $data['error_description'] ) ? (string) $data['error_description'] : 'HTTP ' . $code;
			return new WP_Error( 'yt_refresh_failed', __( 'YouTube-istunnon uusiminen epäonnistui: ', I4WARE_AIVB_TEXT_DOMAIN ) . $this->config->redact_secrets( $err ) );
		}

		$tokens['access_token'] = (string) $data['access_token'];
		$tokens['expires_at']   = time() + max( 60, (int) ( $data['expires_in'] ?? 3600 ) - 120 );
		$this->config->set_secret_blob( self::TOKEN_SLOT, wp_json_encode( $tokens ) );

		return $tokens['access_token'];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function get_stored_tokens() {
		$raw = $this->config->get_secret_blob( self::TOKEN_SLOT );
		if ( '' === $raw ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	private function parse_range_next_offset( $range_header, $fallback ) {
		if ( is_array( $range_header ) ) {
			$range_header = reset( $range_header );
		}
		if ( is_string( $range_header ) && preg_match( '/bytes=\d+-(\d+)/', $range_header, $m ) ) {
			return ( (int) $m[1] ) + 1;
		}
		return (int) $fallback;
	}
}
