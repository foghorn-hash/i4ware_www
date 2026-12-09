<?php
/**
 * FFmpeg & FFprobe preflight checks, Full HD concatenation with audio preservation, and stream validation.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_FFmpeg_Service {

	/** @var I4ware_AIVB_Config */
	private $config;

	public function __construct( I4ware_AIVB_Config $config ) {
		$this->config = $config;
	}

	/**
	 * Verify FFmpeg and FFprobe execution under the active PHP/background worker user.
	 *
	 * @return array{ok: bool, exec_enabled: bool, user: string, ffmpeg_ok: bool, ffmpeg_version: string, ffprobe_ok: bool, ffprobe_version: string, error: string}
	 */
	public function preflight_check() {
		$user         = function_exists( 'get_current_user' ) ? (string) get_current_user() : 'unknown';
		$exec_enabled = function_exists( 'exec' ) && ! in_array( 'exec', array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) ), true );

		if ( ! $exec_enabled ) {
			return array(
				'ok'              => false,
				'exec_enabled'    => false,
				'user'            => $user,
				'ffmpeg_ok'       => false,
				'ffmpeg_version'  => '',
				'ffprobe_ok'      => false,
				'ffprobe_version' => '',
				'error'           => __( 'PHP exec()-funktio on poistettu käytöstä tällä palvelimella.', I4WARE_AIVB_TEXT_DOMAIN ),
			);
		}

		$ffmpeg_bin  = trim( (string) $this->config->get( 'ffmpeg_binary' ) ) ?: 'ffmpeg';
		$ffprobe_bin = trim( (string) $this->config->get( 'ffprobe_binary' ) ) ?: 'ffprobe';

		$ff_res = $this->run_command( escapeshellcmd( $ffmpeg_bin ) . ' -version 2>&1' );
		$fp_res = $this->run_command( escapeshellcmd( $ffprobe_bin ) . ' -version 2>&1' );

		$ffmpeg_ok       = ( 0 === $ff_res['code'] );
		$ffprobe_ok      = ( 0 === $fp_res['code'] );
		$ffmpeg_version  = $ffmpeg_ok ? ( $ff_res['lines'][0] ?? 'ffmpeg' ) : '';
		$ffprobe_version = $ffprobe_ok ? ( $fp_res['lines'][0] ?? 'ffprobe' ) : '';

		$error = '';
		if ( ! $ffmpeg_ok || ! $ffprobe_ok ) {
			$missing = array();
			if ( ! $ffmpeg_ok ) {
				$missing[] = 'FFmpeg (' . $ffmpeg_bin . ')';
			}
			if ( ! $ffprobe_ok ) {
				$missing[] = 'FFprobe (' . $ffprobe_bin . ')';
			}
			$error = sprintf(
				/* translators: 1: missing binaries, 2: OS user */
				__( 'Puuttuvat tai suorittamattomat työkalut käyttäjällä %2$s: %1$s.', I4WARE_AIVB_TEXT_DOMAIN ),
				implode( ', ', $missing ),
				$user
			);
		}

		return array(
			'ok'              => $ffmpeg_ok && $ffprobe_ok,
			'exec_enabled'    => true,
			'user'            => $user,
			'ffmpeg_ok'       => $ffmpeg_ok,
			'ffmpeg_version'  => $ffmpeg_version,
			'ffprobe_ok'      => $ffprobe_ok,
			'ffprobe_version' => $ffprobe_version,
			'error'           => $error,
		);
	}

	/**
	 * Merge one or more MP4 clips into a single 1920x1080 MP4 preserving audio, then validate via FFprobe.
	 * Never deletes input clip files so retries remain possible on failure.
	 *
	 * @param string[] $clip_paths
	 * @param string   $output_path
	 * @param bool     $is_simulated
	 * @return array<string, mixed>|WP_Error
	 */
	public function merge_and_verify( array $clip_paths, $output_path, $is_simulated = false ) {
		$clip_paths = array_values( array_filter( $clip_paths, array( 'I4ware_AIVB_Storage', 'file_is_readable' ) ) );
		if ( empty( $clip_paths ) ) {
			return new WP_Error( 'ffmpeg_no_clips', __( 'Yhdistettäviä videoklippejä ei löytynyt levyltä.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$preflight = $this->preflight_check();

		// Simulation fallback when running on an environment without FFmpeg/FFprobe installed.
		if ( $is_simulated && ! $preflight['ok'] ) {
			if ( ! copy( $clip_paths[0], $output_path ) ) {
				return new WP_Error( 'sim_merge_copy_failed', __( 'Simuloidun lopullisen videon kopiointi epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
			}
			return array(
				'width'          => 1920,
				'height'         => 1080,
				'has_audio'      => true,
				'duration'       => count( $clip_paths ) * 8.0,
				'clip_count'     => count( $clip_paths ),
				'video_codec'    => 'h264 (simulated)',
				'audio_codec'    => 'aac (simulated)',
				'probe_verified' => false,
				'simulated_note' => __( 'FFmpeg/FFprobe ei ole asennettu tähän ympäristöön — käytettiin simuloitua metatietoa.', I4WARE_AIVB_TEXT_DOMAIN ),
			);
		}

		if ( 1 === count( $clip_paths ) ) {
			if ( ! copy( $clip_paths[0], $output_path ) ) {
				return new WP_Error( 'single_clip_copy_failed', __( 'Yksittäisen MP4-klipin kopiointi lopputiedostoksi epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
			}
		} else {
			if ( ! $preflight['ok'] ) {
				return new WP_Error( 'ffmpeg_unavailable', $preflight['error'] );
			}

			$merge = $this->concat_multiple_clips( $clip_paths, $output_path );
			if ( is_wp_error( $merge ) ) {
				return $merge;
			}
		}

		if ( ! $preflight['ffprobe_ok'] ) {
			return new WP_Error( 'ffprobe_unavailable', __( 'FFprobe ei ole käytettävissä lopputuloksen (1920×1080 + ääni) varmentamiseen.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return $this->probe_and_validate( $output_path, count( $clip_paths ) );
	}

	/**
	 * Probe an MP4 with FFprobe and strictly verify 1920x1080 resolution and preserved audio track.
	 *
	 * @param string $file_path
	 * @param int    $clip_count
	 * @return array<string, mixed>|WP_Error
	 */
	public function probe_and_validate( $file_path, $clip_count = 1 ) {
		if ( ! I4ware_AIVB_Storage::file_is_readable( $file_path ) ) {
			return new WP_Error( 'ffprobe_file_missing', __( 'Tarkistettavaa MP4-tiedostoa ei löydy.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$ffprobe_bin = trim( (string) $this->config->get( 'ffprobe_binary' ) ) ?: 'ffprobe';
		$cmd         = escapeshellcmd( $ffprobe_bin )
			. ' -v quiet -print_format json -show_format -show_streams '
			. escapeshellarg( $file_path ) . ' 2>&1';

		$res = $this->run_command( $cmd );
		if ( 0 !== $res['code'] ) {
			return new WP_Error(
				'ffprobe_failed',
				__( 'FFprobe-tarkistus epäonnistui: ', I4WARE_AIVB_TEXT_DOMAIN ) . implode( "\n", array_slice( $res['lines'], -5 ) )
			);
		}

		$json = json_decode( implode( "\n", $res['lines'] ), true );
		if ( ! is_array( $json ) || empty( $json['streams'] ) ) {
			return new WP_Error( 'ffprobe_parse_failed', __( 'FFprobe ei palauttanut stream-tietoja MP4-tiedostosta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$width       = 0;
		$height      = 0;
		$video_codec = '';
		$has_audio   = false;
		$audio_codec = '';

		foreach ( $json['streams'] as $stream ) {
			if ( ! is_array( $stream ) ) {
				continue;
			}
			$type = (string) ( $stream['codec_type'] ?? '' );
			if ( 'video' === $type && 0 === $width ) {
				$width       = (int) ( $stream['width'] ?? 0 );
				$height      = (int) ( $stream['height'] ?? 0 );
				$video_codec = (string) ( $stream['codec_name'] ?? '' );
			} elseif ( 'audio' === $type ) {
				$has_audio   = true;
				$audio_codec = (string) ( $stream['codec_name'] ?? '' );
			}
		}

		if ( 1920 !== $width || 1080 !== $height ) {
			return new WP_Error(
				'ffprobe_resolution_mismatch',
				sprintf(
					/* translators: 1: actual width, 2: actual height */
					__( 'Lopullisen videon resoluutio (%1$d×%2$d) ei vastaa vaadittua 1920×1080 Full HD -resoluutiota.', I4WARE_AIVB_TEXT_DOMAIN ),
					$width,
					$height
				)
			);
		}

		if ( ! $has_audio ) {
			return new WP_Error(
				'ffprobe_audio_missing',
				__( 'Lopullisesta MP4-videosta puuttuu ääniraita. Valmistuneet klipit säilytettiin uudelleenyritystä varten.', I4WARE_AIVB_TEXT_DOMAIN )
			);
		}

		$duration = isset( $json['format']['duration'] ) ? (float) $json['format']['duration'] : 0.0;

		return array(
			'width'          => $width,
			'height'         => $height,
			'has_audio'      => true,
			'duration'       => round( $duration, 2 ),
			'clip_count'     => (int) $clip_count,
			'video_codec'    => $video_codec,
			'audio_codec'    => $audio_codec,
			'probe_verified' => true,
		);
	}

	/**
	 * Concatenate multiple MP4 clips via filter_complex normalizing 1920x1080 + stereo AAC audio.
	 *
	 * @param string[] $clip_paths
	 * @param string   $output_path
	 * @return true|WP_Error
	 */
	private function concat_multiple_clips( array $clip_paths, $output_path ) {
		$ffmpeg_bin = trim( (string) $this->config->get( 'ffmpeg_binary' ) ) ?: 'ffmpeg';
		$n          = count( $clip_paths );

		$inputs       = array();
		$filter_parts = array();
		$concat_in    = '';

		for ( $i = 0; $i < $n; $i++ ) {
			$inputs[]       = '-i ' . escapeshellarg( $clip_paths[ $i ] );
			$filter_parts[] = sprintf(
				'[%1$d:v]scale=1920:1080:force_original_aspect_ratio=decrease,pad=1920:1080:(ow-iw)/2:(oh-ih)/2,setsar=1,format=yuv420p[v%1$d];'
				. '[%1$d:a]aresample=48000,aformat=sample_fmts=fltp:channel_layouts=stereo[a%1$d]',
				$i
			);
			$concat_in     .= sprintf( '[v%1$d][a%1$d]', $i );
		}

		$filter_complex = implode( ';', $filter_parts ) . ';' . $concat_in . sprintf( 'concat=n=%d:v=1:a=1[vout][aout]', $n );

		$tmp_output = $output_path . '.tmp.mp4';
		$cmd        = escapeshellcmd( $ffmpeg_bin )
			. ' -y ' . implode( ' ', $inputs )
			. ' -filter_complex ' . escapeshellarg( $filter_complex )
			. ' -map "[vout]" -map "[aout]"'
			. ' -c:v libx264 -preset medium -crf 18 -pix_fmt yuv420p'
			. ' -c:a aac -b:a 192k -movflags +faststart '
			. escapeshellarg( $tmp_output ) . ' 2>&1';

		$res = $this->run_command( $cmd );
		if ( 0 !== $res['code'] || ! is_file( $tmp_output ) || 0 === (int) filesize( $tmp_output ) ) {
			@unlink( $tmp_output );
			return new WP_Error(
				'ffmpeg_concat_failed',
				__( 'FFmpeg-klippien yhdistäminen epäonnistui (valmistuneet klipit säilytettiin): ', I4WARE_AIVB_TEXT_DOMAIN )
				. implode( ' | ', array_slice( $res['lines'], -6 ) )
			);
		}

		if ( ! @rename( $tmp_output, $output_path ) ) {
			@unlink( $tmp_output );
			return new WP_Error( 'ffmpeg_rename_failed', __( 'Yhdistetyn MP4-tiedoston siirto epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return true;
	}

	/**
	 * @param string $cmd
	 * @return array{code: int, lines: string[]}
	 */
	private function run_command( $cmd ) {
		$lines = array();
		$code  = 1;
		@exec( $cmd, $lines, $code );
		return array(
			'code'  => (int) $code,
			'lines' => is_array( $lines ) ? $lines : array(),
		);
	}
}
