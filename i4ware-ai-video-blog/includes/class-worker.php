<?php
/**
 * Step-by-step background worker supporting Action Scheduler and WP-Cron with concurrency locks and safe retries.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Worker {

	const CRON_HOOK   = 'i4ware_aivb_process_job_step';
	const AS_GROUP    = 'i4ware-ai-video-blog';
	const MAX_RETRIES = 4;

	/** @var I4ware_AIVB_Config */
	private $config;

	/** @var I4ware_AIVB_Database */
	private $db;

	/** @var I4ware_AIVB_Storage */
	private $storage;

	/** @var I4ware_AIVB_FFmpeg_Service */
	private $ffmpeg;

	/** @var I4ware_AIVB_Gemini_Client */
	private $gemini;

	/** @var I4ware_AIVB_Veo_Client */
	private $veo;

	/** @var I4ware_AIVB_YouTube_Client */
	private $youtube;

	/** @var I4ware_AIVB_Post_Creator */
	private $post_creator;

	public function __construct(
		I4ware_AIVB_Config $config,
		I4ware_AIVB_Database $db,
		I4ware_AIVB_Storage $storage,
		I4ware_AIVB_FFmpeg_Service $ffmpeg,
		I4ware_AIVB_Gemini_Client $gemini,
		I4ware_AIVB_Veo_Client $veo,
		I4ware_AIVB_YouTube_Client $youtube,
		I4ware_AIVB_Post_Creator $post_creator
	) {
		$this->config       = $config;
		$this->db           = $db;
		$this->storage      = $storage;
		$this->ffmpeg       = $ffmpeg;
		$this->gemini       = $gemini;
		$this->veo          = $veo;
		$this->youtube      = $youtube;
		$this->post_creator = $post_creator;
	}

	public function register_hooks() {
		add_action( self::CRON_HOOK, array( $this, 'process_step' ), 10, 1 );
	}

	/**
	 * Whether Action Scheduler is already available on the WordPress site.
	 *
	 * @return bool
	 */
	public function uses_action_scheduler() {
		return function_exists( 'as_schedule_single_action' ) && function_exists( 'as_next_scheduled_action' );
	}

	/**
	 * Schedule a single background step for a job (avoiding duplicate queued actions).
	 *
	 * @param int $job_id
	 * @param int $delay_seconds
	 * @return void
	 */
	public function schedule_step( $job_id, $delay_seconds = 1 ) {
		$job_id        = absint( $job_id );
		$delay_seconds = max( 0, (int) $delay_seconds );
		$timestamp     = time() + $delay_seconds;

		if ( $this->uses_action_scheduler() ) {
			if ( ! as_next_scheduled_action( self::CRON_HOOK, array( 'job_id' => $job_id ), self::AS_GROUP ) ) {
				as_schedule_single_action( $timestamp, self::CRON_HOOK, array( 'job_id' => $job_id ), self::AS_GROUP );
			}
			return;
		}

		if ( ! wp_next_scheduled( self::CRON_HOOK, array( $job_id ) ) ) {
			wp_schedule_single_event( $timestamp, self::CRON_HOOK, array( $job_id ) );
		}
	}

	/**
	 * Resume or re-run a job safely from its exact incomplete stage (never duplicating uploads or posts).
	 *
	 * @param int  $job_id
	 * @param bool $confirm_uncertain Whether admin explicitly acknowledged an uncertain paid request.
	 * @return true|WP_Error
	 */
	public function resume_job( $job_id, $confirm_uncertain = false ) {
		$job = $this->db->get_job( $job_id );
		if ( ! $job ) {
			return new WP_Error( 'job_not_found', __( 'Työtä ei löytynyt.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		if ( $job['uncertain_paid_state'] && ! $confirm_uncertain ) {
			return new WP_Error(
				'uncertain_paid_confirmation_required',
				__( 'Edellisen maksullisen generointipyynnön tila jäi epäselväksi. Vahvista jatko erillisellä vahvistuspainikkeella.', I4WARE_AIVB_TEXT_DOMAIN )
			);
		}

		$next_status = $this->determine_resume_status( $job );

		$this->db->update_job(
			$job_id,
			array(
				'status'               => $next_status,
				'retry_count'          => 0,
				'uncertain_paid_state' => 0,
				'last_error'           => '',
				'step_message'         => __( 'Jatketaan keskeneräisestä vaiheesta…', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->db->append_log(
			$job_id,
			'info',
			sprintf(
				/* translators: %s: resolved stage status */
				__( 'Työ asetettiin jatkamaan vaiheesta: %s', I4WARE_AIVB_TEXT_DOMAIN ),
				$next_status
			)
		);

		$this->schedule_step( $job_id, 0 );
		return true;
	}

	/**
	 * Execute strictly ONE workflow stage for the given job with an atomic DB concurrency lock.
	 *
	 * @param int|array<string, mixed> $job_id_arg
	 * @return array{ok: bool, status: string, message: string}
	 */
	public function process_step( $job_id_arg ) {
		$job_id = is_array( $job_id_arg ) ? absint( $job_id_arg['job_id'] ?? 0 ) : absint( $job_id_arg );
		if ( $job_id <= 0 ) {
			return array( 'ok' => false, 'status' => 'invalid', 'message' => 'Invalid job ID' );
		}

		$lock_token = $this->db->acquire_lock( $job_id, 300 );
		if ( false === $lock_token ) {
			return array(
				'ok'      => false,
				'status'  => 'locked',
				'message' => __( 'Työ on jo käynnissä toisessa taustaprosessissa (rinnakkaisajo estetty).', I4WARE_AIVB_TEXT_DOMAIN ),
			);
		}

		try {
			$job = $this->db->get_job( $job_id );
			if ( ! $job ) {
				return array( 'ok' => false, 'status' => 'missing', 'message' => 'Job not found' );
			}

			// Do not auto-run if waiting on admin approval or uncertain paid state.
			if ( $job['uncertain_paid_state'] ) {
				return array(
					'ok'      => false,
					'status'  => (string) $job['status'],
					'message' => __( 'Työ odottaa ylläpitäjän vahvistusta epäselvän maksullisen pyynnön vuoksi.', I4WARE_AIVB_TEXT_DOMAIN ),
				);
			}

			switch ( $job['status'] ) {
				case 'script_queued':
					return $this->step_generate_script( $job );

				case 'video_queued':
				case 'video_generating':
					return $this->step_generate_or_poll_video( $job );

				case 'video_merging':
					return $this->step_merge_and_verify_video( $job );

				case 'upload_queued':
				case 'uploading':
					return $this->step_upload_to_youtube( $job );

				case 'creating_draft':
					return $this->step_create_or_update_draft( $job );

				default:
					return array(
						'ok'      => true,
						'status'  => (string) $job['status'],
						'message' => __( 'Työ ei odota automaattista taustavaihetta.', I4WARE_AIVB_TEXT_DOMAIN ),
					);
			}
		} finally {
			$this->db->release_lock( $job_id, $lock_token );
		}
	}

	/**
	 * Stage 1: Generate structured JSON script with Gemini and pause for admin approval.
	 *
	 * @param array<string, mixed> $job
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function step_generate_script( array $job ) {
		$job_id = (int) $job['id'];
		$this->db->append_log( $job_id, 'info', __( 'Käynnistetään käsikirjoituksen laatiminen Gemini API:lla.', I4WARE_AIVB_TEXT_DOMAIN ) );

		$result = $this->gemini->generate_script( $job );
		if ( is_wp_error( $result ) ) {
			return $this->handle_step_error( $job, $result, 'script_queued', true );
		}

		$this->db->update_job(
			$job_id,
			array(
				'status'       => 'awaiting_script_approval',
				'script_json'  => wp_json_encode( $result ),
				'retry_count'  => 0,
				'last_error'   => '',
				'step_message' => __( 'Valmis tarkistettavaksi: muokkaa ja hyväksy käsikirjoitus ennen videon generointia.', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->db->append_log( $job_id, 'info', __( 'Käsikirjoitus generoitu ja validoitu. Odottaa ylläpitäjän hyväksyntää.', I4WARE_AIVB_TEXT_DOMAIN ) );

		return array(
			'ok'      => true,
			'status'  => 'awaiting_script_approval',
			'message' => __( 'Käsikirjoitus valmis tarkistukseen.', I4WARE_AIVB_TEXT_DOMAIN ),
		);
	}

	/**
	 * Stage 2: Preflight FFmpeg/FFprobe, start ONE Veo 3.1 clip or poll active operation, one tick at a time.
	 *
	 * @param array<string, mixed> $job
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function step_generate_or_poll_video( array $job ) {
		$job_id     = (int) $job['id'];
		$script     = is_array( $job['script'] ) ? $job['script'] : array();
		$clip_specs = isset( $script['clips'] ) && is_array( $script['clips'] ) ? $script['clips'] : array();

		if ( empty( $clip_specs ) ) {
			return $this->fail_job( $job_id, __( 'Hyväksytty käsikirjoitus puuttuu.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		// Preflight check for FFmpeg/FFprobe BEFORE starting paid multi-clip generation!
		if ( ! $job['is_simulated'] && count( $clip_specs ) > 1 && empty( $job['veo_operations'] ) ) {
			$preflight = $this->ffmpeg->preflight_check();
			if ( ! $preflight['ok'] ) {
				return $this->fail_job(
					$job_id,
					__( 'Maksullista moniklippistä generointia ei käynnistetty: ', I4WARE_AIVB_TEXT_DOMAIN ) . $preflight['error']
				);
			}
			$this->db->append_log( $job_id, 'info', sprintf( __( 'FFmpeg/FFprobe-esitarkistus OK käyttäjällä %s.', I4WARE_AIVB_TEXT_DOMAIN ), $preflight['user'] ) );
		}

		$operations = is_array( $job['veo_operations'] ) ? $job['veo_operations'] : array();
		$clips      = is_array( $job['clips'] ) ? $job['clips'] : array();

		// Find the first clip that does not yet have a saved MP4 on disk.
		foreach ( $clip_specs as $clip_spec ) {
			$idx = (int) ( $clip_spec['clip_index'] ?? 1 );
			$key = (string) $idx;

			if ( ! empty( $clips[ $key ] ) && I4ware_AIVB_Storage::file_is_readable( (string) $clips[ $key ] ) ) {
				continue;
			}

			// Case A: Operation already started -> poll it (safe, never bills again).
			if ( ! empty( $operations[ $key ] ) ) {
				$op_name = (string) $operations[ $key ];
				$poll    = $this->veo->poll_operation( $job, $op_name, $idx );
				if ( is_wp_error( $poll ) ) {
					return $this->handle_step_error( $job, $poll, 'video_generating', true );
				}

				if ( empty( $poll['done'] ) ) {
					$this->db->update_job(
						$job_id,
						array(
							'status'       => 'video_generating',
							'retry_count'  => 0,
							'step_message' => sprintf(
								/* translators: 1: clip number, 2: total clips */
								__( 'Veo 3.1 generoi klippiä %1$d / %2$d…', I4WARE_AIVB_TEXT_DOMAIN ),
								$idx,
								count( $clip_specs )
							),
						)
					);
					$this->schedule_step( $job_id, 20 );
					return array(
						'ok'      => true,
						'status'  => 'video_generating',
						'message' => __( 'Veo-operaatio yhä käynnissä, uusi tarkistus ajastettu.', I4WARE_AIVB_TEXT_DOMAIN ),
					);
				}

				$clips[ $key ] = (string) $poll['clip_path'];
				$this->db->update_job(
					$job_id,
					array(
						'status'       => 'video_generating',
						'clips_json'   => wp_json_encode( $clips ),
						'retry_count'  => 0,
						'last_error'   => '',
						'step_message' => sprintf(
							/* translators: 1: clip number, 2: total clips */
							__( 'Klippi %1$d / %2$d valmis.', I4WARE_AIVB_TEXT_DOMAIN ),
							$idx,
							count( $clip_specs )
						),
					)
				);
				$this->db->append_log( $job_id, 'info', sprintf( __( 'Klippi %d valmistui ja tallennettiin yksityiseen hakemistoon.', I4WARE_AIVB_TEXT_DOMAIN ), $idx ) );

				// Schedule next step (next clip or merge).
				$this->schedule_step( $job_id, 1 );
				return array(
					'ok'      => true,
					'status'  => 'video_generating',
					'message' => sprintf( __( 'Klippi %d valmis.', I4WARE_AIVB_TEXT_DOMAIN ), $idx ),
				);
			}

			// Case B: Start new Veo 3.1 paid generation for this clip.
			$source_image = null;
			if ( 1 === $idx && ! empty( $job['source_image_id'] ) ) {
				$img_copy = $this->storage->prepare_source_image_copy( $job_id, (int) $job['source_image_id'] );
				if ( is_wp_error( $img_copy ) ) {
					return $this->fail_job( $job_id, $img_copy->get_error_message() );
				}
				$source_image = $img_copy;
			}

			$start = $this->veo->start_clip_generation( $job, $clip_spec, $source_image );
			if ( is_wp_error( $start ) ) {
				$err_data  = $start->get_error_data();
				$uncertain = is_array( $err_data ) && ! empty( $err_data['uncertain'] );
				if ( $uncertain ) {
					$this->db->update_job(
						$job_id,
						array(
							'status'               => 'failed',
							'uncertain_paid_state' => 1,
							'last_error'           => $start->get_error_message(),
							'step_message'         => __( 'Pysäytetty: maksullisen Veo-pyynnön tulos jäi epäselväksi. Tarkista ennen uutta pyyntöä.', I4WARE_AIVB_TEXT_DOMAIN ),
						)
					);
					$this->db->append_log( $job_id, 'error', $start->get_error_message() );
					return array( 'ok' => false, 'status' => 'failed', 'message' => $start->get_error_message() );
				}
				return $this->handle_step_error( $job, $start, 'video_generating', false );
			}

			// Immediately persist returned Google Cloud operation name!
			$operations[ $key ] = (string) $start['operation_name'];
			$this->db->update_job(
				$job_id,
				array(
					'status'              => 'video_generating',
					'veo_operations_json' => wp_json_encode( $operations ),
					'retry_count'         => 0,
					'last_error'          => '',
					'step_message'        => sprintf(
						/* translators: 1: clip number, 2: total clips */
						__( 'Veo 3.1 -operaatio käynnistetty klipille %1$d / %2$d.', I4WARE_AIVB_TEXT_DOMAIN ),
						$idx,
						count( $clip_specs )
					),
				)
			);
			$this->db->append_log(
				$job_id,
				'info',
				sprintf( __( 'Klipin %1$d Veo-operaatiotunnus tallennettu: %2$s', I4WARE_AIVB_TEXT_DOMAIN ), $idx, $operations[ $key ] )
			);

			$this->schedule_step( $job_id, $job['is_simulated'] ? 1 : 20 );
			return array(
				'ok'      => true,
				'status'  => 'video_generating',
				'message' => __( 'Veo-operaatio käynnistetty ja tallennettu.', I4WARE_AIVB_TEXT_DOMAIN ),
			);
		}

		// All clips are present -> transition to merge & FFprobe validation step!
		$this->db->update_job(
			$job_id,
			array(
				'status'       => 'video_merging',
				'step_message' => __( 'Yhdistetään klipit FFmpegillä ja varmennetaan FFprobella (1920×1080 + ääni)…', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->schedule_step( $job_id, 1 );

		return array(
			'ok'      => true,
			'status'  => 'video_merging',
			'message' => __( 'Kaikki klipit valmiit, siirrytään yhdistämiseen.', I4WARE_AIVB_TEXT_DOMAIN ),
		);
	}

	/**
	 * Stage 3: Merge clips with FFmpeg and verify 1920x1080 + audio with FFprobe.
	 * On failure, completed clips remain untouched on disk for retry.
	 *
	 * @param array<string, mixed> $job
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function step_merge_and_verify_video( array $job ) {
		$job_id = (int) $job['id'];
		$clips  = is_array( $job['clips'] ) ? $job['clips'] : array();
		ksort( $clips, SORT_NUMERIC );
		$ordered_paths = array_values( $clips );

		$job_dir = $this->storage->ensure_job_dir( $job_id );
		if ( is_wp_error( $job_dir ) ) {
			return $this->fail_job( $job_id, $job_dir->get_error_message() );
		}
		$final_path = $job_dir . DIRECTORY_SEPARATOR . 'final.mp4';

		$meta = $this->ffmpeg->merge_and_verify( $ordered_paths, $final_path, (bool) $job['is_simulated'] );
		if ( is_wp_error( $meta ) ) {
			// Preserve all completed clips on disk and report clearly in admin UI!
			$this->db->update_job(
				$job_id,
				array(
					'status'       => 'merge_failed',
					'last_error'   => $meta->get_error_message(),
					'step_message' => __( 'Videon yhdistäminen tai FFprobe-tarkistus epäonnistui. Valmistuneet klipit säilytettiin uudelleenyritystä varten.', I4WARE_AIVB_TEXT_DOMAIN ),
				)
			);
			$this->db->append_log( $job_id, 'error', $meta->get_error_message() );
			return array( 'ok' => false, 'status' => 'merge_failed', 'message' => $meta->get_error_message() );
		}

		$this->db->update_job(
			$job_id,
			array(
				'status'                => 'awaiting_video_approval',
				'final_video_path'      => $final_path,
				'final_video_meta_json' => wp_json_encode( $meta ),
				'retry_count'           => 0,
				'last_error'            => '',
				'step_message'          => __( 'Full HD -video valmis esikatseltavaksi. Hyväksy video ennen YouTube-latausta.', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->db->append_log(
			$job_id,
			'info',
			sprintf(
				/* translators: 1: width, 2: height */
				__( 'Lopullinen MP4 valmis (%1$d×%2$d, ääni säilyi). Odottaa ylläpitäjän hyväksyntää YouTube-lataukselle.', I4WARE_AIVB_TEXT_DOMAIN ),
				(int) ( $meta['width'] ?? 1920 ),
				(int) ( $meta['height'] ?? 1080 )
			)
		);

		return array(
			'ok'      => true,
			'status'  => 'awaiting_video_approval',
			'message' => __( 'Video valmis esikatseluun.', I4WARE_AIVB_TEXT_DOMAIN ),
		);
	}

	/**
	 * Stage 4: Idempotent Resumable YouTube upload (never uploads a second time if video_id exists).
	 *
	 * @param array<string, mixed> $job
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function step_upload_to_youtube( array $job ) {
		$job_id = (int) $job['id'];

		// Strict idempotency guard: if video was already uploaded, skip straight to draft creation!
		if ( ! empty( $job['youtube_video_id'] ) && ! empty( $job['youtube_video_url'] ) ) {
			$this->db->update_job(
				$job_id,
				array(
					'status'       => 'creating_draft',
					'step_message' => __( 'YouTube-video on jo ladattu. Siirrytään WordPress-luonnokseen…', I4WARE_AIVB_TEXT_DOMAIN ),
				)
			);
			$this->db->append_log( $job_id, 'info', __( 'Ohitettiin uusi YouTube-lataus: videotunnus on jo tallennettu työhön.', I4WARE_AIVB_TEXT_DOMAIN ) );
			$this->schedule_step( $job_id, 1 );
			return array( 'ok' => true, 'status' => 'creating_draft', 'message' => __( 'YouTube-lataus jo valmis.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$file_path = (string) ( $job['final_video_path'] ?? '' );
		if ( '' === $file_path || ! I4ware_AIVB_Storage::file_is_readable( $file_path ) ) {
			return $this->fail_job( $job_id, __( 'Lopullista MP4-videotiedostoa ei löydy YouTube-latausta varten.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$session_uri = $this->db->get_youtube_session_uri( $job );

		// Step 4a: Initiate resumable session if none saved yet.
		if ( '' === $session_uri ) {
			$init = $this->youtube->initiate_resumable_upload( $job, $file_path );
			if ( is_wp_error( $init ) ) {
				return $this->handle_step_error( $job, $init, 'upload_queued', true );
			}
			$session_uri = (string) $init['session_uri'];
			$this->db->set_youtube_session_uri( $job_id, $session_uri );
			$this->db->update_job(
				$job_id,
				array(
					'status'                 => 'uploading',
					'youtube_bytes_uploaded' => 0,
					'retry_count'            => 0,
					'step_message'           => __( 'YouTube-latausistunto aloitettu, lähetetään videota…', I4WARE_AIVB_TEXT_DOMAIN ),
				)
			);
			$this->db->append_log( $job_id, 'info', __( 'Jatkettava YouTube-latausistunto avattu ja tallennettu salattuna.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		// Step 4b: Upload next chunk (or query 308 resume offset and continue).
		$chunk_res = $this->youtube->upload_next_chunk( $job, $session_uri, $file_path, (int) $job['youtube_bytes_uploaded'] );
		if ( is_wp_error( $chunk_res ) ) {
			$err_data = $chunk_res->get_error_data();
			// Only clear expired session URI if YouTube explicitly returned 404/410 (session gone) and no video_id exists.
			if ( is_array( $err_data ) && ! empty( $err_data['session_expired'] ) ) {
				$this->db->set_youtube_session_uri( $job_id, '' );
				$this->db->update_job( $job_id, array( 'youtube_bytes_uploaded' => 0 ) );
			}
			return $this->handle_step_error( $job, $chunk_res, 'uploading', true );
		}

		if ( empty( $chunk_res['completed'] ) ) {
			$uploaded = (int) $chunk_res['bytes_uploaded'];
			$total    = max( 1, (int) filesize( $file_path ) );
			$pct      = min( 99, (int) round( ( $uploaded / $total ) * 100 ) );
			$this->db->update_job(
				$job_id,
				array(
					'status'                 => 'uploading',
					'youtube_bytes_uploaded' => $uploaded,
					'retry_count'            => 0,
					'step_message'           => sprintf( __( 'Ladataan YouTubeen… %d%%', I4WARE_AIVB_TEXT_DOMAIN ), $pct ),
				)
			);
			$this->schedule_step( $job_id, 1 );
			return array( 'ok' => true, 'status' => 'uploading', 'message' => sprintf( __( 'Ladattu %d%%', I4WARE_AIVB_TEXT_DOMAIN ), $pct ) );
		}

		// Completed -> save video ID, URL, actual privacy, and clear session URI.
		$this->db->set_youtube_session_uri( $job_id, '' );
		$this->db->update_job(
			$job_id,
			array(
				'status'                 => 'creating_draft',
				'youtube_bytes_uploaded' => (int) $chunk_res['bytes_uploaded'],
				'youtube_video_id'       => (string) $chunk_res['video_id'],
				'youtube_video_url'      => (string) $chunk_res['video_url'],
				'youtube_actual_privacy' => (string) $chunk_res['actual_privacy'],
				'retry_count'            => 0,
				'last_error'             => '',
				'step_message'           => __( 'YouTube-lataus valmis. Luodaan WordPress-artikkelin luonnosta…', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->db->append_log(
			$job_id,
			'info',
			sprintf(
				/* translators: 1: YouTube video ID, 2: actual privacy status */
				__( 'Video ladattu YouTubeen (ID: %1$s, toteutunut näkyvyys: %2$s).', I4WARE_AIVB_TEXT_DOMAIN ),
				(string) $chunk_res['video_id'],
				(string) $chunk_res['actual_privacy']
			)
		);

		$this->schedule_step( $job_id, 1 );
		return array( 'ok' => true, 'status' => 'creating_draft', 'message' => __( 'YouTube-lataus valmis.', I4WARE_AIVB_TEXT_DOMAIN ) );
	}

	/**
	 * Stage 5: Create or update WordPress draft post and perform controlled temp file cleanup.
	 *
	 * @param array<string, mixed> $job
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function step_create_or_update_draft( array $job ) {
		$job_id = (int) $job['id'];
		$res    = $this->post_creator->create_or_update_draft( $job );

		if ( is_wp_error( $res ) ) {
			return $this->fail_job( $job_id, $res->get_error_message() );
		}

		$post_id = (int) $res['post_id'];
		$action  = ! empty( $res['updated'] )
			? __( 'Olemassa oleva WordPress-luonnos päivitetty.', I4WARE_AIVB_TEXT_DOMAIN )
			: __( 'WordPress-artikkelin luonnos luotu.', I4WARE_AIVB_TEXT_DOMAIN );

		// Controlled cleanup of temporary video/image files after completion.
		$cleaned = false;
		if ( $this->config->get( 'cleanup_temp_on_done' ) ) {
			$cleaned = $this->storage->cleanup_job_files( $job_id );
		}

		$this->db->update_job(
			$job_id,
			array(
				'status'           => 'completed',
				'wp_post_id'       => $post_id,
				'final_video_path' => $cleaned ? '' : (string) $job['final_video_path'],
				'retry_count'      => 0,
				'last_error'       => '',
				'step_message'     => $action,
			)
		);

		$log_msg = sprintf(
			/* translators: 1: action summary, 2: WP post ID */
			__( '%1$s (Artikkeli #%2$d).', I4WARE_AIVB_TEXT_DOMAIN ),
			$action,
			$post_id
		);
		if ( ! empty( $res['polylang_applied'] ) ) {
			$log_msg .= ' ' . __( 'Polylang-kieli asetettu.', I4WARE_AIVB_TEXT_DOMAIN );
		}
		if ( $cleaned ) {
			$log_msg .= ' ' . __( 'Väliaikaiset tiedostot siivottu.', I4WARE_AIVB_TEXT_DOMAIN );
		}
		$this->db->append_log( $job_id, 'info', $log_msg );

		return array(
			'ok'      => true,
			'status'  => 'completed',
			'message' => $action,
		);
	}

	/**
	 * Determine the exact idempotent stage to resume from without repeating completed paid/upload steps.
	 *
	 * @param array<string, mixed> $job
	 * @return string
	 */
	private function determine_resume_status( array $job ) {
		if ( ! empty( $job['youtube_video_id'] ) && ! empty( $job['youtube_video_url'] ) ) {
			return 'creating_draft';
		}
		if ( '' !== (string) ( $job['final_video_path'] ?? '' ) && I4ware_AIVB_Storage::file_is_readable( (string) $job['final_video_path'] ) ) {
			if ( in_array( $job['status'], array( 'uploading', 'upload_queued', 'failed' ), true ) && '' !== $this->db->get_youtube_session_uri( $job ) ) {
				return 'uploading';
			}
			return 'awaiting_video_approval';
		}

		$script_clips = isset( $job['script']['clips'] ) && is_array( $job['script']['clips'] ) ? $job['script']['clips'] : array();
		if ( empty( $script_clips ) ) {
			return 'script_queued';
		}

		$saved_clips = is_array( $job['clips'] ) ? $job['clips'] : array();
		$ready_count = 0;
		foreach ( $script_clips as $cs ) {
			$k = (string) ( $cs['clip_index'] ?? 0 );
			if ( ! empty( $saved_clips[ $k ] ) && I4ware_AIVB_Storage::file_is_readable( (string) $saved_clips[ $k ] ) ) {
				$ready_count++;
			}
		}

		if ( $ready_count === count( $script_clips ) && $ready_count > 0 ) {
			return 'video_merging';
		}

		if ( 'awaiting_script_approval' === $job['status'] ) {
			return 'awaiting_script_approval';
		}

		return 'video_generating';
	}

	/**
	 * Automatically retry ONLY transient errors when safe (no duplicate billing/uploads).
	 *
	 * @param array<string, mixed> $job
	 * @param WP_Error             $error
	 * @param string               $retry_status
	 * @param bool                 $allow_auto_retry
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function handle_step_error( array $job, WP_Error $error, $retry_status, $allow_auto_retry ) {
		$job_id       = (int) $job['id'];
		$err_data     = $error->get_error_data();
		$is_transient = is_array( $err_data ) && ! empty( $err_data['transient'] );
		$retries      = (int) $job['retry_count'];

		if ( $allow_auto_retry && $is_transient && $retries < self::MAX_RETRIES ) {
			$next_retry = $retries + 1;
			$delay      = min( 300, 30 * $next_retry );
			$this->db->update_job(
				$job_id,
				array(
					'status'       => $retry_status,
					'retry_count'  => $next_retry,
					'last_error'   => $error->get_error_message(),
					'step_message' => sprintf(
						/* translators: 1: retry number, 2: max retries, 3: delay seconds */
						__( 'Tilapäinen virhe — uusi yritys (%1$d/%2$d) %3$d s kuluttua.', I4WARE_AIVB_TEXT_DOMAIN ),
						$next_retry,
						self::MAX_RETRIES,
						$delay
					),
				)
			);
			$this->db->append_log( $job_id, 'warning', $error->get_error_message() );
			$this->schedule_step( $job_id, $delay );

			return array(
				'ok'      => false,
				'status'  => $retry_status,
				'message' => $error->get_error_message(),
			);
		}

		return $this->fail_job( $job_id, $error->get_error_message() );
	}

	/**
	 * Mark a job failed with redacted error message.
	 *
	 * @param int    $job_id
	 * @param string $message
	 * @return array{ok: bool, status: string, message: string}
	 */
	private function fail_job( $job_id, $message ) {
		$this->db->update_job(
			$job_id,
			array(
				'status'       => 'failed',
				'last_error'   => $message,
				'step_message' => __( 'Virhe pysäytti työn — tarkista loki ja jatka keskeneräisestä vaiheesta.', I4WARE_AIVB_TEXT_DOMAIN ),
			)
		);
		$this->db->append_log( $job_id, 'error', $message );

		return array(
			'ok'      => false,
			'status'  => 'failed',
			'message' => $message,
		);
	}
}
