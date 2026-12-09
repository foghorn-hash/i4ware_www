<?php
/**
 * Settings and Configuration Manager
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gemini_Avatar_Settings {

	const OPTION_KEY = 'gemini_avatar_settings';

	/**
	 * Default settings values
	 *
	 * @return array
	 */
	public static function get_defaults() {
		// Try to find default profile photo from front page or uploads
		$default_avatar = '';
		$default_avatar_id = 0;
		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id > 0 && function_exists( 'get_field' ) ) {
			$photo = get_field( 'cv_about_photo', $front_id );
			if ( is_array( $photo ) && ! empty( $photo['url'] ) ) {
				$default_avatar = $photo['url'];
				$default_avatar_id = ! empty( $photo['ID'] ) ? (int) $photo['ID'] : 0;
			}
		}

		if ( empty( $default_avatar ) ) {
			$upload_dir = wp_upload_dir();
			$default_avatar = $upload_dir['baseurl'] . '/2026/02/mattikiviharju5-600-600.jpg';
		}

		// Privacy policy URL
		$privacy_url = '';
		if ( ! empty( $GLOBALS['wp_rewrite'] ) && function_exists( 'get_privacy_policy_url' ) ) {
			$privacy_url = get_privacy_policy_url();
		}
		if ( empty( $privacy_url ) ) {
			$privacy_url = home_url( '/privacy-policy/' );
		}

		return array(
			// API & Models
			'api_key'                 => '',
			'chat_provider'           => 'auto', // 'auto' (OpenAI if key set, else Gemini + failover), 'openai', 'gemini'
			'openai_api_key'          => '',
			'openai_chat_model'       => 'gpt-4o-mini',
			'fish_audio_api_key'      => '',
			'tts_provider'            => 'fish_audio', // 'fish_audio' or 'gemini'
			'fish_audio_model'        => 's3-pro',
			'fish_voice_preset'       => 'darth_vader', // 'darth_vader' or 'emperor_palpatine'
			'fish_vader_reference_id'     => '',
			'fish_palpatine_reference_id' => '',
			'fish_mark_cash_reference_id' => '',
			'fish_enable_expression_tags' => 1,
			'fish_expression_tags'        => '[whispering], [angry], [breathy], [sighing], [audience laughing], [chuckling], [laughing]',
			'fish_hide_tags_in_chat'      => 0,
			'text_model'              => 'gemini-3.8-flash',
			'tts_model'               => 'gemini-3.8-flash-tts',
			'tts_voice'               => 'Puck',

			// Assistant Identity & Appearance
			'assistant_name'          => 'i4ware AI -avustaja',
			'greeting_fi'             => 'Hei! Olen i4ware Softwaren tekoälyavustaja. Autan sinua tutustumaan tuotteisiimme, palveluihimme, hintoihimme ja tilausvaihtoehtoihimme, kuten mainospaikkoihin, kuukausitilauksiin ja Atlassian Marketplace -sovelluksiin. Kuinka voin auttaa?',
			'greeting_en'             => 'Hello! I am i4ware Software’s AI assistant. I can help you understand our products, services, pricing, and ordering options, such as advertising spaces, monthly subscriptions, and Atlassian Marketplace apps. How can I help you?',
			'greeting_ar'             => 'مرحباً! أنا المساعد الذكي لموقع i4ware Software. يسعدني مساعدتك في استكشاف منتجاتنا، وخدماتنا، وأسعارنا، وخيارات الطلب مثل المساحات الإعلانية والاشتراكات الشهرية وتطبيقات Atlassian Marketplace. كيف يمكنني مساعدتك اليوم؟',
			'default_language'        => 'fi',
			'avatar_type'             => 'photo', // 'photo' or 'svg'
			'avatar_image_url'        => $default_avatar,
			'avatar_image_id'         => $default_avatar_id,
			'vader_avatar_url'        => defined( 'GEMINI_AVATAR_PLUGIN_URL' ) ? GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-darth-vader.svg' : '',
			'palpatine_avatar_url'    => defined( 'GEMINI_AVATAR_PLUGIN_URL' ) ? GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-emperor-palpatine.svg' : '',
			'mark_cash_avatar_url'    => defined( 'GEMINI_AVATAR_PLUGIN_URL' ) ? GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-mark-cash-emperor-hamliton.svg' : '',

			// Knowledge Base
			'included_post_types'     => array(
				'page',
				'post',
			),
			'included_pages'          => array(),
			'approved_extra_knowledge'=> "i4ware Software on suomalainen ohjelmistoalan yritys (Y-tunnus: 2739594-6, ALV-tunniste: FI27395946, Kasarmikatu 15, 13100 Hämeenlinna, verkkosivusto: https://i4ware.fi, sähköposti: info@i4ware.fi, puhelin: +358 40 820 0691).\n\n"
				. "MITÄ I4WARELTA VOI OSTAA JA TILATA:\n"
				. "1. MAINOSPAIKAT I4WAREN VERKKOSIVUSTOLLA (VASTIKKEELLINEN MAINOSPALVELU):\n"
				. "- Asiakas ostaa todellisen mainospaikan sovitussa muodossa (logo linkillä, banneri linkillä tai tekstimainos esittelykappaleella) ja sovitussa sijoittelussa (alatunniste & kumppanit, sivupalkki tai pääsivu).\n"
				. "- Kertamaksu: Määräaikainen 30 vuorokauden näkyvyys maksun ja aineiston hyväksymisestä. Kertamaksu ei tarkoita pysyvää mainospaikkaa eikä uusiudu automaattisesti.\n"
				. "- Kuukausitilaus: Toistaiseksi jatkuva kuukausittainen näkyvyys, joka veloitetaan 1 kuukauden jaksoissa. Kuukausitilauksen voi peruuttaa milloin tahansa helposti omalta PayPal-tililtä ilman lisäkuluja tai irtisanomisaikaa. Peruutuksen jälkeen näkyvyys jatkuu maksetun jakson loppuun.\n"
				. "- Mainospaikat tilataan verkkosivuston PayPal-kassalomakkeella (https://www.i4ware.fi/#paypal-advertising). Mainospaikka on vastikkeellinen kaupallinen palvelu, ei lahjoitus tai vastikkeeton tuki.\n"
				. "- Verotus: Suomen arvonlisävero 25,5 % (AVL 1 §) lisätään kotimaan ostoihin. EU-yrityksille ALV 0 % käännetty verovelvollisuus (edellyttää voimassa olevaa VIES-tarkistettua ALV-tunnistetta). EU:n ulkopuolinen myynti ALV 0 % vienti. Verot lasketaan automaattisesti kassalla asiakkaan antamien tietojen perusteella.\n"
				. "- PDF-kuitti: Jokaisesta onnistuneesta maksusta lähetetään PayPalin oman kuitin lisäksi i4ware Softwaren virallinen PDF-kuitti asiakkaan sähköpostiin i4waren VPS-palvelimelta autentikoidun TLS SMTP -yhteyden kautta heti, kun PayPalin webhook vahvistaa maksun.\n\n"
				. "2. ATLASSIAN MARKETPLACE -SOVELLUKSET:\n"
				. "- i4ware Softwaren Timesheet for Jira -sovellukset Atlassian Marketplacessa:\n"
				. "  * Timesheet for Jira for Railroad: https://marketplace.atlassian.com/apps/3844312374/timesheet-for-jira-for-railroad (sivuston esittelysivu: https://www.i4ware.fi/tuotteet/timesheet-for-jira-for-railroad/)\n"
				. "  * Timesheet for Jira for Healthcare: https://marketplace.atlassian.com/apps/1223446/timesheet-for-jira-for-healthcare (sivuston esittelysivu: https://www.i4ware.fi/tuotteet/timesheet-for-jira-for-healthcare/)\n"
				. "  * Timesheet for Jira for Cities: https://marketplace.atlassian.com/apps/942289713/timesheet-for-jira-for-cities\n"
				. "- Ammattitason työajanseuranta, tuntiraportointi ja Excel-tyylinen nopea kirjausruudukko Jira Cloud ja Data Center -alustoille.\n"
				. "- TÄRKEÄÄ: Kaikki Timesheet for Jira -sovellukset ostetaan ja lisensoidaan suoraan Atlassian Marketplacesta. Niitä EI osteta i4waren omalla PayPal-lomakkeella!\n\n"
				. "3. WEB-HOTELLIPALVELU:\n"
				. "- Luotettava ja turvallinen web-hotelli WordPress- ja PHP-sovelluksille Leasewebin huippuluokan datakeskuksessa Amsterdamissa (esittelysivu: https://www.i4ware.fi/palvelut/web-hotellipalvelu-wordpress-ja-open-source-php-sovellusten-hostaus/).\n"
				. "- Hinta: 20 € / kk + ALV 25,5 % (laskutusväli 1 vuosi, maksuehto 14 pv netto).\n"
				. "- Sisältää rajattomat MySQL- ja PostgreSQL-tietokannat, rajattomat sähköpostit, SpamAssassin & Abusix AI -roskapostisuodatuksen, ClamAV-virusskannauksen ja Let’s Encrypt SSL-sertifikaatin (SSL Labs Grade A/A+).\n"
				. "- Ei luovuteta FTP-tunnuksia tietoturvasyistä; asennukset hoidetaan turvallisesti puolestasi.\n"
				. "- Tilaaminen tapahtuu ottamalla yhteyttä tai pyytämällä tarjous: info@i4ware.fi tai puhelin +358 40 820 0691.\n\n"
				. "4. RÄÄTÄLÖIDYT OHJELMISTOT, WORDPRESS-KEHITYS JA ATLASSIAN-KONSULTOINTI:\n"
				. "- Räätälöidyt verkkosovellukset (Laravel, React, Node.js), WordPress-kehitys (https://www.i4ware.fi/palvelut/wordpress-kehitys/), lisäosat ja teemat, järjestelmäintegraatiot (ERP, CRM, API), Atlassian Forge -kehitys ja tekoälyratkaisut.\n"
				. "- Hinnoittelu projektikohtaisesti asiakkaan tarpeen ja laajuuden mukaan tarjouksella.\n"
				. "- Yhteydenotto ja tarjouspyynnöt: info@i4ware.fi tai puhelin +358 40 820 0691 (sivuston yhteydenottosivu: https://www.i4ware.fi/yritys/yhteystiedot-ja-tiimi/).\n\n"
				. "5. KUMPPANUUDET, AFFILIATE-KUMPPANIT JA ASIAKKAAT:\n"
				. "- Kumppanuudet ja affiliate-kumppanit: https://www.i4ware.fi/yritys/kumppanuudet/ (mm. Red Hat Technology Partner sekä 18 suositeltua B2B-ohjelmistokumppania).\n"
				. "- Asiakkaat ja referenssit: https://www.i4ware.fi/yritys/asiakkaat/.\n\n"
				. "SOPIMUSEHDOT JA RAJOITUKSET:\n"
				. "Tekoälyavustaja ei voi tehdä sitovia sopimuksia, antaa virallisia hintalupauksia, käynnistää maksua tai hyväksyä sopimusehtoja asiakkaan puolesta. Kaikki kaupalliset sopimukset vahvistetaan suoraan asiakkaan toimesta kassalla tai kirjallisella sopimuksella.",

			// Limits & Guardrails
			'max_answer_tokens'       => 350,
			'temperature'             => 0.4,
			'rate_limit_per_minute'   => 5,
			'rate_limit_per_hour'     => 30,
			'max_input_chars'         => 400,

			// Toggles
			'enable_widget'           => 1,
			'enable_speech'           => 1,
			'enable_voice_input'      => 1,

			// Privacy
			'privacy_notice'          => 'Viestisi käsitellään Googlen Gemini -tekoälypalvelussa. Emme tallenna keskusteluhistoriaa palvelimelle.',
			'privacy_policy_url'      => $privacy_url,

			// B2B Outreach & OpenAI Web Search
			'outreach_openai_model'       => 'gpt-4.1',
			'outreach_pro_model'          => 'gemini-2.5-pro',
			'outreach_landing_url'        => home_url( '/' ),
			'outreach_sender_name'        => 'Matti Kiviharju / i4ware Software',
			'outreach_sender_email'       => 'info@i4ware.fi',
			'outreach_reply_to'           => 'info@i4ware.fi',

			// B2B Outreach SMTP Settings (scoped to offer emails)
			'outreach_smtp_enabled'           => 0,
			'outreach_smtp_host'              => '',
			'outreach_smtp_port'              => 587,
			'outreach_smtp_encryption'        => 'tls', // 'tls', 'ssl', 'none'
			'outreach_smtp_auth'              => 1,
			'outreach_smtp_username'          => '',
			'outreach_smtp_password'          => '',
			'outreach_smtp_allow_self_signed' => 0,
			'outreach_smtp_timeout'           => 20,
			'outreach_catalog_tuotteet'   => "TUOTTEET (https://www.i4ware.fi/tuotteet/):\n"
				. "- Timesheet for Jira for Railroad (https://marketplace.atlassian.com/apps/3844312374/timesheet-for-jira-for-railroad), Healthcare (https://marketplace.atlassian.com/apps/1223446/timesheet-for-jira-for-healthcare) ja Cities (https://marketplace.atlassian.com/apps/942289713/timesheet-for-jira-for-cities) – ammattitason työajanseuranta ja tuntiraportointi Atlassian Marketplacesta.\n"
				. "- i4ware SDK low-code-alusta (https://www.i4ware.fi/tuotteet/i4ware-sdk/) – nopea sovelluskehitys ja integraatiot.\n"
				. "- i4ware AI Assistant (https://www.i4ware.fi/tuotteet/i4ware-ai-assistant-reaaliaikainen-chat/) – reaaliaikainen organisaatioiden tekoälyavustaja ja puhuva AI-avatar.\n"
				. "- i4ware-Laskutuspilvi (https://www.i4ware.fi/tuotteet/i4ware-laskupilvi-ms-excel-laskupohja-pdf/) – sähköinen laskutus ja PDF-laskut.\n"
				. "- i4ware Job Seeker Autopilot AI (https://www.i4ware.fi/tuotteet/i4ware-job-seeker-autopilot-ai-life-cycle-management-system/) – tekoälyavusteinen rekrytointi- ja työnhaun hallinta.",
			'outreach_catalog_palvelut'   => "PALVELUT (https://www.i4ware.fi/palvelut/):\n"
				. "- Räätälöity ohjelmistokehitys ja WordPress-kehitys (https://www.i4ware.fi/palvelut/wordpress-kehitys/): React, Laravel, Node.js, WooCommerce, ERP/CRM/API-integraatiot, Atlassian Forge -sovellukset ja Gemini/AI-automaatiot.\n"
				. "- Web-hotellipalvelu (https://www.i4ware.fi/palvelut/web-hotellipalvelu-wordpress-ja-open-source-php-sovellusten-hostaus/): 20 €/kk + ALV 25,5 % Leaseweb Amsterdam -datakeskuksessa (rajattomat tietokannat ja sähköpostit, SSL Grade A+).\n"
				. "- Kaupalliset mainospaikat ja näkyvyyspaketit (https://www.i4ware.fi/#paypal-advertising): logo-, banneri- tai tekstimainos i4ware.fi-sivustolla (kuukausitilaus tai 30 pv kertamaksu, maksutavat Stripe, Google Pay ja PayPal).",
			'outreach_catalog_pelit'      => "PELIT & PELILLISTÄMINEN (https://www.i4ware.fi/pelit/):\n"
				. "- Räätälöity pelikehitys, selain- ja mobiilipelit, pelillistetyt brändi- ja koulutusratkaisut (gamification), interaktiiviset markkinointipelit ja AI-pohjaiset pelimekaniikat.\n"
				. "- Soveltuu erinomaisesti asiakasaktivointiin, rekrytointikampanjoihin, tuote-esittelyihin ja henkilöstön koulutukseen.",
			'outreach_catalog_lahjoitus'  => "LAHJOITUS & TUKIMAKSUT (https://www.i4ware.fi/#paypal-advertising):\n"
				. "- Avoimen lähdekoodin ohjelmistokehityksen, i4ware SDK:n ja digitaalisten työkalujen tukeminen tukimaksuilla, lahjoituksilla tai yrityssponsoroinnilla (Pronssi-, Hopea-, Kulta-, Platina- ja kumppanuustasot).\n"
				. "- Helpot ja turvalliset maksutavat: Stripe (korttimaksut), Google Pay ja PayPal (kertamaksu tai joustava kuukausituki, virallinen PDF-kuitti kirjanpitoon).",
			'outreach_catalog_affiliate'  => "AFFILIATE-KUMPPANIT JA KUMPPANUUDET (https://www.i4ware.fi/yritys/kumppanuudet/ – suosittelemamme B2B-ohjelmistot ja työkalut kumppanuuslinkkiemme kautta ilman lisäkuluja asiakkaalle):\n"
				. "- Weave Communications Inc. — Terveydenhuollon asiakasviestintä- ja maksualusta\n"
				. "- DataForSEO — Hakukoneoptimoinnin (SEO) rajapinnat ja data-API:t\n"
				. "- ShopRaise — Hyväntekeväisyys ja varainhankinta\n"
				. "- PrintSage — Tilauspainatuspalvelut (Print-on-Demand)\n"
				. "- Amplemarket — Tekoälypohjainen B2B-myynti ja asiakashankinta\n"
				. "- LearnWorlds — Verkko-oppimisympäristö ja verkkokurssialusta\n"
				. "- Uniqode — QR-koodien ja digitaalisten käyntikorttien alusta\n"
				. "- Runpod — Pilvipohjainen GPU-laskenta ja tekoälyinfrastruktuuri\n"
				. "- Capsule and Transpond — Asiakkuudenhallinta (CRM) ja sähköpostimarkkinointi\n"
				. "- Apollo.io — B2B-myyntitiedon analysointi, prospektointi ja liidien generointi\n"
				. "- Buddy Punch — Työajanseuranta- ja henkilöstöhallinto-ohjelmisto\n"
				. "- MRPeasy — Tuotannonohjaus- ja ERP-ohjelmisto valmistaville yrityksille\n"
				. "- Deel — Globaalin työvoiman, palkanlaskennan ja alihankkijoiden hallinta\n"
				. "- Unleashed Software by The Access Group — Varastonhallintaohjelmistot\n"
				. "- Trainual — Henkilöstön perehdytys ja prosessien dokumentointi\n"
				. "- Payoneer Workforce Management — Globaalin työvoiman ja alihankkijoiden hallinta\n"
				. "- KrispCall — Tekoälypohjainen pilvipuhelin- ja viestintäalusta yrityksille\n"
				. "- Eleven Labs — AI-äänigenerointi ja puhesynteesi\n"
				. "- Huom: Osa linkeistä on kumppanuuslinkkejä (affiliate-linkkejä), joista i4ware Software voi saada komission ilman asiakkaalle aiheutuvia lisäkuluja.",
		);
	}

	/**
	 * Get all settings merged with defaults and self-heal obsolete models
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$all = wp_parse_args( $saved, self::get_defaults() );

		// Self-healing / automatic migration of obsolete, deprecated or sunset models (e.g. 1.5, 2.0)
		$valid_text_models = array_keys( self::get_text_models() );
		$valid_tts_models  = array_keys( self::get_tts_models() );
		$needs_migration   = false;

		if ( empty( $all['text_model'] ) || ! in_array( $all['text_model'], $valid_text_models, true ) || false !== strpos( $all['text_model'], '1.5' ) || false !== strpos( $all['text_model'], '2.0' ) ) {
			$all['text_model'] = 'gemini-3.8-flash';
			$needs_migration   = true;
		}

		if ( empty( $all['tts_model'] ) || ! in_array( $all['tts_model'], $valid_tts_models, true ) || false !== strpos( $all['tts_model'], '1.5' ) || false !== strpos( $all['tts_model'], '2.0' ) ) {
			$all['tts_model'] = 'gemini-3.8-flash-tts';
			$needs_migration  = true;
		}

		// Persist migrated models back to options if stored config had outdated values
		if ( $needs_migration && ! empty( $saved ) && function_exists( 'update_option' ) ) {
			$saved['text_model'] = $all['text_model'];
			$saved['tts_model']  = $all['tts_model'];
			update_option( self::OPTION_KEY, $saved );
		}

		return $all;
	}

	/**
	 * Get active, validated text model name
	 *
	 * @return string
	 */
	public static function get_active_text_model() {
		$model = self::get( 'text_model', 'gemini-3.8-flash' );
		$valid = array_keys( self::get_text_models() );
		if ( ! in_array( $model, $valid, true ) || false !== strpos( $model, '1.5' ) || false !== strpos( $model, '2.0' ) ) {
			return 'gemini-3.8-flash';
		}
		return $model;
	}

	/**
	 * Get active, validated TTS model name
	 *
	 * @return string
	 */
	public static function get_active_tts_model() {
		$model = self::get( 'tts_model', 'gemini-3.8-flash-tts' );
		$valid = array_keys( self::get_tts_models() );
		if ( ! in_array( $model, $valid, true ) || false !== strpos( $model, '1.5' ) || false !== strpos( $model, '2.0' ) ) {
			return 'gemini-3.8-flash-tts';
		}
		return $model;
	}

	/**
	 * Get single setting value
	 *
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		if ( isset( $all[ $key ] ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Update settings
	 *
	 * @param array $settings
	 * @return bool
	 */
	public static function update_all( $settings ) {
		$current = self::get_all();
		$updated = wp_parse_args( $settings, $current );
		return update_option( self::OPTION_KEY, $updated );
	}

	/**
	 * Retrieve the active Gemini API key from constants, env, or options
	 *
	 * @return string
	 */
	public static function get_api_key() {
		// 1. wp-config constants
		if ( defined( 'GEMINI_API_KEY' ) && ! empty( GEMINI_API_KEY ) ) {
			return trim( (string) GEMINI_API_KEY );
		}
		if ( defined( 'GOOGLE_AI_API_KEY' ) && ! empty( GOOGLE_AI_API_KEY ) ) {
			return trim( (string) GOOGLE_AI_API_KEY );
		}

		// 2. Environment variables
		$env_key = getenv( 'GEMINI_API_KEY' ) ?: getenv( 'GOOGLE_AI_API_KEY' );
		if ( ! empty( $env_key ) ) {
			return trim( $env_key );
		}

		// 3. Stored setting
		$key = self::get( 'api_key', '' );
		if ( ! empty( $key ) ) {
			return trim( $key );
		}

		// 4. Fallback to existing autopilot setting if available
		$autopilot_settings = get_option( 'ai_cv_autopilot_settings', array() );
		if ( ! empty( $autopilot_settings['google_ai_api_key'] ) && 'password' !== $autopilot_settings['google_ai_api_key'] ) {
			return trim( $autopilot_settings['google_ai_api_key'] );
		}

		return '';
	}

	/**
	 * Check if an API key is available
	 *
	 * @return bool
	 */
	public static function has_api_key() {
		$key = self::get_api_key();
		return ! empty( $key );
	}

	/**
	 * Source where the API key is retrieved from
	 *
	 * @return string
	 */
	public static function get_api_key_source() {
		if ( defined( 'GEMINI_API_KEY' ) && ! empty( GEMINI_API_KEY ) ) {
			return 'wp-config.php (GEMINI_API_KEY)';
		}
		if ( defined( 'GOOGLE_AI_API_KEY' ) && ! empty( GOOGLE_AI_API_KEY ) ) {
			return 'wp-config.php (GOOGLE_AI_API_KEY)';
		}
		if ( getenv( 'GEMINI_API_KEY' ) ) {
			return 'Ympäristömuuttuja (GEMINI_API_KEY)';
		}
		if ( getenv( 'GOOGLE_AI_API_KEY' ) ) {
			return 'Ympäristömuuttuja (GOOGLE_AI_API_KEY)';
		}
		$saved = self::get( 'api_key', '' );
		if ( ! empty( $saved ) ) {
			return 'Tietokanta-asetus';
		}
		return 'Ei määritetty';
	}

	/**
	 * Retrieve OpenAI API key from wp-config, env, plugin settings, or existing site plugins
	 *
	 * @return string
	 */
	public static function get_openai_api_key() {
		if ( defined( 'OPENAI_API_KEY' ) && ! empty( OPENAI_API_KEY ) ) {
			return trim( (string) OPENAI_API_KEY );
		}
		$env_key = getenv( 'OPENAI_API_KEY' );
		if ( ! empty( $env_key ) ) {
			return trim( (string) $env_key );
		}
		$saved = trim( (string) self::get( 'openai_api_key', '' ) );
		if ( ! empty( $saved ) ) {
			return $saved;
		}
		// Reuse existing OpenAI key if already configured in other i4ware plugins
		foreach ( array( 'i4ware_ai_seo_api_key', 'mh_ats_openai_api_key', 'wtbai_openai_api_key' ) as $opt_name ) {
			$fallback = trim( (string) get_option( $opt_name, '' ) );
			if ( ! empty( $fallback ) ) {
				return $fallback;
			}
		}
		return '';
	}

	/**
	 * Check if OpenAI API key is configured
	 *
	 * @return bool
	 */
	public static function has_openai_api_key() {
		$key = self::get_openai_api_key();
		return ! empty( $key );
	}

	/**
	 * Source of active OpenAI API key
	 *
	 * @return string
	 */
	public static function get_openai_api_key_source() {
		if ( defined( 'OPENAI_API_KEY' ) && ! empty( OPENAI_API_KEY ) ) {
			return 'wp-config.php (OPENAI_API_KEY)';
		}
		if ( getenv( 'OPENAI_API_KEY' ) ) {
			return 'Ympäristömuuttuja (OPENAI_API_KEY)';
		}
		if ( ! empty( self::get( 'openai_api_key', '' ) ) ) {
			return 'Lisäosan asetus';
		}
		foreach ( array( 'i4ware_ai_seo_api_key', 'mh_ats_openai_api_key', 'wtbai_openai_api_key' ) as $opt_name ) {
			if ( ! empty( get_option( $opt_name, '' ) ) ) {
				return 'Jaettu WP-asetus (' . $opt_name . ')';
			}
		}
		return 'Ei määritetty';
	}

	/**
	 * Retrieve Fish Audio API key from wp-config, env, or plugin settings
	 *
	 * @return string
	 */
	public static function get_fish_audio_api_key() {
		if ( defined( 'FISH_AUDIO_API_KEY' ) && ! empty( FISH_AUDIO_API_KEY ) ) {
			return trim( (string) FISH_AUDIO_API_KEY );
		}
		$env_key = getenv( 'FISH_AUDIO_API_KEY' );
		if ( ! empty( $env_key ) ) {
			return trim( (string) $env_key );
		}
		$saved = trim( (string) self::get( 'fish_audio_api_key', '' ) );
		if ( ! empty( $saved ) ) {
			return $saved;
		}
		return '';
	}

	/**
	 * Check if Fish Audio API key is configured
	 *
	 * @return bool
	 */
	public static function has_fish_audio_api_key() {
		$key = self::get_fish_audio_api_key();
		return ! empty( $key );
	}

	/**
	 * Source of active Fish Audio API key
	 *
	 * @return string
	 */
	public static function get_fish_audio_api_key_source() {
		if ( defined( 'FISH_AUDIO_API_KEY' ) && ! empty( FISH_AUDIO_API_KEY ) ) {
			return 'wp-config.php (FISH_AUDIO_API_KEY)';
		}
		if ( getenv( 'FISH_AUDIO_API_KEY' ) ) {
			return 'Ympäristömuuttuja (FISH_AUDIO_API_KEY)';
		}
		if ( ! empty( self::get( 'fish_audio_api_key', '' ) ) ) {
			return 'Lisäosan asetus';
		}
		return 'Ei määritetty';
	}

	/**
	 * Available OpenAI models for live AI Assistant chat
	 *
	 * @return array
	 */
	public static function get_openai_chat_models() {
		return array(
			'gpt-4o-mini'  => 'OpenAI GPT-4o Mini (Suositus chattiin – erittäin nopea & vakaa)',
			'gpt-4.1-mini' => 'OpenAI GPT-4.1 Mini (Uusin nopea chat-malli)',
			'gpt-4.1'      => 'OpenAI GPT-4.1 (Korkein laatu)',
			'gpt-4o'       => 'OpenAI GPT-4o (Monipuolinen)',
		);
	}

	/**
	 * Available OpenAI models for B2B Web Search & Outreach
	 *
	 * @return array
	 */
	public static function get_openai_models() {
		return array(
			'gpt-4.1'      => 'OpenAI GPT-4.1 (Suositus Web-hakuun & B2B-analyysiin)',
			'gpt-4o'       => 'OpenAI GPT-4o (Monipuolinen & luotettava Web-haku)',
			'gpt-4o-mini'  => 'OpenAI GPT-4o Mini (Nopea & edullinen Web-haku)',
			'gpt-5'        => 'OpenAI GPT-5 (Syvä päättely & Web-haku)',
			'gpt-5-mini'   => 'OpenAI GPT-5 Mini (Nopea päättely)',
		);
	}

	/**
	 * Get active OpenAI model for outreach search & copywriting
	 *
	 * @return string
	 */
	public static function get_active_openai_model() {
		$model = self::get( 'outreach_openai_model', 'gpt-4.1' );
		$valid = array_keys( self::get_openai_models() );
		if ( ! in_array( $model, $valid, true ) ) {
			return 'gpt-4.1';
		}
		return $model;
	}

	/**
	 * Available Fish Audio TTS models
	 *
	 * @return array
	 */
	public static function get_fish_audio_models() {
		return array(
			's3-pro'        => 'Fish Audio S3 Pro (Suositus – paras luonnollisuus ja matala viive)',
			's3-pro-free'   => 'Fish Audio S3 Pro Free',
			's2.1-pro'      => 'Fish Audio S2.1 Pro',
			's2.1-pro-free' => 'Fish Audio S2.1 Pro Free',
			'drama-3'       => 'Fish Audio Drama 3 (Dramaattinen hahmoääni)',
			's2-pro'        => 'Fish Audio S2 Pro',
		);
	}

	/**
	 * Get active Fish Audio TTS model
	 *
	 * @return string
	 */
	public static function get_active_fish_model() {
		$model = self::get( 'fish_audio_model', 's3-pro' );
		$valid = array_keys( self::get_fish_audio_models() );
		if ( ! in_array( $model, $valid, true ) ) {
			return 's3-pro';
		}
		return $model;
	}

	/**
	 * Get resolved avatar image URL for a given Fish Audio character voice
	 *
	 * @param string $voice_preset 'darth_vader' | 'emperor_palpatine'
	 * @return string
	 */
	public static function get_voice_avatar_url( $voice_preset = '' ) {
		if ( empty( $voice_preset ) ) {
			$voice_preset = self::get( 'fish_voice_preset', 'darth_vader' );
		}

		if ( 'emperor_palpatine' === $voice_preset ) {
			$url = trim( (string) self::get( 'palpatine_avatar_url', '' ) );
			if ( ! empty( $url ) ) {
				return $url;
			}
			return defined( 'GEMINI_AVATAR_PLUGIN_URL' ) ? GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-emperor-palpatine.svg' : self::get( 'avatar_image_url', '' );
		}

		if ( 'mark_cash_emperor_hamliton' === $voice_preset ) {
			$url = trim( (string) self::get( 'mark_cash_avatar_url', '' ) );
			if ( ! empty( $url ) ) {
				return $url;
			}
			return defined( 'GEMINI_AVATAR_PLUGIN_URL' ) ? GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-mark-cash-emperor-hamliton.svg' : self::get( 'avatar_image_url', '' );
		}

		$url = trim( (string) self::get( 'vader_avatar_url', '' ) );
		if ( ! empty( $url ) ) {
			return $url;
		}
		return defined( 'GEMINI_AVATAR_PLUGIN_URL' ) ? GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-darth-vader.svg' : self::get( 'avatar_image_url', '' );
	}

	/**
	 * Available Fish Audio voice presets (Darth Vader & Emperor Palpatine)
	 *
	 * @return array
	 */
	public static function get_fish_voice_options() {
		return array(
			'darth_vader'                => 'Darth Vader (Matala, käskevä & ikoninen)',
			'emperor_palpatine'          => 'Emperor Palpatine (Synkkä, karhea & dramaattinen)',
			'mark_cash_emperor_hamliton' => 'MARK Cash Emperor HAMLITON (Karismaattinen & hallitseva)',
		);
	}

	/**
	 * Available Gemini Pro & Search Grounding models for B2B outreach
	 *
	 * @return array
	 */
	public static function get_pro_models() {
		return array(
			'gemini-2.5-pro'         => 'Gemini 2.5 Pro (Suositus Google-hakuun & B2B-analyysiin)',
			'gemini-3-pro-preview'   => 'Gemini 3 Pro Preview (Uusin Pro-päättelymalli)',
			'gemini-pro-latest'      => 'Gemini Pro Latest (Automaattisesti uusin Pro)',
			'gemini-2.5-flash'       => 'Gemini 2.5 Flash (Nopea Google-haku)',
			'gemini-3.8-flash'       => 'Gemini 3.8 Flash (Nopea malli)',
		);
	}

	/**
	 * Get active Pro model for outreach Google Search & copywriting
	 *
	 * @return string
	 */
	public static function get_active_pro_model() {
		$model = self::get( 'outreach_pro_model', 'gemini-2.5-pro' );
		$valid = array_keys( self::get_pro_models() );
		if ( ! in_array( $model, $valid, true ) ) {
			return 'gemini-2.5-pro';
		}
		return $model;
	}

	/**
	 * Available text models
	 *
	 * @return array
	 */
	public static function get_text_models() {
		return array(
			'gemini-3.8-flash'       => 'Gemini 3.8 Flash (Uusin lippulaivamalli - nopea, suositus)',
			'gemini-3.7-flash'       => 'Gemini 3.7 Flash (Monivaiheinen päättely & ajattelu)',
			'gemini-3.5-flash'       => 'Gemini 3.5 Flash (Vakaa Flash-malli)',
			'gemini-3-flash-preview' => 'Gemini 3 Flash Preview',
			'gemini-flash-latest'    => 'Gemini Flash Latest (Automaattisesti uusin Flash)',
			'gemini-2.5-flash'       => 'Gemini 2.5 Flash',
			'gemini-2.5-pro'         => 'Gemini 2.5 Pro (Monimutkainen päättely)',
		);
	}

	/**
	 * Available TTS models
	 *
	 * @return array
	 */
	public static function get_tts_models() {
		return array(
			'gemini-3.8-flash-tts'         => 'Gemini 3.8 Flash TTS (Suositus puhesynteesille - 24kHz WAV)',
			'gemini-3.8-flash-lite-tts'    => 'Gemini 3.8 Flash Lite TTS (Matala viive)',
			'gemini-2.5-flash-preview-tts' => 'Gemini 2.5 Flash Preview TTS',
			'gemini-2.5-flash'             => 'Gemini 2.5 Flash (Audio)',
		);
	}

	/**
	 * Encrypt an SMTP secret using AES-256-CBC keyed from WordPress salts.
	 *
	 * @param string $plaintext
	 * @return string
	 */
	public static function encrypt_secret( $plaintext ) {
		$plaintext = (string) $plaintext;
		if ( '' === $plaintext ) {
			return '';
		}
		if ( 0 === strpos( $plaintext, 'enc:v1:' ) ) {
			return $plaintext;
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'enc:b64:' . base64_encode( $plaintext );
		}
		$key = hash( 'sha256', 'gemini_avatar_smtp|' . ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' ) . ( defined( 'AUTH_SALT' ) ? AUTH_SALT : ABSPATH ), true );
		$iv  = random_bytes( 16 );
		$ct  = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $ct ) {
			return '';
		}
		$mac = hash_hmac( 'sha256', $iv . $ct, $key, true );
		return 'enc:v1:' . base64_encode( $iv . $mac . $ct );
	}

	/**
	 * Decrypt an SMTP secret encrypted by encrypt_secret().
	 *
	 * @param string $stored
	 * @return string
	 */
	public static function decrypt_secret( $stored ) {
		$stored = (string) $stored;
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 === strpos( $stored, 'enc:b64:' ) ) {
			$dec = base64_decode( substr( $stored, 8 ), true );
			return false === $dec ? '' : $dec;
		}
		if ( 0 !== strpos( $stored, 'enc:v1:' ) ) {
			// Legacy plaintext fallback.
			return $stored;
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, 7 ), true );
		if ( false === $raw || strlen( $raw ) <= 48 ) {
			return '';
		}
		$key = hash( 'sha256', 'gemini_avatar_smtp|' . ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' ) . ( defined( 'AUTH_SALT' ) ? AUTH_SALT : ABSPATH ), true );
		$iv  = substr( $raw, 0, 16 );
		$mac = substr( $raw, 16, 32 );
		$ct  = substr( $raw, 48 );
		if ( ! hash_equals( $mac, hash_hmac( 'sha256', $iv . $ct, $key, true ) ) ) {
			return '';
		}
		$pt = openssl_decrypt( $ct, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return false === $pt ? '' : $pt;
	}

	/**
	 * Resolve effective SMTP configuration for B2B offer emails (wp-config constants > env > DB option).
	 *
	 * @return array
	 */
	public static function get_outreach_smtp_config() {
		$all = self::get_all();

		$host = '';
		if ( defined( 'GEMINI_AVATAR_SMTP_HOST' ) && '' !== trim( (string) GEMINI_AVATAR_SMTP_HOST ) ) {
			$host = trim( (string) GEMINI_AVATAR_SMTP_HOST );
		} elseif ( getenv( 'GEMINI_AVATAR_SMTP_HOST' ) ) {
			$host = trim( (string) getenv( 'GEMINI_AVATAR_SMTP_HOST' ) );
		} else {
			$host = trim( (string) ( $all['outreach_smtp_host'] ?? '' ) );
		}

		$port = (int) ( $all['outreach_smtp_port'] ?? 587 );
		if ( defined( 'GEMINI_AVATAR_SMTP_PORT' ) && (int) GEMINI_AVATAR_SMTP_PORT > 0 ) {
			$port = (int) GEMINI_AVATAR_SMTP_PORT;
		} elseif ( getenv( 'GEMINI_AVATAR_SMTP_PORT' ) ) {
			$port = (int) getenv( 'GEMINI_AVATAR_SMTP_PORT' );
		}
		$port = max( 1, min( 65535, $port ) );

		$encryption = strtolower( trim( (string) ( $all['outreach_smtp_encryption'] ?? 'tls' ) ) );
		if ( defined( 'GEMINI_AVATAR_SMTP_ENCRYPTION' ) ) {
			$encryption = strtolower( trim( (string) GEMINI_AVATAR_SMTP_ENCRYPTION ) );
		} elseif ( false !== getenv( 'GEMINI_AVATAR_SMTP_ENCRYPTION' ) && '' !== getenv( 'GEMINI_AVATAR_SMTP_ENCRYPTION' ) ) {
			$encryption = strtolower( trim( (string) getenv( 'GEMINI_AVATAR_SMTP_ENCRYPTION' ) ) );
		}
		if ( ! in_array( $encryption, array( 'tls', 'ssl', 'none' ), true ) ) {
			$encryption = 'tls';
		}

		$username = trim( (string) ( $all['outreach_smtp_username'] ?? '' ) );
		if ( defined( 'GEMINI_AVATAR_SMTP_USER' ) && '' !== trim( (string) GEMINI_AVATAR_SMTP_USER ) ) {
			$username = trim( (string) GEMINI_AVATAR_SMTP_USER );
		} elseif ( getenv( 'GEMINI_AVATAR_SMTP_USER' ) ) {
			$username = trim( (string) getenv( 'GEMINI_AVATAR_SMTP_USER' ) );
		}

		$password        = '';
		$password_source = 'Ei asetettu';
		if ( defined( 'GEMINI_AVATAR_SMTP_PASS' ) && '' !== (string) GEMINI_AVATAR_SMTP_PASS ) {
			$password        = (string) GEMINI_AVATAR_SMTP_PASS;
			$password_source = 'wp-config.php (GEMINI_AVATAR_SMTP_PASS)';
		} elseif ( false !== getenv( 'GEMINI_AVATAR_SMTP_PASS' ) && '' !== (string) getenv( 'GEMINI_AVATAR_SMTP_PASS' ) ) {
			$password        = (string) getenv( 'GEMINI_AVATAR_SMTP_PASS' );
			$password_source = 'Ympäristömuuttuja (GEMINI_AVATAR_SMTP_PASS)';
		} elseif ( ! empty( $all['outreach_smtp_password'] ) ) {
			$password        = self::decrypt_secret( (string) $all['outreach_smtp_password'] );
			$password_source = '' !== $password ? 'Tallennettu salattuna asetuksiin' : 'Ei asetettu';
		}

		$enabled = ! empty( $all['outreach_smtp_enabled'] );
		if ( defined( 'GEMINI_AVATAR_SMTP_ENABLED' ) ) {
			$enabled = (bool) GEMINI_AVATAR_SMTP_ENABLED;
		} elseif ( '' !== $host && defined( 'GEMINI_AVATAR_SMTP_HOST' ) ) {
			$enabled = true;
		}

		$auth = ! empty( $all['outreach_smtp_auth'] );
		if ( defined( 'GEMINI_AVATAR_SMTP_AUTH' ) ) {
			$auth = (bool) GEMINI_AVATAR_SMTP_AUTH;
		}

		return array(
			'enabled'           => $enabled,
			'host'              => $host,
			'port'              => $port,
			'encryption'        => $encryption,
			'auth'              => $auth,
			'username'          => $username,
			'password'          => $password,
			'has_password'      => ( '' !== $password ),
			'password_source'   => $password_source,
			'allow_self_signed' => ! empty( $all['outreach_smtp_allow_self_signed'] ),
			'timeout'           => max( 5, min( 60, (int) ( $all['outreach_smtp_timeout'] ?? 20 ) ) ),
		);
	}

	/**
	 * Fetch live Affiliate Partners from WordPress CPT `partner_logo` (logo_group = 'affiliate')
	 *
	 * @param string $lang 'fi' | 'en' | 'ar'
	 * @return array<int, array{id: int, title: string, category: string, url: string}>
	 */
	public static function get_live_affiliate_partners( $lang = 'fi' ) {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$lang = in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ? $lang : 'fi';
		$posts = get_posts(
			array(
				'post_type'      => 'partner_logo',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'meta_query'     => array(
					array(
						'key'     => 'logo_group',
						'value'   => 'affiliate',
						'compare' => '=',
					),
				),
			)
		);

		if ( empty( $posts ) || ! is_array( $posts ) ) {
			return array();
		}

		$partners = array();
		foreach ( $posts as $post ) {
			$url = function_exists( 'get_field' )
				? (string) get_field( 'logo_url', $post->ID )
				: (string) get_post_meta( $post->ID, 'logo_url', true );
			$url = trim( $url );
			if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
				continue;
			}

			$cat_field = 'partner_category_' . $lang;
			$category  = function_exists( 'get_field' )
				? (string) get_field( $cat_field, $post->ID )
				: (string) get_post_meta( $post->ID, $cat_field, true );
			if ( '' === trim( $category ) && 'fi' !== $lang ) {
				$category = function_exists( 'get_field' )
					? (string) get_field( 'partner_category_fi', $post->ID )
					: (string) get_post_meta( $post->ID, 'partner_category_fi', true );
			}

			$partners[] = array(
				'id'       => (int) $post->ID,
				'title'    => sanitize_text_field( get_the_title( $post->ID ) ),
				'category' => sanitize_text_field( $category ),
				'url'      => esc_url_raw( $url ),
			);
		}

		return $partners;
	}

	/**
	 * Check whether a URL matches an active Affiliate Partner link stored in WordPress `partner_logo`.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function is_allowed_affiliate_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return false;
		}
		$norm_target = rtrim( $url, '/' );
		foreach ( self::get_live_affiliate_partners( 'fi' ) as $partner ) {
			if ( rtrim( (string) $partner['url'], '/' ) === $norm_target ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Build combined Affiliate Partners catalog text (live WordPress `partner_logo` links + editable settings fallback).
	 *
	 * @param string $lang 'fi' | 'en' | 'ar'
	 * @return string
	 */
	public static function get_affiliate_catalog_text( $lang = 'fi' ) {
		$live_partners = self::get_live_affiliate_partners( $lang );
		$custom_text   = trim( (string) self::get( 'outreach_catalog_affiliate', '' ) );

		if ( ! empty( $live_partners ) ) {
			$header = ( 'en' === $lang )
				? "AFFILIATE PARTNERS (https://www.i4ware.fi/yritys/kumppanuudet/ — live verified affiliate links from i4ware Software, no extra cost to buyer):"
				: ( ( 'ar' === $lang )
					? "الشركاء التابعون (https://www.i4ware.fi/yritys/kumppanuudet/ — روابط الشراكة الرسمية من i4ware Software دون أي تكلفة إضافية):"
					: "AFFILIATE-KUMPPANIT (https://www.i4ware.fi/yritys/kumppanuudet/ – live-kumppanuuslinkit WordPressistä, ei lisäkuluja ostajalle):" );

			$lines = array( $header );
			foreach ( $live_partners as $p ) {
				$cat_part = '' !== $p['category'] ? ' — ' . $p['category'] : '';
				$lines[]  = '- ' . $p['title'] . $cat_part . ' | Osta / Tutustu: ' . $p['url'];
			}
			$lines[] = ( 'en' === $lang )
				? 'Disclosure: Some links are affiliate links; i4ware Software may receive a commission at no additional cost to the customer.'
				: 'Huom: Linkit ovat kumppanuuslinkkejä (affiliate-linkkejä), joista i4ware Software voi saada komission ilman asiakkaalle aiheutuvia lisäkuluja.';

			return implode( "\n", $lines );
		}

		return $custom_text;
	}

	/**
	 * Fetch live Technology / Main Partners from WordPress CPT `partner_logo` (excluding `affiliate`).
	 *
	 * @param string $lang 'fi' | 'en' | 'ar'
	 * @return array<int, array{id: int, title: string, url: string}>
	 */
	public static function get_live_technology_partners( $lang = 'fi' ) {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => 'partner_logo',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'     => 'logo_group',
						'value'   => 'affiliate',
						'compare' => '!=',
					),
					array(
						'key'     => 'logo_group',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		if ( empty( $posts ) || ! is_array( $posts ) ) {
			return array();
		}

		$partners = array();
		foreach ( $posts as $post ) {
			$title = sanitize_text_field( get_the_title( $post->ID ) );
			if ( '' === $title ) {
				continue;
			}
			$url = function_exists( 'get_field' )
				? (string) get_field( 'logo_url', $post->ID )
				: (string) get_post_meta( $post->ID, 'logo_url', true );
			$partners[] = array(
				'id'    => (int) $post->ID,
				'title' => $title,
				'url'   => esc_url_raw( trim( $url ) ),
			);
		}
		return $partners;
	}

	/**
	 * Fetch live Customer References from WordPress CPT `customer_logo`.
	 *
	 * @param string $lang 'fi' | 'en' | 'ar'
	 * @return array<int, array{id: int, title: string, use_case: string, url: string}>
	 */
	public static function get_live_customers( $lang = 'fi' ) {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$lang  = in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ? $lang : 'fi';
		$posts = get_posts(
			array(
				'post_type'      => 'customer_logo',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
			)
		);

		if ( empty( $posts ) || ! is_array( $posts ) ) {
			return array();
		}

		$customers = array();
		foreach ( $posts as $post ) {
			$title = sanitize_text_field( get_the_title( $post->ID ) );
			if ( '' === $title ) {
				continue;
			}
			$uc_field = 'use_case_' . $lang;
			$use_case = function_exists( 'get_field' )
				? (string) get_field( $uc_field, $post->ID )
				: (string) get_post_meta( $post->ID, $uc_field, true );
			if ( '' === trim( $use_case ) && 'fi' !== $lang ) {
				$use_case = function_exists( 'get_field' )
					? (string) get_field( 'use_case_fi', $post->ID )
					: (string) get_post_meta( $post->ID, 'use_case_fi', true );
			}
			$url = function_exists( 'get_field' )
				? (string) get_field( 'customer_url', $post->ID )
				: (string) get_post_meta( $post->ID, 'customer_url', true );

			$customers[] = array(
				'id'       => (int) $post->ID,
				'title'    => $title,
				'use_case' => sanitize_textarea_field( wp_strip_all_tags( $use_case ) ),
				'url'      => esc_url_raw( trim( $url ) ),
			);
		}
		return $customers;
	}

	/**
	 * Build combined Partnerships & Customers summary text for Knowledge Base and B2B Outreach context.
	 *
	 * @param string $lang 'fi' | 'en' | 'ar'
	 * @return string
	 */
	public static function get_partnerships_and_customers_text( $lang = 'fi' ) {
		$tech_partners = self::get_live_technology_partners( $lang );
		$customers     = self::get_live_customers( $lang );

		$lines   = array();
		$lines[] = 'KUMPPANUUDET (https://www.i4ware.fi/yritys/kumppanuudet/):';
		$lines[] = '- i4ware Softwaren teknologiakumppaneihin kuuluu Red Hat, Inc. (Raleigh, Pohjois-Carolina, USA — Red Hat Technology Partner).';
		if ( ! empty( $tech_partners ) ) {
			$names = array();
			foreach ( $tech_partners as $tp ) {
				$names[] = $tp['title'];
			}
			$lines[] = '- Muut kumppanit sivustolta: ' . implode( ', ', array_unique( $names ) ) . '.';
		}
		$lines[] = '- Samalla sivulla (https://www.i4ware.fi/yritys/kumppanuudet/) esitellään myös kaikki i4ware Softwaren Affiliate-kumppanit.';
		$lines[] = '';
		$lines[] = 'ASIAKKAAT JA REFERENSSIT (https://www.i4ware.fi/yritys/asiakkaat/):';
		if ( ! empty( $customers ) ) {
			foreach ( $customers as $c ) {
				$desc    = '' !== $c['use_case'] ? ' — ' . $c['use_case'] : '';
				$lines[] = '- ' . $c['title'] . $desc;
			}
		} else {
			$lines[] = '- Tutustu i4ware Softwaren asiakkaisiin ja referensseihin sivulla: https://www.i4ware.fi/yritys/asiakkaat/';
		}

		return implode( "\n", $lines );
	}

	/**
	 * Available prebuilt TTS voices
	 *
	 * @return array
	 */
	public static function get_tts_voices() {
		return array(
			'Puck'       => 'Puck (Selkeä, luonnollinen, suositus)',
			'Kore'       => 'Kore (Lämmin, vakaa)',
			'Fenrir'     => 'Fenrir (Matala, rauhallinen)',
			'Aoede'      => 'Aoede (Eloisa, kirkas)',
			'Zephyr'     => 'Zephyr (Kirkas, reipas)',
			'Orus'       => 'Orus (Vakaa, asiallinen)',
			'Autonoe'    => 'Autonoe (Ystävällinen)',
			'Umbriel'    => 'Umbriel (Rento)',
			'Erinome'    => 'Erinome (Kuulas)',
			'Laomedeia'  => 'Laomedeia (Innostava)',
			'Schedar'    => 'Schedar (Tasainen)',
		);
	}
}
