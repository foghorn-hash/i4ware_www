<?php
/**
 * Private file storage outside the public web root, authenticated video streaming, and controlled cleanup.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Storage {

	/** @var I4ware_AIVB_Config */
	private $config;

	public function __construct( I4ware_AIVB_Config $config ) {
		$this->config = $config;
	}

	/**
	 * Resolve private base directory, preferring a path outside ABSPATH (public web root).
	 *
	 * @return array{path: string, outside_webroot: bool, writable: bool}
	 */
	public function get_storage_info() {
		$configured = trim( (string) $this->config->get( 'storage_dir' ) );
		if ( '' !== $configured ) {
			$dir = rtrim( $configured, '/\\' );
			return array(
				'path'            => $dir,
				'outside_webroot' => $this->is_outside_webroot( $dir ),
				'writable'        => $this->can_use_directory( $dir ),
			);
		}

		// Preferred default: sibling directory above ABSPATH (outside public web root).
		$parent = dirname( rtrim( ABSPATH, '/\\' ) );
		if ( $parent && $parent !== rtrim( ABSPATH, '/\\' ) ) {
			$outside_candidate = $parent . DIRECTORY_SEPARATOR . 'i4ware-ai-video-blog-private';
			if ( $this->can_use_directory( $outside_candidate ) ) {
				return array(
					'path'            => $outside_candidate,
					'outside_webroot' => true,
					'writable'        => true,
				);
			}
		}

		// Secondary outside-webroot candidate: system temp directory.
		$sys_tmp = rtrim( sys_get_temp_dir(), '/\\' ) . DIRECTORY_SEPARATOR . 'i4ware-aivb-' . substr( hash( 'sha256', ABSPATH ), 0, 12 );
		if ( $this->can_use_directory( $sys_tmp ) ) {
			return array(
				'path'            => $sys_tmp,
				'outside_webroot' => $this->is_outside_webroot( $sys_tmp ),
				'writable'        => true,
			);
		}

		// Last-resort protected directory inside uploads (with .htaccess deny rules).
		$uploads  = wp_upload_dir();
		$fallback = rtrim( (string) $uploads['basedir'], '/\\' ) . DIRECTORY_SEPARATOR . 'i4ware-aivb-private';

		return array(
			'path'            => $fallback,
			'outside_webroot' => false,
			'writable'        => $this->can_use_directory( $fallback ),
		);
	}

	/**
	 * Ensure base storage directory exists with restrictive permissions and deny rules.
	 *
	 * @return string|WP_Error
	 */
	public function ensure_base_dir() {
		$info = $this->get_storage_info();
		$dir  = $info['path'];

		if ( ! is_dir( $dir ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return new WP_Error(
					'storage_mkdir_failed',
					sprintf(
						/* translators: %s: storage path */
						__( 'Yksityistä työhakemistoa ei voitu luoda: %s', I4WARE_AIVB_TEXT_DOMAIN ),
						$dir
					)
				);
			}
			@chmod( $dir, 0750 );
		}

		// Always drop deny markers in case directory ever becomes web-reachable.
		$htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "Require all denied\nDeny from all\n" );
		}
		$index = $dir . DIRECTORY_SEPARATOR . 'index.php';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}

		return $dir;
	}

	/**
	 * Ensure private working directory for a specific job.
	 *
	 * @param int $job_id
	 * @return string|WP_Error
	 */
	public function ensure_job_dir( $job_id ) {
		$base = $this->ensure_base_dir();
		if ( is_wp_error( $base ) ) {
			return $base;
		}

		$job_dir = $base . DIRECTORY_SEPARATOR . 'job-' . absint( $job_id );
		if ( ! is_dir( $job_dir ) ) {
			if ( ! wp_mkdir_p( $job_dir ) ) {
				return new WP_Error( 'job_dir_failed', __( 'Työkohtaista hakemistoa ei voitu luoda.', I4WARE_AIVB_TEXT_DOMAIN ) );
			}
			@chmod( $job_dir, 0750 );
		}
		return $job_dir;
	}

	/**
	 * Copy a WordPress Media Library attachment into the job's private directory.
	 *
	 * @param int $job_id
	 * @param int $attachment_id
	 * @return array{path: string, mime_type: string}|WP_Error
	 */
	public function prepare_source_image_copy( $job_id, $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return new WP_Error( 'no_attachment', __( 'Lähdekuvaa ei ole valittu.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$source_path = get_attached_file( $attachment_id );
		if ( ! $source_path || ! self::file_is_readable( $source_path ) ) {
			return new WP_Error( 'attachment_missing', __( 'Mediakirjaston lähdekuvatiedostoa ei löytynyt levyltä.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$mime = (string) get_post_mime_type( $attachment_id );
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return new WP_Error(
				'unsupported_image_mime',
				__( 'Lähdekuvan tulee olla JPEG-, PNG- tai WebP-muodossa.', I4WARE_AIVB_TEXT_DOMAIN )
			);
		}

		$job_dir = $this->ensure_job_dir( $job_id );
		if ( is_wp_error( $job_dir ) ) {
			return $job_dir;
		}

		$ext  = pathinfo( $source_path, PATHINFO_EXTENSION ) ?: 'png';
		$dest = $job_dir . DIRECTORY_SEPARATOR . 'source.' . preg_replace( '/[^a-z0-9]/i', '', $ext );

		if ( ! copy( $source_path, $dest ) ) {
			return new WP_Error( 'image_copy_failed', __( 'Lähdekuvan työkopion tallentaminen epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return array(
			'path'      => $dest,
			'mime_type' => $mime,
		);
	}

	/**
	 * Verify that a file path stays strictly inside the plugin's private base directory.
	 *
	 * @param string $path
	 * @return bool
	 */
	public function is_path_within_storage( $path ) {
		$info      = $this->get_storage_info();
		$real_base = realpath( $info['path'] );
		$real_file = realpath( $path );

		if ( false === $real_base || false === $real_file ) {
			return false;
		}

		$real_base = rtrim( str_replace( '\\', '/', $real_base ), '/' ) . '/';
		$real_file = str_replace( '\\', '/', $real_file );

		return 0 === strpos( $real_file, $real_base );
	}

	/**
	 * Clean up temporary files for a completed job in a controlled manner.
	 *
	 * @param int $job_id
	 * @return bool
	 */
	public function cleanup_job_files( $job_id ) {
		$info    = $this->get_storage_info();
		$job_dir = $info['path'] . DIRECTORY_SEPARATOR . 'job-' . absint( $job_id );

		if ( ! is_dir( $job_dir ) ) {
			return true;
		}

		$real_base = realpath( $info['path'] );
		$real_job  = realpath( $job_dir );
		if ( false === $real_base || false === $real_job || 0 !== strpos( str_replace( '\\', '/', $real_job ), rtrim( str_replace( '\\', '/', $real_base ), '/' ) . '/' ) ) {
			return false;
		}

		$items = scandir( $real_job );
		if ( is_array( $items ) ) {
			foreach ( $items as $item ) {
				if ( '.' === $item || '..' === $item ) {
					continue;
				}
				$full = $real_job . DIRECTORY_SEPARATOR . $item;
				if ( is_file( $full ) ) {
					@unlink( $full );
				}
			}
		}

		return @rmdir( $real_job );
	}

	/**
	 * Stream a private MP4 file to an authorized admin user with HTTP Range support.
	 *
	 * @param string $file_path
	 * @return void
	 */
	public function stream_video_file( $file_path ) {
		if ( ! self::file_is_readable( $file_path ) || ! $this->is_path_within_storage( $file_path ) ) {
			status_header( 404 );
			exit;
		}

		$size  = (int) filesize( $file_path );
		$start = 0;
		$end   = max( 0, $size - 1 );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		header( 'Content-Type: video/mp4' );
		header( 'Accept-Ranges: bytes' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: private, no-store, max-age=0' );

		if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '/bytes=(\d*)-(\d*)/', (string) $_SERVER['HTTP_RANGE'], $m ) ) {
			$req_start = '' !== $m[1] ? (int) $m[1] : 0;
			$req_end   = '' !== $m[2] ? (int) $m[2] : $end;

			if ( $req_start > $end || $req_start > $req_end ) {
				status_header( 416 );
				header( 'Content-Range: bytes */' . $size );
				exit;
			}
			$start = $req_start;
			$end   = min( $end, $req_end );
			status_header( 206 );
			header( sprintf( 'Content-Range: bytes %d-%d/%d', $start, $end, $size ) );
		} else {
			status_header( 200 );
		}

		$length = ( $end - $start ) + 1;
		header( 'Content-Length: ' . $length );

		$fp = fopen( $file_path, 'rb' );
		if ( false === $fp ) {
			exit;
		}
		fseek( $fp, $start );
		$remaining = $length;
		while ( $remaining > 0 && ! feof( $fp ) ) {
			$chunk = fread( $fp, min( 65536, $remaining ) );
			if ( false === $chunk ) {
				break;
			}
			echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			flush();
			$remaining -= strlen( $chunk );
		}
		fclose( $fp );
		exit;
	}

	/**
	 * Cross-platform file readability check (handles Linux POSIX perms & Windows ACLs).
	 *
	 * @param string $path
	 * @return bool
	 */
	public static function file_is_readable( $path ) {
		if ( ! is_string( $path ) || '' === $path || ! is_file( $path ) ) {
			return false;
		}
		if ( is_readable( $path ) ) {
			return true;
		}
		$fp = @fopen( $path, 'rb' );
		if ( false !== $fp ) {
			fclose( $fp );
			return true;
		}
		return false;
	}

	private function is_outside_webroot( $dir ) {
		$resolved_root = realpath( ABSPATH );
		$resolved_dir  = realpath( $dir );
		$norm_root     = rtrim( str_replace( '\\', '/', false !== $resolved_root ? $resolved_root : ABSPATH ), '/' ) . '/';
		$norm_dir      = rtrim( str_replace( '\\', '/', false !== $resolved_dir ? $resolved_dir : $dir ), '/' ) . '/';
		return 0 !== strpos( strtolower( $norm_dir ), strtolower( $norm_root ) );
	}

	private function can_use_directory( $dir ) {
		if ( is_dir( $dir ) ) {
			if ( is_writable( $dir ) ) {
				return true;
			}
			$probe = rtrim( $dir, '/\\' ) . DIRECTORY_SEPARATOR . '.i4aivb_probe_' . getmypid();
			if ( false !== @file_put_contents( $probe, '1' ) ) {
				@unlink( $probe );
				return true;
			}
			return false;
		}
		$parent = dirname( $dir );
		if ( ! is_dir( $parent ) ) {
			return false;
		}
		if ( is_writable( $parent ) ) {
			return true;
		}
		$probe = rtrim( $parent, '/\\' ) . DIRECTORY_SEPARATOR . '.i4aivb_probe_' . getmypid();
		if ( false !== @file_put_contents( $probe, '1' ) ) {
			@unlink( $probe );
			return true;
		}
		return false;
	}
}
