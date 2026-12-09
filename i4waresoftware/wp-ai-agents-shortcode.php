<?php
/**
 * WordPress AI Agents & Custom WordPress Plugins Landing Page Shortcode
 *
 * Shortcodes:
 *   [wp_ai_agents_landing]
 *   [wordpress_ai_agents]
 *   [i4ware_wp_ai_agents]
 *
 * Features:
 *   - Styled after html-fi.html / css-time.css (scoped under .wpa so it never leaks globally)
 *   - Full Polylang multilingual support (FI / EN / AR + RTL)
 *   - Native WordPress Meta Box on Page/Post editor (no ACF Pro required):
 *       * Add/edit/reorder/remove Media Library Gallery images (with category tabs + lightbox)
 *       * Add/edit/reorder/remove YouTube demo videos (URL or ID)
 *       * Add/edit/reorder/remove GitHub Open Source WordPress plugin links (pre-seeded with i4ware repos)
 *       * Optional per-page Hero/CTA overrides
 *
 * @package i4waresoftware
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Extract a clean 11-character YouTube Video ID from a full URL or raw ID.
 */
function wpa_extract_youtube_id($input)
{
	$input = trim((string) $input);
	if ('' === $input) {
		return '';
	}
	if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
		return $input;
	}
	if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $input, $m)) {
		return $m[1];
	}
	$parsed = wp_parse_url($input);
	if (!empty($parsed['query'])) {
		parse_str($parsed['query'], $q);
		if (!empty($q['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $q['v'])) {
			return $q['v'];
		}
	}
	return '';
}

/**
 * Default Open Source WordPress plugins on GitHub (foghorn-hash/i4ware_www)
 */
function wpa_get_default_github_plugins($lang = 'fi')
{
	$base = 'https://github.com/foghorn-hash/i4ware_www/tree/main/';

	$items = array(
		'fi' => array(
			array(
				'name' => 'Gemini Avatar Assistant',
				'tag'  => 'AI Avatar · Fish Audio',
				'url'  => $base . 'gemini-avatar-assistant',
				'desc' => 'Puhuva AI-avatar ja reaaliaikainen chat (Gemini / OpenAI + Fish Audio TTS), yrityskohtaiset tarjouslinkit, B2B-yrityshaku ja SMTP-lähetys.',
			),
			array(
				'name' => 'i4ware AI Video Blog',
				'tag'  => 'Gemini · Veo 3.1 · YouTube',
				'url'  => $base . 'i4ware-ai-video-blog',
				'desc' => 'Tuottaa automaattisesti käsikirjoituksen, Full HD -videoklipit Veo 3.1:llä, yhdistää ne FFmpegillä, lataa YouTubeen ja luo WordPress-blogiluonnoksen.',
			),
			array(
				'name' => 'i4ware AI SEO Agent',
				'tag'  => 'OpenAI · SEO · SERP',
				'url'  => $base . 'i4ware-ai-seo-agent',
				'desc' => 'Analysoi sivujen sisällön reaaliajassa, generoi hakukoneoptimoidut SEO-otsikot ja metakuvaukset sekä tarjoaa Google SERP -esikatselun ja massaanalyysin.',
			),
			array(
				'name' => 'CV OpenAI Polylang Translator',
				'tag'  => 'Polylang · FI/EN/AR · ACF',
				'url'  => $base . 'cv-openai-polylang-translator',
				'desc' => 'Gutenberg- ja ACF-yhteensopiva tekoälykääntäjä suomenkielisten sivujen kääntämiseen englanniksi ja B2B-arabiaksi human-in-the-loop -tarkistuksella.',
			),
			array(
				'name' => 'Word to Blog AI',
				'tag'  => 'DOCX · GPT-4o · Media',
				'url'  => $base . 'word-to-blog-ai',
				'desc' => 'Muuntaa .docx-asiakirjat kuvineen automaattisesti jäsennellyiksi WordPress-blogiartikkeleiksi (luonnoksina) ja tuo kuvat mediakirjastoon.',
			),
			array(
				'name' => 'Job Application Form & AI ATS',
				'tag'  => 'React · ATS · CV Scoring',
				'url'  => $base . 'job-application-form',
				'desc' => 'React-työhakemuslomake ja tekoälypohjainen hakijaseurantajärjestelmä, joka pisteyttää CV:t (0–100) avoimen paikan kriteerien mukaan.',
			),
			array(
				'name' => 'i4ware Lightbox Gallery',
				'tag'  => 'Gutenberg Block',
				'url'  => $base . 'i4ware-lightbox-gallery',
				'desc' => 'Kevyt ja moderni Gutenberg-kuvagallerialohko tummasävyisellä lightbox-ikkunalla ja näppäimistönavigaatiolla.',
			),
			array(
				'name' => 'i4ware ROI Calculator',
				'tag'  => 'React · Polylang',
				'url'  => $base . 'i4ware-roi-calculator',
				'desc' => 'Interaktiivinen React-pohjainen ROI- ja tuntisäästölaskuri ohjelmistoprojekteille ja työajanseurannalle (FI / EN / AR).',
			),
			array(
				'name' => 'WooCommerce REST Orders API',
				'tag'  => 'REST API · ALV / VAT',
				'url'  => $base . 'woo-rest',
				'desc' => 'Suorituskykyinen WooCommerce-tilausten REST API -rajapinta kotimaisen ALV:n, EU-käännetyn verovelvollisuuden ja 0 % -myynnin erittelyllä.',
			),
		),
		'en' => array(
			array(
				'name' => 'Gemini Avatar Assistant',
				'tag'  => 'AI Avatar · Fish Audio',
				'url'  => $base . 'gemini-avatar-assistant',
				'desc' => 'Talking AI avatar and live chat (Gemini / OpenAI + Fish Audio TTS) with personalized B2B offer links, company prospecting, and scoped SMTP outreach.',
			),
			array(
				'name' => 'i4ware AI Video Blog',
				'tag'  => 'Gemini · Veo 3.1 · YouTube',
				'url'  => $base . 'i4ware-ai-video-blog',
				'desc' => 'Generates scripts with Gemini, Full HD clips with Veo 3.1, stitches MP4 via FFmpeg, uploads via YouTube OAuth, and creates WordPress blog drafts.',
			),
			array(
				'name' => 'i4ware AI SEO Agent',
				'tag'  => 'OpenAI · SEO · SERP',
				'url'  => $base . 'i4ware-ai-seo-agent',
				'desc' => 'Real-time content analysis, automated SEO titles & meta descriptions, actionable optimization checklists, Google SERP preview, and bulk dashboard.',
			),
			array(
				'name' => 'CV OpenAI Polylang Translator',
				'tag'  => 'Polylang · FI/EN/AR · ACF',
				'url'  => $base . 'cv-openai-polylang-translator',
				'desc' => 'Gutenberg- and ACF-safe AI translator from Finnish into English and B2B Arabic with human-in-the-loop draft review and audit logging.',
			),
			array(
				'name' => 'Word to Blog AI',
				'tag'  => 'DOCX · GPT-4o · Media',
				'url'  => $base . 'word-to-blog-ai',
				'desc' => 'Converts .docx documents and embedded images directly into structured WordPress draft blog posts using PHPWord and OpenAI GPT-4o.',
			),
			array(
				'name' => 'Job Application Form & AI ATS',
				'tag'  => 'React · ATS · CV Scoring',
				'url'  => $base . 'job-application-form',
				'desc' => 'Multi-step React job application form with an AI-powered Applicant Tracking System that evaluates and scores CVs (0–100).',
			),
			array(
				'name' => 'i4ware Lightbox Gallery',
				'tag'  => 'Gutenberg Block',
				'url'  => $base . 'i4ware-lightbox-gallery',
				'desc' => 'Lightweight native Gutenberg image gallery block featuring a dark blurred lightbox viewer with keyboard and swipe controls.',
			),
			array(
				'name' => 'i4ware ROI Calculator',
				'tag'  => 'React · Polylang',
				'url'  => $base . 'i4ware-roi-calculator',
				'desc' => 'Interactive React ROI and time-tracking savings calculator with automatic Polylang localization (FI / EN / AR).',
			),
			array(
				'name' => 'WooCommerce REST Orders API',
				'tag'  => 'REST API · EU VAT',
				'url'  => $base . 'woo-rest',
				'desc' => 'High-speed WooCommerce orders REST endpoint with automated domestic VAT, EU reverse-charge, and non-EU 0% tax breakdowns.',
			),
		),
		'ar' => array(
			array(
				'name' => 'Gemini Avatar Assistant',
				'tag'  => 'AI Avatar · Fish Audio',
				'url'  => $base . 'gemini-avatar-assistant',
				'desc' => 'مساعد أفاتار ذكي ناطق ودردشة فورية (Gemini / OpenAI + Fish Audio) مع روابط عروض مخصصة للشركات وإرسال بريد SMTP.',
			),
			array(
				'name' => 'i4ware AI Video Blog',
				'tag'  => 'Gemini · Veo 3.1 · YouTube',
				'url'  => $base . 'i4ware-ai-video-blog',
				'desc' => 'إنشاء النصوص عبر Gemini وتوليد مقاطع فيديو Full HD عبر Veo 3.1 ودمجها بـ FFmpeg ورفعها إلى يوتيوب مع إنشاء مسودة مقال ووردبريس.',
			),
			array(
				'name' => 'i4ware AI SEO Agent',
				'tag'  => 'OpenAI · SEO · SERP',
				'url'  => $base . 'i4ware-ai-seo-agent',
				'desc' => 'وكيل ذكاء اصطناعي لتحليل المحتوى وتحسين محركات البحث مع توليد العناوين والوصف التعريفي ومعاينة نتائج جوجل.',
			),
			array(
				'name' => 'CV OpenAI Polylang Translator',
				'tag'  => 'Polylang · FI/EN/AR · ACF',
				'url'  => $base . 'cv-openai-polylang-translator',
				'desc' => 'مترجم ذكاء اصطناعي متوافق مع Gutenberg وACF لترجمة الصفحات إلى الإنجليزية والعربية للأعمال مع مراجعة بشرية.',
			),
			array(
				'name' => 'Word to Blog AI',
				'tag'  => 'DOCX · GPT-4o · Media',
				'url'  => $base . 'word-to-blog-ai',
				'desc' => 'تحويل مستندات Word مع الصور المضمنة تلقائياً إلى مقالات ووردبريس منظمة كمسودات باستخدام GPT-4o.',
			),
			array(
				'name' => 'Job Application Form & AI ATS',
				'tag'  => 'React · ATS · CV Scoring',
				'url'  => $base . 'job-application-form',
				'desc' => 'نموذج توظيف React متكامل مع نظام تتبع متقدمين يعمل بالذكاء الاصطناعي لتقييم السير الذاتية تلقائياً.',
			),
			array(
				'name' => 'i4ware Lightbox Gallery',
				'tag'  => 'Gutenberg Block',
				'url'  => $base . 'i4ware-lightbox-gallery',
				'desc' => 'مكوّن معرض صور أصلي لمحرر Gutenberg مع عارض Lightbox داكن وسريع الاستجابة.',
			),
			array(
				'name' => 'i4ware ROI Calculator',
				'tag'  => 'React · Polylang',
				'url'  => $base . 'i4ware-roi-calculator',
				'desc' => 'حاسبة تفاعلية للعائد على الاستثمار وتوفير الوقت مبنية بـ React مع دعم Polylang متعدد اللغات.',
			),
			array(
				'name' => 'WooCommerce REST Orders API',
				'tag'  => 'REST API · VAT',
				'url'  => $base . 'woo-rest',
				'desc' => 'واجهة برمجة تطبيقات REST سريعة لطلبات WooCommerce مع تفصيل تلقائي لضريبة القيمة المضافة ومعاملات الاتحاد الأوروبي.',
			),
		),
	);

	return isset($items[$lang]) ? $items[$lang] : $items['fi'];
}

/**
 * Localized UI copy (FI / EN / AR)
 */
function wpa_get_copy($lang = 'fi')
{
	$copy = array(
		'fi' => array(
			'hero_badge'      => 'WordPress AI Agents · Räätälöidyt lisäosat',
			'hero_title'      => 'Räätälöidyt WordPress-lisäosat ja <span>AI-agentit</span>',
			'hero_lead'       => 'Rakennamme yrityksellesi räätälöidyt WordPress-pluginit ja autonomiset tekoälyagentit: puhuvat AI-avatarit, SEO- ja käännösagentit, AI-videoblogit sekä API-integraatiot. Tutustu myös avoimen lähdekoodin WordPress-tuotteisiimme GitHubissa.',
			'btn_1_text'      => 'Tilaa räätälöity AI-lisäosa',
			'btn_2_text'      => 'Open Source GitHubissa',
			'trust_1'         => 'OpenAI, Gemini & Veo 3.1',
			'trust_2'         => 'Polylang-tuki (FI / EN / AR)',
			'trust_3'         => 'Gutenberg, React & REST API',
			'trust_4'         => 'Avoin lähdekoodi & oma omistusoikeus',

			'ben_title'       => 'Automaatiota suoraan WordPress-hallintaan',
			'ben_sub'         => 'Muutamme WordPressin älykkääksi liiketoiminta-alustaksi, joka palvelee asiakkaita, tuottaa sisältöä ja integroituu järjestelmiisi.',
			'benefits'        => array(
				array('Autonomiset AI-agentit', 'Kytkemme OpenAI-, Google Gemini- ja Veo 3.1 -mallit suoraan WordPressin työnkulkuihin hallitulla human-in-the-loop -hyväksynnällä.'),
				array('Puhuvat AI-avatarit & B2B-myynti', 'Reaaliaikaiset ääneen reagoivat AI-avatarit Fish Audio -puhesynteesillä, yrityskohtaisilla tarjouslinkeillä ja SMTP-viestinnällä.'),
				array('SEO-, käännös- & sisällöntuotanto', 'Automaattiset SEO-metatiedot, Google SERP -esikatselut, Polylang FI/EN/AR -käännökset ja .docx-dokumenttien muunnos artikkeleiksi.'),
				array('AI-videoblogi & YouTube-julkaisu', 'Käsikirjoitus Geminillä, Full HD -klipit Veo 3.1:llä, yhdistys FFmpegillä, jatkettava YouTube OAuth -lataus ja Gutenberg-luonnos.'),
				array('Rekrytointi & AI ATS -pisteytys', 'Monivaiheiset React-työhakemuslomakkeet, omien tietokantataulujen hallinta ja CV:iden automaattinen tekoälyarviointi (0–100).'),
				array('REST API, WooCommerce & tietoturva', 'Räätälöidyt rajapinnat, ALV-laskenta, taustatyöt (WP-Cron / Action Scheduler), nonce-suojaus ja salattu tunnustenhallinta.'),
			),

			'arch_badge'      => 'Arkkitehtuuri & Laatu',
			'arch_title'      => 'Suunniteltu tuotantokäyttöön, ei pelkäksi demoksi',
			'arch_lead'       => 'Jokainen räätälöity WordPress-lisäosa ja AI-agentti rakennetaan WordPressin parhaiden käytäntöjen mukaan: turvalliset käyttöoikeustarkistukset, tausta-ajot pitkille API-kutsuille, lokitus ja täysi omistusoikeus koodiin.',
			'arch_accent'     => '100 % WordPress-yhteensopiva PHP 8+ & React -toteutus',
			'arch_th_1'       => 'Osa-alue',
			'arch_th_2'       => 'Teknologia & Toteutus',
			'arch_rows'       => array(
				array('AI-moottorit', 'OpenAI GPT-4o / Responses API, Google Gemini Developer API & Vertex AI Veo 3.1'),
				array('Ääni & Video', 'Fish Audio TTS, animoidut SVG/Canvas-avatarit, FFmpeg/FFprobe & YouTube Data API v3'),
				array('Käyttöliittymä', 'Gutenberg-lohkot, React-sovellukset, WordPress Admin -näkymät ja wp.media-integraatiot'),
				array('Monikielisyys', 'Polylang FI / EN / AR (ml. RTL-taitto), ACF-kenttien ja lohkojen rakenneturvallinen kääntäminen'),
				array('Tietoturva', 'Nonce- ja capability-tarkistukset, AES-256-salaus, ympäristömuuttujat & human-in-the-loop'),
			),

			'gh_title'        => 'Open Source -tuotteemme WordPressiin GitHubissa',
			'gh_sub'          => 'Tutustu valmiisiin avoimen lähdekoodin WordPress-lisäosiimme ja AI-agentteihimme. Voit ottaa ne heti käyttöön tai tilata meiltä räätälöidyn jatkokehityksen.',
			'gh_open_btn'     => 'Avaa GitHubissa',
			'gh_all_btn'      => 'Katso koko GitHub-repositorio',

			'vid_title'       => 'Katso WordPress AI -agentit toiminnassa',
			'vid_sub'         => 'Esittelyvideoita tekoälyavustajista, automaatioista ja räätälöidyistä WordPress-lisäosista.',
			'play_video'      => 'Toista video',

			'gal_title'       => 'Kuvagalleria & käyttöliittymänäytteet',
			'gal_sub'         => 'Tutustu AI-agenttien hallintapaneeleihin, julkisiin näkymiin ja integraatioihin. Klikkaa kuvaa suurentaaksesi.',
			'tab_all'         => 'Kaikki',
			'tab_ai'          => 'AI-agentit',
			'tab_admin'       => 'Hallintapaneelit',
			'tab_int'         => 'Integraatiot',

			'cta_title'       => 'Haluatko oman AI-agentin tai räätälöidyn WordPress-lisäosan?',
			'cta_desc'        => 'Kerro ideastasi tai lähetä kuvaus työnkulustasi – suunnittelemme ja toteutamme toimivan, tietoturvallisen WordPress-lisäosan nopeasti ja kustannustehokkaasti.',
			'cta_btn'         => 'Ota yhteyttä & pyydä tarjous',
			'cta_trust'       => 'Yli 20 vuoden kokemus · Räätälöity yrityksellesi · Täysi lähdekoodi',

			'lb_viewer'       => 'Kuvan katseluohjelma',
			'lb_close'        => 'Sulje',
			'lb_prev'         => 'Edellinen',
			'lb_next'         => 'Seuraava',
		),
		'en' => array(
			'hero_badge'      => 'WordPress AI Agents · Custom Plugins',
			'hero_title'      => 'Custom WordPress Plugins &amp; <span>AI Agents</span>',
			'hero_lead'       => 'We build tailored WordPress plugins and autonomous AI agents for your business: talking AI avatars, SEO & multilingual translation agents, AI video blogging, and custom API integrations. Explore our ready-made open-source WordPress plugins on GitHub.',
			'btn_1_text'      => 'Order a Custom AI Plugin',
			'btn_2_text'      => 'Open Source on GitHub',
			'trust_1'         => 'OpenAI, Gemini & Veo 3.1',
			'trust_2'         => 'Polylang Multilingual (FI / EN / AR)',
			'trust_3'         => 'Gutenberg, React & REST API',
			'trust_4'         => 'Open Source & Full Code Ownership',

			'ben_title'       => 'Intelligent Automation Built Directly Into WordPress',
			'ben_sub'         => 'Turn WordPress into an AI-powered business platform that serves customers, produces multilingual content, and connects seamlessly to your stack.',
			'benefits'        => array(
				array('Autonomous AI Agents', 'We connect OpenAI, Google Gemini, and Veo 3.1 directly into WordPress workflows with safe human-in-the-loop approval.'),
				array('Talking AI Avatars & B2B Sales', 'Real-time audio-reactive AI avatars powered by Fish Audio TTS, personalized company offer links, and scoped SMTP outreach.'),
				array('SEO, Translation & Content Ops', 'Automated SEO metadata, Google SERP previews, Polylang FI/EN/AR translations, and .docx-to-blog publishing pipelines.'),
				array('AI Video Blogging & YouTube', 'Script generation with Gemini, Full HD clips with Veo 3.1, FFmpeg stitching, resumable YouTube OAuth upload, and Gutenberg drafts.'),
				array('Recruiting & AI ATS Scoring', 'Multi-step React job application forms, custom database tables, and automated AI CV evaluation and scoring (0–100).'),
				array('REST API, WooCommerce & Security', 'Custom APIs, EU VAT/reverse-charge calculations, background workers (WP-Cron / Action Scheduler), nonces, and encrypted credentials.'),
			),

			'arch_badge'      => 'Architecture & Quality',
			'arch_title'      => 'Engineered for Production, Not Just Prototypes',
			'arch_lead'       => 'Every custom WordPress plugin and AI agent follows strict WordPress engineering standards: capability & nonce checks, asynchronous background jobs for heavy AI calls, audit logging, and full code ownership.',
			'arch_accent'     => '100% WordPress-native PHP 8+ & React engineering',
			'arch_th_1'       => 'Layer',
			'arch_th_2'       => 'Technology & Implementation',
			'arch_rows'       => array(
				array('AI Engines', 'OpenAI GPT-4o / Responses API, Google Gemini Developer API & Vertex AI Veo 3.1'),
				array('Voice & Video', 'Fish Audio TTS, animated SVG/Canvas avatars, FFmpeg/FFprobe & YouTube Data API v3'),
				array('User Interface', 'Gutenberg blocks, React apps, WordPress Admin dashboards, and wp.media pickers'),
				array('Multilingual', 'Polylang FI / EN / AR (with RTL), block-safe and recursive ACF translation workflows'),
				array('Security', 'Nonce & capability checks, AES-256 secret encryption, env/wp-config overrides & audit logs'),
			),

			'gh_title'        => 'Our Open Source WordPress Products on GitHub',
			'gh_sub'          => 'Browse our ready-made open-source WordPress plugins and AI agents. Deploy them right away or commission custom extensions tailored to your workflow.',
			'gh_open_btn'     => 'View on GitHub',
			'gh_all_btn'      => 'Browse Full GitHub Repository',

			'vid_title'       => 'Watch WordPress AI Agents in Action',
			'vid_sub'         => 'Demo videos showcasing our AI assistants, automation pipelines, and custom WordPress plugins.',
			'play_video'      => 'Play video',

			'gal_title'       => 'Screenshot Gallery & UI Showcases',
			'gal_sub'         => 'Explore our AI agent admin dashboards, public interfaces, and integrations. Click any image to expand.',
			'tab_all'         => 'All',
			'tab_ai'          => 'AI Agents',
			'tab_admin'       => 'Admin Panels',
			'tab_int'         => 'Integrations',

			'cta_title'       => 'Need a Custom AI Agent or WordPress Plugin?',
			'cta_desc'        => 'Share your idea or workflow requirements — we design and deliver fast, secure, production-ready WordPress plugins tailored to your budget.',
			'cta_btn'         => 'Contact Us & Request a Quote',
			'cta_trust'       => '20+ Years Experience · Tailored to Your Business · Full Source Code',

			'lb_viewer'       => 'Image viewer',
			'lb_close'        => 'Close',
			'lb_prev'         => 'Previous',
			'lb_next'         => 'Next',
		),
		'ar' => array(
			'hero_badge'      => 'وكلاء الذكاء الاصطناعي لووردبريس · إضافات مخصصة',
			'hero_title'      => 'إضافات ووردبريس المخصصة و<span>وكلاء الذكاء الاصطناعي</span>',
			'hero_lead'       => 'نطوّر لشركتك إضافات ووردبريس مخصصة ووكلاء ذكاء اصطناعي مستقلين: أفاتار ناطق، وكلاء SEO والترجمة متعددة اللغات، مدونة الفيديو بالذكاء الاصطناعي وتكاملات API. استكشف أيضاً منتجاتنا مفتوحة المصدر لووردبريس على GitHub.',
			'btn_1_text'      => 'اطلب إضافة ذكاء اصطناعي مخصصة',
			'btn_2_text'      => 'المصدر المفتوح على GitHub',
			'trust_1'         => 'OpenAI وGemini وVeo 3.1',
			'trust_2'         => 'دعم Polylang (FI / EN / AR)',
			'trust_3'         => 'Gutenberg وReact وREST API',
			'trust_4'         => 'مصدر مفتوح وملكية كاملة للكود',

			'ben_title'       => 'أتمتة ذكية مدمجة مباشرة داخل ووردبريس',
			'ben_sub'         => 'نحوّل موقع ووردبريس إلى منصة أعمال ذكية تخدم العملاء وتنتج المحتوى وتتكامل بسلاسة مع أنظمتك.',
			'benefits'        => array(
				array('وكلاء ذكاء اصطناعي مستقلون', 'نربط نماذج OpenAI وGoogle Gemini وVeo 3.1 مباشرة داخل سير عمل ووردبريس مع مراجعة وموافقة بشرية آمنة.'),
				array('أفاتار ناطق ومبيعات B2B', 'مساعد أفاتار تفاعلي بالصوت عبر Fish Audio مع روابط عروض مخصصة للشركات وإرسال بريد SMTP احترافي.'),
				array('تحسين محركات البحث والترجمة', 'توليد تلقائي لبيانات SEO ومعاينة Google SERP وترجمة Polylang (FI/EN/AR) وتحويل ملفات Word إلى مقالات.'),
				array('مدونة الفيديو والرفع إلى يوتيوب', 'كتابة السيناريو بـ Gemini وتوليد مقاطع Full HD عبر Veo 3.1 والدمج بـ FFmpeg والرفع عبر YouTube OAuth.'),
				array('التوظيف وتقييم السير الذاتية ATS', 'نماذج توظيف متعددة الخطوات بـ React مع جداول بيانات مخصصة وتقييم تلقائي للسير الذاتية بالذكاء الاصطناعي.'),
				array('واجهات REST وWooCommerce والأمان', 'تكاملات مخصصة وحساب ضريبة القيمة المضافة ومعالجة في الخلفية وحماية الصلاحيات وتشفير المفاتيح.'),
			),

			'arch_badge'      => 'البنية والجودة',
			'arch_title'      => 'مصممة للإنتاج الفعلي وليس للتجربة فقط',
			'arch_lead'       => 'تُبنى كل إضافة ووردبريس ووكيل ذكاء اصطناعي وفق أفضل معايير ووردبريس: فحص الصلاحيات وNonce والمهام الخلفية لطلبات الذكاء الاصطناعي وسجلات التدقيق والملكية الكاملة للكود.',
			'arch_accent'     => 'تطوير أصلي 100% لووردبريس بـ PHP 8+ وReact',
			'arch_th_1'       => 'المكوّن',
			'arch_th_2'       => 'التقنية والتنفيذ',
			'arch_rows'       => array(
				array('محركات الذكاء', 'OpenAI GPT-4o / Responses API وGoogle Gemini API وVertex AI Veo 3.1'),
				array('الصوت والفيديو', 'Fish Audio TTS وأفاتار SVG/Canvas متحرك وFFmpeg وYouTube Data API v3'),
				array('واجهة المستخدم', 'مكوّنات Gutenberg وتطبيقات React ولوحات إدارة ووردبريس ومكتبة الوسائط'),
				array('تعدد اللغات', 'Polylang (FI / EN / AR مع RTL) وترجمة آمنة لمكوّنات Gutenberg وحقول ACF'),
				array('الأمان', 'تحقق Nonce والصلاحيات وتشفير AES-256 ومتغيرات البيئة وسجلات المراجعة'),
			),

			'gh_title'        => 'منتجاتنا مفتوحة المصدر لووردبريس على GitHub',
			'gh_sub'          => 'استعرض إضافات ووردبريس ووكلاء الذكاء الاصطناعي الجاهزة مفتوحة المصدر. يمكنك استخدامها فوراً أو طلب تخصيصها حسب احتياجات عملك.',
			'gh_open_btn'     => 'عرض على GitHub',
			'gh_all_btn'      => 'تصفح مستودع GitHub الكامل',

			'vid_title'       => 'شاهد وكلاء ووردبريس للذكاء الاصطناعي أثناء العمل',
			'vid_sub'         => 'مقاطع فيديو توضيحية لمساعدي الذكاء الاصطناعي والأتمتة والإضافات المخصصة لووردبريس.',
			'play_video'      => 'تشغيل الفيديو',

			'gal_title'       => 'معرض الصور ولقطات الواجهة',
			'gal_sub'         => 'استكشف لوحات تحكم وكلاء الذكاء الاصطناعي والواجهات العامة والتكاملات. انقر على أي صورة لتكبيرها.',
			'tab_all'         => 'الكل',
			'tab_ai'          => 'وكلاء AI',
			'tab_admin'       => 'لوحات التحكم',
			'tab_int'         => 'التكاملات',

			'cta_title'       => 'هل تحتاج إلى وكيل ذكاء اصطناعي أو إضافة ووردبريس مخصصة؟',
			'cta_desc'        => 'شاركنا فكرتك أو متطلبات سير العمل – نصمم وننفذ إضافة ووردبريس آمنة وسريعة تناسب أعمالك وميزانيتك.',
			'cta_btn'         => 'تواصل معنا واطلب عرض سعر',
			'cta_trust'       => 'خبرة أكثر من 20 عاماً · مصممة لعملك · كود مصدري كامل',

			'lb_viewer'       => 'عارض الصور',
			'lb_close'        => 'إغلاق',
			'lb_prev'         => 'السابق',
			'lb_next'         => 'التالي',
		),
	);

	return isset($copy[$lang]) ? $copy[$lang] : $copy['fi'];
}

/**
 * Enqueue front-end stylesheet registration
 */
add_action('wp_enqueue_scripts', function () {
	wp_register_style(
		'i4ware-wp-ai-agents-style',
		get_template_directory_uri() . '/assets/css/wp-ai-agents.css',
		array(),
		'1.0.0'
	);
});

/**
 * Enqueue wp.media on Post/Page editor screens for the WordPress AI Agents Meta Box
 */
add_action('admin_enqueue_scripts', function ($hook) {
	if ('post.php' !== $hook && 'post-new.php' !== $hook) {
		return;
	}
	wp_enqueue_media();
});

/**
 * Register native WordPress Meta Box on Pages & Posts
 * (Only stores _wpa_* meta keys — never touches _wp_page_template)
 */
add_action('add_meta_boxes', function () {
	foreach (array('page', 'post') as $screen) {
		add_meta_box(
			'wpa_landing_builder_box',
			__('WordPress AI Agents — Galleria, YouTube-videot & GitHub-linkit', 'i4waresoftware'),
			'wpa_render_admin_meta_box',
			$screen,
			'normal',
			'default'
		);
	}
});

function wpa_render_admin_meta_box($post)
{
	wp_nonce_field('wpa_save_landing_meta', 'wpa_landing_meta_nonce');

	$gallery   = get_post_meta($post->ID, '_wpa_gallery_items', true);
	$videos    = get_post_meta($post->ID, '_wpa_video_items', true);
	$githubs   = get_post_meta($post->ID, '_wpa_github_items', true);
	$overrides = get_post_meta($post->ID, '_wpa_overrides', true);

	$gallery   = is_array($gallery) ? $gallery : array();
	$videos    = is_array($videos) ? $videos : array();
	$githubs   = is_array($githubs) ? $githubs : array();
	$overrides = is_array($overrides) ? $overrides : array();

	$post_lang = 'fi';
	if (function_exists('pll_get_post_language')) {
		$pl = pll_get_post_language($post->ID, 'slug');
		if (in_array($pl, array('fi', 'en', 'ar'), true)) {
			$post_lang = $pl;
		}
	}
	$default_gh_json = wp_json_encode(wpa_get_default_github_plugins($post_lang));
	?>
	<style>
		.wpa-admin-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
		.wpa-admin-note { background: #f0f6fc; border-left: 4px solid #6366f1; padding: 10px 14px; margin: 0 0 14px; font-size: 13px; }
		.wpa-admin-tabs { display: flex; gap: 6px; border-bottom: 1px solid #dcdcde; margin-bottom: 16px; flex-wrap: wrap; }
		.wpa-admin-tab { background: #f6f7f7; border: 1px solid #dcdcde; border-bottom: none; padding: 8px 14px; cursor: pointer; font-weight: 600; font-size: 13px; border-radius: 4px 4px 0 0; }
		.wpa-admin-tab.is-active { background: #fff; color: #4f46e5; border-bottom: 1px solid #fff; margin-bottom: -1px; }
		.wpa-admin-pane { display: none; }
		.wpa-admin-pane.is-active { display: block; }
		.wpa-repeater-list { display: flex; flex-direction: column; gap: 12px; margin: 12px 0; }
		.wpa-repeater-row { background: #fafafa; border: 1px solid #dcdcde; border-radius: 6px; padding: 12px; display: grid; gap: 10px; }
		.wpa-repeater-row--gallery { grid-template-columns: 96px 1fr 160px auto; align-items: center; }
		.wpa-repeater-row--video { grid-template-columns: 1fr 120px 1fr auto; align-items: start; }
		.wpa-repeater-row--github { grid-template-columns: 1fr 180px 1fr auto; align-items: start; }
		.wpa-repeater-row .wpa-full { grid-column: 1 / -2; }
		.wpa-repeater-row input[type="text"],
		.wpa-repeater-row input[type="url"],
		.wpa-repeater-row select,
		.wpa-repeater-row textarea { width: 100%; }
		.wpa-thumb-box { width: 96px; height: 64px; background: #111; border-radius: 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; }
		.wpa-thumb-box img { width: 100%; height: 100%; object-fit: cover; display: block; }
		.wpa-row-actions { display: flex; flex-direction: column; gap: 4px; }
		.wpa-row-actions .button { padding: 0 8px; line-height: 24px; min-height: 26px; font-size: 12px; }
		.wpa-admin-toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 8px; }
		.wpa-field-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
		@media (max-width: 960px) {
			.wpa-repeater-row--gallery,
			.wpa-repeater-row--video,
			.wpa-repeater-row--github,
			.wpa-field-grid { grid-template-columns: 1fr; }
			.wpa-repeater-row .wpa-full { grid-column: auto; }
		}
	</style>

	<div class="wpa-admin-wrap" id="wpaAdminMetaBox">
		<div class="wpa-admin-note">
			<strong>Lyhytkoodi:</strong> <code>[wp_ai_agents_landing]</code> (toimii myös <code>[wordpress_ai_agents]</code>). Jos jätät listat tyhjiksi, käytetään automaattisesti Polylang-kielen (FI / EN / AR) oletussisältöjä ja i4waren valmiita GitHub-tuotteita.
		</div>

		<div class="wpa-admin-tabs">
			<button type="button" class="wpa-admin-tab is-active" data-pane="gallery">Kuvagalleria (<?php echo count($gallery); ?>)</button>
			<button type="button" class="wpa-admin-tab" data-pane="videos">YouTube-videot (<?php echo count($videos); ?>)</button>
			<button type="button" class="wpa-admin-tab" data-pane="github">GitHub Open Source (<?php echo count($githubs); ?>)</button>
			<button type="button" class="wpa-admin-tab" data-pane="overrides">Tekstit &amp; CTA (valinnainen)</button>
		</div>

		<!-- TAB 1: GALLERY -->
		<div class="wpa-admin-pane is-active" data-pane="gallery">
			<div class="wpa-admin-toolbar">
				<button type="button" class="button button-primary" id="wpaAddGalleryBtn">+ Lisää kuvia mediakirjastosta</button>
			</div>
			<div class="wpa-repeater-list" id="wpaGalleryList">
				<?php foreach ($gallery as $idx => $item) :
					$img_id  = isset($item['id']) ? (int) $item['id'] : 0;
					$img_url = !empty($item['url']) ? $item['url'] : ($img_id ? wp_get_attachment_image_url($img_id, 'medium') : '');
					$caption = isset($item['caption']) ? $item['caption'] : '';
					$cat     = isset($item['category']) ? $item['category'] : 'ai';
				?>
					<div class="wpa-repeater-row wpa-repeater-row--gallery">
						<div class="wpa-thumb-box">
							<?php if ($img_url) : ?><img src="<?php echo esc_url($img_url); ?>" alt="" /><?php endif; ?>
							<input type="hidden" name="wpa_gallery[<?php echo (int) $idx; ?>][id]" value="<?php echo esc_attr($img_id); ?>" />
							<input type="hidden" name="wpa_gallery[<?php echo (int) $idx; ?>][url]" value="<?php echo esc_url($img_url); ?>" />
						</div>
						<div>
							<label><strong>Kuvateksti</strong></label>
							<input type="text" name="wpa_gallery[<?php echo (int) $idx; ?>][caption]" value="<?php echo esc_attr($caption); ?>" placeholder="Esim. AI SEO Agent — Google SERP -esikatselu" />
						</div>
						<div>
							<label><strong>Kategoria</strong></label>
							<select name="wpa_gallery[<?php echo (int) $idx; ?>][category]">
								<option value="ai" <?php selected($cat, 'ai'); ?>>AI-agentit</option>
								<option value="admin" <?php selected($cat, 'admin'); ?>>Hallintapaneelit</option>
								<option value="integrations" <?php selected($cat, 'integrations'); ?>>Integraatiot</option>
							</select>
						</div>
						<div class="wpa-row-actions">
							<button type="button" class="button wpa-move-up" title="Siirrä ylös">&uarr;</button>
							<button type="button" class="button wpa-move-down" title="Siirrä alas">&darr;</button>
							<button type="button" class="button wpa-remove-row" title="Poista">&times;</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- TAB 2: YOUTUBE VIDEOS -->
		<div class="wpa-admin-pane" data-pane="videos">
			<div class="wpa-admin-toolbar">
				<button type="button" class="button button-primary" id="wpaAddVideoBtn">+ Lisää YouTube-video</button>
			</div>
			<div class="wpa-repeater-list" id="wpaVideoList">
				<?php foreach ($videos as $idx => $vid) : ?>
					<div class="wpa-repeater-row wpa-repeater-row--video">
						<div>
							<label><strong>Videon otsikko</strong></label>
							<input type="text" name="wpa_videos[<?php echo (int) $idx; ?>][title]" value="<?php echo esc_attr($vid['title'] ?? ''); ?>" placeholder="Esim. Gemini Avatar Assistant -demo" />
						</div>
						<div>
							<label><strong>Kieli-tunniste</strong></label>
							<input type="text" name="wpa_videos[<?php echo (int) $idx; ?>][lang]" value="<?php echo esc_attr($vid['lang'] ?? ''); ?>" placeholder="Suomi / EN" />
						</div>
						<div>
							<label><strong>YouTube URL tai Video ID</strong></label>
							<input type="text" name="wpa_videos[<?php echo (int) $idx; ?>][youtube]" value="<?php echo esc_attr($vid['youtube'] ?? ''); ?>" placeholder="https://youtu.be/... tai 11-merkkinen ID" />
						</div>
						<div class="wpa-row-actions">
							<button type="button" class="button wpa-move-up" title="Siirrä ylös">&uarr;</button>
							<button type="button" class="button wpa-move-down" title="Siirrä alas">&darr;</button>
							<button type="button" class="button wpa-remove-row" title="Poista">&times;</button>
						</div>
						<div class="wpa-full">
							<label><strong>Kuvaus</strong></label>
							<textarea rows="2" name="wpa_videos[<?php echo (int) $idx; ?>][desc]" placeholder="Lyhyt esittely videosta..."><?php echo esc_textarea($vid['desc'] ?? ''); ?></textarea>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- TAB 3: GITHUB OPEN SOURCE -->
		<div class="wpa-admin-pane" data-pane="github">
			<div class="wpa-admin-toolbar">
				<button type="button" class="button button-primary" id="wpaAddGithubBtn">+ Lisää GitHub-linkki</button>
				<button type="button" class="button" id="wpaLoadDefaultGithubBtn">Lataa i4waren oletus-GitHub-tuotteet (9 kpl)</button>
			</div>
			<p class="description">Jos lista on tyhjä, näytetään automaattisesti kaikki 9 i4waren avoimen lähdekoodin WordPress-lisäosaa. Kun lisäät tai lataat kohteet tähän, voit muokata, järjestää ja lisätä uusia GitHub-linkkejä vapaasti.</p>
			<div class="wpa-repeater-list" id="wpaGithubList">
				<?php foreach ($githubs as $idx => $gh) : ?>
					<div class="wpa-repeater-row wpa-repeater-row--github">
						<div>
							<label><strong>Tuotteen / pluginin nimi</strong></label>
							<input type="text" name="wpa_github[<?php echo (int) $idx; ?>][name]" value="<?php echo esc_attr($gh['name'] ?? ''); ?>" placeholder="Esim. i4ware AI Video Blog" />
						</div>
						<div>
							<label><strong>Tunniste / Stack</strong></label>
							<input type="text" name="wpa_github[<?php echo (int) $idx; ?>][tag]" value="<?php echo esc_attr($gh['tag'] ?? ''); ?>" placeholder="Esim. Gemini · Veo 3.1" />
						</div>
						<div>
							<label><strong>GitHub URL</strong></label>
							<input type="url" name="wpa_github[<?php echo (int) $idx; ?>][url]" value="<?php echo esc_url($gh['url'] ?? ''); ?>" placeholder="https://github.com/foghorn-hash/i4ware_www/tree/main/..." />
						</div>
						<div class="wpa-row-actions">
							<button type="button" class="button wpa-move-up" title="Siirrä ylös">&uarr;</button>
							<button type="button" class="button wpa-move-down" title="Siirrä alas">&darr;</button>
							<button type="button" class="button wpa-remove-row" title="Poista">&times;</button>
						</div>
						<div class="wpa-full">
							<label><strong>Lyhyt kuvaus</strong></label>
							<textarea rows="2" name="wpa_github[<?php echo (int) $idx; ?>][desc]" placeholder="Mitä lisäosa tekee..."><?php echo esc_textarea($gh['desc'] ?? ''); ?></textarea>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- TAB 4: OPTIONAL OVERRIDES -->
		<div class="wpa-admin-pane" data-pane="overrides">
			<div class="wpa-field-grid">
				<div>
					<label><strong>Hero-otsikko (valinnainen, tukee &lt;span&gt;)</strong></label>
					<input type="text" name="wpa_overrides[hero_title]" value="<?php echo esc_attr($overrides['hero_title'] ?? ''); ?>" placeholder="Jätä tyhjäksi oletuskäännökselle" />
				</div>
				<div>
					<label><strong>CTA / Tarjouspyyntö -URL (valinnainen)</strong></label>
					<input type="url" name="wpa_overrides[cta_url]" value="<?php echo esc_url($overrides['cta_url'] ?? ''); ?>" placeholder="Oletus: yhteystiedot-sivu" />
				</div>
				<div style="grid-column: 1 / -1;">
					<label><strong>Hero-esittelyteksti (valinnainen)</strong></label>
					<textarea rows="2" name="wpa_overrides[hero_lead]" placeholder="Jätä tyhjäksi oletuskäännökselle"><?php echo esc_textarea($overrides['hero_lead'] ?? ''); ?></textarea>
				</div>
				<div style="grid-column: 1 / -1;">
					<label><strong>GitHub-päärepositorion URL (valinnainen)</strong></label>
					<input type="url" name="wpa_overrides[github_repo_url]" value="<?php echo esc_url($overrides['github_repo_url'] ?? ''); ?>" placeholder="https://github.com/foghorn-hash/i4ware_www" />
				</div>
			</div>
		</div>
	</div>

	<script>
	(function () {
		var box = document.getElementById('wpaAdminMetaBox');
		if (!box) return;

		var defaultGithubItems = <?php echo $default_gh_json ? $default_gh_json : '[]'; ?>;

		function escAttr(str) {
			return String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
		}

		// Tab switching
		box.querySelectorAll('.wpa-admin-tab').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var target = btn.getAttribute('data-pane');
				box.querySelectorAll('.wpa-admin-tab').forEach(function (t) { t.classList.remove('is-active'); });
				box.querySelectorAll('.wpa-admin-pane').forEach(function (p) { p.classList.remove('is-active'); });
				btn.classList.add('is-active');
				var pane = box.querySelector('.wpa-admin-pane[data-pane="' + target + '"]');
				if (pane) pane.classList.add('is-active');
			});
		});

		function reindex(listEl, prefix) {
			Array.prototype.slice.call(listEl.children).forEach(function (row, i) {
				row.querySelectorAll('[name]').forEach(function (el) {
					el.name = el.name.replace(new RegExp('^' + prefix + '\\[\\d+\\]'), prefix + '[' + i + ']');
				});
			});
		}

		// Delegate Move Up / Down / Remove
		box.addEventListener('click', function (e) {
			var row = e.target.closest('.wpa-repeater-row');
			if (!row) return;
			var list = row.parentElement;
			var prefix = list.id === 'wpaGalleryList' ? 'wpa_gallery' : (list.id === 'wpaVideoList' ? 'wpa_videos' : 'wpa_github');

			if (e.target.classList.contains('wpa-remove-row')) {
				row.remove();
				reindex(list, prefix);
			} else if (e.target.classList.contains('wpa-move-up') && row.previousElementSibling) {
				list.insertBefore(row, row.previousElementSibling);
				reindex(list, prefix);
			} else if (e.target.classList.contains('wpa-move-down') && row.nextElementSibling) {
				list.insertBefore(row.nextElementSibling, row);
				reindex(list, prefix);
			}
		});

		// Add Gallery Images via wp.media
		var addGalleryBtn = document.getElementById('wpaAddGalleryBtn');
		var galleryList = document.getElementById('wpaGalleryList');
		if (addGalleryBtn && galleryList) {
			var mediaFrame = null;
			addGalleryBtn.addEventListener('click', function () {
				if (typeof wp === 'undefined' || !wp.media) {
					alert('WordPress-mediakirjasto ei ole ladattu.');
					return;
				}
				if (!mediaFrame) {
					mediaFrame = wp.media({
						title: 'Valitse kuvat galleriaan',
						button: { text: 'Lisää galleriaan' },
						library: { type: 'image' },
						multiple: true
					});
					mediaFrame.on('select', function () {
						var selection = mediaFrame.state().get('selection');
						selection.each(function (att) {
							var data = att.toJSON();
							var idx = galleryList.children.length;
							var imgUrl = (data.sizes && data.sizes.large ? data.sizes.large.url : data.url) || '';
							var cap = data.caption || data.title || data.alt || '';
							var row = document.createElement('div');
							row.className = 'wpa-repeater-row wpa-repeater-row--gallery';
							row.innerHTML =
								'<div class="wpa-thumb-box">' +
									'<img src="' + escAttr(imgUrl) + '" alt="" />' +
									'<input type="hidden" name="wpa_gallery[' + idx + '][id]" value="' + escAttr(data.id) + '" />' +
									'<input type="hidden" name="wpa_gallery[' + idx + '][url]" value="' + escAttr(data.url) + '" />' +
								'</div>' +
								'<div><label><strong>Kuvateksti</strong></label><input type="text" name="wpa_gallery[' + idx + '][caption]" value="' + escAttr(cap) + '" /></div>' +
								'<div><label><strong>Kategoria</strong></label><select name="wpa_gallery[' + idx + '][category]"><option value="ai">AI-agentit</option><option value="admin">Hallintapaneelit</option><option value="integrations">Integraatiot</option></select></div>' +
								'<div class="wpa-row-actions"><button type="button" class="button wpa-move-up">&uarr;</button><button type="button" class="button wpa-move-down">&darr;</button><button type="button" class="button wpa-remove-row">&times;</button></div>';
							galleryList.appendChild(row);
						});
						reindex(galleryList, 'wpa_gallery');
					});
				}
				mediaFrame.open();
			});
		}

		// Add YouTube Video row
		var addVideoBtn = document.getElementById('wpaAddVideoBtn');
		var videoList = document.getElementById('wpaVideoList');
		if (addVideoBtn && videoList) {
			addVideoBtn.addEventListener('click', function () {
				var idx = videoList.children.length;
				var row = document.createElement('div');
				row.className = 'wpa-repeater-row wpa-repeater-row--video';
				row.innerHTML =
					'<div><label><strong>Videon otsikko</strong></label><input type="text" name="wpa_videos[' + idx + '][title]" value="" placeholder="Esim. AI Video Blog -esittely" /></div>' +
					'<div><label><strong>Kieli-tunniste</strong></label><input type="text" name="wpa_videos[' + idx + '][lang]" value="Suomi" placeholder="Suomi / EN" /></div>' +
					'<div><label><strong>YouTube URL tai Video ID</strong></label><input type="text" name="wpa_videos[' + idx + '][youtube]" value="" placeholder="https://youtu.be/... tai 11-merkkinen ID" /></div>' +
					'<div class="wpa-row-actions"><button type="button" class="button wpa-move-up">&uarr;</button><button type="button" class="button wpa-move-down">&darr;</button><button type="button" class="button wpa-remove-row">&times;</button></div>' +
					'<div class="wpa-full"><label><strong>Kuvaus</strong></label><textarea rows="2" name="wpa_videos[' + idx + '][desc]" placeholder="Lyhyt esittely videosta..."></textarea></div>';
				videoList.appendChild(row);
			});
		}

		// Add GitHub row helper
		var addGithubBtn = document.getElementById('wpaAddGithubBtn');
		var loadDefaultGhBtn = document.getElementById('wpaLoadDefaultGithubBtn');
		var githubList = document.getElementById('wpaGithubList');
		function appendGithubRow(item) {
			var idx = githubList.children.length;
			var row = document.createElement('div');
			row.className = 'wpa-repeater-row wpa-repeater-row--github';
			row.innerHTML =
				'<div><label><strong>Tuotteen / pluginin nimi</strong></label><input type="text" name="wpa_github[' + idx + '][name]" value="' + escAttr(item.name || '') + '" /></div>' +
				'<div><label><strong>Tunniste / Stack</strong></label><input type="text" name="wpa_github[' + idx + '][tag]" value="' + escAttr(item.tag || '') + '" /></div>' +
				'<div><label><strong>GitHub URL</strong></label><input type="url" name="wpa_github[' + idx + '][url]" value="' + escAttr(item.url || '') + '" /></div>' +
				'<div class="wpa-row-actions"><button type="button" class="button wpa-move-up">&uarr;</button><button type="button" class="button wpa-move-down">&darr;</button><button type="button" class="button wpa-remove-row">&times;</button></div>' +
				'<div class="wpa-full"><label><strong>Lyhyt kuvaus</strong></label><textarea rows="2" name="wpa_github[' + idx + '][desc]">' + escAttr(item.desc || '') + '</textarea></div>';
			githubList.appendChild(row);
		}
		if (addGithubBtn && githubList) {
			addGithubBtn.addEventListener('click', function () {
				appendGithubRow({ name: '', tag: 'WordPress Plugin', url: 'https://github.com/foghorn-hash/i4ware_www/tree/main/', desc: '' });
			});
		}
		if (loadDefaultGhBtn && githubList) {
			loadDefaultGhBtn.addEventListener('click', function () {
				defaultGithubItems.forEach(appendGithubRow);
				reindex(githubList, 'wpa_github');
			});
		}
	})();
	</script>
	<?php
}

/**
 * Save handler for the WordPress AI Agents Meta Box
 */
add_action('save_post', function ($post_id) {
	if (!isset($_POST['wpa_landing_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpa_landing_meta_nonce'])), 'wpa_save_landing_meta')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	if (wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
		return;
	}

	// 1. Gallery items
	$clean_gallery = array();
	if (isset($_POST['wpa_gallery']) && is_array($_POST['wpa_gallery'])) {
		$raw_gallery = wp_unslash($_POST['wpa_gallery']);
		foreach ($raw_gallery as $row) {
			if (!is_array($row)) {
				continue;
			}
			$img_id  = isset($row['id']) ? absint($row['id']) : 0;
			$img_url = isset($row['url']) ? esc_url_raw($row['url']) : '';
			if ($img_id <= 0 && '' === $img_url) {
				continue;
			}
			$cat = isset($row['category']) ? sanitize_key($row['category']) : 'ai';
			if (!in_array($cat, array('ai', 'admin', 'integrations'), true)) {
				$cat = 'ai';
			}
			$clean_gallery[] = array(
				'id'       => $img_id,
				'url'      => $img_url,
				'caption'  => isset($row['caption']) ? sanitize_text_field($row['caption']) : '',
				'category' => $cat,
			);
		}
	}
	update_post_meta($post_id, '_wpa_gallery_items', $clean_gallery);

	// 2. YouTube video items
	$clean_videos = array();
	if (isset($_POST['wpa_videos']) && is_array($_POST['wpa_videos'])) {
		$raw_videos = wp_unslash($_POST['wpa_videos']);
		foreach ($raw_videos as $row) {
			if (!is_array($row)) {
				continue;
			}
			$yt_raw = isset($row['youtube']) ? sanitize_text_field($row['youtube']) : '';
			$yt_id  = wpa_extract_youtube_id($yt_raw);
			if ('' === $yt_id) {
				continue;
			}
			$clean_videos[] = array(
				'title'   => isset($row['title']) ? sanitize_text_field($row['title']) : '',
				'lang'    => isset($row['lang']) ? sanitize_text_field($row['lang']) : '',
				'youtube' => $yt_raw,
				'vid_id'  => $yt_id,
				'desc'    => isset($row['desc']) ? sanitize_textarea_field($row['desc']) : '',
			);
		}
	}
	update_post_meta($post_id, '_wpa_video_items', $clean_videos);

	// 3. GitHub Open Source items
	$clean_github = array();
	if (isset($_POST['wpa_github']) && is_array($_POST['wpa_github'])) {
		$raw_gh = wp_unslash($_POST['wpa_github']);
		foreach ($raw_gh as $row) {
			if (!is_array($row)) {
				continue;
			}
			$name = isset($row['name']) ? sanitize_text_field($row['name']) : '';
			$url  = isset($row['url']) ? esc_url_raw($row['url']) : '';
			if ('' === $name && '' === $url) {
				continue;
			}
			$clean_github[] = array(
				'name' => $name,
				'tag'  => isset($row['tag']) ? sanitize_text_field($row['tag']) : 'Open Source',
				'url'  => $url ? $url : 'https://github.com/foghorn-hash/i4ware_www',
				'desc' => isset($row['desc']) ? sanitize_textarea_field($row['desc']) : '',
			);
		}
	}
	update_post_meta($post_id, '_wpa_github_items', $clean_github);

	// 4. Optional overrides
	$clean_overrides = array();
	if (isset($_POST['wpa_overrides']) && is_array($_POST['wpa_overrides'])) {
		$raw_ov = wp_unslash($_POST['wpa_overrides']);
		$clean_overrides = array(
			'hero_title'      => isset($raw_ov['hero_title']) ? wp_kses($raw_ov['hero_title'], array('span' => array())) : '',
			'hero_lead'       => isset($raw_ov['hero_lead']) ? sanitize_textarea_field($raw_ov['hero_lead']) : '',
			'cta_url'         => isset($raw_ov['cta_url']) ? esc_url_raw($raw_ov['cta_url']) : '',
			'github_repo_url' => isset($raw_ov['github_repo_url']) ? esc_url_raw($raw_ov['github_repo_url']) : '',
		);
	}
	update_post_meta($post_id, '_wpa_overrides', $clean_overrides);
});

/**
 * Shortcode Renderer: [wp_ai_agents_landing] / [wordpress_ai_agents] / [i4ware_wp_ai_agents]
 */
function i4ware_wp_ai_agents_landing_shortcode($atts = array())
{
	wp_enqueue_style('i4ware-wp-ai-agents-style');

	$atts = shortcode_atts(array(
		'lang'       => '',
		'cta_url'    => '',
		'github_url' => '',
	), $atts, 'wp_ai_agents_landing');

	$lang = !empty($atts['lang']) ? sanitize_key($atts['lang']) : (function_exists('pll_current_language') ? strtolower((string) pll_current_language()) : 'fi');
	if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
		$lang = 'fi';
	}

	$t       = wpa_get_copy($lang);
	$post_id = (int) get_the_ID();

	$overrides = $post_id > 0 ? get_post_meta($post_id, '_wpa_overrides', true) : array();
	$overrides = is_array($overrides) ? $overrides : array();

	$hero_title = !empty($overrides['hero_title']) ? $overrides['hero_title'] : $t['hero_title'];
	$hero_lead  = !empty($overrides['hero_lead']) ? $overrides['hero_lead'] : $t['hero_lead'];

	// Resolve Contact/CTA URL (Polylang-aware)
	$cta_url = !empty($atts['cta_url']) ? $atts['cta_url'] : (!empty($overrides['cta_url']) ? $overrides['cta_url'] : '');
	if ('' === $cta_url) {
		$contact_page = get_page_by_path('yritys/yhteystiedot-ja-tiimi');
		if ($contact_page instanceof WP_Post) {
			$cid = (int) $contact_page->ID;
			if (function_exists('pll_get_post')) {
				$tr_id = (int) pll_get_post($cid, $lang);
				if ($tr_id > 0) {
					$cid = $tr_id;
				}
			}
			$cta_url = (string) get_permalink($cid);
		}
		if ('' === $cta_url) {
			$cta_url = ('en' === $lang) ? home_url('/en/company/contact-us-team/') : home_url('/yritys/yhteystiedot-ja-tiimi/');
		}
	}

	$github_repo_url = !empty($atts['github_url'])
		? $atts['github_url']
		: (!empty($overrides['github_repo_url']) ? $overrides['github_repo_url'] : 'https://github.com/foghorn-hash/i4ware_www');

	// GitHub Open Source items (per-page meta -> fallback to all 9 i4ware open-source WP plugins)
	$github_items = $post_id > 0 ? get_post_meta($post_id, '_wpa_github_items', true) : array();
	if (empty($github_items) || !is_array($github_items)) {
		$github_items = wpa_get_default_github_plugins($lang);
	}

	// YouTube Video items (per-page meta)
	$video_items = $post_id > 0 ? get_post_meta($post_id, '_wpa_video_items', true) : array();
	if (!is_array($video_items)) {
		$video_items = array();
	}
	$valid_videos = array();
	foreach ($video_items as $v) {
		$vid_id = !empty($v['vid_id']) ? $v['vid_id'] : wpa_extract_youtube_id($v['youtube'] ?? '');
		if ('' !== $vid_id) {
			$valid_videos[] = array(
				'vid_id' => $vid_id,
				'title'  => !empty($v['title']) ? $v['title'] : 'WordPress AI Agent Demo',
				'lang'   => !empty($v['lang']) ? $v['lang'] : strtoupper($lang),
				'desc'   => !empty($v['desc']) ? $v['desc'] : '',
			);
		}
	}

	// Gallery items (per-page meta -> fallback to wordpress_screenshot CPT -> theme default images)
	$gallery_items = array();
	$saved_gallery = $post_id > 0 ? get_post_meta($post_id, '_wpa_gallery_items', true) : array();
	if (!empty($saved_gallery) && is_array($saved_gallery)) {
		foreach ($saved_gallery as $g) {
			$img_id  = isset($g['id']) ? (int) $g['id'] : 0;
			$img_url = $img_id > 0 ? (string) wp_get_attachment_image_url($img_id, 'large') : '';
			if ('' === $img_url && !empty($g['url'])) {
				$img_url = (string) $g['url'];
			}
			if ('' !== $img_url) {
				$gallery_items[] = array(
					'url'      => $img_url,
					'full_url' => ($img_id > 0 && wp_get_attachment_image_url($img_id, 'full')) ? (string) wp_get_attachment_image_url($img_id, 'full') : $img_url,
					'caption'  => !empty($g['caption']) ? $g['caption'] : '',
					'category' => !empty($g['category']) ? $g['category'] : 'ai',
				);
			}
		}
	}

	if (empty($gallery_items) && post_type_exists('wordpress_screenshot')) {
		$cpt_q = new WP_Query(array(
			'post_type'      => 'wordpress_screenshot',
			'posts_per_page' => 12,
			'post_status'    => 'publish',
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		));
		if ($cpt_q->have_posts()) {
			$cats = array('ai', 'admin', 'integrations');
			$ci   = 0;
			while ($cpt_q->have_posts()) {
				$cpt_q->the_post();
				$thumb = get_the_post_thumbnail_url(get_the_ID(), 'full');
				if ($thumb) {
					$gallery_items[] = array(
						'url'      => $thumb,
						'full_url' => $thumb,
						'caption'  => get_the_title(),
						'category' => $cats[$ci % 3],
					);
					$ci++;
				}
			}
			wp_reset_postdata();
		}
	}

	if (empty($gallery_items)) {
		$assets = get_template_directory_uri() . '/assets/';
		$gallery_items = array(
			array('url' => $assets . 'businessman-working-on-tablet-using-ai.jpg', 'full_url' => $assets . 'businessman-working-on-tablet-using-ai.jpg', 'caption' => 'WordPress AI Agent & Automation', 'category' => 'ai'),
			array('url' => $assets . 'i4ware-software-og.jpg', 'full_url' => $assets . 'i4ware-software-og.jpg', 'caption' => 'i4ware Software Admin & Integrations', 'category' => 'admin'),
			array('url' => $assets . 'dreamstime_xl_153709197.jpg', 'full_url' => $assets . 'dreamstime_xl_153709197.jpg', 'caption' => 'OpenAI · Gemini · Polylang Workflows', 'category' => 'integrations'),
		);
	}

	$uid = 'wpa-' . wp_rand(1000, 9999);
	$benefit_icons = array(
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4v2h2a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2V6a4 4 0 0 1 4-4z"/><circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
	);

	$github_svg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56 0-.28-.01-1.02-.02-2-3.2.7-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.68 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.1 11.1 0 0 1 5.79 0c2.21-1.49 3.18-1.18 3.18-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.41-2.69 5.39-5.26 5.67.41.36.78 1.06.78 2.13 0 1.54-.01 2.78-.01 3.16 0 .31.21.67.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>';

	ob_start();
	?>
	<!-- LIGHTBOX -->
	<div class="wpa-lightbox" id="<?php echo esc_attr($uid); ?>-lightbox" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($t['lb_viewer']); ?>">
		<button type="button" class="wpa-lb-close" data-lb-close aria-label="<?php echo esc_attr($t['lb_close']); ?>">&#10005;</button>
		<button type="button" class="wpa-lb-prev" data-lb-prev aria-label="<?php echo esc_attr($t['lb_prev']); ?>">&#8249;</button>
		<div class="wpa-lb-inner">
			<img data-lb-img src="" alt="" />
			<div class="wpa-lb-caption" data-lb-caption></div>
		</div>
		<button type="button" class="wpa-lb-next" data-lb-next aria-label="<?php echo esc_attr($t['lb_next']); ?>">&#8250;</button>
		<div class="wpa-lb-counter" data-lb-counter></div>
	</div>

	<div class="wpa" id="<?php echo esc_attr($uid); ?>"<?php echo ('ar' === $lang) ? ' dir="rtl"' : ''; ?>>

		<!-- HERO SECTION -->
		<section class="wpa-hero">
			<div class="wpa-wrap">
				<div class="wpa-hero-inner">
					<div class="wpa-badge"><?php echo esc_html($t['hero_badge']); ?></div>
					<span class="wpa-hero-title"><?php echo wp_kses($hero_title, array('span' => array())); ?></span>
					<p class="wpa-hero-lead"><?php echo esc_html($hero_lead); ?></p>
					<div class="wpa-hero-btns">
						<a href="<?php echo esc_url($cta_url); ?>" class="wpa-btn wpa-btn--white">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
							<?php echo esc_html($t['btn_1_text']); ?>
						</a>
						<a href="#<?php echo esc_attr($uid); ?>-github" class="wpa-btn wpa-btn--outline">
							<?php echo $github_svg; ?>
							<?php echo esc_html($t['btn_2_text']); ?>
						</a>
					</div>
				</div>

				<!-- TRUST BAR -->
				<div class="wpa-trust-bar">
					<div class="wpa-trust-item">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
						<?php echo esc_html($t['trust_1']); ?>
					</div>
					<div class="wpa-trust-item">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
						<?php echo esc_html($t['trust_2']); ?>
					</div>
					<div class="wpa-trust-item">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
						<?php echo esc_html($t['trust_3']); ?>
					</div>
					<div class="wpa-trust-item">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
						<?php echo esc_html($t['trust_4']); ?>
					</div>
				</div>
			</div>
		</section>

		<!-- KEY BENEFITS / AI CAPABILITIES -->
		<section class="wpa-section">
			<div class="wpa-wrap">
				<div class="wpa-section-head">
					<div class="wpa-divider"></div>
					<span class="wpa-section-title"><?php echo esc_html($t['ben_title']); ?></span>
					<p><?php echo esc_html($t['ben_sub']); ?></p>
				</div>

				<div class="wpa-benefits-grid">
					<?php foreach ($t['benefits'] as $b_idx => $b) : ?>
						<div class="wpa-benefit-card">
							<div class="wpa-benefit-icon">
								<?php echo $benefit_icons[$b_idx % count($benefit_icons)]; ?>
							</div>
							<h3><?php echo esc_html($b[0]); ?></h3>
							<p><?php echo esc_html($b[1]); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<!-- ARCHITECTURE / CAPABILITIES TABLE -->
		<section class="wpa-section wpa-section--alt">
			<div class="wpa-wrap">
				<div class="wpa-arch-container">
					<div class="wpa-arch-info">
						<div class="wpa-badge"><?php echo esc_html($t['arch_badge']); ?></div>
						<span class="wpa-arch-title"><?php echo esc_html($t['arch_title']); ?></span>
						<p><?php echo esc_html($t['arch_lead']); ?></p>
						<div class="wpa-arch-accent">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							<span><?php echo esc_html($t['arch_accent']); ?></span>
						</div>
					</div>
					<div class="wpa-arch-table-wrap">
						<table class="wpa-arch-table">
							<thead>
								<tr>
									<th><?php echo esc_html($t['arch_th_1']); ?></th>
									<th><?php echo esc_html($t['arch_th_2']); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($t['arch_rows'] as $row) : ?>
									<tr>
										<td><kbd><?php echo esc_html($row[0]); ?></kbd></td>
										<td><?php echo esc_html($row[1]); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</section>

		<!-- OPEN SOURCE WORDPRESS PRODUCTS ON GITHUB (EDITABLE / ADDABLE) -->
		<section class="wpa-section" id="<?php echo esc_attr($uid); ?>-github">
			<div class="wpa-wrap">
				<div class="wpa-section-head">
					<div class="wpa-divider"></div>
					<span class="wpa-section-title"><?php echo esc_html($t['gh_title']); ?></span>
					<p><?php echo esc_html($t['gh_sub']); ?></p>
				</div>

				<div class="wpa-github-grid">
					<?php foreach ($github_items as $gh) : ?>
						<a href="<?php echo esc_url($gh['url']); ?>" target="_blank" rel="noopener noreferrer" class="wpa-github-card">
							<div class="wpa-github-top">
								<span class="wpa-github-icon"><?php echo $github_svg; ?></span>
								<?php if (!empty($gh['tag'])) : ?>
									<span class="wpa-github-tag"><?php echo esc_html($gh['tag']); ?></span>
								<?php endif; ?>
							</div>
							<h3><?php echo esc_html($gh['name']); ?></h3>
							<?php if (!empty($gh['desc'])) : ?>
								<p><?php echo esc_html($gh['desc']); ?></p>
							<?php endif; ?>
							<span class="wpa-github-link">
								<span><?php echo esc_html($t['gh_open_btn']); ?></span>
								<span aria-hidden="true"><?php echo ('ar' === $lang) ? '&larr;' : '&rarr;'; ?></span>
							</span>
						</a>
					<?php endforeach; ?>
				</div>

				<div style="text-align:center; margin-top:36px;">
					<a href="<?php echo esc_url($github_repo_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn--outline">
						<?php echo $github_svg; ?>
						<?php echo esc_html($t['gh_all_btn']); ?>
					</a>
				</div>
			</div>
		</section>

		<!-- YOUTUBE VIDEOS SECTION (SHOWN WHEN VIDEOS ARE ADDED IN META BOX) -->
		<?php if (!empty($valid_videos)) : ?>
			<section class="wpa-section wpa-section--alt" id="<?php echo esc_attr($uid); ?>-videos">
				<div class="wpa-wrap">
					<div class="wpa-section-head">
						<div class="wpa-divider"></div>
						<span class="wpa-section-title"><?php echo esc_html($t['vid_title']); ?></span>
						<p><?php echo esc_html($t['vid_sub']); ?></p>
					</div>

					<div class="wpa-videos-grid">
						<?php foreach ($valid_videos as $vid) : ?>
							<div class="wpa-video-card">
								<div class="wpa-video-header">
									<h3><?php echo esc_html($vid['title']); ?></h3>
									<?php if (!empty($vid['lang'])) : ?>
										<span class="wpa-video-lang"><?php echo esc_html($vid['lang']); ?></span>
									<?php endif; ?>
								</div>
								<div class="wpa-video-wrap" data-wpa-vid="<?php echo esc_attr($vid['vid_id']); ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr($t['play_video'] . ': ' . $vid['title']); ?>">
									<img class="wpa-video-thumb"
										src="<?php echo esc_url('https://img.youtube.com/vi/' . $vid['vid_id'] . '/maxresdefault.jpg'); ?>"
										alt="<?php echo esc_attr($vid['title']); ?>"
										loading="lazy"
										referrerpolicy="no-referrer"
										onerror="this.src='https://img.youtube.com/vi/<?php echo esc_attr($vid['vid_id']); ?>/hqdefault.jpg'" />
									<div class="wpa-video-play" aria-hidden="true">
										<svg width="56" height="56" viewBox="0 0 72 72" fill="none">
											<circle cx="36" cy="36" r="36" fill="rgba(99, 102, 241, 0.94)"></circle>
											<polygon points="30,24 30,48 50,36" fill="white"></polygon>
										</svg>
									</div>
								</div>
								<?php if (!empty($vid['desc'])) : ?>
									<p class="wpa-video-desc"><?php echo esc_html($vid['desc']); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<!-- SCREENSHOTS GALLERY SECTION (EDITABLE / ADDABLE + CATEGORY TABS + LIGHTBOX) -->
		<?php if (!empty($gallery_items)) : ?>
			<section class="wpa-section<?php echo empty($valid_videos) ? ' wpa-section--alt' : ''; ?>" id="<?php echo esc_attr($uid); ?>-gallery">
				<div class="wpa-wrap">
					<div class="wpa-section-head">
						<div class="wpa-divider"></div>
						<span class="wpa-section-title"><?php echo esc_html($t['gal_title']); ?></span>
						<p><?php echo esc_html($t['gal_sub']); ?></p>
					</div>

					<div class="wpa-gallery-tabs">
						<button type="button" class="wpa-tab-btn wpa-tab-active" data-wpa-cat="all"><?php echo esc_html($t['tab_all']); ?></button>
						<button type="button" class="wpa-tab-btn" data-wpa-cat="ai"><?php echo esc_html($t['tab_ai']); ?></button>
						<button type="button" class="wpa-tab-btn" data-wpa-cat="admin"><?php echo esc_html($t['tab_admin']); ?></button>
						<button type="button" class="wpa-tab-btn" data-wpa-cat="integrations"><?php echo esc_html($t['tab_int']); ?></button>
					</div>

					<div class="wpa-gallery-grid">
						<?php foreach ($gallery_items as $g) : ?>
							<div class="wpa-gallery-item"
								data-wpa-cat="<?php echo esc_attr($g['category']); ?>"
								data-full-src="<?php echo esc_url($g['full_url']); ?>"
								tabindex="0"
								role="button"
								aria-label="<?php echo esc_attr($g['caption'] ?: $t['gal_title']); ?>">
								<div class="wpa-gallery-thumb">
									<img src="<?php echo esc_url($g['url']); ?>" alt="<?php echo esc_attr($g['caption']); ?>" loading="lazy" />
								</div>
								<?php if (!empty($g['caption'])) : ?>
									<div class="wpa-gallery-caption"><?php echo esc_html($g['caption']); ?></div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<!-- BOTTOM CTA BOX -->
		<section class="wpa-section">
			<div class="wpa-wrap">
				<div class="wpa-cta-box">
					<div class="wpa-cta-box-inner">
						<span class="wpa-cta-title"><?php echo esc_html($t['cta_title']); ?></span>
						<p><?php echo esc_html($t['cta_desc']); ?></p>
						<div class="wpa-hero-btns">
							<a href="<?php echo esc_url($cta_url); ?>" class="wpa-btn wpa-btn--white">
								<?php echo esc_html($t['cta_btn']); ?>
							</a>
							<a href="<?php echo esc_url($github_repo_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn--outline">
								<?php echo $github_svg; ?>
								<?php echo esc_html($t['btn_2_text']); ?>
							</a>
						</div>
						<div class="wpa-trust-line"><?php echo esc_html($t['cta_trust']); ?></div>
					</div>
				</div>
			</div>
		</section>

	</div>

	<script>
	(function () {
		var root = document.getElementById('<?php echo esc_js($uid); ?>');
		var lightbox = document.getElementById('<?php echo esc_js($uid); ?>-lightbox');
		if (!root) return;

		// 1. Click-to-load YouTube embeds
		root.querySelectorAll('.wpa-video-wrap[data-wpa-vid]').forEach(function (wrap) {
			function loadVid() {
				var vidId = wrap.getAttribute('data-wpa-vid');
				if (!vidId || wrap.querySelector('iframe')) return;
				wrap.innerHTML = '<iframe src="https://www.youtube.com/embed/' + encodeURIComponent(vidId) + '?autoplay=1" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
			}
			wrap.addEventListener('click', loadVid);
			wrap.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					loadVid();
				}
			});
		});

		// 2. Gallery Filter Tabs + Lightbox
		var tabBtns = root.querySelectorAll('.wpa-tab-btn');
		var galleryItems = Array.prototype.slice.call(root.querySelectorAll('.wpa-gallery-item'));
		var currentImages = [];
		var currentIndex = 0;

		function refreshImages() {
			currentImages = galleryItems
				.filter(function (el) { return !el.classList.contains('wpa-item-hidden'); })
				.map(function (el) {
					var img = el.querySelector('img');
					var cap = el.querySelector('.wpa-gallery-caption');
					return {
						src: el.getAttribute('data-full-src') || (img ? img.getAttribute('src') : ''),
						alt: img ? (img.getAttribute('alt') || '') : '',
						caption: cap ? cap.textContent : '',
						el: el
					};
				});
		}

		tabBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var cat = btn.getAttribute('data-wpa-cat');
				tabBtns.forEach(function (b) { b.classList.remove('wpa-tab-active'); });
				btn.classList.add('wpa-tab-active');
				galleryItems.forEach(function (item) {
					var itemCat = item.getAttribute('data-wpa-cat');
					if (cat === 'all' || itemCat === cat) {
						item.classList.remove('wpa-item-hidden');
					} else {
						item.classList.add('wpa-item-hidden');
					}
				});
				refreshImages();
			});
		});

		refreshImages();

		if (lightbox) {
			var lbImg = lightbox.querySelector('[data-lb-img]');
			var lbCap = lightbox.querySelector('[data-lb-caption]');
			var lbCounter = lightbox.querySelector('[data-lb-counter]');
			var lbClose = lightbox.querySelector('[data-lb-close]');
			var lbPrev = lightbox.querySelector('[data-lb-prev]');
			var lbNext = lightbox.querySelector('[data-lb-next]');

			function renderLb() {
				if (!currentImages.length) return;
				var item = currentImages[currentIndex];
				if (lbImg) {
					lbImg.src = item.src;
					lbImg.alt = item.alt;
				}
				if (lbCap) lbCap.textContent = item.caption || '';
				if (lbCounter) lbCounter.textContent = (currentIndex + 1) + ' / ' + currentImages.length;
			}

			function openLb(el) {
				refreshImages();
				var idx = currentImages.findIndex(function (i) { return i.el === el; });
				if (idx < 0) return;
				currentIndex = idx;
				renderLb();
				lightbox.classList.add('wpa-lb-open');
				document.body.style.overflow = 'hidden';
			}

			function closeLb() {
				lightbox.classList.remove('wpa-lb-open');
				document.body.style.overflow = '';
			}

			function stepLb(dir) {
				if (!currentImages.length) return;
				currentIndex = (currentIndex + dir + currentImages.length) % currentImages.length;
				renderLb();
			}

			galleryItems.forEach(function (item) {
				item.addEventListener('click', function () { openLb(item); });
				item.addEventListener('keydown', function (e) {
					if (e.key === 'Enter' || e.key === ' ') {
						e.preventDefault();
						openLb(item);
					}
				});
			});

			if (lbClose) lbClose.addEventListener('click', closeLb);
			if (lbPrev) lbPrev.addEventListener('click', function (e) { e.stopPropagation(); stepLb(-1); });
			if (lbNext) lbNext.addEventListener('click', function (e) { e.stopPropagation(); stepLb(1); });

			lightbox.addEventListener('click', function (e) {
				if (e.target === lightbox) closeLb();
			});

			document.addEventListener('keydown', function (e) {
				if (!lightbox.classList.contains('wpa-lb-open')) return;
				if (e.key === 'Escape') closeLb();
				else if (e.key === 'ArrowLeft') stepLb(-1);
				else if (e.key === 'ArrowRight') stepLb(1);
			});
		}
	})();
	</script>
	<?php
	return ob_get_clean();
}

add_shortcode('wp_ai_agents_landing', 'i4ware_wp_ai_agents_landing_shortcode');
add_shortcode('wordpress_ai_agents', 'i4ware_wp_ai_agents_landing_shortcode');
add_shortcode('i4ware_wp_ai_agents', 'i4ware_wp_ai_agents_landing_shortcode');
