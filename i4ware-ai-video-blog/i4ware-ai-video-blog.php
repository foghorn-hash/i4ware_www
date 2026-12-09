<?php
/**
 * Plugin Name: i4ware AI Video Blog
 * Plugin URI:  https://www.i4ware.fi/
 * Description: Luo Gemini-käsikirjoituksen, generoi 16:9 Full HD -videon Google Cloud Veo 3.1:llä, yhdistää klipit FFmpegillä, lataa videon YouTubeen ja luo WordPress-luonnoksen upotetulla videolla.
 * Version:     1.0.0
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Author:      i4ware Software
 * Author URI:  https://www.i4ware.fi/
 * Text Domain: i4ware-ai-video-blog
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'I4WARE_AIVB_VERSION', '1.0.0' );
define( 'I4WARE_AIVB_PLUGIN_FILE', __FILE__ );
define( 'I4WARE_AIVB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'I4WARE_AIVB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'I4WARE_AIVB_TEXT_DOMAIN', 'i4ware-ai-video-blog' );

require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-config.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-database.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-storage.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-ffmpeg-service.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-gemini-client.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-veo-client.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-youtube-client.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-post-creator.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-worker.php';
require_once I4WARE_AIVB_PLUGIN_DIR . 'includes/class-admin.php';

/**
 * Main plugin bootstrapper.
 */
final class I4ware_AIVB_Plugin {

	/** @var self|null */
	private static $instance = null;

	/** @var I4ware_AIVB_Config */
	public $config;

	/** @var I4ware_AIVB_Database */
	public $db;

	/** @var I4ware_AIVB_Storage */
	public $storage;

	/** @var I4ware_AIVB_FFmpeg_Service */
	public $ffmpeg;

	/** @var I4ware_AIVB_Gemini_Client */
	public $gemini;

	/** @var I4ware_AIVB_Veo_Client */
	public $veo;

	/** @var I4ware_AIVB_YouTube_Client */
	public $youtube;

	/** @var I4ware_AIVB_Post_Creator */
	public $post_creator;

	/** @var I4ware_AIVB_Worker */
	public $worker;

	/** @var I4ware_AIVB_Admin */
	public $admin;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->config       = new I4ware_AIVB_Config();
		$this->db           = new I4ware_AIVB_Database( $this->config );
		$this->storage      = new I4ware_AIVB_Storage( $this->config );
		$this->ffmpeg       = new I4ware_AIVB_FFmpeg_Service( $this->config );
		$this->gemini       = new I4ware_AIVB_Gemini_Client( $this->config );
		$this->veo          = new I4ware_AIVB_Veo_Client( $this->config, $this->storage );
		$this->youtube      = new I4ware_AIVB_YouTube_Client( $this->config );
		$this->post_creator = new I4ware_AIVB_Post_Creator();
		$this->worker       = new I4ware_AIVB_Worker(
			$this->config,
			$this->db,
			$this->storage,
			$this->ffmpeg,
			$this->gemini,
			$this->veo,
			$this->youtube,
			$this->post_creator
		);
		$this->admin        = new I4ware_AIVB_Admin(
			$this->config,
			$this->db,
			$this->storage,
			$this->ffmpeg,
			$this->youtube,
			$this->worker
		);

		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ) );
	}

	public function on_plugins_loaded() {
		load_plugin_textdomain(
			I4WARE_AIVB_TEXT_DOMAIN,
			false,
			dirname( plugin_basename( I4WARE_AIVB_PLUGIN_FILE ) ) . '/languages'
		);

		$this->db->maybe_upgrade();
		$this->worker->register_hooks();
		$this->admin->register_hooks();
	}

	public static function activate() {
		$config  = new I4ware_AIVB_Config();
		$db      = new I4ware_AIVB_Database( $config );
		$storage = new I4ware_AIVB_Storage( $config );

		$db->create_tables();
		$storage->ensure_base_dir();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( I4ware_AIVB_Worker::CRON_HOOK );
	}
}

register_activation_hook( __FILE__, array( 'I4ware_AIVB_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'I4ware_AIVB_Plugin', 'deactivate' ) );

function i4ware_aivb() {
	return I4ware_AIVB_Plugin::instance();
}

i4ware_aivb();
