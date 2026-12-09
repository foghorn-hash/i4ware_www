<?php
/**
 * Gemini Developer API client for structured JSON script, Veo prompts, YouTube metadata, and blog copy.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Gemini_Client {

	const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/** @var I4ware_AIVB_Config */
	private $config;

	public function __construct( I4ware_AIVB_Config $config ) {
		$this->config = $config;
	}

	/**
	 * Generate and validate structured script JSON for a job.
	 *
	 * @param array<string, mixed> $job
	 * @return array<string, mixed>|WP_Error
	 */
	public function generate_script( array $job ) {
		if ( ! empty( $job['is_simulated'] ) || $this->config->is_simulation_mode() ) {
			$simulated = $this->build_simulated_script( $job );
			return $this->validate_script_payload( $simulated, (int) $job['clip_count'] );
		}

		$api_key = trim( (string) $this->config->get( 'gemini_api_key' ) );
		if ( '' === $api_key ) {
			return new WP_Error(
				'gemini_key_missing',
				__( 'Gemini API -avain puuttuu. Määritä se asetuksissa, wp-config.php:ssä tai ympäristömuuttujassa.', I4WARE_AIVB_TEXT_DOMAIN )
			);
		}

		$configured_model = sanitize_text_field( (string) $this->config->get( 'gemini_model' ) );
		if ( '' === $configured_model || 'gemini-2.5-flash' === $configured_model ) {
			$configured_model = 'gemini-3.5-flash-lite';
		}

		$model_chain = array_values(
			array_unique(
				array(
					$configured_model,
					'gemini-3.5-flash-lite',
					'gemini-3.5-flash',
					'gemini-3.8-flash',
				)
			)
		);

		$body = array(
			'systemInstruction' => array(
				'parts' => array(
					array( 'text' => $this->build_system_instruction( $job ) ),
				),
			),
			'contents'          => array(
				array(
					'role'  => 'user',
					'parts' => array(
						array( 'text' => $this->build_user_prompt( $job ) ),
					),
				),
			),
			'generationConfig'  => array(
				'temperature'      => 0.5,
				'responseMimeType' => 'application/json',
				'responseSchema'   => $this->get_response_schema(),
			),
		);

		$data       = null;
		$last_error = null;

		foreach ( $model_chain as $model ) {
			$endpoint = self::API_BASE . rawurlencode( $model ) . ':generateContent';

			$response = wp_remote_post(
				$endpoint,
				array(
					'timeout' => 90,
					'headers' => array(
						'Content-Type'   => 'application/json',
						'x-goog-api-key' => $api_key,
					),
					'body'    => wp_json_encode( $body ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return new WP_Error(
					'gemini_http_error',
					$this->config->redact_secrets( $response->get_error_message() ),
					array( 'transient' => true )
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$raw  = (string) wp_remote_retrieve_body( $response );
			$resp = json_decode( $raw, true );

			if ( $code >= 200 && $code < 300 ) {
				$data = $resp;
				break;
			}

			$err_msg   = isset( $resp['error']['message'] ) ? (string) $resp['error']['message'] : 'HTTP ' . $code;
			$transient = in_array( $code, array( 429, 500, 502, 503, 504 ), true );
			$last_error = new WP_Error(
				'gemini_api_error',
				sprintf(
					/* translators: 1: HTTP status code, 2: error message */
					__( 'Gemini API -virhe (%1$d): %2$s', I4WARE_AIVB_TEXT_DOMAIN ),
					$code,
					$this->config->redact_secrets( $err_msg )
				),
				array( 'transient' => $transient )
			);

			// Automatically fall back to next model if the requested model is retired/unavailable (404) or overloaded (503).
			if ( 404 === $code || 503 === $code ) {
				continue;
			}
			return $last_error;
		}

		if ( ! is_array( $data ) ) {
			return $last_error ?: new WP_Error( 'gemini_api_error', __( 'Gemini API -kutsu epäonnistui.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$json_text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
		if ( ! is_string( $json_text ) || '' === trim( $json_text ) ) {
			return new WP_Error( 'gemini_empty_response', __( 'Gemini palautti tyhjän vastauksen.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$decoded = json_decode( $json_text, true );
		if ( ! is_array( $decoded ) ) {
			return new WP_Error( 'gemini_invalid_json', __( 'Geminiltä saatu vastaus ei ollut kelvollista JSONia.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return $this->validate_script_payload( $decoded, (int) $job['clip_count'] );
	}

	/**
	 * Strictly validate and normalize the structured JSON script payload before saving or displaying.
	 *
	 * @param array<string, mixed> $payload
	 * @param int                  $expected_clips
	 * @return array<string, mixed>|WP_Error
	 */
	public function validate_script_payload( array $payload, $expected_clips ) {
		$expected_clips = max( 1, min( 6, (int) $expected_clips ) );

		if ( empty( $payload['clips'] ) || ! is_array( $payload['clips'] ) ) {
			return new WP_Error( 'script_missing_clips', __( 'Käsikirjoituksesta puuttuu clips-taulukko.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$clean_clips = array();
		foreach ( array_values( $payload['clips'] ) as $idx => $clip ) {
			if ( ! is_array( $clip ) ) {
				continue;
			}
			$scene     = sanitize_textarea_field( (string) ( $clip['scene_description'] ?? '' ) );
			$prompt_en = sanitize_textarea_field( (string) ( $clip['veo_prompt_en'] ?? '' ) );
			$voiceover = sanitize_textarea_field( (string) ( $clip['voiceover_text'] ?? '' ) );

			if ( '' === $scene || '' === $prompt_en || '' === $voiceover ) {
				return new WP_Error(
					'script_clip_incomplete',
					sprintf(
						/* translators: %d: clip number */
						__( 'Klipin %d tiedot ovat puutteelliset (kuvaus, englanninkielinen Veo-prompti ja puheteksti vaaditaan).', I4WARE_AIVB_TEXT_DOMAIN ),
						$idx + 1
					)
				);
			}

			$clean_clips[] = array(
				'clip_index'        => $idx + 1,
				'scene_description' => $scene,
				'veo_prompt_en'     => $prompt_en,
				'voiceover_text'    => $voiceover,
			);
		}

		if ( count( $clean_clips ) !== $expected_clips ) {
			return new WP_Error(
				'script_clip_count_mismatch',
				sprintf(
					/* translators: 1: returned clip count, 2: expected clip count */
					__( 'Klippien määrä (%1$d) ei vastaa pyydettyä määrää (%2$d).', I4WARE_AIVB_TEXT_DOMAIN ),
					count( $clean_clips ),
					$expected_clips
				)
			);
		}

		$yt = isset( $payload['youtube'] ) && is_array( $payload['youtube'] ) ? $payload['youtube'] : array();
		$yt_title = sanitize_text_field( (string) ( $yt['title'] ?? '' ) );
		$yt_desc  = sanitize_textarea_field( (string) ( $yt['description'] ?? '' ) );
		$yt_tags  = array();
		if ( ! empty( $yt['tags'] ) && is_array( $yt['tags'] ) ) {
			foreach ( $yt['tags'] as $tag ) {
				$t = sanitize_text_field( (string) $tag );
				if ( '' !== $t ) {
					$yt_tags[] = $t;
				}
			}
		}

		if ( '' === $yt_title || '' === $yt_desc ) {
			return new WP_Error( 'script_youtube_incomplete', __( 'YouTube-otsikko tai kuvaus puuttuu käsikirjoituksesta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$blog         = isset( $payload['blog'] ) && is_array( $payload['blog'] ) ? $payload['blog'] : array();
		$blog_title   = sanitize_text_field( (string) ( $blog['title'] ?? '' ) );
		$blog_lead    = sanitize_textarea_field( (string) ( $blog['lead'] ?? '' ) );
		$blog_content = wp_kses_post( (string) ( $blog['content_html'] ?? '' ) );

		if ( '' === $blog_title || '' === $blog_lead || '' === trim( wp_strip_all_tags( $blog_content ) ) ) {
			return new WP_Error( 'script_blog_incomplete', __( 'Blogin otsikko, ingressi tai sisältö puuttuu käsikirjoituksesta.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		return array(
			'clips'   => $clean_clips,
			'youtube' => array(
				'title'       => mb_substr( $yt_title, 0, 100 ),
				'description' => mb_substr( $yt_desc, 0, 5000 ),
				'tags'        => array_slice( array_values( array_unique( $yt_tags ) ), 0, 15 ),
			),
			'blog'    => array(
				'title'        => $blog_title,
				'lead'         => $blog_lead,
				'content_html' => $blog_content,
			),
		);
	}

	/**
	 * Build Gemini system instruction enforcing factual grounding and screenshot fidelity.
	 *
	 * @param array<string, mixed> $job
	 * @return string
	 */
	private function build_system_instruction( array $job ) {
		$lang_map  = array(
			'fi' => 'Finnish (fi)',
			'en' => 'English (en)',
			'sv' => 'Swedish (sv)',
		);
		$lang_name = $lang_map[ $job['language'] ?? 'fi' ] ?? 'Finnish (fi)';

		$rules = array(
			'You are a senior B2B software video director and editorial writer for i4ware Software.',
			'Output MUST strictly match the requested JSON schema.',
			'CRITICAL FACTUAL GROUNDING: The product URL is provided strictly as a reference link. Do NOT invent, assume, or fabricate product features, pricing, metrics, certifications, or capabilities that were not explicitly provided by the user. Keep every claim strictly anchored to the user inputs.',
			'Each video clip is 8 seconds long in 16:9 widescreen 1080p Full HD generated by Google Cloud Veo 3.1 with native audio.',
			'Write `veo_prompt_en` strictly in crisp, cinematic English describing camera motion, framing, lighting, pacing, and ambient/voice cues.',
			'Write `scene_description`, `voiceover_text`, YouTube metadata (`title`, `description`, `tags`), and blog copy (`title`, `lead`, `content_html`) in ' . $lang_name . '.',
			'Keep each clip `voiceover_text` natural and speakable within 6 to 7.5 seconds (~14 to 18 words).',
			'Format `blog.content_html` using clean semantic HTML (`<p>`, `<h2>`, `<ul>`, `<li>`, `<strong>`) with no `<h1>` and no `<script>` or inline styles.',
		);

		if ( ! empty( $job['source_image_id'] ) && ! empty( $job['source_image_is_screenshot'] ) ) {
			$rules[] = 'SCREENSHOT FIDELITY REQUIREMENT: The user attached a real product UI screenshot as the source image. In `veo_prompt_en` (especially clip 1 and any UI scenes), explicitly instruct Veo 3.1 to preserve the exact user interface layout, typography, labels, buttons, colors, and on-screen text from the source image as faithfully as possible, using only subtle, clean camera movement (e.g. gentle push-in or slight parallax) without distorting or hallucinating UI text.';
		}

		return implode( "\n", $rules );
	}

	/**
	 * Build user prompt from job metadata.
	 *
	 * @param array<string, mixed> $job
	 * @return string
	 */
	private function build_user_prompt( array $job ) {
		$lines = array(
			'Create a complete video blog production package with the following inputs:',
			'- Product Name: ' . (string) $job['product_name'],
			'- Product Reference URL (not scraped; reference link only): ' . (string) $job['product_url'],
			'- Video Topic & Goal: ' . (string) $job['topic_goal'],
			'- Target Audience: ' . ( (string) $job['target_audience'] ?: 'B2B decision makers and technical teams' ),
			'- Publication Language: ' . strtoupper( (string) $job['language'] ),
			'- Exact Number of 8-Second Clips: ' . (int) $job['clip_count'],
			'- Call to Action (CTA): ' . ( (string) $job['cta_text'] ?: 'Tutustu tuotteeseen verkkosivuillamme.' ),
			'- Source Image Provided: ' . ( ! empty( $job['source_image_id'] ) ? 'Yes' : 'No' ),
			'- Source Image Is Product UI Screenshot: ' . ( ! empty( $job['source_image_is_screenshot'] ) ? 'Yes — preserve exact UI and on-screen text in veo_prompt_en' : 'No' ),
		);

		return implode( "\n", $lines );
	}

	/**
	 * Gemini structured output schema.
	 *
	 * @return array<string, mixed>
	 */
	private function get_response_schema() {
		return array(
			'type'       => 'OBJECT',
			'required'   => array( 'clips', 'youtube', 'blog' ),
			'properties' => array(
				'clips'   => array(
					'type'  => 'ARRAY',
					'items' => array(
						'type'       => 'OBJECT',
						'required'   => array( 'clip_index', 'scene_description', 'veo_prompt_en', 'voiceover_text' ),
						'properties' => array(
							'clip_index'        => array( 'type' => 'INTEGER' ),
							'scene_description' => array( 'type' => 'STRING' ),
							'veo_prompt_en'     => array( 'type' => 'STRING' ),
							'voiceover_text'    => array( 'type' => 'STRING' ),
						),
					),
				),
				'youtube' => array(
					'type'       => 'OBJECT',
					'required'   => array( 'title', 'description', 'tags' ),
					'properties' => array(
						'title'       => array( 'type' => 'STRING' ),
						'description' => array( 'type' => 'STRING' ),
						'tags'        => array(
							'type'  => 'ARRAY',
							'items' => array( 'type' => 'STRING' ),
						),
					),
				),
				'blog'    => array(
					'type'       => 'OBJECT',
					'required'   => array( 'title', 'lead', 'content_html' ),
					'properties' => array(
						'title'        => array( 'type' => 'STRING' ),
						'lead'         => array( 'type' => 'STRING' ),
						'content_html' => array( 'type' => 'STRING' ),
					),
				),
			),
		);
	}

	/**
	 * Deterministic simulated response for safe zero-cost testing.
	 *
	 * @param array<string, mixed> $job
	 * @return array<string, mixed>
	 */
	private function build_simulated_script( array $job ) {
		$product    = (string) $job['product_name'];
		$url        = (string) $job['product_url'];
		$topic      = (string) $job['topic_goal'];
		$audience   = (string) ( $job['target_audience'] ?: 'B2B-tiimit' );
		$cta        = (string) ( $job['cta_text'] ?: 'Tutustu ratkaisuun lisää.' );
		$lang       = (string) ( $job['language'] ?: 'fi' );
		$clip_count = max( 1, min( 6, (int) $job['clip_count'] ) );
		$is_ui      = ! empty( $job['source_image_id'] ) && ! empty( $job['source_image_is_screenshot'] );

		$clips = array();
		for ( $i = 1; $i <= $clip_count; $i++ ) {
			$ui_clause = ( 1 === $i && $is_ui )
				? 'Preserve the exact user interface layout, typography, buttons, and on-screen text from the attached product screenshot without distortion; apply only a smooth, subtle camera push-in. '
				: '';

			if ( 'en' === $lang ) {
				$scene     = sprintf( 'Clip %d: Visual overview of %s focusing on %s.', $i, $product, $topic );
				$voiceover = ( $i === $clip_count )
					? sprintf( 'Discover %s today. %s', $product, $cta )
					: sprintf( 'See how %s supports %s with a clear workflow.', $product, $audience );
			} elseif ( 'sv' === $lang ) {
				$scene     = sprintf( 'Klipp %d: Visuell genomgång av %s med fokus på %s.', $i, $product, $topic );
				$voiceover = ( $i === $clip_count )
					? sprintf( 'Upptäck %s idag. %s', $product, $cta )
					: sprintf( 'Se hur %s hjälper %s i det dagliga arbetet.', $product, $audience );
			} else {
				$scene     = sprintf( 'Klippi %d: Visuaalinen esittely tuotteesta %s aiheesta %s.', $i, $product, $topic );
				$voiceover = ( $i === $clip_count )
					? sprintf( 'Tutustu tuotteeseen %s nyt. %s', $product, $cta )
					: sprintf( 'Katso, miten %s tukee kohderyhmää %s tavoitteen mukaisesti.', $product, $audience );
			}

			$clips[] = array(
				'clip_index'        => $i,
				'scene_description' => $scene,
				'veo_prompt_en'     => $ui_clause . sprintf(
					'16:9 widescreen 1080p clean corporate software showcase for "%s", scene %d of %d, crisp lighting, smooth steady camera motion, subtle ambient studio audio.',
					$product,
					$i,
					$clip_count
				),
				'voiceover_text'    => $voiceover,
			);
		}

		if ( 'en' === $lang ) {
			$yt_title   = sprintf( '[SIMULATION] %s — Product Video Overview', $product );
			$yt_desc    = sprintf( "%s\n\nTarget audience: %s\n%s\n%s", $topic, $audience, $cta, $url );
			$blog_title = sprintf( '%s: Video Overview', $product );
			$blog_lead  = sprintf( 'In this video blog post we introduce %s for %s, focusing on %s.', $product, $audience, $topic );
			$blog_html  = sprintf(
				'<p>%s</p><h2>Why %s matters</h2><p>This summary stays strictly within the information provided by the administrator for %s.</p><p><strong>Next step:</strong> %s</p>',
				esc_html( $topic ),
				esc_html( $product ),
				esc_html( $audience ),
				esc_html( $cta )
			);
		} elseif ( 'sv' === $lang ) {
			$yt_title   = sprintf( '[SIMULERING] %s — Produktvideo', $product );
			$yt_desc    = sprintf( "%s\n\nMålgrupp: %s\n%s\n%s", $topic, $audience, $cta, $url );
			$blog_title = sprintf( '%s: Videogenomgång', $product );
			$blog_lead  = sprintf( 'I det här videoblogginlägget presenterar vi %s för %s med fokus på %s.', $product, $audience, $topic );
			$blog_html  = sprintf(
				'<p>%s</p><h2>Sammanfattning</h2><p>Innehållet baseras enbart på de uppgifter som administratören angivit för %s.</p><p><strong>Nästa steg:</strong> %s</p>',
				esc_html( $topic ),
				esc_html( $product ),
				esc_html( $cta )
			);
		} else {
			$yt_title   = sprintf( '[SIMULAATIO] %s — Tuotevideoesittely', $product );
			$yt_desc    = sprintf( "%s\n\nKohdeyleisö: %s\n%s\n%s", $topic, $audience, $cta, $url );
			$blog_title = sprintf( '%s: Videoesittely', $product );
			$blog_lead  = sprintf( 'Tässä videoblogissa esittelemme tuotteen %s kohderyhmälle %s aiheesta %s.', $product, $audience, $topic );
			$blog_html  = sprintf(
				'<p>%s</p><h2>Keskeinen tavoite</h2><p>Tämä esittely perustuu ylläpitäjän antamiin tuotetietoihin tuotteesta %s.</p><p><strong>Toimintakehote:</strong> %s</p>',
				esc_html( $topic ),
				esc_html( $product ),
				esc_html( $cta )
			);
		}

		return array(
			'clips'   => $clips,
			'youtube' => array(
				'title'       => $yt_title,
				'description' => $yt_desc,
				'tags'        => array( 'i4ware', sanitize_title( $product ), 'video', $lang ),
			),
			'blog'    => array(
				'title'        => $blog_title,
				'lead'         => $blog_lead,
				'content_html' => $blog_html,
			),
		);
	}
}
