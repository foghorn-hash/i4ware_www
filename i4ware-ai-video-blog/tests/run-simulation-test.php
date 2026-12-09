<?php
/**
 * Standalone end-to-end simulation & idempotency test suite for i4ware AI Video Blog.
 *
 * Tests the complete pipeline with simulated API responses without touching any production site,
 * incurring Google Cloud / Gemini costs, or uploading real videos to YouTube.
 *
 * Usage: php tests/run-simulation-test.php
 */

declare(strict_types=1);

// -----------------------------------------------------------------------------
// Minimal In-Memory WordPress Harness (isolated temp workspace)
// -----------------------------------------------------------------------------
$base_tmp = is_writable( sys_get_temp_dir() ) ? sys_get_temp_dir() : __DIR__;
$tmp_root = rtrim( $base_tmp, '/\\' ) . DIRECTORY_SEPARATOR . '.i4ware_aivb_test_' . getmypid();
$wp_root  = $tmp_root . DIRECTORY_SEPARATOR . 'public_html';
$priv_dir = $tmp_root . DIRECTORY_SEPARATOR . 'private_storage';
@mkdir( $wp_root, 0777, true );
@mkdir( $priv_dir, 0777, true );

register_shutdown_function(
	static function () use ( $tmp_root ): void {
		if ( ! is_dir( $tmp_root ) ) {
			return;
		}
		$it = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $tmp_root, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $it as $file ) {
			if ( $file->isDir() ) {
				@rmdir( $file->getRealPath() );
			} else {
				@unlink( $file->getRealPath() );
			}
		}
		@rmdir( $tmp_root );
	}
);

define( 'ABSPATH', $wp_root . DIRECTORY_SEPARATOR );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'SECURE_AUTH_KEY', 'test_secure_auth_key_for_i4ware_aivb_1234567890' );
define( 'AUTH_SALT', 'test_auth_salt_for_i4ware_aivb_0987654321' );
define( 'I4WARE_AIVB_TEXT_DOMAIN', 'i4ware-ai-video-blog' );
define( 'I4WARE_AIVB_SIMULATION_MODE', true );
define( 'I4WARE_AIVB_STORAGE_DIR', $priv_dir );

$GLOBALS['wp_options']    = array();
$GLOBALS['wp_transients'] = array();
$GLOBALS['wp_posts']      = array();
$GLOBALS['wp_post_meta']  = array();
$GLOBALS['wp_post_seq']   = 100;
$GLOBALS['wp_cron_queue'] = array();
$GLOBALS['pll_langs']     = array( 'fi', 'en' );
$GLOBALS['pll_post_lang'] = array();
$GLOBALS['test_files']    = array();

class WP_Error {
	private $code;
	private $message;
	private $data;
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = (string) $code;
		$this->message = (string) $message;
		$this->data    = $data;
	}
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
	public function get_error_data() { return $this->data; }
}

function is_wp_error( $thing ): bool { return $thing instanceof WP_Error; }
function __( $text, $domain = '' ) { return (string) $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return (string) $url; }
function esc_url_raw( $url ) { return filter_var( (string) $url, FILTER_SANITIZE_URL ) ?: ''; }
function sanitize_text_field( $str ) { return trim( strip_tags( (string) $str ) ); }
function sanitize_textarea_field( $str ) { return trim( strip_tags( (string) $str ) ); }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function sanitize_title( $str ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $str ) ), '-' ); }
function wp_strip_all_tags( $str ) { return strip_tags( (string) $str ); }
function wp_kses_post( $str ) { return (string) $str; }
function absint( $val ) { return abs( (int) $val ); }
function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
function current_time( $type, $gmt = false ) { return gmdate( 'Y-m-d H:i:s' ); }
function get_current_user_id() { return 1; }
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( (string) $url, $component ); }
function wp_generate_password( $len = 12, $special = true, $extra = false ) { return bin2hex( random_bytes( max( 4, (int) ceil( $len / 2 ) ) ) ); }
function wp_mkdir_p( $target ) { return is_dir( $target ) || @mkdir( $target, 0777, true ); }
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' ); }
function wp_upload_dir() { return array( 'basedir' => ABSPATH . 'wp-content/uploads' ); }
function get_option( $k, $default = false ) { return array_key_exists( $k, $GLOBALS['wp_options'] ) ? $GLOBALS['wp_options'][ $k ] : $default; }
function update_option( $k, $v, $autoload = null ) { $GLOBALS['wp_options'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['wp_transients'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl = 0 ) { $GLOBALS['wp_transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['wp_transients'][ $k ] ); return true; }
function add_action( $hook, $cb, $prio = 10, $args = 1 ) {}
function wp_next_scheduled( $hook, $args = array() ) { return false; }
function wp_schedule_single_event( $ts, $hook, $args = array() ) { $GLOBALS['wp_cron_queue'][] = array( $ts, $hook, $args ); return true; }
function get_attached_file( $id ) { return $GLOBALS['test_files'][ $id ]['path'] ?? false; }
function get_post_mime_type( $id ) { return $GLOBALS['test_files'][ $id ]['mime'] ?? false; }

function wp_insert_post( array $postarr, $wp_error = false ) {
	$id = ++$GLOBALS['wp_post_seq'];
	$GLOBALS['wp_posts'][ $id ] = (object) array_merge( array( 'ID' => $id ), $postarr );
	return $id;
}
function wp_update_post( array $postarr, $wp_error = false ) {
	$id = (int) ( $postarr['ID'] ?? 0 );
	if ( ! isset( $GLOBALS['wp_posts'][ $id ] ) ) {
		return new WP_Error( 'invalid_post', 'Post not found' );
	}
	foreach ( $postarr as $k => $v ) {
		$GLOBALS['wp_posts'][ $id ]->$k = $v;
	}
	return $id;
}
function get_post( $id ) { return $GLOBALS['wp_posts'][ (int) $id ] ?? null; }
function update_post_meta( $post_id, $key, $val ) { $GLOBALS['wp_post_meta'][ (int) $post_id ][ $key ] = $val; return true; }

// Simulated Polylang API (supports fi and en, NOT sv).
function pll_languages_list( $args = array() ) { return $GLOBALS['pll_langs']; }
function pll_set_post_language( $post_id, $lang ) { $GLOBALS['pll_post_lang'][ (int) $post_id ] = $lang; }

// In-Memory $wpdb mock supporting jobs table & atomic lock UPDATE.
class Mock_WPDB {
	public $prefix    = 'wp_';
	public $insert_id = 0;
	private $rows     = array();
	private $seq      = 0;

	public function get_charset_collate() { return 'DEFAULT CHARSET=utf8mb4'; }
	public function prepare( $query, ...$args ) {
		return array( 'sql' => $query, 'args' => $args );
	}
	public function insert( $table, array $data ) {
		$id = ++$this->seq;
		$defaults = array(
			'id'                      => $id,
			'script_json'             => null,
			'veo_operations_json'     => null,
			'clips_json'              => null,
			'final_video_path'        => '',
			'final_video_meta_json'   => null,
			'youtube_session_uri_enc' => null,
			'youtube_bytes_uploaded'  => 0,
			'youtube_video_id'        => '',
			'youtube_video_url'       => '',
			'youtube_actual_privacy'  => '',
			'wp_post_id'              => 0,
			'lock_token'              => null,
			'lock_expires_at'         => null,
			'retry_count'             => 0,
			'uncertain_paid_state'    => 0,
			'last_error'              => null,
		);
		$this->rows[ $id ] = array_merge( $defaults, $data );
		$this->insert_id   = $id;
		return 1;
	}
	public function update( $table, array $data, array $where ) {
		$id = (int) ( $where['id'] ?? 0 );
		if ( ! isset( $this->rows[ $id ] ) ) {
			return false;
		}
		foreach ( $data as $k => $v ) {
			$this->rows[ $id ][ $k ] = $v;
		}
		return 1;
	}
	public function get_row( $prepared, $output = ARRAY_A ) {
		$id = (int) ( $prepared['args'][0] ?? 0 );
		return $this->rows[ $id ] ?? null;
	}
	public function get_results( $prepared, $output = ARRAY_A ) {
		$rows = array_values( $this->rows );
		usort( $rows, static fn( $a, $b ) => $b['id'] <=> $a['id'] );
		return $rows;
	}
	public function query( $prepared ) {
		$sql  = (string) ( $prepared['sql'] ?? '' );
		$args = (array) ( $prepared['args'] ?? array() );
		if ( false !== strpos( $sql, 'SET lock_token = %s' ) ) {
			list( $token, $expires, $now, $id, $check_now ) = $args;
			$id = (int) $id;
			if ( ! isset( $this->rows[ $id ] ) ) {
				return 0;
			}
			$row = &$this->rows[ $id ];
			$free = empty( $row['lock_token'] ) || empty( $row['lock_expires_at'] ) || $row['lock_expires_at'] < $check_now;
			if ( ! $free ) {
				return 0;
			}
			$row['lock_token']      = $token;
			$row['lock_expires_at'] = $expires;
			$row['updated_at']      = $now;
			return 1;
		}
		if ( false !== strpos( $sql, 'SET lock_token = NULL' ) ) {
			list( $id, $token ) = $args;
			$id = (int) $id;
			if ( isset( $this->rows[ $id ] ) && $this->rows[ $id ]['lock_token'] === $token ) {
				$this->rows[ $id ]['lock_token']      = null;
				$this->rows[ $id ]['lock_expires_at'] = null;
				return 1;
			}
			return 0;
		}
		return 0;
	}
}
$GLOBALS['wpdb'] = new Mock_WPDB();

// Load plugin classes.
$plugin_dir = dirname( __DIR__ );
require_once $plugin_dir . '/includes/class-config.php';
require_once $plugin_dir . '/includes/class-database.php';
require_once $plugin_dir . '/includes/class-storage.php';
require_once $plugin_dir . '/includes/class-ffmpeg-service.php';
require_once $plugin_dir . '/includes/class-gemini-client.php';
require_once $plugin_dir . '/includes/class-veo-client.php';
require_once $plugin_dir . '/includes/class-youtube-client.php';
require_once $plugin_dir . '/includes/class-post-creator.php';
require_once $plugin_dir . '/includes/class-worker.php';

// Spy subclass to count YouTube uploads and verify strict idempotency.
class Counting_YouTube_Client extends I4ware_AIVB_YouTube_Client {
	public $init_calls  = 0;
	public $chunk_calls = 0;
	public function initiate_resumable_upload( array $job, $file_path ) {
		$this->init_calls++;
		return parent::initiate_resumable_upload( $job, $file_path );
	}
	public function upload_next_chunk( array $job, $session_uri, $file_path, $offset = 0 ) {
		$this->chunk_calls++;
		return parent::upload_next_chunk( $job, $session_uri, $file_path, $offset );
	}
}

function assert_true( $cond, string $label ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "[FAIL] {$label}\n" );
		exit( 1 );
	}
	echo "[PASS] {$label}\n";
}

// Create fake screenshot attachment image on disk.
$sample_png = $tmp_root . DIRECTORY_SEPARATOR . 'product-ui.png';
file_put_contents( $sample_png, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
$GLOBALS['test_files'][55] = array( 'path' => $sample_png, 'mime' => 'image/png' );

// Instantiate plugin services.
$config       = new I4ware_AIVB_Config();
$db           = new I4ware_AIVB_Database( $config );
$storage      = new I4ware_AIVB_Storage( $config );
$ffmpeg       = new I4ware_AIVB_FFmpeg_Service( $config );
$gemini       = new I4ware_AIVB_Gemini_Client( $config );
$veo          = new I4ware_AIVB_Veo_Client( $config, $storage );
$youtube      = new Counting_YouTube_Client( $config );
$post_creator = new I4ware_AIVB_Post_Creator();
$worker       = new I4ware_AIVB_Worker( $config, $db, $storage, $ffmpeg, $gemini, $veo, $youtube, $post_creator );

// -----------------------------------------------------------------------------
// TEST 1: Storage outside webroot & secret redaction
// -----------------------------------------------------------------------------
$storage_info = $storage->get_storage_info();
assert_true( $storage_info['outside_webroot'] && $storage_info['writable'], 'Private storage directory is outside public web root and writable' );

$leaky = 'Error: Bearer ya29.secretToken123 key=AIzaSyAbCdEfGhIjKlMnOpQrStUvWxYz123 uri=https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&upload_id=XYZ999';
$clean = $config->redact_secrets( $leaky );
assert_true( false === strpos( $clean, 'ya29.secretToken123' ) && false === strpos( $clean, 'AIzaSy' ) && false === strpos( $clean, 'XYZ999' ), 'Secrets, Bearer tokens, and upload session URIs are redacted from logs' );

// -----------------------------------------------------------------------------
// TEST 2: Full simulated E2E pipeline (2 clips + screenshot fidelity + FI Polylang)
// -----------------------------------------------------------------------------
$job_id = $db->create_job(
	array(
		'product_name'               => 'Timesheet for Jira',
		'product_url'                => 'https://www.i4ware.fi/timesheet-for-jira/',
		'topic_goal'                 => 'Tuntikirjauksen nopeuttaminen ja raportointi Jira-tiimeille.',
		'target_audience'            => 'Projektipäälliköt ja IT-tiimit',
		'language'                   => 'fi',
		'clip_count'                 => 2,
		'source_image_id'            => 55,
		'source_image_is_screenshot' => true,
		'cta_text'                   => 'Kokeile maksutta Atlassian Marketplacessa',
		'youtube_privacy'            => 'private',
		'is_simulated'               => true,
	)
);
assert_true( is_int( $job_id ) && $job_id > 0, 'Created simulated video job #' . $job_id );

// Step A: Script generation with Gemini (simulated) -> pauses for admin approval.
$r1 = $worker->process_step( $job_id );
$job = $db->get_job( $job_id );
assert_true( 'awaiting_script_approval' === $job['status'], 'Stage 1 pauses at awaiting_script_approval before paid generation' );
assert_true( count( $job['script']['clips'] ) === 2, 'Validated structured JSON contains exactly 2 clips' );
assert_true( false !== stripos( $job['script']['clips'][0]['veo_prompt_en'], 'Preserve the exact user interface' ), 'Screenshot UI preservation instruction included in Veo prompt' );

// Verify concurrency lock prevents simultaneous execution.
$held_lock = $db->acquire_lock( $job_id, 60 );
assert_true( false !== $held_lock, 'Acquired atomic job lock' );
$locked_res = $worker->process_step( $job_id );
assert_true( 'locked' === $locked_res['status'], 'Concurrent worker execution blocked while lock held' );
$db->release_lock( $job_id, $held_lock );

// Admin approves script -> video_queued.
$db->update_job( $job_id, array( 'status' => 'video_queued' ) );

// Step B: Drive Veo clip 1 start, clip 1 poll, clip 2 start, clip 2 poll, transition to merge, merge & verify.
$max_ticks = 15;
while ( $max_ticks-- > 0 ) {
	$job = $db->get_job( $job_id );
	if ( 'awaiting_video_approval' === $job['status'] ) {
		break;
	}
	$res = $worker->process_step( $job_id );
	assert_true( ! empty( $res['ok'] ), 'Video stage tick succeeded (' . $res['status'] . ': ' . $res['message'] . ')' );
}
$job = $db->get_job( $job_id );
assert_true( 'awaiting_video_approval' === $job['status'], 'Video generation & merge paused at awaiting_video_approval for preview' );
assert_true( count( $job['veo_operations'] ) === 2, 'Both Veo 3.1 operation IDs persisted' );
assert_true( ! empty( $job['final_video_path'] ) && I4ware_AIVB_Storage::file_is_readable( $job['final_video_path'] ), 'Final MP4 exists inside private storage outside web root' );
assert_true( 1920 === (int) $job['final_video_meta']['width'] && 1080 === (int) $job['final_video_meta']['height'] && ! empty( $job['final_video_meta']['has_audio'] ), 'Final video verified as 1920x1080 with audio' );

// Admin approves video for YouTube upload -> upload_queued.
$db->update_job( $job_id, array( 'status' => 'upload_queued', 'youtube_privacy' => 'private' ) );

// Step C: Upload to YouTube + create WordPress draft + temp cleanup.
$max_ticks = 10;
while ( $max_ticks-- > 0 ) {
	$job = $db->get_job( $job_id );
	if ( 'completed' === $job['status'] ) {
		break;
	}
	$res = $worker->process_step( $job_id );
	assert_true( ! empty( $res['ok'] ), 'Publish stage tick succeeded (' . $res['status'] . ')' );
}

$job = $db->get_job( $job_id );
assert_true( 'completed' === $job['status'], 'Job reached completed state' );
assert_true( ! empty( $job['youtube_video_id'] ) && 0 === strpos( $job['youtube_video_url'], 'https://www.youtube.com/watch?v=' ), 'YouTube video ID and URL saved' );
assert_true( 'private' === $job['youtube_actual_privacy'], 'Actual YouTube privacy recorded (private)' );
assert_true( $job['wp_post_id'] > 0, 'WordPress draft created (post #' . $job['wp_post_id'] . ')' );

$post = get_post( $job['wp_post_id'] );
assert_true( 'draft' === $post->post_status, 'WordPress post status is draft' );
assert_true( false !== strpos( $post->post_content, '<!-- wp:embed' ) && false !== strpos( $post->post_content, $job['youtube_video_url'] ), 'Draft contains Gutenberg YouTube embed block with video URL' );
assert_true( 'fi' === ( $GLOBALS['pll_post_lang'][ $job['wp_post_id'] ] ?? '' ), 'Polylang language set to configured language (fi)' );
assert_true( ! is_dir( $priv_dir . DIRECTORY_SEPARATOR . 'job-' . $job_id ), 'Temporary files cleaned up after completion' );

// -----------------------------------------------------------------------------
// TEST 3: Strict Idempotency — Re-running the same job creates NO duplicate post or YouTube upload!
// -----------------------------------------------------------------------------
$post_count_before  = count( $GLOBALS['wp_posts'] );
$orig_post_id       = $job['wp_post_id'];
$orig_yt_id         = $job['youtube_video_id'];
$yt_inits_before    = $youtube->init_calls;
$yt_chunks_before   = $youtube->chunk_calls;

$resume = $worker->resume_job( $job_id );
assert_true( true === $resume, 'Re-running completed job accepted safely' );

$ticks = 5;
while ( $ticks-- > 0 ) {
	$j = $db->get_job( $job_id );
	if ( 'completed' === $j['status'] ) {
		break;
	}
	$worker->process_step( $job_id );
}

$job_after = $db->get_job( $job_id );
assert_true( count( $GLOBALS['wp_posts'] ) === $post_count_before, 'Idempotency: re-run did NOT create a second WordPress post' );
assert_true( $job_after['wp_post_id'] === $orig_post_id, 'Idempotency: existing draft post ID preserved and updated' );
assert_true( $job_after['youtube_video_id'] === $orig_yt_id, 'Idempotency: YouTube video ID preserved' );
assert_true( $youtube->init_calls === $yt_inits_before && $youtube->chunk_calls === $yt_chunks_before, 'Idempotency: re-run triggered ZERO additional YouTube upload API calls' );

// Also test that directly forcing status=upload_queued on a job that already has youtube_video_id skips upload!
$db->update_job( $job_id, array( 'status' => 'upload_queued' ) );
$worker->process_step( $job_id );
$worker->process_step( $job_id );
assert_true( $youtube->init_calls === $yt_inits_before && $youtube->chunk_calls === $yt_chunks_before, 'Idempotency: upload stage skips YouTube API when youtube_video_id already present' );
assert_true( count( $GLOBALS['wp_posts'] ) === $post_count_before, 'Idempotency: post count still 1 after forced upload stage re-run' );

// -----------------------------------------------------------------------------
// TEST 4: Polylang safety — unconfigured language (sv) is NOT forced
// -----------------------------------------------------------------------------
$sv_job_id = $db->create_job(
	array(
		'product_name'    => 'i4ware SDK',
		'product_url'     => 'https://www.i4ware.fi/sdk/',
		'topic_goal'      => 'Svensk produktgenomgång.',
		'language'        => 'sv',
		'clip_count'      => 1,
		'youtube_privacy' => 'unlisted',
		'is_simulated'    => true,
	)
);
$worker->process_step( $sv_job_id ); // script
$db->update_job( $sv_job_id, array( 'status' => 'video_queued' ) );
for ( $i = 0; $i < 8; $i++ ) {
	$j = $db->get_job( $sv_job_id );
	if ( 'awaiting_video_approval' === $j['status'] ) { break; }
	$worker->process_step( $sv_job_id );
}
$db->update_job( $sv_job_id, array( 'status' => 'upload_queued' ) );
for ( $i = 0; $i < 6; $i++ ) {
	$j = $db->get_job( $sv_job_id );
	if ( 'completed' === $j['status'] ) { break; }
	$worker->process_step( $sv_job_id );
}
$sv_job = $db->get_job( $sv_job_id );
assert_true( ! isset( $GLOBALS['pll_post_lang'][ $sv_job['wp_post_id'] ] ), 'Polylang skipped safely for unconfigured language (sv)' );

// -----------------------------------------------------------------------------
// TEST 5: Uncertain paid request refuses blind resume without explicit confirmation
// -----------------------------------------------------------------------------
$db->update_job( $sv_job_id, array( 'status' => 'failed', 'uncertain_paid_state' => 1 ) );
$blocked = $worker->resume_job( $sv_job_id, false );
assert_true( is_wp_error( $blocked ) && 'uncertain_paid_confirmation_required' === $blocked->get_error_code(), 'Uncertain paid state blocks unconfirmed retry' );
$confirmed = $worker->resume_job( $sv_job_id, true );
assert_true( true === $confirmed, 'Uncertain paid state allows retry after explicit admin confirmation' );

// -----------------------------------------------------------------------------
// TEST 6: Merge failure keeps completed clips intact on disk for retry
// -----------------------------------------------------------------------------
class Failing_FFmpeg_Service extends I4ware_AIVB_FFmpeg_Service {
	public function merge_and_verify( array $clip_paths, $output_path, $is_simulated = false ) {
		return new WP_Error( 'ffmpeg_concat_failed', 'Simulated FFmpeg failure for test' );
	}
}
$fail_worker = new I4ware_AIVB_Worker( $config, $db, $storage, new Failing_FFmpeg_Service( $config ), $gemini, $veo, $youtube, $post_creator );
$mf_job_id   = $db->create_job(
	array(
		'product_name' => 'Merge Test Product',
		'product_url'  => 'https://www.i4ware.fi/',
		'topic_goal'   => 'Testaa klippien säilyminen virheessä.',
		'language'     => 'fi',
		'clip_count'   => 2,
		'is_simulated' => true,
	)
);
$fail_worker->process_step( $mf_job_id ); // script
$db->update_job( $mf_job_id, array( 'status' => 'video_queued' ) );
for ( $i = 0; $i < 10; $i++ ) {
	$j = $db->get_job( $mf_job_id );
	if ( 'merge_failed' === $j['status'] ) { break; }
	$fail_worker->process_step( $mf_job_id );
}
$mf_job = $db->get_job( $mf_job_id );
assert_true( 'merge_failed' === $mf_job['status'], 'Failed merge sets job status to merge_failed' );
assert_true(
	! empty( $mf_job['clips']['1'] ) && I4ware_AIVB_Storage::file_is_readable( $mf_job['clips']['1'] )
	&& ! empty( $mf_job['clips']['2'] ) && I4ware_AIVB_Storage::file_is_readable( $mf_job['clips']['2'] ),
	'Completed clip files remain preserved on disk after merge failure'
);

echo "\nALL SIMULATION & IDEMPOTENCY TESTS PASSED!\n";
