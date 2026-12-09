<?php
/**
 * Outreach Offers & Lead Database Manager
 *
 * Stores discovered companies, contact targets (info, CEO, CTO),
 * tailored marketing emails, unique hash URLs, and personalized
 * AI Avatar Assistant offer contexts.
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gemini_Avatar_Outreach_DB {

	const DB_VERSION_OPTION = 'gemini_avatar_outreach_db_version';
	const DB_VERSION        = '1.0.0';

	/**
	 * Return full table name
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'gemini_avatar_outreach_offers';
	}

	/**
	 * Ensure the outreach offers table exists and is up to date
	 */
	public static function ensure_table() {
		global $wpdb;

		$table_name    = self::table_name();
		$installed_ver = get_option( self::DB_VERSION_OPTION, '0' );

		if ( self::DB_VERSION === $installed_ver && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			offer_hash varchar(32) NOT NULL,
			company_name varchar(255) NOT NULL,
			industry varchar(191) DEFAULT '',
			region varchar(128) DEFAULT '',
			website varchar(500) DEFAULT '',
			company_description text DEFAULT NULL,
			what_they_sell text DEFAULT NULL,
			recipient_role varchar(32) NOT NULL DEFAULT 'info',
			recipient_name varchar(255) DEFAULT '',
			recipient_email varchar(255) DEFAULT '',
			info_email varchar(255) DEFAULT '',
			ceo_name varchar(255) DEFAULT '',
			ceo_email varchar(255) DEFAULT '',
			cto_name varchar(255) DEFAULT '',
			cto_email varchar(255) DEFAULT '',
			offer_categories varchar(255) NOT NULL DEFAULT 'tuotteet,palvelut,pelit,lahjoitus,affiliate',
			language varchar(8) NOT NULL DEFAULT 'fi',
			email_subject varchar(500) DEFAULT '',
			email_body longtext DEFAULT NULL,
			ai_greeting text DEFAULT NULL,
			ai_offer_pitch longtext DEFAULT NULL,
			ai_starters_json text DEFAULT NULL,
			ai_buttons_json text DEFAULT NULL,
			sources_json text DEFAULT NULL,
			status varchar(32) NOT NULL DEFAULT 'new',
			last_error text DEFAULT NULL,
			sent_at datetime DEFAULT NULL,
			clicks_count int(11) unsigned NOT NULL DEFAULT 0,
			chats_count int(11) unsigned NOT NULL DEFAULT 0,
			last_clicked_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY offer_hash_idx (offer_hash),
			KEY status_idx (status),
			KEY industry_idx (industry),
			KEY created_at_idx (created_at)
		) {$charset_collate};";

		dbDelta( $sql );
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Generate a unique URL-safe hash for an offer
	 *
	 * @return string
	 */
	public static function generate_unique_hash() {
		global $wpdb;
		$table = self::table_name();

		for ( $i = 0; $i < 10; $i++ ) {
			try {
				$hash = bin2hex( random_bytes( 8 ) ); // 16 hex chars
			} catch ( Exception $e ) {
				$hash = substr( md5( wp_generate_uuid4() . microtime( true ) ), 0, 16 );
			}

			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE offer_hash = %s", $hash ) );
			if ( ! $exists ) {
				return $hash;
			}
		}

		return substr( hash( 'sha256', wp_generate_uuid4() . microtime( true ) ), 0, 20 );
	}

	/**
	 * Build the full personalized hash URL for an offer
	 *
	 * @param string $offer_hash
	 * @param string $lang
	 * @return string
	 */
	public static function build_offer_url( $offer_hash, $lang = 'fi' ) {
		$base = trim( (string) Gemini_Avatar_Settings::get( 'outreach_landing_url', '' ) );
		if ( empty( $base ) ) {
			if ( function_exists( 'pll_home_url' ) && in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ) {
				$base = pll_home_url( $lang );
			} else {
				$base = home_url( '/' );
			}
		}
		// Strip any existing hash fragment
		$base = preg_replace( '/#.*$/', '', $base );
		$base = trailingslashit( $base );

		return $base . '#offer=' . rawurlencode( $offer_hash );
	}

	/**
	 * Create a new lead/offer record
	 *
	 * @param array $data
	 * @return array|WP_Error
	 */
	public static function create_offer( array $data ) {
		global $wpdb;
		self::ensure_table();

		$table = self::table_name();
		$now   = current_time( 'mysql' );

		$company_name = sanitize_text_field( $data['company_name'] ?? '' );
		if ( empty( $company_name ) ) {
			return new WP_Error( 'missing_company', 'Yrityksen nimi on pakollinen.' );
		}

		$offer_hash = ! empty( $data['offer_hash'] )
			? preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $data['offer_hash'] )
			: self::generate_unique_hash();

		$role = sanitize_key( $data['recipient_role'] ?? 'info' );
		if ( ! in_array( $role, array( 'info', 'ceo', 'cto' ), true ) ) {
			$role = 'info';
		}

		$lang = sanitize_key( $data['language'] ?? 'fi' );
		if ( ! in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ) {
			$lang = 'fi';
		}

		$categories = self::sanitize_categories( $data['offer_categories'] ?? 'tuotteet,palvelut,pelit,lahjoitus,affiliate' );

		$insert = array(
			'offer_hash'          => $offer_hash,
			'company_name'        => $company_name,
			'industry'            => sanitize_text_field( $data['industry'] ?? '' ),
			'region'              => sanitize_text_field( $data['region'] ?? '' ),
			'website'             => esc_url_raw( $data['website'] ?? '' ),
			'company_description' => sanitize_textarea_field( $data['company_description'] ?? '' ),
			'what_they_sell'      => sanitize_textarea_field( $data['what_they_sell'] ?? '' ),
			'recipient_role'      => $role,
			'recipient_name'      => sanitize_text_field( $data['recipient_name'] ?? '' ),
			'recipient_email'     => sanitize_email( $data['recipient_email'] ?? '' ),
			'info_email'          => sanitize_email( $data['info_email'] ?? '' ),
			'ceo_name'            => sanitize_text_field( $data['ceo_name'] ?? '' ),
			'ceo_email'           => sanitize_email( $data['ceo_email'] ?? '' ),
			'cto_name'            => sanitize_text_field( $data['cto_name'] ?? '' ),
			'cto_email'           => sanitize_email( $data['cto_email'] ?? '' ),
			'offer_categories'    => $categories,
			'language'            => $lang,
			'email_subject'       => sanitize_text_field( $data['email_subject'] ?? '' ),
			'email_body'          => wp_kses_post( $data['email_body'] ?? '' ),
			'ai_greeting'         => sanitize_textarea_field( $data['ai_greeting'] ?? '' ),
			'ai_offer_pitch'      => sanitize_textarea_field( $data['ai_offer_pitch'] ?? '' ),
			'ai_starters_json'    => is_array( $data['ai_starters'] ?? null ) ? wp_json_encode( $data['ai_starters'] ) : (string) ( $data['ai_starters_json'] ?? '[]' ),
			'ai_buttons_json'     => is_array( $data['ai_buttons'] ?? null ) ? wp_json_encode( $data['ai_buttons'] ) : (string) ( $data['ai_buttons_json'] ?? '[]' ),
			'sources_json'        => is_array( $data['sources'] ?? null ) ? wp_json_encode( $data['sources'] ) : (string) ( $data['sources_json'] ?? '[]' ),
			'status'              => sanitize_key( $data['status'] ?? 'new' ),
			'last_error'          => '',
			'created_at'          => $now,
			'updated_at'          => $now,
		);

		$ok = $wpdb->insert( $table, $insert );
		if ( false === $ok ) {
			return new WP_Error( 'db_insert_error', 'Tallennus tietokantaan epäonnistui: ' . $wpdb->last_error );
		}

		return self::get_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * Update an existing offer by ID
	 *
	 * @param int   $id
	 * @param array $data
	 * @return array|WP_Error
	 */
	public static function update_offer( $id, array $data ) {
		global $wpdb;
		self::ensure_table();

		$id    = absint( $id );
		$table = self::table_name();
		$existing = self::get_by_id( $id );
		if ( ! $existing ) {
			return new WP_Error( 'not_found', 'Tarjousta ei löytynyt.' );
		}

		$fields = array(
			'updated_at' => current_time( 'mysql' ),
		);

		$text_fields = array(
			'company_name',
			'industry',
			'region',
			'recipient_name',
			'ceo_name',
			'cto_name',
			'email_subject',
		);
		foreach ( $text_fields as $tf ) {
			if ( array_key_exists( $tf, $data ) ) {
				$fields[ $tf ] = sanitize_text_field( (string) $data[ $tf ] );
			}
		}

		$email_fields = array( 'recipient_email', 'info_email', 'ceo_email', 'cto_email' );
		foreach ( $email_fields as $ef ) {
			if ( array_key_exists( $ef, $data ) ) {
				$fields[ $ef ] = sanitize_email( (string) $data[ $ef ] );
			}
		}

		if ( array_key_exists( 'website', $data ) ) {
			$fields['website'] = esc_url_raw( (string) $data['website'] );
		}
		if ( array_key_exists( 'company_description', $data ) ) {
			$fields['company_description'] = sanitize_textarea_field( (string) $data['company_description'] );
		}
		if ( array_key_exists( 'what_they_sell', $data ) ) {
			$fields['what_they_sell'] = sanitize_textarea_field( (string) $data['what_they_sell'] );
		}
		if ( array_key_exists( 'recipient_role', $data ) ) {
			$role = sanitize_key( (string) $data['recipient_role'] );
			$fields['recipient_role'] = in_array( $role, array( 'info', 'ceo', 'cto' ), true ) ? $role : 'info';
		}
		if ( array_key_exists( 'offer_categories', $data ) ) {
			$fields['offer_categories'] = self::sanitize_categories( $data['offer_categories'] );
		}
		if ( array_key_exists( 'language', $data ) ) {
			$lang = sanitize_key( (string) $data['language'] );
			$fields['language'] = in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ? $lang : 'fi';
		}
		if ( array_key_exists( 'email_body', $data ) ) {
			$fields['email_body'] = wp_kses_post( (string) $data['email_body'] );
		}
		if ( array_key_exists( 'ai_greeting', $data ) ) {
			$fields['ai_greeting'] = sanitize_textarea_field( (string) $data['ai_greeting'] );
		}
		if ( array_key_exists( 'ai_offer_pitch', $data ) ) {
			$fields['ai_offer_pitch'] = sanitize_textarea_field( (string) $data['ai_offer_pitch'] );
		}
		if ( array_key_exists( 'ai_starters', $data ) ) {
			$fields['ai_starters_json'] = wp_json_encode( is_array( $data['ai_starters'] ) ? array_values( $data['ai_starters'] ) : array() );
		} elseif ( array_key_exists( 'ai_starters_json', $data ) ) {
			$fields['ai_starters_json'] = (string) $data['ai_starters_json'];
		}
		if ( array_key_exists( 'ai_buttons', $data ) ) {
			$fields['ai_buttons_json'] = wp_json_encode( is_array( $data['ai_buttons'] ) ? array_values( $data['ai_buttons'] ) : array() );
		} elseif ( array_key_exists( 'ai_buttons_json', $data ) ) {
			$fields['ai_buttons_json'] = (string) $data['ai_buttons_json'];
		}
		if ( array_key_exists( 'sources', $data ) ) {
			$fields['sources_json'] = wp_json_encode( is_array( $data['sources'] ) ? array_values( $data['sources'] ) : array() );
		}
		if ( array_key_exists( 'status', $data ) ) {
			$status = sanitize_key( (string) $data['status'] );
			if ( in_array( $status, array( 'new', 'ready', 'sent', 'clicked', 'failed' ), true ) ) {
				$fields['status'] = $status;
			}
		}
		if ( array_key_exists( 'last_error', $data ) ) {
			$fields['last_error'] = sanitize_textarea_field( (string) $data['last_error'] );
		}
		if ( array_key_exists( 'sent_at', $data ) ) {
			$fields['sent_at'] = $data['sent_at'];
		}

		$wpdb->update( $table, $fields, array( 'id' => $id ) );

		return self::get_by_id( $id );
	}

	/**
	 * Fetch an offer by ID
	 *
	 * @param int $id
	 * @return array|null
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		self::ensure_table();

		$table = self::table_name();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::hydrate_row( $row ) : null;
	}

	/**
	 * Fetch an offer by unique hash
	 *
	 * @param string $hash
	 * @return array|null
	 */
	public static function get_by_hash( $hash ) {
		global $wpdb;
		self::ensure_table();

		$hash = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $hash );
		if ( empty( $hash ) ) {
			return null;
		}

		$table = self::table_name();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE offer_hash = %s", $hash ), ARRAY_A );
		return $row ? self::hydrate_row( $row ) : null;
	}

	/**
	 * List offers with optional filtering
	 *
	 * @param array $args
	 * @return array
	 */
	public static function list_offers( array $args = array() ) {
		global $wpdb;
		self::ensure_table();

		$table  = self::table_name();
		$status = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';
		$search = isset( $args['search'] ) ? sanitize_text_field( trim( (string) $args['search'] ) ) : '';
		$limit  = isset( $args['limit'] ) ? max( 1, min( 200, absint( $args['limit'] ) ) ) : 100;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $status ) && 'all' !== $status ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		}

		if ( ! empty( $search ) ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(company_name LIKE %s OR industry LIKE %s OR recipient_email LIKE %s OR what_they_sell LIKE %s OR offer_hash LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY id DESC LIMIT %d";
		$params[] = $limit;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( __CLASS__, 'hydrate_row' ), $rows );
	}

	/**
	 * Delete an offer by ID
	 *
	 * @param int $id
	 * @return bool
	 */
	public static function delete_offer( $id ) {
		global $wpdb;
		self::ensure_table();

		$table = self::table_name();
		return (bool) $wpdb->delete( $table, array( 'id' => absint( $id ) ), array( '%d' ) );
	}

	/**
	 * Record a hash URL visit / click
	 *
	 * @param string $hash
	 */
	public static function record_click( $hash ) {
		global $wpdb;
		self::ensure_table();

		$hash  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $hash );
		$table = self::table_name();
		if ( empty( $hash ) ) {
			return;
		}

		$now = current_time( 'mysql' );
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				 SET clicks_count = clicks_count + 1,
				     last_clicked_at = %s,
				     status = CASE WHEN status = 'sent' THEN 'clicked' ELSE status END,
				     updated_at = %s
				 WHERE offer_hash = %s",
				$now,
				$now,
				$hash
			)
		);
	}

	/**
	 * Record an AI chat turn tied to a specific offer hash
	 *
	 * @param string $hash
	 */
	public static function record_chat( $hash ) {
		global $wpdb;
		self::ensure_table();

		$hash  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $hash );
		$table = self::table_name();
		if ( empty( $hash ) ) {
			return;
		}

		$now = current_time( 'mysql' );
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				 SET chats_count = chats_count + 1,
				     updated_at = %s
				 WHERE offer_hash = %s",
				$now,
				$hash
			)
		);
	}

	/**
	 * Aggregate statistics for admin dashboard
	 *
	 * @return array
	 */
	public static function get_stats() {
		global $wpdb;
		self::ensure_table();

		$table = self::table_name();
		$row   = $wpdb->get_row(
			"SELECT
				COUNT(*) AS total,
				SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) AS ready_count,
				SUM(CASE WHEN status IN ('sent', 'clicked') THEN 1 ELSE 0 END) AS sent_count,
				SUM(clicks_count) AS total_clicks,
				SUM(chats_count) AS total_chats
			 FROM {$table}",
			ARRAY_A
		);

		return array(
			'total'        => (int) ( $row['total'] ?? 0 ),
			'ready_count'  => (int) ( $row['ready_count'] ?? 0 ),
			'sent_count'   => (int) ( $row['sent_count'] ?? 0 ),
			'total_clicks' => (int) ( $row['total_clicks'] ?? 0 ),
			'total_chats'  => (int) ( $row['total_chats'] ?? 0 ),
		);
	}

	/**
	 * Normalize and hydrate DB row with decoded JSON arrays and computed offer URL
	 *
	 * @param array $row
	 * @return array
	 */
	private static function hydrate_row( array $row ) {
		$starters = json_decode( (string) ( $row['ai_starters_json'] ?? '[]' ), true );
		$buttons  = json_decode( (string) ( $row['ai_buttons_json'] ?? '[]' ), true );
		$sources  = json_decode( (string) ( $row['sources_json'] ?? '[]' ), true );

		$row['id']           = (int) $row['id'];
		$row['clicks_count'] = (int) ( $row['clicks_count'] ?? 0 );
		$row['chats_count']  = (int) ( $row['chats_count'] ?? 0 );
		$row['ai_starters']  = is_array( $starters ) ? $starters : array();
		$row['ai_buttons']   = is_array( $buttons ) ? $buttons : array();
		$row['sources']      = is_array( $sources ) ? $sources : array();
		$row['offer_url']    = self::build_offer_url( $row['offer_hash'], $row['language'] ?? 'fi' );
		$row['categories_list'] = array_values( array_filter( array_map( 'trim', explode( ',', (string) ( $row['offer_categories'] ?? '' ) ) ) ) );

		return $row;
	}

	/**
	 * Sanitize offer categories
	 *
	 * @param string|array $categories
	 * @return string
	 */
	public static function sanitize_categories( $categories ) {
		$allowed = array( 'tuotteet', 'palvelut', 'pelit', 'lahjoitus', 'affiliate' );
		if ( is_string( $categories ) ) {
			if ( 'all' === trim( strtolower( $categories ) ) || '' === trim( $categories ) ) {
				return implode( ',', $allowed );
			}
			$categories = explode( ',', $categories );
		}
		if ( ! is_array( $categories ) ) {
			return implode( ',', $allowed );
		}
		$clean = array();
		foreach ( $categories as $cat ) {
			$c = sanitize_key( (string) $cat );
			if ( in_array( $c, $allowed, true ) && ! in_array( $c, $clean, true ) ) {
				$clean[] = $c;
			}
		}
		return ! empty( $clean ) ? implode( ',', $clean ) : implode( ',', $allowed );
	}
}
