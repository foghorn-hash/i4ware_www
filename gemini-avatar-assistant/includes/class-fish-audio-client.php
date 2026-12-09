<?php
/**
 * Fish Audio TTS Client (Darth Vader & Emperor Palpatine Voices)
 *
 * Uses Fish Audio REST API (https://api.fish.audio/v1/tts) for high-quality
 * neural text-to-speech with automatic voice model discovery via /model.
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gemini_Avatar_Fish_Audio_Client {

	const API_BASE = 'https://api.fish.audio';

	/**
	 * Default Fish Audio inline emotion & expression tags
	 *
	 * @return array
	 */
	public static function get_default_expression_tags() {
		return array(
			'[whispering]',
			'[angry]',
			'[breathy]',
			'[sighing]',
			'[audience laughing]',
			'[chuckling]',
			'[laughing]',
		);
	}

	/**
	 * Get active configured expression tags as clean array of [tag] strings
	 *
	 * @return array
	 */
	public static function get_active_expression_tags() {
		$raw = trim( (string) Gemini_Avatar_Settings::get(
			'fish_expression_tags',
			implode( ', ', self::get_default_expression_tags() )
		) );

		if ( empty( $raw ) ) {
			return self::get_default_expression_tags();
		}

		$tags = array();
		if ( preg_match_all( '/\[[a-zA-Z0-9\s_-]{2,40}\]/', $raw, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				$clean = strtolower( trim( $tag ) );
				if ( ! in_array( $clean, $tags, true ) ) {
					$tags[] = $clean;
				}
			}
		}

		return ! empty( $tags ) ? $tags : self::get_default_expression_tags();
	}

	/**
	 * Build prompt instruction guiding the AI to naturally place Fish Audio expression tags
	 *
	 * @param string $voice_preset
	 * @param string $lang
	 * @return string
	 */
	public static function get_prompt_tag_instruction( $voice_preset = '', $lang = 'fi' ) {
		if ( ! Gemini_Avatar_Settings::get( 'fish_enable_expression_tags', 1 ) ) {
			return '';
		}
		if ( 'fish_audio' !== Gemini_Avatar_Settings::get( 'tts_provider', 'fish_audio' ) ) {
			return '';
		}

		if ( empty( $voice_preset ) ) {
			$voice_preset = Gemini_Avatar_Settings::get( 'fish_voice_preset', 'darth_vader' );
		}

		$tags     = self::get_active_expression_tags();
		$tag_list = implode( ', ', $tags );

		if ( 'en' === $lang ) {
			if ( 'emperor_palpatine' === $voice_preset ) {
				$voice_hint = 'Emperor Palpatine (favor [chuckling], [whispering], [laughing], [breathy], [sighing], [angry], [audience laughing])';
			} elseif ( 'mark_cash_emperor_hamliton' === $voice_preset ) {
				$voice_hint = 'MARK Cash Emperor HAMLITON (charismatic, commanding sovereign narrator — favor [chuckling], [whispering], [laughing], [breathy], [sighing], [audience laughing], [angry])';
			} else {
				$voice_hint = 'Darth Vader (favor [breathy], [sighing], [whispering], [angry], [chuckling], [laughing], [audience laughing])';
			}

			return "MANDATORY FISH AUDIO EMOTION & EFFECT TAGS:\n"
				. "Your reply will be spoken aloud by Fish Audio TTS using the voice of {$voice_hint}.\n"
				. "You MUST include 2 to 3 of these exact inline square-bracket emotion/effect tags directly inside your reply (at the start and between sentences):\n"
				. "Allowed tags: {$tag_list}\n"
				. "Example: \"[breathy] i4ware Software provides enterprise Jira apps and web hosting. [chuckling] You can also order advertising space right on our site.\"\n"
				. "Keep all company facts, prices, links, and [BUTTON:...|...] tags 100% accurate alongside the emotion tags.";
		}

		if ( 'ar' === $lang ) {
			$voice_hint = ( 'emperor_palpatine' === $voice_preset )
				? 'Emperor Palpatine'
				: ( ( 'mark_cash_emperor_hamliton' === $voice_preset ) ? 'MARK Cash Emperor HAMLITON' : 'Darth Vader' );
			return "علامات المشاعر والمؤثرات الصوتية الإلزامية لـ Fish Audio:\n"
				. "سيتم قراءة ردك بصوت {$voice_hint}. يجب عليك تضمين 2 إلى 3 من هذه العلامات الإنجليزية الدقيقة داخل النص حرفياً دون ترجمتها:\n"
				. "العلامات المسموحة: {$tag_list}\n"
				. "مثال: \"[breathy] تقدم i4ware Software حلولاً برمجية متقدمة. [chuckling] يمكنك طلب الخدمات مباشرة من الموقع.\"";
		}

		if ( 'emperor_palpatine' === $voice_preset ) {
			$voice_hint = 'Emperor Palpatine (suosi erityisesti tageja [chuckling], [whispering], [laughing], [breathy], [sighing], [angry], [audience laughing])';
		} elseif ( 'mark_cash_emperor_hamliton' === $voice_preset ) {
			$voice_hint = 'MARK Cash Emperor HAMLITON (karismaattinen, itsevarma ja viihdyttävä ääni — suosi tageja [chuckling], [laughing], [whispering], [breathy], [sighing], [audience laughing], [angry])';
		} else {
			$voice_hint = 'Darth Vader (suosi erityisesti tageja [breathy], [sighing], [whispering], [angry], [chuckling], [laughing], [audience laughing])';
		}

		return "PAKOLLISET FISH AUDIO -TUNNE- JA EFEKTITAGIT:\n"
			. "Vastauksesi luetaan ääneen Fish Audio -puhesynteesillä hahmoäänellä: {$voice_hint}.\n"
			. "Sinun TÄYTYY sisällyttää 2–3 seuraavista tarkkoista englanninkielisistä hakasulkutageista suoraan vastauksesi tekstin sekaan (vastauksen alkuun ja lauseiden väliin):\n"
			. "Sallitut tagit: {$tag_list}\n"
			. "Esimerkki: \"[breathy] i4ware Software tarjoaa Timesheet for Jira -sovelluksia ja web-hotellipalvelua. [chuckling] Voit tilata mainospaikan suoraan sivustoltamme.\"\n"
			. "Säännöt:\n"
			. "- Älä koskaan käännä tageja suomeksi – käytä aina tarkkaa muotoa kuten [whispering], [angry], [breathy], [sighing], [audience laughing], [chuckling], [laughing].\n"
			. "- Pidä yrityksen faktat, hinnat, linkit ja [BUTTON:...|...]-painikkeet aina 100 % asiallisina ja tarkkoina.";
	}

	/**
	 * Strip Fish Audio expression tags from text (for clean chat bubble display or non-Fish TTS)
	 *
	 * @param string $text
	 * @return string
	 */
	public static function strip_expression_tags( $text ) {
		$all_tags = array_unique(
			array_merge(
				self::get_default_expression_tags(),
				self::get_active_expression_tags()
			)
		);

		$cleaned = (string) $text;
		foreach ( $all_tags as $tag ) {
			$cleaned = str_ireplace( $tag, '', $cleaned );
		}

		// Clean double spaces while preserving paragraph line breaks
		$cleaned = preg_replace( '/[ \t]{2,}/', ' ', $cleaned );
		$cleaned = preg_replace( '/^[ \t]+/m', '', $cleaned );
		return trim( $cleaned );
	}

	/**
	 * Ensure expressive emotion/effect tags are present if enabled and LLM omitted them
	 *
	 * @param string $speech_text
	 * @param string $voice_preset
	 * @return string
	 */
	public static function ensure_expression_tags( $speech_text, $voice_preset = '' ) {
		if ( ! Gemini_Avatar_Settings::get( 'fish_enable_expression_tags', 1 ) ) {
			return $speech_text;
		}
		if ( 'fish_audio' !== Gemini_Avatar_Settings::get( 'tts_provider', 'fish_audio' ) ) {
			return $speech_text;
		}

		if ( empty( $voice_preset ) ) {
			$voice_preset = Gemini_Avatar_Settings::get( 'fish_voice_preset', 'darth_vader' );
		}

		$tags = self::get_active_expression_tags();
		foreach ( $tags as $tag ) {
			if ( false !== stripos( $speech_text, $tag ) ) {
				return $speech_text; // Already tagged by LLM or caller
			}
		}

		if ( 'emperor_palpatine' === $voice_preset ) {
			$open_tag = in_array( '[chuckling]', $tags, true ) ? '[chuckling]' : $tags[0];
			$mid_tag  = in_array( '[whispering]', $tags, true ) ? '[whispering]' : ( $tags[1] ?? $open_tag );
		} elseif ( 'mark_cash_emperor_hamliton' === $voice_preset ) {
			$open_tag = in_array( '[chuckling]', $tags, true ) ? '[chuckling]' : $tags[0];
			$mid_tag  = in_array( '[laughing]', $tags, true ) ? '[laughing]' : ( $tags[1] ?? $open_tag );
		} else {
			$open_tag = in_array( '[breathy]', $tags, true ) ? '[breathy]' : $tags[0];
			$mid_tag  = in_array( '[sighing]', $tags, true ) ? '[sighing]' : ( $tags[1] ?? $open_tag );
		}

		// Add opening tag and (if multi-sentence) a second tag before the second sentence
		$tagged = $open_tag . ' ' . ltrim( $speech_text );
		if ( preg_match( '/([.!?]\s+)([A-ZÄÖÅ])/', $tagged ) ) {
			$tagged = preg_replace( '/([.!?]\s+)([A-ZÄÖÅ])/', '$1' . $mid_tag . ' $2', $tagged, 1 );
		}

		return $tagged;
	}

	/**
	 * Supported Fish Audio voice presets
	 *
	 * @return array
	 */
	public static function get_voice_presets() {
		return array(
			'darth_vader'       => array(
				'id'           => 'darth_vader',
				'label'        => 'Darth Vader',
				'search_terms' => array( 'Darth Vader', 'Vader' ),
				'option_key'   => 'fish_vader_reference_id',
				'const_key'    => 'FISH_AUDIO_VADER_ID',
			),
			'emperor_palpatine'          => array(
				'id'           => 'emperor_palpatine',
				'label'        => 'Emperor Palpatine',
				'search_terms' => array( 'Palpatine', 'Emperor Palpatine', 'Darth Sidious', 'Sidious' ),
				'option_key'   => 'fish_palpatine_reference_id',
				'const_key'    => 'FISH_AUDIO_PALPATINE_ID',
			),
			'mark_cash_emperor_hamliton' => array(
				'id'           => 'mark_cash_emperor_hamliton',
				'label'        => 'MARK Cash Emperor HAMLITON',
				'search_terms' => array( 'MARK Cash Emperor HAMLITON', 'Mark Cash Emperor Hamilton', 'Mark Cash Emperor', 'Mark Hamill', 'Cash Emperor' ),
				'option_key'   => 'fish_mark_cash_reference_id',
				'const_key'    => 'FISH_AUDIO_MARK_CASH_ID',
			),
		);
	}

	/**
	 * Search public trained TTS voice models on Fish Audio by title
	 *
	 * @param string $title
	 * @param int    $page_size
	 * @return array
	 */
	public static function search_models( $title, $page_size = 10 ) {
		$api_key = Gemini_Avatar_Settings::get_fish_audio_api_key();
		if ( empty( $api_key ) ) {
			return array(
				'success' => false,
				'error'   => 'Fish Audio API -avain puuttuu. Lisää FISH_AUDIO_API_KEY wp-config.php -tiedostoon tai asetuksiin.',
				'items'   => array(),
			);
		}

		$url = add_query_arg(
			array(
				'title'     => $title,
				'type'      => 'tts',
				'sort_by'   => 'task_count',
				'page_size' => max( 1, min( 20, absint( $page_size ) ) ),
			),
			self::API_BASE . '/model'
		);

		$response = wp_remote_get(
			$url,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Accept'        => 'application/json',
				),
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => 'Fish Audio -yhteysvirhe: ' . $response->get_error_message(),
				'items'   => array(),
			);
		}

		$status = wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $status || ! is_array( $body ) ) {
			$err = ! empty( $body['message'] ) ? $body['message'] : ( ! empty( $body['detail'] ) ? ( is_string( $body['detail'] ) ? $body['detail'] : wp_json_encode( $body['detail'] ) ) : 'HTTP ' . $status );
			return array(
				'success' => false,
				'error'   => 'Fish Audio -mallihaku epäonnistui: ' . $err,
				'items'   => array(),
			);
		}

		$raw_items = isset( $body['items'] ) && is_array( $body['items'] ) ? $body['items'] : array();
		$items     = array();

		foreach ( $raw_items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			// Skip models that are explicitly non-TTS or not trained/ready
			if ( ! empty( $item['type'] ) && 'tts' !== strtolower( (string) $item['type'] ) ) {
				continue;
			}
			if ( ! empty( $item['state'] ) && 'trained' !== strtolower( (string) $item['state'] ) ) {
				continue;
			}
			$ref_id = (string) ( $item['_id'] ?? ( $item['id'] ?? '' ) );
			if ( empty( $ref_id ) ) {
				continue;
			}
			$items[] = array(
				'reference_id' => sanitize_text_field( $ref_id ),
				'title'        => sanitize_text_field( (string) ( $item['title'] ?? $title ) ),
				'author'       => sanitize_text_field( (string) ( $item['author']['nickname'] ?? '' ) ),
				'task_count'   => (int) ( $item['task_count'] ?? 0 ),
			);
		}

		// Sort by popularity (task_count desc) so the most battle-tested community model is picked first
		usort(
			$items,
			function ( $a, $b ) {
				return $b['task_count'] <=> $a['task_count'];
			}
		);

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Find ranked candidate models for a voice preset across all search terms
	 *
	 * @param string $voice_preset
	 * @return array
	 */
	public static function find_candidate_models( $voice_preset ) {
		$presets = self::get_voice_presets();
		if ( ! isset( $presets[ $voice_preset ] ) ) {
			return array();
		}

		$all  = array();
		$seen = array();

		foreach ( $presets[ $voice_preset ]['search_terms'] as $term ) {
			$search = self::search_models( $term, 10 );
			if ( ! empty( $search['success'] ) && ! empty( $search['items'] ) ) {
				foreach ( $search['items'] as $item ) {
					$id = $item['reference_id'];
					if ( ! isset( $seen[ $id ] ) ) {
						$seen[ $id ] = true;
						$all[]       = $item;
					}
				}
			}
		}

		usort(
			$all,
			function ( $a, $b ) {
				return $b['task_count'] <=> $a['task_count'];
			}
		);

		return array_slice( $all, 0, 8 );
	}

	/**
	 * Resolve Fish Audio reference_id for Darth Vader or Emperor Palpatine
	 *
	 * @param string $voice_preset
	 * @param bool   $force_refresh
	 * @return array
	 */
	public static function resolve_reference_id( $voice_preset = '', $force_refresh = false ) {
		$presets = self::get_voice_presets();
		if ( empty( $voice_preset ) || ! isset( $presets[ $voice_preset ] ) ) {
			$voice_preset = Gemini_Avatar_Settings::get( 'fish_voice_preset', 'darth_vader' );
		}
		if ( ! isset( $presets[ $voice_preset ] ) ) {
			$voice_preset = 'darth_vader';
		}

		$preset     = $presets[ $voice_preset ];
		$const_name = $preset['const_key'];
		$opt_key    = $preset['option_key'];

		if ( ! $force_refresh ) {
			// 1. Check wp-config constant
			if ( defined( $const_name ) && ! empty( constant( $const_name ) ) ) {
				return array(
					'success'      => true,
					'voice'        => $voice_preset,
					'label'        => $preset['label'],
					'reference_id' => trim( (string) constant( $const_name ) ),
					'source'       => 'wp-config.php',
				);
			}

			// 2. Check environment variable
			$env_val = getenv( $const_name );
			if ( ! empty( $env_val ) ) {
				return array(
					'success'      => true,
					'voice'        => $voice_preset,
					'label'        => $preset['label'],
					'reference_id' => trim( (string) $env_val ),
					'source'       => 'env',
				);
			}

			// 3. Check saved plugin setting
			$saved_id = trim( (string) Gemini_Avatar_Settings::get( $opt_key, '' ) );
			if ( ! empty( $saved_id ) ) {
				return array(
					'success'      => true,
					'voice'        => $voice_preset,
					'label'        => $preset['label'],
					'reference_id' => $saved_id,
					'source'       => 'settings',
				);
			}
		}

		// 4. Auto-discover from Fish Audio public Voice Library (/model?type=tts&sort_by=task_count&title=...)
		$candidates = self::find_candidate_models( $voice_preset );
		if ( ! empty( $candidates[0]['reference_id'] ) ) {
			$best = $candidates[0];
			// Cache resolved ID into plugin settings for fast future TTS calls
			Gemini_Avatar_Settings::update_all(
				array(
					$opt_key => $best['reference_id'],
				)
			);
			return array(
				'success'      => true,
				'voice'        => $voice_preset,
				'label'        => $preset['label'],
				'reference_id' => $best['reference_id'],
				'model_title'  => $best['title'],
				'candidates'   => array_slice( $candidates, 0, 5 ),
				'source'       => 'fish_audio_discovery',
			);
		}

		return array(
			'success' => false,
			'voice'   => $voice_preset,
			'label'   => $preset['label'],
			'error'   => sprintf( 'Äänimallia "%s" ei löytynyt automaattisesti Fish Audiosta. Syötä 32-merkkinen Reference ID asetuksiin.', $preset['label'] ),
		);
	}

	/**
	 * Discover both Darth Vader and Emperor Palpatine reference IDs from Fish Audio
	 *
	 * @return array
	 */
	public static function discover_all_voices() {
		$vader     = self::resolve_reference_id( 'darth_vader', true );
		$palpatine = self::resolve_reference_id( 'emperor_palpatine', true );
		$mark_cash = self::resolve_reference_id( 'mark_cash_emperor_hamliton', true );

		$ok = ( ! empty( $vader['success'] ) || ! empty( $palpatine['success'] ) || ! empty( $mark_cash['success'] ) );
		return array(
			'success'                    => $ok,
			'darth_vader'                => $vader,
			'emperor_palpatine'          => $palpatine,
			'mark_cash_emperor_hamliton' => $mark_cash,
		);
	}

	/**
	 * Normalize phone numbers and email addresses into natural spoken words for the target language
	 * so Fish Audio never switches to Swedish for digits or mispronounces email addresses.
	 *
	 * @param string $text
	 * @param string $lang 'fi' | 'en' | 'ar'
	 * @return string
	 */
	public static function normalize_speech_for_language( $text, $lang = 'fi' ) {
		$lang = in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ? $lang : 'fi';
		$text = (string) $text;

		// 1. Normalize email addresses (e.g. info@i4ware.fi) into clear spoken words BEFORE phone/URL rules
		$text = preg_replace_callback(
			'/\b([A-Za-z0-9._%+-]+)@([A-Za-z0-9.-]+)\.([A-Za-z]{2,10})\b/u',
			function ( $m ) use ( $lang ) {
				return self::format_email_for_speech( $m[1], $m[2], $m[3], $lang );
			},
			$text
		);

		// 2. Normalize international & Finnish phone numbers (e.g. +358 40 820 0691, 040 820 0691) into spoken words
		$text = preg_replace_callback(
			'/(?:\+\s*\d{1,3}(?:[\s\-]?\d){6,14}|\b0\d{1,2}(?:[\s\-]\d{2,4}){1,4}\b)/u',
			function ( $m ) use ( $lang ) {
				return self::format_phone_for_speech( $m[0], $lang );
			},
			$text
		);

		return $text;
	}

	/**
	 * Convert a phone number into spoken words in FI / EN / AR so multilingual TTS stays strictly in target language.
	 *
	 * @param string $raw_phone
	 * @param string $lang
	 * @return string
	 */
	private static function format_phone_for_speech( $raw_phone, $lang = 'fi' ) {
		$digit_maps = array(
			'fi' => array(
				'0' => 'nolla',
				'1' => 'yksi',
				'2' => 'kaksi',
				'3' => 'kolme',
				'4' => 'neljä',
				'5' => 'viisi',
				'6' => 'kuusi',
				'7' => 'seitsemän',
				'8' => 'kahdeksan',
				'9' => 'yhdeksän',
			),
			'en' => array(
				'0' => 'zero',
				'1' => 'one',
				'2' => 'two',
				'3' => 'three',
				'4' => 'four',
				'5' => 'five',
				'6' => 'six',
				'7' => 'seven',
				'8' => 'eight',
				'9' => 'nine',
			),
			'ar' => array(
				'0' => 'صفر',
				'1' => 'واحد',
				'2' => 'اثنان',
				'3' => 'ثلاثة',
				'4' => 'أربعة',
				'5' => 'خمسة',
				'6' => 'ستة',
				'7' => 'سبعة',
				'8' => 'ثمانية',
				'9' => 'تسعة',
			),
		);

		$plus_word = ( 'ar' === $lang ) ? 'زائد' : 'plus';
		$map       = $digit_maps[ $lang ] ?? $digit_maps['fi'];
		$trimmed   = trim( $raw_phone );
		$has_plus  = ( 0 === strpos( $trimmed, '+' ) );
		$body      = ltrim( $trimmed, "+ \t" );

		// Split by whitespace or hyphen so natural pauses (commas) are preserved between digit groups
		$groups       = preg_split( '/[\s\-]+/', $body );
		$spoken_parts = array();

		foreach ( $groups as $g_idx => $group ) {
			$digits = preg_replace( '/\D/', '', $group );
			if ( '' === $digits ) {
				continue;
			}
			$words = array();
			if ( 0 === $g_idx && $has_plus ) {
				$words[] = $plus_word;
			}
			$len = strlen( $digits );
			for ( $i = 0; $i < $len; $i++ ) {
				$ch = $digits[ $i ];
				if ( isset( $map[ $ch ] ) ) {
					$words[] = $map[ $ch ];
				}
			}
			if ( ! empty( $words ) ) {
				$spoken_parts[] = implode( ' ', $words );
			}
		}

		$sep = ( 'ar' === $lang ) ? '، ' : ', ';
		return implode( $sep, $spoken_parts );
	}

	/**
	 * Convert an email address (e.g. info@i4ware.fi) into clear natural spoken text in FI / EN / AR.
	 *
	 * @param string $local
	 * @param string $domain
	 * @param string $tld
	 * @param string $lang
	 * @return string
	 */
	private static function format_email_for_speech( $local, $domain, $tld, $lang = 'fi' ) {
		$at_word  = ( 'fi' === $lang ) ? 'ät' : ( ( 'ar' === $lang ) ? 'آت' : 'at' );
		$dot_word = ( 'fi' === $lang ) ? 'piste' : ( ( 'ar' === $lang ) ? 'نقطة' : 'dot' );

		$spoken_local  = self::speak_email_segment( $local, $lang, $dot_word );
		$spoken_domain = self::speak_email_segment( $domain, $lang, $dot_word );
		$spoken_tld    = self::speak_tld( $tld, $lang );

		return trim( $spoken_local . ' ' . $at_word . ' ' . $spoken_domain . ' ' . $dot_word . ' ' . $spoken_tld );
	}

	/**
	 * Speak a local-part or domain segment cleanly (including i4ware brand pronunciation).
	 *
	 * @param string $segment
	 * @param string $lang
	 * @param string $dot_word
	 * @return string
	 */
	private static function speak_email_segment( $segment, $lang, $dot_word ) {
		$parts = explode( '.', $segment );
		$out   = array();
		foreach ( $parts as $part ) {
			$lower = strtolower( $part );
			if ( 'i4ware' === $lower ) {
				if ( 'fi' === $lang ) {
					$out[] = 'ii neljä ware';
				} elseif ( 'ar' === $lang ) {
					$out[] = 'آي فور وير';
				} else {
					$out[] = 'eye four ware';
				}
			} elseif ( 'www' === $lower ) {
				$out[] = ( 'fi' === $lang ) ? 'vee vee vee' : 'double-u double-u double-u';
			} else {
				$dash_word = ( 'fi' === $lang ) ? ' viiva ' : ( ( 'ar' === $lang ) ? ' شرطة ' : ' dash ' );
				$clean     = str_replace( array( '-', '_' ), $dash_word, $part );
				// Replace embedded digits inside domain/local parts in active language
				$clean = preg_replace_callback(
					'/\d/',
					function ( $dm ) use ( $lang ) {
						return self::format_phone_for_speech( $dm[0], $lang );
					},
					$clean
				);
				$out[] = trim( $clean );
			}
		}
		return implode( ' ' . $dot_word . ' ', array_filter( $out, 'strlen' ) );
	}

	/**
	 * Speak common top-level domains cleanly so Fish Audio doesn't misread ".fi" as a word.
	 *
	 * @param string $tld
	 * @param string $lang
	 * @return string
	 */
	private static function speak_tld( $tld, $lang ) {
		$lower = strtolower( $tld );
		if ( 'fi' === $lower ) {
			if ( 'fi' === $lang ) {
				return 'äf ii';
			}
			if ( 'ar' === $lang ) {
				return 'إف آي';
			}
			return 'F I';
		}
		if ( 'eu' === $lower ) {
			if ( 'fi' === $lang ) {
				return 'ee uu';
			}
			return 'E U';
		}
		if ( 'com' === $lower ) {
			return ( 'ar' === $lang ) ? 'كوم' : 'com';
		}
		return $lower;
	}

	/**
	 * Generate speech (MP3 audio base64) via Fish Audio /v1/tts
	 *
	 * @param string $text
	 * @param string $voice_preset 'darth_vader' | 'emperor_palpatine' | 'mark_cash_emperor_hamliton'
	 * @param string $lang         'fi' | 'en' | 'ar'
	 * @return array
	 */
	public static function generate_tts( $text, $voice_preset = '', $lang = 'fi' ) {
		$api_key = Gemini_Avatar_Settings::get_fish_audio_api_key();
		if ( empty( $api_key ) ) {
			return array(
				'success' => false,
				'error'   => 'Fish Audio API -avainta ei ole määritetty. Lisää FISH_AUDIO_API_KEY wp-config.php -tiedostoon tai asetuksiin.',
			);
		}

		if ( ! in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ) {
			$lang = 'fi';
		}

		// Clean text for speech synthesis
		$speech_text = preg_replace( '/\[BUTTON:[^\]]+\]/iu', '', (string) $text );
		$url_spoken  = ( 'en' === $lang ) ? 'on our website' : ( ( 'ar' === $lang ) ? 'على موقعنا' : 'sivustolla' );
		$speech_text = preg_replace( '/https?:\/\/\S+/i', $url_spoken, $speech_text );
		$speech_text = preg_replace( '/\[([^\]]+)\]\([^)]+\)/', '$1', $speech_text );
		$speech_text = self::normalize_speech_for_language( $speech_text, $lang );
		$speech_text = str_replace( array( '*', '#', '`', '~', '_', '•' ), '', $speech_text );
		$speech_text = trim( preg_replace( '/\s+/', ' ', $speech_text ) );

		if ( empty( $speech_text ) ) {
			return array(
				'success' => false,
				'error'   => 'Puhesynteesin teksti on tyhjä.',
			);
		}

		// Keep speech crisp and responsive (max ~750 chars), preserving Fish Audio expression tags
		if ( mb_strlen( $speech_text, 'UTF-8' ) > 750 ) {
			$speech_text = mb_substr( $speech_text, 0, 747, 'UTF-8' ) . '...';
		}

		// Resolve voice reference_id (Darth Vader or Emperor Palpatine)
		$resolved = self::resolve_reference_id( $voice_preset, false );
		if ( empty( $resolved['success'] ) || empty( $resolved['reference_id'] ) ) {
			return array(
				'success' => false,
				'error'   => $resolved['error'] ?? 'Fish Audio -äänimallin Reference ID puuttuu.',
			);
		}

		// Ensure at least one Fish Audio expression tag is present when enabled
		$speech_text = self::ensure_expression_tags( $speech_text, $resolved['voice'] );

		$primary_model = Gemini_Avatar_Settings::get_active_fish_model();
		$model_chain   = array_values(
			array_unique(
				array(
					$primary_model,
					's3-pro',
					's2.1-pro',
					's2-pro',
					'speech-1.6',
					'', // Omit model header as last fallback
				)
			)
		);

		$presets       = self::get_voice_presets();
		$opt_key       = $presets[ $resolved['voice'] ]['option_key'] ?? '';
		$ref_ids_to_try = array( $resolved['reference_id'] );
		$ref_tried_discovery = false;
		$last_error    = 'Fish Audio TTS -virhe.';

		for ( $r_idx = 0; $r_idx < count( $ref_ids_to_try ); $r_idx++ ) {
			$current_ref_id = $ref_ids_to_try[ $r_idx ];
			$payload = array(
				'text'         => $speech_text,
				'reference_id' => $current_ref_id,
				'format'       => 'mp3',
				'mp3_bitrate'  => 128,
				'latency'      => 'balanced',
			);

			$ref_rejected = false;

			foreach ( $model_chain as $fish_model ) {
				$req_headers = array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				);
				if ( ! empty( $fish_model ) ) {
					$req_headers['model'] = $fish_model;
				}

				$response = wp_remote_post(
					self::API_BASE . '/v1/tts',
					array(
						'headers' => $req_headers,
						'body'    => wp_json_encode( $payload ),
						'timeout' => 35,
					)
				);

				if ( is_wp_error( $response ) ) {
					$last_error = 'Fish Audio -yhteysvirhe: ' . $response->get_error_message();
					continue;
				}

				$status       = wp_remote_retrieve_response_code( $response );
				$raw_body     = wp_remote_retrieve_body( $response );
				$content_type = (string) wp_remote_retrieve_header( $response, 'content-type' );

				if ( 200 === $status && ! empty( $raw_body ) && false === stripos( $content_type, 'application/json' ) ) {
					// If we self-healed to a new working reference_id, cache it in settings!
					if ( $r_idx > 0 && ! empty( $opt_key ) ) {
						Gemini_Avatar_Settings::update_all( array( $opt_key => $current_ref_id ) );
					}
					return array(
						'success'      => true,
						'audio_base64' => base64_encode( $raw_body ),
						'mime_type'    => 'audio/mpeg',
						'provider'     => 'fish_audio',
						'model'        => $fish_model ?: 'default',
						'voice'        => $resolved['voice'],
						'voice_label'  => $resolved['label'],
						'reference_id' => $current_ref_id,
					);
				}

				$err_json = json_decode( $raw_body, true );
				$err_msg  = ! empty( $err_json['message'] )
					? $err_json['message']
					: ( ! empty( $err_json['detail'] ) ? ( is_string( $err_json['detail'] ) ? $err_json['detail'] : wp_json_encode( $err_json['detail'] ) ) : 'HTTP ' . $status );
				$last_error = 'Fish Audio TTS epäonnistui (' . ( $fish_model ?: 'default' ) . '): ' . $err_msg;

				// Auth / billing error: stop immediately
				if ( 401 === $status || 402 === $status || 403 === $status ) {
					return array(
						'success' => false,
						'error'   => $last_error,
					);
				}

				// If this reference_id itself is not found / invalid, try next candidate voice ID
				if ( 404 === $status || false !== stripos( $err_msg, 'reference' ) || false !== stripos( $err_msg, 'not found' ) ) {
					$ref_rejected = true;
					break;
				}
			}

			// Self-healing: if cached reference_id failed, discover fresh candidates from Fish Audio and try top 3
			if ( ( $ref_rejected || $r_idx === 0 ) && ! $ref_tried_discovery ) {
				$ref_tried_discovery = true;
				$candidates = self::find_candidate_models( $resolved['voice'] );
				$added = 0;
				foreach ( $candidates as $cand ) {
					if ( ! in_array( $cand['reference_id'], $ref_ids_to_try, true ) ) {
						$ref_ids_to_try[] = $cand['reference_id'];
						$added++;
						if ( $added >= 3 ) {
							break;
						}
					}
				}
			}
		}

		return array(
			'success' => false,
			'error'   => $last_error,
		);
	}
}
