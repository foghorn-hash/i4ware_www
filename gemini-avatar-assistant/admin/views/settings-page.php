<?php
/**
 * Settings Page Template
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings          = Gemini_Avatar_Settings::get_all();
$has_key           = Gemini_Avatar_Settings::has_api_key();
$key_source        = Gemini_Avatar_Settings::get_api_key_source();
$has_openai_key    = Gemini_Avatar_Settings::has_openai_api_key();
$openai_key_source = Gemini_Avatar_Settings::get_openai_api_key_source();
$has_fish_key      = Gemini_Avatar_Settings::has_fish_audio_api_key();
$fish_key_source   = Gemini_Avatar_Settings::get_fish_audio_api_key_source();
$text_models       = Gemini_Avatar_Settings::get_text_models();
$openai_chat_models = Gemini_Avatar_Settings::get_openai_chat_models();
$openai_models     = Gemini_Avatar_Settings::get_openai_models();
$fish_models       = Gemini_Avatar_Settings::get_fish_audio_models();
$fish_voices       = Gemini_Avatar_Settings::get_fish_voice_options();
$tts_models        = Gemini_Avatar_Settings::get_tts_models();
$tts_voices        = Gemini_Avatar_Settings::get_tts_voices();
$index_stats       = Gemini_Avatar_Knowledge_Base::get_stats();

$all_post_types = array(
	'page' => 'Sivut ja näiden alisivut (page)',
	'post' => 'Blogi (post)',
);

$included_types = ! empty( $settings['included_post_types'] ) ? (array) $settings['included_post_types'] : array();
?>

<div class="wrap gemini-avatar-admin-wrap">
	<div class="gemini-admin-header">
		<div class="gemini-admin-header-title">
			<span class="dashicons dashicons-format-chat"></span>
			<div>
				<h1>Gemini AI -puhuva avatar ja avustaja</h1>
				<p class="description">Hallitse verkkosivuston tekoälyavustajaa, puhesynteesiä, tietopohjaa ja ulkoasua.</p>
			</div>
		</div>
		<div class="gemini-admin-status-pill <?php echo $has_key ? 'status-active' : 'status-missing'; ?>">
			<span class="status-dot"></span>
			<span>API-avain: <?php echo esc_html( $key_source ); ?></span>
		</div>
	</div>

	<?php settings_errors(); ?>

	<div class="gemini-admin-container">
		<form method="post" action="options.php" id="gemini-avatar-settings-form">
			<?php
			settings_fields( 'gemini_avatar_settings_group' );
			?>

			<!-- TABS NAVIGATION -->
			<nav class="nav-tab-wrapper gemini-tab-nav" aria-label="Asetussivut">
				<a href="#tab-api" class="nav-tab nav-tab-active" data-tab="tab-api">API & Mallit</a>
				<a href="#tab-persona" class="nav-tab" data-tab="tab-persona">Avustajan identiteetti & Ulkoasu</a>
				<a href="#tab-knowledge" class="nav-tab" data-tab="tab-knowledge">Tietopohja & Sisältö</a>
				<a href="#tab-limits" class="nav-tab" data-tab="tab-limits">Käyttörajat & Tietosuoja</a>
				<a href="#tab-features" class="nav-tab" data-tab="tab-features">Toiminnot</a>
				<a href="#tab-outreach" class="nav-tab" data-tab="tab-outreach">B2B Markkinointi & Tarjoukset</a>
			</nav>

			<!-- TAB 1: API & MALLIT -->
			<div id="tab-api" class="gemini-tab-content active">
				<div class="gemini-card">
					<h2>Google Gemini API -yhteys</h2>
					<p class="description">API-avain luetaan ensisijaisesti <code>wp-config.php</code> -vakiosta (<code>GOOGLE_AI_API_KEY</code> tai <code>GEMINI_API_KEY</code>) tai ympäristömuuttujasta turvallisuussyistä.</p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_chat_provider">Keskustelun AI-palvelu</label></th>
							<td>
								<select id="gemini_chat_provider" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[chat_provider]">
									<option value="auto" <?php selected( $settings['chat_provider'] ?? 'auto', 'auto' ); ?>>Automaattinen (OpenAI ensisijainen, Gemini varalla – suositus)</option>
									<option value="openai" <?php selected( $settings['chat_provider'] ?? 'auto', 'openai' ); ?>>Vain OpenAI (GPT-4o-mini / GPT-4.1)</option>
									<option value="gemini" <?php selected( $settings['chat_provider'] ?? 'auto', 'gemini' ); ?>>Google Gemini (+ automaattinen mallivara &amp; OpenAI-varajärjestelmä)</option>
								</select>
								<p class="description">Estää Google Geminin 503 <em>"high demand"</em> -ruuhkavirheet vaihtamalla automaattisesti OpenAI:hin tai varamalliin.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_openai_chat_model">OpenAI Chat -malli</label></th>
							<td>
								<select id="gemini_openai_chat_model" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[openai_chat_model]">
									<?php foreach ( $openai_chat_models as $ocm_id => $ocm_label ) : ?>
										<option value="<?php echo esc_attr( $ocm_id ); ?>" <?php selected( $settings['openai_chat_model'] ?? 'gpt-4o-mini', $ocm_id ); ?>>
											<?php echo esc_html( $ocm_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Käyttää samaa OpenAI API -avainta kuin B2B-yrityshaku (<code>OPENAI_API_KEY</code>).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_api_key">Gemini API-avain (Varavaihtoehto)</label></th>
							<td>
								<input type="password" id="gemini_api_key" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[api_key]" value="<?php echo esc_attr( $settings['api_key'] ); ?>" class="regular-text" autocomplete="off" placeholder="<?php echo $has_key ? '••••••••••••••••••••••••••••••••' : 'Syötä Google AI API-avain'; ?>" />
								<p class="description">
									<?php if ( $has_key ) : ?>
										<span class="text-success"><span class="dashicons dashicons-yes"></span> Aktiivinen avain on käytössä kohteesta: <strong><?php echo esc_html( $key_source ); ?></strong>.</span>
									<?php else : ?>
										<span class="text-warning"><span class="dashicons dashicons-warning"></span> Avainta ei ole vielä asetettu. Lisää vakio <code>define('GOOGLE_AI_API_KEY', 'avain');</code> <code>wp-config.php</code> -tiedostoon tai syötä se tähän.</span>
									<?php endif; ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_text_model">Vastausmalli (Teksti)</label></th>
							<td>
								<select id="gemini_text_model" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[text_model]">
									<?php foreach ( $text_models as $model_id => $model_label ) : ?>
										<option value="<?php echo esc_attr( $model_id ); ?>" <?php selected( $settings['text_model'], $model_id ); ?>>
											<?php echo esc_html( $model_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Malli, joka vastaa kävijän kysymyksiin sivuston tietopohjan perusteella.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_tts_model">Puhesynteesimalli (TTS)</label></th>
							<td>
								<select id="gemini_tts_model" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[tts_model]">
									<?php foreach ( $tts_models as $tts_id => $tts_label ) : ?>
										<option value="<?php echo esc_attr( $tts_id ); ?>" <?php selected( $settings['tts_model'], $tts_id ); ?>>
											<?php echo esc_html( $tts_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Google Geminin oma TTS-malli, joka tuottaa audion.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_tts_voice">TTS-ääni</label></th>
							<td>
								<select id="gemini_tts_voice" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[tts_voice]">
									<?php foreach ( $tts_voices as $voice_id => $voice_label ) : ?>
										<option value="<?php echo esc_attr( $voice_id ); ?>" <?php selected( $settings['tts_voice'], $voice_id ); ?>>
											<?php echo esc_html( $voice_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Valitse puheen sävy ja ääni.</p>
							</td>
						</tr>
					</table>

					<div class="gemini-card-footer">
						<button type="button" class="button button-secondary" id="btn-test-api">
							<span class="dashicons dashicons-update"></span> Testaa Gemini API- ja TTS-yhteyttä
						</button>
						<span class="spinner" id="test-api-spinner"></span>
						<div id="test-api-result" class="gemini-test-result"></div>
					</div>
				</div>

				<!-- FISH AUDIO TTS CARD (DARTH VADER & EMPEROR PALPATINE) -->
				<div class="gemini-card" style="border-left: 4px solid #e11d48;">
					<h2>🐟 Fish Audio -puhesynteesi (Darth Vader &amp; Emperor Palpatine)</h2>
					<p class="description">
						AI-avustaja käyttää <strong>Fish Audio</strong> -puhesynteesiä (<code>https://api.fish.audio/v1/tts</code>) äänillä <strong>Darth Vader</strong> ja <strong>Emperor Palpatine</strong>.
						Voit asettaa avaimen joko <code>wp-config.php</code>-tiedostoon (<code>define('FISH_AUDIO_API_KEY', '...');</code>) tai alle.
					</p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_tts_provider">Puhesynteesin palveluntarjoaja</label></th>
							<td>
								<select id="gemini_tts_provider" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[tts_provider]">
									<option value="fish_audio" <?php selected( $settings['tts_provider'] ?? 'fish_audio', 'fish_audio' ); ?>>Fish Audio (Darth Vader, Palpatine &amp; MARK Cash Emperor HAMLITON – Suositus)</option>
									<option value="gemini" <?php selected( $settings['tts_provider'] ?? 'fish_audio', 'gemini' ); ?>>Google Gemini TTS (Varavaihtoehto)</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_fish_audio_api_key">Fish Audio API -avain</label></th>
							<td>
								<input type="password" id="gemini_fish_audio_api_key" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_audio_api_key]" value="<?php echo esc_attr( $settings['fish_audio_api_key'] ?? '' ); ?>" class="regular-text" autocomplete="off" placeholder="<?php echo $has_fish_key ? '••••••••••••••••••••••••••••••••' : 'Syötä Fish Audio API-avain'; ?>" />
								<p class="description">
									<?php if ( $has_fish_key ) : ?>
										<span class="text-success"><span class="dashicons dashicons-yes"></span> Aktiivinen Fish Audio -avain: <strong><?php echo esc_html( $fish_key_source ); ?></strong>.</span>
									<?php else : ?>
										<span class="text-warning"><span class="dashicons dashicons-warning"></span> Fish Audio -avain puuttuu. Hae avain osoitteesta <a href="https://fish.audio/" target="_blank" rel="noopener">fish.audio</a> ja lisää <code>FISH_AUDIO_API_KEY</code>.</span>
									<?php endif; ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_fish_audio_model">Fish Audio -malli</label></th>
							<td>
								<select id="gemini_fish_audio_model" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_audio_model]">
									<?php foreach ( $fish_models as $fm_id => $fm_label ) : ?>
										<option value="<?php echo esc_attr( $fm_id ); ?>" <?php selected( $settings['fish_audio_model'] ?? 's3-pro', $fm_id ); ?>>
											<?php echo esc_html( $fm_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_fish_voice_preset">Oletusääni AI-avustajalle</label></th>
							<td>
								<select id="gemini_fish_voice_preset" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_voice_preset]">
									<?php foreach ( $fish_voices as $fv_id => $fv_label ) : ?>
										<option value="<?php echo esc_attr( $fv_id ); ?>" <?php selected( $settings['fish_voice_preset'] ?? 'darth_vader', $fv_id ); ?>>
											<?php echo esc_html( $fv_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Kävijät voivat myös vaihtaa ääntä suoraan avustajaikkunan <strong>Vader / Palpatine / Mark</strong> -valitsimesta.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_fish_vader_ref">Darth Vader Reference ID</label></th>
							<td>
								<input type="text" id="gemini_fish_vader_ref" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_vader_reference_id]" value="<?php echo esc_attr( $settings['fish_vader_reference_id'] ?? '' ); ?>" class="regular-text" placeholder="Haetaan automaattisesti Fish Audiosta, jos tyhjä" />
								<p class="description">32-merkkinen Fish Audio <code>reference_id</code> (tai vakio <code>FISH_AUDIO_VADER_ID</code>). Jätä tyhjäksi tai klikkaa alla olevaa hakupainiketta.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_fish_palpatine_ref">Emperor Palpatine Reference ID</label></th>
							<td>
								<input type="text" id="gemini_fish_palpatine_ref" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_palpatine_reference_id]" value="<?php echo esc_attr( $settings['fish_palpatine_reference_id'] ?? '' ); ?>" class="regular-text" placeholder="Haetaan automaattisesti Fish Audiosta, jos tyhjä" />
								<p class="description">32-merkkinen Fish Audio <code>reference_id</code> (tai vakio <code>FISH_AUDIO_PALPATINE_ID</code>).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_fish_mark_cash_ref">MARK Cash Emperor HAMLITON Reference ID</label></th>
							<td>
								<input type="text" id="gemini_fish_mark_cash_ref" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_mark_cash_reference_id]" value="<?php echo esc_attr( $settings['fish_mark_cash_reference_id'] ?? '' ); ?>" class="regular-text" placeholder="Haetaan automaattisesti Fish Audiosta, jos tyhjä" />
								<p class="description">32-merkkinen Fish Audio <code>reference_id</code> (tai vakio <code>FISH_AUDIO_MARK_CASH_ID</code>). Jätä tyhjäksi automaattihakua varten tai liitä tarkka ID Fish Audiosta.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Ilmaisutagit (Expression Tags)</th>
							<td>
								<label style="display:block; margin-bottom:8px;">
									<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_enable_expression_tags]" value="1" <?php checked( $settings['fish_enable_expression_tags'] ?? 1, 1 ); ?> />
									<strong>Käytä Fish Audion tunne- ja ilmaisutageja automaattisesti puhesynteesissä</strong>
								</label>
								<input type="text" id="gemini_fish_expression_tags" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_expression_tags]" value="<?php echo esc_attr( $settings['fish_expression_tags'] ?? '[whispering], [angry], [breathy], [sighing], [audience laughing], [chuckling], [laughing]' ); ?>" class="large-text" />
								<p class="description">AI-avustaja sijoittaa näitä tageja luontevasti puheen sekaan (esim. <code>[whispering]</code>, <code>[angry]</code>, <code>[breathy]</code>, <code>[sighing]</code>, <code>[audience laughing]</code>, <code>[chuckling]</code>, <code>[laughing]</code>).</p>
								<label style="display:block; margin-top:8px;">
									<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[fish_hide_tags_in_chat]" value="1" <?php checked( $settings['fish_hide_tags_in_chat'] ?? 0, 1 ); ?> />
									Piilota tunne- ja efektitagit chat-kuplan tekstistä (oletuksena näkyvissä tyyliteltyinä tageina chatissa ja aina mukana Fish Audio -puheessa)
								</label>
							</td>
						</tr>
					</table>

					<div class="gemini-card-footer">
						<button type="button" class="button button-secondary" id="btn-discover-fish-voices">
							<span class="dashicons dashicons-search" style="margin-top:3px;"></span> Hae Fish Audio ääni-ID:t
						</button>
						<button type="button" class="button button-secondary" id="btn-test-fish-vader">
							🔊 Testaa Darth Vader
						</button>
						<button type="button" class="button button-secondary" id="btn-test-fish-palpatine">
							⚡ Testaa Emperor Palpatine
						</button>
						<button type="button" class="button button-secondary" id="btn-test-fish-mark-cash">
							👑 Testaa MARK Cash Emperor HAMLITON
						</button>
						<span class="spinner" id="fish-test-spinner"></span>
						<div id="fish-test-result" class="gemini-test-result"></div>
						<div id="fish-audio-player-wrap" style="width:100%; display:none; margin-top:8px;">
							<audio id="fish-test-audio-player" controls style="width:100%; max-width:460px;"></audio>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 2: PERSONA & ULKOASU -->
			<div id="tab-persona" class="gemini-tab-content">
				<div class="gemini-card">
					<h2>Avustajan persoona ja kieli</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_assistant_name">Avustajan nimi</label></th>
							<td>
								<input type="text" id="gemini_assistant_name" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[assistant_name]" value="<?php echo esc_attr( $settings['assistant_name'] ); ?>" class="regular-text" />
								<p class="description">Näytetään keskusteluikkunan otsikossa (oletus: "i4ware Software AI-avustaja").</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_default_language">Oletuskieli</label></th>
							<td>
								<select id="gemini_default_language" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[default_language]">
									<option value="fi" <?php selected( $settings['default_language'], 'fi' ); ?>>Suomi (FI)</option>
									<option value="en" <?php selected( $settings['default_language'], 'en' ); ?>>Englanti (EN)</option>
									<option value="ar" <?php selected( $settings['default_language'], 'ar' ); ?>>Arabia (AR / العربية)</option>
								</select>
								<p class="description">Avustaja mukautuu automaattisesti kävijän kysymyksen kieleen tai Polylang-kielivalintaan (Fi, En, Ar).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_greeting_fi">Aloitustervehdys (suomi)</label></th>
							<td>
								<textarea id="gemini_greeting_fi" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[greeting_fi]" rows="3" class="large-text"><?php echo esc_textarea( $settings['greeting_fi'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_greeting_en">Aloitustervehdys (englanti)</label></th>
							<td>
								<textarea id="gemini_greeting_en" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[greeting_en]" rows="3" class="large-text"><?php echo esc_textarea( $settings['greeting_en'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_greeting_ar">Aloitustervehdys (arabia / العربية)</label></th>
							<td>
								<textarea id="gemini_greeting_ar" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[greeting_ar]" rows="3" class="large-text" dir="rtl"><?php echo esc_textarea( $settings['greeting_ar'] ?? '' ); ?></textarea>
							</td>
						</tr>
					</table>

					<h2>Avatarin ulkoasu ja profiilikuva</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_avatar_type">Avatarin visuaalinen tyyli</label></th>
							<td>
								<select id="gemini_avatar_type" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[avatar_type]">
									<option value="photo" <?php selected( $settings['avatar_type'], 'photo' ); ?>>Valokuva-avatar ääneen reagoivalla holografisella HUD-animaatiolla</option>
									<option value="svg" <?php selected( $settings['avatar_type'], 'svg' ); ?>>2D Tyylitelty vektorihahmo (räpyttelevät silmät ja liikkuva suu)</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row">Avatarin kuva</th>
							<td>
								<div class="gemini-avatar-preview-box">
									<div class="gemini-avatar-img-preview" id="avatar-img-preview">
										<?php if ( ! empty( $settings['avatar_image_url'] ) ) : ?>
											<img src="<?php echo esc_url( $settings['avatar_image_url'] ); ?>" alt="Avatar Preview" />
										<?php else : ?>
											<span class="dashicons dashicons-admin-users"></span>
										<?php endif; ?>
									</div>
									<div class="gemini-avatar-actions">
										<input type="hidden" id="gemini_avatar_image_url" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[avatar_image_url]" value="<?php echo esc_url( $settings['avatar_image_url'] ); ?>" />
										<input type="hidden" id="gemini_avatar_image_id" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[avatar_image_id]" value="<?php echo esc_attr( $settings['avatar_image_id'] ); ?>" />
										<button type="button" class="button button-secondary" id="btn-upload-avatar">
											<span class="dashicons dashicons-format-image"></span> Valitse kuva mediakirjastosta
										</button>
										<button type="button" class="button button-link-delete" id="btn-remove-avatar" <?php echo empty( $settings['avatar_image_url'] ) ? 'style="display:none;"' : ''; ?>>
											Poista kuva
										</button>
										<p class="description">Suositus: Neliönmuotoinen kuva (esim. 600x600 px). Oletuksena käytetään i4ware Softwaren logoa tai profiilikuvaa.</p>
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row">Darth Vader -avatarin kuva</th>
							<td>
								<?php
								$default_vader_svg = GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-darth-vader.svg';
								$vader_img = ! empty( $settings['vader_avatar_url'] ) ? $settings['vader_avatar_url'] : $default_vader_svg;
								?>
								<div class="gemini-avatar-preview-box">
									<div class="gemini-avatar-img-preview" id="vader-img-preview" style="border-color:#ef4444;">
										<img src="<?php echo esc_url( $vader_img ); ?>" alt="Darth Vader Avatar" />
									</div>
									<div class="gemini-avatar-actions">
										<input type="url" id="gemini_vader_avatar_url" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[vader_avatar_url]" value="<?php echo esc_url( $vader_img ); ?>" class="regular-text" style="margin-bottom:6px; display:block;" />
										<button type="button" class="button button-secondary btn-upload-character-avatar" data-target-input="#gemini_vader_avatar_url" data-target-preview="#vader-img-preview" data-title="Valitse Darth Vader -avatarin kuva">
											<span class="dashicons dashicons-format-image"></span> Valitse kuva mediakirjastosta
										</button>
										<button type="button" class="button button-link btn-reset-character-avatar" data-target-input="#gemini_vader_avatar_url" data-target-preview="#vader-img-preview" data-default-url="<?php echo esc_url( $default_vader_svg ); ?>">
											Palauta oletus-SVG
										</button>
										<p class="description">Näytetään automaattisesti, kun Fish Audio -äänenä on <strong>Darth Vader</strong>. Voit ladata oman kuvan (PNG/JPG/WebP) tai käyttää sisäänrakennettua Darth Vader -avataria.</p>
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row">Emperor Palpatine -avatarin kuva</th>
							<td>
								<?php
								$default_palp_svg = GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-emperor-palpatine.svg';
								$palp_img = ! empty( $settings['palpatine_avatar_url'] ) ? $settings['palpatine_avatar_url'] : $default_palp_svg;
								?>
								<div class="gemini-avatar-preview-box">
									<div class="gemini-avatar-img-preview" id="palpatine-img-preview" style="border-color:#a855f7;">
										<img src="<?php echo esc_url( $palp_img ); ?>" alt="Emperor Palpatine Avatar" />
									</div>
									<div class="gemini-avatar-actions">
										<input type="url" id="gemini_palpatine_avatar_url" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[palpatine_avatar_url]" value="<?php echo esc_url( $palp_img ); ?>" class="regular-text" style="margin-bottom:6px; display:block;" />
										<button type="button" class="button button-secondary btn-upload-character-avatar" data-target-input="#gemini_palpatine_avatar_url" data-target-preview="#palpatine-img-preview" data-title="Valitse Emperor Palpatine -avatarin kuva">
											<span class="dashicons dashicons-format-image"></span> Valitse kuva mediakirjastosta
										</button>
										<button type="button" class="button button-link btn-reset-character-avatar" data-target-input="#gemini_palpatine_avatar_url" data-target-preview="#palpatine-img-preview" data-default-url="<?php echo esc_url( $default_palp_svg ); ?>">
											Palauta oletus-SVG
										</button>
										<p class="description">Näytetään automaattisesti, kun Fish Audio -äänenä on <strong>Emperor Palpatine</strong>. Avatar vaihtuu reaaliajassa kävijän vaihtaessa hahmoa!</p>
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row">MARK Cash Emperor HAMLITON -avatarin kuva</th>
							<td>
								<?php
								$default_mc_svg = GEMINI_AVATAR_PLUGIN_URL . 'public/images/avatar-mark-cash-emperor-hamliton.svg';
								$mc_img = ! empty( $settings['mark_cash_avatar_url'] ) ? $settings['mark_cash_avatar_url'] : $default_mc_svg;
								?>
								<div class="gemini-avatar-preview-box">
									<div class="gemini-avatar-img-preview" id="mark-cash-img-preview" style="border-color:#f59e0b;">
										<img src="<?php echo esc_url( $mc_img ); ?>" alt="MARK Cash Emperor HAMLITON Avatar" />
									</div>
									<div class="gemini-avatar-actions">
										<input type="url" id="gemini_mark_cash_avatar_url" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[mark_cash_avatar_url]" value="<?php echo esc_url( $mc_img ); ?>" class="regular-text" style="margin-bottom:6px; display:block;" />
										<button type="button" class="button button-secondary btn-upload-character-avatar" data-target-input="#gemini_mark_cash_avatar_url" data-target-preview="#mark-cash-img-preview" data-title="Valitse MARK Cash Emperor HAMLITON -avatarin kuva">
											<span class="dashicons dashicons-format-image"></span> Valitse kuva mediakirjastosta
										</button>
										<button type="button" class="button button-link btn-reset-character-avatar" data-target-input="#gemini_mark_cash_avatar_url" data-target-preview="#mark-cash-img-preview" data-default-url="<?php echo esc_url( $default_mc_svg ); ?>">
											Palauta oletus-SVG
										</button>
										<p class="description">Näytetään automaattisesti, kun Fish Audio -äänenä on <strong>MARK Cash Emperor HAMLITON</strong>.</p>
									</div>
								</div>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- TAB 3: TIETOPOHJA -->
			<div id="tab-knowledge" class="gemini-tab-content">
				<div class="gemini-card">
					<h2>Tietopohjan sisältövalinnat</h2>
					<p class="description">Avustaja vastaa ainoastaan näiden valittujen julkisten sisältöjen perusteella. Luonnoksia, yksityisiä sivuja tai muiden lisäosien luottamuksellisia tietoja ei koskaan sisällytetä.</p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Sisällytettävät sisältötyypit</th>
							<td>
								<fieldset>
									<?php foreach ( $all_post_types as $pt_slug => $pt_label ) : ?>
										<label style="display:block; margin-bottom:8px;">
											<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[included_post_types][]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, $included_types, true ) ); ?> />
											<strong><?php echo esc_html( $pt_label ); ?></strong>
										</label>
									<?php endforeach; ?>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_approved_extra_knowledge">Ylläpitäjän hyväksymät lisätiedot</label></th>
							<td>
								<textarea id="gemini_approved_extra_knowledge" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[approved_extra_knowledge]" rows="6" class="large-text"><?php echo esc_textarea( $settings['approved_extra_knowledge'] ); ?></textarea>
								<p class="description">Voit lisätä tähän yritystietoja, palvelukuvauksia, yhteydenotto-ohjeita tai erityishuomioita joita avustaja saa kertoa kävijöille.</p>
							</td>
						</tr>
					</table>

					<div class="gemini-index-stats-box">
						<h3>Tietopohjan tila ja välimuisti</h3>
						<div class="gemini-stats-grid">
							<div class="stat-item">
								<span class="stat-number" id="stat-total-chunks"><?php echo esc_html( $index_stats['total_chunks'] ); ?></span>
								<span class="stat-label">Indeksoitua kohdetta</span>
							</div>
							<div class="stat-item">
								<span class="stat-text" id="stat-last-updated"><?php echo $index_stats['last_updated'] ? esc_html( $index_stats['last_updated'] ) : 'Ei indeksoitu'; ?></span>
								<span class="stat-label">Viimeksi päivitetty</span>
							</div>
						</div>

						<div class="gemini-card-footer" style="padding-left:0; padding-right:0;">
							<button type="button" class="button button-primary" id="btn-rebuild-index">
								<span class="dashicons dashicons-update"></span> Päivitä tietopohja ja tyhjennä välimuisti
							</button>
							<span class="spinner" id="rebuild-index-spinner"></span>
							<div id="rebuild-index-result" class="gemini-test-result"></div>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 4: KÄYTTÖRAJAT & TIETOSUOJA -->
			<div id="tab-limits" class="gemini-tab-content">
				<div class="gemini-card">
					<h2>Palvelinpuoliset käyttörajat ja turvallisuus</h2>
					<p class="description">Suojaa rajapintaa väärinkäytöksiltä ja hallitsee API-kustannuksia.</p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_rate_limit_minute">Käyttöraja per minuutti (IP)</label></th>
							<td>
								<input type="number" id="gemini_rate_limit_minute" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[rate_limit_per_minute]" value="<?php echo esc_attr( $settings['rate_limit_per_minute'] ); ?>" min="1" max="30" class="small-text" /> viestiä / min
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_rate_limit_hour">Käyttöraja per tunti (IP)</label></th>
							<td>
								<input type="number" id="gemini_rate_limit_hour" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[rate_limit_per_hour]" value="<?php echo esc_attr( $settings['rate_limit_per_hour'] ); ?>" min="5" max="200" class="small-text" /> viestiä / tunti
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_max_input_chars">Kysymyksen enimmäispituus</label></th>
							<td>
								<input type="number" id="gemini_max_input_chars" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[max_input_chars]" value="<?php echo esc_attr( $settings['max_input_chars'] ); ?>" min="50" max="1000" class="small-text" /> merkkiä
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_max_answer_tokens">Vastauksen enimmäispituus (Tokenit)</label></th>
							<td>
								<input type="number" id="gemini_max_answer_tokens" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[max_answer_tokens]" value="<?php echo esc_attr( $settings['max_answer_tokens'] ); ?>" min="100" max="800" class="small-text" /> tokenia (n. 200–350 sanaa)
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_temperature">Luovuuskerroin (Temperature)</label></th>
							<td>
								<input type="number" step="0.1" id="gemini_temperature" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[temperature]" value="<?php echo esc_attr( $settings['temperature'] ); ?>" min="0" max="1" class="small-text" />
								<p class="description">Alhaisempi arvo (0.2–0.4) tuottaa tarkkoja ja tiukasti tietopohjaan sitoutuneita vastauksia ilman hallusinointia.</p>
							</td>
						</tr>
					</table>

					<h2>Tietosuoja ja ilmoitukset kävijälle</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_privacy_notice">Tietosuojailmoituksen teksti</label></th>
							<td>
								<textarea id="gemini_privacy_notice" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[privacy_notice]" rows="3" class="large-text"><?php echo esc_textarea( $settings['privacy_notice'] ); ?></textarea>
								<p class="description">Näytetään keskusteluikkunassa ennen ensimmäisen viestin lähetystä.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_privacy_policy_url">Tietosuojaselosteen linkki (URL)</label></th>
							<td>
								<input type="url" id="gemini_privacy_policy_url" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[privacy_policy_url]" value="<?php echo esc_url( $settings['privacy_policy_url'] ); ?>" class="regular-text" />
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- TAB 5: TOIMINNOT -->
			<div id="tab-features" class="gemini-tab-content">
				<div class="gemini-card">
					<h2>Toimintojen käyttöönotto</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">AI Avatar -widget sivustolla</th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[enable_widget]" value="1" <?php checked( $settings['enable_widget'], 1 ); ?> />
									<strong>Kytke AI-avatar ja keskusteluikkuna päälle sivuston julkisella puolella</strong>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row">Gemini-puhesynteesi (TTS)</th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[enable_speech]" value="1" <?php checked( $settings['enable_speech'], 1 ); ?> />
									<strong>Ota puhesynteesi käyttöön</strong> (kävijä voi kuunnella vastaukset ääneen)
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row">Mikrofonisyöte (Ääniohjaus)</th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[enable_voice_input]" value="1" <?php checked( $settings['enable_voice_input'], 1 ); ?> />
									<strong>Salli puhesyöte mikrofonilla</strong> (käyttää selaimen SpeechRecognition-rajapintaa, pyytää luvan vasta klikattaessa)
								</label>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- TAB 6: B2B MARKKINOINTI & TARJOUKSET (OPENAI) -->
			<div id="tab-outreach" class="gemini-tab-content">
				<div class="gemini-card">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
						<div>
							<h2 style="margin:0; border:none; padding:0;">OpenAI – B2B Yrityshaku &amp; Sähköpostimarkkinointi</h2>
							<p class="description" style="margin:4px 0 0;">Määritä OpenAI API -avain, Web Search -malli, lähettäjätiedot ja räätälöidyt tarjontakuvaukset (Tuotteet, Palvelut, Pelit, Lahjoitus &amp; Tukimaksut).</p>
						</div>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=gemini-avatar-outreach' ) ); ?>" class="button button-primary">
							<span class="dashicons dashicons-megaphone" style="margin-top:3px;"></span> Avaa Yrityshaku &amp; Markkinointi
						</a>
					</div>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_openai_api_key">OpenAI API -avain</label></th>
							<td>
								<input type="password" id="gemini_openai_api_key" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[openai_api_key]" value="<?php echo esc_attr( $settings['openai_api_key'] ?? '' ); ?>" class="regular-text" autocomplete="off" placeholder="<?php echo $has_openai_key ? '••••••••••••••••••••••••••••••••' : 'sk-...'; ?>" />
								<p class="description">
									<?php if ( $has_openai_key ) : ?>
										<span class="text-success"><span class="dashicons dashicons-yes"></span> Aktiivinen OpenAI-avain: <strong><?php echo esc_html( $openai_key_source ); ?></strong>.</span>
									<?php else : ?>
										<span class="text-warning"><span class="dashicons dashicons-warning"></span> OpenAI API -avain puuttuu. Lisää <code>define('OPENAI_API_KEY', 'sk-...');</code> <code>wp-config.php</code>-tiedostoon tai syötä avain tähän.</span>
									<?php endif; ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_openai_model">OpenAI Web Search -malli</label></th>
							<td>
								<select id="gemini_outreach_openai_model" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_openai_model]">
									<?php foreach ( $openai_models as $om_id => $om_label ) : ?>
										<option value="<?php echo esc_attr( $om_id ); ?>" <?php selected( $settings['outreach_openai_model'] ?? 'gpt-4.1', $om_id ); ?>>
											<?php echo esc_html( $om_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Käytetään OpenAI Responses API:n live-verkkohakuun (<code>web_search</code>) ja yrityskohtaisten markkinointiviestien luontiin.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_landing_url">Tarjouslinkin perusosoite (Hash-URL)</label></th>
							<td>
								<input type="url" id="gemini_outreach_landing_url" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_landing_url]" value="<?php echo esc_url( $settings['outreach_landing_url'] ?? home_url( '/' ) ); ?>" class="regular-text" placeholder="https://www.i4ware.fi/" />
								<p class="description">Osoite, jonka perään liitetään yksilöllinen hash, esim. <code>https://www.i4ware.fi/#offer=a3f9c2e1...</code>. Gemini Avatar Assistant avautuu automaattisesti kyseisellä sivulla.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_sender_name">Lähettäjän nimi</label></th>
							<td>
								<input type="text" id="gemini_outreach_sender_name" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_sender_name]" value="<?php echo esc_attr( $settings['outreach_sender_name'] ?? 'Matti Kiviharju / i4ware Software' ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_sender_email">Lähettäjän sähköposti</label></th>
							<td>
								<input type="email" id="gemini_outreach_sender_email" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_sender_email]" value="<?php echo esc_attr( $settings['outreach_sender_email'] ?? 'info@i4ware.fi' ); ?>" class="regular-text" />
								<p class="description">Käyttää WordPressin / VPS SMTP TLS -asetuksia (<code>wp_mail</code>).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_reply_to">Vastausosoite (Reply-To)</label></th>
							<td>
								<input type="email" id="gemini_outreach_reply_to" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_reply_to]" value="<?php echo esc_attr( $settings['outreach_reply_to'] ?? 'info@i4ware.fi' ); ?>" class="regular-text" />
							</td>
						</tr>
					</table>

					<?php $smtp_cfg = Gemini_Avatar_Settings::get_outreach_smtp_config(); ?>
					<h2 id="outreach-smtp-settings">SMTP-asetukset tarjousten lähetykseen yrityksille</h2>
					<p class="description" style="margin-bottom:12px;">
						Nämä SMTP-asetukset koskevat <strong>vain B2B-tarjousten lähetystä</strong> (eivät muuta WordPressin muiden sähköpostien asetuksia). Tunnukset voidaan määritellä myös <code>wp-config.php</code>-vakioilla (<code>GEMINI_AVATAR_SMTP_HOST</code>, <code>GEMINI_AVATAR_SMTP_PORT</code>, <code>GEMINI_AVATAR_SMTP_ENCRYPTION</code>, <code>GEMINI_AVATAR_SMTP_USER</code>, <code>GEMINI_AVATAR_SMTP_PASS</code>).
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_enabled">Oma SMTP-palvelin käytössä</label></th>
							<td>
								<label>
									<input type="checkbox" id="gemini_outreach_smtp_enabled" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_enabled]" value="1" <?php checked( ! empty( $smtp_cfg['enabled'] ) ); ?> />
									Lähetä B2B-tarjoukset alla määritetyn SMTP-palvelimen kautta
								</label>
								<p class="description">Jos pois päältä, lähetys käyttää WordPressin oletusta (<code>wp_mail</code>).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_host">SMTP-palvelin (Host)</label></th>
							<td>
								<input type="text" id="gemini_outreach_smtp_host" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_host]" value="<?php echo esc_attr( $smtp_cfg['host'] ); ?>" class="regular-text" placeholder="esim. mail.i4ware.fi tai smtp.office365.com" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_encryption">Salaus (Encryption)</label></th>
							<td>
								<select id="gemini_outreach_smtp_encryption" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_encryption]">
									<option value="tls" <?php selected( $smtp_cfg['encryption'], 'tls' ); ?>>STARTTLS / TLS (Suositus, portti 587)</option>
									<option value="ssl" <?php selected( $smtp_cfg['encryption'], 'ssl' ); ?>>SSL / SMTPS (Portti 465)</option>
									<option value="none" <?php selected( $smtp_cfg['encryption'], 'none' ); ?>>Ei salausta (Portti 25)</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_port">SMTP-portti</label></th>
							<td>
								<input type="number" id="gemini_outreach_smtp_port" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_port]" value="<?php echo esc_attr( (string) $smtp_cfg['port'] ); ?>" min="1" max="65535" class="small-text" />
								<p class="description">Tyypillisesti <code>587</code> (STARTTLS), <code>465</code> (SSL) tai <code>25</code>.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_auth">SMTP-tunnistautuminen</label></th>
							<td>
								<label>
									<input type="checkbox" id="gemini_outreach_smtp_auth" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_auth]" value="1" <?php checked( ! empty( $smtp_cfg['auth'] ) ); ?> />
									Vaadi käyttäjätunnus ja salasana (SMTPAuth)
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_username">SMTP-käyttäjätunnus</label></th>
							<td>
								<input type="text" id="gemini_outreach_smtp_username" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_username]" value="<?php echo esc_attr( $smtp_cfg['username'] ); ?>" class="regular-text" autocomplete="username" placeholder="esim. info@i4ware.fi" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_password">SMTP-salasana</label></th>
							<td>
								<input type="password" id="gemini_outreach_smtp_password" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_password]" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( ! empty( $smtp_cfg['has_password'] ) ? '•••••••• (salasana tallennettu — jätä tyhjäksi säilyttääksesi)' : 'Syötä SMTP-salasana' ); ?>" />
								<p class="description">
									Tila: <strong><?php echo esc_html( $smtp_cfg['password_source'] ); ?></strong> (salataan tietokantaan AES-256-CBC:llä).
								</p>
								<?php if ( ! empty( $settings['outreach_smtp_password'] ) ) : ?>
									<label style="display:inline-block;margin-top:4px;">
										<input type="checkbox" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_clear_password]" value="1" />
										Tyhjennä tallennettu SMTP-salasana tallennettaessa
									</label>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_timeout">Yhteyden aikakatkaisu (s)</label></th>
							<td>
								<input type="number" id="gemini_outreach_smtp_timeout" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_timeout]" value="<?php echo esc_attr( (string) $smtp_cfg['timeout'] ); ?>" min="5" max="60" class="small-text" /> s
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_allow_self_signed">TLS-sertifikaatin tarkistus</label></th>
							<td>
								<label>
									<input type="checkbox" id="gemini_outreach_smtp_allow_self_signed" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_smtp_allow_self_signed]" value="1" <?php checked( ! empty( $smtp_cfg['allow_self_signed'] ) ); ?> />
									Salli itseallekirjoitettu TLS-sertifikaatti (vain jos VPS:n oma Postfix käyttää paikallista sertifikaattia)
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_smtp_test_to">Testaa SMTP-yhteys</label></th>
							<td>
								<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
									<input type="email" id="gemini_outreach_smtp_test_to" value="<?php echo esc_attr( $settings['outreach_sender_email'] ?? get_option( 'admin_email', 'info@i4ware.fi' ) ); ?>" class="regular-text" placeholder="vastaanottaja@yritys.fi" />
									<button type="button" id="btn-test-outreach-smtp" class="button button-secondary">Lähetä SMTP-testisähköposti</button>
									<span class="spinner" id="outreach-smtp-test-spinner" style="float:none;margin:0;"></span>
								</div>
								<div id="outreach-smtp-test-result" class="gemini-test-result" style="display:none;margin-top:10px;"></div>
								<p class="description">Testaa yllä olevilla kenttäarvoilla välittömästi (voit testata ennen tai jälkeen tallennuksen).</p>
							</td>
						</tr>
					</table>

					<h2>Tarjontakuvaukset räätälöidyille viesteille ja AI-avustajalle</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="gemini_outreach_catalog_tuotteet">1. Tuotteet</label></th>
							<td>
								<textarea id="gemini_outreach_catalog_tuotteet" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_catalog_tuotteet]" rows="5" class="large-text"><?php echo esc_textarea( $settings['outreach_catalog_tuotteet'] ?? '' ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_catalog_palvelut">2. Palvelut</label></th>
							<td>
								<textarea id="gemini_outreach_catalog_palvelut" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_catalog_palvelut]" rows="4" class="large-text"><?php echo esc_textarea( $settings['outreach_catalog_palvelut'] ?? '' ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_catalog_pelit">3. Pelit &amp; Pelillistäminen</label></th>
							<td>
								<textarea id="gemini_outreach_catalog_pelit" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_catalog_pelit]" rows="3" class="large-text"><?php echo esc_textarea( $settings['outreach_catalog_pelit'] ?? '' ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gemini_outreach_catalog_lahjoitus">4. Lahjoitus &amp; Tukimaksut</label></th>
							<td>
								<textarea id="gemini_outreach_catalog_lahjoitus" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_catalog_lahjoitus]" rows="3" class="large-text"><?php echo esc_textarea( $settings['outreach_catalog_lahjoitus'] ?? '' ); ?></textarea>
							</td>
						</tr>
						<tr>
							<?php $live_aff_count = count( Gemini_Avatar_Settings::get_live_affiliate_partners( 'fi' ) ); ?>
							<th scope="row"><label for="gemini_outreach_catalog_affiliate">5. Affiliate-kumppanit</label></th>
							<td>
								<textarea id="gemini_outreach_catalog_affiliate" name="<?php echo esc_attr( Gemini_Avatar_Settings::OPTION_KEY ); ?>[outreach_catalog_affiliate]" rows="6" class="large-text"><?php echo esc_textarea( $settings['outreach_catalog_affiliate'] ?? '' ); ?></textarea>
								<p class="description">
									WordPressin <code>partner_logo</code> (<code>logo_group = affiliate</code>) -kumppanit ja niiden oikeat kumppanuuslinkit haetaan automaattisesti tarjous- ja AI-kontekstiin
									(havaittu <strong><?php echo (int) $live_aff_count; ?></strong> live-affiliate-kumppania). Yllä oleva teksti toimii varakatalogina.
								</p>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<p class="submit">
				<?php submit_button( 'Tallenna asetukset', 'primary', 'submit', false ); ?>
			</p>
		</form>
	</div>
</div>
