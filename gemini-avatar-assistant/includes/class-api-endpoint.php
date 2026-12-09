<?php
/**
 * REST API Endpoints for Chat and TTS
 *
 * @package Gemini_Avatar_Assistant
 */

if (!defined('ABSPATH')) {
	exit;
}

class Gemini_Avatar_API_Endpoint
{

	const NAMESPACE = 'gemini-avatar/v1';

	/**
	 * Register REST routes
	 */
	public static function register_routes()
	{
		// Chat endpoint
		register_rest_route(self::NAMESPACE , '/chat', array(
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => array(__CLASS__, 'handle_chat'),
			'permission_callback' => array(__CLASS__, 'check_permissions'),
			'args' => array(
				'question' => array(
					'required' => true,
					'type' => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'generate_audio' => array(
					'required' => false,
					'type' => 'boolean',
					'default' => false,
				),
				'history' => array(
					'required' => false,
					'type' => 'array',
					'default' => array(),
				),
				'lang' => array(
					'required' => false,
					'type' => 'string',
					'default' => 'fi',
					'sanitize_callback' => 'sanitize_key',
				),
				'offer_hash' => array(
					'required' => false,
					'type' => 'string',
					'default' => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'voice' => array(
					'required' => false,
					'type' => 'string',
					'default' => '',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		));

		// Personalized Outreach Offer lookup by hash (#offer=<hash>)
		register_rest_route(self::NAMESPACE , '/offer/(?P<hash>[a-zA-Z0-9_-]+)', array(
			'methods' => WP_REST_Server::READABLE,
			'callback' => array(__CLASS__, 'handle_get_offer'),
			'permission_callback' => '__return_true',
			'args' => array(
				'hash' => array(
					'required' => true,
					'type' => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		));

		// Replay / Generate TTS endpoint
		register_rest_route(self::NAMESPACE , '/tts', array(
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => array(__CLASS__, 'handle_tts'),
			'permission_callback' => array(__CLASS__, 'check_permissions'),
			'args' => array(
				'text' => array(
					'required' => true,
					'type' => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'voice' => array(
					'required' => false,
					'type' => 'string',
					'default' => '',
					'sanitize_callback' => 'sanitize_key',
				),
				'lang' => array(
					'required' => false,
					'type' => 'string',
					'default' => 'fi',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		));
	}

	/**
	 * Permission and rate limiting callback
	 *
	 * @param WP_REST_Request $request
	 * @return bool|WP_Error
	 */
	public static function check_permissions($request)
	{
		// Verify WordPress REST Nonce
		$nonce = $request->get_header('X-WP-Nonce');
		if (empty($nonce) || !wp_verify_nonce($nonce, 'wp_rest')) {
			return new WP_Error(
				'rest_forbidden_nonce',
				'Virheellinen tai vanhentunut suojaustunniste (nonce). Lataa sivu uudelleen.',
				array('status' => 403)
			);
		}

		// Server-side rate limiting per anonymized IP hash
		$ip = !empty($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '127.0.0.1';
		$salt = wp_salt('auth');
		$ip_hash = hash('sha256', $ip . $salt);

		$limit_min = absint(Gemini_Avatar_Settings::get('rate_limit_per_minute', 5));
		$limit_hour = absint(Gemini_Avatar_Settings::get('rate_limit_per_hour', 30));

		// Minute check
		$min_transient_key = 'gemini_av_rpm_' . substr($ip_hash, 0, 24);
		$count_min = (int) get_transient($min_transient_key);
		if ($count_min >= $limit_min) {
			return new WP_Error(
				'rate_limit_minute',
				'Olet lähettänyt liian monta viestiä minuutin sisällä. Odota hetki ennen seuraavaa kysymystä.',
				array('status' => 429)
			);
		}

		// Hour check
		$hour_transient_key = 'gemini_av_rph_' . substr($ip_hash, 0, 24);
		$count_hour = (int) get_transient($hour_transient_key);
		if ($count_hour >= $limit_hour) {
			return new WP_Error(
				'rate_limit_hour',
				'Käyttörajasi tälle tunnille on täyttynyt. Yritä myöhemmin uudelleen.',
				array('status' => 429)
			);
		}

		// Increment rate limit counters
		set_transient($min_transient_key, $count_min + 1, 60);
		set_transient($hour_transient_key, $count_hour + 1, 3600);

		return true;
	}

	/**
	 * Handle incoming chat request
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public static function handle_chat($request)
	{
		$question = trim((string) $request->get_param('question'));
		$generate_audio = (bool) $request->get_param('generate_audio');
		$history = (array) $request->get_param('history');
		$lang = sanitize_key((string) $request->get_param('lang'));
		$offer_hash = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->get_param('offer_hash'));
		$requested_voice = sanitize_key((string) $request->get_param('voice'));

		if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
			$lang = 'fi';
		}

		$max_chars = absint(Gemini_Avatar_Settings::get('max_input_chars', 400));
		if (empty($question)) {
			$err = ('ar' === $lang) ? 'لا يمكن أن يكون السؤال فارغاً.' : (('en' === $lang) ? 'Question cannot be empty.' : 'Kysymys ei voi olla tyhjä.');
			return new WP_REST_Response(array(
				'success' => false,
				'error' => $err,
			), 400);
		}

		if (mb_strlen($question, 'UTF-8') > $max_chars) {
			$err = ('ar' === $lang) ? sprintf('الحد الأقصى لطول السؤال هو %d حرفاً.', $max_chars) : (('en' === $lang) ? sprintf('Maximum question length is %d characters.', $max_chars) : sprintf('Kysymyksen enimmäispituus on %d merkkiä.', $max_chars));
			return new WP_REST_Response(array(
				'success' => false,
				'error' => $err,
			), 400);
		}

		// Check if master widget is enabled
		if (!Gemini_Avatar_Settings::get('enable_widget', 1)) {
			$err = ('ar' === $lang) ? 'المساعد الذكي معطل مؤقتاً.' : (('en' === $lang) ? 'AI assistant is temporarily disabled.' : 'AI-avustaja on tilapäisesti pois käytöstä.');
			return new WP_REST_Response(array(
				'success' => false,
				'error' => $err,
			), 503);
		}

		// 1. Retrieve relevant knowledge excerpts in the requested language
		$context = Gemini_Avatar_Knowledge_Base::get_prompt_context($question, 6, $lang);

		// 1b. If visitor came via a personalized #offer=<hash> link, inject company-specific offer context
		$offer_context = '';
		$active_offer = null;
		if (!empty($offer_hash)) {
			$active_offer = Gemini_Avatar_Outreach_DB::get_by_hash($offer_hash);
			if ($active_offer) {
				Gemini_Avatar_Outreach_DB::record_chat($offer_hash);
				$offer_context = Gemini_Avatar_Outreach_Engine::build_ai_offer_context($active_offer, $lang);
			}
		}

		// 2. Generate text answer via OpenAI / Gemini in the requested language
		$answer_result = Gemini_Avatar_Gemini_Client::generate_answer(
			$question,
			$history,
			$context['context_text'],
			$lang,
			$offer_context,
			$requested_voice
		);
		// ---------------------------------------------------
		// NEW: Capture the raw answer exactly as returned by Gemini
		$raw_answer = '';
		if (!empty($answer_result['text'])) {
			$raw_answer = $answer_result['text'];
		} elseif (!empty($answer_result['answer'])) {
			$raw_answer = $answer_result['answer'];
		} elseif (!empty($answer_result['output_text'])) {
			// Some client libraries use `output_text`
			$raw_answer = $answer_result['output_text'];
		} elseif (!empty($answer_result['candidates']) && is_array($answer_result['candidates'])) {
			// Fallback to the first candidate's text (common Gemini JSON shape)
			$first = $answer_result['candidates'][0] ?? [];
			if (!empty($first['content']['parts'][0]['text'])) {
				$raw_answer = $first['content']['parts'][0]['text'];
			}
		}
		// OPTIONAL: Write the raw Gemini payload to the error log for debugging
		error_log('[Gemini Avatar] Raw answer payload: ' . var_export($answer_result, true));
		// ---------------------------------------------------
		// Parse buttons and clean answer
		$parsed_buttons = self::parse_action_buttons_from_text($raw_answer);

		if (empty($answer_result['success'])) {
			return new WP_REST_Response(array(
				'success' => false,
				'error' => $answer_result['error'] ?? 'Vastauksen luonti epäonnistui.',
			), 500);
		}

		$parsed_buttons = self::parse_action_buttons_from_text($raw_answer);
		$buttons = $parsed_buttons['buttons'];
		// Ensure Fish Audio emotion & effect tags ([whispering], [angry], [breathy], [sighing], [audience laughing], [chuckling], [laughing]) are present
		$speech_answer = Gemini_Avatar_Fish_Audio_Client::ensure_expression_tags($parsed_buttons['clean_text'], $requested_voice);
		// Show emotion & effect tags in visible chat bubble by default unless admin explicitly hides them
		$hide_tags_in_chat = (bool) Gemini_Avatar_Settings::get('fish_hide_tags_in_chat', 0);
		$clean_answer = $hide_tags_in_chat
			? Gemini_Avatar_Fish_Audio_Client::strip_expression_tags($speech_answer)
			: $speech_answer;

		// Fallback contextual action buttons if none were generated by Gemini
		if (empty($buttons)) {
			$offer_lang = !empty($active_offer['language']) ? $active_offer['language'] : 'fi';
			if (!empty($active_offer['ai_buttons']) && $offer_lang === $lang) {
				$buttons = array_slice($active_offer['ai_buttons'], 0, 3);
			} else {
				$buttons = self::generate_contextual_fallback_buttons($question . ' ' . $clean_answer, $lang);
			}
		}

		$audio_data = null;
		$audio_mime = null;
		$audio_error = null;
		$tts_voice_used = null;

		// 3. Generate speech if requested and enabled (Fish Audio Darth Vader / Emperor Palpatine / MARK Cash Emperor HAMLITON)
		$speech_enabled = (bool) Gemini_Avatar_Settings::get('enable_speech', 1);
		if ($generate_audio && $speech_enabled) {
			$tts_result = self::synthesize_speech($speech_answer, $requested_voice, $lang);
			if (!empty($tts_result['success'])) {
				$audio_data = $tts_result['audio_base64'];
				$audio_mime = $tts_result['mime_type'];
				$tts_voice_used = $tts_result['voice_label'] ?? ($tts_result['voice'] ?? null);
			} else {
				$audio_error = $tts_result['error'] ?? 'Puhesynteesi epäonnistui';
			}
		}

		return new WP_REST_Response(array(
			'success' => true,
			'text' => $clean_answer,
			'speech_text' => $speech_answer,
			'buttons' => $buttons,
			'sources' => $context['sources'],
			'audio_base64' => $audio_data,
			'mime_type' => $audio_mime,
			'audio_error' => $audio_error,
			'tts_voice' => $tts_voice_used,
		), 200);
	}

	/**
	 * Handle public lookup of a tailored B2B offer via #offer=<hash>
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public static function handle_get_offer($request)
	{
		$hash = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->get_param('hash'));
		if (empty($hash)) {
			return new WP_REST_Response(array(
				'success' => false,
				'error' => 'Virheellinen tarjoustunniste.',
			), 400);
		}

		$offer = Gemini_Avatar_Outreach_DB::get_by_hash($hash);
		if (!$offer) {
			return new WP_REST_Response(array(
				'success' => false,
				'error' => 'Tarjousta ei löytynyt tai linkki on vanhentunut.',
			), 404);
		}

		// Record visit click analytics
		Gemini_Avatar_Outreach_DB::record_click($hash);

		$lang = !empty($offer['language']) ? $offer['language'] : 'fi';
		$company = (string) ($offer['company_name'] ?? '');

		// Build localized offer greetings, starters, and buttons for FI, EN, and AR so switching language works seamlessly
		$default_localized = array(
			'fi' => array(
				'greeting' => sprintf(
					'Tervetuloa %s! Olen i4ware Softwaren juuri teille räätälöity AI-avustaja. Olen perehtynyt toimialaanne ja kerron mielelläni teille sopivimmista Tuotteistamme, Palveluistamme, Peleistämme, Affiliate-kumppaneistamme sekä Lahjoitus- ja Tukimaksuvaihtoehdoista. Mistä haluaisitte aloittaa?',
					$company
				),
				'starters' => array(
					'Mitkä i4waren tuotteet sopivat parhaiten yrityksellemme?',
					'Mitä räätälöityjä palveluita tai integraatioita tarjoatte meille?',
					'Mitkä affiliate-kumppanit tai peliratkaisut sopivat toimialallemme?',
					'Miten mainospaikat, lahjoitukset ja tukimaksut (Stripe / Google Pay / PayPal) toimivat?',
				),
				'buttons' => array(
					array('label' => 'Katso tuotteet', 'target' => 'https://www.i4ware.fi/tuotteet/', 'type' => 'link'),
					array('label' => 'Kumppanuudet & Affiliate', 'target' => 'https://www.i4ware.fi/yritys/kumppanuudet/', 'type' => 'link'),
					array('label' => 'Tukimaksut & Mainospaikat', 'target' => '#paypal-advertising', 'type' => 'modal'),
				),
			),
			'en' => array(
				'greeting' => sprintf(
					'Welcome %s! I am i4ware Software’s tailored AI assistant. I have reviewed your business and can guide you through our Products, Services, Games, Affiliate Partners, and Support/Sponsorship options tailored for your company. How can I help you today?',
					$company
				),
				'starters' => array(
					'Which i4ware products best fit our company?',
					'What custom software, WordPress, or hosting services do you offer us?',
					'Which Affiliate Partners or game solutions fit our industry?',
					'How do advertising spaces, sponsorships, and payments (Stripe / Google Pay / PayPal) work?',
				),
				'buttons' => array(
					array('label' => 'View Products', 'target' => 'https://www.i4ware.fi/en/products/', 'type' => 'link'),
					array('label' => 'Partnerships & Affiliates', 'target' => 'https://www.i4ware.fi/yritys/kumppanuudet/', 'type' => 'link'),
					array('label' => 'Support & Ad Space', 'target' => '#paypal-advertising', 'type' => 'modal'),
				),
			),
			'ar' => array(
				'greeting' => sprintf(
					'مرحباً بكم من %s! أنا المساعد الذكي المخصص من i4ware Software لعرض المنتجات والخدمات والألعاب والشركاء التابعين وخيارات الدعم المناسبة لشركتكم. كيف يمكنني مساعدتكم اليوم؟',
					$company
				),
				'starters' => array(
					'ما هي منتجات i4ware الأنسب لشركتنا؟',
					'ما هي خدمات التطوير المخصص واستضافة الويب التي تقدمونها لنا؟',
					'ما هي حلول الشركاء التابعين أو الألعاب المناسبة لقطاعنا؟',
					'كيف تعمل المساحات الإعلانية وخيارات الدعم عبر Stripe و Google Pay و PayPal؟',
				),
				'buttons' => array(
					array('label' => 'استعراض المنتجات', 'target' => 'https://www.i4ware.fi/ar/%d8%a7%d9%84%d9%85%d9%86%d8%aa%d8%ac%d8%a7%d8%aa/', 'type' => 'link'),
					array('label' => 'الشراكات والشركاء التابعون', 'target' => 'https://www.i4ware.fi/yritys/kumppanuudet/', 'type' => 'link'),
					array('label' => 'شراء مساحة إعلانية / الدعم', 'target' => '#paypal-advertising', 'type' => 'modal'),
				),
			),
		);

		$greeting = trim((string) ($offer['ai_greeting'] ?? ''));
		if (empty($greeting)) {
			$greeting = $default_localized[$lang]['greeting'] ?? $default_localized['fi']['greeting'];
		}

		$starters = !empty($offer['ai_starters']) && is_array($offer['ai_starters'])
			? $offer['ai_starters']
			: ($default_localized[$lang]['starters'] ?? $default_localized['fi']['starters']);

		$buttons = !empty($offer['ai_buttons']) && is_array($offer['ai_buttons'])
			? $offer['ai_buttons']
			: ($default_localized[$lang]['buttons'] ?? $default_localized['fi']['buttons']);

		// Use the offer's stored tailored texts for its native language, and localized defaults for the other languages
		$localized = $default_localized;
		if (isset($localized[$lang])) {
			$localized[$lang]['greeting'] = $greeting;
			$localized[$lang]['starters'] = $starters;
			$localized[$lang]['buttons']  = $buttons;
		}

		return new WP_REST_Response(array(
			'success' => true,
			'offer' => array(
				'offer_hash' => $offer['offer_hash'],
				'company_name' => $offer['company_name'],
				'industry' => $offer['industry'],
				'recipient_role_label' => Gemini_Avatar_Outreach_Engine::get_role_label($offer['recipient_role'], $lang),
				'language' => $lang,
				'categories' => $offer['categories_list'],
				'greeting' => $greeting,
				'starters' => $starters,
				'buttons' => $buttons,
				'localized' => $localized,
			),
		), 200);
	}

	/**
	 * Synthesize speech using configured provider (Fish Audio default: Darth Vader / Emperor Palpatine / Mark)
	 *
	 * @param string $text
	 * @param string $requested_voice
	 * @param string $lang
	 * @return array
	 */
	public static function synthesize_speech($text, $requested_voice = '', $lang = 'fi')
	{
		if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
			$lang = 'fi';
		}
		$provider = Gemini_Avatar_Settings::get('tts_provider', 'fish_audio');
		if ('fish_audio' === $provider) {
			$voice = in_array($requested_voice, array('darth_vader', 'emperor_palpatine', 'mark_cash_emperor_hamliton'), true)
				? $requested_voice
				: Gemini_Avatar_Settings::get('fish_voice_preset', 'darth_vader');
			return Gemini_Avatar_Fish_Audio_Client::generate_tts($text, $voice, $lang);
		}
		return Gemini_Avatar_Gemini_Client::generate_tts($text);
	}

	/**
	 * Handle direct TTS generation / replay
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public static function handle_tts($request)
	{
		$text = trim((string) $request->get_param('text'));
		$voice = sanitize_key((string) $request->get_param('voice'));
		$lang = sanitize_key((string) $request->get_param('lang'));
		if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
			$lang = 'fi';
		}
		if (empty($text)) {
			return new WP_REST_Response(array(
				'success' => false,
				'error' => 'Teksti puuttuu.',
			), 400);
		}

		$tts_result = self::synthesize_speech($text, $voice, $lang);
		if (!empty($tts_result['success'])) {
			return new WP_REST_Response(array(
				'success' => true,
				'audio_base64' => $tts_result['audio_base64'],
				'mime_type' => $tts_result['mime_type'],
				'tts_voice' => $tts_result['voice_label'] ?? null,
			), 200);
		}

		return new WP_REST_Response(array(
			'success' => false,
			'error' => $tts_result['error'] ?? 'Puhesynteesi epäonnistui.',
		), 500);
	}

	/**
	 * Parse and whitelist action buttons from raw response text
	 *
	 * @param string $raw_text
	 * @return array
	 */
	public static function parse_action_buttons_from_text($raw_text)
	{
		$buttons = array();
		$seen_btns = array();

		// Extract [BUTTON:label|target] from response
		if (preg_match_all('/\[BUTTON:\s*([^\|\]]+)\s*\|\s*([^\]]+)\s*\]/iu', $raw_text, $matches, PREG_SET_ORDER)) {
			foreach ($matches as $m) {
				$label = sanitize_text_field(trim($m[1]));
				$target = sanitize_text_field(trim($m[2]));

				$is_valid = false;
				$type = 'link';

				if ('#paypal-advertising' === $target || '#donate-button' === $target) {
					$is_valid = true;
					$type = 'modal';
				} elseif (strpos($target, 'https://marketplace.atlassian.com/apps/') === 0) {
					$is_valid = true;
					$type = 'link';
				} elseif (preg_match('#^https?://(www\.)?i4ware\.fi(/.*)?$#i', $target)) {
					$is_valid = true;
					$type = 'link';
				} elseif (Gemini_Avatar_Settings::is_allowed_affiliate_url($target)) {
					$is_valid = true;
					$type = 'link';
				}

				if ($is_valid) {
					$key = $label . '|' . $target;
					if (!isset($seen_btns[$key])) {
						$seen_btns[$key] = true;
						$buttons[] = array(
							'label' => $label,
							'target' => $target,
							'type' => $type,
						);
					}
				}
			}
		}

		// Clean answer text by removing bullet lines that only contained [BUTTON:...] tags,
		// as well as inline [BUTTON:...] tags and any orphaned empty bullet lines
		$clean_text = preg_replace('/^[ \t]*(?:[-*•]|[0-9]+\.)[ \t]*\[BUTTON:[^\]]+\][ \t]*$/imu', '', $raw_text);
		$clean_text = preg_replace('/\[BUTTON:[^\]]+\]/iu', '', $clean_text);
		$clean_text = preg_replace('/^[ \t]*[-*•][ \t]*$/mu', '', $clean_text);
		$clean_text = preg_replace('/\n{3,}/', "\n\n", $clean_text);
		$clean_text = trim($clean_text);

		// Remove trailing orphan intro lines like "...explore the following links:" when buttons were extracted below
		if (!empty($buttons)) {
			$clean_text = preg_replace('/\n+(?:[^\n]{0,120}(?:links|linkit|linkeistä|painikkeet|الروابط|التالية)\s*:\s*)$/iu', '', $clean_text);
			$clean_text = trim($clean_text);
		}

		return array(
			'clean_text' => $clean_text,
			'buttons' => array_slice($buttons, 0, 6),
		);
	}

	/**
	 * Generate contextual fallback action buttons based on topic
	 *
	 * @param string $text
	 * @param string $lang
	 * @return array
	 */
	public static function generate_contextual_fallback_buttons($text, $lang = 'fi')
	{
		$buttons = array();
		$lower_t = mb_strtolower((string) $text, 'UTF-8');

		if (preg_match('/\b(railroad|rautatie|healthcare|terveydenhuolto|cities|kaupungit)\b/iu', $lower_t)) {
			if (preg_match('/\b(railroad|rautatie)\b/iu', $lower_t)) {
				$buttons[] = array(
					'label' => 'Timesheet for Railroad',
					'target' => 'https://marketplace.atlassian.com/apps/3844312374/timesheet-for-jira-for-railroad',
					'type' => 'link',
				);
			}
			if (preg_match('/\b(healthcare|terveydenhuolto)\b/iu', $lower_t)) {
				$buttons[] = array(
					'label' => 'Timesheet for Healthcare',
					'target' => 'https://marketplace.atlassian.com/apps/1223446/timesheet-for-jira-for-healthcare',
					'type' => 'link',
				);
			}
			if (preg_match('/\b(cities|kaupungit)\b/iu', $lower_t)) {
				$buttons[] = array(
					'label' => 'Timesheet for Cities',
					'target' => 'https://marketplace.atlassian.com/apps/942289713/timesheet-for-jira-for-cities',
					'type' => 'link',
				);
			}
		} elseif (preg_match('/\b(jira\w*|timesheet\w*|marketplace\w*|atlassian\w*)\b|جايرا|تايم شيت/iu', $lower_t)) {
			$buttons[] = array(
				'label' => 'Timesheet for Railroad',
				'target' => 'https://marketplace.atlassian.com/apps/3844312374/timesheet-for-jira-for-railroad',
				'type' => 'link',
			);
			$buttons[] = array(
				'label' => 'Timesheet for Healthcare',
				'target' => 'https://marketplace.atlassian.com/apps/1223446/timesheet-for-jira-for-healthcare',
				'type' => 'link',
			);
		}

		if (preg_match('/\b(mainos\w*|mainok\w*|mainospaik\w*|kuukausitila\w*|kertamak\w*|banner\w*|advertising|subscription\w*)\b|إعلان|اعلان|اشتراك|بانر|مساحة إعلانية/iu', $lower_t)) {
			$lbl = ('ar' === $lang) ? 'شراء مساحة إعلانية' : (('en' === $lang) ? 'Buy advertising space' : 'Osta mainospaikka');
			$buttons[] = array(
				'label' => $lbl,
				'target' => '#paypal-advertising',
				'type' => 'modal',
			);
		}

		if (preg_match('/\b(tuotte\w*|tuote\w*|product\w*)\b|منتج|منتجات/iu', $lower_t)) {
			$prod_url = ('ar' === $lang) ? 'https://www.i4ware.fi/ar/%d8%a7%d9%84%d9%85%d9%86%d8%aa%d8%ac%d8%a7%d8%aa/' : (('en' === $lang) ? 'https://www.i4ware.fi/en/products/' : 'https://www.i4ware.fi/tuotteet/');
			$prod_lbl = ('ar' === $lang) ? 'استعراض المنتجات' : (('en' === $lang) ? 'View products' : 'Katso tuotteet');
			$buttons[] = array(
				'label' => $prod_lbl,
				'target' => $prod_url,
				'type' => 'link',
			);
		}

		if (preg_match('/\b(tarjous\w*|tarjouspyyn\w*|yhteystie\w*|contact\w*|tiimi\w*|quote\w*)\b|تواصل|فريق|عرض أسعار/iu', $lower_t)) {
			$contact_url = ('ar' === $lang) ? 'https://www.i4ware.fi/ar/%d8%b4%d8%b1%d9%83%d8%a9/%d8%a8%d9%8a%d8%a7%d9%86%d8%a7%d8%aa-%d8%a7%d9%84%d8%a7%d8%aa%d8%b5%d8%a7%d9%84-%d8%a7%d9%84%d9%81%d8%b1%d9%8a%d9%82/' : (('en' === $lang) ? 'https://www.i4ware.fi/en/company/contact-us-team/' : 'https://www.i4ware.fi/yritys/yhteystiedot-ja-tiimi/');
			$contact_lbl = ('ar' === $lang) ? 'الاتصال والفريق' : (('en' === $lang) ? 'Contact us & Team' : 'Yhteystiedot & Tiimi');
			$buttons[] = array(
				'label' => $contact_lbl,
				'target' => $contact_url,
				'type' => 'link',
			);
		}

		if (preg_match('/\b(palvelu\w*|webhotelli\w*|hosting\w*|kehity\w*|development\w*|service\w*)\b|خدمة|خدمات|استضافة/iu', $lower_t)) {
			$serv_url = ('ar' === $lang) ? 'https://www.i4ware.fi/ar/%d8%a7%d9%84%d8%ae%d8%af%d9%85%d8%a7%d8%aa/' : (('en' === $lang) ? 'https://www.i4ware.fi/en/services/' : 'https://www.i4ware.fi/palvelut/');
			$serv_lbl = ('ar' === $lang) ? 'استعراض الخدمات' : (('en' === $lang) ? 'View services' : 'Katso palvelut');
			$buttons[] = array(
				'label' => $serv_lbl,
				'target' => $serv_url,
				'type' => 'link',
			);
		}

		if (preg_match('/\b(kumppan\w*|affiliate\w*|partner\w*|red\s*hat)\b|شركاء|شراكات/iu', $lower_t)) {
			$p_lbl = ('ar' === $lang) ? 'الشراكات والشركاء التابعون' : (('en' === $lang) ? 'Partnerships & Affiliates' : 'Kumppanuudet & Affiliate-kumppanit');
			$buttons[] = array(
				'label' => $p_lbl,
				'target' => 'https://www.i4ware.fi/yritys/kumppanuudet/',
				'type' => 'link',
			);
		}

		if (preg_match('/\b(asiak\w*|referenss\w*|customer\w*|client\w*)\b|عملاء|مراجع/iu', $lower_t)) {
			$c_lbl = ('ar' === $lang) ? 'العملاء والمراجع' : (('en' === $lang) ? 'Customers & References' : 'Asiakkaat & Referenssit');
			$buttons[] = array(
				'label' => $c_lbl,
				'target' => 'https://www.i4ware.fi/yritys/asiakkaat/',
				'type' => 'link',
			);
		}

		// Match any mentioned live Affiliate Partner by name -> direct clickable affiliate link button
		foreach (Gemini_Avatar_Settings::get_live_affiliate_partners($lang) as $partner) {
			$p_title = trim((string) $partner['title']);
			if ('' === $p_title || empty($partner['url'])) {
				continue;
			}
			$p_short = preg_replace('/\s+(Communications|Inc\.|Software|by The Access Group|Workforce Management).*$/i', '', $p_title);
			if (false !== mb_stripos($text, $p_title, 0, 'UTF-8') || (mb_strlen($p_short, 'UTF-8') >= 4 && false !== mb_stripos($text, $p_short, 0, 'UTF-8'))) {
				$btn_prefix = ('en' === $lang) ? 'Explore ' : (('ar' === $lang) ? 'اشترِ ' : 'Tutustu: ');
				$buttons[] = array(
					'label' => $btn_prefix . $p_title,
					'target' => $partner['url'],
					'type' => 'link',
				);
			}
		}

		// Keep at most 3 distinct buttons
		return array_slice($buttons, 0, 3);
	}
}
