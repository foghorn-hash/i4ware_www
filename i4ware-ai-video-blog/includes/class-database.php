<?php
/**
 * Persistent job storage, schema management, and atomic concurrency locks.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Database {

	const DB_VERSION        = '1.0.0';
	const DB_VERSION_OPTION = 'i4ware_aivb_db_version';

	/** @var I4ware_AIVB_Config */
	private $config;

	public function __construct( I4ware_AIVB_Config $config ) {
		$this->config = $config;
	}

	/**
	 * Full table name with WordPress prefix.
	 *
	 * @return string
	 */
	public function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'i4ware_aivb_jobs';
	}

	/**
	 * Create or upgrade the jobs table.
	 *
	 * @return void
	 */
	public function create_tables() {
		global $wpdb;

		$table_name      = $this->table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			status VARCHAR(40) NOT NULL DEFAULT 'script_queued',
			step_message VARCHAR(255) NOT NULL DEFAULT '',
			product_name VARCHAR(200) NOT NULL,
			product_url VARCHAR(500) NOT NULL,
			topic_goal TEXT NOT NULL,
			target_audience VARCHAR(255) NOT NULL DEFAULT '',
			language VARCHAR(10) NOT NULL DEFAULT 'fi',
			clip_count TINYINT(3) UNSIGNED NOT NULL DEFAULT 1,
			source_image_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			source_image_is_screenshot TINYINT(1) NOT NULL DEFAULT 0,
			cta_text VARCHAR(255) NOT NULL DEFAULT '',
			youtube_privacy VARCHAR(20) NOT NULL DEFAULT 'private',
			script_json LONGTEXT NULL,
			veo_operations_json LONGTEXT NULL,
			clips_json LONGTEXT NULL,
			final_video_path VARCHAR(500) NOT NULL DEFAULT '',
			final_video_meta_json LONGTEXT NULL,
			youtube_session_uri_enc TEXT NULL,
			youtube_bytes_uploaded BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			youtube_video_id VARCHAR(64) NOT NULL DEFAULT '',
			youtube_video_url VARCHAR(255) NOT NULL DEFAULT '',
			youtube_actual_privacy VARCHAR(20) NOT NULL DEFAULT '',
			wp_post_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			is_simulated TINYINT(1) NOT NULL DEFAULT 0,
			lock_token VARCHAR(64) NULL,
			lock_expires_at DATETIME NULL,
			retry_count TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
			uncertain_paid_state TINYINT(1) NOT NULL DEFAULT 0,
			last_error TEXT NULL,
			logs_json LONGTEXT NULL,
			created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY status_idx (status),
			KEY created_at_idx (created_at)
		) {$charset_collate};";

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		dbDelta( $sql );
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Upgrade schema if plugin version changed.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			$this->create_tables();
		}
	}

	/**
	 * Create a new video blog job.
	 *
	 * @param array<string, mixed> $data
	 * @return int|WP_Error
	 */
	public function create_job( array $data ) {
		global $wpdb;

		$now = current_time( 'mysql', true );
		$privacy = (string) ( $data['youtube_privacy'] ?? 'private' );
		$row = array(
			'status'                     => 'script_queued',
			'step_message'               => __( 'Jonossa: käsikirjoituksen laatiminen', I4WARE_AIVB_TEXT_DOMAIN ),
			'product_name'               => (string) ( $data['product_name'] ?? '' ),
			'product_url'                => (string) ( $data['product_url'] ?? '' ),
			'topic_goal'                 => (string) ( $data['topic_goal'] ?? '' ),
			'target_audience'            => (string) ( $data['target_audience'] ?? '' ),
			'language'                   => (string) ( $data['language'] ?? 'fi' ),
			'clip_count'                 => max( 1, min( 6, (int) ( $data['clip_count'] ?? 1 ) ) ),
			'source_image_id'            => absint( $data['source_image_id'] ?? 0 ),
			'source_image_is_screenshot' => ! empty( $data['source_image_is_screenshot'] ) ? 1 : 0,
			'cta_text'                   => (string) ( $data['cta_text'] ?? '' ),
			'youtube_privacy'            => in_array( $privacy, array( 'private', 'unlisted', 'public' ), true )
				? $privacy
				: 'private',
			'is_simulated'               => ! empty( $data['is_simulated'] ) ? 1 : 0,
			'logs_json'                  => wp_json_encode( array() ),
			'created_by'                 => get_current_user_id(),
			'created_at'                 => $now,
			'updated_at'                 => $now,
		);

		$inserted = $wpdb->insert( $this->table_name(), $row );
		if ( false === $inserted ) {
			return new WP_Error( 'db_insert_failed', __( 'Videotyön tallentaminen tietokantaan epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$job_id = (int) $wpdb->insert_id;
		$this->append_log( $job_id, 'info', __( 'Työ luotu ja asetettu käsikirjoitusjonoon.', I4WARE_AIVB_TEXT_DOMAIN ) );

		return $job_id;
	}

	/**
	 * Fetch a single job by ID with decoded JSON helpers.
	 *
	 * @param int $job_id
	 * @return array<string, mixed>|null
	 */
	public function get_job( $job_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table_name()} WHERE id = %d", absint( $job_id ) ),
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		return $this->hydrate_job( $row );
	}

	/**
	 * List jobs ordered newest first.
	 *
	 * @param int $limit
	 * @param int $offset
	 * @return array<int, array<string, mixed>>
	 */
	public function list_jobs( $limit = 50, $offset = 0 ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name()} ORDER BY id DESC LIMIT %d OFFSET %d",
				absint( $limit ),
				absint( $offset )
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( $this, 'hydrate_job' ), $rows );
	}

	/**
	 * Update arbitrary columns on a job row.
	 *
	 * @param int                  $job_id
	 * @param array<string, mixed> $fields
	 * @return bool
	 */
	public function update_job( $job_id, array $fields ) {
		global $wpdb;

		$fields['updated_at'] = current_time( 'mysql', true );
		if ( isset( $fields['last_error'] ) && is_string( $fields['last_error'] ) ) {
			$fields['last_error'] = $this->config->redact_secrets( $fields['last_error'] );
		}

		$res = $wpdb->update(
			$this->table_name(),
			$fields,
			array( 'id' => absint( $job_id ) )
		);

		return false !== $res;
	}

	/**
	 * Append a redacted audit log entry to a job.
	 *
	 * @param int    $job_id
	 * @param string $level   info|warning|error
	 * @param string $message
	 * @return void
	 */
	public function append_log( $job_id, $level, $message ) {
		$job = $this->get_job( $job_id );
		if ( ! $job ) {
			return;
		}
		$logs   = is_array( $job['logs'] ) ? $job['logs'] : array();
		$logs[] = array(
			'time'    => current_time( 'mysql', true ),
			'level'   => sanitize_key( $level ),
			'message' => $this->config->redact_secrets( (string) $message ),
		);
		if ( count( $logs ) > 100 ) {
			$logs = array_slice( $logs, -100 );
		}
		$this->update_job( $job_id, array( 'logs_json' => wp_json_encode( $logs ) ) );
	}

	/**
	 * Acquire an atomic execution lock for a job to prevent concurrent execution.
	 *
	 * @param int $job_id
	 * @param int $ttl_seconds
	 * @return string|false Lock token on success, false if already locked.
	 */
	public function acquire_lock( $job_id, $ttl_seconds = 300 ) {
		global $wpdb;

		$token   = wp_generate_password( 32, false, false );
		$now     = gmdate( 'Y-m-d H:i:s' );
		$expires = gmdate( 'Y-m-d H:i:s', time() + max( 30, (int) $ttl_seconds ) );

		$affected = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$this->table_name()}
				 SET lock_token = %s, lock_expires_at = %s, updated_at = %s
				 WHERE id = %d AND (lock_token IS NULL OR lock_token = '' OR lock_expires_at IS NULL OR lock_expires_at < %s)",
				$token,
				$expires,
				$now,
				absint( $job_id ),
				$now
			)
		);

		return ( 1 === (int) $affected ) ? $token : false;
	}

	/**
	 * Release an execution lock only if owned by the caller's token.
	 *
	 * @param int    $job_id
	 * @param string $token
	 * @return void
	 */
	public function release_lock( $job_id, $token ) {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$this->table_name()}
				 SET lock_token = NULL, lock_expires_at = NULL
				 WHERE id = %d AND lock_token = %s",
				absint( $job_id ),
				(string) $token
			)
		);
	}

	/**
	 * Store encrypted YouTube resumable upload session URI on the job.
	 *
	 * @param int    $job_id
	 * @param string $session_uri
	 * @return void
	 */
	public function set_youtube_session_uri( $job_id, $session_uri ) {
		$enc = '' === $session_uri ? '' : $this->config->encrypt( $session_uri );
		$this->update_job( $job_id, array( 'youtube_session_uri_enc' => $enc ) );
	}

	/**
	 * Retrieve decrypted YouTube resumable upload session URI.
	 *
	 * @param array<string, mixed> $job
	 * @return string
	 */
	public function get_youtube_session_uri( array $job ) {
		if ( empty( $job['youtube_session_uri_enc'] ) ) {
			return '';
		}
		return $this->config->decrypt( (string) $job['youtube_session_uri_enc'] );
	}

	/**
	 * Hydrate JSON fields onto a raw database row.
	 *
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private function hydrate_job( array $row ) {
		$row['id']                         = (int) $row['id'];
		$row['clip_count']                 = (int) $row['clip_count'];
		$row['source_image_id']            = (int) $row['source_image_id'];
		$row['source_image_is_screenshot'] = ! empty( $row['source_image_is_screenshot'] );
		$row['youtube_bytes_uploaded']     = (int) $row['youtube_bytes_uploaded'];
		$row['wp_post_id']                 = (int) $row['wp_post_id'];
		$row['is_simulated']               = ! empty( $row['is_simulated'] );
		$row['retry_count']                = (int) $row['retry_count'];
		$row['uncertain_paid_state']       = ! empty( $row['uncertain_paid_state'] );

		$row['script']           = $this->decode_json( $row['script_json'] ?? '' );
		$row['veo_operations']   = $this->decode_json( $row['veo_operations_json'] ?? '' );
		$row['clips']            = $this->decode_json( $row['clips_json'] ?? '' );
		$row['final_video_meta'] = $this->decode_json( $row['final_video_meta_json'] ?? '' );
		$row['logs']             = $this->decode_json( $row['logs_json'] ?? '' );

		return $row;
	}

	/**
	 * @param string $json
	 * @return array<string, mixed>
	 */
	private function decode_json( $json ) {
		if ( ! is_string( $json ) || '' === trim( $json ) ) {
			return array();
		}
		$decoded = json_decode( $json, true );
		return is_array( $decoded ) ? $decoded : array();
	}
}
