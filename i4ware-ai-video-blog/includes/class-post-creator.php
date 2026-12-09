<?php
/**
 * Idempotent WordPress draft article creator with Gutenberg YouTube embed block and safe Polylang support.
 *
 * @package i4ware-ai-video-blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class I4ware_AIVB_Post_Creator {

	/**
	 * Create a new WordPress draft or update the existing linked draft for a job.
	 *
	 * @param array<string, mixed> $job
	 * @return array{post_id: int, updated: bool, polylang_applied: bool}|WP_Error
	 */
	public function create_or_update_draft( array $job ) {
		$script    = is_array( $job['script'] ) ? $job['script'] : array();
		$blog      = isset( $script['blog'] ) && is_array( $script['blog'] ) ? $script['blog'] : array();
		$video_url = esc_url_raw( (string) ( $job['youtube_video_url'] ?? '' ) );

		if ( '' === $video_url ) {
			return new WP_Error( 'draft_missing_video_url', __( 'YouTube-videon URL puuttuu, joten artikkeliluonnosta ei voi vielä luoda.', I4WARE_AIVB_TEXT_DOMAIN ) );
		}

		$title        = sanitize_text_field( (string) ( $blog['title'] ?? $job['product_name'] ) );
		$lead         = sanitize_textarea_field( (string) ( $blog['lead'] ?? '' ) );
		$content_html = wp_kses_post( (string) ( $blog['content_html'] ?? '' ) );
		$product_url  = esc_url_raw( (string) ( $job['product_url'] ?? '' ) );
		$product_name = sanitize_text_field( (string) ( $job['product_name'] ?? '' ) );
		$cta_text     = sanitize_text_field( (string) ( $job['cta_text'] ?? '' ) );

		if ( '' === $cta_text ) {
			$cta_text = sprintf(
				/* translators: %s: product name */
				__( 'Tutustu tuotteeseen: %s', I4WARE_AIVB_TEXT_DOMAIN ),
				$product_name
			);
		}

		$post_content = $this->build_gutenberg_content( $lead, $video_url, $content_html, $product_url, $cta_text );

		$existing_post_id = absint( $job['wp_post_id'] ?? 0 );
		$existing_post    = $existing_post_id > 0 ? get_post( $existing_post_id ) : null;
		$is_update        = ( $existing_post && 'trash' !== $existing_post->post_status );

		$postarr = array(
			'post_type'    => 'post',
			'post_status'  => 'draft',
			'post_title'   => $title,
			'post_excerpt' => $lead,
			'post_content' => $post_content,
		);

		if ( $is_update ) {
			$postarr['ID']          = $existing_post_id;
			$postarr['post_status'] = $existing_post->post_status; // Preserve status if admin already edited it, keep draft otherwise.
			$result_id              = wp_update_post( $postarr, true );
		} else {
			if ( ! empty( $job['created_by'] ) ) {
				$postarr['post_author'] = absint( $job['created_by'] );
			}
			$result_id = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $result_id ) ) {
			return $result_id;
		}

		$post_id = (int) $result_id;

		// Bidirectional link between job and WordPress post.
		update_post_meta( $post_id, '_i4ware_aivb_job_id', (int) $job['id'] );
		update_post_meta( $post_id, '_i4ware_aivb_youtube_video_id', sanitize_text_field( (string) ( $job['youtube_video_id'] ?? '' ) ) );
		update_post_meta( $post_id, '_i4ware_aivb_youtube_video_url', $video_url );

		// Apply Polylang language ONLY if Polylang is active AND the chosen language is configured on the site.
		$polylang_applied = $this->maybe_set_polylang_language( $post_id, (string) ( $job['language'] ?? 'fi' ) );

		return array(
			'post_id'          => $post_id,
			'updated'          => $is_update,
			'polylang_applied' => $polylang_applied,
		);
	}

	/**
	 * Build valid WordPress Gutenberg block markup with lead, YouTube embed block, body, and product CTA link.
	 *
	 * @param string $lead
	 * @param string $video_url
	 * @param string $content_html
	 * @param string $product_url
	 * @param string $cta_text
	 * @return string
	 */
	public function build_gutenberg_content( $lead, $video_url, $content_html, $product_url, $cta_text ) {
		$blocks = array();

		if ( '' !== trim( $lead ) ) {
			$blocks[] = "<!-- wp:paragraph {\"className\":\"i4ware-aivb-lead\"} -->\n"
				. '<p class="i4ware-aivb-lead"><strong>' . esc_html( $lead ) . "</strong></p>\n"
				. '<!-- /wp:paragraph -->';
		}

		// Standard WordPress Gutenberg YouTube Embed Block.
		$embed_attrs = wp_json_encode(
			array(
				'url'              => $video_url,
				'type'             => 'video',
				'providerNameSlug' => 'youtube',
				'responsive'       => true,
				'className'        => 'wp-embed-aspect-16-9 wp-has-aspect-ratio',
			),
			JSON_UNESCAPED_SLASHES
		);

		$blocks[] = '<!-- wp:embed ' . $embed_attrs . " -->\n"
			. '<figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio">'
			. '<div class="wp-block-embed__wrapper">' . "\n"
			. esc_url( $video_url ) . "\n"
			. '</div></figure>' . "\n"
			. '<!-- /wp:embed -->';

		if ( '' !== trim( $content_html ) ) {
			$blocks[] = "<!-- wp:html -->\n" . trim( $content_html ) . "\n<!-- /wp:html -->";
		}

		if ( '' !== trim( $product_url ) ) {
			$blocks[] = "<!-- wp:buttons -->\n"
				. '<div class="wp-block-buttons"><!-- wp:button -->'
				. '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $product_url ) . '">'
				. esc_html( $cta_text )
				. '</a></div>'
				. '<!-- /wp:button --></div>' . "\n"
				. '<!-- /wp:buttons -->';
		}

		return implode( "\n\n", $blocks );
	}

	/**
	 * Set Polylang post language strictly if Polylang is installed and the language exists on this site.
	 *
	 * @param int    $post_id
	 * @param string $lang_code
	 * @return bool
	 */
	private function maybe_set_polylang_language( $post_id, $lang_code ) {
		$lang_code = strtolower( sanitize_key( $lang_code ) );
		if ( '' === $lang_code ) {
			return false;
		}
		if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_set_post_language' ) ) {
			return false;
		}

		$available = pll_languages_list( array( 'fields' => 'slug' ) );
		if ( ! is_array( $available ) ) {
			return false;
		}
		$normalized = array_map( 'strtolower', $available );
		if ( ! in_array( $lang_code, $normalized, true ) ) {
			return false;
		}

		pll_set_post_language( $post_id, $lang_code );
		return true;
	}
}
