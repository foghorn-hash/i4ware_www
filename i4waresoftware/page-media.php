<?php
/**
 * Template Name: i4ware Media Editorial (/media)
 * Template Post Type: page
 * Description: Erillinen minimalistinen, korkean kontrastin /media-ulkoasu (i4ware Software).
 *
 * @package i4waresoftware
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lang = function_exists( 'pll_current_language' ) ? pll_current_language() : 'fi';
$req_uri_path = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( (string) strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) ) : '';
if ( preg_match( '#/en/media/?$#', $req_uri_path ) || ( isset( $_GET['lang'] ) && 'en' === strtolower( sanitize_text_field( wp_unslash( $_GET['lang'] ) ) ) ) ) {
	$lang = 'en';
}
if ( 'en' !== $lang ) {
	$lang = 'fi';
}

$theme_uri  = get_template_directory_uri();
$media_uri  = $theme_uri . '/assets/media-layout';
$home_url   = home_url( '/' );
$ver        = '1.0.0';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="i4m-html" data-i4m-lang="<?php echo esc_attr( $lang ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<link rel="preconnect" href="https://fonts.googleapis.com" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
	<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
	<?php wp_head(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( $theme_uri . '/assets/css/media-layout.css?ver=' . $ver ); ?>" />
</head>
<body <?php body_class( 'i4m-media-page' ); ?>>
<?php if ( function_exists( 'wp_body_open' ) ) { wp_body_open(); } ?>

<!-- FIXED LEFT VERTICAL RAIL (Monogram • Hairline • Menu • Hairline • Language) -->
<aside class="i4m-left-rail" id="i4m-left-rail" aria-label="Sivunavigaatio">
	<a href="#i4m-hero" class="i4m-rail-logo" aria-label="i4ware Software">
		<!-- Crisp Geometric Monogram inside Circular Ring -->
		<svg viewBox="0 0 36 36" width="22" height="22" fill="currentColor" aria-hidden="true">
			<path d="M8 25 L14 11 L18.2 11 L12.2 25 Z"/>
			<path d="M16 25 L22 11 L26.2 11 L20.2 25 Z"/>
			<path d="M24 25 L26.6 18.8 L30 25 Z"/>
		</svg>
	</a>

	<div class="i4m-rail-line" aria-hidden="true"></div>

	<button type="button" class="i4m-rail-menu-btn" id="i4m-rail-menu-btn" aria-label="Avaa valikko" aria-controls="i4m-drawer-overlay">
		<span class="bar bar-top"></span>
		<span class="bar"></span>
		<span class="bar"></span>
	</button>

	<div class="i4m-rail-line" aria-hidden="true"></div>

	<button type="button" class="i4m-rail-lang-btn i4m-lang-toggle-trigger"
		data-fi="In English" data-en="Suomeksi">
		<?php echo ( 'en' === $lang ) ? 'Suomeksi' : 'In English'; ?>
	</button>
</aside>

<!-- FLOATING TOP-RIGHT CYAN CTA (Visible on light canvas, adapts smoothly) -->
<a href="#i4m-footer" class="i4m-floating-cta" id="i4m-floating-cta"
	data-fi="Ota yhteyttä" data-en="Contact us">
	<?php echo ( 'en' === $lang ) ? 'Contact us' : 'Ota yhteyttä'; ?>
</a>

<!-- FULL-SCREEN EDITORIAL NAVIGATION DRAWER -->
<div class="i4m-drawer-overlay" id="i4m-drawer-overlay" aria-hidden="true" role="dialog" aria-label="Päävalikko">
	<button type="button" class="i4m-drawer-close" id="i4m-drawer-close" aria-label="Sulje valikko">&times;</button>
	<ul class="i4m-drawer-links">
		<li><a href="#i4m-services" data-fi="Palvelut" data-en="Services">Palvelut</a></li>
		<li><a href="#i4m-vision" data-fi="Yritys" data-en="Company">Yritys</a></li>
		<li><a href="#i4m-works" data-fi="Työt" data-en="Works">Työt</a></li>
		<li><a href="<?php echo esc_url( $home_url . 'tuotteet/' ); ?>" data-fi="Tuotteet" data-en="Products">Tuotteet</a></li>
		<li><a href="<?php echo esc_url( $home_url . 'yritys/kumppanuudet/' ); ?>" data-fi="Kumppanuudet" data-en="Partnerships">Kumppanuudet</a></li>
		<li><a href="<?php echo esc_url( $home_url . 'yritys/asiakkaat/' ); ?>" data-fi="Asiakkaat" data-en="Customers">Asiakkaat</a></li>
		<li><a href="<?php echo esc_url( $home_url . 'yritys/blogi/' ); ?>" data-fi="Blogi" data-en="Blog">Blogi</a></li>
		<li><a href="#i4m-footer" data-fi="Yhteys" data-en="Contact">Yhteys</a></li>
	</ul>
	<div class="i4m-drawer-meta">
		<span><strong>i4ware Software</strong> &bull; Y-tunnus 2739594-6</span>
		<a href="mailto:info@i4ware.fi">info@i4ware.fi</a>
		<a href="tel:+358408200691">+358 40 820 0691</a>
		<span>Kasarmikatu 15, 13100 Hämeenlinna</span>
	</div>
</div>

<main class="i4m-main">

	<!-- ======================================================================
	     SECTION 1: OBSIDIAN HERO
	     ====================================================================== -->
	<section class="i4m-hero" id="i4m-hero">
		<div class="i4m-container">
			<header class="i4m-topbar">
				<a href="<?php echo esc_url( $home_url ); ?>" class="i4m-wordmark">
					<span>i4ware</span><strong>media</strong>
				</a>
				<nav aria-label="Ylävalikko">
					<ul class="i4m-topnav">
						<li><a href="#i4m-services" data-fi="palvelut" data-en="services">palvelut</a></li>
						<li><a href="#i4m-vision" data-fi="yritys" data-en="company">yritys</a></li>
						<li><a href="#i4m-works" data-fi="työt" data-en="works">työt</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'tuotteet/' ); ?>" data-fi="tuotteet" data-en="products">tuotteet</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'yritys/blogi/' ); ?>" data-fi="blogi" data-en="blog">blogi</a></li>
						<li><a href="#i4m-footer" data-fi="yhteys" data-en="contact">yhteys</a></li>
					</ul>
				</nav>
			</header>

			<div class="i4m-hero-body">
				<h1 class="i4m-hero-title" data-fi="Digital way to vision" data-en="Digital way to vision">Digital way to vision</h1>
				<p class="i4m-hero-lead"
					data-fi="Me rakennamme yritykselle vision mukaisen digitaalisen palvelu- ja asiakaskokemuksen. Uudistamme digitaalista liiketoimintaa tekoälyllä, Atlassian-tuotteilla ja räätälöidyillä ohjelmistoilla. i4ware Software on innovatiivinen kumppani, joka perehtyy yritysten liiketoimintaan ja tekee niihin soveltuvia tulevaisuuden ratkaisuja."
					data-en="We build digital service and customer experiences aligned with your vision. We renew digital business with AI solutions, Atlassian Marketplace products, and custom software engineering. i4ware Software is an innovative partner dedicated to understanding your business and crafting future-ready digital solutions.">
					Me rakennamme yritykselle vision mukaisen digitaalisen palvelu- ja asiakaskokemuksen. Uudistamme digitaalista liiketoimintaa tekoälyllä, Atlassian-tuotteilla ja räätälöidyillä ohjelmistoilla. i4ware Software on innovatiivinen kumppani, joka perehtyy yritysten liiketoimintaan ja tekee niihin soveltuvia tulevaisuuden ratkaisuja.
				</p>
			</div>

			<div class="i4m-hero-bottom">
				<div class="i4m-hero-action">
					<a href="#i4m-vision" class="i4m-arrow-link">
						<span data-fi="Miten teemme sen?" data-en="How do we do it?">Miten teemme sen?</span>
						<span class="i4m-long-arrow" aria-hidden="true">
							<svg width="46" height="12" viewBox="0 0 46 12" fill="none" stroke="currentColor" stroke-width="1.2">
								<line x1="0" y1="6" x2="44" y2="6" />
								<polyline points="39,1.5 44.5,6 39,10.5" />
							</svg>
						</span>
					</a>
				</div>

				<div class="i4m-hero-bleed-media">
					<img src="<?php echo esc_url( $media_uri . '/hero-architecture-bw.jpg' ); ?>"
						alt="Minimalist monochrome architectural geometry" loading="eager" />
				</div>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 2: LIGHT EDITORIAL CANVAS (Ice Block • 3D Swirl • Stone Card)
	     ====================================================================== -->
	<section class="i4m-editorial-section" id="i4m-vision">
		<!-- Top-left Ice-Slate Band overlapping beneath B&W Hero Media -->
		<div class="i4m-ice-band-wrap">
			<div class="i4m-ice-block">
				<h2 data-fi="Viemme digitaalisen liiketoimintasi uusille kierroksille."
					data-en="Taking your digital business to the next level.">
					Viemme digitaalisen liiketoimintasi uusille kierroksille.
				</h2>
				<p data-fi="Yhdistämme insinööriosaamisen, modernin käyttöliittymäsuunnittelun ja tuottavan tekoälyn yhdeksi saumattomaksi kokonaisuudeksi."
					data-en="We unite software architecture, Nordic minimalist design, and generative AI into seamless digital products that scale.">
					Yhdistämme insinööriosaamisen, modernin käyttöliittymäsuunnittelun ja tuottavan tekoälyn yhdeksi saumattomaksi kokonaisuudeksi.
				</p>
			</div>
			<div></div>
		</div>

		<!-- Asymmetric 3D Swirl + Overlapping Warm Stone Card -->
		<div class="i4m-container">
			<div class="i4m-vision-stage">
				<div class="i4m-swirl-art">
					<img src="<?php echo esc_url( $media_uri . '/editorial-swirl-3d.jpg' ); ?>"
						alt="Sculptural 3D abstract swirl" loading="lazy" />
				</div>

				<div class="i4m-stone-card" id="i4m-stone-card" role="button" tabindex="0" aria-expanded="false">
					<span class="i4m-stone-plus" aria-hidden="true"></span>
					<div>
						<h3 class="i4m-stone-title"
							data-fi="Visiosta käytännön teoiksi."
							data-en="From vision into tangible action.">
							Visiosta käytännön teoiksi.
						</h3>

						<div class="i4m-stone-details">
							<div class="i4m-process-grid">
								<div class="i4m-process-item">
									<strong data-fi="01. Strategia &amp; määrittely" data-en="01. Strategy &amp; Discovery">01. Strategia &amp; määrittely</strong>
									<span data-fi="Perehdymme liiketoimintaanne, asiakkaisiinne ja tavoitteisiin ennen ensimmäistäkään koodiriviä."
										data-en="We analyze your business model, customers, and objectives before writing a single line of code.">
										Perehdymme liiketoimintaanne, asiakkaisiinne ja tavoitteisiin ennen ensimmäistäkään koodiriviä.
									</span>
								</div>
								<div class="i4m-process-item">
									<strong data-fi="02. Design &amp; arkkitehtuuri" data-en="02. Design &amp; Architecture">02. Design &amp; arkkitehtuuri</strong>
									<span data-fi="Selkeä pohjoismainen käyttökokemus ja kestävä tekninen perusta pilveen, WordPressiin tai Jiraan."
										data-en="Clean Nordic user experience paired with a resilient architecture for Cloud, WordPress, or Jira.">
										Selkeä pohjoismainen käyttökokemus ja kestävä tekninen perusta pilveen, WordPressiin tai Jiraan.
									</span>
								</div>
								<div class="i4m-process-item">
									<strong data-fi="03. Kehitys &amp; tekoäly" data-en="03. Engineering &amp; AI">03. Kehitys &amp; tekoäly</strong>
									<span data-fi="Ketterä toteutus React-, Laravel-, PHP-, OpenAI- ja Gemini-teknologioilla sekä Fish Audio -ääniratkaisuilla."
										data-en="Agile delivery with React, Laravel, PHP, OpenAI, Gemini, and interactive AI audio assistants.">
										Ketterä toteutus React-, Laravel-, PHP-, OpenAI- ja Gemini-teknologioilla sekä Fish Audio -ääniratkaisuilla.
									</span>
								</div>
								<div class="i4m-process-item">
									<strong data-fi="04. Julkaisu &amp; kasvu" data-en="04. Launch &amp; Growth">04. Julkaisu &amp; kasvu</strong>
									<span data-fi="Huippunopea Leaseweb-hostaus Amsterdamissa, tietoturvapäivitykset ja jatkuva kehityskumppanuus."
										data-en="High-speed Leaseweb Amsterdam hosting, security maintenance, and continuous growth partnership.">
										Huippunopea Leaseweb-hostaus Amsterdamissa, tietoturvapäivitykset ja jatkuva kehityskumppanuus.
									</span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 3: TYÖT (Selected Works / Products Showcase)
	     ====================================================================== -->
	<section class="i4m-works-section" id="i4m-works">
		<div class="i4m-container">
			<h2 class="i4m-section-heading" data-fi="Työt" data-en="Works">Työt</h2>

			<div class="i4m-works-grid">
				<!-- Case 1 -->
				<a href="https://marketplace.atlassian.com/apps/3844312374/timesheet-for-jira-for-railroad" target="_blank" rel="noopener noreferrer" class="i4m-work-card">
					<div class="i4m-work-visual bg-obsidian">
						<span class="i4m-work-tag">ATLASSIAN MARKETPLACE</span>
						<span class="i4m-work-visual-title">Timesheet for Jira<br/>Railroad · Healthcare · Cities</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Timesheet for Jira -tuoteperhe" data-en="Timesheet for Jira Suite">Timesheet for Jira -tuoteperhe</h3>
							<p class="i4m-work-desc" data-fi="Yritystason työajanseuranta ja tuntiraportointi rautatie-, terveydenhuolto- ja kuntasektorille Jira Cloudiin." data-en="Enterprise time tracking and worklog reporting for Railroad, Healthcare, and Cities on Jira Cloud.">Yritystason työajanseuranta ja tuntiraportointi rautatie-, terveydenhuolto- ja kuntasektorille Jira Cloudiin.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 2 -->
				<a href="<?php echo esc_url( $home_url . 'tuotteet/i4ware-ai-assistant-reaaliaikainen-chat/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-ice">
						<span class="i4m-work-tag" data-fi="TEKOÄLY &amp; AVATAR" data-en="AI &amp; VOICE AVATAR">TEKOÄLY &amp; AVATAR</span>
						<span class="i4m-work-visual-title">i4ware AI Avatar<br/>OpenAI · Gemini · Fish Audio</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Puhuva AI-avatar &amp; B2B-automaatio" data-en="Talking AI Avatar &amp; B2B Automation">Puhuva AI-avatar &amp; B2B-automaatio</h3>
							<p class="i4m-work-desc" data-fi="Räätälöidyt tekoälyavustajat, ääneen reagoivat avatarit ja yrityskohtaiset hash-tarjouskokemukset." data-en="Tailored AI assistants, audio-reactive animated avatars, and personalized company offer flows.">Räätälöidyt tekoälyavustajat, ääneen reagoivat avatarit ja yrityskohtaiset hash-tarjouskokemukset.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 3 -->
				<a href="<?php echo esc_url( $home_url . 'tuotteet/i4ware-sdk/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-stone">
						<span class="i4m-work-tag">LOW-CODE &amp; SAAS</span>
						<span class="i4m-work-visual-title">i4ware SDK &amp;<br/>Laskutuspilvi</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="i4ware SDK &amp; Pilvialustat" data-en="i4ware SDK &amp; Cloud Platforms">i4ware SDK &amp; Pilvialustat</h3>
							<p class="i4m-work-desc" data-fi="Nopea low-code-sovelluskehitysalusta, API-integraatiot ja PDF-laskutuksen pilvipalvelu." data-en="Rapid low-code application platform, API integrations, and automated PDF invoicing cloud.">Nopea low-code-sovelluskehitysalusta, API-integraatiot ja PDF-laskutuksen pilvipalvelu.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 4 -->
				<a href="<?php echo esc_url( $home_url . 'palvelut/web-hotellipalvelu-wordpress-ja-open-source-php-sovellusten-hostaus/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-cyan-deep">
						<span class="i4m-work-tag">INFRASTRUCTURE &amp; WP</span>
						<span class="i4m-work-visual-title">Leaseweb Hosting &amp;<br/>WordPress Studio</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Web-hotelli &amp; WordPress-kehitys" data-en="Web Hosting &amp; WordPress Studio">Web-hotelli &amp; WordPress-kehitys</h3>
							<p class="i4m-work-desc" data-fi="SSL Grade A+ -web-hotelli Amsterdamissa (20 €/kk + ALV) sekä räätälöidyt teemat ja lisäosat." data-en="SSL Grade A+ hosting in Amsterdam (€20/mo + VAT) alongside bespoke WordPress engineering.">SSL Grade A+ -web-hotelli Amsterdamissa (20 €/kk + ALV) sekä räätälöidyt teemat ja lisäosat.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 5 -->
				<a href="<?php echo esc_url( $home_url . 'pelit/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-violet-noir">
						<span class="i4m-work-tag" data-fi="PELIT &amp; PELILLISTÄMINEN" data-en="GAMES &amp; GAMIFICATION">PELIT &amp; PELILLISTÄMINEN</span>
						<span class="i4m-work-visual-title">Interactive Games &amp;<br/>Brand Experiences</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Pelikehitys &amp; Pelillistäminen" data-en="Game Development &amp; Gamification">Pelikehitys &amp; Pelillistäminen</h3>
							<p class="i4m-work-desc" data-fi="Selainpelit, interaktiiviset kampanjapelit ja tekoälyllä rikastetut brändikokemukset." data-en="Browser games, interactive campaign experiences, and AI-powered brand gamification.">Selainpelit, interaktiiviset kampanjapelit ja tekoälyllä rikastetut brändikokemukset.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 6 -->
				<a href="<?php echo esc_url( $home_url . '#paypal-advertising' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-slate">
						<span class="i4m-work-tag" data-fi="KUMPPANUUS &amp; MAKSUT" data-en="PARTNERSHIPS &amp; PAYMENTS">KUMPPANUUS &amp; MAKSUT</span>
						<span class="i4m-work-visual-title">Stripe · Google Pay ·<br/>PayPal Checkout</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Mainospaikat &amp; Tukimaksut" data-en="Ad Spaces &amp; Support Payments">Mainospaikat &amp; Tukimaksut</h3>
							<p class="i4m-work-desc" data-fi="Kaupallinen mainosnäkyvyys ja projektien tukeminen turvallisesti Stripellä, Google Paylla ja PayPalilla." data-en="Commercial ad placements and project support with automated VAT calculation and PDF receipts.">Kaupallinen mainosnäkyvyys ja projektien tukeminen turvallisesti Stripellä, Google Paylla ja PayPalilla.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 4: PALVELUT (Minimalist Expandable Editorial Index)
	     ====================================================================== -->
	<section class="i4m-services-section" id="i4m-services">
		<div class="i4m-container">
			<h2 class="i4m-section-heading" data-fi="Palvelut" data-en="Services">Palvelut</h2>

			<div class="i4m-services-list">
				<div class="i4m-service-row is-open">
					<button type="button" class="i4m-service-trigger" aria-expanded="true">
						<span class="i4m-service-name" data-fi="Ohjelmistokehitys &amp; Integraatiot" data-en="Software Engineering &amp; Integrations">Ohjelmistokehitys &amp; Integraatiot</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Räätälöidyt verkkosovellukset, SaaS-alustat, Laravel-, React-, Node.js- ja PHP-ratkaisut sekä luotettavat ERP-, CRM- ja API-integraatiot."
							data-en="Custom web applications, SaaS platforms, Laravel, React, Node.js, and PHP solutions alongside rock-solid ERP, CRM, and API integrations.">
							Räätälöidyt verkkosovellukset, SaaS-alustat, Laravel-, React-, Node.js- ja PHP-ratkaisut sekä luotettavat ERP-, CRM- ja API-integraatiot.
						</p>
						<a href="<?php echo esc_url( $home_url . 'palvelut/' ); ?>" data-fi="Lue lisää palveluista →" data-en="Explore services →">Lue lisää palveluista &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Tekoälyratkaisut &amp; AI-avatarit" data-en="AI Solutions &amp; Talking Avatars">Tekoälyratkaisut &amp; AI-avatarit</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="OpenAI-, Google Gemini- ja Fish Audio -pohjaiset myynti- ja asiakaspalveluavustajat, B2B-markkinointiautomaatio ja yrityskohtaiset tietopohjat."
							data-en="OpenAI, Google Gemini, and Fish Audio powered sales and customer service avatars, B2B outreach automation, and private knowledge bases.">
							OpenAI-, Google Gemini- ja Fish Audio -pohjaiset myynti- ja asiakaspalveluavustajat, B2B-markkinointiautomaatio ja yrityskohtaiset tietopohjat.
						</p>
						<a href="<?php echo esc_url( $home_url . 'tuotteet/i4ware-ai-assistant-reaaliaikainen-chat/' ); ?>" data-fi="Tutustu AI-ratkaisuihin →" data-en="Discover AI solutions →">Tutustu AI-ratkaisuihin &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Atlassian Marketplace &amp; Jira-konsultointi" data-en="Atlassian Marketplace &amp; Jira Consulting">Atlassian Marketplace &amp; Jira-konsultointi</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Timesheet for Jira -sovellukset (Railroad, Healthcare, Cities) sekä räätälöidyt Atlassian Forge -laajennukset vaativiin yritysympäristöihin."
							data-en="Timesheet for Jira apps (Railroad, Healthcare, Cities) and bespoke Atlassian Forge extensions for demanding enterprise workflows.">
							Timesheet for Jira -sovellukset (Railroad, Healthcare, Cities) sekä räätälöidyt Atlassian Forge -laajennukset vaativiin yritysympäristöihin.
						</p>
						<a href="https://marketplace.atlassian.com/search?query=i4ware" target="_blank" rel="noopener noreferrer" data-fi="Avaa Atlassian Marketplace →" data-en="Open Atlassian Marketplace →">Avaa Atlassian Marketplace &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Verkkopalvelut, WordPress &amp; Web-hotelli" data-en="Web Services, WordPress &amp; Managed Hosting">Verkkopalvelut, WordPress &amp; Web-hotelli</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Huippunopeat WordPress-sivustot, räätälöidyt teemat ja lisäosat sekä tietoturvallinen Leaseweb Amsterdam -web-hotelli (20 €/kk + ALV)."
							data-en="High-performance WordPress sites, custom themes and plugins, plus secure Leaseweb Amsterdam hosting (€20/month + VAT).">
							Huippunopeat WordPress-sivustot, räätälöidyt teemat ja lisäosat sekä tietoturvallinen Leaseweb Amsterdam -web-hotelli (20 €/kk + ALV).
						</p>
						<a href="<?php echo esc_url( $home_url . 'palvelut/wordpress-kehitys/' ); ?>" data-fi="Katso WordPress-kehitys →" data-en="View WordPress development →">Katso WordPress-kehitys &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Pelikehitys, Design &amp; Kumppanuudet" data-en="Game Development, Design &amp; Partnerships">Pelikehitys, Design &amp; Kumppanuudet</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Interaktiiviset selainpelit, pelillistetyt markkinointikokemukset, brändisuunnittelu sekä kaupalliset mainos- ja tukikumppanuudet."
							data-en="Interactive browser games, gamified marketing experiences, brand design, and commercial advertising &amp; sponsorship partnerships.">
							Interaktiiviset selainpelit, pelillistetyt markkinointikokemukset, brändisuunnittelu sekä kaupalliset mainos- ja tukikumppanuudet.
						</p>
						<a href="<?php echo esc_url( $home_url . 'yritys/yhteystiedot-ja-tiimi/' ); ?>" data-fi="Pyydä tarjous →" data-en="Request a quote →">Pyydä tarjous &rarr;</a>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 5: OBSIDIAN FOOTER (Matches Screenshot 3)
	     ====================================================================== -->
	<footer class="i4m-footer" id="i4m-footer">
		<!-- Subtle Giant Monogram Watermark in Bottom-Left -->
		<svg class="i4m-footer-watermark" viewBox="0 0 200 200" fill="#ffffff" aria-hidden="true">
			<path d="M24 176 L72 44 L104 44 L56 176 Z"/>
			<path d="M84 176 L132 44 L164 44 L116 176 Z"/>
			<path d="M144 176 L166 116 L192 176 Z"/>
		</svg>

		<div class="i4m-container">
			<div class="i4m-footer-top-row">
				<a href="<?php echo esc_url( $home_url . 'yritys/yhteystiedot-ja-tiimi/' ); ?>" class="i4m-footer-cta-link">
					<span data-fi="Toteuta visiosi" data-en="Realize your vision">Toteuta visiosi</span>
					<span class="i4m-footer-cta-arrow" aria-hidden="true">
						<svg width="38" height="22" viewBox="0 0 38 22" fill="none" stroke="currentColor" stroke-width="1.8">
							<line x1="0" y1="11" x2="35" y2="11" />
							<polyline points="26,2 36,11 26,20" />
						</svg>
					</span>
				</a>

				<a href="mailto:info@i4ware.fi?subject=Tarjouspyynt%C3%B6%20%E2%80%94%20i4ware%20Software" class="i4m-footer-contact-btn"
					data-fi="Ota yhteyttä" data-en="Contact us">
					Ota yhteyttä
				</a>
			</div>

			<p class="i4m-footer-capabilities"
				data-fi="Ohjelmistokehitys · Atlassian Marketplace (Jira) · Integraatiot ja API-alustat · Verkkopalvelut ja WordPress · Tekoälyratkaisut · Design · Pelikehitys · Web-hotellipalvelu · Ratkaisu- ja teknologiakonsultointi"
				data-en="Software Engineering · Atlassian Marketplace (Jira) · Integrations &amp; API Platforms · Web Services &amp; WordPress · AI Solutions · Design · Game Development · Managed Web Hosting · Technology Consulting">
				Ohjelmistokehitys · Atlassian Marketplace (Jira) · Integraatiot ja API-alustat · Verkkopalvelut ja WordPress · Tekoälyratkaisut · Design · Pelikehitys · Web-hotellipalvelu · Ratkaisu- ja teknologiakonsultointi
			</p>

			<div class="i4m-footer-grid">
				<div>
					<ul class="i4m-footer-nav">
						<li><a href="#i4m-services" data-fi="Palvelut" data-en="Services">Palvelut</a></li>
						<li><a href="#i4m-vision" data-fi="Yritys" data-en="Company">Yritys</a></li>
						<li><a href="#i4m-works" data-fi="Työt" data-en="Works">Työt</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'tuotteet/' ); ?>" data-fi="Tuotteet" data-en="Products">Tuotteet</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'yritys/kumppanuudet/' ); ?>" data-fi="Kumppanuudet" data-en="Partnerships">Kumppanuudet</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'yritys/asiakkaat/' ); ?>" data-fi="Asiakkaat" data-en="Customers">Asiakkaat</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'yritys/blogi/' ); ?>" data-fi="Blogi" data-en="Blog">Blogi</a></li>
						<li><a href="<?php echo esc_url( $home_url . 'yritys/yhteystiedot-ja-tiimi/' ); ?>" data-fi="Yhteys" data-en="Contact">Yhteys</a></li>
						<li>
							<button type="button" class="i4m-lang-toggle-trigger" data-fi="In English" data-en="Suomeksi">
								<?php echo ( 'en' === $lang ) ? 'Suomeksi' : 'In English'; ?>
							</button>
						</li>
					</ul>
				</div>

				<div class="i4m-footer-locations">
					<div class="i4m-location-item">
						<h4>Hämeenlinna</h4>
						<p>Kasarmikatu 15<br/>13100 Hämeenlinna</p>
					</div>
					<div class="i4m-location-item">
						<h4>Tampere</h4>
						<p>i4ware Software<br/>Y-tunnus 2739594-6</p>
					</div>
					<div class="i4m-location-item">
						<h4 data-fi="Yhteystiedot" data-en="Direct Contact">Yhteystiedot</h4>
						<p><a href="mailto:info@i4ware.fi">info@i4ware.fi</a><br/><a href="tel:+358408200691">+358 40 820 0691</a></p>
					</div>
					<div class="i4m-location-item">
						<h4>Amsterdam</h4>
						<p>Leaseweb Data Center<br/><span data-fi="Alankomaat (Web-hotelli)" data-en="Netherlands (Web Hosting)">Alankomaat (Web-hotelli)</span></p>
					</div>
					<div class="i4m-location-item">
						<h4>Atlassian Marketplace</h4>
						<p><a href="https://marketplace.atlassian.com/search?query=i4ware" target="_blank" rel="noopener noreferrer">Railroad · Healthcare · Cities</a></p>
					</div>
					<div class="i4m-location-item">
						<h4 data-fi="Maksut &amp; Tuki" data-en="Payments &amp; Support">Maksut &amp; Tuki</h4>
						<p><a href="<?php echo esc_url( $home_url . '#paypal-advertising' ); ?>">Stripe · Google Pay · PayPal</a></p>
					</div>
				</div>
			</div>
		</div>
	</footer>
</main>

<script src="<?php echo esc_url( $theme_uri . '/assets/js/media-layout.js?ver=' . $ver ); ?>" defer></script>
<?php wp_footer(); ?>
</body>
</html>
