<?php
/**
 * Configuration, encrypted secret storage, environment/constant overrides, and log redaction.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Config {

	const OPTION_KEY        = 'i4ware_aivb_settings';
	const SECRET_OPTION_KEY = 'i4ware_aivb_secrets';

	/**
	 * Mapping of config keys to wp-config.php constants and environment variables.
	 *
	 * @var array<string, array{constant: string, env: string[], secret: bool, default: mixed}>
	 */
	private $schema = array(
		'simulation_mode'         => array(
			'constant' => 'I4WARE_AIVB_SIMULATION_MODE',
			'env'      => array( 'I4WARE_AIVB_SIMULATION_MODE' ),
			'secret'   => false,
			'default'  => false,
		),
		'gemini_api_key'          => array(
			'constant' => 'I4WARE_AIVB_GEMINI_API_KEY',
			'env'      => array( 'I4WARE_AIVB_GEMINI_API_KEY', 'GEMINI_API_KEY' ),
			'secret'   => true,
			'default'  => '',
		),
		'gemini_model'            => array(
			'constant' => 'I4WARE_AIVB_GEMINI_MODEL',
			'env'      => array( 'I4WARE_AIVB_GEMINI_MODEL' ),
			'secret'   => false,
			'default'  => 'gemini-3.5-flash-lite',
		),
		'gcp_project_id'          => array(
			'constant' => 'I4WARE_AIVB_GCP_PROJECT_ID',
			'env'      => array( 'I4WARE_AIVB_GCP_PROJECT_ID', 'GOOGLE_CLOUD_PROJECT' ),
			'secret'   => false,
			'default'  => '',
		),
		'gcp_location'            => array(
			'constant' => 'I4WARE_AIVB_GCP_LOCATION',
			'env'      => array( 'I4WARE_AIVB_GCP_LOCATION' ),
			'secret'   => false,
			'default'  => 'us-central1',
		),
		'veo_provider'            => array(
			'constant' => 'I4WARE_AIVB_VEO_PROVIDER',
			'env'      => array( 'I4WARE_AIVB_VEO_PROVIDER' ),
			'secret'   => false,
			'default'  => 'vertex_ai',
		),
		'veo_model'               => array(
			'constant' => 'I4WARE_AIVB_VEO_MODEL',
			'env'      => array( 'I4WARE_AIVB_VEO_MODEL' ),
			'secret'   => false,
			'default'  => 'veo-3.1-generate-001',
		),
		'gcp_sa_json_path'        => array(
			'constant' => 'I4WARE_AIVB_GCP_SA_JSON_PATH',
			'env'      => array( 'I4WARE_AIVB_GCP_SA_JSON_PATH', 'GOOGLE_APPLICATION_CREDENTIALS' ),
			'secret'   => false,
			'default'  => '',
		),
		'gcp_sa_json'             => array(
			'constant' => 'I4WARE_AIVB_GCP_SA_JSON',
			'env'      => array( 'I4WARE_AIVB_GCP_SA_JSON' ),
			'secret'   => true,
			'default'  => '',
		),
		'gcs_storage_uri'         => array(
			'constant' => 'I4WARE_AIVB_GCS_STORAGE_URI',
			'env'      => array( 'I4WARE_AIVB_GCS_STORAGE_URI' ),
			'secret'   => false,
			'default'  => '',
		),
		'youtube_client_id'       => array(
			'constant' => 'I4WARE_AIVB_YOUTUBE_CLIENT_ID',
			'env'      => array( 'I4WARE_AIVB_YOUTUBE_CLIENT_ID' ),
			'secret'   => false,
			'default'  => '',
		),
		'youtube_client_secret'   => array(
			'constant' => 'I4WARE_AIVB_YOUTUBE_CLIENT_SECRET',
			'env'      => array( 'I4WARE_AIVB_YOUTUBE_CLIENT_SECRET' ),
			'secret'   => true,
			'default'  => '',
		),
		'youtube_default_privacy' => array(
			'constant' => 'I4WARE_AIVB_YOUTUBE_DEFAULT_PRIVACY',
			'env'      => array( 'I4WARE_AIVB_YOUTUBE_DEFAULT_PRIVACY' ),
			'secret'   => false,
			'default'  => 'private',
		),
		'ffmpeg_binary'           => array(
			'constant' => 'I4WARE_AIVB_FFMPEG_BINARY',
			'env'      => array( 'I4WARE_AIVB_FFMPEG_BINARY' ),
			'secret'   => false,
			'default'  => 'ffmpeg',
		),
		'ffprobe_binary'          => array(
			'constant' => 'I4WARE_AIVB_FFPROBE_BINARY',
			'env'      => array( 'I4WARE_AIVB_FFPROBE_BINARY' ),
			'secret'   => false,
			'default'  => 'ffprobe',
		),
		'storage_dir'             => array(
			'constant' => 'I4WARE_AIVB_STORAGE_DIR',
			'env'      => array( 'I4WARE_AIVB_STORAGE_DIR' ),
			'secret'   => false,
			'default'  => '',
		),
		'cleanup_temp_on_done'    => array(
			'constant' => 'I4WARE_AIVB_CLEANUP_TEMP',
			'env'      => array( 'I4WARE_AIVB_CLEANUP_TEMP' ),
			'secret'   => false,
			'default'  => true,
		),
	);

	/**
	 * Resolve a setting value: wp-config constant > env var > DB option > default.
	 *
	 * @param string $key
	 * @return mixed
	 */
	public function get( $key ) {
		if ( ! isset( $this->schema[ $key ] ) ) {
			return null;
		}
		$meta = $this->schema[ $key ];

		if ( ! empty( $meta['constant'] ) && defined( $meta['constant'] ) ) {
			return $this->cast_value( $key, constant( $meta['constant'] ) );
		}

		foreach ( $meta['env'] as $env_name ) {
			$val = getenv( $env_name );
			if ( false !== $val && '' !== $val ) {
				return $this->cast_value( $key, $val );
			}
		}

		if ( $meta['secret'] ) {
			$secrets = get_option( self::SECRET_OPTION_KEY, array() );
			if ( is_array( $secrets ) && ! empty( $secrets[ $key ] ) ) {
				return $this->decrypt( (string) $secrets[ $key ] );
			}
			return $meta['default'];
		}

		$options = get_option( self::OPTION_KEY, array() );
		if ( is_array( $options ) && array_key_exists( $key, $options ) ) {
			return $this->cast_value( $key, $options[ $key ] );
		}

		return $meta['default'];
	}

	/**
	 * Determine where a configuration key currently comes from (for UI transparency).
	 *
	 * @param string $key
	 * @return string One of: constant, env, option, default
	 */
	public function get_source( $key ) {
		if ( ! isset( $this->schema[ $key ] ) ) {
			return 'default';
		}
		$meta = $this->schema[ $key ];

		if ( ! empty( $meta['constant'] ) && defined( $meta['constant'] ) ) {
			return 'constant';
		}
		foreach ( $meta['env'] as $env_name ) {
			$val = getenv( $env_name );
			if ( false !== $val && '' !== $val ) {
				return 'env';
			}
		}
		if ( $meta['secret'] ) {
			$secrets = get_option( self::SECRET_OPTION_KEY, array() );
			return ( is_array( $secrets ) && ! empty( $secrets[ $key ] ) ) ? 'option' : 'default';
		}
		$options = get_option( self::OPTION_KEY, array() );
		return ( is_array( $options ) && array_key_exists( $key, $options ) && '' !== $options[ $key ] ) ? 'option' : 'default';
	}

	/**
	 * Whether simulation/test mode is enabled.
	 *
	 * @return bool
	 */
	public function is_simulation_mode() {
		return (bool) $this->get( 'simulation_mode' );
	}

	/**
	 * Save non-secret settings and optionally update encrypted secrets.
	 *
	 * @param array<string, mixed> $new_settings
	 * @param array<string, string> $new_secrets
	 * @return void
	 */
	public function save_settings( array $new_settings, array $new_secrets = array() ) {
		$current = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}

		foreach ( $new_settings as $key => $value ) {
			if ( isset( $this->schema[ $key ] ) && ! $this->schema[ $key ]['secret'] ) {
				$current[ $key ] = $this->cast_value( $key, $value );
			}
		}
		update_option( self::OPTION_KEY, $current, false );

		if ( ! empty( $new_secrets ) ) {
			$secrets = get_option( self::SECRET_OPTION_KEY, array() );
			if ( ! is_array( $secrets ) ) {
				$secrets = array();
			}
			foreach ( $new_secrets as $key => $plain ) {
				if ( ! isset( $this->schema[ $key ] ) || ! $this->schema[ $key ]['secret'] ) {
					continue;
				}
				if ( '__CLEAR__' === $plain ) {
					unset( $secrets[ $key ] );
				} elseif ( '' !== $plain ) {
					$secrets[ $key ] = $this->encrypt( $plain );
				}
			}
			update_option( self::SECRET_OPTION_KEY, $secrets, false );
		}
	}

	/**
	 * Store arbitrary encrypted secret blob (e.g. YouTube OAuth tokens).
	 *
	 * @param string $slot
	 * @param string $plaintext
	 * @return void
	 */
	public function set_secret_blob( $slot, $plaintext ) {
		$secrets = get_option( self::SECRET_OPTION_KEY, array() );
		if ( ! is_array( $secrets ) ) {
			$secrets = array();
		}
		if ( '' === $plaintext ) {
			unset( $secrets[ $slot ] );
		} else {
			$secrets[ $slot ] = $this->encrypt( $plaintext );
		}
		update_option( self::SECRET_OPTION_KEY, $secrets, false );
	}

	/**
	 * Retrieve arbitrary encrypted secret blob.
	 *
	 * @param string $slot
	 * @return string
	 */
	public function get_secret_blob( $slot ) {
		$secrets = get_option( self::SECRET_OPTION_KEY, array() );
		if ( ! is_array( $secrets ) || empty( $secrets[ $slot ] ) ) {
			return '';
		}
		return $this->decrypt( (string) $secrets[ $slot ] );
	}

	/**
	 * Resolve Google Cloud Service Account JSON array from file path, constant, env, or encrypted DB option.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_gcp_service_account() {
		$path = trim( (string) $this->get( 'gcp_sa_json_path' ) );
		$raw  = '';

		if ( '' !== $path ) {
			if ( ! I4ware_AIVB_Storage::file_is_readable( $path ) ) {
				return new WP_Error(
					'gcp_sa_unreadable',
					__( 'Google Cloud Service Account JSON -tiedostoa ei voi lukea määritetystä polusta.', I4WARE_AIVB_TEXT_DOMAIN )
				);
			}
			$raw = (string) file_get_contents( $path );
		} else {
			$raw = trim( (string) $this->get( 'gcp_sa_json' ) );
		}

		if ( '' === $raw ) {
			return new WP_Error(
				'gcp_sa_missing',
				__( 'Google Cloud Service Account -tunnukset puuttuvat. Määritä polku (I4WARE_AIVB_GCP_SA_JSON_PATH) tai JSON asetuksissa.', I4WARE_AIVB_TEXT_DOMAIN )
			);
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) || empty( $decoded['client_email'] ) || empty( $decoded['private_key'] ) ) {
			return new WP_Error(
				'gcp_sa_invalid',
				__( 'Google Cloud Service Account JSON on virheellinen (client_email tai private_key puuttuu).', I4WARE_AIVB_TEXT_DOMAIN )
			);
		}

		return $decoded;
	}

	/**
	 * Exact HTTPS OAuth 2.0 redirect URI for Google Cloud Console registration.
	 *
	 * @return string
	 */
	public function get_youtube_redirect_uri() {
		$url = admin_url( 'admin-post.php?action=i4ware_aivb_youtube_oauth_callback' );
		if ( 0 === strpos( $url, 'http://' ) && ! $this->is_localhost_url( $url ) ) {
			$url = 'https://' . substr( $url, 7 );
		}
		return $url;
	}

	/**
	 * Encrypt a string using AES-256-CBC keyed from WordPress salts.
	 *
	 * @param string $plaintext
	 * @return string
	 */
	public function encrypt( $plaintext ) {
		if ( '' === $plaintext ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'b64:' . base64_encode( $plaintext );
		}
		$key = $this->derive_encryption_key();
		$iv  = random_bytes( 16 );
		$ct  = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $ct ) {
			return '';
		}
		$mac = hash_hmac( 'sha256', $iv . $ct, $key, true );
		return 'v1:' . base64_encode( $iv . $mac . $ct );
	}

	/**
	 * Decrypt a string encrypted by encrypt().
	 *
	 * @param string $payload
	 * @return string
	 */
	public function decrypt( $payload ) {
		if ( '' === $payload ) {
			return '';
		}
		if ( 0 === strpos( $payload, 'b64:' ) ) {
			$decoded = base64_decode( substr( $payload, 4 ), true );
			return false === $decoded ? '' : $decoded;
		}
		if ( 0 !== strpos( $payload, 'v1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $payload, 3 ), true );
		if ( false === $raw || strlen( $raw ) <= 48 ) {
			return '';
		}
		$key      = $this->derive_encryption_key();
		$iv       = substr( $raw, 0, 16 );
		$mac      = substr( $raw, 16, 32 );
		$ct       = substr( $raw, 48 );
		$calc_mac = hash_hmac( 'sha256', $iv . $ct, $key, true );
		if ( ! hash_equals( $mac, $calc_mac ) ) {
			return '';
		}
		$pt = openssl_decrypt( $ct, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return false === $pt ? '' : $pt;
	}

	/**
	 * Redact API keys, bearer/OAuth tokens, and resumable upload session URLs before logging.
	 *
	 * @param string $text
	 * @return string
	 */
	public function redact_secrets( $text ) {
		$text = (string) $text;

		// Redact known configured secrets directly.
		$secret_keys = array( 'gemini_api_key', 'youtube_client_secret' );
		foreach ( $secret_keys as $k ) {
			$val = (string) $this->get( $k );
			if ( strlen( $val ) >= 8 ) {
				$text = str_replace( $val, '[REDACTED]', $text );
			}
		}

		// Redact Bearer tokens, Google API keys, OAuth tokens, and YouTube upload session URLs.
		$patterns = array(
			'/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i'                                      => 'Bearer [REDACTED]',
			'/AIza[0-9A-Za-z\-_]{20,}/'                                               => '[REDACTED_GOOGLE_KEY]',
			'/ya29\.[0-9A-Za-z\-._]+/'                                                => '[REDACTED_OAUTH_TOKEN]',
			'/1\/\/[0-9A-Za-z\-._]+/'                                                 => '[REDACTED_REFRESH_TOKEN]',
			'/https:\/\/www\.googleapis\.com\/upload\/youtube\/v3\/videos[^\s"\']+/i' => '[REDACTED_UPLOAD_SESSION_URI]',
			'/([?&](?:key|access_token|refresh_token|upload_id|client_secret)=)[^&\s"\']+/i' => '$1[REDACTED]',
			'/"private_key"\s*:\s*"[^"]+"/i'                                          => '"private_key":"[REDACTED]"',
		);

		foreach ( $patterns as $pattern => $replacement ) {
			$replaced = preg_replace( $pattern, $replacement, $text );
			if ( null !== $replaced ) {
				$text = $replaced;
			}
		}

		return $text;
	}

	/**
	 * Cast setting value according to schema default type.
	 *
	 * @param string $key
	 * @param mixed  $value
	 * @return mixed
	 */
	private function cast_value( $key, $value ) {
		$default = $this->schema[ $key ]['default'];
		if ( is_bool( $default ) ) {
			if ( is_bool( $value ) ) {
				return $value;
			}
			return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on' ), true );
		}
		return is_string( $value ) ? trim( $value ) : $value;
	}

	/**
	 * Derive a 32-byte key from WordPress security keys.
	 *
	 * @return string
	 */
	private function derive_encryption_key() {
		$material = '';
		if ( defined( 'SECURE_AUTH_KEY' ) ) {
			$material .= SECURE_AUTH_KEY;
		}
		if ( defined( 'AUTH_SALT' ) ) {
			$material .= AUTH_SALT;
		}
		if ( '' === $material ) {
			$material = ABSPATH . 'i4ware_aivb_fallback_key';
		}
		return hash( 'sha256', 'i4ware_aivb_secret|' . $material, true );
	}

	private function is_localhost_url( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true );
	}
}
