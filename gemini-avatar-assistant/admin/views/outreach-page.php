<?php
/**
 * Admin Dashboard: Google Gemini AI Pro Industry Search & Tailored B2B Outreach
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_key         = Gemini_Avatar_Settings::has_openai_api_key();
$key_source      = Gemini_Avatar_Settings::get_openai_api_key_source();
$openai_model    = Gemini_Avatar_Settings::get_active_openai_model();
$fish_voice      = Gemini_Avatar_Settings::get( 'fish_voice_preset', 'darth_vader' );
$fish_voice_name = ( 'emperor_palpatine' === $fish_voice )
	? 'Emperor Palpatine'
	: ( ( 'mark_cash_emperor_hamliton' === $fish_voice ) ? 'MARK Cash Emperor HAMLITON' : 'Darth Vader' );
$stats           = Gemini_Avatar_Outreach_DB::get_stats();
$smtp_cfg        = Gemini_Avatar_Settings::get_outreach_smtp_config();
$smtp_active     = ! empty( $smtp_cfg['enabled'] ) && ! empty( $smtp_cfg['host'] );
$settings_url    = admin_url( 'options-general.php?page=gemini-avatar-assistant#tab-outreach' );

$industry_presets = array(
	'Ohjelmistokehitys & IT',
	'Rakennusala',
	'Terveydenhuolto & Hyvinvointi',
	'Rautatie & Logistiikka',
	'Verkkokauppa',
	'Peliala & Viihde',
	'Teollisuus & Valmistus',
	'Kuntasektori & Julkishallinto',
	'Konsultointi & Tilitoimistot',
);
?>

<div class="wrap gemini-avatar-admin-wrap gemini-outreach-wrap">
	<!-- HEADER -->
	<div class="gemini-admin-header">
		<div class="gemini-admin-header-title">
			<span class="dashicons dashicons-megaphone"></span>
			<div>
				<h1>OpenAI – Yrityshaku &amp; Räätälöity B2B-markkinointi</h1>
				<p class="description">Hae yrityksiä toimialoittain OpenAI Web Search -haulla, luo yrityksen myynnin mukaan räätälöidyt sähköpostit (Info / Toimitusjohtaja / Teknologiajohtaja) ja kytke mukaan henkilökohtainen hash-linkki Fish Audio -puhuvalla AI-avustajalla (Darth Vader / Emperor Palpatine: Tuotteet, Palvelut, Pelit, Lahjoitus &amp; Tukimaksut).</p>
			</div>
		</div>
		<div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
			<div class="gemini-admin-status-pill <?php echo $has_key ? 'status-active' : 'status-missing'; ?>">
				<span class="status-dot"></span>
				<span>OpenAI: <strong><?php echo esc_html( $openai_model ); ?></strong> (<?php echo esc_html( $key_source ); ?>) • 🐟 Ääni: <strong><?php echo esc_html( $fish_voice_name ); ?></strong></span>
			</div>
			<div class="gemini-admin-status-pill <?php echo $smtp_active ? 'status-active' : ''; ?>" title="Tarjoussähköpostien SMTP-tila">
				<span class="status-dot"></span>
				<span>
					<?php if ( $smtp_active ) : ?>
						SMTP: <strong><?php echo esc_html( $smtp_cfg['host'] . ':' . $smtp_cfg['port'] ); ?></strong> (<?php echo esc_html( strtoupper( $smtp_cfg['encryption'] ) ); ?>)
					<?php else : ?>
						SMTP: <strong>wp_mail (oletus)</strong>
					<?php endif; ?>
				</span>
			</div>
			<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-secondary">
				<span class="dashicons dashicons-admin-generic" style="margin-top:3px;"></span> SMTP, Asetukset &amp; Tarjonta
			</a>
		</div>
	</div>

	<?php if ( ! $has_key ) : ?>
		<div class="notice notice-error">
			<p><strong>OpenAI API -avain puuttuu!</strong> Lisää <code>define('OPENAI_API_KEY', 'sk-...');</code> <code>wp-config.php</code> -tiedostoon tai <a href="<?php echo esc_url( $settings_url ); ?>">B2B Markkinointi -asetuksiin</a> ennen yrityshaun käyttöä.</p>
		</div>
	<?php endif; ?>

	<!-- KPI STATS BAR -->
	<div class="outreach-kpi-grid">
		<div class="outreach-kpi-card">
			<span class="kpi-num" id="kpi-total"><?php echo esc_html( $stats['total'] ); ?></span>
			<span class="kpi-label">Yrityksiä listalla</span>
		</div>
		<div class="outreach-kpi-card kpi-blue">
			<span class="kpi-num" id="kpi-ready"><?php echo esc_html( $stats['ready_count'] ); ?></span>
			<span class="kpi-label">Valmiita tarjouksia</span>
		</div>
		<div class="outreach-kpi-card kpi-green">
			<span class="kpi-num" id="kpi-sent"><?php echo esc_html( $stats['sent_count'] ); ?></span>
			<span class="kpi-label">Lähetettyjä viestejä</span>
		</div>
		<div class="outreach-kpi-card kpi-purple">
			<span class="kpi-num" id="kpi-clicks"><?php echo esc_html( $stats['total_clicks'] ); ?></span>
			<span class="kpi-label">Hash-linkin avauksia</span>
		</div>
		<div class="outreach-kpi-card kpi-amber">
			<span class="kpi-num" id="kpi-chats"><?php echo esc_html( $stats['total_chats'] ); ?></span>
			<span class="kpi-label">AI-avustajakeskusteluja</span>
		</div>
	</div>

	<!-- SECTION 1: OPENAI WEB SEARCH YRITYSTOIMIALOITTAIN -->
	<div class="gemini-card outreach-search-card">
		<h2>1. OpenAI Web Search – Yrityshaku toimialoittain</h2>
		<p class="description" style="margin-bottom:14px;">
			OpenAI suorittaa reaaliaikaisen <strong>Web Search</strong> -verkkohaun, selvittää yritysten kuvaukset ja mitä ne myyvät, sekä etsii julkiset <code>info@</code>-, Toimitusjohtaja (CEO)- ja Teknologiajohtaja (CTO) -yhteystiedot.
		</p>

		<!-- Quick Industry Presets -->
		<div class="outreach-preset-chips">
			<span class="preset-label">Pikavalinnat:</span>
			<?php foreach ( $industry_presets as $preset ) : ?>
				<button type="button" class="outreach-preset-chip" data-industry="<?php echo esc_attr( $preset ); ?>">
					<?php echo esc_html( $preset ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<form id="outreach-search-form" class="outreach-form-grid">
			<div class="outreach-field">
				<label for="search-industry">Yritystoimiala *</label>
				<input type="text" id="search-industry" required placeholder="esim. Rakennusala, Ohjelmistokehitys, Terveydenhuolto" />
			</div>
			<div class="outreach-field">
				<label for="search-region">Alue / Maa</label>
				<input type="text" id="search-region" value="Suomi" placeholder="esim. Suomi, Tampere, Helsinki, Eurooppa" />
			</div>
			<div class="outreach-field">
				<label for="search-keywords">Lisähakusanat (valinnainen)</label>
				<input type="text" id="search-keywords" placeholder="esim. pk-yritys, SaaS, B2B, Jira, verkkokauppa" />
			</div>
			<div class="outreach-field outreach-field-sm">
				<label for="search-count">Yritysten määrä</label>
				<select id="search-count">
					<option value="3">3 yritystä</option>
					<option value="5" selected>5 yritystä</option>
					<option value="8">8 yritystä</option>
					<option value="10">10 yritystä</option>
					<option value="15">15 yritystä</option>
				</select>
			</div>
			<div class="outreach-field">
				<label for="search-target-role">Ensisijainen vastaanottaja</label>
				<select id="search-target-role">
					<option value="auto" selected>Automaattinen (Toimitusjohtaja → Teknologiajohtaja → Info)</option>
					<option value="info">Info-sähköposti (info@ / yleinen)</option>
					<option value="ceo">Toimitusjohtaja (CEO)</option>
					<option value="cto">Teknologiajohtaja (CTO / IT-johtaja)</option>
				</select>
			</div>
			<div class="outreach-field outreach-field-sm">
				<label for="search-language">Viestin &amp; AI:n kieli</label>
				<select id="search-language">
					<option value="fi" selected>Suomi (FI)</option>
					<option value="en">English (EN)</option>
					<option value="ar">العربية (AR)</option>
				</select>
			</div>

			<div class="outreach-field outreach-field-full">
				<label>AI-avustajan &amp; tarjouksen painotusalueet:</label>
				<div class="outreach-checkbox-row">
					<label class="outreach-cat-check">
						<input type="checkbox" name="search_categories[]" value="tuotteet" checked />
						<span>📦 <strong>Tuotteet</strong> (Timesheet for Jira, i4ware SDK, AI Assistant, Laskutuspilvi)</span>
					</label>
					<label class="outreach-cat-check">
						<input type="checkbox" name="search_categories[]" value="palvelut" checked />
						<span>🛠️ <strong>Palvelut</strong> (Ohjelmisto- &amp; WordPress-kehitys, Web-hotelli, Mainospaikat)</span>
					</label>
					<label class="outreach-cat-check">
						<input type="checkbox" name="search_categories[]" value="pelit" checked />
						<span>🎮 <strong>Pelit</strong> (Pelikehitys, selainpelit &amp; pelillistäminen)</span>
					</label>
					<label class="outreach-cat-check">
						<input type="checkbox" name="search_categories[]" value="lahjoitus" checked />
						<span>💙 <strong>Lahjoitus &amp; Tukimaksut</strong> (Stripe, Google Pay, PayPal)</span>
					</label>
					<label class="outreach-cat-check">
						<input type="checkbox" name="search_categories[]" value="affiliate" checked />
						<span>🤝 <strong>Affiliate-kumppanit</strong> (Weave, Apollo.io, MRPeasy, Deel, Runpod, Eleven Labs ym.)</span>
					</label>
				</div>
			</div>

			<div class="outreach-field outreach-field-full outreach-actions-bar">
				<button type="submit" id="btn-run-industry-search" class="button button-primary button-hero" <?php disabled( ! $has_key ); ?>>
					<span class="dashicons dashicons-search" style="margin-top:8px;"></span> Hae yrityksiä OpenAI Web Searchilla
				</button>
				<span class="spinner" id="search-spinner"></span>
				<button type="button" id="btn-toggle-itewiki-search" class="button button-secondary">
					<span class="dashicons dashicons-networking" style="margin-top:3px;"></span> Hae Ite wikistä (itewiki.fi/yritykset)
				</button>
				<button type="button" id="btn-toggle-tampere-ai-search" class="button button-secondary">
					<span class="dashicons dashicons-groups" style="margin-top:3px;"></span> Hae Tampere.AI -jäsenet (tampere.ai)
				</button>
				<button type="button" id="btn-toggle-tampere-games-search" class="button button-secondary">
					<span class="dashicons dashicons-games" style="margin-top:3px;"></span> Hae peliyhtiöt (tampere.games)
				</button>
				<button type="button" id="btn-toggle-single-research" class="button button-secondary">
					<span class="dashicons dashicons-building" style="margin-top:3px;"></span> Tutki yksittäinen yritys / URL
				</button>
				<button type="button" id="btn-toggle-manual-add" class="button button-secondary">
					<span class="dashicons dashicons-plus-alt2" style="margin-top:3px;"></span> Lisää yritys käsin
				</button>
			</div>
		</form>

		<div id="search-result-banner" class="gemini-test-result"></div>
		<div id="search-grounding-sources" class="outreach-sources-box" style="display:none;"></div>

		<!-- Secondary Collapsible: Ite wiki (itewiki.fi/yritykset) Search -->
		<div id="itewiki-search-box" class="outreach-subpanel" style="display:none;">
			<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
				<h3 style="margin:0;">Hae suomalaisia IT- ja digiyrityksiä Ite wikistä</h3>
				<a href="https://www.itewiki.fi/yritykset" target="_blank" rel="noopener noreferrer" class="button button-small">↗ Avaa itewiki.fi/yritykset</a>
			</div>
			<p class="description" style="margin-bottom:10px;">
				Hakee yrityksiä suoraan <code>https://www.itewiki.fi/yritykset</code> -hakemistosta, ohittaa jo listalla olevat yritykset ja hakee automaattisesti jokaisen yrityksen verkkosivulta <code>info@</code>-, TJ- ja CTO-yhteystiedot.
			</p>
			<div class="outreach-preset-chips" style="margin-bottom:12px;">
				<span class="preset-label">Ite wiki -osaamisalueet:</span>
				<?php
				$itewiki_presets = array( 'Ohjelmistokehitys', 'WordPress', 'Tekoäly ja AI', 'Pilvipalvelut', 'Verkkokauppa', 'ERP ja integraatiot', 'Kyberturvallisuus', 'Atlassian ja Jira' );
				foreach ( $itewiki_presets as $iw_preset ) :
				?>
					<button type="button" class="outreach-itewiki-chip outreach-preset-chip" data-query="<?php echo esc_attr( $iw_preset ); ?>">
						<?php echo esc_html( $iw_preset ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="outreach-form-grid">
				<div class="outreach-field">
					<label for="itewiki-query">Osaamisalue / hakusana (valinnainen)</label>
					<input type="text" id="itewiki-query" placeholder="esim. WordPress, Ohjelmistokehitys, Tekoäly, SaaS (tyhjä = kaikki IT-yritykset)" />
				</div>
				<div class="outreach-field">
					<label for="itewiki-city">Kaupunki (valinnainen)</label>
					<input type="text" id="itewiki-city" placeholder="esim. Helsinki, Tampere, Turku, Oulu, Hämeenlinna" />
				</div>
				<div class="outreach-field outreach-field-sm">
					<label for="itewiki-count">Yritysten määrä</label>
					<select id="itewiki-count">
						<option value="3">3 yritystä</option>
						<option value="5" selected>5 yritystä</option>
						<option value="8">8 yritystä</option>
						<option value="10">10 yritystä</option>
						<option value="15">15 yritystä</option>
					</select>
				</div>
				<div class="outreach-field outreach-field-sm">
					<label for="itewiki-page">Hakusivu / erä</label>
					<input type="number" id="itewiki-page" value="1" min="1" max="20" />
				</div>
				<div class="outreach-field outreach-field-full" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
					<button type="button" id="btn-run-itewiki-search" class="button button-primary" <?php disabled( ! $has_key ); ?>>
						🔍 Hae yritykset Ite wikistä (itewiki.fi/yritykset)
					</button>
					<span class="spinner" id="itewiki-spinner"></span>
				</div>
			</div>
		</div>

		<!-- Secondary Collapsible: Tampere.AI Ecosystem Members Search -->
		<div id="tampere-ai-search-box" class="outreach-subpanel" style="display:none;">
			<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
				<h3 style="margin:0;">Hae yrityksiä Tampere.AI -ekosysteemistä</h3>
				<a href="https://tampere.ai/fi/ekosysteemin-jasenet/" target="_blank" rel="noopener noreferrer" class="button button-small">↗ Avaa tampere.ai/fi/ekosysteemin-jasenet/</a>
			</div>
			<p class="description" style="margin-bottom:10px;">
				Hakee tekoäly- ja teknologiayrityksiä sivulta <code>https://tampere.ai/fi/ekosysteemin-jasenet/</code> (yli 130 ekosysteemin jäsentä), ohittaa jo listalla olevat yritykset ja etsii automaattisesti <code>info@</code>-, TJ- ja CTO-yhteystiedot.
			</p>
			<div class="outreach-preset-chips" style="margin-bottom:12px;">
				<span class="preset-label">Tampere.AI -painotukset:</span>
				<?php
				$tai_presets = array( 'Tekoäly ja koneoppiminen', 'Ohjelmistokehitys ja SaaS', 'Konenäkö ja robotiikka', 'Terveysteknologia', 'Teollisuus ja IoT', 'Data ja analytiikka', 'Pilvipalvelut' );
				foreach ( $tai_presets as $tai_preset ) :
				?>
					<button type="button" class="outreach-tampere-ai-chip outreach-preset-chip" data-query="<?php echo esc_attr( $tai_preset ); ?>">
						<?php echo esc_html( $tai_preset ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="outreach-form-grid">
				<div class="outreach-field">
					<label for="tampere-ai-query">Hakusana / teema (valinnainen)</label>
					<input type="text" id="tampere-ai-query" placeholder="esim. tekoäly, SaaS, konenäkö, terveys (tyhjä = kaikki jäsenyritykset)" />
				</div>
				<div class="outreach-field outreach-field-sm">
					<label for="tampere-ai-count">Yritysten määrä</label>
					<select id="tampere-ai-count">
						<option value="3">3 yritystä</option>
						<option value="5" selected>5 yritystä</option>
						<option value="8">8 yritystä</option>
						<option value="10">10 yritystä</option>
						<option value="15">15 yritystä</option>
					</select>
				</div>
				<div class="outreach-field outreach-field-sm">
					<label for="tampere-ai-page">Hakuerä / sivu</label>
					<input type="number" id="tampere-ai-page" value="1" min="1" max="30" />
				</div>
				<div class="outreach-field outreach-field-full" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
					<button type="button" id="btn-run-tampere-ai-search" class="button button-primary" <?php disabled( ! $has_key ); ?>>
						🤖 Hae jäsenyritykset Tampere.AI:sta
					</button>
					<span class="spinner" id="tampere-ai-spinner"></span>
				</div>
			</div>
		</div>

		<!-- Secondary Collapsible: Tampere.Games Studio Search -->
		<div id="tampere-games-search-box" class="outreach-subpanel" style="display:none;">
			<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
				<h3 style="margin:0;">Hae peliyhtiöitä Tampere Game Hubista (tampere.games)</h3>
				<a href="https://tampere.games/" target="_blank" rel="noopener noreferrer" class="button button-small">↗ Avaa tampere.games</a>
			</div>
			<p class="description" style="margin-bottom:10px;">
				Hakee tamperelaisia pelistudioita sivustolta <code>https://tampere.games</code> (esim. 10tons, Colossal Order, Dreamloop Games, Iceflake Studios ym.), ohittaa jo listalla olevat studiot ja hakee automaattisesti <code>info@</code>-, TJ/CEO- ja CTO-yhteystiedot.
			</p>
			<div class="outreach-preset-chips" style="margin-bottom:12px;">
				<span class="preset-label">Pelialan rajaukset:</span>
				<?php
				$tg_presets = array( 'Indie-pelistudiot', 'PC- ja konsolipelit', 'Mobiilipelit', 'VR / AR ja 3D-pelit', 'Co-development ja alihankinta', 'Selain- ja HTML5-pelit' );
				foreach ( $tg_presets as $tg_preset ) :
				?>
					<button type="button" class="outreach-tampere-games-chip outreach-preset-chip" data-query="<?php echo esc_attr( $tg_preset ); ?>">
						<?php echo esc_html( $tg_preset ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="outreach-form-grid">
				<div class="outreach-field">
					<label for="tampere-games-query">Hakusana / genre / alusta (valinnainen)</label>
					<input type="text" id="tampere-games-query" placeholder="esim. indie, PC, mobiili, Unity, Unreal (tyhjä = kaikki peliyhtiöt)" />
				</div>
				<div class="outreach-field outreach-field-sm">
					<label for="tampere-games-count">Peliyhtiöiden määrä</label>
					<select id="tampere-games-count">
						<option value="3">3 peliyhtiötä</option>
						<option value="5" selected>5 peliyhtiötä</option>
						<option value="8">8 peliyhtiötä</option>
						<option value="10">10 peliyhtiötä</option>
						<option value="15">15 peliyhtiötä</option>
					</select>
				</div>
				<div class="outreach-field outreach-field-sm">
					<label for="tampere-games-page">Hakuerä / sivu</label>
					<input type="number" id="tampere-games-page" value="1" min="1" max="20" />
				</div>
				<div class="outreach-field outreach-field-full" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
					<button type="button" id="btn-run-tampere-games-search" class="button button-primary" <?php disabled( ! $has_key ); ?>>
						🎮 Hae peliyhtiöt sivustolta tampere.games
					</button>
					<span class="spinner" id="tampere-games-spinner"></span>
				</div>
			</div>
		</div>

		<!-- Secondary Collapsible: Research single company -->
		<div id="single-research-box" class="outreach-subpanel" style="display:none;">
			<h3>Tutki yksittäinen yritys verkkohaulla (OpenAI)</h3>
			<div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
				<input type="text" id="single-company-query" class="regular-text" style="min-width:340px;" placeholder="Yrityksen nimi tai verkkosivu, esim. Konecranes tai https://yritys.fi" />
				<button type="button" id="btn-run-single-research" class="button button-primary" <?php disabled( ! $has_key ); ?>>Tutki &amp; Lisää listalle</button>
				<span class="spinner" id="single-research-spinner"></span>
			</div>
		</div>

		<!-- Secondary Collapsible: Manual Add -->
		<div id="manual-add-box" class="outreach-subpanel" style="display:none;">
			<h3>Lisää kohdeyritys käsin</h3>
			<div class="outreach-form-grid">
				<div class="outreach-field">
					<label>Yrityksen nimi *</label>
					<input type="text" id="manual-company-name" placeholder="Esimerkki Oy" />
				</div>
				<div class="outreach-field">
					<label>Toimiala</label>
					<input type="text" id="manual-industry" placeholder="Esim. Ohjelmistokehitys" />
				</div>
				<div class="outreach-field">
					<label>Verkkosivusto</label>
					<input type="url" id="manual-website" placeholder="https://yritys.fi" />
				</div>
				<div class="outreach-field">
					<label>Vastaanottajan rooli</label>
					<select id="manual-role">
						<option value="info">Info-sähköposti</option>
						<option value="ceo">Toimitusjohtaja (CEO)</option>
						<option value="cto">Teknologiajohtaja (CTO)</option>
					</select>
				</div>
				<div class="outreach-field">
					<label>Vastaanottajan nimi (valinnainen)</label>
					<input type="text" id="manual-recipient-name" placeholder="Esim. Maija Virtanen" />
				</div>
				<div class="outreach-field">
					<label>Sähköpostiosoite *</label>
					<input type="email" id="manual-recipient-email" placeholder="info@yritys.fi" />
				</div>
				<div class="outreach-field outreach-field-full">
					<label>Yrityksen kuvaus</label>
					<textarea id="manual-description" rows="2" placeholder="Lyhyt kuvaus yrityksen toiminnasta..."></textarea>
				</div>
				<div class="outreach-field outreach-field-full">
					<label>Mitä yritys myy / tarjoaa *</label>
					<textarea id="manual-what-they-sell" rows="2" placeholder="Kuvaa yrityksen tuotteet ja palvelut, jotta Gemini räätälöi viestin tarkasti..."></textarea>
				</div>
				<div class="outreach-field outreach-field-full">
					<button type="button" id="btn-save-manual" class="button button-primary">Tallenna yritys listalle</button>
					<span class="spinner" id="manual-spinner"></span>
				</div>
			</div>
		</div>
	</div>

	<!-- SECTION 2: SAVED COMPANIES, TAILORED EMAILS & HASH OFFER LINKS -->
	<div class="gemini-card">
		<div class="outreach-table-toolbar">
			<div>
				<h2 style="margin:0; border:none; padding:0;">2. Yritykset, Räätälöidyt Markkinointiviestit &amp; Hash-linkit</h2>
				<p class="description" style="margin:4px 0 0;">Luo jokaiselle yritykselle oma räätälöity sähköposti ja AI-avustajatarjous, esikatsele hash-linkkiä ja lähetä sähköposti suoraan.</p>
			</div>
			<div class="outreach-filters">
				<input type="search" id="filter-search" placeholder="Hae yritystä, toimialaa, sähköpostia..." />
				<select id="filter-status">
					<option value="all">Kaikki tilat</option>
					<option value="new">Uusi (ei viestiä)</option>
					<option value="ready">Valmis lähetettäväksi</option>
					<option value="sent">Lähetetty</option>
					<option value="clicked">Avattu (klikkaus)</option>
					<option value="failed">Lähetysvirhe</option>
				</select>
				<button type="button" id="btn-refresh-list" class="button">Päivitä</button>
			</div>
		</div>

		<!-- Bulk Actions Bar -->
		<div class="outreach-bulk-bar">
			<span id="bulk-selected-count">0 valittu</span>
			<button type="button" id="btn-bulk-enrich" class="button button-secondary" disabled>
				🔎 Hae yhteystiedot (Info / TJ / CTO) valituille
			</button>
			<button type="button" id="btn-bulk-generate" class="button button-secondary" disabled>
				✨ Luo räätälöidyt viestit &amp; AI-tarjoukset valituille
			</button>
			<button type="button" id="btn-bulk-send" class="button button-primary" disabled>
				📧 Lähetä valitut sähköpostit
			</button>
			<span class="spinner" id="bulk-spinner"></span>
			<span id="bulk-progress-text" class="outreach-bulk-progress"></span>
		</div>

		<div id="outreach-global-notice" class="gemini-test-result" style="margin-bottom:14px;"></div>

		<div class="outreach-table-scroll">
			<table class="wp-list-table widefat fixed striped outreach-table">
				<thead>
					<tr>
						<th style="width:32px;"><input type="checkbox" id="outreach-select-all" /></th>
						<th style="width:24%;">Yritys &amp; Mitä myy</th>
						<th style="width:20%;">Vastaanottaja (Info / TJ / CTO)</th>
						<th style="width:21%;">Hash-osoite &amp; AI-avustaja</th>
						<th style="width:13%;">Tila &amp; Analytiikka</th>
						<th style="width:22%;">Toiminnot</th>
					</tr>
				</thead>
				<tbody id="outreach-table-body">
					<tr>
						<td colspan="6" style="text-align:center; padding:24px;">Ladataan yrityksiä...</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>

<!-- PREVIEW & EDIT MODAL -->
<div id="gemini-outreach-modal" class="outreach-modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="outreach-modal-title">
	<div class="outreach-modal-backdrop"></div>
	<div class="outreach-modal-dialog">
		<div class="outreach-modal-header">
			<div>
				<h2 id="outreach-modal-title" style="margin:0;">Muokkaa &amp; Esikatsele räätälöityä tarjousta</h2>
				<div id="modal-hash-url-display" class="modal-hash-url"></div>
			</div>
			<button type="button" class="outreach-modal-close" id="btn-close-modal" aria-label="Sulje">&times;</button>
		</div>

		<div class="outreach-modal-body">
			<input type="hidden" id="modal-offer-id" value="" />

			<div class="outreach-modal-grid">
				<!-- Left Column: Company & Recipient -->
				<div class="outreach-modal-col">
					<h3>Yritys &amp; Vastaanottaja</h3>
					<div class="outreach-field">
						<label>Yrityksen nimi</label>
						<input type="text" id="modal-company-name" />
					</div>
					<div class="outreach-field">
						<label>Toimiala</label>
						<input type="text" id="modal-industry" />
					</div>
					<div class="outreach-field">
						<label>Verkkosivusto</label>
						<input type="url" id="modal-website" />
					</div>
					<div class="outreach-field">
						<label>Yrityksen kuvaus</label>
						<textarea id="modal-description" rows="3"></textarea>
					</div>
					<div class="outreach-field">
						<label>Mitä yritys myy / tarjoaa</label>
						<textarea id="modal-what-they-sell" rows="3"></textarea>
					</div>

					<div class="outreach-quick-contacts" id="modal-quick-contacts" style="display:none;"></div>

					<div class="outreach-field-row">
						<div class="outreach-field" style="flex:1;">
							<label>Kohderooli</label>
							<select id="modal-recipient-role">
								<option value="info">Info-sähköposti</option>
								<option value="ceo">Toimitusjohtaja (CEO)</option>
								<option value="cto">Teknologiajohtaja (CTO)</option>
							</select>
						</div>
						<div class="outreach-field" style="flex:1;">
							<label>Kieli</label>
							<select id="modal-language">
								<option value="fi">Suomi (FI)</option>
								<option value="en">English (EN)</option>
								<option value="ar">العربية (AR)</option>
							</select>
						</div>
					</div>
					<div class="outreach-field">
						<label>Vastaanottajan nimi</label>
						<input type="text" id="modal-recipient-name" placeholder="Esim. Toimitusjohtaja / Nimi" />
					</div>
					<div class="outreach-field">
						<label>Vastaanottajan sähköpostiosoite *</label>
						<input type="email" id="modal-recipient-email" placeholder="info@yritys.fi" />
					</div>
					<div class="outreach-field">
						<label>Tarjouskategoriat</label>
						<div class="outreach-checkbox-row compact">
							<label><input type="checkbox" name="modal_categories[]" value="tuotteet" /> Tuotteet</label>
							<label><input type="checkbox" name="modal_categories[]" value="palvelut" /> Palvelut</label>
							<label><input type="checkbox" name="modal_categories[]" value="pelit" /> Pelit</label>
							<label><input type="checkbox" name="modal_categories[]" value="lahjoitus" /> Lahjoitus &amp; Tukimaksut</label>
							<label><input type="checkbox" name="modal_categories[]" value="affiliate" /> Affiliate-kumppanit</label>
						</div>
					</div>
				</div>

				<!-- Right Column: Email & AI Assistant Profile -->
				<div class="outreach-modal-col">
					<h3>Räätälöity Sähköpostiviesti</h3>
					<div class="outreach-field">
						<label>Sähköpostin otsikko (Subject)</label>
						<input type="text" id="modal-email-subject" placeholder="Klikkaa 'Generoi OpenAI:lla' tai kirjoita otsikko" />
					</div>
					<div class="outreach-field">
						<label>Sähköpostiviestin sisältö (sis. hash-linkin)</label>
						<textarea id="modal-email-body" rows="8"></textarea>
					</div>

					<h3 style="margin-top:16px;">Räätälöity AI-avustaja (Gemini Avatar Assistant)</h3>
					<div class="outreach-field">
						<label>AI-avustajan tervetuloviesti hash-linkin avaajalle</label>
						<textarea id="modal-ai-greeting" rows="3"></textarea>
					</div>
					<div class="outreach-field">
						<label>AI-avustajan sisäinen tarjousprofiili (Tuotteet, Palvelut, Pelit, Lahjoitus/Tukimaksut)</label>
						<textarea id="modal-ai-pitch" rows="4"></textarea>
					</div>
					<div class="outreach-field">
						<label>AI-avustajan pikakysymykset (1 per rivi, max 4)</label>
						<textarea id="modal-ai-starters" rows="4"></textarea>
					</div>
				</div>
			</div>

			<div id="modal-status-msg" class="gemini-test-result" style="margin-top:12px;"></div>
		</div>

		<div class="outreach-modal-footer">
			<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
				<button type="button" id="btn-modal-save" class="button button-secondary">💾 Tallenna muutokset</button>
				<button type="button" id="btn-modal-enrich" class="button button-secondary">🔎 Hae Info / TJ / CTO</button>
				<button type="button" id="btn-modal-regenerate" class="button button-secondary">✨ Generoi viesti &amp; AI-tarjous OpenAI:lla</button>
				<a href="#" target="_blank" rel="noopener" id="btn-modal-preview-ai" class="button">🤖 Testaa AI-avustajaa (#offer=...)</a>
			</div>
			<div style="display:flex; gap:8px; align-items:center;">
				<span class="spinner" id="modal-spinner"></span>
				<button type="button" id="btn-modal-send" class="button button-primary">📧 Lähetä sähköposti nyt</button>
			</div>
		</div>
	</div>
</div>
