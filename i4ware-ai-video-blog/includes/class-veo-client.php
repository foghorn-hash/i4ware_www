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

	const TOKEN_TRANSIENT  = 'i4ware_aivb_gcp_access_token';
	const CLOUD_SCOPE      = 'https://www.googleapis.com/auth/cloud-platform';
	const GEMINI_API_BASE  = 'https://generativelanguage.googleapis.com/v1beta';

	/** @var I4ware_AIVB_Config */
	private $config;

	/** @var I4ware_AIVB_Storage */
	private $storage;

	public function __construct( I4ware_AIVB_Config $config, I4ware_AIVB_Storage $storage ) {
		$this->config  = $config;
		$this->storage = $storage;
	}

	/**
	 * Clear cached Google Cloud OAuth2 access token (call after changing SA or IAM settings).
	 */
	public static function clear_token_cache() {
		delete_transient( self::TOKEN_TRANSIENT );
	}

	/**
	 * Build Vertex AI API host (supports both regional endpoints like us-central1 and global).
	 *
	 * @param string $location
	 * @return string
	 */
	private function build_vertex_host( $location ) {
		$loc = strtolower( trim( (string) $location ) );
		if ( '' === $loc || 'global' === $loc ) {
			return 'aiplatform.googleapis.com';
		}
		return rawurlencode( $loc ) . '-aiplatform.googleapis.com';
	}

	/**
	 * Resolve effective GCP Project ID (uses setting or falls back to Service Account JSON project_id).
	 *
	 * @param array<string, mixed>|WP_Error|null $sa
	 * @return string
	 */
	private function resolve_vertex_project( $sa = null ) {
		$configured = trim( (string) $this->config->get( 'gcp_project_id' ) );
		if ( '' !== $configured ) {
			return $configured;
		}
		if ( is_array( $sa ) && ! empty( $sa['project_id'] ) ) {
			return trim( (string) $sa['project_id'] );
		}
		return '';
	}

	/**
	 * Zero-cost preflight check for Veo 3.1 credentials & Vertex AI IAM permission (aiplatform.endpoints.predict).
	 * Never initiates a paid video generation.
	 *
	 * @return array{ok:bool, provider:string, message:string, details:array<string,string>}
	 */
	public function test_connection() {
		$provider = trim( (string) $this->config->get( 'veo_provider' ) ) ?: 'vertex_ai';
		$model    = trim( (string) $this->config->get( 'veo_model' ) ) ?: 'veo-3.1-generate-001';
		$details  = array(
			'provider' => $provider,
			'model'    => $model,
		);

		if ( 'gemini_api' === $provider ) {
			$api_key = trim( (string) $this->config->get( 'gemini_api_key' ) );
			if ( '' === $api_key ) {
				return array(
					'ok'       => false,
					'provider' => 'gemini_api',
					'message'  => __( 'Gemini API -avain puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ),
					'details'  => $details,
				);
			}
			$url  = self::GEMINI_API_BASE . '/models/' . rawurlencode( $model );
			$resp = wp_remote_get(
				$url,
				array(
					'timeout' => 20,
					'headers' => array( 'x-goog-api-key' => $api_key ),
				)
			);
			if ( is_wp_error( $resp ) ) {
				return array(
					'ok'       => false,
					'provider' => 'gemini_api',
					'message'  => $this->config->redact_secrets( $resp->get_error_message() ),
					'details'  => $details,
				);
			}
			$code = (int) wp_remote_retrieve_response_code( $resp );
			$body = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
			if ( $code >= 200 && $code < 300 ) {
				return array(
					'ok'       => true,
					'provider' => 'gemini_api',
					'message'  => sprintf( __( 'Gemini Developer API OK: malli %s löytyi ja avain toimii.', I4WARE_AIVB_TEXT_DOMAIN ), $model ),
					'details'  => $details,
				);
			}
			$err = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
			return array(
				'ok'       => false,
				'provider' => 'gemini_api',
				'message'  => sprintf( __( 'Gemini Developer API palautti virheen (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ), $code, $this->config->redact_secrets( $err ) ),
				'details'  => $details,
			);
		}

		// Vertex AI diagnostics.
		$sa = $this->config->get_gcp_service_account();
		if ( is_wp_error( $sa ) ) {
			return array(
				'ok'       => false,
				'provider' => 'vertex_ai',
				'message'  => $sa->get_error_message(),
				'details'  => $details,
			);
		}

		$sa_email   = (string) ( $sa['client_email'] ?? '' );
		$sa_project = (string) ( $sa['project_id'] ?? '' );
		$project    = $this->resolve_vertex_project( $sa );
		$location   = trim( (string) $this->config->get( 'gcp_location' ) ) ?: 'us-central1';

		$details['client_email'] = $sa_email;
		$details['sa_project']   = $sa_project;
		$details['project_id']   = $project;
		$details['location']     = $location;

		if ( '' === $project ) {
			return array(
				'ok'       => false,
				'provider' => 'vertex_ai',
				'message'  => __( 'Google Cloud Project ID puuttuu asetuksista eikä sitä löytynyt Service Account JSON:sta.', I4WARE_AIVB_TEXT_DOMAIN ),
				'details'  => $details,
			);
		}

		self::clear_token_cache();
		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return array(
				'ok'       => false,
				'provider' => 'vertex_ai',
				'message'  => $token->get_error_message(),
				'details'  => $details,
			);
		}

		// Free IAM permission check via Cloud Resource Manager API.
		$iam_resp = wp_remote_post(
			'https://cloudresourcemanager.googleapis.com/v1/projects/' . rawurlencode( $project ) . ':testIamPermissions',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'permissions' => array( 'aiplatform.endpoints.predict' ),
					)
				),
			)
		);

		$mismatch_note = '';
		if ( '' !== $sa_project && $sa_project !== $project ) {
			$mismatch_note = sprintf(
				' ' . __( 'HUOM: Asetettu Project ID (%1$s) eroaa Service Account JSON:n projektista (%2$s). Käytä mieluiten projektitunnusta %2$s tai myönnä oikeus projektille %1$s.', I4WARE_AIVB_TEXT_DOMAIN ),
				$project,
				$sa_project
			);
		}

		if ( ! is_wp_error( $iam_resp ) ) {
			$iam_code = (int) wp_remote_retrieve_response_code( $iam_resp );
			$iam_data = json_decode( (string) wp_remote_retrieve_body( $iam_resp ), true );
			if ( $iam_code >= 200 && $iam_code < 300 ) {
				$granted = isset( $iam_data['permissions'] ) && is_array( $iam_data['permissions'] ) ? $iam_data['permissions'] : array();
				if ( in_array( 'aiplatform.endpoints.predict', $granted, true ) ) {
					return array(
						'ok'       => true,
						'provider' => 'vertex_ai',
						'message'  => sprintf(
							__( 'Vertex AI IAM OK! Service Accountilla (%1$s) on oikeus aiplatform.endpoints.predict projektissa %2$s (%3$s).', I4WARE_AIVB_TEXT_DOMAIN ),
							$sa_email,
							$project,
							$location
						) . $mismatch_note,
						'details'  => $details,
					);
				}

				// If configured project lacks permission and SA belongs to a different project, check SA's own project too.
				if ( '' !== $sa_project && $sa_project !== $project ) {
					$sa_iam_resp = wp_remote_post(
						'https://cloudresourcemanager.googleapis.com/v1/projects/' . rawurlencode( $sa_project ) . ':testIamPermissions',
						array(
							'timeout' => 20,
							'headers' => array(
								'Authorization' => 'Bearer ' . $token,
								'Content-Type'  => 'application/json',
							),
							'body'    => wp_json_encode(
								array(
									'permissions' => array( 'aiplatform.endpoints.predict' ),
								)
							),
						)
					);
					if ( ! is_wp_error( $sa_iam_resp ) && (int) wp_remote_retrieve_response_code( $sa_iam_resp ) >= 200 && (int) wp_remote_retrieve_response_code( $sa_iam_resp ) < 300 ) {
						$sa_iam_data = json_decode( (string) wp_remote_retrieve_body( $sa_iam_resp ), true );
						$sa_granted  = isset( $sa_iam_data['permissions'] ) && is_array( $sa_iam_data['permissions'] ) ? $sa_iam_data['permissions'] : array();
						if ( in_array( 'aiplatform.endpoints.predict', $sa_granted, true ) ) {
							return array(
								'ok'       => true,
								'provider' => 'vertex_ai',
								'message'  => sprintf(
									__( 'Service Accountin oman projektin (%1$s) IAM-oikeudet ovat KUNNOSSA! Vaihda asetuksissa "Google Cloud Project ID" -kenttään %1$s (tai jätä kenttä tyhjäksi) nykyisen %2$s sijaan.', I4WARE_AIVB_TEXT_DOMAIN ),
									$sa_project,
									$project
								),
								'details'  => $details,
							);
						}
					}
				}

				return array(
					'ok'       => false,
					'provider' => 'vertex_ai',
					'message'  => sprintf(
						__( 'Oikeus aiplatform.endpoints.predict PUUTTUU! Lisää Google Cloud IAM -hallinnassa tilille %1$s rooli "Vertex AI User" (roles/aiplatform.user) projektissa %2$s.', I4WARE_AIVB_TEXT_DOMAIN ),
						$sa_email,
						'' !== $sa_project ? $sa_project : $project
					) . $mismatch_note,
					'details'  => $details,
				);
			}
		}

		return array(
			'ok'       => true,
			'provider' => 'vertex_ai',
			'message'  => sprintf(
				__( 'OAuth2-token saatiin tilille %1$s projektille %2$s (IAM-tarkistusrajapinta ei vastannut; varmista että tilillä on rooli "Vertex AI User" / roles/aiplatform.user ja Vertex AI API on käytössä).', I4WARE_AIVB_TEXT_DOMAIN ),
				$sa_email,
				$project
			) . $mismatch_note,
			'details'  => $details,
		);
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

		$provider = trim( (string) $this->config->get( 'veo_provider' ) ) ?: 'vertex_ai';
		$model    = trim( (string) $this->config->get( 'veo_model' ) ) ?: 'veo-3.1-generate-001';

		$prompt = trim( (string) ( $clip_script['veo_prompt_en'] ?? '' ) );
		if ( ! empty( $clip_script['voiceover_text'] ) ) {
			$prompt .= "\nSpoken narration (" . strtoupper( (string) $job['language'] ) . '): "' . trim( (string) $clip_script['voiceover_text'] ) . '"';
		}

		$instance = array(
			'prompt' => $prompt,
		);

		// Attach optional source image using Veo's bytesBase64Encoded + mimeType schema.
		if ( is_array( $source_image ) && ! empty( $source_image['path'] ) && I4ware_AIVB_Storage::file_is_readable( $source_image['path'] ) ) {
			$img_bytes = file_get_contents( $source_image['path'] );
			if ( false !== $img_bytes && '' !== $img_bytes ) {
				$instance['image'] = array(
					'bytesBase64Encoded' => base64_encode( $img_bytes ),
					'mimeType'           => (string) ( $source_image['mime_type'] ?: 'image/png' ),
				);
			}
		}

		if ( 'gemini_api' === $provider ) {
			return $this->start_via_gemini_api( $model, $instance );
		}

		$vertex_result = $this->start_via_vertex_ai( $job, $clip_index, $model, $instance );

		// In 'auto' mode, if Vertex AI returns 403 permission denied (no paid job was started!) or SA missing,
		// try Gemini Developer API automatically when a Gemini API key is configured.
		if ( 'auto' === $provider && is_wp_error( $vertex_result ) ) {
			$err_data = $vertex_result->get_error_data();
			$uncertain = is_array( $err_data ) && ! empty( $err_data['uncertain'] );
			$api_key   = trim( (string) $this->config->get( 'gemini_api_key' ) );
			if ( ! $uncertain && '' !== $api_key && in_array( $vertex_result->get_error_code(), array( 'veo_start_failed', 'veo_permission_denied', 'gcp_sa_missing', 'gcp_project_missing' ), true ) ) {
				$fallback = $this->start_via_gemini_api( $model, $instance );
				if ( ! is_wp_error( $fallback ) ) {
					return $fallback;
				}
			}
		}

		return $vertex_result;
	}

	/**
	 * Start Veo 3.1 clip generation via Google Cloud Vertex AI (:predictLongRunning).
	 *
	 * @param array<string, mixed> $job
	 * @param int                  $clip_index
	 * @param string               $model
	 * @param array<string, mixed> $instance
	 * @return array{operation_name: string}|WP_Error
	 */
	private function start_via_vertex_ai( array $job, $clip_index, $model, array $instance, $override_project = '' ) {
		$sa       = $this->config->get_gcp_service_account();
		$project  = '' !== trim( (string) $override_project ) ? trim( (string) $override_project ) : $this->resolve_vertex_project( is_array( $sa ) ? $sa : null );
		$location = trim( (string) $this->config->get( 'gcp_location' ) ) ?: 'us-central1';

		if ( '' === $project ) {
			return new WP_Error( 'gcp_project_missing', __( 'Google Cloud -projektitunnus (Project ID) puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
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
			'https://%s/v1/projects/%s/locations/%s/publishers/google/models/%s:predictLongRunning',
			$this->build_vertex_host( $location ),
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
			return new WP_Error(
				'veo_paid_request_uncertain',
				sprintf(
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
			$msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error(
				'veo_paid_server_uncertain',
				sprintf(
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

		if ( 403 === $code ) {
			$msg        = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP 403 Forbidden';
			$sa_email   = is_array( $sa ) && ! empty( $sa['client_email'] ) ? (string) $sa['client_email'] : '(tuntematon Service Account)';
			$sa_project = is_array( $sa ) && ! empty( $sa['project_id'] ) ? trim( (string) $sa['project_id'] ) : '';

			// 403 means Google rejected before starting any paid operation.
			// If configured project differs from the Service Account JSON's own project_id, retry once on SA's own project_id.
			if ( '' === trim( (string) $override_project ) && '' !== $sa_project && $sa_project !== $project ) {
				return $this->start_via_vertex_ai( $job, $clip_index, $model, $instance, $sa_project );
			}

			$hint = sprintf(
				__( 'Myönnä Google Cloud IAM:ssä tilille %1$s rooli "Vertex AI User" (roles/aiplatform.user) projektissa %2$s (https://console.cloud.google.com/iam-admin/iam?project=%2$s) ja varmista, että Vertex AI API sekä laskutus (Billing) ovat käytössä.', I4WARE_AIVB_TEXT_DOMAIN ),
				$sa_email,
				$project
			);
			if ( '' !== $sa_project && $sa_project !== $project ) {
				$hint .= ' ' . sprintf(
					__( 'HUOM: Asetuksissa oleva Project ID (%1$s) ei vastaa Service Account JSON:n projektia (%2$s).', I4WARE_AIVB_TEXT_DOMAIN ),
					$project,
					$sa_project
				);
			}
			return new WP_Error(
				'veo_permission_denied',
				sprintf(
					__( 'Veo 3.1 -käyttöoikeusvirhe (403): %1$s — Korjaus: %2$s', I4WARE_AIVB_TEXT_DOMAIN ),
					$this->config->redact_secrets( $msg ),
					$hint
				),
				array(
					'transient' => false,
					'uncertain' => false,
				)
			);
		}

		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error(
				'veo_start_failed',
				sprintf(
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
	 * Start Veo 3.1 clip generation via Gemini Developer API (generativelanguage.googleapis.com + GEMINI_API_KEY).
	 *
	 * @param string               $model
	 * @param array<string, mixed> $instance
	 * @return array{operation_name: string}|WP_Error
	 */
	private function start_via_gemini_api( $model, array $instance ) {
		$api_key = trim( (string) $this->config->get( 'gemini_api_key' ) );
		if ( '' === $api_key ) {
			return new WP_Error( 'gemini_api_key_missing', __( 'Gemini API -avain puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$endpoint = sprintf(
			'%s/models/%s:predictLongRunning',
			self::GEMINI_API_BASE,
			rawurlencode( $model )
		);

		$parameters = array(
			'sampleCount'     => 1,
			'aspectRatio'     => '16:9',
			'resolution'      => '1080p',
			'durationSeconds' => 8,
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 60,
				'headers' => array(
					'x-goog-api-key' => $api_key,
					'Content-Type'   => 'application/json',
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
			return new WP_Error(
				'veo_paid_request_uncertain',
				sprintf(
					__( 'Maksullisen Gemini Veo -pyynnön tila jäi epäselväksi verkkovirheen vuoksi: %s.', I4WARE_AIVB_TEXT_DOMAIN ),
					$this->config->redact_secrets( $response->get_error_message() )
				),
				array( 'transient' => false, 'uncertain' => true )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code >= 500 ) {
			$msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error(
				'veo_paid_server_uncertain',
				sprintf( __( 'Gemini Veo palautti palvelinvirheen (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ), $code, $this->config->redact_secrets( $msg ) ),
				array( 'transient' => false, 'uncertain' => true )
			);
		}

		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error(
				'veo_start_failed',
				sprintf( __( 'Gemini Veo -generoinnin käynnistys epäonnistui (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ), $code, $this->config->redact_secrets( $msg ) ),
				array( 'transient' => ( 429 === $code ), 'uncertain' => false )
			);
		}

		$op_name = isset( $data['name'] ) ? trim( (string) $data['name'] ) : '';
		if ( '' === $op_name ) {
			return new WP_Error(
				'veo_missing_operation_name',
				__( 'Gemini Veo ei palauttanut operaatiotunnusta.', I4WARE_AIVB_TEXT_DOMAIN ),
				array( 'transient' => false, 'uncertain' => true )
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

		$op_str      = ltrim( (string) $operation_name, '/' );
		$is_vertex   = ( 0 === strpos( $op_str, 'projects/' ) );
		$token       = '';
		$gemini_key  = '';

		if ( $is_vertex ) {
			$sa       = $this->config->get_gcp_service_account();
			$project  = $this->resolve_vertex_project( is_array( $sa ) ? $sa : null );
			$location = trim( (string) $this->config->get( 'gcp_location' ) ) ?: 'us-central1';
			$model    = trim( (string) $this->config->get( 'veo_model' ) ) ?: 'veo-3.1-generate-001';

			// Prefer exact project/location/model parsed from the returned operationName so fallback projects poll accurately.
			if ( preg_match( '#^projects/([^/]+)/locations/([^/]+)/publishers/google/models/([^/]+)/operations/#', $op_str, $m ) ) {
				$project  = $m[1];
				$location = $m[2];
				$model    = $m[3];
			}

			$token = $this->get_access_token();
			if ( is_wp_error( $token ) ) {
				return $token;
			}

			$endpoint = sprintf(
				'https://%s/v1/projects/%s/locations/%s/publishers/google/models/%s:fetchPredictOperation',
				$this->build_vertex_host( $location ),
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
		} else {
			$gemini_key = trim( (string) $this->config->get( 'gemini_api_key' ) );
			if ( '' === $gemini_key ) {
				return new WP_Error( 'gemini_api_key_missing', __( 'Gemini API -avain puuttuu asetuksista.', I4WARE_AIVB_TEXT_DOMAIN ) );
			}
			$endpoint = self::GEMINI_API_BASE . '/' . $op_str;
			$response = wp_remote_get(
				$endpoint,
				array(
					'timeout' => 90,
					'headers' => array(
						'x-goog-api-key' => $gemini_key,
					),
				)
			);
		}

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

		$uri = (string) ( $video_entry['gcsUri'] ?? ( $video_entry['uri'] ?? '' ) );
		if ( '' !== $uri && 0 === strpos( $uri, 'gs://' ) ) {
			$dl = $this->download_gcs_object( $uri, $dest_path, $token );
			if ( is_wp_error( $dl ) ) {
				return $dl;
			}
			return array(
				'done'      => true,
				'clip_path' => $dest_path,
			);
		}
		if ( '' !== $uri && 0 === strpos( $uri, 'https://' ) ) {
			$dl = $this->download_gemini_video_uri( $uri, $dest_path, $gemini_key );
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
		if ( ! empty( $data['response']['generateVideoResponse']['generatedSamples'][0]['video'] ) && is_array( $data['response']['generateVideoResponse']['generatedSamples'][0]['video'] ) ) {
			return $data['response']['generateVideoResponse']['generatedSamples'][0]['video'];
		}
		if ( ! empty( $data['response']['generatedSamples'][0]['video'] ) && is_array( $data['response']['generatedSamples'][0]['video'] ) ) {
			return $data['response']['generatedSamples'][0]['video'];
		}
		if ( ! empty( $data['response']['predictions'][0] ) && is_array( $data['response']['predictions'][0] ) ) {
			return $data['response']['predictions'][0];
		}
		return null;
	}

	/**
	 * Download an HTTPS video file returned by Gemini Developer API Veo operation.
	 *
	 * @param string $uri
	 * @param string $dest_path
	 * @param string $api_key
	 * @return true|WP_Error
	 */
	private function download_gemini_video_uri( $uri, $dest_path, $api_key ) {
		$headers = array();
		if ( '' !== $api_key ) {
			$headers['x-goog-api-key'] = $api_key;
		}
		$response = wp_remote_get(
			$uri,
			array(
				'timeout'     => 180,
				'redirection' => 5,
				'stream'      => true,
				'filename'    => $dest_path,
				'headers'     => $headers,
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'gemini_video_download_failed', $this->config->redact_secrets( $response->get_error_message() ), array( 'transient' => true ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 || ! is_file( $dest_path ) || 0 === (int) filesize( $dest_path ) ) {
			@unlink( $dest_path );
			return new WP_Error( 'gemini_video_download_http', sprintf( __( 'Gemini Veo -videon lataus epäonnistui (HTTP %d).', I4WARE_AIVB_TEXT_DOMAIN ), $code ), array( 'transient' => ( $code >= 500 || 429 === $code ) ) );
		}
		return true;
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
