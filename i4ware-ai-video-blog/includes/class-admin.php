<?php
/**
 * WordPress Admin UI, forms, OAuth 2.0 callback handler, and authenticated private video preview endpoint.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Admin {

	const CAPABILITY    = 'manage_options';
	const MENU_SLUG     = 'i4ware-aivb-new';
	const JOBS_SLUG     = 'i4ware-aivb-jobs';
	const SETTINGS_SLUG = 'i4ware-aivb-settings';

	/** @var I4ware_AIVB_Config */
	private $config;

	/** @var I4ware_AIVB_Database */
	private $db;

	/** @var I4ware_AIVB_Storage */
	private $storage;

	/** @var I4ware_AIVB_FFmpeg_Service */
	private $ffmpeg;

	/** @var I4ware_AIVB_YouTube_Client */
	private $youtube;

	/** @var I4ware_AIVB_Worker */
	private $worker;

	public function __construct(
		I4ware_AIVB_Config $config,
		I4ware_AIVB_Database $db,
		I4ware_AIVB_Storage $storage,
		I4ware_AIVB_FFmpeg_Service $ffmpeg,
		I4ware_AIVB_YouTube_Client $youtube,
		I4ware_AIVB_Worker $worker
	) {
		$this->config  = $config;
		$this->db      = $db;
		$this->storage = $storage;
		$this->ffmpeg  = $ffmpeg;
		$this->youtube = $youtube;
		$this->worker  = $worker;
	}

	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Secure form and callback handlers via admin-post.php.
		add_action( 'admin_post_i4ware_aivb_create_job', array( $this, 'handle_create_job' ) );
		add_action( 'admin_post_i4ware_aivb_approve_script', array( $this, 'handle_approve_script' ) );
		add_action( 'admin_post_i4ware_aivb_approve_upload', array( $this, 'handle_approve_upload' ) );
		add_action( 'admin_post_i4ware_aivb_resume_job', array( $this, 'handle_resume_job' ) );
		add_action( 'admin_post_i4ware_aivb_run_step_now', array( $this, 'handle_run_step_now' ) );
		add_action( 'admin_post_i4ware_aivb_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_i4ware_aivb_test_veo', array( $this, 'handle_test_veo' ) );
		add_action( 'admin_post_i4ware_aivb_youtube_connect', array( $this, 'handle_youtube_connect' ) );
		add_action( 'admin_post_i4ware_aivb_youtube_disconnect', array( $this, 'handle_youtube_disconnect' ) );
		add_action( 'admin_post_i4ware_aivb_youtube_oauth_callback', array( $this, 'handle_youtube_oauth_callback' ) );
		add_action( 'admin_post_i4ware_aivb_preview_video', array( $this, 'handle_preview_video' ) );
	}

	public function register_menus() {
		add_menu_page(
			__( 'i4ware AI Video Blog', I4WARE_AIVB_TEXT_DOMAIN ),
			__( 'i4ware AI Video Blog', I4WARE_AIVB_TEXT_DOMAIN ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_new_video_page' ),
			'dashicons-video-alt3',
			28
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Uusi video', I4WARE_AIVB_TEXT_DOMAIN ),
			__( 'Uusi video', I4WARE_AIVB_TEXT_DOMAIN ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_new_video_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Työt', I4WARE_AIVB_TEXT_DOMAIN ),
			__( 'Työt', I4WARE_AIVB_TEXT_DOMAIN ),
			self::CAPABILITY,
			self::JOBS_SLUG,
			array( $this, 'render_jobs_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Asetukset', I4WARE_AIVB_TEXT_DOMAIN ),
			__( 'Asetukset', I4WARE_AIVB_TEXT_DOMAIN ),
			self::CAPABILITY,
			self::SETTINGS_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'i4ware-aivb' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'i4ware-aivb-admin', I4WARE_AIVB_PLUGIN_URL . 'assets/css/admin.css', array(), I4WARE_AIVB_VERSION );
		wp_enqueue_script( 'i4ware-aivb-admin', I4WARE_AIVB_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), I4WARE_AIVB_VERSION, true );
		wp_localize_script(
			'i4ware-aivb-admin',
			'i4wareAivbAdmin',
			array(
				'mediaTitle'  => __( 'Valitse lähdekuva mediakirjastosta', I4WARE_AIVB_TEXT_DOMAIN ),
				'mediaButton' => __( 'Käytä kuvaa', I4WARE_AIVB_TEXT_DOMAIN ),
				'copiedText'  => __( 'Kopioitu leikepöydälle!', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
	}

	/* =========================================================================
	 * PAGE 1: UUSI VIDEO
	 * ========================================================================= */

	public function render_new_video_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Ei käyttöoikeutta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$default_privacy = (string) $this->config->get( 'youtube_default_privacy' );
		?>
		<div class="wrap i4aivb-wrap">
			<h1><?php esc_html_e( 'i4ware AI Video Blog — Uusi video', I4WARE_AIVB_TEXT_DOMAIN ); ?></h1>
			<?php $this->render_notices(); ?>
			<?php $this->render_simulation_banner(); ?>

			<div class="i4aivb-card">
				<p class="description">
					<?php esc_html_e( 'Syötä tuotteen tiedot ja videon tavoite. Lisäosa laatii ensin Gemini-käsikirjoituksen tarkistettavaksi ja muokattavaksi — maksullista Veo 3.1 -videogenerointia ei käynnistetä ennen hyväksyntääsi.', I4WARE_AIVB_TEXT_DOMAIN ); ?>
				</p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="i4aivb-form">
					<input type="hidden" name="action" value="i4ware_aivb_create_job" />
					<?php wp_nonce_field( 'i4ware_aivb_create_job' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="product_name"><?php esc_html_e( 'Tuotteen nimi *', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td><input type="text" id="product_name" name="product_name" class="regular-text" required placeholder="esim. Timesheet for Jira" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="product_url"><?php esc_html_e( 'Verkkosivun URL-osoite *', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td>
								<input type="url" id="product_url" name="product_url" class="regular-text" required placeholder="https://www.i4ware.fi/..." />
								<p class="description"><?php esc_html_e( 'Käsitellään lähdeviitteenä ja CTA-linkkinä. Väitteet pidetään alla antamissasi tiedoissa.', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="topic_goal"><?php esc_html_e( 'Videon aihe ja tavoite *', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td>
								<textarea id="topic_goal" name="topic_goal" rows="4" class="large-text" required placeholder="<?php esc_attr_e( 'Kuvaa keskeiset ominaisuudet, ratkaistava ongelma ja tavoite…', I4WARE_AIVB_TEXT_DOMAIN ); ?>"></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="target_audience"><?php esc_html_e( 'Kohdeyleisö', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td><input type="text" id="target_audience" name="target_audience" class="regular-text" placeholder="esim. IT-johtajat, projektipäälliköt ja SaaS-tiimit" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="language"><?php esc_html_e( 'Julkaisukieli', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td>
								<select id="language" name="language">
									<option value="fi"><?php esc_html_e( 'Suomi (FI)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
									<option value="en"><?php esc_html_e( 'English (EN)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
									<option value="sv"><?php esc_html_e( 'Svenska (SV)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="clip_count"><?php esc_html_e( 'Klippien määrä (à 8 s, 16:9 1080p)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td>
								<input type="number" id="clip_count" name="clip_count" min="1" max="6" value="2" class="small-text" />
								<p class="description"><?php esc_html_e( '1 klippi = 8 s (ei vaadi yhdistämistä). 2–6 klippiä yhdistetään FFmpegillä yhdeksi 1920×1080 MP4 -videoksi.', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="source_image_id"><?php esc_html_e( 'Valinnainen lähdekuva (Mediakirjasto)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td>
								<input type="hidden" id="source_image_id" name="source_image_id" value="0" />
								<div id="i4aivb-source-preview" class="i4aivb-img-preview"></div>
								<button type="button" class="button" id="i4aivb-pick-media"><?php esc_html_e( 'Valitse kuva mediakirjastosta', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
								<button type="button" class="button" id="i4aivb-clear-media" style="display:none;"><?php esc_html_e( 'Poista kuva', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
								<p style="margin-top:8px;">
									<label>
										<input type="checkbox" name="source_image_is_screenshot" value="1" />
										<?php esc_html_e( 'Lähdekuva on tuotekuvakaappaus (pyydä Veo-promptissa säilyttämään käyttöliittymä ja tekstit mahdollisimman tarkasti)', I4WARE_AIVB_TEXT_DOMAIN ); ?>
									</label>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cta_text"><?php esc_html_e( 'Toimintakehote (CTA)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td><input type="text" id="cta_text" name="cta_text" class="regular-text" placeholder="esim. Kokeile maksutta 30 päivää" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="youtube_privacy"><?php esc_html_e( 'YouTube-näkyvyys (oletus: Yksityinen)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
							<td>
								<select id="youtube_privacy" name="youtube_privacy">
									<option value="private" <?php selected( $default_privacy, 'private' ); ?>><?php esc_html_e( 'Yksityinen (private)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
									<option value="unlisted" <?php selected( $default_privacy, 'unlisted' ); ?>><?php esc_html_e( 'Piilotettu (unlisted)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
									<option value="public" <?php selected( $default_privacy, 'public' ); ?>><?php esc_html_e( 'Julkinen (public)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								</select>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Luo työ ja laadi käsikirjoitus', I4WARE_AIVB_TEXT_DOMAIN ) ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/* =========================================================================
	 * PAGE 2: TYÖT (LIST & DETAIL)
	 * ========================================================================= */

	public function render_jobs_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Ei käyttöoikeutta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$job_id = isset( $_GET['job_id'] ) ? absint( $_GET['job_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $job_id > 0 ) {
			$this->render_single_job_page( $job_id );
			return;
		}

		$jobs = $this->db->list_jobs( 50 );
		?>
		<div class="wrap i4aivb-wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'i4ware AI Video Blog — Työt', I4WARE_AIVB_TEXT_DOMAIN ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>" class="page-title-action"><?php esc_html_e( 'Uusi video', I4WARE_AIVB_TEXT_DOMAIN ); ?></a>
			<hr class="wp-header-end" />

			<?php $this->render_notices(); ?>
			<?php $this->render_simulation_banner(); ?>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:60px;">ID</th>
						<th><?php esc_html_e( 'Tuote', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<th><?php esc_html_e( 'Kieli / Klipit', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<th><?php esc_html_e( 'Tila', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<th><?php esc_html_e( 'YouTube & Luonnos', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<th><?php esc_html_e( 'Päivitetty', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<th><?php esc_html_e( 'Toiminnot', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $jobs ) ) : ?>
						<tr>
							<td colspan="7"><?php esc_html_e( 'Ei vielä videotyötä. Luo ensimmäinen kohdasta Uusi video.', I4WARE_AIVB_TEXT_DOMAIN ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $jobs as $job ) : ?>
							<tr>
								<td><strong>#<?php echo (int) $job['id']; ?></strong></td>
								<td>
									<a href="<?php echo esc_url( $this->job_url( $job['id'] ) ); ?>"><strong><?php echo esc_html( $job['product_name'] ); ?></strong></a>
									<?php if ( ! empty( $job['is_simulated'] ) ) : ?>
										<span class="i4aivb-badge i4aivb-badge-sim"><?php esc_html_e( 'TESTITILA', I4WARE_AIVB_TEXT_DOMAIN ); ?></span>
									<?php endif; ?>
									<div class="row-actions"><span><?php echo esc_html( $job['step_message'] ); ?></span></div>
								</td>
								<td><?php echo esc_html( strtoupper( (string) $job['language'] ) . ' / ' . (int) $job['clip_count'] . ' × 8 s' ); ?></td>
								<td><span class="i4aivb-status i4aivb-status-<?php echo esc_attr( $job['status'] ); ?>"><?php echo esc_html( $this->status_label( $job['status'] ) ); ?></span></td>
								<td>
									<?php if ( ! empty( $job['youtube_video_url'] ) ) : ?>
										<div><a href="<?php echo esc_url( $job['youtube_video_url'] ); ?>" target="_blank" rel="noopener noreferrer">YouTube</a> (<?php echo esc_html( $this->privacy_label( $job['youtube_actual_privacy'] ?: $job['youtube_privacy'] ) ); ?>)</div>
									<?php endif; ?>
									<?php if ( ! empty( $job['wp_post_id'] ) ) : ?>
										<div><a href="<?php echo esc_url( get_edit_post_link( (int) $job['wp_post_id'] ) ); ?>"><?php printf( esc_html__( 'Luonnos #%d', I4WARE_AIVB_TEXT_DOMAIN ), (int) $job['wp_post_id'] ); ?></a></div>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( (string) $job['updated_at'] ); ?></td>
								<td><a class="button button-small" href="<?php echo esc_url( $this->job_url( $job['id'] ) ); ?>"><?php esc_html_e( 'Avaa', I4WARE_AIVB_TEXT_DOMAIN ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private function render_single_job_page( $job_id ) {
		$job = $this->db->get_job( $job_id );
		if ( ! $job ) {
			echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'Työtä ei löytynyt.', I4WARE_AIVB_TEXT_DOMAIN ) . '</p></div></div>';
			return;
		}

		$script     = is_array( $job['script'] ) ? $job['script'] : array();
		$video_meta = is_array( $job['final_video_meta'] ) ? $job['final_video_meta'] : array();
		$has_video  = '' !== (string) $job['final_video_path'] && I4ware_AIVB_Storage::file_is_readable( (string) $job['final_video_path'] );
		$is_active  = in_array( $job['status'], array( 'script_queued', 'video_queued', 'video_generating', 'video_merging', 'upload_queued', 'uploading', 'creating_draft' ), true );
		?>
		<div class="wrap i4aivb-wrap">
			<h1>
				<?php printf( esc_html__( 'Videotyö #%1$d: %2$s', I4WARE_AIVB_TEXT_DOMAIN ), (int) $job['id'], esc_html( $job['product_name'] ) ); ?>
				<span class="i4aivb-status i4aivb-status-<?php echo esc_attr( $job['status'] ); ?>"><?php echo esc_html( $this->status_label( $job['status'] ) ); ?></span>
				<?php if ( ! empty( $job['is_simulated'] ) ) : ?>
					<span class="i4aivb-badge i4aivb-badge-sim"><?php esc_html_e( 'SIMULOITU TESTITYÖ', I4WARE_AIVB_TEXT_DOMAIN ); ?></span>
				<?php endif; ?>
			</h1>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::JOBS_SLUG ) ); ?>">&larr; <?php esc_html_e( 'Takaisin työhakemistoon', I4WARE_AIVB_TEXT_DOMAIN ); ?></a></p>

			<?php $this->render_notices(); ?>
			<?php $this->render_simulation_banner( ! empty( $job['is_simulated'] ) ); ?>

			<?php if ( ! empty( $job['last_error'] ) ) : ?>
				<div class="notice notice-error">
					<p><strong><?php esc_html_e( 'Viimeisin virhe:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <?php echo esc_html( $job['last_error'] ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $job['uncertain_paid_state'] ) ) : ?>
				<div class="notice notice-warning">
					<p><strong><?php esc_html_e( 'Huomio — Maksullisen pyynnön tulos jäi epäselväksi:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong>
					<?php esc_html_e( 'Automaattista uudelleenyritystä ei tehty kaksoislaskutuksen estämiseksi. Tarkista Google Cloud Consolen Vertex AI -operaatiot ennen uuden pyynnön vahvistamista.', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:10px;">
						<input type="hidden" name="action" value="i4ware_aivb_resume_job" />
						<input type="hidden" name="job_id" value="<?php echo (int) $job['id']; ?>" />
						<input type="hidden" name="confirm_uncertain" value="1" />
						<?php wp_nonce_field( 'i4ware_aivb_resume_job_' . $job['id'] ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Olen tarkistanut tilan — jatka työtä', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
					</form>
				</div>
			<?php endif; ?>

			<div class="i4aivb-card">
				<h2><?php esc_html_e( 'Työn yhteenveto ja taustasuoritus', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
				<p><strong><?php esc_html_e( 'Tilan kuvaus:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <?php echo esc_html( $job['step_message'] ); ?></p>
				<p>
					<strong><?php esc_html_e( 'URL:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <a href="<?php echo esc_url( $job['product_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $job['product_url'] ); ?></a> &nbsp;|&nbsp;
					<strong><?php esc_html_e( 'Kieli:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <?php echo esc_html( strtoupper( $job['language'] ) ); ?> &nbsp;|&nbsp;
					<strong><?php esc_html_e( 'Klipit:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <?php echo (int) $job['clip_count']; ?> × 8 s
				</p>

				<div class="i4aivb-actions-row">
					<?php if ( $is_active ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
							<input type="hidden" name="action" value="i4ware_aivb_run_step_now" />
							<input type="hidden" name="job_id" value="<?php echo (int) $job['id']; ?>" />
							<?php wp_nonce_field( 'i4ware_aivb_run_step_now_' . $job['id'] ); ?>
							<button type="submit" class="button button-secondary"><?php esc_html_e( 'Aja seuraava taustavaihe nyt', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
						</form>
					<?php endif; ?>

					<?php if ( in_array( $job['status'], array( 'failed', 'merge_failed', 'completed' ), true ) && empty( $job['uncertain_paid_state'] ) ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
							<input type="hidden" name="action" value="i4ware_aivb_resume_job" />
							<input type="hidden" name="job_id" value="<?php echo (int) $job['id']; ?>" />
							<?php wp_nonce_field( 'i4ware_aivb_resume_job_' . $job['id'] ); ?>
							<button type="submit" class="button">
								<?php
								if ( 'merge_failed' === $job['status'] ) {
									esc_html_e( 'Yritä FFmpeg-yhdistämistä uudelleen (klipit säilytetty)', I4WARE_AIVB_TEXT_DOMAIN );
								} elseif ( 'completed' === $job['status'] ) {
									esc_html_e( 'Päivitä olemassa oleva luonnos (ei uutta latausta)', I4WARE_AIVB_TEXT_DOMAIN );
								} else {
									esc_html_e( 'Jatka keskeneräisestä vaiheesta', I4WARE_AIVB_TEXT_DOMAIN );
								}
								?>
							</button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( ! empty( $job['youtube_video_url'] ) || ! empty( $job['wp_post_id'] ) ) : ?>
				<div class="i4aivb-card i4aivb-card-success">
					<h2><?php esc_html_e( 'Julkaisutiedot — YouTube & WordPress-luonnos', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
					<?php if ( ! empty( $job['youtube_video_url'] ) ) : ?>
						<?php $actual_privacy = $job['youtube_actual_privacy'] ?: $job['youtube_privacy']; ?>
						<p>
							<strong><?php esc_html_e( 'YouTube-video:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong>
							<a href="<?php echo esc_url( $job['youtube_video_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $job['youtube_video_url'] ); ?></a>
						</p>
						<p>
							<strong><?php esc_html_e( 'YouTuben palauttama toteutunut näkyvyys:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong>
							<span class="i4aivb-badge"><?php echo esc_html( $this->privacy_label( $actual_privacy ) ); ?></span>
						</p>
						<?php if ( 'private' === $actual_privacy ) : ?>
							<div class="notice notice-info inline">
								<p><?php esc_html_e( 'Video on tällä hetkellä Yksityinen. Blogin yleisö voi katsoa upotetun videon vasta, kun vaihdat sen näkyvyyden YouTube Studiossa Piilotetuksi (Unlisted) tai Julkiseksi (Public).', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
							</div>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( ! empty( $job['wp_post_id'] ) ) : ?>
						<p>
							<strong><?php esc_html_e( 'WordPress-artikkelin luonnos:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong>
							<a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( (int) $job['wp_post_id'] ) ); ?>">
								<?php printf( esc_html__( 'Avaa luonnos #%d muokattavaksi', I4WARE_AIVB_TEXT_DOMAIN ), (int) $job['wp_post_id'] ); ?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $has_video && in_array( $job['status'], array( 'awaiting_video_approval', 'upload_queued', 'uploading', 'failed' ), true ) ) : ?>
				<?php
				$preview_url = wp_nonce_url(
					admin_url( 'admin-post.php?action=i4ware_aivb_preview_video&job_id=' . (int) $job['id'] ),
					'i4ware_aivb_preview_' . (int) $job['id']
				);
				?>
				<div class="i4aivb-card">
					<h2><?php esc_html_e( 'Valmiin Full HD -videon esikatselu ja YouTube-latauksen hyväksyntä', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
					<?php if ( ! empty( $video_meta ) ) : ?>
						<p>
							<strong><?php esc_html_e( 'FFprobe-varmennus:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong>
							<?php
							printf(
								esc_html__( '%1$d×%2$d | Ääni: %3$s | Kesto: %4$s s | Videokoodekki: %5$s | Äänikoodekki: %6$s', I4WARE_AIVB_TEXT_DOMAIN ),
								(int) ( $video_meta['width'] ?? 0 ),
								(int) ( $video_meta['height'] ?? 0 ),
								! empty( $video_meta['has_audio'] ) ? esc_html__( 'Kyllä', I4WARE_AIVB_TEXT_DOMAIN ) : esc_html__( 'Ei', I4WARE_AIVB_TEXT_DOMAIN ),
								esc_html( (string) ( $video_meta['duration'] ?? '?' ) ),
								esc_html( (string) ( $video_meta['video_codec'] ?? '-' ) ),
								esc_html( (string) ( $video_meta['audio_codec'] ?? '-' ) )
							);
							?>
						</p>
					<?php endif; ?>

					<div class="i4aivb-video-box">
						<video controls preload="metadata" style="max-width:720px;width:100%;background:#000;">
							<source src="<?php echo esc_url( $preview_url ); ?>" type="video/mp4" />
							<?php esc_html_e( 'Selaimesi ei tue HTML5-videon toistoa.', I4WARE_AIVB_TEXT_DOMAIN ); ?>
						</video>
					</div>

					<?php if ( 'awaiting_video_approval' === $job['status'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
							<input type="hidden" name="action" value="i4ware_aivb_approve_upload" />
							<input type="hidden" name="job_id" value="<?php echo (int) $job['id']; ?>" />
							<?php wp_nonce_field( 'i4ware_aivb_approve_upload_' . $job['id'] ); ?>
							<label for="approve_youtube_privacy"><strong><?php esc_html_e( 'YouTube-näkyvyys:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong></label>
							<select id="approve_youtube_privacy" name="youtube_privacy">
								<option value="private" <?php selected( $job['youtube_privacy'], 'private' ); ?>><?php esc_html_e( 'Yksityinen (oletus)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								<option value="unlisted" <?php selected( $job['youtube_privacy'], 'unlisted' ); ?>><?php esc_html_e( 'Piilotettu', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								<option value="public" <?php selected( $job['youtube_privacy'], 'public' ); ?>><?php esc_html_e( 'Julkinen', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
							</select>
							<button type="submit" class="button button-primary" style="margin-left:8px;">
								<?php esc_html_e( 'Hyväksy video, lataa YouTubeen ja luo luonnos', I4WARE_AIVB_TEXT_DOMAIN ); ?>
							</button>
						</form>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $script ) ) : ?>
				<?php $editable = ( 'awaiting_script_approval' === $job['status'] ); ?>
				<div class="i4aivb-card">
					<h2><?php esc_html_e( 'Käsikirjoitus, Veo 3.1 -promptit ja julkaisutekstit', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="i4ware_aivb_approve_script" />
						<input type="hidden" name="job_id" value="<?php echo (int) $job['id']; ?>" />
						<?php wp_nonce_field( 'i4ware_aivb_approve_script_' . $job['id'] ); ?>

						<h3><?php esc_html_e( 'Klipit (16:9, 1080p, 8 s / klippi)', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3>
						<?php foreach ( (array) ( $script['clips'] ?? array() ) as $i => $clip ) : ?>
							<div class="i4aivb-clip-box">
								<h4><?php printf( esc_html__( 'Klippi %d', I4WARE_AIVB_TEXT_DOMAIN ), $i + 1 ); ?></h4>
								<p>
									<label><strong><?php esc_html_e( 'Kohtauksen kuvaus', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong></label><br />
									<textarea name="clips[<?php echo (int) $i; ?>][scene_description]" rows="2" class="large-text" <?php disabled( ! $editable ); ?>><?php echo esc_textarea( (string) ( $clip['scene_description'] ?? '' ) ); ?></textarea>
								</p>
								<p>
									<label><strong><?php esc_html_e( 'Englanninkielinen Veo 3.1 -prompti', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong></label><br />
									<textarea name="clips[<?php echo (int) $i; ?>][veo_prompt_en]" rows="3" class="large-text" <?php disabled( ! $editable ); ?>><?php echo esc_textarea( (string) ( $clip['veo_prompt_en'] ?? '' ) ); ?></textarea>
								</p>
								<p>
									<label><strong><?php esc_html_e( 'Puheteksti (valittu julkaisukieli)', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong></label><br />
									<textarea name="clips[<?php echo (int) $i; ?>][voiceover_text]" rows="2" class="large-text" <?php disabled( ! $editable ); ?>><?php echo esc_textarea( (string) ( $clip['voiceover_text'] ?? '' ) ); ?></textarea>
								</p>
							</div>
						<?php endforeach; ?>

						<h3><?php esc_html_e( 'YouTube-metatiedot', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3>
						<table class="form-table">
							<tr>
								<th><label><?php esc_html_e( 'YouTube-otsikko', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
								<td><input type="text" name="youtube_title" class="large-text" value="<?php echo esc_attr( (string) ( $script['youtube']['title'] ?? '' ) ); ?>" <?php disabled( ! $editable ); ?> /></td>
							</tr>
							<tr>
								<th><label><?php esc_html_e( 'YouTube-kuvaus', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
								<td><textarea name="youtube_description" rows="4" class="large-text" <?php disabled( ! $editable ); ?>><?php echo esc_textarea( (string) ( $script['youtube']['description'] ?? '' ) ); ?></textarea></td>
							</tr>
							<tr>
								<th><label><?php esc_html_e( 'YouTube-tagit (pilkulla eroteltuna)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
								<td><input type="text" name="youtube_tags" class="large-text" value="<?php echo esc_attr( implode( ', ', (array) ( $script['youtube']['tags'] ?? array() ) ) ); ?>" <?php disabled( ! $editable ); ?> /></td>
							</tr>
						</table>

						<h3><?php esc_html_e( 'Blogiartikkelin tekstit', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3>
						<table class="form-table">
							<tr>
								<th><label><?php esc_html_e( 'Blogin otsikko', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
								<td><input type="text" name="blog_title" class="large-text" value="<?php echo esc_attr( (string) ( $script['blog']['title'] ?? '' ) ); ?>" <?php disabled( ! $editable ); ?> /></td>
							</tr>
							<tr>
								<th><label><?php esc_html_e( 'Ingressi', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
								<td><textarea name="blog_lead" rows="3" class="large-text" <?php disabled( ! $editable ); ?>><?php echo esc_textarea( (string) ( $script['blog']['lead'] ?? '' ) ); ?></textarea></td>
							</tr>
							<tr>
								<th><label><?php esc_html_e( 'Sisältö (HTML)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
								<td><textarea name="blog_content_html" rows="8" class="large-text" <?php disabled( ! $editable ); ?>><?php echo esc_textarea( (string) ( $script['blog']['content_html'] ?? '' ) ); ?></textarea></td>
							</tr>
						</table>

						<?php if ( $editable ) : ?>
							<p class="submit">
								<button type="submit" name="submit_mode" value="save_only" class="button"><?php esc_html_e( 'Tallenna muutokset (ei vielä generointia)', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
								<button type="submit" name="submit_mode" value="approve_and_generate" class="button button-primary">
									<?php esc_html_e( 'Hyväksy käsikirjoitus ja käynnistä Full HD -videon generointi', I4WARE_AIVB_TEXT_DOMAIN ); ?>
								</button>
							</p>
						<?php endif; ?>
					</form>
				</div>
			<?php endif; ?>

			<div class="i4aivb-card">
				<h2><?php esc_html_e( 'Tapahtumaloki (tunnukset suodatettu)', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
				<?php if ( empty( $job['logs'] ) ) : ?>
					<p><?php esc_html_e( 'Ei lokimerkintöjä.', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th style="width:170px;"><?php esc_html_e( 'Aikaleima (UTC)', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
								<th style="width:90px;"><?php esc_html_e( 'Taso', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
								<th><?php esc_html_e( 'Viesti', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( array_reverse( $job['logs'] ) as $entry ) : ?>
								<tr>
									<td><?php echo esc_html( (string) ( $entry['time'] ?? '' ) ); ?></td>
									<td><code><?php echo esc_html( strtoupper( (string) ( $entry['level'] ?? 'INFO' ) ) ); ?></code></td>
									<td><?php echo esc_html( (string) ( $entry['message'] ?? '' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/* =========================================================================
	 * PAGE 3: ASETUKSET
	 * ========================================================================= */

	public function render_settings_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Ei käyttöoikeutta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$preflight    = $this->ffmpeg->preflight_check();
		$storage_info = $this->storage->get_storage_info();
		$redirect_uri = $this->config->get_youtube_redirect_uri();
		$yt_connected = $this->youtube->is_connected();
		?>
		<div class="wrap i4aivb-wrap">
			<h1><?php esc_html_e( 'i4ware AI Video Blog — Asetukset', I4WARE_AIVB_TEXT_DOMAIN ); ?></h1>
			<?php $this->render_notices(); ?>
			<?php $this->render_simulation_banner(); ?>

			<div class="i4aivb-card">
				<h2><?php esc_html_e( 'YouTube-kanavan yhteys (OAuth 2.0)', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
				<p>
					<strong><?php esc_html_e( 'Google Cloud Consoleen rekisteröitävä täsmällinen HTTPS-paluuosoite (Authorized redirect URI):', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong><br />
					<code id="i4aivb-redirect-uri"><?php echo esc_html( $redirect_uri ); ?></code>
					<button type="button" class="button button-small" id="i4aivb-copy-redirect"><?php esc_html_e( 'Kopioi', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
				</p>
				<p>
					<strong><?php esc_html_e( 'Tila:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong>
					<?php if ( $yt_connected ) : ?>
						<span class="i4aivb-badge i4aivb-badge-ok"><?php esc_html_e( 'Yhdistetty (youtube.upload)', I4WARE_AIVB_TEXT_DOMAIN ); ?></span>
					<?php else : ?>
						<span class="i4aivb-badge"><?php esc_html_e( 'Ei yhdistetty', I4WARE_AIVB_TEXT_DOMAIN ); ?></span>
					<?php endif; ?>
				</p>
				<div class="i4aivb-actions-row">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
						<input type="hidden" name="action" value="i4ware_aivb_youtube_connect" />
						<?php wp_nonce_field( 'i4ware_aivb_youtube_connect' ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Yhdistä YouTube-kanava', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
					</form>
					<?php if ( $yt_connected ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
							<input type="hidden" name="action" value="i4ware_aivb_youtube_disconnect" />
							<?php wp_nonce_field( 'i4ware_aivb_youtube_disconnect' ); ?>
							<button type="submit" class="button"><?php esc_html_e( 'Katkaise YouTube-yhteys', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="i4aivb-card">
				<input type="hidden" name="action" value="i4ware_aivb_save_settings" />
				<?php wp_nonce_field( 'i4ware_aivb_save_settings' ); ?>

				<h2><?php esc_html_e( 'Testitila, API-asetukset ja ympäristö', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Kaikki tunnukset voidaan määritellä turvallisesti myös palvelimen ympäristömuuttujilla tai wp-config.php-vakioilla (I4WARE_AIVB_*). Salaisuuksia ei koskaan näytetä selväkielisinä lomakkeella tai lokeissa.', I4WARE_AIVB_TEXT_DOMAIN ); ?>
				</p>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Simulaatio- / testitila', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="simulation_mode" value="1" <?php checked( $this->config->is_simulation_mode() ); ?> />
								<?php esc_html_e( 'Käytä simuloituja API-vastauksia (ei Gemini/Veo-kuluja, ei oikeaa YouTube-latausta)', I4WARE_AIVB_TEXT_DOMAIN ); ?>
							</label>
							<?php $this->render_source_badge( 'simulation_mode' ); ?>
						</td>
					</tr>

					<tr><th colspan="2"><h3><?php esc_html_e( 'Gemini Developer API (Käsikirjoitus)', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3></th></tr>
					<tr>
						<th scope="row"><label for="gemini_api_key"><?php esc_html_e( 'Gemini API -avain', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="password" id="gemini_api_key" name="gemini_api_key" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== (string) $this->config->get( 'gemini_api_key' ) ? '•••••••• (asetettu)' : 'AIza...' ); ?>" />
							<?php $this->render_source_badge( 'gemini_api_key' ); ?>
							<p class="description"><code>I4WARE_AIVB_GEMINI_API_KEY</code></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gemini_model"><?php esc_html_e( 'Gemini-tekstimallin tunnus', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="gemini_model" name="gemini_model" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'gemini_model' ) ); ?>" placeholder="gemini-3.5-flash-lite" />
							<?php $this->render_source_badge( 'gemini_model' ); ?>
							<p class="description"><?php esc_html_e( 'Oletus: gemini-3.5-flash-lite (varamallit: gemini-3.5-flash, gemini-3.8-flash)', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>

					<tr><th colspan="2"><h3><?php esc_html_e( 'Google Cloud Vertex AI / Gemini API — Veo 3.1', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3></th></tr>
					<?php
					$sa_preview      = $this->config->get_gcp_service_account();
					$sa_email_view   = ( is_array( $sa_preview ) && ! empty( $sa_preview['client_email'] ) ) ? (string) $sa_preview['client_email'] : '';
					$sa_project_view = ( is_array( $sa_preview ) && ! empty( $sa_preview['project_id'] ) ) ? (string) $sa_preview['project_id'] : '';
					$cfg_project     = trim( (string) $this->config->get( 'gcp_project_id' ) );
					$eff_project     = '' !== $cfg_project ? $cfg_project : $sa_project_view;
					?>
					<tr>
						<th scope="row"><label for="veo_provider"><?php esc_html_e( 'Veo 3.1 API -rajapinta', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<select id="veo_provider" name="veo_provider">
								<option value="vertex_ai" <?php selected( $this->config->get( 'veo_provider' ), 'vertex_ai' ); ?>><?php esc_html_e( 'Google Cloud Vertex AI (Service Account, suositeltu)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								<option value="auto" <?php selected( $this->config->get( 'veo_provider' ), 'auto' ); ?>><?php esc_html_e( 'Automaattinen (Vertex AI → varalla Gemini Developer API)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								<option value="gemini_api" <?php selected( $this->config->get( 'veo_provider' ), 'gemini_api' ); ?>><?php esc_html_e( 'Gemini Developer API (Google AI Studio -avain)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
							</select>
							<?php $this->render_source_badge( 'veo_provider' ); ?>
						</td>
					</tr>
					<?php if ( '' !== $sa_email_view ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Aktiivinen Service Account & IAM', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<td>
							<p style="margin-top:0;">
								<strong><?php esc_html_e( 'Service Account:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <code><?php echo esc_html( $sa_email_view ); ?></code><br />
								<?php if ( '' !== $sa_project_view ) : ?>
									<strong><?php esc_html_e( 'JSON-avaimen Project ID:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <code><?php echo esc_html( $sa_project_view ); ?></code>
								<?php endif; ?>
							</p>
							<?php if ( '' !== $cfg_project && '' !== $sa_project_view && $cfg_project !== $sa_project_view ) : ?>
								<div class="notice notice-warning inline" style="margin:6px 0;"><p>
									<?php
									printf(
										esc_html__( 'Varoitus: Asetettu Project ID (%1$s) eroaa Service Account JSON:n projektista (%2$s). Tämä aiheuttaa usein 403 Permission denied -virheen.', I4WARE_AIVB_TEXT_DOMAIN ),
										'<code>' . esc_html( $cfg_project ) . '</code>',
										'<code>' . esc_html( $sa_project_view ) . '</code>'
									);
									?>
								</p></div>
							<?php endif; ?>
							<p class="description">
								<?php esc_html_e( 'Vaadittu IAM-rooli Vertex AI Veo 3.1:lle:', I4WARE_AIVB_TEXT_DOMAIN ); ?>
								<strong>Vertex AI User</strong> (<code>roles/aiplatform.user</code>)
								<?php if ( '' !== $eff_project ) : ?>
									— <a href="<?php echo esc_url( 'https://console.cloud.google.com/iam-admin/iam?project=' . rawurlencode( $eff_project ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Avaa Google Cloud IAM →', I4WARE_AIVB_TEXT_DOMAIN ); ?></a>
								<?php endif; ?>
							</p>
						</td>
					</tr>
					<?php endif; ?>
					<tr>
						<th scope="row"><label for="gcp_project_id"><?php esc_html_e( 'Google Cloud Project ID', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="gcp_project_id" name="gcp_project_id" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'gcp_project_id' ) ); ?>" placeholder="<?php echo esc_attr( $sa_project_view ?: 'esim. i4ware-video-blog' ); ?>" />
							<?php $this->render_source_badge( 'gcp_project_id' ); ?>
							<p class="description"><?php esc_html_e( 'Jos jätät tyhjäksi, käytetään automaattisesti Service Account JSON -tiedoston project_id-arvoa.', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gcp_location"><?php esc_html_e( 'Vertex AI -alue (Location)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="gcp_location" name="gcp_location" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'gcp_location' ) ); ?>" />
							<?php $this->render_source_badge( 'gcp_location' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="veo_model"><?php esc_html_e( 'Veo-mallin tunnus', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="veo_model" name="veo_model" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'veo_model' ) ); ?>" />
							<?php $this->render_source_badge( 'veo_model' ); ?>
							<p class="description"><?php esc_html_e( 'Oletus: veo-3.1-generate-001', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gcp_sa_json_path"><?php esc_html_e( 'Service Account JSON -polku (suositeltu)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="gcp_sa_json_path" name="gcp_sa_json_path" class="large-text" value="<?php echo esc_attr( (string) $this->config->get( 'gcp_sa_json_path' ) ); ?>" placeholder="/etc/i4ware-secrets/gcp-veo-sa.json" />
							<?php $this->render_source_badge( 'gcp_sa_json_path' ); ?>
							<p class="description"><?php esc_html_e( 'Sijoita JSON-tiedosto julkisen web-juuren ulkopuolelle tai käytä vakiota I4WARE_AIVB_GCP_SA_JSON_PATH.', I4WARE_AIVB_TEXT_DOMAIN ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gcp_sa_json"><?php esc_html_e( 'Tai liitä Service Account JSON (tallennetaan salattuna)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<textarea id="gcp_sa_json" name="gcp_sa_json" rows="3" class="large-text" placeholder="<?php echo esc_attr( '' !== (string) $this->config->get( 'gcp_sa_json' ) ? '•••••••• (salattu JSON tallennettu — jätä tyhjäksi säilyttääksesi)' : '{"type":"service_account",...}' ); ?>"></textarea>
							<?php $this->render_source_badge( 'gcp_sa_json' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gcs_storage_uri"><?php esc_html_e( 'Valinnainen GCS-tallennuspolku (gs://)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="gcs_storage_uri" name="gcs_storage_uri" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'gcs_storage_uri' ) ); ?>" placeholder="gs://my-bucket/veo-outputs/" />
							<?php $this->render_source_badge( 'gcs_storage_uri' ); ?>
						</td>
					</tr>

					<tr><th colspan="2"><h3><?php esc_html_e( 'YouTube Data API v3', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3></th></tr>
					<tr>
						<th scope="row"><label for="youtube_client_id"><?php esc_html_e( 'OAuth Client ID', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="youtube_client_id" name="youtube_client_id" class="large-text" value="<?php echo esc_attr( (string) $this->config->get( 'youtube_client_id' ) ); ?>" />
							<?php $this->render_source_badge( 'youtube_client_id' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="youtube_client_secret"><?php esc_html_e( 'OAuth Client Secret', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="password" id="youtube_client_secret" name="youtube_client_secret" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== (string) $this->config->get( 'youtube_client_secret' ) ? '•••••••• (asetettu)' : '' ); ?>" />
							<?php $this->render_source_badge( 'youtube_client_secret' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="youtube_default_privacy"><?php esc_html_e( 'Oletusnäkyvyys YouTubessa', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<select id="youtube_default_privacy" name="youtube_default_privacy">
								<option value="private" <?php selected( $this->config->get( 'youtube_default_privacy' ), 'private' ); ?>><?php esc_html_e( 'Yksityinen (private)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								<option value="unlisted" <?php selected( $this->config->get( 'youtube_default_privacy' ), 'unlisted' ); ?>><?php esc_html_e( 'Piilotettu (unlisted)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
								<option value="public" <?php selected( $this->config->get( 'youtube_default_privacy' ), 'public' ); ?>><?php esc_html_e( 'Julkinen (public)', I4WARE_AIVB_TEXT_DOMAIN ); ?></option>
							</select>
						</td>
					</tr>

					<tr><th colspan="2"><h3><?php esc_html_e( 'FFmpeg, FFprobe & yksityinen tallennushakemisto', I4WARE_AIVB_TEXT_DOMAIN ); ?></h3></th></tr>
					<tr>
						<th scope="row"><label for="ffmpeg_binary"><?php esc_html_e( 'FFmpeg-binääripolku', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td><input type="text" id="ffmpeg_binary" name="ffmpeg_binary" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'ffmpeg_binary' ) ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ffprobe_binary"><?php esc_html_e( 'FFprobe-binääripolku', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td><input type="text" id="ffprobe_binary" name="ffprobe_binary" class="regular-text" value="<?php echo esc_attr( (string) $this->config->get( 'ffprobe_binary' ) ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="storage_dir"><?php esc_html_e( 'Yksityinen työhakemisto (julkisen web-juuren ulkopuolella)', I4WARE_AIVB_TEXT_DOMAIN ); ?></label></th>
						<td>
							<input type="text" id="storage_dir" name="storage_dir" class="large-text" value="<?php echo esc_attr( (string) $this->config->get( 'storage_dir' ) ); ?>" placeholder="<?php echo esc_attr( $storage_info['path'] ); ?>" />
							<p class="description">
								<?php
								printf(
									esc_html__( 'Aktiivinen polku: %1$s | Web-juuren ulkopuolella: %2$s | Kirjoitettavissa: %3$s', I4WARE_AIVB_TEXT_DOMAIN ),
									'<code>' . esc_html( $storage_info['path'] ) . '</code>',
									$storage_info['outside_webroot'] ? esc_html__( 'Kyllä', I4WARE_AIVB_TEXT_DOMAIN ) : esc_html__( 'Ei (suojattu .htaccessilla)', I4WARE_AIVB_TEXT_DOMAIN ),
									$storage_info['writable'] ? esc_html__( 'Kyllä', I4WARE_AIVB_TEXT_DOMAIN ) : esc_html__( 'Ei', I4WARE_AIVB_TEXT_DOMAIN )
								);
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Väliaikaisten tiedostojen siivous', I4WARE_AIVB_TEXT_DOMAIN ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="cleanup_temp_on_done" value="1" <?php checked( (bool) $this->config->get( 'cleanup_temp_on_done' ) ); ?> />
								<?php esc_html_e( 'Poista väliaikaiset videot ja lähdekuvan työkopio automaattisesti työn valmistuttua', I4WARE_AIVB_TEXT_DOMAIN ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Tallenna asetukset', I4WARE_AIVB_TEXT_DOMAIN ) ); ?>
			</form>

			<div class="i4aivb-card">
				<h2><?php esc_html_e( 'Veo 3.1 -yhteyden ja IAM-oikeuksien tarkistus (maksuton)', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Tarkistaa Service Accountin OAuth-tunnistautumisen ja aiplatform.endpoints.predict -oikeuden (tai Gemini Developer API -mallin saatavuuden) käynnistämättä maksullista videon generointia.', I4WARE_AIVB_TEXT_DOMAIN ); ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
					<input type="hidden" name="action" value="i4ware_aivb_test_veo" />
					<?php wp_nonce_field( 'i4ware_aivb_test_veo' ); ?>
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'Tarkista Veo / IAM -oikeudet (maksuton)', I4WARE_AIVB_TEXT_DOMAIN ); ?></button>
				</form>
			</div>

			<div class="i4aivb-card">
				<h2><?php esc_html_e( 'Palvelindiagnostiikka (FFmpeg, FFprobe & Taustatyöt)', I4WARE_AIVB_TEXT_DOMAIN ); ?></h2>
				<ul>
					<li><strong><?php esc_html_e( 'PHP-versio:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <?php echo esc_html( PHP_VERSION ); ?> (<?php esc_html_e( 'käyttäjä:', I4WARE_AIVB_TEXT_DOMAIN ); ?> <code><?php echo esc_html( $preflight['user'] ); ?></code>)</li>
					<li><strong>FFmpeg:</strong> <?php echo $preflight['ffmpeg_ok'] ? '<span class="i4aivb-badge i4aivb-badge-ok">OK</span> ' . esc_html( $preflight['ffmpeg_version'] ) : '<span class="i4aivb-badge i4aivb-badge-err">PUUTTUU</span> ' . esc_html( $preflight['error'] ); ?></li>
					<li><strong>FFprobe:</strong> <?php echo $preflight['ffprobe_ok'] ? '<span class="i4aivb-badge i4aivb-badge-ok">OK</span> ' . esc_html( $preflight['ffprobe_version'] ) : '<span class="i4aivb-badge i4aivb-badge-err">PUUTTUU</span>'; ?></li>
					<li><strong><?php esc_html_e( 'Taustatyöajastus:', I4WARE_AIVB_TEXT_DOMAIN ); ?></strong> <?php echo $this->worker->uses_action_scheduler() ? esc_html__( 'Action Scheduler (havaittu sivustolla)', I4WARE_AIVB_TEXT_DOMAIN ) : esc_html__( 'WordPress WP-Cron', I4WARE_AIVB_TEXT_DOMAIN ); ?></li>
					<li><strong>Polylang:</strong> <?php echo function_exists( 'pll_languages_list' ) ? esc_html( implode( ', ', (array) pll_languages_list( array( 'fields' => 'slug' ) ) ) ) : esc_html__( 'Ei käytössä', I4WARE_AIVB_TEXT_DOMAIN ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}

	/* =========================================================================
	 * ACTION HANDLERS (POST / OAUTH / PRIVATE VIDEO STREAMING)
	 * ========================================================================= */

	public function handle_create_job() {
		$this->assert_admin_nonce( 'i4ware_aivb_create_job' );

		$product_name = sanitize_text_field( wp_unslash( $_POST['product_name'] ?? '' ) );
		$product_url  = esc_url_raw( wp_unslash( $_POST['product_url'] ?? '' ) );
		$topic_goal   = sanitize_textarea_field( wp_unslash( $_POST['topic_goal'] ?? '' ) );
		$audience     = sanitize_text_field( wp_unslash( $_POST['target_audience'] ?? '' ) );
		$language     = sanitize_key( wp_unslash( $_POST['language'] ?? 'fi' ) );
		$clip_count   = max( 1, min( 6, absint( $_POST['clip_count'] ?? 1 ) ) );
		$image_id     = absint( $_POST['source_image_id'] ?? 0 );
		$is_screen    = ! empty( $_POST['source_image_is_screenshot'] );
		$cta_text     = sanitize_text_field( wp_unslash( $_POST['cta_text'] ?? '' ) );
		$privacy      = sanitize_key( wp_unslash( $_POST['youtube_privacy'] ?? 'private' ) );

		if ( '' === $product_name || '' === $product_url || '' === $topic_goal ) {
			$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::MENU_SLUG ), 'error', __( 'Tuotteen nimi, URL-osoite ja videon aihe ovat pakollisia kenttiä.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		if ( ! in_array( $language, array( 'fi', 'en', 'sv' ), true ) ) {
			$language = 'fi';
		}

		$job_id = $this->db->create_job(
			array(
				'product_name'               => $product_name,
				'product_url'                => $product_url,
				'topic_goal'                 => $topic_goal,
				'target_audience'            => $audience,
				'language'                   => $language,
				'clip_count'                 => $clip_count,
				'source_image_id'            => $image_id,
				'source_image_is_screenshot' => $is_screen,
				'cta_text'                   => $cta_text,
				'youtube_privacy'            => $privacy,
				'is_simulated'               => $this->config->is_simulation_mode(),
			)
		);

		if ( is_wp_error( $job_id ) ) {
			$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::MENU_SLUG ), 'error', $job_id->get_error_message() );
		}

		$this->worker->schedule_step( $job_id, 0 );
		$this->redirect_with_notice( $this->job_url( $job_id ), 'success', __( 'Videotyö luotu ja käsikirjoitus asetettu taustajonoon.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_approve_script() {
		$job_id = absint( $_POST['job_id'] ?? 0 );
		$this->assert_admin_nonce( 'i4ware_aivb_approve_script_' . $job_id );

		$job = $this->db->get_job( $job_id );
		if ( ! $job || 'awaiting_script_approval' !== $job['status'] ) {
			$this->redirect_with_notice( $this->job_url( $job_id ), 'error', __( 'Käsikirjoitus ei ole hyväksyttävässä tilassa.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$raw_clips = isset( $_POST['clips'] ) && is_array( $_POST['clips'] ) ? wp_unslash( $_POST['clips'] ) : array();
		$clips     = array();
		foreach ( array_values( $raw_clips ) as $idx => $c ) {
			$clips[] = array(
				'clip_index'        => $idx + 1,
				'scene_description' => sanitize_textarea_field( (string) ( $c['scene_description'] ?? '' ) ),
				'veo_prompt_en'     => sanitize_textarea_field( (string) ( $c['veo_prompt_en'] ?? '' ) ),
				'voiceover_text'    => sanitize_textarea_field( (string) ( $c['voiceover_text'] ?? '' ) ),
			);
		}

		$raw_tags = sanitize_text_field( wp_unslash( $_POST['youtube_tags'] ?? '' ) );
		$tags     = array_values( array_filter( array_map( 'trim', explode( ',', $raw_tags ) ) ) );

		$payload = array(
			'clips'   => $clips,
			'youtube' => array(
				'title'       => sanitize_text_field( wp_unslash( $_POST['youtube_title'] ?? '' ) ),
				'description' => sanitize_textarea_field( wp_unslash( $_POST['youtube_description'] ?? '' ) ),
				'tags'        => $tags,
			),
			'blog'    => array(
				'title'        => sanitize_text_field( wp_unslash( $_POST['blog_title'] ?? '' ) ),
				'lead'         => sanitize_textarea_field( wp_unslash( $_POST['blog_lead'] ?? '' ) ),
				'content_html' => wp_kses_post( wp_unslash( $_POST['blog_content_html'] ?? '' ) ),
			),
		);

		$gemini    = new I4ware_AIVB_Gemini_Client( $this->config );
		$validated = $gemini->validate_script_payload( $payload, (int) $job['clip_count'] );
		if ( is_wp_error( $validated ) ) {
			$this->redirect_with_notice( $this->job_url( $job_id ), 'error', $validated->get_error_message() );
		}

		$mode = sanitize_key( wp_unslash( $_POST['submit_mode'] ?? 'save_only' ) );
		if ( 'approve_and_generate' === $mode ) {
			$this->db->update_job(
				$job_id,
				array(
					'status'       => 'video_queued',
					'script_json'  => wp_json_encode( $validated ),
					'last_error'   => '',
					'step_message' => __( 'Käsikirjoitus hyväksytty — Veo 3.1 -videogenerointi jonossa.', I4WARE_AIVB_TEXT_DOMAIN ),
				)
			);
			$this->db->append_log( $job_id, 'info', __( 'Ylläpitäjä hyväksyi käsikirjoituksen ja käynnisti videogeneroinnin.', I4WARE_AIVB_TEXT_DOMAIN ) );
			$this->worker->schedule_step( $job_id, 0 );
			$this->redirect_with_notice( $this->job_url( $job_id ), 'success', __( 'Käsikirjoitus hyväksytty ja Full HD -videogenerointi asetettu jonoon.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$this->db->update_job( $job_id, array( 'script_json' => wp_json_encode( $validated ) ) );
		$this->db->append_log( $job_id, 'info', __( 'Käsikirjoituksen muokkaukset tallennettu.', I4WARE_AIVB_TEXT_DOMAIN ) );
		$this->redirect_with_notice( $this->job_url( $job_id ), 'success', __( 'Muokkaukset tallennettu. Voit käynnistää generoinnin, kun olet valmis.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_approve_upload() {
		$job_id = absint( $_POST['job_id'] ?? 0 );
		$this->assert_admin_nonce( 'i4ware_aivb_approve_upload_' . $job_id );

		$job = $this->db->get_job( $job_id );
		if ( ! $job || 'awaiting_video_approval' !== $job['status'] ) {
			$this->redirect_with_notice( $this->job_url( $job_id ), 'error', __( 'Video ei odota YouTube-latauksen hyväksyntää.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$privacy = sanitize_key( wp_unslash( $_POST['youtube_privacy'] ?? 'private' ) );
		if ( ! in_array( $privacy, array( 'private', 'unlisted', 'public' ), true ) ) {
			$privacy = 'private';
		}

		$this->db->update_job(
			$job_id,
			array(
				'status'          => 'upload_queued',
				'youtube_privacy' => $privacy,
				'last_error'      => '',
				'step_message'    => __( 'Video hyväksytty — YouTube-lataus asetettu jonoon.', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->db->append_log( $job_id, 'info', sprintf( __( 'Ylläpitäjä hyväksyi videon YouTube-lataukseen (näkyvyys: %s).', I4WARE_AIVB_TEXT_DOMAIN ), $privacy ) );
		$this->worker->schedule_step( $job_id, 0 );

		$this->redirect_with_notice( $this->job_url( $job_id ), 'success', __( 'YouTube-lataus ja WordPress-luonnoksen luonti asetettu taustajonoon.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_resume_job() {
		$job_id = absint( $_POST['job_id'] ?? 0 );
		$this->assert_admin_nonce( 'i4ware_aivb_resume_job_' . $job_id );

		$confirm = ! empty( $_POST['confirm_uncertain'] );
		$res     = $this->worker->resume_job( $job_id, $confirm );
		if ( is_wp_error( $res ) ) {
			$this->redirect_with_notice( $this->job_url( $job_id ), 'error', $res->get_error_message() );
		}

		$this->redirect_with_notice( $this->job_url( $job_id ), 'success', __( 'Työ asetettu jatkamaan keskeneräisestä vaiheesta.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_run_step_now() {
		$job_id = absint( $_POST['job_id'] ?? 0 );
		$this->assert_admin_nonce( 'i4ware_aivb_run_step_now_' . $job_id );

		$res  = $this->worker->process_step( $job_id );
		$type = ! empty( $res['ok'] ) ? 'success' : 'error';
		$this->redirect_with_notice( $this->job_url( $job_id ), $type, (string) $res['message'] );
	}

	public function handle_save_settings() {
		$this->assert_admin_nonce( 'i4ware_aivb_save_settings' );

		$privacy = sanitize_key( wp_unslash( $_POST['youtube_default_privacy'] ?? 'private' ) );
		if ( ! in_array( $privacy, array( 'private', 'unlisted', 'public' ), true ) ) {
			$privacy = 'private';
		}

		$veo_provider = sanitize_key( wp_unslash( $_POST['veo_provider'] ?? 'vertex_ai' ) );
		if ( ! in_array( $veo_provider, array( 'vertex_ai', 'auto', 'gemini_api' ), true ) ) {
			$veo_provider = 'vertex_ai';
		}

		$settings = array(
			'simulation_mode'         => ! empty( $_POST['simulation_mode'] ),
			'gemini_model'            => sanitize_text_field( wp_unslash( $_POST['gemini_model'] ?? 'gemini-3.5-flash-lite' ) ),
			'veo_provider'            => $veo_provider,
			'gcp_project_id'          => sanitize_text_field( wp_unslash( $_POST['gcp_project_id'] ?? '' ) ),
			'gcp_location'            => sanitize_text_field( wp_unslash( $_POST['gcp_location'] ?? 'us-central1' ) ),
			'veo_model'               => sanitize_text_field( wp_unslash( $_POST['veo_model'] ?? 'veo-3.1-generate-001' ) ),
			'gcp_sa_json_path'        => sanitize_text_field( wp_unslash( $_POST['gcp_sa_json_path'] ?? '' ) ),
			'gcs_storage_uri'         => sanitize_text_field( wp_unslash( $_POST['gcs_storage_uri'] ?? '' ) ),
			'youtube_client_id'       => sanitize_text_field( wp_unslash( $_POST['youtube_client_id'] ?? '' ) ),
			'youtube_default_privacy' => $privacy,
			'ffmpeg_binary'           => sanitize_text_field( wp_unslash( $_POST['ffmpeg_binary'] ?? 'ffmpeg' ) ),
			'ffprobe_binary'          => sanitize_text_field( wp_unslash( $_POST['ffprobe_binary'] ?? 'ffprobe' ) ),
			'storage_dir'             => sanitize_text_field( wp_unslash( $_POST['storage_dir'] ?? '' ) ),
			'cleanup_temp_on_done'    => ! empty( $_POST['cleanup_temp_on_done'] ),
		);

		$secrets = array();
		foreach ( array( 'gemini_api_key', 'gcp_sa_json', 'youtube_client_secret' ) as $secret_key ) {
			if ( isset( $_POST[ $secret_key ] ) ) {
				$val = trim( (string) wp_unslash( $_POST[ $secret_key ] ) );
				if ( '' !== $val ) {
					$secrets[ $secret_key ] = $val;
				}
			}
		}

		$this->config->save_settings( $settings, $secrets );
		I4ware_AIVB_Veo_Client::clear_token_cache();
		$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ), 'success', __( 'Asetukset tallennettu ja Veo OAuth -välimuisti tyhjennetty.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_test_veo() {
		$this->assert_admin_nonce( 'i4ware_aivb_test_veo' );

		$veo = new I4ware_AIVB_Veo_Client( $this->config, $this->storage );
		$res = $veo->test_connection();
		$this->redirect_with_notice(
			admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ),
			! empty( $res['ok'] ) ? 'success' : 'error',
			(string) ( $res['message'] ?? '' )
		);
	}

	public function handle_youtube_connect() {
		$this->assert_admin_nonce( 'i4ware_aivb_youtube_connect' );

		$url = $this->youtube->get_authorization_url();
		if ( is_wp_error( $url ) ) {
			$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ), 'error', $url->get_error_message() );
		}

		wp_redirect( $url );
		exit;
	}

	public function handle_youtube_disconnect() {
		$this->assert_admin_nonce( 'i4ware_aivb_youtube_disconnect' );
		$this->youtube->disconnect();
		$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ), 'success', __( 'YouTube-kanavan yhteys katkaistu.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_youtube_oauth_callback() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Ei käyttöoikeutta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- OAuth 2.0 CSRF verified via state transient.
		if ( ! empty( $_GET['error'] ) ) {
			$err = sanitize_text_field( wp_unslash( $_GET['error'] ) );
			$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ), 'error', __( 'Google OAuth keskeytettiin: ', I4WARE_AIVB_TEXT_DOMAIN ) . $err );
		}

		$code  = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
		$state = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );
		// phpcs:enable

		$res = $this->youtube->handle_oauth_callback( $code, $state );
		if ( is_wp_error( $res ) ) {
			$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ), 'error', $res->get_error_message() );
		}

		$this->redirect_with_notice( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ), 'success', __( 'YouTube-kanava yhdistetty onnistuneesti!', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	public function handle_preview_video() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			status_header( 403 );
			exit;
		}
		$job_id = absint( $_GET['job_id'] ?? 0 );
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'i4ware_aivb_preview_' . $job_id ) ) {
			status_header( 403 );
			exit;
		}
		$job = $this->db->get_job( $job_id );
		if ( ! $job || empty( $job['final_video_path'] ) ) {
			status_header( 404 );
			exit;
		}
		$this->storage->stream_video_file( (string) $job['final_video_path'] );
	}

	/* =========================================================================
	 * HELPERS
	 * ========================================================================= */

	private function assert_admin_nonce( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Ei käyttöoikeutta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}
		check_admin_referer( $action );
	}

	private function redirect_with_notice( $url, $type, $message ) {
		set_transient(
			'i4ware_aivb_notice_' . get_current_user_id(),
			array(
				'type'    => 'error' === $type ? 'error' : 'success',
				'message' => (string) $message,
			),
			60
		);
		wp_safe_redirect( $url );
		exit;
	}

	private function render_notices() {
		$key    = 'i4ware_aivb_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( is_array( $notice ) && ! empty( $notice['message'] ) ) {
			delete_transient( $key );
			$cls = ( 'error' === ( $notice['type'] ?? '' ) ) ? 'notice-error' : 'notice-success';
			echo '<div class="notice ' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';
		}
	}

	private function render_simulation_banner( $force = false ) {
		if ( ! $force && ! $this->config->is_simulation_mode() ) {
			return;
		}
		echo '<div class="notice notice-warning i4aivb-sim-banner"><p><strong>'
			. esc_html__( 'SIMULAATIO- / TESTITILA KÄYTÖSSÄ:', I4WARE_AIVB_TEXT_DOMAIN )
			. '</strong> '
			. esc_html__( 'Kaikki Gemini-, Veo 3.1- ja YouTube-kutsut simuloidaan paikallisesti. Maksullista videogenerointia ei käynnistetä eikä oikeaa YouTube-videota ladata.', I4WARE_AIVB_TEXT_DOMAIN )
			. '</p></div>';
	}

	private function render_source_badge( $key ) {
		$src = $this->config->get_source( $key );
		if ( 'constant' === $src ) {
			echo ' <span class="i4aivb-badge i4aivb-badge-ok">wp-config.php</span>';
		} elseif ( 'env' === $src ) {
			echo ' <span class="i4aivb-badge i4aivb-badge-ok">ENV</span>';
		} elseif ( 'option' === $src ) {
			echo ' <span class="i4aivb-badge">DB</span>';
		}
	}

	private function job_url( $job_id ) {
		return admin_url( 'admin.php?page=' . self::JOBS_SLUG . '&job_id=' . absint( $job_id ) );
	}

	private function status_label( $status ) {
		$map = array(
			'script_queued'            => __( 'Käsikirjoitus jonossa', I4WARE_AIVB_TEXT_DOMAIN ),
			'awaiting_script_approval' => __( 'Odottaa käsikirjoituksen hyväksyntää', I4WARE_AIVB_TEXT_DOMAIN ),
			'video_queued'             => __( 'Videogenerointi jonossa', I4WARE_AIVB_TEXT_DOMAIN ),
			'video_generating'         => __( 'Generoidaan Veo 3.1 -klippejä', I4WARE_AIVB_TEXT_DOMAIN ),
			'video_merging'            => __( 'Yhdistetään FFmpegillä', I4WARE_AIVB_TEXT_DOMAIN ),
			'merge_failed'             => __( 'Yhdistäminen epäonnistui', I4WARE_AIVB_TEXT_DOMAIN ),
			'awaiting_video_approval'  => __( 'Odottaa videon hyväksyntää', I4WARE_AIVB_TEXT_DOMAIN ),
			'upload_queued'            => __( 'YouTube-lataus jonossa', I4WARE_AIVB_TEXT_DOMAIN ),
			'uploading'                => __( 'Ladataan YouTubeen', I4WARE_AIVB_TEXT_DOMAIN ),
			'creating_draft'           => __( 'Luodaan WordPress-luonnosta', I4WARE_AIVB_TEXT_DOMAIN ),
			'completed'                => __( 'Valmis', I4WARE_AIVB_TEXT_DOMAIN ),
			'failed'                   => __( 'Virhe', I4WARE_AIVB_TEXT_DOMAIN ),
		);
		return $map[ $status ] ?? $status;
	}

	private function privacy_label( $privacy ) {
		$map = array(
			'private'  => __( 'Yksityinen (private)', I4WARE_AIVB_TEXT_DOMAIN ),
			'unlisted' => __( 'Piilotettu (unlisted)', I4WARE_AIVB_TEXT_DOMAIN ),
			'public'   => __( 'Julkinen (public)', I4WARE_AIVB_TEXT_DOMAIN ),
		);
		return $map[ $privacy ] ?? $privacy;
	}
}
