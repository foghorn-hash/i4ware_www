<?php
/**
 * i4ware Job Seeker Autopilot AI — Life Cycle Management System Shortcode
 *
 * Shortcodes:
 *   [job_seeker_autopilot]
 *   [i4ware_job_seeker_autopilot]
 *   [job_seeker_autopilot_landing]
 *
 * Product showcase:
 *   Live Demo: https://mattikiviharju.i4ware.fi/
 *   GitHub:    https://github.com/foghorn-hash/mattikiviharju
 *
 * Features:
 *   - Styled after html-fi.html (reusing scoped assets/css/wp-ai-agents.css)
 *   - Full Polylang multilingual support (FI / EN / AR + RTL)
 *   - Native WordPress Meta Box on Page/Post editor (no ACF Pro required):
 *       * Add/edit/reorder/remove Media Library Gallery images (with category tabs + lightbox)
 *       * Add/edit/reorder/remove YouTube demo videos (URL or ID)
 *       * Optional Demo / GitHub / CTA URL overrides
 *
 * @package i4waresoftware
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Extract 11-char YouTube Video ID from URL or raw ID.
 */
function jsa_extract_youtube_id($input)
{
	if (function_exists('wpa_extract_youtube_id')) {
		return wpa_extract_youtube_id($input);
	}
	$input = trim((string) $input);
	if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
		return $input;
	}
	if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $input, $m)) {
		return $m[1];
	}
	return '';
}

/**
 * Localized copy for i4ware Job Seeker Autopilot AI (FI / EN / AR)
 */
function jsa_get_copy($lang = 'fi')
{
	$copy = array(
		'fi' => array(
			'hero_badge'   => 'i4ware® Job Seeker Autopilot AI · Life Cycle Management System',
			'hero_title'   => 'Työnhaun koko elinkaari <span>tekoälyn autopilotilla</span>',
			'hero_lead'    => 'i4ware® Job Seeker Autopilot AI automatisoi työpaikkojen löytämisen, osaamisen sopivuusanalyysin, räätälöidyt hakemukset ja CV-versiot sekä tekoälyavusteisen haastatteluvalmistautumisen suoraan oman WordPress-portfoliosi päällä.',
			'btn_demo'     => 'Katso live-demo (mattikiviharju.i4ware.fi)',
			'btn_github'   => 'Avaa GitHubissa',
			'trust_1'      => 'Live-tuote: mattikiviharju.i4ware.fi',
			'trust_2'      => 'Open Source GitHubissa',
			'trust_3'      => 'OpenAI & Google Gemini AI',
			'trust_4'      => 'Koko työnhaun elinkaaren hallinta',

			'ben_title'    => 'Automaatio työpaikkahausta haastatteluun asti',
			'ben_sub'      => 'Yhdistä ansioluettelon hallinta, älykäs työpaikkojen seulonta, kohdennetut hakemukset ja interaktiivinen haastatteluavustaja yhteen järjestelmään.',
			'benefits'     => array(
				array('Automaattinen työpaikkahaku', 'Hakee ja kerää avoimia työpaikkailmoituksia automaattisesti työnhakupalveluista (mm. Työmarkkinatori) yhteen selkeään näkymään.'),
				array('Tekoälypohjainen sopivuusanalyysi', 'Vertaa profiiliasi, taitojasi ja työkokemustasi avoimen tehtävän vaatimuksiin ja laskee selkeän sopivuusarvion ennen hakemista.'),
				array('Räätälöidyt hakemukset & CV-versiot', 'Luo työpaikkakohtaiset hakemuskirjeet ja päivittää kohdennetut CV- ja PDF-versiot (PDF/Word-tuonti + rakenteiset kentät) minuuteissa.'),
				array('AI-haastatteluavustaja (Interview Assistant)', 'Harjoittele työhaastattelua interaktiivisen tekoälyavustajan kanssa ja saa täsmällisiä vastausehdotuksia oman CV-historiasi pohjalta.'),
				array('Työnhaun elinkaaren hallinta', 'Hallitse jokaista hakemusta läpinäkyvästi vaihe vaiheelta: löydetty → sopivuus tarkistettu → luonnos → lähetetty → haastattelu.'),
				array('Oma WordPress-portfolio & Open Source', 'Toimii suoraan oman verkkotunnuksesi ja WordPress-portfoliosi päällä (esimerkkinä mattikiviharju.i4ware.fi) täydellä lähdekoodilla GitHubissa.'),
			),

			'life_badge'   => 'Elinkaaren hallinta',
			'life_title'   => 'Viisi vaihetta löytämisestä työsopimukseen',
			'life_lead'    => 'Job Seeker Autopilot AI pitää koko työnhakuprosessin hallinnassa. Käyttäjä säilyttää täyden kontrollin (human-in-the-loop) samalla kun tekoäly hoitaa raskaat taustatyöt, analyysin ja dokumenttien valmistelun.',
			'life_accent'  => 'Rakennettu WordPress-, OpenAI- & Google Gemini -ekosysteemiin',
			'life_th_1'    => 'Elinkaarivaihe',
			'life_th_2'    => 'Mitä järjestelmä tekee',
			'life_rows'    => array(
				array('Vaihe 01 · Profiili & CV', 'Tuo ansioluettelo (PDF/Word) ja jäsennä osaaminen, projektit ja kielet rakenteiseksi tietopohjaksi.'),
				array('Vaihe 02 · Työpaikkahaku', 'Autopilot etsii ja suodattaa sopivat avoimet työpaikat (mm. Työmarkkinatori) jatkuvasti.'),
				array('Vaihe 03 · AI-analyysi', 'OpenAI / Gemini arvioi sopivuuden, tunnistaa vahvuudet ja nostaa esiin keskeiset vaatimukset.'),
				array('Vaihe 04 · Hakemus & PDF', 'Generoi räätälöidyn hakemustekstin ja kohdennetun CV:n tarkistettavaksi ennen lähetystä.'),
				array('Vaihe 05 · Haastattelu', 'AI Interview Assistant auttaa valmistautumaan kysymyksiin ja seuraa hakemusten etenemistä.'),
			),

			'links_title'  => 'Tutustu tuotteeseen ja lähdekoodiin',
			'links_sub'    => 'Testaa tuotetta livenä tuotantoympäristössä, tutki lähdekoodia GitHubissa tai tilaa oma brändätty asennus.',
			'card_demo_tag'   => 'LIVE-TUOTE',
			'card_demo_title' => 'mattikiviharju.i4ware.fi',
			'card_demo_desc'  => 'Tutustu oikeaan tuotantoasennukseen: interaktiivinen CV- ja portfoliosivusto, jossa Job Seeker Autopilot AI ja tekoälyavustaja ovat käytössä.',
			'card_demo_cta'   => 'Avaa live-sivusto',
			'card_gh_tag'     => 'OPEN SOURCE · GITHUB',
			'card_gh_title'   => 'foghorn-hash/mattikiviharju',
			'card_gh_desc'    => 'Tarkastele lähdekoodia, arkkitehtuuria ja WordPress-toteutusta suoraan GitHub-repositoriossa.',
			'card_gh_cta'     => 'Katso GitHubissa',
			'card_srv_tag'    => 'RÄÄTÄLÖITY ASENNUS',
			'card_srv_title'  => 'Oma käyttöönotto & tuki',
			'card_srv_desc'   => 'Haluatko Job Seeker Autopilot AI -järjestelmän omalle domainillesi, oppilaitokselle tai rekrytointitiimille? Toteutamme asennuksen ja räätälöinnit.',
			'card_srv_cta'    => 'Pyydä tarjous',

			'vid_title'    => 'Katso Job Seeker Autopilot AI toiminnassa',
			'vid_sub'      => 'Esittelyvideoita työpaikkahaun automaatiosta, CV-elinkaaresta ja tekoälyhaastatteluavustajasta.',
			'play_video'   => 'Toista video',

			'gal_title'    => 'Kuvagalleria & käyttöliittymä',
			'gal_sub'      => 'Selaa järjestelmän näkymiä ja työnkulkuja. Klikkaa kuvaa avataksesi sen suurempana.',
			'tab_all'      => 'Kaikki',
			'tab_auto'     => 'Autopilot & Haku',
			'tab_cv'       => 'CV & Hakemukset',
			'tab_int'      => 'AI-haastattelu',

			'cta_title'    => 'Ota työnhaun tekoälyautopilotti käyttöön',
			'cta_desc'     => 'Tutustu live-esimerkkiin osoitteessa mattikiviharju.i4ware.fi, tutki GitHub-repositoriota tai ota yhteyttä oman järjestelmän toteuttamiseksi.',
			'cta_btn_1'    => 'Avaa mattikiviharju.i4ware.fi',
			'cta_btn_2'    => 'GitHub: foghorn-hash/mattikiviharju',
			'cta_trust'    => 'i4ware® Software · Open Source · OpenAI & Google Gemini',

			'lb_viewer'    => 'Kuvan katseluohjelma',
			'lb_close'     => 'Sulje',
			'lb_prev'      => 'Edellinen',
			'lb_next'      => 'Seuraava',
		),
		'en' => array(
			'hero_badge'   => 'i4ware® Job Seeker Autopilot AI · Life Cycle Management System',
			'hero_title'   => 'Full Job Search Life Cycle on <span>AI Autopilot</span>',
			'hero_lead'    => 'i4ware® Job Seeker Autopilot AI automates job discovery, AI suitability matching, tailored applications and dynamic CV versions, plus interactive AI interview preparation — running directly on top of your own WordPress portfolio.',
			'btn_demo'     => 'Open Live Demo (mattikiviharju.i4ware.fi)',
			'btn_github'   => 'View on GitHub',
			'trust_1'      => 'Live Product: mattikiviharju.i4ware.fi',
			'trust_2'      => 'Open Source on GitHub',
			'trust_3'      => 'OpenAI & Google Gemini AI',
			'trust_4'      => 'End-to-End Application Life Cycle',

			'ben_title'    => 'Automation From Job Discovery to Interview',
			'ben_sub'      => 'Unite resume management, smart vacancy screening, tailored cover letters, and an interactive AI interview assistant in one seamless platform.',
			'benefits'     => array(
				array('Automated Job Discovery', 'Continuously discovers and gathers relevant job postings from employment platforms (such as Työmarkkinatori) into a single workspace.'),
				array('AI Suitability & Match Analysis', 'Compares your profile, skills, and work history against vacancy requirements to score fit and highlight key strengths before applying.'),
				array('Tailored Applications & Dynamic CVs', 'Prepares vacancy-specific cover letters and structured PDF/Word resume versions (with ACF & Polylang multilingual support) in minutes.'),
				array('AI Interview Assistant', 'Practice interviews with an interactive AI assistant that provides tailored speaking prompts grounded in your own CV and projects.'),
				array('Application Life Cycle Pipeline', 'Track every opportunity across its entire life cycle: discovered → matched → drafted → submitted → interview → offer.'),
				array('WordPress Portfolio & Open Source', 'Runs natively on your own WordPress domain (showcased live at mattikiviharju.i4ware.fi) with open-source code on GitHub.'),
			),

			'life_badge'   => 'Life Cycle Management',
			'life_title'   => 'Five Stages From Discovery to Job Offer',
			'life_lead'    => 'Job Seeker Autopilot AI keeps your entire job hunt structured and transparent. You remain in full human-in-the-loop control while AI handles research, matching, and tailored document preparation.',
			'life_accent'  => 'Built for WordPress, OpenAI & Google Gemini',
			'life_th_1'    => 'Life Cycle Stage',
			'life_th_2'    => 'System Capability',
			'life_rows'    => array(
				array('Stage 01 · Profile & CV', 'Ingest PDF/Word CVs and structure skills, roles, projects, and languages into a reusable knowledge base.'),
				array('Stage 02 · Job Discovery', 'Autopilot discovers and filters matching vacancies across job boards automatically.'),
				array('Stage 03 · AI Matching', 'OpenAI / Gemini scores suitability, identifies skill alignment, and summarizes core requirements.'),
				array('Stage 04 · Cover Letter & PDF', 'Generates tailored application letters and targeted CV outputs for human review before sending.'),
				array('Stage 05 · Interview & Track', 'AI Interview Assistant helps rehearse answers while tracking every application status.'),
			),

			'links_title'  => 'Explore the Live Product & Source Code',
			'links_sub'    => 'Experience the live system in production, inspect the repository on GitHub, or commission your own branded deployment.',
			'card_demo_tag'   => 'LIVE PRODUCT',
			'card_demo_title' => 'mattikiviharju.i4ware.fi',
			'card_demo_desc'  => 'Visit the live production deployment: an interactive CV and portfolio platform powered by Job Seeker Autopilot AI.',
			'card_demo_cta'   => 'Visit Live Site',
			'card_gh_tag'     => 'OPEN SOURCE · GITHUB',
			'card_gh_title'   => 'foghorn-hash/mattikiviharju',
			'card_gh_desc'    => 'Browse the open-source codebase, WordPress integration, and AI architecture directly on GitHub.',
			'card_gh_cta'     => 'Open GitHub Repo',
			'card_srv_tag'    => 'CUSTOM DEPLOYMENT',
			'card_srv_title'  => 'Custom Setup & Enterprise Support',
			'card_srv_desc'   => 'Want Job Seeker Autopilot AI deployed on your own domain, career center, or recruitment team? We handle setup and customization.',
			'card_srv_cta'    => 'Request a Quote',

			'vid_title'    => 'Watch Job Seeker Autopilot AI in Action',
			'vid_sub'      => 'Demo videos covering job search automation, CV lifecycle workflows, and the AI Interview Assistant.',
			'play_video'   => 'Play video',

			'gal_title'    => 'Screenshot Gallery & Interface',
			'gal_sub'      => 'Explore dashboards, application workflows, and AI tools. Click any screenshot to enlarge.',
			'tab_all'      => 'All',
			'tab_auto'     => 'Autopilot & Search',
			'tab_cv'       => 'CV & Applications',
			'tab_int'      => 'AI Interview',

			'cta_title'    => 'Put Your Job Search on AI Autopilot',
			'cta_desc'     => 'Explore the live system at mattikiviharju.i4ware.fi, check out the GitHub repository, or get in touch for a custom deployment.',
			'cta_btn_1'    => 'Visit mattikiviharju.i4ware.fi',
			'cta_btn_2'    => 'GitHub: foghorn-hash/mattikiviharju',
			'cta_trust'    => 'i4ware® Software · Open Source · OpenAI & Google Gemini',

			'lb_viewer'    => 'Image viewer',
			'lb_close'     => 'Close',
			'lb_prev'      => 'Previous',
			'lb_next'      => 'Next',
		),
		'ar' => array(
			'hero_badge'   => 'i4ware® Job Seeker Autopilot AI · نظام إدارة دورة حياة البحث عن عمل',
			'hero_title'   => 'دورة حياة البحث عن عمل بالكامل عبر <span>الطيار الآلي بالذكاء الاصطناعي</span>',
			'hero_lead'    => 'يؤتمت نظام i4ware® Job Seeker Autopilot AI اكتشاف الوظائف وتحليل ملاءمة المهارات وإعداد طلبات التوظيف والسير الذاتية المخصصة والتحضير للمقابلات بالذكاء الاصطناعي مباشرة على موقع ووردبريس الخاص بك.',
			'btn_demo'     => 'عرض النسخة الحية (mattikiviharju.i4ware.fi)',
			'btn_github'   => 'عرض على GitHub',
			'trust_1'      => 'المنتج المباشر: mattikiviharju.i4ware.fi',
			'trust_2'      => 'مفتوح المصدر على GitHub',
			'trust_3'      => 'OpenAI وGoogle Gemini AI',
			'trust_4'      => 'إدارة دورة حياة التقديم بالكامل',

			'ben_title'    => 'أتمتة متكاملة من اكتشاف الوظيفة حتى المقابلة',
			'ben_sub'      => 'اجمع بين إدارة السيرة الذاتية وفرز الوظائف الذكي والطلبات المخصصة ومساعد المقابلات التفاعلي في منصة واحدة.',
			'benefits'     => array(
				array('اكتشاف الوظائف تلقائياً', 'يبحث النظام ويجمع الفرص الوظيفية المناسبة من منصات التوظيف في لوحة تحكم واحدة منظمة.'),
				array('تحليل الملاءمة بالذكاء الاصطناعي', 'يقارن ملفك الشخصي ومهاراتك وخبراتك مع متطلبات الوظيفة ويمنحك تقييماً دقيقاً قبل التقديم.'),
				array('طلبات وسير ذاتية مخصصة', 'يُعد خطابات تقديم وسير ذاتية مخصصة بصيغة PDF/Word (مع دعم ACF وPolylang) خلال دقائق.'),
				array('مساعد المقابلات الذكي', 'تدرّب على مقابلات العمل مع مساعد ذكاء اصطناعي تفاعلي يقدم إجابات دقيقة مبنية على خبراتك الفعلية.'),
				array('إدارة دورة حياة الطلبات', 'تابع كل فرصة عمل خطوة بخطوة: مكتشفة ← مطابقة ← مسودة ← مرسلة ← مقابلة ← عرض عمل.'),
				array('موقع ووردبريس ومصدر مفتوح', 'يعمل مباشرة على نطاق ووردبريس الخاص بك (كما في mattikiviharju.i4ware.fi) مع كود مفتوح المصدر على GitHub.'),
			),

			'life_badge'   => 'إدارة دورة الحياة',
			'life_title'   => 'خمس مراحل من البحث حتى عقد العمل',
			'life_lead'    => 'يحافظ Job Seeker Autopilot AI على تنظيم عملية البحث عن عمل بالكامل، مع إبقاء التحكم البشري الكامل بينما يتولى الذكاء الاصطناعي التحليل وإعداد المستندات.',
			'life_accent'  => 'مبني لمنظومة WordPress وOpenAI وGoogle Gemini',
			'life_th_1'    => 'المرحلة',
			'life_th_2'    => 'وظيفة النظام',
			'life_rows'    => array(
				array('المرحلة 01 · الملف والسيرة', 'استيراد السيرة الذاتية (PDF/Word) وهيكلة المهارات والمشاريع واللغات في قاعدة معرفة منظمة.'),
				array('المرحلة 02 · البحث التلقائي', 'اكتشاف وفرز الوظائف الشاغرة المطابقة لتخصصك بشكل مستمر.'),
				array('المرحلة 03 · تحليل AI', 'تقييم التوافق عبر OpenAI وGemini وإبراز نقاط القوة والمتطلبات الأساسية.'),
				array('المرحلة 04 · الطلب وPDF', 'إنشاء خطاب تقديم وسيرة ذاتية مخصصة للمراجعة البشرية قبل الإرسال.'),
				array('المرحلة 05 · المقابلة والمتابعة', 'التحضير للمقابلات عبر AI Interview Assistant ومتابعة حالة جميع الطلبات.'),
			),

			'links_title'  => 'استكشف المنتج المباشر والكود المصدري',
			'links_sub'    => 'جرّب النظام مباشرة في بيئة الإنتاج أو تصفح الكود على GitHub أو اطلب تثبيتاً مخصصاً لشركتك.',
			'card_demo_tag'   => 'المنتج المباشر',
			'card_demo_title' => 'mattikiviharju.i4ware.fi',
			'card_demo_desc'  => 'زر النسخة الحية: موقع سيرة ذاتية وبورتفوليو تفاعلي يعمل بنظام Job Seeker Autopilot AI.',
			'card_demo_cta'   => 'فتح الموقع المباشر',
			'card_gh_tag'     => 'مصدر مفتوح · GITHUB',
			'card_gh_title'   => 'foghorn-hash/mattikiviharju',
			'card_gh_desc'    => 'استعرض الكود المصدري وتكامل ووردبريس وبنية الذكاء الاصطناعي مباشرة على GitHub.',
			'card_gh_cta'     => 'فتح مستودع GitHub',
			'card_srv_tag'    => 'تثبيت مخصص',
			'card_srv_title'  => 'التخصيص والدعم للشركات',
			'card_srv_desc'   => 'هل ترغب في تثبيت Job Seeker Autopilot AI على نطاقك الخاص أو لمؤسستك؟ ننفذ التثبيت والتخصيص بالكامل.',
			'card_srv_cta'    => 'اطلب عرض سعر',

			'vid_title'    => 'شاهد Job Seeker Autopilot AI أثناء العمل',
			'vid_sub'      => 'فيديوهات توضيحية لأتمتة البحث عن عمل وإدارة السيرة الذاتية ومساعد المقابلات الذكي.',
			'play_video'   => 'تشغيل الفيديو',

			'gal_title'    => 'معرض الصور وواجهة النظام',
			'gal_sub'      => 'تصفح لوحات التحكم وسير العمل. انقر على أي صورة لتكبيرها.',
			'tab_all'      => 'الكل',
			'tab_auto'     => 'البحث التلقائي',
			'tab_cv'       => 'السيرة والطلبات',
			'tab_int'      => 'مقابلة AI',

			'cta_title'    => 'انطلق بالبحث عن عمل عبر الطيار الآلي الذكي',
			'cta_desc'     => 'استكشف النسخة الحية على mattikiviharju.i4ware.fi أو تصفح مستودع GitHub أو تواصل معنا لتثبيت مخصص.',
			'cta_btn_1'    => 'زيارة mattikiviharju.i4ware.fi',
			'cta_btn_2'    => 'GitHub: foghorn-hash/mattikiviharju',
			'cta_trust'    => 'i4ware® Software · Open Source · OpenAI & Google Gemini',

			'lb_viewer'    => 'عارض الصور',
			'lb_close'     => 'إغلاق',
			'lb_prev'      => 'السابق',
			'lb_next'      => 'التالي',
		),
	);

	return isset($copy[$lang]) ? $copy[$lang] : $copy['fi'];
}

/**
 * Register native WordPress Meta Box for Job Seeker Autopilot gallery, videos, and links
 * (Only saves _jsa_* meta keys — never modifies _wp_page_template)
 */
add_action('add_meta_boxes', function () {
	foreach (array('page', 'post') as $screen) {
		add_meta_box(
			'jsa_landing_builder_box',
			__('Job Seeker Autopilot AI — Galleria, YouTube-videot & Linkit', 'i4waresoftware'),
			'jsa_render_admin_meta_box',
			$screen,
			'normal',
			'default'
		);
	}
});

function jsa_render_admin_meta_box($post)
{
	wp_nonce_field('jsa_save_landing_meta', 'jsa_landing_meta_nonce');

	$gallery   = get_post_meta($post->ID, '_jsa_gallery_items', true);
	$videos    = get_post_meta($post->ID, '_jsa_video_items', true);
	$overrides = get_post_meta($post->ID, '_jsa_overrides', true);

	$gallery   = is_array($gallery) ? $gallery : array();
	$videos    = is_array($videos) ? $videos : array();
	$overrides = is_array($overrides) ? $overrides : array();
	?>
	<div class="wpa-admin-wrap" id="jsaAdminMetaBox">
		<div class="wpa-admin-note">
			<strong>Lyhytkoodi:</strong> <code>[job_seeker_autopilot]</code> (myös <code>[i4ware_job_seeker_autopilot]</code>). Tuotteen oletuslinkit ovat <code>https://mattikiviharju.i4ware.fi/</code> ja <code>https://github.com/foghorn-hash/mattikiviharju</code>.
		</div>

		<div class="wpa-admin-tabs">
			<button type="button" class="wpa-admin-tab is-active" data-pane="gallery">Kuvagalleria (<?php echo count($gallery); ?>)</button>
			<button type="button" class="wpa-admin-tab" data-pane="videos">YouTube-videot (<?php echo count($videos); ?>)</button>
			<button type="button" class="wpa-admin-tab" data-pane="links">Linkit &amp; Tekstit</button>
		</div>

		<!-- TAB 1: GALLERY -->
		<div class="wpa-admin-pane is-active" data-pane="gallery">
			<div class="wpa-admin-toolbar">
				<button type="button" class="button button-primary" id="jsaAddGalleryBtn">+ Lisää kuvia mediakirjastosta</button>
			</div>
			<div class="wpa-repeater-list" id="jsaGalleryList">
				<?php foreach ($gallery as $idx => $item) :
					$img_id  = isset($item['id']) ? (int) $item['id'] : 0;
					$img_url = !empty($item['url']) ? $item['url'] : ($img_id ? wp_get_attachment_image_url($img_id, 'medium') : '');
					$caption = isset($item['caption']) ? $item['caption'] : '';
					$cat     = isset($item['category']) ? $item['category'] : 'autopilot';
				?>
					<div class="wpa-repeater-row wpa-repeater-row--gallery">
						<div class="wpa-thumb-box">
							<?php if ($img_url) : ?><img src="<?php echo esc_url($img_url); ?>" alt="" /><?php endif; ?>
							<input type="hidden" name="jsa_gallery[<?php echo (int) $idx; ?>][id]" value="<?php echo esc_attr($img_id); ?>" />
							<input type="hidden" name="jsa_gallery[<?php echo (int) $idx; ?>][url]" value="<?php echo esc_url($img_url); ?>" />
						</div>
						<div>
							<label><strong>Kuvateksti</strong></label>
							<input type="text" name="jsa_gallery[<?php echo (int) $idx; ?>][caption]" value="<?php echo esc_attr($caption); ?>" placeholder="Esim. Autopilot-työpaikkahaku & sopivuuspisteet" />
						</div>
						<div>
							<label><strong>Kategoria</strong></label>
							<select name="jsa_gallery[<?php echo (int) $idx; ?>][category]">
								<option value="autopilot" <?php selected($cat, 'autopilot'); ?>>Autopilot &amp; Haku</option>
								<option value="cv" <?php selected($cat, 'cv'); ?>>CV &amp; Hakemukset</option>
								<option value="interview" <?php selected($cat, 'interview'); ?>>AI-haastattelu</option>
							</select>
						</div>
						<div class="wpa-row-actions">
							<button type="button" class="button wpa-move-up">&uarr;</button>
							<button type="button" class="button wpa-move-down">&darr;</button>
							<button type="button" class="button wpa-remove-row">&times;</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- TAB 2: YOUTUBE VIDEOS -->
		<div class="wpa-admin-pane" data-pane="videos">
			<div class="wpa-admin-toolbar">
				<button type="button" class="button button-primary" id="jsaAddVideoBtn">+ Lisää YouTube-video</button>
			</div>
			<div class="wpa-repeater-list" id="jsaVideoList">
				<?php foreach ($videos as $idx => $vid) : ?>
					<div class="wpa-repeater-row wpa-repeater-row--video">
						<div>
							<label><strong>Videon otsikko</strong></label>
							<input type="text" name="jsa_videos[<?php echo (int) $idx; ?>][title]" value="<?php echo esc_attr($vid['title'] ?? ''); ?>" placeholder="Esim. Job Seeker Autopilot AI -esittely" />
						</div>
						<div>
							<label><strong>Kieli-tunniste</strong></label>
							<input type="text" name="jsa_videos[<?php echo (int) $idx; ?>][lang]" value="<?php echo esc_attr($vid['lang'] ?? ''); ?>" placeholder="Suomi / EN" />
						</div>
						<div>
							<label><strong>YouTube URL tai Video ID</strong></label>
							<input type="text" name="jsa_videos[<?php echo (int) $idx; ?>][youtube]" value="<?php echo esc_attr($vid['youtube'] ?? ''); ?>" placeholder="https://youtu.be/... tai 11-merkkinen ID" />
						</div>
						<div class="wpa-row-actions">
							<button type="button" class="button wpa-move-up">&uarr;</button>
							<button type="button" class="button wpa-move-down">&darr;</button>
							<button type="button" class="button wpa-remove-row">&times;</button>
						</div>
						<div class="wpa-full">
							<label><strong>Kuvaus</strong></label>
							<textarea rows="2" name="jsa_videos[<?php echo (int) $idx; ?>][desc]" placeholder="Lyhyt esittely videosta..."><?php echo esc_textarea($vid['desc'] ?? ''); ?></textarea>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- TAB 3: LINKS & OVERRIDES -->
		<div class="wpa-admin-pane" data-pane="links">
			<div class="wpa-field-grid">
				<div>
					<label><strong>Live-demo URL</strong></label>
					<input type="url" name="jsa_overrides[demo_url]" value="<?php echo esc_url($overrides['demo_url'] ?? 'https://mattikiviharju.i4ware.fi/'); ?>" placeholder="https://mattikiviharju.i4ware.fi/" />
				</div>
				<div>
					<label><strong>GitHub-repositorion URL</strong></label>
					<input type="url" name="jsa_overrides[github_url]" value="<?php echo esc_url($overrides['github_url'] ?? 'https://github.com/foghorn-hash/mattikiviharju'); ?>" placeholder="https://github.com/foghorn-hash/mattikiviharju" />
				</div>
				<div>
					<label><strong>Hero-otsikko (valinnainen, tukee &lt;span&gt;)</strong></label>
					<input type="text" name="jsa_overrides[hero_title]" value="<?php echo esc_attr($overrides['hero_title'] ?? ''); ?>" placeholder="Jätä tyhjäksi Polylang-oletukselle" />
				</div>
				<div>
					<label><strong>Tarjouspyyntö / Yhteystiedot URL (valinnainen)</strong></label>
					<input type="url" name="jsa_overrides[contact_url]" value="<?php echo esc_url($overrides['contact_url'] ?? ''); ?>" placeholder="Oletus: yhteystiedot-sivu" />
				</div>
				<div style="grid-column: 1 / -1;">
					<label><strong>Hero-esittelyteksti (valinnainen)</strong></label>
					<textarea rows="2" name="jsa_overrides[hero_lead]" placeholder="Jätä tyhjäksi Polylang-oletukselle"><?php echo esc_textarea($overrides['hero_lead'] ?? ''); ?></textarea>
				</div>
			</div>
		</div>
	</div>

	<script>
	(function () {
		var box = document.getElementById('jsaAdminMetaBox');
		if (!box) return;

		function escAttr(str) {
			return String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
		}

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

		box.addEventListener('click', function (e) {
			var row = e.target.closest('.wpa-repeater-row');
			if (!row) return;
			var list = row.parentElement;
			var prefix = list.id === 'jsaGalleryList' ? 'jsa_gallery' : 'jsa_videos';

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

		var addGalleryBtn = document.getElementById('jsaAddGalleryBtn');
		var galleryList = document.getElementById('jsaGalleryList');
		if (addGalleryBtn && galleryList) {
			var mediaFrame = null;
			addGalleryBtn.addEventListener('click', function () {
				if (typeof wp === 'undefined' || !wp.media) {
					alert('WordPress-mediakirjasto ei ole ladattu.');
					return;
				}
				if (!mediaFrame) {
					mediaFrame = wp.media({
						title: 'Valitse Job Seeker Autopilot -kuvat',
						button: { text: 'Lisää galleriaan' },
						library: { type: 'image' },
						multiple: true
					});
					mediaFrame.on('select', function () {
						mediaFrame.state().get('selection').each(function (att) {
							var data = att.toJSON();
							var idx = galleryList.children.length;
							var imgUrl = (data.sizes && data.sizes.large ? data.sizes.large.url : data.url) || '';
							var cap = data.caption || data.title || data.alt || '';
							var row = document.createElement('div');
							row.className = 'wpa-repeater-row wpa-repeater-row--gallery';
							row.innerHTML =
								'<div class="wpa-thumb-box">' +
									'<img src="' + escAttr(imgUrl) + '" alt="" />' +
									'<input type="hidden" name="jsa_gallery[' + idx + '][id]" value="' + escAttr(data.id) + '" />' +
									'<input type="hidden" name="jsa_gallery[' + idx + '][url]" value="' + escAttr(data.url) + '" />' +
								'</div>' +
								'<div><label><strong>Kuvateksti</strong></label><input type="text" name="jsa_gallery[' + idx + '][caption]" value="' + escAttr(cap) + '" /></div>' +
								'<div><label><strong>Kategoria</strong></label><select name="jsa_gallery[' + idx + '][category]"><option value="autopilot">Autopilot &amp; Haku</option><option value="cv">CV &amp; Hakemukset</option><option value="interview">AI-haastattelu</option></select></div>' +
								'<div class="wpa-row-actions"><button type="button" class="button wpa-move-up">&uarr;</button><button type="button" class="button wpa-move-down">&darr;</button><button type="button" class="button wpa-remove-row">&times;</button></div>';
							galleryList.appendChild(row);
						});
						reindex(galleryList, 'jsa_gallery');
					});
				}
				mediaFrame.open();
			});
		}

		var addVideoBtn = document.getElementById('jsaAddVideoBtn');
		var videoList = document.getElementById('jsaVideoList');
		if (addVideoBtn && videoList) {
			addVideoBtn.addEventListener('click', function () {
				var idx = videoList.children.length;
				var row = document.createElement('div');
				row.className = 'wpa-repeater-row wpa-repeater-row--video';
				row.innerHTML =
					'<div><label><strong>Videon otsikko</strong></label><input type="text" name="jsa_videos[' + idx + '][title]" value="" placeholder="Esim. Job Seeker Autopilot -demo" /></div>' +
					'<div><label><strong>Kieli-tunniste</strong></label><input type="text" name="jsa_videos[' + idx + '][lang]" value="Suomi" placeholder="Suomi / EN" /></div>' +
					'<div><label><strong>YouTube URL tai Video ID</strong></label><input type="text" name="jsa_videos[' + idx + '][youtube]" value="" placeholder="https://youtu.be/... tai 11-merkkinen ID" /></div>' +
					'<div class="wpa-row-actions"><button type="button" class="button wpa-move-up">&uarr;</button><button type="button" class="button wpa-move-down">&darr;</button><button type="button" class="button wpa-remove-row">&times;</button></div>' +
					'<div class="wpa-full"><label><strong>Kuvaus</strong></label><textarea rows="2" name="jsa_videos[' + idx + '][desc]" placeholder="Lyhyt esittely videosta..."></textarea></div>';
				videoList.appendChild(row);
			});
		}
	})();
	</script>
	<?php
}

/**
 * Save handler for Job Seeker Autopilot Meta Box
 */
add_action('save_post', function ($post_id) {
	if (!isset($_POST['jsa_landing_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['jsa_landing_meta_nonce'])), 'jsa_save_landing_meta')) {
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
	if (isset($_POST['jsa_gallery']) && is_array($_POST['jsa_gallery'])) {
		foreach (wp_unslash($_POST['jsa_gallery']) as $row) {
			if (!is_array($row)) {
				continue;
			}
			$img_id  = isset($row['id']) ? absint($row['id']) : 0;
			$img_url = isset($row['url']) ? esc_url_raw($row['url']) : '';
			if ($img_id <= 0 && '' === $img_url) {
				continue;
			}
			$cat = isset($row['category']) ? sanitize_key($row['category']) : 'autopilot';
			if (!in_array($cat, array('autopilot', 'cv', 'interview'), true)) {
				$cat = 'autopilot';
			}
			$clean_gallery[] = array(
				'id'       => $img_id,
				'url'      => $img_url,
				'caption'  => isset($row['caption']) ? sanitize_text_field($row['caption']) : '',
				'category' => $cat,
			);
		}
	}
	update_post_meta($post_id, '_jsa_gallery_items', $clean_gallery);

	// 2. YouTube video items
	$clean_videos = array();
	if (isset($_POST['jsa_videos']) && is_array($_POST['jsa_videos'])) {
		foreach (wp_unslash($_POST['jsa_videos']) as $row) {
			if (!is_array($row)) {
				continue;
			}
			$yt_raw = isset($row['youtube']) ? sanitize_text_field($row['youtube']) : '';
			$yt_id  = jsa_extract_youtube_id($yt_raw);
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
	update_post_meta($post_id, '_jsa_video_items', $clean_videos);

	// 3. Links & text overrides
	$clean_overrides = array();
	if (isset($_POST['jsa_overrides']) && is_array($_POST['jsa_overrides'])) {
		$raw_ov = wp_unslash($_POST['jsa_overrides']);
		$clean_overrides = array(
			'demo_url'    => isset($raw_ov['demo_url']) ? esc_url_raw($raw_ov['demo_url']) : '',
			'github_url'  => isset($raw_ov['github_url']) ? esc_url_raw($raw_ov['github_url']) : '',
			'contact_url' => isset($raw_ov['contact_url']) ? esc_url_raw($raw_ov['contact_url']) : '',
			'hero_title'  => isset($raw_ov['hero_title']) ? wp_kses($raw_ov['hero_title'], array('span' => array())) : '',
			'hero_lead'   => isset($raw_ov['hero_lead']) ? sanitize_textarea_field($raw_ov['hero_lead']) : '',
		);
	}
	update_post_meta($post_id, '_jsa_overrides', $clean_overrides);
});

/**
 * Shortcode Renderer: [job_seeker_autopilot] / [i4ware_job_seeker_autopilot]
 */
function i4ware_job_seeker_autopilot_shortcode($atts = array())
{
	wp_enqueue_style('i4ware-wp-ai-agents-style');

	$atts = shortcode_atts(array(
		'lang'        => '',
		'demo_url'    => '',
		'github_url'  => '',
		'contact_url' => '',
	), $atts, 'job_seeker_autopilot');

	$lang = !empty($atts['lang']) ? sanitize_key($atts['lang']) : (function_exists('pll_current_language') ? strtolower((string) pll_current_language()) : 'fi');
	if (!in_array($lang, array('fi', 'en', 'ar'), true)) {
		$lang = 'fi';
	}

	$t       = jsa_get_copy($lang);
	$post_id = (int) get_the_ID();

	$overrides = $post_id > 0 ? get_post_meta($post_id, '_jsa_overrides', true) : array();
	$overrides = is_array($overrides) ? $overrides : array();

	$demo_url   = !empty($atts['demo_url']) ? $atts['demo_url'] : (!empty($overrides['demo_url']) ? $overrides['demo_url'] : 'https://mattikiviharju.i4ware.fi/');
	$github_url = !empty($atts['github_url']) ? $atts['github_url'] : (!empty($overrides['github_url']) ? $overrides['github_url'] : 'https://github.com/foghorn-hash/mattikiviharju');
	$hero_title = !empty($overrides['hero_title']) ? $overrides['hero_title'] : $t['hero_title'];
	$hero_lead  = !empty($overrides['hero_lead']) ? $overrides['hero_lead'] : $t['hero_lead'];

	$contact_url = !empty($atts['contact_url']) ? $atts['contact_url'] : (!empty($overrides['contact_url']) ? $overrides['contact_url'] : '');
	if ('' === $contact_url) {
		$contact_page = get_page_by_path('yritys/yhteystiedot-ja-tiimi');
		if ($contact_page instanceof WP_Post) {
			$cid = (int) $contact_page->ID;
			if (function_exists('pll_get_post')) {
				$tr_id = (int) pll_get_post($cid, $lang);
				if ($tr_id > 0) {
					$cid = $tr_id;
				}
			}
			$contact_url = (string) get_permalink($cid);
		}
		if ('' === $contact_url) {
			$contact_url = ('en' === $lang) ? home_url('/en/company/contact-us-team/') : home_url('/yritys/yhteystiedot-ja-tiimi/');
		}
	}

	// Videos from Meta Box
	$video_items  = $post_id > 0 ? get_post_meta($post_id, '_jsa_video_items', true) : array();
	$valid_videos = array();
	if (is_array($video_items)) {
		foreach ($video_items as $v) {
			$vid_id = !empty($v['vid_id']) ? $v['vid_id'] : jsa_extract_youtube_id($v['youtube'] ?? '');
			if ('' !== $vid_id) {
				$valid_videos[] = array(
					'vid_id' => $vid_id,
					'title'  => !empty($v['title']) ? $v['title'] : 'Job Seeker Autopilot AI Demo',
					'lang'   => !empty($v['lang']) ? $v['lang'] : strtoupper($lang),
					'desc'   => !empty($v['desc']) ? $v['desc'] : '',
				);
			}
		}
	}

	// Gallery items from Meta Box
	$gallery_items = array();
	$saved_gallery = $post_id > 0 ? get_post_meta($post_id, '_jsa_gallery_items', true) : array();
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
					'category' => !empty($g['category']) ? $g['category'] : 'autopilot',
				);
			}
		}
	}

	$uid = 'jsa-' . wp_rand(1000, 9999);
	$benefit_icons = array(
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
		'<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
	);

	$github_svg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56 0-.28-.01-1.02-.02-2-3.2.7-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.68 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.1 11.1 0 0 1 5.79 0c2.21-1.49 3.18-1.18 3.18-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.41-2.69 5.39-5.26 5.67.41.36.78 1.06.78 2.13 0 1.54-.01 2.78-.01 3.16 0 .31.21.67.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg>';
	$globe_svg  = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>';
	$rocket_svg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>';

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
						<a href="<?php echo esc_url($demo_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn--white">
							<?php echo $globe_svg; ?>
							<?php echo esc_html($t['btn_demo']); ?>
						</a>
						<a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn--outline">
							<?php echo $github_svg; ?>
							<?php echo esc_html($t['btn_github']); ?>
						</a>
					</div>
				</div>

				<!-- TRUST BAR -->
				<div class="wpa-trust-bar">
					<div class="wpa-trust-item">
						<?php echo $globe_svg; ?>
						<?php echo esc_html($t['trust_1']); ?>
					</div>
					<div class="wpa-trust-item">
						<?php echo $github_svg; ?>
						<?php echo esc_html($t['trust_2']); ?>
					</div>
					<div class="wpa-trust-item">
						<?php echo $rocket_svg; ?>
						<?php echo esc_html($t['trust_3']); ?>
					</div>
					<div class="wpa-trust-item">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
						<?php echo esc_html($t['trust_4']); ?>
					</div>
				</div>
			</div>
		</section>

		<!-- KEY BENEFITS -->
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

		<!-- LIFE CYCLE WORKFLOW TABLE -->
		<section class="wpa-section wpa-section--alt">
			<div class="wpa-wrap">
				<div class="wpa-arch-container">
					<div class="wpa-arch-info">
						<div class="wpa-badge"><?php echo esc_html($t['life_badge']); ?></div>
						<span class="wpa-arch-title"><?php echo esc_html($t['life_title']); ?></span>
						<p><?php echo esc_html($t['life_lead']); ?></p>
						<div class="wpa-arch-accent">
							<?php echo $rocket_svg; ?>
							<span><?php echo esc_html($t['life_accent']); ?></span>
						</div>
					</div>
					<div class="wpa-arch-table-wrap">
						<table class="wpa-arch-table">
							<thead>
								<tr>
									<th><?php echo esc_html($t['life_th_1']); ?></th>
									<th><?php echo esc_html($t['life_th_2']); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($t['life_rows'] as $row) : ?>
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

		<!-- LIVE PRODUCT, GITHUB & CUSTOM DEPLOYMENT CARDS -->
		<section class="wpa-section">
			<div class="wpa-wrap">
				<div class="wpa-section-head">
					<div class="wpa-divider"></div>
					<span class="wpa-section-title"><?php echo esc_html($t['links_title']); ?></span>
					<p><?php echo esc_html($t['links_sub']); ?></p>
				</div>

				<div class="wpa-github-grid">
					<a href="<?php echo esc_url($demo_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-github-card">
						<div class="wpa-github-top">
							<span class="wpa-github-icon"><?php echo $globe_svg; ?></span>
							<span class="wpa-github-tag"><?php echo esc_html($t['card_demo_tag']); ?></span>
						</div>
						<h3><?php echo esc_html($t['card_demo_title']); ?></h3>
						<p><?php echo esc_html($t['card_demo_desc']); ?></p>
						<span class="wpa-github-link">
							<span><?php echo esc_html($t['card_demo_cta']); ?></span>
							<span aria-hidden="true"><?php echo ('ar' === $lang) ? '&larr;' : '&rarr;'; ?></span>
						</span>
					</a>

					<a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-github-card">
						<div class="wpa-github-top">
							<span class="wpa-github-icon"><?php echo $github_svg; ?></span>
							<span class="wpa-github-tag"><?php echo esc_html($t['card_gh_tag']); ?></span>
						</div>
						<h3><?php echo esc_html($t['card_gh_title']); ?></h3>
						<p><?php echo esc_html($t['card_gh_desc']); ?></p>
						<span class="wpa-github-link">
							<span><?php echo esc_html($t['card_gh_cta']); ?></span>
							<span aria-hidden="true"><?php echo ('ar' === $lang) ? '&larr;' : '&rarr;'; ?></span>
						</span>
					</a>

					<a href="<?php echo esc_url($contact_url); ?>" class="wpa-github-card">
						<div class="wpa-github-top">
							<span class="wpa-github-icon"><?php echo $rocket_svg; ?></span>
							<span class="wpa-github-tag"><?php echo esc_html($t['card_srv_tag']); ?></span>
						</div>
						<h3><?php echo esc_html($t['card_srv_title']); ?></h3>
						<p><?php echo esc_html($t['card_srv_desc']); ?></p>
						<span class="wpa-github-link">
							<span><?php echo esc_html($t['card_srv_cta']); ?></span>
							<span aria-hidden="true"><?php echo ('ar' === $lang) ? '&larr;' : '&rarr;'; ?></span>
						</span>
					</a>
				</div>
			</div>
		</section>

		<!-- YOUTUBE VIDEOS (ADDED VIA META BOX) -->
		<?php if (!empty($valid_videos)) : ?>
			<section class="wpa-section wpa-section--alt">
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

		<!-- SCREENSHOT GALLERY (ADDED VIA META BOX + CATEGORY TABS + LIGHTBOX) -->
		<?php if (!empty($gallery_items)) : ?>
			<section class="wpa-section<?php echo empty($valid_videos) ? ' wpa-section--alt' : ''; ?>">
				<div class="wpa-wrap">
					<div class="wpa-section-head">
						<div class="wpa-divider"></div>
						<span class="wpa-section-title"><?php echo esc_html($t['gal_title']); ?></span>
						<p><?php echo esc_html($t['gal_sub']); ?></p>
					</div>

					<div class="wpa-gallery-tabs">
						<button type="button" class="wpa-tab-btn wpa-tab-active" data-wpa-cat="all"><?php echo esc_html($t['tab_all']); ?></button>
						<button type="button" class="wpa-tab-btn" data-wpa-cat="autopilot"><?php echo esc_html($t['tab_auto']); ?></button>
						<button type="button" class="wpa-tab-btn" data-wpa-cat="cv"><?php echo esc_html($t['tab_cv']); ?></button>
						<button type="button" class="wpa-tab-btn" data-wpa-cat="interview"><?php echo esc_html($t['tab_int']); ?></button>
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
							<a href="<?php echo esc_url($demo_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn--white">
								<?php echo $globe_svg; ?>
								<?php echo esc_html($t['cta_btn_1']); ?>
							</a>
							<a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn--outline">
								<?php echo $github_svg; ?>
								<?php echo esc_html($t['cta_btn_2']); ?>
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

add_shortcode('job_seeker_autopilot', 'i4ware_job_seeker_autopilot_shortcode');
add_shortcode('i4ware_job_seeker_autopilot', 'i4ware_job_seeker_autopilot_shortcode');
add_shortcode('job_seeker_autopilot_landing', 'i4ware_job_seeker_autopilot_shortcode');
