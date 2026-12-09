<?php
/**
 * Admin Controller for Gemini AI Avatar Assistant
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gemini_Avatar_Admin {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// AJAX handlers
		add_action( 'wp_ajax_gemini_avatar_rebuild_index', array( $this, 'ajax_rebuild_index' ) );
		add_action( 'wp_ajax_gemini_avatar_test_api', array( $this, 'ajax_test_api' ) );
		add_action( 'wp_ajax_gemini_avatar_discover_fish_voices', array( $this, 'ajax_discover_fish_voices' ) );
		add_action( 'wp_ajax_gemini_avatar_test_fish_tts', array( $this, 'ajax_test_fish_tts' ) );

		// B2B Outreach & OpenAI Web Search AJAX handlers
		add_action( 'wp_ajax_gemini_outreach_search', array( $this, 'ajax_outreach_search' ) );
		add_action( 'wp_ajax_gemini_outreach_search_itewiki', array( $this, 'ajax_outreach_search_itewiki' ) );
		add_action( 'wp_ajax_gemini_outreach_search_tampere_ai', array( $this, 'ajax_outreach_search_tampere_ai' ) );
		add_action( 'wp_ajax_gemini_outreach_search_tampere_games', array( $this, 'ajax_outreach_search_tampere_games' ) );
		add_action( 'wp_ajax_gemini_outreach_research_one', array( $this, 'ajax_outreach_research_one' ) );
		add_action( 'wp_ajax_gemini_outreach_add_manual', array( $this, 'ajax_outreach_add_manual' ) );
		add_action( 'wp_ajax_gemini_outreach_list', array( $this, 'ajax_outreach_list' ) );
		add_action( 'wp_ajax_gemini_outreach_get', array( $this, 'ajax_outreach_get' ) );
		add_action( 'wp_ajax_gemini_outreach_update', array( $this, 'ajax_outreach_update' ) );
		add_action( 'wp_ajax_gemini_outreach_enrich', array( $this, 'ajax_outreach_enrich' ) );
		add_action( 'wp_ajax_gemini_outreach_generate', array( $this, 'ajax_outreach_generate' ) );
		add_action( 'wp_ajax_gemini_outreach_send', array( $this, 'ajax_outreach_send' ) );
		add_action( 'wp_ajax_gemini_outreach_test_smtp', array( $this, 'ajax_outreach_test_smtp' ) );
		add_action( 'wp_ajax_gemini_outreach_delete', array( $this, 'ajax_outreach_delete' ) );
	}

	public function add_menu_page() {
		add_options_page(
			'Gemini AI-avustaja',
			'Gemini AI-avustaja',
			'manage_options',
			'gemini-avatar-assistant',
			array( $this, 'render_settings_page' )
		);

		add_menu_page(
			'OpenAI B2B Yrityshaku & Markkinointi',
			'AI B2B Markkinointi',
			'manage_options',
			'gemini-avatar-outreach',
			array( $this, 'render_outreach_page' ),
			'dashicons-megaphone',
			58
		);

		add_submenu_page(
			'gemini-avatar-outreach',
			'Yrityshaku & Markkinointi',
			'Yrityshaku & Tarjoukset',
			'manage_options',
			'gemini-avatar-outreach',
			array( $this, 'render_outreach_page' )
		);

		add_submenu_page(
			'gemini-avatar-outreach',
			'Gemini AI-avustajan asetukset',
			'AI-avustajan asetukset',
			'manage_options',
			'gemini-avatar-assistant',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'gemini_avatar_settings_group', Gemini_Avatar_Settings::OPTION_KEY, array(
			'type'              => 'array',
			'sanitize_callback' => array( $this, 'sanitize_settings' ),
		) );
	}

	public function sanitize_settings( $input ) {
		$output = Gemini_Avatar_Settings::get_all();

		if ( isset( $input['api_key'] ) ) {
			$output['api_key'] = sanitize_text_field( trim( $input['api_key'] ) );
		}
		if ( isset( $input['chat_provider'] ) ) {
			$cp = sanitize_key( $input['chat_provider'] );
			$output['chat_provider'] = in_array( $cp, array( 'auto', 'openai', 'gemini' ), true ) ? $cp : 'auto';
		}
		if ( isset( $input['openai_chat_model'] ) ) {
			$ocm = sanitize_text_field( $input['openai_chat_model'] );
			$valid_ocm = array_keys( Gemini_Avatar_Settings::get_openai_chat_models() );
			$output['openai_chat_model'] = in_array( $ocm, $valid_ocm, true ) ? $ocm : 'gpt-4o-mini';
		}
		if ( isset( $input['openai_api_key'] ) ) {
			$output['openai_api_key'] = sanitize_text_field( trim( $input['openai_api_key'] ) );
		}
		if ( isset( $input['fish_audio_api_key'] ) ) {
			$output['fish_audio_api_key'] = sanitize_text_field( trim( $input['fish_audio_api_key'] ) );
		}
		if ( isset( $input['tts_provider'] ) ) {
			$output['tts_provider'] = in_array( $input['tts_provider'], array( 'fish_audio', 'gemini' ), true ) ? $input['tts_provider'] : 'fish_audio';
		}
		if ( isset( $input['fish_audio_model'] ) ) {
			$fm = sanitize_text_field( $input['fish_audio_model'] );
			$valid_fm = array_keys( Gemini_Avatar_Settings::get_fish_audio_models() );
			$output['fish_audio_model'] = in_array( $fm, $valid_fm, true ) ? $fm : 's3-pro';
		}
		if ( isset( $input['fish_voice_preset'] ) ) {
			$vp = sanitize_key( $input['fish_voice_preset'] );
			$output['fish_voice_preset'] = in_array( $vp, array( 'darth_vader', 'emperor_palpatine', 'mark_cash_emperor_hamliton' ), true ) ? $vp : 'darth_vader';
		}
		if ( isset( $input['fish_vader_reference_id'] ) ) {
			$output['fish_vader_reference_id'] = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $input['fish_vader_reference_id'] ) );
		}
		if ( isset( $input['fish_palpatine_reference_id'] ) ) {
			$output['fish_palpatine_reference_id'] = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $input['fish_palpatine_reference_id'] ) );
		}
		if ( isset( $input['fish_mark_cash_reference_id'] ) ) {
			$output['fish_mark_cash_reference_id'] = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $input['fish_mark_cash_reference_id'] ) );
		}
		$output['fish_enable_expression_tags'] = ! empty( $input['fish_enable_expression_tags'] ) ? 1 : 0;
		$output['fish_hide_tags_in_chat']      = ! empty( $input['fish_hide_tags_in_chat'] ) ? 1 : 0;
		if ( isset( $input['fish_expression_tags'] ) ) {
			$output['fish_expression_tags'] = sanitize_text_field( trim( (string) $input['fish_expression_tags'] ) );
		}
		if ( isset( $input['text_model'] ) ) {
			$text_model = sanitize_text_field( $input['text_model'] );
			$valid_text_models = array_keys( Gemini_Avatar_Settings::get_text_models() );
			$output['text_model'] = ( in_array( $text_model, $valid_text_models, true ) && false === strpos( $text_model, '1.5' ) && false === strpos( $text_model, '2.0' ) ) ? $text_model : 'gemini-3.8-flash';
		}
		if ( isset( $input['tts_model'] ) ) {
			$tts_model = sanitize_text_field( $input['tts_model'] );
			$valid_tts_models = array_keys( Gemini_Avatar_Settings::get_tts_models() );
			$output['tts_model'] = ( in_array( $tts_model, $valid_tts_models, true ) && false === strpos( $tts_model, '1.5' ) && false === strpos( $tts_model, '2.0' ) ) ? $tts_model : 'gemini-3.8-flash-tts';
		}
		if ( isset( $input['tts_voice'] ) ) {
			$tts_voice = sanitize_text_field( $input['tts_voice'] );
			$valid_voices = array_keys( Gemini_Avatar_Settings::get_tts_voices() );
			$output['tts_voice'] = in_array( $tts_voice, $valid_voices, true ) ? $tts_voice : 'Puck';
		}
		if ( isset( $input['assistant_name'] ) ) {
			$output['assistant_name'] = sanitize_text_field( $input['assistant_name'] );
		}
		if ( isset( $input['greeting_fi'] ) ) {
			$output['greeting_fi'] = sanitize_textarea_field( $input['greeting_fi'] );
		}
		if ( isset( $input['greeting_en'] ) ) {
			$output['greeting_en'] = sanitize_textarea_field( $input['greeting_en'] );
		}
		if ( isset( $input['greeting_ar'] ) ) {
			$output['greeting_ar'] = sanitize_textarea_field( $input['greeting_ar'] );
		}
		if ( isset( $input['default_language'] ) ) {
			$output['default_language'] = in_array( $input['default_language'], array( 'fi', 'en', 'ar' ), true ) ? $input['default_language'] : 'fi';
		}
		if ( isset( $input['avatar_type'] ) ) {
			$output['avatar_type'] = in_array( $input['avatar_type'], array( 'photo', 'svg' ), true ) ? $input['avatar_type'] : 'photo';
		}
		if ( isset( $input['avatar_image_url'] ) ) {
			$output['avatar_image_url'] = esc_url_raw( $input['avatar_image_url'] );
		}
		if ( isset( $input['avatar_image_id'] ) ) {
			$output['avatar_image_id'] = absint( $input['avatar_image_id'] );
		}
		if ( isset( $input['vader_avatar_url'] ) ) {
			$output['vader_avatar_url'] = esc_url_raw( trim( (string) $input['vader_avatar_url'] ) );
		}
		if ( isset( $input['palpatine_avatar_url'] ) ) {
			$output['palpatine_avatar_url'] = esc_url_raw( trim( (string) $input['palpatine_avatar_url'] ) );
		}
		if ( isset( $input['mark_cash_avatar_url'] ) ) {
			$output['mark_cash_avatar_url'] = esc_url_raw( trim( (string) $input['mark_cash_avatar_url'] ) );
		}

		// Knowledge base post types
		$output['included_post_types'] = ! empty( $input['included_post_types'] ) && is_array( $input['included_post_types'] )
			? array_map( 'sanitize_key', $input['included_post_types'] )
			: array();

		if ( isset( $input['approved_extra_knowledge'] ) ) {
			$output['approved_extra_knowledge'] = sanitize_textarea_field( $input['approved_extra_knowledge'] );
		}

		// Limits
		if ( isset( $input['max_answer_tokens'] ) ) {
			$output['max_answer_tokens'] = max( 100, min( 1000, absint( $input['max_answer_tokens'] ) ) );
		}
		if ( isset( $input['temperature'] ) ) {
			$output['temperature'] = max( 0.0, min( 1.0, (float) $input['temperature'] ) );
		}
		if ( isset( $input['rate_limit_per_minute'] ) ) {
			$output['rate_limit_per_minute'] = max( 1, min( 30, absint( $input['rate_limit_per_minute'] ) ) );
		}
		if ( isset( $input['rate_limit_per_hour'] ) ) {
			$output['rate_limit_per_hour'] = max( 5, min( 200, absint( $input['rate_limit_per_hour'] ) ) );
		}
		if ( isset( $input['max_input_chars'] ) ) {
			$output['max_input_chars'] = max( 50, min( 1000, absint( $input['max_input_chars'] ) ) );
		}

		// Toggles
		$output['enable_widget']      = ! empty( $input['enable_widget'] ) ? 1 : 0;
		$output['enable_speech']      = ! empty( $input['enable_speech'] ) ? 1 : 0;
		$output['enable_voice_input'] = ! empty( $input['enable_voice_input'] ) ? 1 : 0;

		// Privacy
		if ( isset( $input['privacy_notice'] ) ) {
			$output['privacy_notice'] = sanitize_textarea_field( $input['privacy_notice'] );
		}
		if ( isset( $input['privacy_policy_url'] ) ) {
			$output['privacy_policy_url'] = esc_url_raw( $input['privacy_policy_url'] );
		}

		// B2B Outreach & OpenAI Web Search settings
		if ( isset( $input['outreach_openai_model'] ) ) {
			$oai_model = sanitize_text_field( $input['outreach_openai_model'] );
			$valid_oai = array_keys( Gemini_Avatar_Settings::get_openai_models() );
			$output['outreach_openai_model'] = in_array( $oai_model, $valid_oai, true ) ? $oai_model : 'gpt-4.1';
		}
		if ( isset( $input['outreach_pro_model'] ) ) {
			$pro_model = sanitize_text_field( $input['outreach_pro_model'] );
			$valid_pro = array_keys( Gemini_Avatar_Settings::get_pro_models() );
			$output['outreach_pro_model'] = in_array( $pro_model, $valid_pro, true ) ? $pro_model : 'gemini-2.5-pro';
		}
		if ( isset( $input['outreach_landing_url'] ) ) {
			$output['outreach_landing_url'] = esc_url_raw( $input['outreach_landing_url'] );
		}
		if ( isset( $input['outreach_sender_name'] ) ) {
			$output['outreach_sender_name'] = sanitize_text_field( $input['outreach_sender_name'] );
		}
		if ( isset( $input['outreach_sender_email'] ) ) {
			$output['outreach_sender_email'] = sanitize_email( $input['outreach_sender_email'] );
		}
		if ( isset( $input['outreach_reply_to'] ) ) {
			$output['outreach_reply_to'] = sanitize_email( $input['outreach_reply_to'] );
		}

		// B2B Outreach SMTP Settings (scoped to offer emails)
		$output['outreach_smtp_enabled']           = ! empty( $input['outreach_smtp_enabled'] ) ? 1 : 0;
		$output['outreach_smtp_auth']              = ! empty( $input['outreach_smtp_auth'] ) ? 1 : 0;
		$output['outreach_smtp_allow_self_signed'] = ! empty( $input['outreach_smtp_allow_self_signed'] ) ? 1 : 0;

		if ( isset( $input['outreach_smtp_host'] ) ) {
			$output['outreach_smtp_host'] = sanitize_text_field( trim( (string) $input['outreach_smtp_host'] ) );
		}
		if ( isset( $input['outreach_smtp_port'] ) ) {
			$output['outreach_smtp_port'] = max( 1, min( 65535, absint( $input['outreach_smtp_port'] ) ) );
		}
		if ( isset( $input['outreach_smtp_encryption'] ) ) {
			$enc = strtolower( sanitize_key( (string) $input['outreach_smtp_encryption'] ) );
			$output['outreach_smtp_encryption'] = in_array( $enc, array( 'tls', 'ssl', 'none' ), true ) ? $enc : 'tls';
		}
		if ( isset( $input['outreach_smtp_username'] ) ) {
			$output['outreach_smtp_username'] = sanitize_text_field( trim( (string) $input['outreach_smtp_username'] ) );
		}
		if ( isset( $input['outreach_smtp_timeout'] ) ) {
			$output['outreach_smtp_timeout'] = max( 5, min( 60, absint( $input['outreach_smtp_timeout'] ) ) );
		}
		if ( ! empty( $input['outreach_smtp_clear_password'] ) ) {
			$output['outreach_smtp_password'] = '';
		} elseif ( isset( $input['outreach_smtp_password'] ) && '' !== trim( (string) $input['outreach_smtp_password'] ) ) {
			$output['outreach_smtp_password'] = Gemini_Avatar_Settings::encrypt_secret( (string) $input['outreach_smtp_password'] );
		}

		foreach ( array( 'outreach_catalog_tuotteet', 'outreach_catalog_palvelut', 'outreach_catalog_pelit', 'outreach_catalog_lahjoitus', 'outreach_catalog_affiliate' ) as $cat_key ) {
			if ( isset( $input[ $cat_key ] ) ) {
				$output[ $cat_key ] = sanitize_textarea_field( $input[ $cat_key ] );
			}
		}

		return $output;
	}

	public function enqueue_assets( $hook ) {
		$is_settings = ( 'settings_page_gemini-avatar-assistant' === $hook || false !== strpos( (string) $hook, 'page_gemini-avatar-assistant' ) );
		$is_outreach = ( 'toplevel_page_gemini-avatar-outreach' === $hook );

		if ( ! $is_settings && ! $is_outreach ) {
			return;
		}

		wp_enqueue_style(
			'gemini-avatar-admin-css',
			GEMINI_AVATAR_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			GEMINI_AVATAR_VERSION
		);

		if ( $is_settings ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'gemini-avatar-admin-js',
				GEMINI_AVATAR_PLUGIN_URL . 'admin/js/admin.js',
				array( 'jquery' ),
				GEMINI_AVATAR_VERSION,
				true
			);

			wp_localize_script( 'gemini-avatar-admin-js', 'geminiAvatarAdmin', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gemini_avatar_admin_nonce' ),
			) );
		}

		if ( $is_outreach ) {
			wp_enqueue_style(
				'gemini-avatar-outreach-css',
				GEMINI_AVATAR_PLUGIN_URL . 'admin/css/outreach.css',
				array( 'gemini-avatar-admin-css' ),
				GEMINI_AVATAR_VERSION
			);
			wp_enqueue_script(
				'gemini-avatar-outreach-js',
				GEMINI_AVATAR_PLUGIN_URL . 'admin/js/outreach.js',
				array( 'jquery' ),
				GEMINI_AVATAR_VERSION,
				true
			);

			wp_localize_script( 'gemini-avatar-outreach-js', 'geminiOutreachAdmin', array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'gemini_avatar_admin_nonce' ),
				'settingsUrl' => admin_url( 'options-general.php?page=gemini-avatar-assistant#tab-outreach' ),
			) );
		}
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include GEMINI_AVATAR_PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	public function render_outreach_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Gemini_Avatar_Outreach_DB::ensure_table();
		include GEMINI_AVATAR_PLUGIN_DIR . 'admin/views/outreach-page.php';
	}

	/**
	 * AJAX Rebuild Index
	 */
	public function ajax_rebuild_index() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$chunks = Gemini_Avatar_Knowledge_Base::build_index();
		$stats  = Gemini_Avatar_Knowledge_Base::get_stats();

		wp_send_json_success( array(
			'message' => sprintf( 'Tietopohja päivitetty onnistuneesti! Indeksoitiin %d sisältökohdetta.', count( $chunks ) ),
			'stats'   => $stats,
		) );
	}

	/**
	 * AJAX Test API
	 */
	public function ajax_test_api() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$start = microtime( true );
		$ans = Gemini_Avatar_Gemini_Client::generate_answer(
			'Mitä tuotteita ja palveluita i4ware Software tarjoaa?',
			array(),
			'i4ware Software tarjoaa Timesheet for Jira -sovelluksia (Railroad, Healthcare, Cities), web-hotellipalveluita, räätälöityä ohjelmistokehitystä ja verkkosivuston mainospaikkoja.'
		);
		$time_text = round( microtime( true ) - $start, 2 );

		if ( empty( $ans['success'] ) ) {
			wp_send_json_error( array(
				'message' => 'Tekstimallin testikutsu epäonnistui: ' . ( $ans['error'] ?? 'Tuntematon virhe' ),
			) );
		}

		// Test TTS (Fish Audio default or Gemini TTS)
		$start_tts = microtime( true );
		$tts = Gemini_Avatar_API_Endpoint::synthesize_speech( 'Hei, i4ware Softwaren puhesynteesi toimii loistavasti!' );
		$time_tts = round( microtime( true ) - $start_tts, 2 );

		$tts_ok = ! empty( $tts['success'] );

		wp_send_json_success( array(
			'message'     => 'API-yhteys toimii onnistuneesti!',
			'text_time'   => $time_text . ' s',
			'text_sample' => $ans['text'],
			'tts_ok'      => $tts_ok,
			'tts_time'    => $tts_ok ? ( $time_tts . ' s' ) : null,
			'tts_voice'   => $tts_ok ? ( $tts['voice_label'] ?? ( $tts['provider'] ?? 'TTS' ) ) : null,
			'tts_error'   => $tts_ok ? null : ( $tts['error'] ?? 'TTS epäonnistui' ),
		) );
	}

	/**
	 * AJAX: Auto-discover Darth Vader & Emperor Palpatine voice reference IDs from Fish Audio
	 */
	public function ajax_discover_fish_voices() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		// Optionally save freshly typed Fish Audio API key before discovery
		$typed_key = sanitize_text_field( trim( (string) wp_unslash( $_POST['fish_api_key'] ?? '' ) ) );
		if ( ! empty( $typed_key ) ) {
			Gemini_Avatar_Settings::update_all( array( 'fish_audio_api_key' => $typed_key ) );
		}

		$res = Gemini_Avatar_Fish_Audio_Client::discover_all_voices();
		if ( empty( $res['success'] ) ) {
			$err = $res['darth_vader']['error'] ?? ( $res['emperor_palpatine']['error'] ?? ( $res['mark_cash_emperor_hamliton']['error'] ?? 'Fish Audio -äänien haku epäonnistui.' ) );
			wp_send_json_error( array( 'message' => $err ) );
		}

		wp_send_json_success( array(
			'message'                    => 'Fish Audio -äänimallit (Darth Vader, Emperor Palpatine & MARK Cash Emperor HAMLITON) haettu ja tallennettu!',
			'darth_vader'                => $res['darth_vader'],
			'emperor_palpatine'          => $res['emperor_palpatine'],
			'mark_cash_emperor_hamliton' => $res['mark_cash_emperor_hamliton'],
		) );
	}

	/**
	 * AJAX: Test Fish Audio TTS live for Darth Vader, Emperor Palpatine, or MARK Cash Emperor HAMLITON
	 */
	public function ajax_test_fish_tts() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$voice = sanitize_key( (string) wp_unslash( $_POST['voice'] ?? 'darth_vader' ) );
		if ( ! in_array( $voice, array( 'darth_vader', 'emperor_palpatine', 'mark_cash_emperor_hamliton' ), true ) ) {
			$voice = 'darth_vader';
		}

		// Persist any unsaved key/ref IDs typed in settings before running test
		$updates = array();
		$typed_key = sanitize_text_field( trim( (string) wp_unslash( $_POST['fish_api_key'] ?? '' ) ) );
		if ( ! empty( $typed_key ) ) {
			$updates['fish_audio_api_key'] = $typed_key;
		}
		$typed_vader = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) wp_unslash( $_POST['vader_id'] ?? '' ) ) );
		if ( ! empty( $typed_vader ) ) {
			$updates['fish_vader_reference_id'] = $typed_vader;
		}
		$typed_palp = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) wp_unslash( $_POST['palpatine_id'] ?? '' ) ) );
		if ( ! empty( $typed_palp ) ) {
			$updates['fish_palpatine_reference_id'] = $typed_palp;
		}
		$typed_mark_cash = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) wp_unslash( $_POST['mark_cash_id'] ?? '' ) ) );
		if ( ! empty( $typed_mark_cash ) ) {
			$updates['fish_mark_cash_reference_id'] = $typed_mark_cash;
		}
		if ( ! empty( $updates ) ) {
			Gemini_Avatar_Settings::update_all( $updates );
		}

		if ( 'emperor_palpatine' === $voice ) {
			$sample_text = '[chuckling] Tervetuloa i4ware Softwaren verkkosivustolle. [whispering] Kaikki etenee täsmälleen suunnitelman mukaisesti. [laughing] Tutustu tuotteisiimme, palveluihimme ja peleihimme! [audience laughing]';
		} elseif ( 'mark_cash_emperor_hamliton' === $voice ) {
			$sample_text = '[chuckling] Tervetuloa i4ware Softwaren valtakuntaan! [laughing] MARK Cash Emperor HAMLITON esittelee teille parhaat tuotteet, palvelut ja kumppanuudet. [whispering] Kuinka voin auttaa yritystänne tänään?';
		} else {
			$sample_text = '[breathy] Tervetuloa i4ware Softwarelle. [sighing] Voima on vahva näissä tuotteissa, palveluissa ja peleissä. [whispering] Kuinka voin auttaa yritystänne tänään? [chuckling]';
		}

		$start = microtime( true );
		$tts   = Gemini_Avatar_Fish_Audio_Client::generate_tts( $sample_text, $voice );
		$time  = round( microtime( true ) - $start, 2 );

		if ( empty( $tts['success'] ) ) {
			wp_send_json_error( array( 'message' => $tts['error'] ?? 'Fish Audio -testi epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message'      => sprintf( 'Fish Audio (%s) toimii! Viive: %s s (malli: %s)', $tts['voice_label'], $time, $tts['model'] ),
			'audio_base64' => $tts['audio_base64'],
			'mime_type'    => $tts['mime_type'],
			'reference_id' => $tts['reference_id'],
			'voice'        => $voice,
		) );
	}

	/**
	 * AJAX: Search companies by industry via Gemini AI Pro + Google Search
	 */
	public function ajax_outreach_search() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$result = Gemini_Avatar_Outreach_Engine::search_companies_by_industry( array(
			'industry'         => wp_unslash( $_POST['industry'] ?? '' ),
			'region'           => wp_unslash( $_POST['region'] ?? 'Suomi' ),
			'keywords'         => wp_unslash( $_POST['keywords'] ?? '' ),
			'count'            => absint( $_POST['count'] ?? 5 ),
			'target_role'      => wp_unslash( $_POST['target_role'] ?? 'auto' ),
			'language'         => wp_unslash( $_POST['language'] ?? 'fi' ),
			'offer_categories' => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
		) );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Yrityshaku epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Löydettiin ja tallennettiin %d yritystä mallilla %s!', $result['count'], $result['model'] ),
			'offers'  => $result['offers'],
			'sources' => $result['sources'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Search companies from Ite wiki (https://www.itewiki.fi/yritykset)
	 */
	public function ajax_outreach_search_itewiki() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$result = Gemini_Avatar_Outreach_Engine::search_itewiki_companies( array(
			'query'            => wp_unslash( $_POST['query'] ?? '' ),
			'city'             => wp_unslash( $_POST['city'] ?? '' ),
			'count'            => absint( $_POST['count'] ?? 5 ),
			'page'             => absint( $_POST['page'] ?? 1 ),
			'target_role'      => wp_unslash( $_POST['target_role'] ?? 'auto' ),
			'language'         => wp_unslash( $_POST['language'] ?? 'fi' ),
			'offer_categories' => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
		) );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Ite wiki -yrityshaku epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Löydettiin ja tallennettiin %d uutta yritystä Ite wikistä (itewiki.fi/yritykset, malli: %s)!', $result['count'], $result['model'] ),
			'offers'  => $result['offers'],
			'sources' => $result['sources'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Search companies from Tampere.AI Ecosystem Members (https://tampere.ai/fi/ekosysteemin-jasenet/)
	 */
	public function ajax_outreach_search_tampere_ai() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$result = Gemini_Avatar_Outreach_Engine::search_tampere_ai_companies( array(
			'query'            => wp_unslash( $_POST['query'] ?? '' ),
			'count'            => absint( $_POST['count'] ?? 5 ),
			'page'             => absint( $_POST['page'] ?? 1 ),
			'target_role'      => wp_unslash( $_POST['target_role'] ?? 'auto' ),
			'language'         => wp_unslash( $_POST['language'] ?? 'fi' ),
			'offer_categories' => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
		) );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Tampere.AI-yrityshaku epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Löydettiin ja tallennettiin %d uutta yritystä Tampere.AI-ekosysteemistä (malli: %s)!', $result['count'], $result['model'] ),
			'offers'  => $result['offers'],
			'sources' => $result['sources'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Search game companies from Tampere Game Hub (https://tampere.games)
	 */
	public function ajax_outreach_search_tampere_games() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$result = Gemini_Avatar_Outreach_Engine::search_tampere_games_companies( array(
			'query'            => wp_unslash( $_POST['query'] ?? '' ),
			'count'            => absint( $_POST['count'] ?? 5 ),
			'page'             => absint( $_POST['page'] ?? 1 ),
			'target_role'      => wp_unslash( $_POST['target_role'] ?? 'auto' ),
			'language'         => wp_unslash( $_POST['language'] ?? 'fi' ),
			'offer_categories' => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
		) );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Tampere.Games-peliyhtiöhaku epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Löydettiin ja tallennettiin %d uutta peliyhtiötä sivustolta tampere.games (malli: %s)!', $result['count'], $result['model'] ),
			'offers'  => $result['offers'],
			'sources' => $result['sources'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Research single company via Gemini AI Pro + Google Search
	 */
	public function ajax_outreach_research_one() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$query  = wp_unslash( $_POST['query'] ?? '' );
		$result = Gemini_Avatar_Outreach_Engine::research_single_company( $query, array(
			'target_role'      => wp_unslash( $_POST['target_role'] ?? 'auto' ),
			'language'         => wp_unslash( $_POST['language'] ?? 'fi' ),
			'offer_categories' => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
		) );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Yrityksen analysointi epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Yritys "%s" tutkittu ja lisätty listalle!', $result['offer']['company_name'] ),
			'offer'   => $result['offer'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Add a company manually
	 */
	public function ajax_outreach_add_manual() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$record = Gemini_Avatar_Outreach_DB::create_offer( array(
			'company_name'        => wp_unslash( $_POST['company_name'] ?? '' ),
			'industry'            => wp_unslash( $_POST['industry'] ?? '' ),
			'region'              => wp_unslash( $_POST['region'] ?? 'Suomi' ),
			'website'             => wp_unslash( $_POST['website'] ?? '' ),
			'company_description' => wp_unslash( $_POST['company_description'] ?? '' ),
			'what_they_sell'      => wp_unslash( $_POST['what_they_sell'] ?? '' ),
			'recipient_role'      => wp_unslash( $_POST['recipient_role'] ?? 'info' ),
			'recipient_name'      => wp_unslash( $_POST['recipient_name'] ?? '' ),
			'recipient_email'     => wp_unslash( $_POST['recipient_email'] ?? '' ),
			'info_email'          => ( 'info' === ( $_POST['recipient_role'] ?? 'info' ) ) ? wp_unslash( $_POST['recipient_email'] ?? '' ) : '',
			'ceo_email'           => ( 'ceo' === ( $_POST['recipient_role'] ?? '' ) ) ? wp_unslash( $_POST['recipient_email'] ?? '' ) : '',
			'cto_email'           => ( 'cto' === ( $_POST['recipient_role'] ?? '' ) ) ? wp_unslash( $_POST['recipient_email'] ?? '' ) : '',
			'offer_categories'    => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
			'language'            => wp_unslash( $_POST['language'] ?? 'fi' ),
		) );

		if ( is_wp_error( $record ) ) {
			wp_send_json_error( array( 'message' => $record->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message' => 'Yritys lisätty onnistuneesti!',
			'offer'   => $record,
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: List saved offers & stats
	 */
	public function ajax_outreach_list() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$status = sanitize_key( $_POST['status'] ?? 'all' );
		$search = sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) );

		wp_send_json_success( array(
			'offers' => Gemini_Avatar_Outreach_DB::list_offers( array(
				'status' => $status,
				'search' => $search,
				'limit'  => 150,
			) ),
			'stats'  => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Get single offer details
	 */
	public function ajax_outreach_get() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$id    = absint( $_POST['id'] ?? 0 );
		$offer = Gemini_Avatar_Outreach_DB::get_by_id( $id );
		if ( ! $offer ) {
			wp_send_json_error( array( 'message' => 'Tarjousta ei löytynyt.' ) );
		}

		wp_send_json_success( array( 'offer' => $offer ) );
	}

	/**
	 * AJAX: Update offer fields
	 */
	public function ajax_outreach_update() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$id = absint( $_POST['id'] ?? 0 );
		$starters_raw = wp_unslash( $_POST['ai_starters'] ?? '' );
		$starters = array();
		if ( is_string( $starters_raw ) ) {
			foreach ( preg_split( '/\r?\n/', $starters_raw ) as $line ) {
				$line = trim( $line );
				if ( '' !== $line ) {
					$starters[] = sanitize_text_field( $line );
				}
			}
		}

		$payload = array(
			'company_name'        => wp_unslash( $_POST['company_name'] ?? '' ),
			'industry'            => wp_unslash( $_POST['industry'] ?? '' ),
			'website'             => wp_unslash( $_POST['website'] ?? '' ),
			'company_description' => wp_unslash( $_POST['company_description'] ?? '' ),
			'what_they_sell'      => wp_unslash( $_POST['what_they_sell'] ?? '' ),
			'recipient_role'      => wp_unslash( $_POST['recipient_role'] ?? 'info' ),
			'recipient_name'      => wp_unslash( $_POST['recipient_name'] ?? '' ),
			'recipient_email'     => wp_unslash( $_POST['recipient_email'] ?? '' ),
			'offer_categories'    => wp_unslash( $_POST['offer_categories'] ?? 'all' ),
			'language'            => wp_unslash( $_POST['language'] ?? 'fi' ),
			'email_subject'       => wp_unslash( $_POST['email_subject'] ?? '' ),
			'email_body'          => wp_unslash( $_POST['email_body'] ?? '' ),
			'ai_greeting'         => wp_unslash( $_POST['ai_greeting'] ?? '' ),
			'ai_offer_pitch'      => wp_unslash( $_POST['ai_offer_pitch'] ?? '' ),
			'ai_starters'         => array_slice( $starters, 0, 4 ),
		);

		$updated = Gemini_Avatar_Outreach_DB::update_offer( $id, $payload );
		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message' => 'Muutokset tallennettu!',
			'offer'   => $updated,
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Enrich a saved company's info@, CEO (TJ), and CTO contacts via website scraping + OpenAI Web Search
	 */
	public function ajax_outreach_enrich() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$id     = absint( $_POST['id'] ?? 0 );
		$result = Gemini_Avatar_Outreach_Engine::enrich_offer_contacts( $id );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Yhteystietojen haku epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => $result['message'],
			'offer'   => $result['offer'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Generate tailored marketing email & AI assistant offer for a company
	 */
	public function ajax_outreach_generate() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$id     = absint( $_POST['id'] ?? 0 );
		$result = Gemini_Avatar_Outreach_Engine::generate_tailored_offer( $id );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Tarjousviestin luonti epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Räätälöity viesti ja AI-tarjous luotu mallilla %s!', $result['model'] ),
			'offer'   => $result['offer'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Send marketing email via wp_mail / SMTP
	 */
	public function ajax_outreach_send() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$id     = absint( $_POST['id'] ?? 0 );
		$result = Gemini_Avatar_Outreach_Engine::send_offer_email( $id );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'Sähköpostin lähetys epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => $result['message'],
			'offer'   => $result['offer'],
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}

	/**
	 * AJAX: Test B2B outreach SMTP settings with a live test email
	 */
	public function ajax_outreach_test_smtp() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$to = sanitize_email( (string) wp_unslash( $_POST['test_to'] ?? '' ) );
		$overrides = array(
			'enabled'           => ! empty( $_POST['smtp_enabled'] ),
			'host'              => sanitize_text_field( (string) wp_unslash( $_POST['smtp_host'] ?? '' ) ),
			'port'              => absint( $_POST['smtp_port'] ?? 587 ),
			'encryption'        => sanitize_key( (string) wp_unslash( $_POST['smtp_encryption'] ?? 'tls' ) ),
			'auth'              => ! empty( $_POST['smtp_auth'] ),
			'username'          => sanitize_text_field( (string) wp_unslash( $_POST['smtp_username'] ?? '' ) ),
			'password'          => (string) wp_unslash( $_POST['smtp_password'] ?? '' ),
			'allow_self_signed' => ! empty( $_POST['smtp_allow_self_signed'] ),
			'sender_name'       => sanitize_text_field( (string) wp_unslash( $_POST['sender_name'] ?? '' ) ),
			'sender_email'      => sanitize_email( (string) wp_unslash( $_POST['sender_email'] ?? '' ) ),
			'reply_to'          => sanitize_email( (string) wp_unslash( $_POST['reply_to'] ?? '' ) ),
		);

		$result = Gemini_Avatar_Outreach_Engine::send_test_smtp_email( $to, $overrides );
		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? 'SMTP-testi epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => $result['message'],
		) );
	}

	/**
	 * AJAX: Delete offer record
	 */
	public function ajax_outreach_delete() {
		check_ajax_referer( 'gemini_avatar_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Ei oikeuksia.' ) );
		}

		$id = absint( $_POST['id'] ?? 0 );
		if ( ! Gemini_Avatar_Outreach_DB::delete_offer( $id ) ) {
			wp_send_json_error( array( 'message' => 'Poistaminen epäonnistui.' ) );
		}

		wp_send_json_success( array(
			'message' => 'Yritys poistettu.',
			'stats'   => Gemini_Avatar_Outreach_DB::get_stats(),
		) );
	}
}
