<?php
/**
 * Public Front-End Controller for Gemini AI Avatar Assistant
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gemini_Avatar_Public {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Only enqueue and render if widget is enabled
		if ( Gemini_Avatar_Settings::get( 'enable_widget', 1 ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			add_action( 'wp_footer', array( $this, 'render_widget' ) );
		}
	}

	public static function get_current_language() {
		$settings = Gemini_Avatar_Settings::get_all();
		$lang     = ! empty( $settings['default_language'] ) ? $settings['default_language'] : 'fi';

		// 1. Check current queried post/page language in Polylang
		$queried_id = get_queried_object_id();
		if ( ! empty( $queried_id ) && function_exists( 'pll_get_post_language' ) ) {
			$post_lang = pll_get_post_language( $queried_id );
			if ( in_array( $post_lang, array( 'fi', 'en', 'ar' ), true ) ) {
				return $post_lang;
			}
		}

		// 2. Check Polylang global current language
		if ( function_exists( 'pll_current_language' ) ) {
			$pll_lang = pll_current_language();
			if ( in_array( $pll_lang, array( 'fi', 'en', 'ar' ), true ) ) {
				$lang = $pll_lang;
			}
		}

		// 3. Fallback: inspect request URI path for /(ar|en)/
		if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			if ( preg_match( '#/(ar|en)(/|$)#i', $uri, $matches ) ) {
				$matched = strtolower( $matches[1] );
				if ( in_array( $matched, array( 'fi', 'en', 'ar' ), true ) ) {
					return $matched;
				}
			}
		}

		return $lang;
	}

	public function enqueue_assets() {
		wp_enqueue_style(
			'gemini-avatar-widget-css',
			GEMINI_AVATAR_PLUGIN_URL . 'public/css/avatar-widget.css',
			array(),
			GEMINI_AVATAR_VERSION
		);

		wp_enqueue_script(
			'gemini-avatar-widget-js',
			GEMINI_AVATAR_PLUGIN_URL . 'public/js/avatar-widget.js',
			array(),
			GEMINI_AVATAR_VERSION,
			true
		);

		$settings = Gemini_Avatar_Settings::get_all();

		// Detect current language (Polylang post, global, URI, or default)
		$current_lang = self::get_current_language();

		$base_name = ! empty( $settings['assistant_name'] ) ? $settings['assistant_name'] : 'i4ware AI -avustaja';
		$en_name   = in_array( $base_name, array( 'i4ware AI -avustaja', 'i4ware Software AI-avustaja' ), true ) ? 'i4ware AI Assistant' : $base_name;
		$ar_name   = in_array( $base_name, array( 'i4ware AI -avustaja', 'i4ware Software AI-avustaja' ), true ) ? 'مساعد i4ware الذكي' : $base_name;

		$greeting_ar = ! empty( $settings['greeting_ar'] ) ? $settings['greeting_ar'] : 'مرحباً! أنا المساعد الذكي لموقع i4ware Software. يسعدني مساعدتك في استكشاف منتجاتنا، وخدماتنا، وأسعارنا، وخيارات الطلب مثل المساحات الإعلانية والاشتراكات الشهرية وتطبيقات Atlassian Marketplace. كيف يمكنني مساعدتك اليوم؟';
		if ( 'ar' === $current_lang ) {
			$greeting = $greeting_ar;
		} elseif ( 'en' === $current_lang ) {
			$greeting = $settings['greeting_en'];
		} else {
			$greeting = $settings['greeting_fi'];
		}

		$i18n_languages = array(
			'fi' => array(
				'assistantName'   => $base_name,
				'greeting'        => $settings['greeting_fi'],
				'ready'           => 'Valmiina',
				'thinking'        => 'Muodostaa vastausta...',
				'speaking'        => 'Puhuu...',
				'error'           => 'Virhe',
				'soundOn'         => 'Puhe päällä',
				'soundOff'        => 'Puhe pois',
				'stopSpeech'      => 'Pysäytä puhe',
				'replay'          => 'Kuuntele vastaus',
				'newChat'         => 'Aloita alusta',
				'minimize'        => 'Pienennä',
				'close'           => 'Sulje',
				'inputPlaceholder'=> 'Kysy i4waren tuotteista, palveluista tai tilauksista...',
				'send'            => 'Lähetä',
				'listening'       => 'Kuunnellaan... Puhu mikrofoniin',
				'micPermission'   => 'Mikrofonin käyttö estetty selaimessa.',
				'sources'         => 'Lähteet:',
				'speechLang'      => 'fi-FI',
				'direction'       => 'ltr',
				'starters'        => array(
					'Mitä i4ware Software tekee ja mitä voi ostaa?',
					'Miten mainospaikan tilaus ja PayPal-maksu toimivat?',
					'Mitä eroa on kuukausitilauksella ja kertamaksulla?',
					'Miten voin ostaa Timesheet for Jira -sovelluksen?',
				),
			),
			'en' => array(
				'assistantName'   => $en_name,
				'greeting'        => $settings['greeting_en'],
				'ready'           => 'Ready',
				'thinking'        => 'Formulating answer...',
				'speaking'        => 'Speaking...',
				'error'           => 'Error',
				'soundOn'         => 'Sound ON',
				'soundOff'        => 'Sound OFF',
				'stopSpeech'      => 'Stop speech',
				'replay'          => 'Listen to answer',
				'newChat'         => 'New conversation',
				'minimize'        => 'Minimize',
				'close'           => 'Close',
				'inputPlaceholder'=> 'Ask about i4ware products, services or orders...',
				'send'            => 'Send',
				'listening'       => 'Listening... Speak into microphone',
				'micPermission'   => 'Microphone permission denied in browser.',
				'sources'         => 'Sources:',
				'speechLang'      => 'en-US',
				'direction'       => 'ltr',
				'starters'        => array(
					'What does i4ware Software do and what can I buy?',
					'How do advertising space orders and PayPal payments work?',
					'What is the difference between a subscription and one-time payment?',
					'How can I purchase the Timesheet for Jira app?',
				),
			),
			'ar' => array(
				'assistantName'   => $ar_name,
				'greeting'        => $greeting_ar,
				'ready'           => 'جاهز',
				'thinking'        => 'جاري صياغة الإجابة...',
				'speaking'        => 'يتحدث...',
				'error'           => 'خطأ',
				'soundOn'         => 'تشغيل الصوت',
				'soundOff'        => 'كتم الصوت',
				'stopSpeech'      => 'إيقاف الصوت',
				'replay'          => 'استمع للإجابة',
				'newChat'         => 'محادثة جديدة',
				'minimize'        => 'تصغير',
				'close'           => 'إغلاق',
				'inputPlaceholder'=> 'اسأل عن منتجات i4ware أو الخدمات أو خيارات الطلب...',
				'send'            => 'إرسال',
				'listening'       => 'جاري الاستماع... يرجى التحدث في الميكروفون',
				'micPermission'   => 'تم رفض إذن الوصول إلى الميكروفون في المتصفح.',
				'sources'         => 'المصادر:',
				'speechLang'      => 'ar-SA',
				'direction'       => 'rtl',
				'starters'        => array(
					'ماذا تقدم i4ware Software وما الذي يمكنني شراؤه؟',
					'كيف تعمل طلبات المساحات الإعلانية والدفع عبر باي بال؟',
					'ما الفرق بين الاشتراك الشهري والدفع لمرة واحدة؟',
					'كيف يمكنني شراء تطبيق Timesheet for Jira؟',
				),
			),
		);

		$active_i18n = $i18n_languages[ $current_lang ] ?? $i18n_languages['fi'];

		wp_localize_script( 'gemini-avatar-widget-js', 'geminiAvatarConfig', array(
			'apiUrl'         => esc_url_raw( rest_url( 'gemini-avatar/v1/chat' ) ),
			'ttsUrl'         => esc_url_raw( rest_url( 'gemini-avatar/v1/tts' ) ),
			'offerApiBase'   => esc_url_raw( rest_url( 'gemini-avatar/v1/offer/' ) ),
			'nonce'          => wp_create_nonce( 'wp_rest' ),
			'assistantName'  => esc_html( $settings['assistant_name'] ),
			'greeting'       => esc_html( $greeting ),
			'currentLang'    => esc_attr( $current_lang ),
			'languages'      => $i18n_languages,
			'avatarType'     => esc_attr( $settings['avatar_type'] ),
			'avatarImageUrl' => esc_url( $settings['avatar_image_url'] ),
			'voiceAvatars'   => array(
				'darth_vader'                => esc_url( Gemini_Avatar_Settings::get_voice_avatar_url( 'darth_vader' ) ),
				'emperor_palpatine'          => esc_url( Gemini_Avatar_Settings::get_voice_avatar_url( 'emperor_palpatine' ) ),
				'mark_cash_emperor_hamliton' => esc_url( Gemini_Avatar_Settings::get_voice_avatar_url( 'mark_cash_emperor_hamliton' ) ),
			),
			'enableSpeech'   => (bool) $settings['enable_speech'],
			'enableVoiceIn'  => (bool) $settings['enable_voice_input'],
			'ttsProvider'    => esc_attr( $settings['tts_provider'] ?? 'fish_audio' ),
			'defaultVoice'   => esc_attr( $settings['fish_voice_preset'] ?? 'darth_vader' ),
			'voices'         => array(
				'darth_vader'                => 'Darth Vader',
				'emperor_palpatine'          => 'Emperor Palpatine',
				'mark_cash_emperor_hamliton' => 'MARK Cash Emperor HAMLITON',
			),
			'maxChars'       => absint( $settings['max_input_chars'] ),
			'privacyNotice'  => esc_html( $settings['privacy_notice'] ),
			'privacyUrl'     => esc_url( $settings['privacy_policy_url'] ),
			'homeUrl'        => esc_url( home_url( '/' ) ),
			'i18n'           => $active_i18n,
		) );
	}

	public function render_widget() {
		$settings = Gemini_Avatar_Settings::get_all();
		include GEMINI_AVATAR_PLUGIN_DIR . 'public/views/widget-template.php';
	}
}
