<?php
/**
 * Google Cloud Vertex AI Veo 3.1 client (Service Account RS256 JWT auth, predictLongRunning, fetchPredictOperation).
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Veo_Client {

	const TOKEN_TRANSIENT = 'i4ware_aivb_gcp_access_token';
	const CLOUD_SCOPE     = 'https://www.googleapis.com/auth/cloud-platform';

	/** @var I4ware_AIVB_Config */
	private $config;

	/** @var I4ware_AIVB_Storage */
	private $storage;

	public function __construct( I4ware_AIVB_Config $config, I4ware_AIVB_Storage $storage ) {
		$this->config  = $config;
		$this->storage = $storage;
	}

	/**
	 * Start a Veo 3.1 long-running generation operation for a single 8s 16:9 1080p clip.
	 *
	 * @param array<string, mixed>      $job
	 * @param array<string, mixed>      $clip_script
	 * @param array{path:string,mime_type:string}|null $source_image
	 * @return array{operation_name: string}|WP_Error
	 */
	public function start_clip_generation( array $job, array $clip_script, $source_image = null ) {
		$clip_index = (int) ( $clip_script['clip_index'] ?? 1 );

		if ( ! empty( $job['is_simulated'] ) || $this->config->is_simulation_mode() ) {
			return array(
				'operation_name' => sprintf(
					'projects/simulated-project/locations/us-central1/publishers/google/models/veo-3.1-generate-001/operations/sim-job-%d-clip-%d',
					(int) $job['id'],
					$clip_index
				),
			);
		}

		$project  = trim( (string) $this->config->get( 'gcp_project_id' ) );
		$location = trim( (string) $this->config->get( 'gcp_location' ) ) ?: 'us-central1';
		$model    = trim( (string) $this->config->get( 'veo_model' ) ) ?: 'veo-3.1-generate-001';

		if ( '' === $project ) {
			return new WP_Error( 'gcp_project_missing', __( 'Google Cloud -projektitunnus (Project ID) puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$prompt = trim( (string) ( $clip_script['veo_prompt_en'] ?? '' ) );
		if ( ! empty( $clip_script['voiceover_text'] ) ) {
			$prompt .= "\nSpoken narration (" . strtoupper( (string) $job['language'] ) . '): "' . trim( (string) $clip_script['voiceover_text'] ) . '"';
		}

		$instance = array(
			'prompt' => $prompt,
		);

		// Attach optional source image using Vertex AI Veo's bytesBase64Encoded + mimeType schema.
		if ( is_array( $source_image ) && ! empty( $source_image['path'] ) && I4ware_AIVB_Storage::file_is_readable( $source_image['path'] ) ) {
			$img_bytes = file_get_contents( $source_image['path'] );
			if ( false !== $img_bytes && '' !== $img_bytes ) {
				$instance['image'] = array(
					'bytesBase64Encoded' => base64_encode( $img_bytes ),
					'mimeType'           => (string) ( $source_image['mime_type'] ?: 'image/png' ),
				);
			}
		}

		$parameters = array(
			'sampleCount'     => 1,
			'aspectRatio'     => '16:9',
			'resolution'      => '1080p',
			'durationSeconds' => 8,
			'generateAudio'   => true,
		);

		$storage_uri = trim( (string) $this->config->get( 'gcs_storage_uri' ) );
		if ( '' !== $storage_uri && 0 === strpos( $storage_uri, 'gs://' ) ) {
			$parameters['storageUri'] = trailingslashit( $storage_uri ) . 'job-' . (int) $job['id'] . '/clip-' . $clip_index . '/';
		}

		$endpoint = sprintf(
			'https://%s-aiplatform.googleapis.com/v1/projects/%s/locations/%s/publishers/google/models/%s:predictLongRunning',
			rawurlencode( $location ),
			rawurlencode( $project ),
			rawurlencode( $location ),
			rawurlencode( $model )
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'instances'  => array( $instance ),
						'parameters' => $parameters,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			// Network/timeout on a paid creation call is ambiguous — Google Cloud may have started the job.
			return new WP_Error(
				'veo_paid_request_uncertain',
				sprintf(
					/* translators: %s: transport error */
					__( 'Maksullisen Veo-pyynnön tila jäi epäselväksi verkkovirheen vuoksi: %s. Vahvista ylläpidossa ennen uutta yritystä.', I4WARE_AIVB_TEXT_DOMAIN ),
					$this->config->redact_secrets( $response->get_error_message() )
				),
				array(
					'transient' => false,
					'uncertain' => true,
				)
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code >= 500 ) {
			// Server 5xx on creation could be uncertain; pause for admin confirmation instead of blind re-bill.
			$msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error(
				'veo_paid_server_uncertain',
				sprintf(
					/* translators: 1: HTTP code, 2: error message */
					__( 'Google Cloud Veo palautti palvelinvirheen (%1$d): %2$s. Tila vaatii ylläpitäjän tarkistuksen ennen uutta pyyntöä.', I4WARE_AIVB_TEXT_DOMAIN ),
					$code,
					$this->config->redact_secrets( $msg )
				),
				array(
					'transient' => false,
					'uncertain' => true,
				)
			);
		}

		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error(
				'veo_start_failed',
				sprintf(
					/* translators: 1: HTTP code, 2: error message */
					__( 'Veo 3.1 -generoinnin käynnistys epäonnistui (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ),
					$code,
					$this->config->redact_secrets( $msg )
				),
				array(
					'transient' => ( 429 === $code ),
					'uncertain' => false,
				)
			);
		}

		$op_name = isset( $data['name'] ) ? trim( (string) $data['name'] ) : '';
		if ( '' === $op_name ) {
			return new WP_Error(
				'veo_missing_operation_name',
				__( 'Google Cloud Veo ei palauttanut operaatiotunnusta. Tarkista tila Google Cloud Consolesta ennen uutta pyyntöä.', I4WARE_AIVB_TEXT_DOMAIN ),
				array(
					'transient' => false,
					'uncertain' => true,
				)
			);
		}

		return array( 'operation_name' => $op_name );
	}

	/**
	 * Poll a Veo 3.1 long-running operation using :fetchPredictOperation and save MP4 when done.
	 *
	 * @param array<string, mixed> $job
	 * @param string               $operation_name
	 * @param int                  $clip_index
	 * @return array{done: bool, clip_path?: string}|WP_Error
	 */
	public function poll_operation( array $job, $operation_name, $clip_index ) {
		if ( ! empty( $job['is_simulated'] ) || $this->config->is_simulation_mode() ) {
			return $this->simulate_poll_result( $job, $clip_index );
		}

		$project  = trim( (string) $this->config->get( 'gcp_project_id' ) );
		$location = trim( (string) $this->config->get( 'gcp_location' ) ) ?: 'us-central1';
		$model    = trim( (string) $this->config->get( 'veo_model' ) ) ?: 'veo-3.1-generate-001';

		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$endpoint = sprintf(
			'https://%s-aiplatform.googleapis.com/v1/projects/%s/locations/%s/publishers/google/models/%s:fetchPredictOperation',
			rawurlencode( $location ),
			rawurlencode( $project ),
			rawurlencode( $location ),
			rawurlencode( $model )
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 90,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'operationName' => (string) $operation_name,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'veo_poll_http_error',
				$this->config->redact_secrets( $response->get_error_message() ),
				array( 'transient' => true )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$msg       = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			$transient = in_array( $code, array( 429, 500, 502, 503, 504 ), true );
			return new WP_Error(
				'veo_poll_api_error',
				sprintf(
					/* translators: 1: HTTP code, 2: error message */
					__( 'Veo-operaation tilakysely epäonnistui (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ),
					$code,
					$this->config->redact_secrets( $msg )
				),
				array( 'transient' => $transient )
			);
		}

		if ( empty( $data['done'] ) ) {
			return array( 'done' => false );
		}

		if ( ! empty( $data['error'] ) ) {
			$err_msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : __( 'Tuntematon Veo-virhe.', I4WARE_AIVB_TEXT_DOMAIN );
			return new WP_Error( 'veo_operation_failed', $this->config->redact_secrets( $err_msg ), array( 'transient' => false ) );
		}

		$job_dir = $this->storage->ensure_job_dir( (int) $job['id'] );
		if ( is_wp_error( $job_dir ) ) {
			return $job_dir;
		}
		$dest_path = $job_dir . DIRECTORY_SEPARATOR . 'clip-' . absint( $clip_index ) . '.mp4';

		$video_entry = $this->extract_video_entry( $data );
		if ( ! is_array( $video_entry ) ) {
			return new WP_Error( 'veo_no_video_returned', __( 'Veo-operaatio valmistui, mutta vastaus ei sisältänyt videotiedostoa (mahdollinen turvallisuussuodatus).', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		if ( ! empty( $video_entry['bytesBase64Encoded'] ) ) {
			$binary = base64_decode( (string) $video_entry['bytesBase64Encoded'], true );
			if ( false === $binary || '' === $binary ) {
				return new WP_Error( 'veo_decode_failed', __( 'Veo-videon Base64-purku epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
			}
			if ( false === file_put_contents( $dest_path, $binary ) ) {
				return new WP_Error( 'veo_write_failed', __( 'Veo-videoklipin tallennus levylle epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
			}
			return array(
				'done'      => true,
				'clip_path' => $dest_path,
			);
		}

		$gcs_uri = (string) ( $video_entry['gcsUri'] ?? ( $video_entry['uri'] ?? '' ) );
		if ( '' !== $gcs_uri && 0 === strpos( $gcs_uri, 'gs://' ) ) {
			$dl = $this->download_gcs_object( $gcs_uri, $dest_path, $token );
			if ( is_wp_error( $dl ) ) {
				return $dl;
			}
			return array(
				'done'      => true,
				'clip_path' => $dest_path,
			);
		}

		return new WP_Error( 'veo_unknown_output', __( 'Veo-vastauksen videomuotoa ei tunnistettu.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	/**
	 * Exchange Google Cloud Service Account RS256 JWT for an OAuth2 Bearer access token.
	 *
	 * @return string|WP_Error
	 */
	public function get_access_token() {
		$cached_enc = get_transient( self::TOKEN_TRANSIENT );
		if ( is_string( $cached_enc ) && '' !== $cached_enc ) {
			$cached = $this->config->decrypt( $cached_enc );
			if ( '' !== $cached ) {
				return $cached;
			}
		}

		$sa = $this->config->get_gcp_service_account();
		if ( is_wp_error( $sa ) ) {
			return $sa;
		}

		if ( ! function_exists( 'openssl_sign' ) ) {
			return new WP_Error( 'openssl_missing', __( 'PHP OpenSSL -laajennus vaaditaan Google Cloud -tunnistautumiseen.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$token_uri = ! empty( $sa['token_uri'] ) ? (string) $sa['token_uri'] : 'https://oauth2.googleapis.com/token';
		$now       = time();

		$header    = $this->base64url_encode( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$claim_set = $this->base64url_encode(
			wp_json_encode(
				array(
					'iss'   => (string) $sa['client_email'],
					'scope' => self::CLOUD_SCOPE,
					'aud'   => $token_uri,
					'iat'   => $now,
					'exp'   => $now + 3600,
				)
			)
		);

		$signing_input = $header . '.' . $claim_set;
		$signature     = '';
		$signed        = openssl_sign( $signing_input, $signature, (string) $sa['private_key'], OPENSSL_ALGO_SHA256 );
		if ( ! $signed ) {
			return new WP_Error( 'gcp_jwt_sign_failed', __( 'Google Cloud Service Account JWT -allekirjoitus epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$jwt = $signing_input . '.' . $this->base64url_encode( $signature );

		$response = wp_remote_post(
			$token_uri,
			array(
				'timeout' => 30,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $jwt,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'gcp_token_http_error',
				$this->config->redact_secrets( $response->get_error_message() ),
				array( 'transient' => true )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || empty( $data['access_token'] ) ) {
			$msg = isset( $data['error_description'] ) ? (string) $data['error_description'] : 'HTTP ' . $code;
			return new WP_Error( 'gcp_token_failed', __( 'Google Cloud OAuth2 -tunnistautuminen epäonnistui: ', I4WARE_AIVB_TEXT_DOMAIN ) . $this->config->redact_secrets( $msg ) );
		}

		$access_token = (string) $data['access_token'];
		$ttl          = max( 60, (int) ( $data['expires_in'] ?? 3600 ) - 180 );
		set_transient( self::TOKEN_TRANSIENT, $this->config->encrypt( $access_token ), $ttl );

		return $access_token;
	}

	/**
	 * Extract video entry from Vertex AI fetchPredictOperation response.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>|null
	 */
	private function extract_video_entry( array $data ) {
		if ( ! empty( $data['response']['videos'][0] ) && is_array( $data['response']['videos'][0] ) ) {
			return $data['response']['videos'][0];
		}
		if ( ! empty( $data['response']['predictions'][0] ) && is_array( $data['response']['predictions'][0] ) ) {
			return $data['response']['predictions'][0];
		}
		return null;
	}

	/**
	 * Download a gs://bucket/object MP4 via Cloud Storage JSON API.
	 *
	 * @param string $gcs_uri
	 * @param string $dest_path
	 * @param string $access_token
	 * @return true|WP_Error
	 */
	private function download_gcs_object( $gcs_uri, $dest_path, $access_token ) {
		if ( ! preg_match( '#^gs://([^/]+)/(.+)$#', $gcs_uri, $m ) ) {
			return new WP_Error( 'gcs_uri_invalid', __( 'Virheellinen Google Cloud Storage -osoite.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}
		$bucket = rawurlencode( $m[1] );
		$object = rawurlencode( $m[2] );
		$url    = sprintf( 'https://storage.googleapis.com/storage/v1/b/%s/o/%s?alt=media', $bucket, $object );

		$response = wp_remote_get(
			$url,
			array(
				'timeout'  => 180,
				'stream'   => true,
				'filename' => $dest_path,
				'headers'  => array(
					'Authorization' => 'Bearer ' . $access_token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'gcs_download_failed', $this->config->redact_secrets( $response->get_error_message() ), array( 'transient' => true ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 || ! is_file( $dest_path ) || 0 === (int) filesize( $dest_path ) ) {
			@unlink( $dest_path );
			return new WP_Error( 'gcs_download_http', sprintf( __( 'GCS-videon lataus epäonnistui (HTTP %d).', I4WARE_AIVB_TEXT_DOMAIN ), $code ), array( 'transient' => ( $code >= 500 || 429 === $code ) ) );
		}

		return true;
	}

	/**
	 * Produce a simulated MP4 clip locally without calling Google Cloud.
	 *
	 * @param array<string, mixed> $job
	 * @param int                  $clip_index
	 * @return array{done: bool, clip_path: string}|WP_Error
	 */
	private function simulate_poll_result( array $job, $clip_index ) {
		$job_dir = $this->storage->ensure_job_dir( (int) $job['id'] );
		if ( is_wp_error( $job_dir ) ) {
			return $job_dir;
		}
		$dest_path = $job_dir . DIRECTORY_SEPARATOR . 'clip-' . absint( $clip_index ) . '.mp4';

		// If real FFmpeg exists locally, synthesize a tiny genuine 1920x1080 MP4 with audio for realistic preview.
		$ffmpeg_bin = trim( (string) $this->config->get( 'ffmpeg_binary' ) ) ?: 'ffmpeg';
		if ( function_exists( 'exec' ) ) {
			$cmd = escapeshellcmd( $ffmpeg_bin )
				. ' -y -f lavfi -i color=c=0x0b1220:s=1920x1080:r=24:d=2'
				. ' -f lavfi -i sine=frequency=' . ( 330 + ( 55 * absint( $clip_index ) ) ) . ':duration=2'
				. ' -c:v libx264 -pix_fmt yuv420p -c:a aac -shortest -movflags +faststart '
				. escapeshellarg( $dest_path ) . ' 2>&1';
			$out = array();
			$ret = 1;
			@exec( $cmd, $out, $ret );
			if ( 0 === $ret && is_file( $dest_path ) && filesize( $dest_path ) > 0 ) {
				return array(
					'done'      => true,
					'clip_path' => $dest_path,
				);
			}
		}

		// Fallback simulated MP4 container header when FFmpeg is absent on local dev machine.
		$ftyp = pack( 'N', 20 ) . 'ftypisom' . pack( 'N', 512 ) . 'isom';
		$mdat = pack( 'N', 64 ) . 'mdat' . str_repeat( "\0", 56 );
		if ( false === file_put_contents( $dest_path, $ftyp . $mdat ) ) {
			return new WP_Error( 'sim_clip_write_failed', __( 'Simuloidun MP4-klipin kirjoitus epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return array(
			'done'      => true,
			'clip_path' => $dest_path,
		);
	}

	private function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( (string) $data ), '+/', '-_' ), '=' );
	}
}
