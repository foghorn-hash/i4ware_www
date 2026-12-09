<?php
/**
 * Public Avatar and Chat Drawer Template
 *
 * @package Gemini_Avatar_Assistant
 */

if (!defined('ABSPATH')) {
	exit;
}

$tts_provider = !empty($settings['tts_provider']) ? $settings['tts_provider'] : 'fish_audio';
$active_voice = !empty($settings['fish_voice_preset']) ? $settings['fish_voice_preset'] : 'darth_vader';
// Always keep the original photo (NOT Darth Vader or Palpatine) in the top header & floating launcher
$avatar_url = !empty($settings['avatar_image_url']) ? $settings['avatar_image_url'] : '';
$avatar_type = !empty($settings['avatar_type']) ? $settings['avatar_type'] : 'photo';
$current_lang = Gemini_Avatar_Public::get_current_language();
$voice_theme_class = ('fish_audio' === $tts_provider)
	? (('emperor_palpatine' === $active_voice) ? 'theme-palpatine' : (('mark_cash_emperor_hamliton' === $active_voice) ? 'theme-mark-cash' : 'theme-vader'))
	: '';

$state_text = 'Valmiina';
if ('ar' === $current_lang) {
	$state_text = 'جاهز';
} elseif ('en' === $current_lang) {
	$state_text = 'Ready';
}
?>

<div id="gemini-avatar-widget" class="gemini-avatar-widget <?php echo esc_attr($voice_theme_class); ?>" role="complementary"
	aria-label="<?php echo esc_attr($settings['assistant_name']); ?>">

	<!-- FLOATING LAUNCHER BUTTON -->
	<button id="gemini-avatar-launcher" class="gemini-launcher-btn" type="button" aria-expanded="false"
		aria-controls="gemini-avatar-drawer" aria-label="<?php echo esc_attr($settings['assistant_name']); ?>">
		<div class="gemini-launcher-avatar">
			<div class="gemini-avatar-halo"></div>
			<div class="gemini-avatar-img-wrap">
				<?php if (!empty($avatar_url)): ?>
					<img src="<?php echo esc_url($avatar_url); ?>"
						alt="<?php echo esc_attr($settings['assistant_name']); ?>" class="gemini-avatar-thumb" />
				<?php else: ?>
					<span class="gemini-avatar-fallback-icon">🤖</span>
				<?php endif; ?>
			</div>
			<span class="gemini-status-indicator status-ready" id="gemini-launcher-status" aria-hidden="true"></span>
		</div>
		<div class="gemini-launcher-tooltip" id="gemini-launcher-tooltip">
			<span class="gemini-tooltip-badge">AI</span>
			<span class="gemini-tooltip-text" id="gemini-launcher-tooltip-text"><?php
			if ('ar' === $current_lang) {
				echo 'اسأل المساعد الذكي لـ i4ware!';
			} elseif ('en' === $current_lang) {
				echo 'Ask i4ware AI Assistant!';
			} else {
				echo 'Kysy i4waren AI-avustajalta!';
			}
			?></span>
		</div>
	</button>

	<!-- CHAT DRAWER / WINDOW -->
	<div id="gemini-avatar-drawer" class="gemini-drawer <?php echo ('ar' === $current_lang) ? 'is-rtl' : ''; ?>"
		role="dialog" aria-modal="false" aria-labelledby="gemini-drawer-title"
		dir="<?php echo ('ar' === $current_lang) ? 'rtl' : 'ltr'; ?>" hidden>

		<!-- DRAWER HEADER -->
		<div class="gemini-drawer-header" role="region" aria-label="Keskusteluikkunan otsikko">
			<!-- Row 1: Profile info on left, Close button on right -->
			<div class="gemini-header-top-row">
				<div class="gemini-header-profile">
					<div class="gemini-header-avatar-wrap">
						<?php if (!empty($avatar_url)): ?>
							<img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($settings['assistant_name']); ?>" class="gemini-header-avatar" />
						<?php else: ?>
							<span class="gemini-avatar-fallback-icon">🤖</span>
						<?php endif; ?>
						<span class="gemini-status-dot status-ready" id="gemini-header-status-dot"></span>
					</div>
					<div class="gemini-header-info">
						<h2 id="gemini-drawer-title" class="gemini-header-name">
							<?php echo esc_html($settings['assistant_name']); ?>
						</h2>
						<div class="gemini-header-state" id="gemini-header-state-text">
							<?php echo esc_html($state_text); ?>
						</div>
					</div>
				</div>

				<!-- Close Button -->
				<button type="button" id="gemini-btn-close" class="gemini-header-btn gemini-btn-close" title="Sulje ja pienennä"
					aria-label="Sulje avustaja">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round">
						<line x1="18" y1="6" x2="6" y2="18"></line>
						<line x1="6" y1="6" x2="18" y2="18"></line>
					</svg>
				</button>
			</div>

			<!-- Row 2: Secondary Toolbar with Language Pills, Sound toggle, and Reset button -->
			<div class="gemini-header-toolbar">
				<!-- Language Switcher Pill Group -->
				<div class="gemini-lang-selector" id="gemini-lang-selector" role="group"
					aria-label="Valitse kieli / Select language">
					<button type="button"
						class="gemini-lang-pill <?php echo ('fi' === $current_lang) ? 'active' : ''; ?>" data-lang="fi"
						title="Suomi" aria-label="Suomi">FI</button>
					<button type="button"
						class="gemini-lang-pill <?php echo ('en' === $current_lang) ? 'active' : ''; ?>" data-lang="en"
						title="English" aria-label="English">EN</button>
					<button type="button"
						class="gemini-lang-pill <?php echo ('ar' === $current_lang) ? 'active' : ''; ?>" data-lang="ar"
						title="العربية" aria-label="العربية">AR</button>
				</div>

				<?php if ( 'fish_audio' === ( $settings['tts_provider'] ?? 'fish_audio' ) ) :
					$active_voice = $settings['fish_voice_preset'] ?? 'darth_vader';
				?>
				<!-- Fish Audio Voice Switcher (Darth Vader / Emperor Palpatine / MARK Cash Emperor HAMLITON) -->
				<div class="gemini-voice-selector" id="gemini-voice-selector" role="group" aria-label="Valitse Fish Audio -ääni">
					<button type="button"
						class="gemini-voice-pill <?php echo ( 'darth_vader' === $active_voice ) ? 'active' : ''; ?>"
						data-voice="darth_vader" title="Fish Audio: Darth Vader">Vader</button>
					<button type="button"
						class="gemini-voice-pill <?php echo ( 'emperor_palpatine' === $active_voice ) ? 'active' : ''; ?>"
						data-voice="emperor_palpatine" title="Fish Audio: Emperor Palpatine">Palpatine</button>
					<button type="button"
						class="gemini-voice-pill <?php echo ( 'mark_cash_emperor_hamliton' === $active_voice ) ? 'active' : ''; ?>"
						data-voice="mark_cash_emperor_hamliton" title="Fish Audio: MARK Cash Emperor HAMLITON">Mark</button>
				</div>
				<?php endif; ?>

				<!-- Sound Toggle Button -->
				<button type="button" id="gemini-btn-sound" class="gemini-header-btn sound-on" title="Puhe päällä"
					aria-label="Kytke puhesynteesi">
					<svg class="icon-sound-on" viewBox="0 0 24 24" width="18" height="18" fill="none"
						stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
						<path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path>
					</svg>
					<svg class="icon-sound-off" viewBox="0 0 24 24" width="18" height="18" fill="none"
						stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
						<line x1="23" y1="9" x2="17" y2="15"></line>
						<line x1="17" y1="9" x2="23" y2="15"></line>
					</svg>
				</button>

				<!-- Reset Chat Button -->
				<button type="button" id="gemini-btn-reset" class="gemini-header-btn" title="Aloita uusi keskustelu"
					aria-label="Aloita alusta">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round">
						<polyline points="23 4 23 10 17 10"></polyline>
						<path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
					</svg>
				</button>
			</div>
		</div>

		<!-- INTERACTIVE AVATAR STAGE (Audio-reactive visualizer) -->
		<div class="gemini-avatar-stage" aria-label="Avatar-animaatio">
			<div class="gemini-stage-visualizer" id="gemini-stage-visualizer">

				<?php if ('fish_audio' === $tts_provider): ?>
					<!-- ANIMATED DARTH VADER & EMPEROR PALPATINE AI AVATAR STAGE -->
					<div class="gemini-photo-avatar-portal gemini-sith-portal" id="gemini-photo-avatar-portal">
						<div class="gemini-portal-ring ring-outer" id="gemini-portal-ring-outer"></div>
						<div class="gemini-portal-ring ring-inner" id="gemini-portal-ring-inner"></div>
						<div class="gemini-portal-photo-wrap gemini-sith-stage-wrap">

							<!-- ANIMATED DARTH VADER SVG AVATAR -->
							<div id="gemini-animated-vader" class="gemini-animated-character <?php echo ('darth_vader' === $active_voice) ? 'is-active' : ''; ?>" aria-label="Darth Vader AI Avatar">
								<svg viewBox="0 0 256 256" class="gemini-sith-svg" xmlns="http://www.w3.org/2000/svg">
									<defs>
										<radialGradient id="stageBgVader" cx="50%" cy="45%" r="60%">
											<stop offset="0%" stop-color="#450a18"/>
											<stop offset="55%" stop-color="#14060c"/>
											<stop offset="100%" stop-color="#05070e"/>
										</radialGradient>
										<linearGradient id="stageVaderHelmet" x1="0%" y1="0%" x2="100%" y2="100%">
											<stop offset="0%" stop-color="#2c3447"/>
											<stop offset="48%" stop-color="#111521"/>
											<stop offset="100%" stop-color="#05070d"/>
										</linearGradient>
									</defs>
									<rect width="256" height="256" fill="url(#stageBgVader)"/>

									<!-- Breathing Shoulders & Chest Control Box -->
									<g class="vader-body-breathe">
										<path d="M22 256 C28 206 66 184 128 184 C190 184 228 206 234 256 Z" fill="#090b12" stroke="#ef4444" stroke-opacity="0.4" stroke-width="2"/>
										<path d="M84 196 L128 232 L172 196 L160 256 L96 256 Z" fill="#131826"/>
										<rect x="108" y="214" width="40" height="26" rx="4" fill="#0b0f19" stroke="#334155" stroke-width="1.5"/>
										<rect class="vader-led led-red" x="114" y="220" width="8" height="6" rx="1" fill="#ef4444"/>
										<rect class="vader-led led-blue" x="125" y="220" width="8" height="6" rx="1" fill="#38bdf8"/>
										<rect class="vader-led led-green" x="136" y="220" width="6" height="6" rx="1" fill="#22c55e"/>
										<rect x="114" y="230" width="28" height="4" rx="1" fill="#475569"/>
									</g>

									<!-- Animated Helmet Head Group -->
									<g id="vader-head-group" class="vader-head-group">
										<path d="M128 30 C76 30 52 70 48 128 L34 176 C32 184 40 192 52 192 L78 190 L178 190 L204 192 C216 192 224 184 222 176 L208 128 C204 70 180 30 128 30 Z" fill="url(#stageVaderHelmet)" stroke="#ef4444" stroke-opacity="0.75" stroke-width="2.4"/>
										<path d="M128 32 L128 118" stroke="#475569" stroke-width="4" stroke-linecap="round" opacity="0.75"/>
										<path d="M74 70 C84 50 104 42 120 40" fill="none" stroke="#94a3b8" stroke-opacity="0.45" stroke-width="4" stroke-linecap="round"/>

										<!-- Brow Ridge -->
										<path d="M68 114 Q128 96 188 114 L182 124 Q128 108 74 124 Z" fill="#070910" stroke="#334155" stroke-width="1.2"/>

										<!-- Glowing Visor Lenses -->
										<path d="M78 122 Q100 116 118 126 Q104 142 82 138 Z" fill="#04050a" stroke="#ef4444" stroke-opacity="0.75" stroke-width="1.6"/>
										<path d="M178 122 Q156 116 138 126 Q152 142 174 138 Z" fill="#04050a" stroke="#ef4444" stroke-opacity="0.75" stroke-width="1.6"/>
										<ellipse class="vader-lens-glow" cx="96" cy="128" rx="7" ry="2.6" fill="#ff2e4c"/>
										<ellipse class="vader-lens-glow" cx="160" cy="128" rx="7" ry="2.6" fill="#ff2e4c"/>

										<!-- Audio-Reactive Triangular Respirator Grille -->
										<path d="M128 134 L94 182 L162 182 Z" fill="#0b0f18" stroke="#475569" stroke-width="2"/>
										<line class="vader-vocoder-bar" data-bar="0" x1="108" y1="164" x2="105" y2="180" stroke="#64748b" stroke-width="3" stroke-linecap="round"/>
										<line class="vader-vocoder-bar" data-bar="1" x1="118" y1="152" x2="115" y2="180" stroke="#94a3b8" stroke-width="3.2" stroke-linecap="round"/>
										<line class="vader-vocoder-bar" data-bar="2" x1="128" y1="142" x2="128" y2="180" stroke="#cbd5e1" stroke-width="3.6" stroke-linecap="round"/>
										<line class="vader-vocoder-bar" data-bar="3" x1="138" y1="152" x2="141" y2="180" stroke="#94a3b8" stroke-width="3.2" stroke-linecap="round"/>
										<line class="vader-vocoder-bar" data-bar="4" x1="148" y1="164" x2="151" y2="180" stroke="#64748b" stroke-width="3" stroke-linecap="round"/>

										<!-- Side Breathing Pods -->
										<circle class="vader-breath-pod" cx="88" cy="178" r="8" fill="#1e293b" stroke="#94a3b8" stroke-width="1.8"/>
										<circle class="vader-breath-pod" cx="168" cy="178" r="8" fill="#1e293b" stroke="#94a3b8" stroke-width="1.8"/>
									</g>
								</svg>
							</div>

							<!-- ANIMATED EMPEROR PALPATINE SVG AVATAR -->
							<div id="gemini-animated-palpatine" class="gemini-animated-character <?php echo ('emperor_palpatine' === $active_voice) ? 'is-active' : ''; ?>" aria-label="Emperor Palpatine AI Avatar">
								<svg viewBox="0 0 256 256" class="gemini-sith-svg" xmlns="http://www.w3.org/2000/svg">
									<defs>
										<radialGradient id="stageBgPalp" cx="50%" cy="45%" r="62%">
											<stop offset="0%" stop-color="#3b0764"/>
											<stop offset="55%" stop-color="#120926"/>
											<stop offset="100%" stop-color="#05060f"/>
										</radialGradient>
										<linearGradient id="stageCloakGrad" x1="0%" y1="0%" x2="100%" y2="100%">
											<stop offset="0%" stop-color="#231f36"/>
											<stop offset="55%" stop-color="#0d0b17"/>
											<stop offset="100%" stop-color="#05050a"/>
										</linearGradient>
									</defs>
									<rect width="256" height="256" fill="url(#stageBgPalp)"/>

									<!-- Animated Force Lightning Arcs -->
									<g id="palpatine-lightning-group" class="palpatine-lightning-group" fill="none" stroke-linecap="round" stroke-linejoin="round">
										<polyline class="palpatine-lightning bolt-1" points="14,56 42,78 32,96 62,116" stroke="#60a5fa" stroke-width="2.6"/>
										<polyline class="palpatine-lightning bolt-2" points="242,52 212,76 222,94 192,116" stroke="#60a5fa" stroke-width="2.6"/>
										<polyline class="palpatine-lightning bolt-3" points="22,198 52,178 44,160 72,148" stroke="#c084fc" stroke-width="2.4"/>
										<polyline class="palpatine-lightning bolt-4" points="234,198 204,178 212,160 184,148" stroke="#c084fc" stroke-width="2.4"/>
									</g>

									<!-- Robes & Hooded Figure (Eerie Float/Breathe Animation) -->
									<g id="palpatine-body-group" class="palpatine-body-group">
										<path d="M18 256 C26 200 64 176 128 176 C192 176 230 200 238 256 Z" fill="url(#stageCloakGrad)" stroke="#9333ea" stroke-opacity="0.5" stroke-width="2"/>
										<path d="M84 182 L128 248 L172 182" fill="none" stroke="#581c87" stroke-width="2.5" opacity="0.75"/>
										<circle cx="128" cy="212" r="7" fill="#1e1b4b" stroke="#c084fc" stroke-width="1.8"/>

										<!-- Deep Sith Hood -->
										<path d="M128 24 C70 24 40 74 44 150 L52 198 L204 198 L212 150 C216 74 186 24 128 24 Z" fill="url(#stageCloakGrad)" stroke="#a855f7" stroke-opacity="0.65" stroke-width="2.2"/>
										<path d="M128 52 C88 52 68 92 70 144 C72 178 96 198 128 198 C160 198 184 178 186 144 C188 92 168 52 128 52 Z" fill="#04040a"/>

										<!-- Shadowed Face -->
										<path d="M90 128 C90 100 106 86 128 86 C150 86 166 100 166 128 C166 158 148 184 128 186 C108 184 90 158 90 128 Z" fill="#1d1a2a" opacity="0.82"/>
										<path d="M94 110 Q128 122 162 110" fill="none" stroke="#07050f" stroke-width="5.5" stroke-linecap="round"/>

										<!-- Blinking Glowing Sith Eyes -->
										<g class="palpatine-eye eye-left">
											<ellipse cx="109" cy="124" rx="10" ry="4.8" fill="#facc15"/>
											<circle cx="109" cy="124" r="2.4" fill="#dc2626"/>
										</g>
										<g class="palpatine-eye eye-right">
											<ellipse cx="147" cy="124" rx="10" ry="4.8" fill="#facc15"/>
											<circle cx="147" cy="124" r="2.4" fill="#dc2626"/>
										</g>

										<!-- Audio-Reactive Speaking Mouth -->
										<path id="palpatine-mouth-path" class="palpatine-mouth-path" d="M108 160 Q128 166 148 160 Q128 168 108 160 Z" fill="#3b0764" stroke="#c084fc" stroke-width="1.8"/>
									</g>
								</svg>
							</div>

							<!-- ANIMATED MARK CASH EMPEROR HAMLITON SVG AVATAR -->
							<div id="gemini-animated-mark-cash" class="gemini-animated-character <?php echo ('mark_cash_emperor_hamliton' === $active_voice) ? 'is-active' : ''; ?>" aria-label="MARK Cash Emperor HAMLITON AI Avatar">
								<svg viewBox="0 0 256 256" class="gemini-sith-svg" xmlns="http://www.w3.org/2000/svg">
									<defs>
										<radialGradient id="stageBgMarkCash" cx="50%" cy="44%" r="62%">
											<stop offset="0%" stop-color="#452c07"/>
											<stop offset="55%" stop-color="#171107"/>
											<stop offset="100%" stop-color="#05070e"/>
										</radialGradient>
										<linearGradient id="stageGoldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
											<stop offset="0%" stop-color="#fde047"/>
											<stop offset="50%" stop-color="#f59e0b"/>
											<stop offset="100%" stop-color="#b45309"/>
										</linearGradient>
									</defs>
									<rect width="256" height="256" fill="url(#stageBgMarkCash)"/>
									<g id="mark-cash-body-group" class="mark-cash-body-group">
										<path d="M20 256 C28 202 66 180 128 180 C190 180 228 202 236 256 Z" fill="#141210" stroke="url(#stageGoldGrad)" stroke-width="2.2"/>
										<path d="M88 184 L128 244 L168 184" fill="none" stroke="url(#stageGoldGrad)" stroke-width="2.6"/>
										<path class="mark-cash-crown" d="M74 88 L88 44 L112 68 L128 32 L144 68 L168 44 L182 88 Z" fill="url(#stageGoldGrad)" stroke="#fef08a" stroke-width="1.6"/>
										<path d="M84 96 C84 74 102 64 128 64 C154 64 172 74 172 96 L170 144 C168 172 150 190 128 190 C106 190 88 172 86 144 Z" fill="#1c1917" stroke="url(#stageGoldGrad)" stroke-width="2.2"/>
										<g class="mark-cash-eye eye-left">
											<ellipse cx="108" cy="124" rx="10" ry="5" fill="#fef08a"/>
											<circle cx="108" cy="124" r="2.6" fill="#0f172a"/>
										</g>
										<g class="mark-cash-eye eye-right">
											<ellipse cx="148" cy="124" rx="10" ry="5" fill="#fef08a"/>
											<circle cx="148" cy="124" r="2.6" fill="#0f172a"/>
										</g>
										<path id="mark-cash-mouth-path" class="mark-cash-mouth-path" d="M108 158 Q128 166 148 158 Q128 168 108 158 Z" fill="#78350f" stroke="#fde047" stroke-width="1.8"/>
									</g>
								</svg>
							</div>

						</div>
					</div>
				<?php elseif ('svg' === $avatar_type): ?>
					<!-- 2D STYLIZED VECTOR CHARACTER -->
					<div class="gemini-vector-avatar" id="gemini-vector-avatar">
						<svg viewBox="0 0 120 120" class="gemini-vector-svg">
							<!-- Head Outline -->
							<circle cx="60" cy="62" r="44" fill="#1e293b" stroke="#38bdf8" stroke-width="3" />
							<!-- Hair / Hat / Cap -->
							<path d="M20 54 Q60 14 100 54 Q60 36 20 54 Z" fill="#0f172a" />
							<path d="M12 55 Q60 40 108 55 Q60 48 12 55 Z" fill="#0284c7" />
							<!-- Eyes (Blinking animation) -->
							<g class="gemini-eye eye-left">
								<ellipse cx="44" cy="60" rx="6" ry="7" fill="#ffffff" />
								<circle cx="45" cy="60" r="3.5" fill="#0284c7" />
								<circle cx="43" cy="58" r="1.2" fill="#ffffff" />
							</g>
							<g class="gemini-eye eye-right">
								<ellipse cx="76" cy="60" rx="6" ry="7" fill="#ffffff" />
								<circle cx="75" cy="60" r="3.5" fill="#0284c7" />
								<circle cx="73" cy="58" r="1.2" fill="#ffffff" />
							</g>
							<!-- Glasses Frame (Tech aesthetic) -->
							<rect x="34" y="52" width="20" height="15" rx="3" fill="none" stroke="#38bdf8"
								stroke-width="2" />
							<rect x="66" y="52" width="20" height="15" rx="3" fill="none" stroke="#38bdf8"
								stroke-width="2" />
							<line x1="54" y1="58" x2="66" y2="58" stroke="#38bdf8" stroke-width="2" />
							<!-- Audio-Reactive Mouth -->
							<path id="gemini-vector-mouth" class="gemini-vector-mouth"
								d="M48 84 Q60 88 72 84 Q60 90 48 84 Z" fill="#f43f5e" stroke="#e11d48" stroke-width="1.5" />
						</svg>
					</div>
				<?php else: ?>
					<!-- PHOTO AVATAR WITH HOLOGRAPHIC EQUALIZER HUD -->
					<div class="gemini-photo-avatar-portal" id="gemini-photo-avatar-portal">
						<div class="gemini-portal-ring ring-outer" id="gemini-portal-ring-outer"></div>
						<div class="gemini-portal-ring ring-inner" id="gemini-portal-ring-inner"></div>
						<div class="gemini-portal-photo-wrap">
							<img src="<?php echo esc_url($avatar_url); ?>" alt="Matti Kiviharju" class="gemini-portal-img"
								id="gemini-portal-img" />
							<!-- Dynamic stylized mouth reactive overlay -->
							<div class="gemini-mouth-overlay" id="gemini-mouth-overlay"></div>
						</div>
					</div>
				<?php endif; ?>

				<!-- Frequency Visualizer Equalizer Waves -->
				<div class="gemini-audio-waves" id="gemini-audio-waves" aria-hidden="true">
					<span class="wave-bar bar-1"></span>
					<span class="wave-bar bar-2"></span>
					<span class="wave-bar bar-3"></span>
					<span class="wave-bar bar-4"></span>
					<span class="wave-bar bar-5"></span>
					<span class="wave-bar bar-6"></span>
					<span class="wave-bar bar-7"></span>
					<span class="wave-bar bar-8"></span>
				</div>

				<!-- Live Speech Playback Controls (When speaking or paused) -->
				<div class="gemini-stage-speech-ctrl" id="gemini-stage-speech-ctrl" style="display:none;">
					<button type="button" class="gemini-stop-speech-btn" id="gemini-stage-stop-btn">
						<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor">
							<rect x="6" y="6" width="12" height="12" rx="2"></rect>
						</svg>
						<span>Pysäytä puhe</span>
					</button>
				</div>
			</div>
		</div>

		<!-- TAILORED B2B OFFER BANNER (Activated via #offer=<hash>) -->
		<div class="gemini-offer-banner" id="gemini-offer-banner" style="display:none;" role="status" aria-live="polite">
			<div class="gemini-offer-banner-top">
				<span class="gemini-offer-pill" id="gemini-offer-pill">✨ Räätälöity tarjous</span>
				<strong class="gemini-offer-company" id="gemini-offer-company"></strong>
			</div>
			<div class="gemini-offer-cats" id="gemini-offer-cats"></div>
		</div>

		<!-- PRIVACY NOTICE BANNER -->
		<div class="gemini-privacy-banner" id="gemini-privacy-banner">
			<span class="dashicons dashicons-shield"></span>
			<span id="gemini-privacy-text"><?php
			if ('ar' === $current_lang) {
				echo 'أنا المساعد الذكي لموقع i4ware Software. تتم معالجة الرسائل عبر خدمة Google Gemini. <a href="' . esc_url($settings['privacy_policy_url']) . '" target="_blank" rel="noopener">سياسة الخصوصية</a>';
			} elseif ('en' === $current_lang) {
				echo 'I am i4ware Software’s AI assistant. Messages are processed via Google Gemini. <a href="' . esc_url($settings['privacy_policy_url']) . '" target="_blank" rel="noopener">Privacy Policy</a>';
			} else {
				echo 'Olen i4ware Softwaren AI-avustaja. Viestit käsitellään Googlen Gemini -palvelussa. <a href="' . esc_url($settings['privacy_policy_url']) . '" target="_blank" rel="noopener">Tietosuojaseloste</a>';
			}
			?></span>
		</div>

		<!-- MESSAGES CONTAINER -->
		<div class="gemini-drawer-body" id="gemini-drawer-body">
			<div class="gemini-messages-list" id="gemini-messages-list" role="log" aria-live="polite">
				<!-- Dynamically populated by avatar-widget.js -->
			</div>

			<!-- STARTER SUGGESTION CHIPS -->
			<div class="gemini-starter-chips" id="gemini-starter-chips" aria-label="Esimerkkikysymykset">
				<!-- Dynamically populated -->
			</div>
		</div>

		<!-- DRAWER FOOTER / INPUT -->
		<div class="gemini-drawer-footer" role="region" aria-label="Keskusteluikkunan syöte">
			<form id="gemini-chat-form" class="gemini-chat-form">
				<!-- Microphone Status Indicator -->
				<div class="gemini-mic-status" id="gemini-mic-status" style="display:none;">
					<span class="mic-pulse-dot"></span>
					<span class="mic-status-text">Kuunnellaan... Puhu mikrofoniin</span>
					<button type="button" class="mic-cancel-btn" id="gemini-mic-cancel">&times;</button>
				</div>

				<div class="gemini-input-row">
					<!-- Voice Input (Mic) Button -->
					<?php if (!empty($settings['enable_voice_input'])): ?>
						<button type="button" id="gemini-btn-mic" class="gemini-input-btn mic-btn"
							title="Käytä puheentunnistusta" aria-label="Käynnistä puheentunnistus">
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
								stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
								<path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
								<line x1="12" y1="19" x2="12" y2="23"></line>
								<line x1="8" y1="23" x2="16" y2="23"></line>
							</svg>
						</button>
					<?php endif; ?>

					<!-- Text Input Area -->
					<div class="gemini-textarea-wrap">
						<textarea id="gemini-chat-input" class="gemini-chat-input" rows="1"
							maxlength="<?php echo absint($settings['max_input_chars']); ?>"
							placeholder="<?php echo esc_attr(('ar' === $current_lang) ? 'اسأل عن منتجات i4ware أو الخدمات أو خيارات الطلب...' : (('en' === $current_lang) ? 'Ask about i4ware products, services or orders...' : 'Kysy i4waren tuotteista, palveluista tai tilauksista...')); ?>"
							aria-label="Kirjoita kysymys i4waren AI-avustajalle"></textarea>
						<span class="gemini-char-count"
							id="gemini-char-count">0/<?php echo absint($settings['max_input_chars']); ?></span>
					</div>

					<!-- Send Button -->
					<button type="submit" id="gemini-btn-send" class="gemini-input-btn send-btn" title="Lähetä kysymys"
						aria-label="Lähetä">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
							stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<line x1="22" y1="2" x2="11" y2="13"></line>
							<polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
						</svg>
					</button>
				</div>
			</form>
		</div>

	</div>
</div>