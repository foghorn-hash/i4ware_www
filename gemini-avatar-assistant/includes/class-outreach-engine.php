<?php
/**
 * OpenAI Web Search & Tailored B2B Outreach Engine
 *
 * Capabilities:
 * - Industry-based company discovery using OpenAI Responses API + built-in web_search tool
 * - Extraction of company description, what they sell, and public info/CEO/CTO contacts
 * - Tailored B2B marketing email & personalized AI Avatar Assistant offer generation
 *   covering Tuotteet, Palvelut, Pelit, and Lahjoitus / Tukimaksut
 * - Unique #offer=<hash> link generation & HTML email dispatch via wp_mail / VPS SMTP
 *
 * @package Gemini_Avatar_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gemini_Avatar_Outreach_Engine {

	const OPENAI_RESPONSES_URL = 'https://api.openai.com/v1/responses';

	private static $last_mail_error = null;
	private static $active_smtp_config = null;
	private static $active_sender_email = '';
	private static $active_sender_name = '';

	/**
	 * Capture wp_mail errors during outreach dispatch
	 *
	 * @param WP_Error $wp_error
	 */
	public static function capture_mail_error( $wp_error ) {
		if ( is_wp_error( $wp_error ) ) {
			self::$last_mail_error = $wp_error->get_error_message();
		}
	}

	/**
	 * Configure PHPMailer with B2B outreach SMTP settings strictly during offer/test email dispatch.
	 *
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer
	 */
	public static function configure_phpmailer( $phpmailer ) {
		$smtp = self::$active_smtp_config;
		if ( ! is_array( $smtp ) || empty( $smtp['enabled'] ) || empty( $smtp['host'] ) ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host     = (string) $smtp['host'];
		$phpmailer->Port     = max( 1, min( 65535, (int) ( $smtp['port'] ?? 587 ) ) );
		$phpmailer->SMTPAuth = ! empty( $smtp['auth'] );
		$phpmailer->Timeout  = max( 5, min( 60, (int) ( $smtp['timeout'] ?? 20 ) ) );
		$phpmailer->CharSet  = 'UTF-8';

		if ( $phpmailer->SMTPAuth ) {
			$phpmailer->Username = (string) ( $smtp['username'] ?? '' );
			$phpmailer->Password = (string) ( $smtp['password'] ?? '' );
		} else {
			$phpmailer->Username = '';
			$phpmailer->Password = '';
		}

		$enc = strtolower( (string) ( $smtp['encryption'] ?? 'tls' ) );
		if ( 'ssl' === $enc ) {
			$phpmailer->SMTPSecure  = 'ssl';
			$phpmailer->SMTPAutoTLS = false;
		} elseif ( 'tls' === $enc ) {
			$phpmailer->SMTPSecure  = 'tls';
			$phpmailer->SMTPAutoTLS = true;
		} else {
			$phpmailer->SMTPSecure  = '';
			$phpmailer->SMTPAutoTLS = false;
		}

		if ( ! empty( $smtp['allow_self_signed'] ) ) {
			$phpmailer->SMTPOptions = array(
				'ssl' => array(
					'verify_peer'       => false,
					'verify_peer_name'  => false,
					'allow_self_signed' => true,
				),
			);
		}

		if ( '' !== self::$active_sender_email && is_email( self::$active_sender_email ) ) {
			try {
				$phpmailer->setFrom( self::$active_sender_email, self::$active_sender_name, false );
			} catch ( \Exception $e ) {
				// Leave wp_mail From header intact if setFrom rejects.
			}
			$phpmailer->Sender = self::$active_sender_email;
		}
	}

	/**
	 * Dispatch an HTML email using scoped B2B outreach SMTP (when enabled) or default wp_mail.
	 *
	 * @param string     $to
	 * @param string     $subject
	 * @param string     $html_body
	 * @param string     $sender_name
	 * @param string     $sender_email
	 * @param string     $reply_to
	 * @param array|null $smtp_override
	 * @return array{sent: bool, error: string, transport: string}
	 */
	private static function dispatch_html_email( $to, $subject, $html_body, $sender_name, $sender_email, $reply_to, $smtp_override = null ) {
		$smtp = is_array( $smtp_override ) ? $smtp_override : Gemini_Avatar_Settings::get_outreach_smtp_config();

		if ( ! empty( $smtp['enabled'] ) && empty( $smtp['host'] ) ) {
			return array(
				'sent'      => false,
				'error'     => 'SMTP on otettu käyttöön, mutta SMTP-palvelimen osoite (Host) puuttuu asetuksista.',
				'transport' => 'smtp',
			);
		}

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . $sender_name . ' <' . $sender_email . '>',
			'Reply-To: ' . $reply_to,
		);

		self::$last_mail_error     = null;
		self::$active_smtp_config  = $smtp;
		self::$active_sender_email = $sender_email;
		self::$active_sender_name  = $sender_name;

		$use_smtp = ( ! empty( $smtp['enabled'] ) && ! empty( $smtp['host'] ) );
		if ( $use_smtp ) {
			add_action( 'phpmailer_init', array( __CLASS__, 'configure_phpmailer' ), 999 );
		}
		add_action( 'wp_mail_failed', array( __CLASS__, 'capture_mail_error' ) );

		try {
			$sent = wp_mail( $to, $subject, $html_body, $headers );
		} finally {
			remove_action( 'wp_mail_failed', array( __CLASS__, 'capture_mail_error' ) );
			if ( $use_smtp ) {
				remove_action( 'phpmailer_init', array( __CLASS__, 'configure_phpmailer' ), 999 );
			}
			self::$active_smtp_config  = null;
			self::$active_sender_email = '';
			self::$active_sender_name  = '';
		}

		$transport = $use_smtp
			? sprintf( 'SMTP (%s:%d %s)', $smtp['host'], (int) $smtp['port'], strtoupper( (string) $smtp['encryption'] ) )
			: 'WordPress wp_mail';

		$err = self::$last_mail_error
			? (string) self::$last_mail_error
			: ( $use_smtp
				? sprintf( 'SMTP-lähetys (%s:%d) epäonnistui. Tarkista palvelin, portti, salaus ja käyttäjätunnukset.', $smtp['host'], (int) $smtp['port'] )
				: 'Sähköpostin lähetys (wp_mail) epäonnistui. Tarkista palvelimen SMTP-asetukset.' );

		return array(
			'sent'      => (bool) $sent,
			'error'     => $sent ? '' : $err,
			'transport' => $transport,
		);
	}

	/**
	 * Call OpenAI Responses API with optional live Web Search tool & optional Structured Outputs JSON Schema
	 *
	 * @param string     $prompt
	 * @param string     $system_instruction
	 * @param bool       $use_web_search
	 * @param float      $temperature
	 * @param int        $max_tokens
	 * @param array|null $json_schema Optional OpenAI Responses text.format json_schema array
	 * @return array
	 */
	public static function call_openai( $prompt, $system_instruction = '', $use_web_search = false, $temperature = 0.3, $max_tokens = 4096, $json_schema = null ) {
		$api_key = Gemini_Avatar_Settings::get_openai_api_key();
		if ( empty( $api_key ) ) {
			return array(
				'success' => false,
				'error'   => 'OpenAI API -avainta ei ole määritetty. Lisää OPENAI_API_KEY wp-config.php -tiedostoon tai AI-avustajan asetuksiin.',
			);
		}

		$primary_model  = Gemini_Avatar_Settings::get_active_openai_model();
		$fallback_chain = array_values(
			array_unique(
				array(
					$primary_model,
					'gpt-4.1',
					'gpt-4o',
					'gpt-4o-mini',
				)
			)
		);

		$tool_variants = $use_web_search ? array( 'web_search', 'web_search_preview' ) : array( null );
		$use_schema    = ! empty( $json_schema ) && is_array( $json_schema );
		$last_error    = 'Tuntematon OpenAI API -virhe.';

		foreach ( $fallback_chain as $model ) {
			foreach ( $tool_variants as $tool_type ) {
				$schema_modes = $use_schema ? array( true, false ) : array( false );

				foreach ( $schema_modes as $with_schema ) {
					$payload = array(
						'model'             => $model,
						'input'             => $prompt,
						'max_output_tokens' => (int) $max_tokens,
					);

					if ( ! empty( $system_instruction ) ) {
						$payload['instructions'] = $system_instruction;
					}

					// Reasoning models (gpt-5*, o1*, o3*, o4*) do not accept custom temperature
					if ( ! preg_match( '/^(gpt-5|o1|o3|o4)/i', $model ) ) {
						$payload['temperature'] = (float) $temperature;
					}

					if ( ! empty( $tool_type ) ) {
						$payload['tools'] = array(
							array(
								'type'                => $tool_type,
								'search_context_size' => 'high',
							),
						);
					}

					if ( $with_schema ) {
						$payload['text'] = array(
							'format' => $json_schema,
						);
					}

					$response = wp_remote_post(
						self::OPENAI_RESPONSES_URL,
						array(
							'headers' => array(
								'Authorization' => 'Bearer ' . $api_key,
								'Content-Type'  => 'application/json',
							),
							'body'    => wp_json_encode( $payload ),
							'timeout' => 110,
						)
					);

					if ( is_wp_error( $response ) ) {
						$last_error = 'Yhteysvirhe OpenAI-palveluun: ' . $response->get_error_message();
						continue;
					}

					$status = wp_remote_retrieve_response_code( $response );
					$body   = json_decode( wp_remote_retrieve_body( $response ), true );

					if ( 200 === $status && is_array( $body ) ) {
						$extracted = self::extract_openai_response_text_and_sources( $body );
						if ( ! empty( trim( $extracted['text'] ) ) ) {
							return array(
								'success' => true,
								'model'   => $model,
								'text'    => trim( $extracted['text'] ),
								'sources' => $extracted['sources'],
							);
						}
						$last_error = 'OpenAI palautti tyhjän vastauksen.';
						continue;
					}

					$err_msg    = ! empty( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $status;
					$last_error = 'OpenAI virhe (' . $model . '): ' . $err_msg;

					// Auth / quota errors should stop immediately
					if ( 401 === $status || 429 === $status || false !== stripos( $err_msg, 'insufficient_quota' ) || false !== stripos( $err_msg, 'Incorrect API key' ) ) {
						return array(
							'success' => false,
							'error'   => $last_error,
						);
					}

					// If structured output schema rejected on this model+tool, retry immediately without schema
					if ( $with_schema && ( false !== stripos( $err_msg, 'schema' ) || false !== stripos( $err_msg, 'format' ) || false !== stripos( $err_msg, 'structured' ) ) ) {
						continue;
					}

					// If tool type rejected, break inner schema loop and try next tool variant
					if ( $use_web_search && ( false !== stripos( $err_msg, 'web_search' ) || false !== stripos( $err_msg, 'tool' ) || false !== stripos( $err_msg, 'search_context_size' ) ) ) {
						break;
					}

					// Otherwise move to next fallback model
					break 2;
				}
			}
		}

		return array(
			'success' => false,
			'error'   => $last_error,
		);
	}

	/**
	 * Build strict OpenAI JSON Schema for company search list
	 *
	 * @return array
	 */
	private static function get_companies_json_schema() {
		$str = array( 'type' => 'string' );
		return array(
			'type'   => 'json_schema',
			'name'   => 'company_search_results',
			'strict' => true,
			'schema' => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'required'             => array( 'companies' ),
				'properties'           => array(
					'companies' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array(
								'company_name',
								'website',
								'industry',
								'company_description',
								'what_they_sell',
								'info_email',
								'ceo_name',
								'ceo_email',
								'cto_name',
								'cto_email',
							),
							'properties'           => array(
								'company_name'        => $str,
								'website'             => $str,
								'industry'            => $str,
								'company_description' => $str,
								'what_they_sell'      => $str,
								'info_email'          => $str,
								'ceo_name'            => $str,
								'ceo_email'           => $str,
								'cto_name'            => $str,
								'cto_email'           => $str,
							),
						),
					),
				),
			),
		);
	}

	/**
	 * Parse JSON from AI output; if OpenAI returned markdown/prose (e.g. with inline web citations),
	 * automatically run a fast gpt-4o-mini JSON-structuring repair pass so parsing never fails.
	 *
	 * @param string $raw_text
	 * @param string $expected_shape_hint
	 * @return array|null
	 */
	public static function parse_or_repair_json( $raw_text, $expected_shape_hint = '' ) {
		$parsed = self::extract_json_from_text( $raw_text );
		if ( is_array( $parsed ) ) {
			return $parsed;
		}

		// Try cleaning trailing commas & markdown link citations inside JSON strings
		$cleaned = preg_replace( '/,\s*([}\]])/', '$1', (string) $raw_text );
		$parsed  = self::extract_json_from_text( $cleaned );
		if ( is_array( $parsed ) ) {
			return $parsed;
		}

		// Automatic fast JSON repair pass via OpenAI gpt-4o-mini (json_object mode)
		$api_key = Gemini_Avatar_Settings::get_openai_api_key();
		if ( empty( $api_key ) || empty( trim( (string) $raw_text ) ) ) {
			return null;
		}

		$repair_prompt = "Convert the following research text into a single strictly valid JSON object matching this exact structure (leave unknown fields as empty strings \"\", never invent data):\n"
			. $expected_shape_hint . "\n\n"
			. "RAW TEXT TO CONVERT:\n"
			. substr( (string) $raw_text, 0, 16000 );

		$resp = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'           => 'gpt-4o-mini',
						'temperature'     => 0.0,
						'response_format' => array( 'type' => 'json_object' ),
						'messages'        => array(
							array(
								'role'    => 'system',
								'content' => 'You are a strict JSON converter. Output ONLY valid JSON matching the requested schema.',
							),
							array(
								'role'    => 'user',
								'content' => $repair_prompt,
							),
						),
					)
				),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return null;
		}

		$body    = json_decode( wp_remote_retrieve_body( $resp ), true );
		$content = $body['choices'][0]['message']['content'] ?? '';
		return self::extract_json_from_text( $content );
	}

	/**
	 * Extract assistant text and verified url_citation sources from OpenAI Responses API JSON
	 *
	 * @param array $body
	 * @return array
	 */
	private static function extract_openai_response_text_and_sources( array $body ) {
		$text    = '';
		$sources = array();
		$seen    = array();

		if ( ! empty( $body['output'] ) && is_array( $body['output'] ) ) {
			foreach ( $body['output'] as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				// Extract text and url_citation annotations from assistant messages
				if ( isset( $item['type'] ) && 'message' === $item['type'] && ! empty( $item['content'] ) && is_array( $item['content'] ) ) {
					foreach ( $item['content'] as $part ) {
						if ( ! empty( $part['text'] ) ) {
							$text .= $part['text'];
						}
						if ( ! empty( $part['annotations'] ) && is_array( $part['annotations'] ) ) {
							foreach ( $part['annotations'] as $ann ) {
								if ( isset( $ann['type'] ) && 'url_citation' === $ann['type'] && ! empty( $ann['url'] ) ) {
									$uri   = esc_url_raw( $ann['url'] );
									$title = sanitize_text_field( (string) ( $ann['title'] ?? $uri ) );
									if ( $uri && ! isset( $seen[ $uri ] ) ) {
										$seen[ $uri ] = true;
										$sources[]    = array(
											'title' => $title,
											'url'   => $uri,
										);
									}
								}
							}
						}
					}
				}

				// Also collect web_search_call action sources if included
				if ( isset( $item['type'] ) && 'web_search_call' === $item['type'] && ! empty( $item['action']['sources'] ) && is_array( $item['action']['sources'] ) ) {
					foreach ( $item['action']['sources'] as $src ) {
						$uri = esc_url_raw( $src['url'] ?? '' );
						if ( $uri && ! isset( $seen[ $uri ] ) ) {
							$seen[ $uri ] = true;
							$sources[]    = array(
								'title' => sanitize_text_field( (string) ( $src['title'] ?? $uri ) ),
								'url'   => $uri,
							);
						}
					}
				}
			}
		}

		// Top-level convenience field if present
		if ( empty( $text ) && ! empty( $body['output_text'] ) ) {
			$text = (string) $body['output_text'];
		}

		return array(
			'text'    => $text,
			'sources' => array_slice( $sources, 0, 20 ),
		);
	}

	/**
	 * Robustly parse a JSON array or object from Gemini text output
	 *
	 * @param string $raw_text
	 * @return array|null
	 */
	public static function extract_json_from_text( $raw_text ) {
		$text = trim( (string) $raw_text );
		if ( empty( $text ) ) {
			return null;
		}

		// Strip markdown code fences if present
		if ( preg_match( '/```(?:json)?\s*([\s\S]*?)```/i', $text, $matches ) ) {
			$candidate = trim( $matches[1] );
			$decoded   = json_decode( $candidate, true );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				return $decoded;
			}
		}

		// Try direct decode
		$decoded = json_decode( $text, true );
		if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
			return $decoded;
		}

		// Extract first outer JSON object or array
		$first_obj = strpos( $text, '{' );
		$first_arr = strpos( $text, '[' );

		if ( false !== $first_obj && ( false === $first_arr || $first_obj < $first_arr ) ) {
			$last_obj = strrpos( $text, '}' );
			if ( false !== $last_obj && $last_obj > $first_obj ) {
				$decoded = json_decode( substr( $text, $first_obj, $last_obj - $first_obj + 1 ), true );
				if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
					return $decoded;
				}
			}
		} elseif ( false !== $first_arr ) {
			$last_arr = strrpos( $text, ']' );
			if ( false !== $last_arr && $last_arr > $first_arr ) {
				$decoded = json_decode( substr( $text, $first_arr, $last_arr - $first_arr + 1 ), true );
				if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
					return $decoded;
				}
			}
		}

		return null;
	}

	/**
	 * Search real companies by industry using Gemini AI Pro + Google Search Grounding
	 *
	 * @param array $args
	 * @return array
	 */
	public static function search_companies_by_industry( array $args ) {
		$industry    = sanitize_text_field( trim( (string) ( $args['industry'] ?? '' ) ) );
		$region      = sanitize_text_field( trim( (string) ( $args['region'] ?? 'Suomi' ) ) );
		$keywords    = sanitize_text_field( trim( (string) ( $args['keywords'] ?? '' ) ) );
		$count       = max( 1, min( 15, absint( $args['count'] ?? 5 ) ) );
		$target_role = sanitize_key( (string) ( $args['target_role'] ?? 'auto' ) );
		$language    = sanitize_key( (string) ( $args['language'] ?? 'fi' ) );
		$categories  = Gemini_Avatar_Outreach_DB::sanitize_categories( $args['offer_categories'] ?? 'all' );

		if ( empty( $industry ) ) {
			return array(
				'success' => false,
				'error'   => 'Syötä yritystoimiala (esim. Rakennusala, Ohjelmistokehitys, Terveydenhuolto).',
			);
		}

		if ( ! in_array( $language, array( 'fi', 'en', 'ar' ), true ) ) {
			$language = 'fi';
		}

		$system_instruction = "Olet kokenut suomalainen B2B-myyntitutkija. Käytä OpenAI Web Search -verkkohakua (web_search) löytääksesi oikeita yrityksiä JA niiden julkiset yhteystiedot. "
			. "Etsi jokaisesta yrityksestä AKTIIVISESTI yrityksen omilta yhteystiedot-/tiimi-/johto-sivuilta sekä julkisista yritysrekistereistä (Finder.fi, Fonecta, Asiakastieto, Kauppalehti, LinkedIn):\n"
			. "- Julkinen yleinen sähköposti (info@, myynti@, asiakaspalvelu@, toimisto@, hello@, contact@)\n"
			. "- Toimitusjohtajan (CEO / TJ) koko nimi ja julkinen sähköposti\n"
			. "- Teknologiajohtajan (CTO / IT-johtaja / Kehitysjohtaja) koko nimi ja julkinen sähköposti\n"
			. "Älä koskaan keksi sähköposteja, mutta hae ne huolellisesti verkkohaulla jokaisen yrityksen sivuilta ennen vastaamista. "
			. "Palauta vastaus AINOASTAAN validina JSON-objektina ilman ylimääräistä selitystekstiä.";

		$kw_line = ! empty( $keywords ) ? "\nLisähakusanat / rajaus: {$keywords}" : '';

		$prompt = "Tee perusteellinen verkkohaku (web_search) ja etsi {$count} todellista, aktiivista yritystä seuraavilla kriteereillä:\n"
			. "- Yritystoimiala: {$industry}\n"
			. "- Alue / maa: {$region}{$kw_line}\n\n"
			. "TÄRKEÄÄ: Tee jokaisesta löytämästäsi yrityksestä lisähaku sen verkkosivun yhteystiedot/tiimi-sivulta sekä Finder/Kauppalehti/Asiakastieto-tuloksista, jotta saat mahdollisimman täydellisesti:\n"
			. "1. company_name: Yrityksen virallinen nimi\n"
			. "2. website: Virallinen verkkosivusto (https://...)\n"
			. "3. industry: Tarkka toimiala\n"
			. "4. company_description: Yrityksen kuvaus (2–4 virkettä)\n"
			. "5. what_they_sell: Mitä yritys tarkalleen myy ja tarjoaa asiakkailleen\n"
			. "6. info_email: Julkinen info-/myynti-/asiakaspalvelusähköposti (esim. info@yritys.fi)\n"
			. "7. ceo_name: Toimitusjohtajan (TJ / CEO) koko nimi (hae yrityksen sivuilta tai Finder/Kauppalehti/Asiakastieto)\n"
			. "8. ceo_email: Toimitusjohtajan julkinen sähköposti (jos julkaistu)\n"
			. "9. cto_name: Teknologiajohtajan (CTO / IT-johtaja / Kehitysjohtaja) koko nimi (jos julkaistu)\n"
			. "10. cto_email: Teknologiajohtajan julkinen sähköposti (jos julkaistu)\n\n"
			. "Palauta tarkalleen seuraava JSON-rakenne (kieli kuvausteksteille: {$language}):\n"
			. "{\n"
			. "  \"companies\": [\n"
			. "    {\n"
			. "      \"company_name\": \"Yritys Oy\",\n"
			. "      \"website\": \"https://yritys.fi\",\n"
			. "      \"industry\": \"{$industry}\",\n"
			. "      \"company_description\": \"Kuvaus yrityksestä...\",\n"
			. "      \"what_they_sell\": \"Tuotteet ja palvelut joita yritys myy...\",\n"
			. "      \"info_email\": \"info@yritys.fi\",\n"
			. "      \"ceo_name\": \"Etunimi Sukunimi\",\n"
			. "      \"ceo_email\": \"etunimi.sukunimi@yritys.fi\",\n"
			. "      \"cto_name\": \"Etunimi Sukunimi\",\n"
			. "      \"cto_email\": \"\"\n"
			. "    }\n"
			. "  ]\n"
			. "}";

		$res = self::call_openai( $prompt, $system_instruction, true, 0.2, 6000, self::get_companies_json_schema() );
		if ( empty( $res['success'] ) ) {
			return $res;
		}

		$parsed = self::parse_or_repair_json(
			$res['text'],
			'{"companies":[{"company_name":"","website":"","industry":"","company_description":"","what_they_sell":"","info_email":"","ceo_name":"","ceo_email":"","cto_name":"","cto_email":""}]}'
		);
		if ( ! is_array( $parsed ) ) {
			return array(
				'success' => false,
				'error'   => 'OpenAI-hakutulosta ei voitu jäsentää JSON-muotoon. Yritä tarkentaa toimialaa.',
				'raw'     => $res['text'],
			);
		}

		$companies = isset( $parsed['companies'] ) && is_array( $parsed['companies'] )
			? $parsed['companies']
			: ( isset( $parsed[0] ) ? $parsed : array() );

		if ( empty( $companies ) ) {
			return array(
				'success' => false,
				'error'   => 'Verkkohaulla ei löytynyt yrityksiä annetulla toimialalla. Kokeile toista hakusanaa tai aluetta.',
			);
		}

		$saved   = array();
		$sources = $res['sources'] ?? array();

		foreach ( $companies as $comp ) {
			if ( ! is_array( $comp ) || empty( $comp['company_name'] ) ) {
				continue;
			}

			$website    = esc_url_raw( trim( (string) ( $comp['website'] ?? '' ) ) );
			$info_email = self::clean_email_candidate( $comp['info_email'] ?? '' );
			$ceo_email  = self::clean_email_candidate( $comp['ceo_email'] ?? '' );
			$cto_email  = self::clean_email_candidate( $comp['cto_email'] ?? '' );
			$ceo_name   = sanitize_text_field( (string) ( $comp['ceo_name'] ?? '' ) );
			$cto_name   = sanitize_text_field( (string) ( $comp['cto_name'] ?? '' ) );

			// Automatically enrich missing info@ / CEO / CTO directly from company website contact & team pages!
			if ( ! empty( $website ) && ( empty( $info_email ) || empty( $ceo_email ) || empty( $ceo_name ) || empty( $cto_name ) ) ) {
				$scraped = self::scrape_website_contacts(
					$website,
					array(
						'info_email' => $info_email,
						'ceo_name'   => $ceo_name,
						'ceo_email'  => $ceo_email,
						'cto_name'   => $cto_name,
						'cto_email'  => $cto_email,
					)
				);
				if ( empty( $info_email ) && ! empty( $scraped['info_email'] ) ) {
					$info_email = $scraped['info_email'];
				}
				if ( empty( $ceo_name ) && ! empty( $scraped['ceo_name'] ) ) {
					$ceo_name = $scraped['ceo_name'];
				}
				if ( empty( $ceo_email ) && ! empty( $scraped['ceo_email'] ) ) {
					$ceo_email = $scraped['ceo_email'];
				}
				if ( empty( $cto_name ) && ! empty( $scraped['cto_name'] ) ) {
					$cto_name = $scraped['cto_name'];
				}
				if ( empty( $cto_email ) && ! empty( $scraped['cto_email'] ) ) {
					$cto_email = $scraped['cto_email'];
				}
			}

			// Pick best primary recipient based on target_role preference
			$picked = self::pick_primary_recipient( $target_role, $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email );

			$record = Gemini_Avatar_Outreach_DB::create_offer(
				array(
					'company_name'        => $comp['company_name'],
					'industry'            => ! empty( $comp['industry'] ) ? $comp['industry'] : $industry,
					'region'              => $region,
					'website'             => $website,
					'company_description' => $comp['company_description'] ?? '',
					'what_they_sell'      => $comp['what_they_sell'] ?? '',
					'recipient_role'      => $picked['role'],
					'recipient_name'      => $picked['name'],
					'recipient_email'     => $picked['email'],
					'info_email'          => $info_email,
					'ceo_name'            => $ceo_name,
					'ceo_email'           => $ceo_email,
					'cto_name'            => $cto_name,
					'cto_email'           => $cto_email,
					'offer_categories'    => $categories,
					'language'            => $language,
					'sources'             => $sources,
					'status'              => 'new',
				)
			);

			if ( ! is_wp_error( $record ) ) {
				$saved[] = $record;
			}
		}

		return array(
			'success' => true,
			'model'   => $res['model'] ?? '',
			'count'   => count( $saved ),
			'offers'  => $saved,
			'sources' => $sources,
		);
	}

	/**
	 * Search Finnish IT, software & digital companies directly from Ite wiki (https://www.itewiki.fi/yritykset)
	 * Combines direct Ite wiki directory fetching + targeted OpenAI Web Search (site:itewiki.fi) + website contact scraping.
	 *
	 * @param array $args
	 * @return array
	 */
	public static function search_itewiki_companies( array $args ) {
		$query       = sanitize_text_field( trim( (string) ( $args['query'] ?? '' ) ) );
		$city        = sanitize_text_field( trim( (string) ( $args['city'] ?? '' ) ) );
		$count       = max( 1, min( 15, absint( $args['count'] ?? 5 ) ) );
		$page        = max( 1, min( 20, absint( $args['page'] ?? 1 ) ) );
		$target_role = sanitize_key( (string) ( $args['target_role'] ?? 'auto' ) );
		$language    = sanitize_key( (string) ( $args['language'] ?? 'fi' ) );
		$categories  = Gemini_Avatar_Outreach_DB::sanitize_categories( $args['offer_categories'] ?? 'all' );

		if ( ! in_array( $language, array( 'fi', 'en', 'ar' ), true ) ) {
			$language = 'fi';
		}

		// Collect already saved company names & domains so repeated Ite wiki searches discover fresh companies
		$existing_offers = Gemini_Avatar_Outreach_DB::list_offers( array( 'limit' => 250 ) );
		$existing_names  = array();
		$existing_hosts  = array();
		foreach ( $existing_offers as $ex ) {
			$n = mb_strtolower( trim( (string) ( $ex['company_name'] ?? '' ) ), 'UTF-8' );
			if ( '' !== $n ) {
				$existing_names[ $n ] = $ex['company_name'];
			}
			$h = wp_parse_url( (string) ( $ex['website'] ?? '' ), PHP_URL_HOST );
			if ( is_string( $h ) && '' !== $h ) {
				$existing_hosts[ strtolower( preg_replace( '/^www\./i', '', $h ) ) ] = true;
			}
		}

		// Step 1: Attempt direct fetch of https://www.itewiki.fi/yritykset for live directory seeds
		$scraped_seeds = self::scrape_itewiki_directory( $query, $city, $page, $count * 2, $existing_names );

		$seed_block = '';
		if ( ! empty( $scraped_seeds ) ) {
			$seed_lines = array();
			foreach ( array_slice( $scraped_seeds, 0, $count + 4 ) as $sd ) {
				$seed_lines[] = '- ' . $sd['name'] . ' (' . $sd['itewiki_url'] . ')';
			}
			$seed_block = "\nSuoraan itewiki.fi/yritykset -hakemistosta poimittuja yritysehdokkaita (käytä ensisijaisesti näitä ja tutki niiden viralliset verkkosivut sekä yhteystiedot):\n"
				. implode( "\n", $seed_lines ) . "\n";
		}

		$exclude_block = '';
		if ( ! empty( $existing_names ) ) {
			$exclude_sample = array_slice( array_values( $existing_names ), 0, 40 );
			$exclude_block  = "\nOHITA nämä jo listalla olevat yritykset (älä palauta näitä uudelleen): " . implode( ', ', $exclude_sample ) . "\n";
		}

		$focus_label = ! empty( $query ) ? $query : 'IT-palvelut, ohjelmistokehitys ja digitalisaatio';
		$city_line   = ! empty( $city ) ? "\n- Kaupunki / alue Suomessa: {$city}" : "\n- Alue: Suomi";

		$system_instruction = "Olet kokenut suomalainen B2B-myyntitutkija. Tehtäväsi on etsiä oikeita suomalaisia IT-, ohjelmisto- ja digiyrityksiä nimenomaan Ite wiki -yrityshakemistosta (https://www.itewiki.fi/yritykset). "
			. "Käytä OpenAI Web Search -verkkohakua (site:itewiki.fi) löytääksesi todellisia Ite wikissä listattuja yrityksiä, ja hae sen jälkeen jokaisen yrityksen omilta verkkosivuilta (yhteystiedot/tiimi/johto) ja julkisista rekistereistä:\n"
			. "- Yrityksen virallinen verkkosivusto (ei pelkkä itewiki.fi-profiili, vaan yrityksen oma https://... domain)\n"
			. "- Julkinen yleinen sähköposti (info@, myynti@, hello@, contact@, asiakaspalvelu@)\n"
			. "- Toimitusjohtajan (CEO / TJ) koko nimi ja julkinen sähköposti\n"
			. "- Teknologiajohtajan (CTO / IT-johtaja / Kehitysjohtaja) koko nimi ja julkinen sähköposti\n"
			. "Älä koskaan keksi sähköposteja. Palauta AINOASTAAN validi JSON-objekti.";

		$prompt = "Hae OpenAI Web Search -työkalulla (kohdista haku sivustoon site:itewiki.fi ja hakemistoon https://www.itewiki.fi/yritykset) {$count} todellista suomalaista yritystä Ite wikistä:\n"
			. "- Osaamisalue / hakusana: {$focus_label}{$city_line}\n"
			. "- Hakuerä / sivu: {$page}\n"
			. $seed_block
			. $exclude_block . "\n"
			. "Tutki jokaisesta Ite wikistä löydetystä yrityksestä sen oma virallinen verkkosivusto ja yhteystiedot, ja palauta tarkalleen seuraava JSON-rakenne (kieli kuvausteksteille: {$language}):\n"
			. "{\n"
			. "  \"companies\": [\n"
			. "    {\n"
			. "      \"company_name\": \"Yritys Oy\",\n"
			. "      \"website\": \"https://yritys.fi\",\n"
			. "      \"industry\": \"{$focus_label} (Ite wiki)\",\n"
			. "      \"company_description\": \"Kuvaus yrityksestä Ite wiki -profiilin ja verkkosivujen perusteella (2–4 virkettä)\",\n"
			. "      \"what_they_sell\": \"Tarkka kuvaus ohjelmistoista, digi- ja IT-palveluista joita yritys myy\",\n"
			. "      \"info_email\": \"info@yritys.fi\",\n"
			. "      \"ceo_name\": \"Etunimi Sukunimi\",\n"
			. "      \"ceo_email\": \"\",\n"
			. "      \"cto_name\": \"Etunimi Sukunimi\",\n"
			. "      \"cto_email\": \"\"\n"
			. "    }\n"
			. "  ]\n"
			. "}";

		$res = self::call_openai( $prompt, $system_instruction, true, 0.2, 6000, self::get_companies_json_schema() );
		if ( empty( $res['success'] ) ) {
			return $res;
		}

		$parsed = self::parse_or_repair_json(
			$res['text'],
			'{"companies":[{"company_name":"","website":"","industry":"","company_description":"","what_they_sell":"","info_email":"","ceo_name":"","ceo_email":"","cto_name":"","cto_email":""}]}'
		);
		if ( ! is_array( $parsed ) ) {
			return array(
				'success' => false,
				'error'   => 'Ite wiki -hakutulosta ei voitu jäsentää JSON-muotoon. Yritä tarkentaa hakusanaa.',
				'raw'     => $res['text'],
			);
		}

		$companies = isset( $parsed['companies'] ) && is_array( $parsed['companies'] )
			? $parsed['companies']
			: ( isset( $parsed[0]['company_name'] ) ? $parsed : array() );

		if ( empty( $companies ) ) {
			return array(
				'success' => false,
				'error'   => 'Ite wikistä ei löytynyt uusia yrityksiä annetuilla hakuehdoilla. Kokeile toista hakusanaa tai seuraavaa sivua.',
			);
		}

		$sources = array_merge(
			array(
				array(
					'title' => 'Ite wiki – Yritykset',
					'url'   => 'https://www.itewiki.fi/yritykset',
				),
			),
			! empty( $res['sources'] ) && is_array( $res['sources'] ) ? $res['sources'] : array()
		);

		$saved = array();
		foreach ( array_slice( $companies, 0, $count ) as $comp ) {
			if ( empty( $comp['company_name'] ) ) {
				continue;
			}

			$norm_name = mb_strtolower( trim( (string) $comp['company_name'] ), 'UTF-8' );
			$website   = esc_url_raw( trim( (string) ( $comp['website'] ?? '' ) ) );
			$host      = is_string( wp_parse_url( $website, PHP_URL_HOST ) )
				? strtolower( preg_replace( '/^www\./i', '', (string) wp_parse_url( $website, PHP_URL_HOST ) ) )
				: '';

			if ( isset( $existing_names[ $norm_name ] ) || ( '' !== $host && 'itewiki.fi' !== $host && isset( $existing_hosts[ $host ] ) ) ) {
				continue;
			}

			$info_email = self::clean_email_candidate( $comp['info_email'] ?? '' );
			$ceo_email  = self::clean_email_candidate( $comp['ceo_email'] ?? '' );
			$cto_email  = self::clean_email_candidate( $comp['cto_email'] ?? '' );
			$ceo_name   = sanitize_text_field( (string) ( $comp['ceo_name'] ?? '' ) );
			$cto_name   = sanitize_text_field( (string) ( $comp['cto_name'] ?? '' ) );

			if ( ! empty( $website ) && 'itewiki.fi' !== $host ) {
				$scraped = self::scrape_website_contacts(
					$website,
					array(
						'info_email' => $info_email,
						'ceo_name'   => $ceo_name,
						'ceo_email'  => $ceo_email,
						'cto_name'   => $cto_name,
						'cto_email'  => $cto_email,
					)
				);
				if ( empty( $info_email ) && ! empty( $scraped['info_email'] ) ) {
					$info_email = $scraped['info_email'];
				}
				if ( empty( $ceo_name ) && ! empty( $scraped['ceo_name'] ) ) {
					$ceo_name = $scraped['ceo_name'];
				}
				if ( empty( $ceo_email ) && ! empty( $scraped['ceo_email'] ) ) {
					$ceo_email = $scraped['ceo_email'];
				}
				if ( empty( $cto_name ) && ! empty( $scraped['cto_name'] ) ) {
					$cto_name = $scraped['cto_name'];
				}
				if ( empty( $cto_email ) && ! empty( $scraped['cto_email'] ) ) {
					$cto_email = $scraped['cto_email'];
				}
			}

			$picked = self::pick_primary_recipient( $target_role, $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email );

			$record = Gemini_Avatar_Outreach_DB::create_offer(
				array(
					'company_name'        => $comp['company_name'],
					'industry'            => ! empty( $comp['industry'] ) ? $comp['industry'] : ( $focus_label . ' (Ite wiki)' ),
					'region'              => ! empty( $city ) ? $city : 'Suomi',
					'website'             => $website,
					'company_description' => $comp['company_description'] ?? '',
					'what_they_sell'      => $comp['what_they_sell'] ?? '',
					'recipient_role'      => $picked['role'],
					'recipient_name'      => $picked['name'],
					'recipient_email'     => $picked['email'],
					'info_email'          => $info_email,
					'ceo_name'            => $ceo_name,
					'ceo_email'           => $ceo_email,
					'cto_name'            => $cto_name,
					'cto_email'           => $cto_email,
					'offer_categories'    => $categories,
					'language'            => $language,
					'sources'             => $sources,
					'status'              => 'new',
				)
			);

			if ( ! is_wp_error( $record ) ) {
				$saved[]                       = $record;
				$existing_names[ $norm_name ]  = $comp['company_name'];
				if ( '' !== $host ) {
					$existing_hosts[ $host ] = true;
				}
			}
		}

		if ( empty( $saved ) ) {
			return array(
				'success' => false,
				'error'   => 'Kaikki löydetyt Ite wiki -yritykset olivat jo listallasi. Kokeile toista hakusanaa, kaupunkia tai seuraavaa sivunumeroa.',
			);
		}

		return array(
			'success'       => true,
			'model'         => $res['model'] ?? '',
			'count'         => count( $saved ),
			'scraped_seeds' => count( $scraped_seeds ),
			'offers'        => $saved,
			'sources'       => $sources,
		);
	}

	/**
	 * Fetch live company profile links from https://www.itewiki.fi/yritykset when server-rendered HTML is available.
	 *
	 * @param string $query
	 * @param string $city
	 * @param int    $page
	 * @param int    $limit
	 * @param array  $existing_names
	 * @return array<int, array{name: string, itewiki_url: string}>
	 */
	private static function scrape_itewiki_directory( $query, $city, $page, $limit, array $existing_names = array() ) {
		$search_q = trim( $query . ' ' . $city );
		$url      = 'https://www.itewiki.fi/yritykset';
		$params   = array();
		if ( '' !== $search_q ) {
			$params['q'] = $search_q;
		}
		if ( $page > 1 ) {
			$params['page'] = $page;
		}
		if ( ! empty( $params ) ) {
			$url = add_query_arg( $params, $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'headers'     => array(
					'User-Agent'      => 'Mozilla/5.0 (compatible; i4wareB2BResearch/1.0; +https://www.i4ware.fi)',
					'Accept'          => 'text/html,application/xhtml+xml',
					'Accept-Language' => 'fi-FI,fi;q=0.9,en;q=0.8',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}

		$html = (string) wp_remote_retrieve_body( $response );
		if ( '' === $html ) {
			return array();
		}

		$found = array();
		$seen  = array();

		// Match company profile links like https://www.itewiki.fi/yritys/slug or /yritykset/slug
		if ( preg_match_all( '#<a[^>]+href=["\']((?:https?://(?:www\.)?itewiki\.fi)?/(?:yritys|yritykset)/([a-z0-9\-_]+))["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER ) ) {
			$skip_slugs = array( 'haku', 'yritykset', 'referenssit', 'julkaisut', 'rekrytoinnit', 'asiantuntijat', 'lisaa-yritys', 'kirjaudu', 'suosituimmat', 'parhaat' );
			foreach ( $matches as $m ) {
				$raw_href = trim( (string) $m[1] );
				$slug     = strtolower( trim( (string) $m[2] ) );
				if ( '' === $slug || strlen( $slug ) < 2 || in_array( $slug, $skip_slugs, true ) ) {
					continue;
				}
				$full_url = ( 0 === strpos( $raw_href, 'http' ) ) ? $raw_href : ( 'https://www.itewiki.fi' . $raw_href );
				if ( isset( $seen[ $full_url ] ) ) {
					continue;
				}
				$label = trim( html_entity_decode( wp_strip_all_tags( (string) $m[3] ), ENT_QUOTES, 'UTF-8' ) );
				$label = preg_replace( '/\s+/', ' ', $label );
				if ( '' === $label || mb_strlen( $label, 'UTF-8' ) < 2 || mb_strlen( $label, 'UTF-8' ) > 90 ) {
					$label = ucwords( str_replace( '-', ' ', $slug ) );
				}
				$norm = mb_strtolower( $label, 'UTF-8' );
				if ( isset( $existing_names[ $norm ] ) ) {
					continue;
				}
				$seen[ $full_url ] = true;
				$found[]           = array(
					'name'        => sanitize_text_field( $label ),
					'itewiki_url' => esc_url_raw( $full_url ),
				);
				if ( count( $found ) >= $limit ) {
					break;
				}
			}
		}

		return $found;
	}

	/**
	 * Search AI & technology companies from Tampere.AI Ecosystem Members (https://tampere.ai/fi/ekosysteemin-jasenet/)
	 * Combines direct page scraping of tampere.ai/fi/ekosysteemin-jasenet/ + targeted OpenAI Web Search + website contact scraping.
	 *
	 * @param array $args
	 * @return array
	 */
	public static function search_tampere_ai_companies( array $args ) {
		$query       = sanitize_text_field( trim( (string) ( $args['query'] ?? '' ) ) );
		$count       = max( 1, min( 15, absint( $args['count'] ?? 5 ) ) );
		$page        = max( 1, min( 30, absint( $args['page'] ?? 1 ) ) );
		$target_role = sanitize_key( (string) ( $args['target_role'] ?? 'auto' ) );
		$language    = sanitize_key( (string) ( $args['language'] ?? 'fi' ) );
		$categories  = Gemini_Avatar_Outreach_DB::sanitize_categories( $args['offer_categories'] ?? 'all' );

		if ( ! in_array( $language, array( 'fi', 'en', 'ar' ), true ) ) {
			$language = 'fi';
		}

		// Collect existing saved companies to avoid duplicates across batches
		$existing_offers = Gemini_Avatar_Outreach_DB::list_offers( array( 'limit' => 300 ) );
		$existing_names  = array();
		$existing_hosts  = array();
		foreach ( $existing_offers as $ex ) {
			$n = mb_strtolower( trim( (string) ( $ex['company_name'] ?? '' ) ), 'UTF-8' );
			if ( '' !== $n ) {
				$existing_names[ $n ] = $ex['company_name'];
			}
			$h = wp_parse_url( (string) ( $ex['website'] ?? '' ), PHP_URL_HOST );
			if ( is_string( $h ) && '' !== $h ) {
				$existing_hosts[ strtolower( preg_replace( '/^www\./i', '', $h ) ) ] = true;
			}
		}

		// Step 1: Scrape live member list directly from https://tampere.ai/fi/ekosysteemin-jasenet/
		$all_scraped   = self::scrape_tampere_ai_members( $query, $existing_names, $existing_hosts );
		$offset        = ( $page - 1 ) * $count;
		$batch_seeds   = array_slice( $all_scraped, $offset, $count + 4 );
		if ( empty( $batch_seeds ) && ! empty( $all_scraped ) ) {
			$batch_seeds = array_slice( $all_scraped, 0, $count + 4 );
		}

		$seed_block = '';
		if ( ! empty( $batch_seeds ) ) {
			$seed_lines = array();
			foreach ( $batch_seeds as $sd ) {
				$url_part     = ! empty( $sd['website'] ) ? ' (' . $sd['website'] . ')' : '';
				$seed_lines[] = '- ' . $sd['name'] . $url_part;
			}
			$seed_block = "\nSuoraan tampere.ai/fi/ekosysteemin-jasenet/ -sivulta haettuja jäsenyrityksiä (tutki ensisijaisesti nämä, niiden viralliset verkkosivut ja yhteystiedot):\n"
				. implode( "\n", $seed_lines ) . "\n";
		}

		$exclude_block = '';
		if ( ! empty( $existing_names ) ) {
			$exclude_sample = array_slice( array_values( $existing_names ), 0, 45 );
			$exclude_block  = "\nOHITA nämä jo listalla olevat yritykset (älä palauta näitä uudelleen): " . implode( ', ', $exclude_sample ) . "\n";
		}

		$focus_label = ! empty( $query ) ? $query : 'Tampere.AI-ekosysteemin tekoäly- ja teknologiayritykset';

		$system_instruction = "Olet kokenut suomalainen B2B-myyntitutkija. Tehtäväsi on etsiä oikeita Tampere.AI-ekosysteemin jäsenyrityksiä sivulta https://tampere.ai/fi/ekosysteemin-jasenet/ (site:tampere.ai). "
			. "Keskity yksityisiin yrityksiin (Oy, Oyj, Ltd jne.; ohita puhtaat tutkimusyksiköt ellei hakusana niitä pyydä). "
			. "Käytä OpenAI Web Search -verkkohakua tutkiaksesi jokaisen jäsenyrityksen oman verkkosivuston (yhteystiedot/tiimi/johto) sekä julkiset rekisterit ja hae:\n"
			. "- Virallinen verkkosivusto (https://...)\n"
			. "- Julkinen yleinen sähköposti (info@, myynti@, hello@, contact@)\n"
			. "- Toimitusjohtajan (CEO / TJ) koko nimi ja julkinen sähköposti\n"
			. "- Teknologiajohtajan (CTO / Head of AI / IT-johtaja) koko nimi ja julkinen sähköposti\n"
			. "Älä koskaan keksi sähköposteja. Palauta AINOASTAAN validi JSON-objekti.";

		$prompt = "Hae OpenAI Web Search -työkalulla (kohdista haku sivulle https://tampere.ai/fi/ekosysteemin-jasenet/ ja site:tampere.ai) {$count} todellista Tampere.AI-ekosysteemin jäsenyritystä:\n"
			. "- Painotus / hakusana: {$focus_label}\n"
			. "- Alue: Tampere / Pirkanmaa / Suomi\n"
			. "- Hakuerä / sivu: {$page}\n"
			. $seed_block
			. $exclude_block . "\n"
			. "Tutki jokaisesta jäsenyrityksestä sen oma verkkosivusto, mitä tekoäly-/ohjelmistotuotteita tai palveluita yritys myy sekä julkiset yhteystiedot (info@, TJ, CTO). "
			. "Palauta tarkalleen seuraava JSON-rakenne (kieli kuvausteksteille: {$language}):\n"
			. "{\n"
			. "  \"companies\": [\n"
			. "    {\n"
			. "      \"company_name\": \"Yritys Oy\",\n"
			. "      \"website\": \"https://yritys.fi\",\n"
			. "      \"industry\": \"Tekoäly & Teknologia (Tampere.AI)\",\n"
			. "      \"company_description\": \"Kuvaus yrityksestä Tampere.AI-jäsenyyden ja verkkosivujen perusteella (2–4 virkettä)\",\n"
			. "      \"what_they_sell\": \"Tarkka kuvaus tekoäly-, data- ja ohjelmistotuotteista tai palveluista joita yritys myy\",\n"
			. "      \"info_email\": \"info@yritys.fi\",\n"
			. "      \"ceo_name\": \"Etunimi Sukunimi\",\n"
			. "      \"ceo_email\": \"\",\n"
			. "      \"cto_name\": \"Etunimi Sukunimi\",\n"
			. "      \"cto_email\": \"\"\n"
			. "    }\n"
			. "  ]\n"
			. "}";

		$res = self::call_openai( $prompt, $system_instruction, true, 0.2, 6000, self::get_companies_json_schema() );
		if ( empty( $res['success'] ) ) {
			return $res;
		}

		$parsed = self::parse_or_repair_json(
			$res['text'],
			'{"companies":[{"company_name":"","website":"","industry":"","company_description":"","what_they_sell":"","info_email":"","ceo_name":"","ceo_email":"","cto_name":"","cto_email":""}]}'
		);
		if ( ! is_array( $parsed ) ) {
			return array(
				'success' => false,
				'error'   => 'Tampere.AI-hakutulosta ei voitu jäsentää JSON-muotoon. Yritä uudelleen tai tarkenna hakusanaa.',
				'raw'     => $res['text'],
			);
		}

		$companies = isset( $parsed['companies'] ) && is_array( $parsed['companies'] )
			? $parsed['companies']
			: ( isset( $parsed[0]['company_name'] ) ? $parsed : array() );

		if ( empty( $companies ) ) {
			return array(
				'success' => false,
				'error'   => 'Tampere.AI-ekosysteemistä ei löytynyt uusia yrityksiä annetuilla hakuehdoilla. Kokeile toista hakusanaa tai seuraavaa erää.',
			);
		}

		$sources = array_merge(
			array(
				array(
					'title' => 'Tampere.AI – Ekosysteemin jäsenet',
					'url'   => 'https://tampere.ai/fi/ekosysteemin-jasenet/',
				),
			),
			! empty( $res['sources'] ) && is_array( $res['sources'] ) ? $res['sources'] : array()
		);

		$saved = array();
		foreach ( array_slice( $companies, 0, $count ) as $comp ) {
			if ( empty( $comp['company_name'] ) ) {
				continue;
			}

			$norm_name = mb_strtolower( trim( (string) $comp['company_name'] ), 'UTF-8' );
			$website   = esc_url_raw( trim( (string) ( $comp['website'] ?? '' ) ) );
			$host      = is_string( wp_parse_url( $website, PHP_URL_HOST ) )
				? strtolower( preg_replace( '/^www\./i', '', (string) wp_parse_url( $website, PHP_URL_HOST ) ) )
				: '';

			if ( isset( $existing_names[ $norm_name ] ) || ( '' !== $host && 'tampere.ai' !== $host && isset( $existing_hosts[ $host ] ) ) ) {
				continue;
			}

			$info_email = self::clean_email_candidate( $comp['info_email'] ?? '' );
			$ceo_email  = self::clean_email_candidate( $comp['ceo_email'] ?? '' );
			$cto_email  = self::clean_email_candidate( $comp['cto_email'] ?? '' );
			$ceo_name   = sanitize_text_field( (string) ( $comp['ceo_name'] ?? '' ) );
			$cto_name   = sanitize_text_field( (string) ( $comp['cto_name'] ?? '' ) );

			if ( ! empty( $website ) && 'tampere.ai' !== $host ) {
				$scraped = self::scrape_website_contacts(
					$website,
					array(
						'info_email' => $info_email,
						'ceo_name'   => $ceo_name,
						'ceo_email'  => $ceo_email,
						'cto_name'   => $cto_name,
						'cto_email'  => $cto_email,
					)
				);
				if ( empty( $info_email ) && ! empty( $scraped['info_email'] ) ) {
					$info_email = $scraped['info_email'];
				}
				if ( empty( $ceo_name ) && ! empty( $scraped['ceo_name'] ) ) {
					$ceo_name = $scraped['ceo_name'];
				}
				if ( empty( $ceo_email ) && ! empty( $scraped['ceo_email'] ) ) {
					$ceo_email = $scraped['ceo_email'];
				}
				if ( empty( $cto_name ) && ! empty( $scraped['cto_name'] ) ) {
					$cto_name = $scraped['cto_name'];
				}
				if ( empty( $cto_email ) && ! empty( $scraped['cto_email'] ) ) {
					$cto_email = $scraped['cto_email'];
				}
			}

			$picked = self::pick_primary_recipient( $target_role, $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email );

			$record = Gemini_Avatar_Outreach_DB::create_offer(
				array(
					'company_name'        => $comp['company_name'],
					'industry'            => ! empty( $comp['industry'] ) ? $comp['industry'] : 'Tekoäly & Teknologia (Tampere.AI)',
					'region'              => 'Tampere / Suomi',
					'website'             => $website,
					'company_description' => $comp['company_description'] ?? '',
					'what_they_sell'      => $comp['what_they_sell'] ?? '',
					'recipient_role'      => $picked['role'],
					'recipient_name'      => $picked['name'],
					'recipient_email'     => $picked['email'],
					'info_email'          => $info_email,
					'ceo_name'            => $ceo_name,
					'ceo_email'           => $ceo_email,
					'cto_name'            => $cto_name,
					'cto_email'           => $cto_email,
					'offer_categories'    => $categories,
					'language'            => $language,
					'sources'             => $sources,
					'status'              => 'new',
				)
			);

			if ( ! is_wp_error( $record ) ) {
				$saved[]                      = $record;
				$existing_names[ $norm_name ] = $comp['company_name'];
				if ( '' !== $host ) {
					$existing_hosts[ $host ] = true;
				}
			}
		}

		if ( empty( $saved ) ) {
			return array(
				'success' => false,
				'error'   => 'Kaikki löydetyt Tampere.AI-jäsenyritykset olivat jo listallasi. Kokeile toista hakusanaa tai seuraavaa eränumeroa.',
			);
		}

		return array(
			'success'       => true,
			'model'         => $res['model'] ?? '',
			'count'         => count( $saved ),
			'scraped_seeds' => count( $all_scraped ),
			'offers'        => $saved,
			'sources'       => $sources,
		);
	}

	/**
	 * Fetch live member company names and websites directly from https://tampere.ai/fi/ekosysteemin-jasenet/
	 *
	 * @param string $query
	 * @param array  $existing_names
	 * @param array  $existing_hosts
	 * @return array<int, array{name: string, website: string}>
	 */
	private static function scrape_tampere_ai_members( $query = '', array $existing_names = array(), array $existing_hosts = array() ) {
		$response = wp_remote_get(
			'https://tampere.ai/fi/ekosysteemin-jasenet/',
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'headers'     => array(
					'User-Agent'      => 'Mozilla/5.0 (compatible; i4wareB2BResearch/1.0; +https://www.i4ware.fi)',
					'Accept'          => 'text/html,application/xhtml+xml',
					'Accept-Language' => 'fi-FI,fi;q=0.9,en;q=0.8',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}

		$html = (string) wp_remote_retrieve_body( $response );
		if ( '' === $html ) {
			return array();
		}

		// Narrow to <main> if present so header/footer links are skipped
		if ( preg_match( '#<main\b[^>]*>(.*?)</main>#is', $html, $main_m ) ) {
			$html = $main_m[1];
		}

		$skip_hosts = array(
			'tampere.ai',
			'businesstampere.com',
			'linkedin.com',
			'facebook.com',
			'instagram.com',
			'twitter.com',
			'x.com',
			'youtube.com',
			'youtu.be',
			'vimeo.com',
			'wordpress.org',
			'google.com',
			'cookieyes.com',
			'tampere.fi',
		);

		$found = array();
		$seen  = array();
		$q_low = mb_strtolower( trim( (string) $query ), 'UTF-8' );

		if ( preg_match_all( '#<a[^>]+href=["\'](https?://[^"\']+)["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				$raw_url = trim( (string) $m[1] );
				$host    = wp_parse_url( $raw_url, PHP_URL_HOST );
				if ( ! is_string( $host ) || '' === $host ) {
					continue;
				}
				$clean_host = strtolower( preg_replace( '/^www\./i', '', $host ) );
				if ( in_array( $clean_host, $skip_hosts, true ) || isset( $seen[ $clean_host ] ) || isset( $existing_hosts[ $clean_host ] ) ) {
					continue;
				}

				$inner = (string) $m[2];
				$label = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' === $label && preg_match( '/alt=["\']([^"\']{2,90})["\']/i', $inner, $alt_m ) ) {
					$label = trim( html_entity_decode( $alt_m[1], ENT_QUOTES, 'UTF-8' ) );
				}
				$label = preg_replace( '/\s+/', ' ', $label );
				$label = preg_replace( '/\s*(logo|kuva|verkkosivu|website)\s*$/iu', '', $label );
				if ( '' === $label || mb_strlen( $label, 'UTF-8' ) < 2 || mb_strlen( $label, 'UTF-8' ) > 90 ) {
					$label = ucfirst( explode( '.', $clean_host )[0] );
				}

				$norm_label = mb_strtolower( $label, 'UTF-8' );
				if ( isset( $existing_names[ $norm_label ] ) ) {
					continue;
				}
				if ( '' !== $q_low && false === mb_stripos( $label . ' ' . $clean_host, $q_low, 0, 'UTF-8' ) ) {
					continue;
				}

				$seen[ $clean_host ] = true;
				$found[]             = array(
					'name'    => sanitize_text_field( $label ),
					'website' => esc_url_raw( $raw_url ),
				);
			}
		}

		return $found;
	}

	/**
	 * Search game studios & game companies from Tampere Game Hub (https://tampere.games)
	 * Combines direct scraping of tampere.games + targeted OpenAI Web Search (site:tampere.games) + website contact scraping.
	 *
	 * @param array $args
	 * @return array
	 */
	public static function search_tampere_games_companies( array $args ) {
		$query       = sanitize_text_field( trim( (string) ( $args['query'] ?? '' ) ) );
		$count       = max( 1, min( 15, absint( $args['count'] ?? 5 ) ) );
		$page        = max( 1, min( 20, absint( $args['page'] ?? 1 ) ) );
		$target_role = sanitize_key( (string) ( $args['target_role'] ?? 'auto' ) );
		$language    = sanitize_key( (string) ( $args['language'] ?? 'fi' ) );
		$categories  = Gemini_Avatar_Outreach_DB::sanitize_categories( $args['offer_categories'] ?? 'all' );

		if ( ! in_array( $language, array( 'fi', 'en', 'ar' ), true ) ) {
			$language = 'fi';
		}

		// Collect already saved studios to prevent duplicates across batches
		$existing_offers = Gemini_Avatar_Outreach_DB::list_offers( array( 'limit' => 300 ) );
		$existing_names  = array();
		$existing_hosts  = array();
		foreach ( $existing_offers as $ex ) {
			$n = mb_strtolower( trim( (string) ( $ex['company_name'] ?? '' ) ), 'UTF-8' );
			if ( '' !== $n ) {
				$existing_names[ $n ] = $ex['company_name'];
			}
			$h = wp_parse_url( (string) ( $ex['website'] ?? '' ), PHP_URL_HOST );
			if ( is_string( $h ) && '' !== $h ) {
				$existing_hosts[ strtolower( preg_replace( '/^www\./i', '', $h ) ) ] = true;
			}
		}

		// Step 1: Scrape live game studio links directly from https://tampere.games
		$all_scraped = self::scrape_tampere_games_studios( $query, $existing_names, $existing_hosts );
		$offset      = ( $page - 1 ) * $count;
		$batch_seeds = array_slice( $all_scraped, $offset, $count + 4 );
		if ( empty( $batch_seeds ) && ! empty( $all_scraped ) ) {
			$batch_seeds = array_slice( $all_scraped, 0, $count + 4 );
		}

		$seed_block = '';
		if ( ! empty( $batch_seeds ) ) {
			$seed_lines = array();
			foreach ( $batch_seeds as $sd ) {
				$url_part     = ! empty( $sd['website'] ) ? ' (' . $sd['website'] . ')' : '';
				$seed_lines[] = '- ' . $sd['name'] . $url_part;
			}
			$seed_block = "\nSuoraan tampere.games-sivustolta poimittuja peliyhtiöitä (tutki ensisijaisesti nämä, niiden viralliset verkkosivut, pelit ja yhteystiedot):\n"
				. implode( "\n", $seed_lines ) . "\n";
		}

		$exclude_block = '';
		if ( ! empty( $existing_names ) ) {
			$exclude_sample = array_slice( array_values( $existing_names ), 0, 45 );
			$exclude_block  = "\nOHITA nämä jo listalla olevat peliyhtiöt (älä palauta näitä uudelleen): " . implode( ', ', $exclude_sample ) . "\n";
		}

		$focus_label = ! empty( $query ) ? $query : 'Tampereen peliyhtiöt ja pelistudiot (Tampere Game Hub)';

		$system_instruction = "Olet suomalainen B2B-pelialan myyntitutkija. Tehtäväsi on etsiä oikeita tamperelaisia peliyhtiöitä ja pelistudioita sivustolta https://tampere.games (site:tampere.games, Tampere Game Hub). "
			. "Keskity aktiivisiin peliyhtiöihin ja pelistudioihin (ohita museot tai pelkät tapahtumat). "
			. "Käytä OpenAI Web Search -verkkohakua tutkiaksesi jokaisen pelistudion oman verkkosivuston (contact/about/team/press) sekä julkiset rekisterit ja hae:\n"
			. "- Studion virallinen verkkosivusto (https://...)\n"
			. "- Studion kehittämät pelit, alustat (PC, konsoli, mobiili, VR, selain) ja mahdolliset co-development-palvelut\n"
			. "- Julkinen sähköposti (info@, contact@, hello@, press@, business@)\n"
			. "- Toimitusjohtajan (CEO / Studio Head / Founder) koko nimi ja julkinen sähköposti\n"
			. "- Teknologiajohtajan (CTO / Technical Director / Lead Programmer) koko nimi ja julkinen sähköposti\n"
			. "Älä koskaan keksi sähköposteja. Palauta AINOASTAAN validi JSON-objekti.";

		$prompt = "Hae OpenAI Web Search -työkalulla (kohdista haku sivustoon https://tampere.games ja site:tampere.games) {$count} todellista tamperelaista peliyhtiötä / pelistudiota:\n"
			. "- Painotus / hakusana: {$focus_label}\n"
			. "- Alue: Tampere / Suomi\n"
			. "- Hakuerä / sivu: {$page}\n"
			. $seed_block
			. $exclude_block . "\n"
			. "Tutki jokaisesta peliyhtiöstä sen virallinen verkkosivusto, julkaistut tai kehitteillä olevat pelit sekä julkiset yhteystiedot (info@, TJ/CEO, CTO). "
			. "Palauta tarkalleen seuraava JSON-rakenne (kieli kuvausteksteille: {$language}):\n"
			. "{\n"
			. "  \"companies\": [\n"
			. "    {\n"
			. "      \"company_name\": \"Game Studio Oy\",\n"
			. "      \"website\": \"https://studio.fi\",\n"
			. "      \"industry\": \"Peliala & Pelikehitys (Tampere.Games)\",\n"
			. "      \"company_description\": \"Kuvaus pelistudiosta, historiasta ja tiimistä (2–4 virkettä)\",\n"
			. "      \"what_they_sell\": \"Pelit, genret, alustat (PC/konsoli/mobiili/VR) ja mahdolliset pelinkehityspalvelut joita studio tarjoaa\",\n"
			. "      \"info_email\": \"info@studio.fi\",\n"
			. "      \"ceo_name\": \"Etunimi Sukunimi\",\n"
			. "      \"ceo_email\": \"\",\n"
			. "      \"cto_name\": \"Etunimi Sukunimi\",\n"
			. "      \"cto_email\": \"\"\n"
			. "    }\n"
			. "  ]\n"
			. "}";

		$res = self::call_openai( $prompt, $system_instruction, true, 0.2, 6000, self::get_companies_json_schema() );
		if ( empty( $res['success'] ) ) {
			return $res;
		}

		$parsed = self::parse_or_repair_json(
			$res['text'],
			'{"companies":[{"company_name":"","website":"","industry":"","company_description":"","what_they_sell":"","info_email":"","ceo_name":"","ceo_email":"","cto_name":"","cto_email":""}]}'
		);
		if ( ! is_array( $parsed ) ) {
			return array(
				'success' => false,
				'error'   => 'Tampere.Games-hakutulosta ei voitu jäsentää JSON-muotoon. Yritä uudelleen tai tarkenna hakusanaa.',
				'raw'     => $res['text'],
			);
		}

		$companies = isset( $parsed['companies'] ) && is_array( $parsed['companies'] )
			? $parsed['companies']
			: ( isset( $parsed[0]['company_name'] ) ? $parsed : array() );

		if ( empty( $companies ) ) {
			return array(
				'success' => false,
				'error'   => 'Sivustolta tampere.games ei löytynyt uusia peliyhtiöitä annetuilla hakuehdoilla. Kokeile toista hakusanaa tai seuraavaa erää.',
			);
		}

		$sources = array_merge(
			array(
				array(
					'title' => 'Tampere Game Hub (tampere.games)',
					'url'   => 'https://tampere.games/',
				),
			),
			! empty( $res['sources'] ) && is_array( $res['sources'] ) ? $res['sources'] : array()
		);

		$saved = array();
		foreach ( array_slice( $companies, 0, $count ) as $comp ) {
			if ( empty( $comp['company_name'] ) ) {
				continue;
			}

			$norm_name = mb_strtolower( trim( (string) $comp['company_name'] ), 'UTF-8' );
			$website   = esc_url_raw( trim( (string) ( $comp['website'] ?? '' ) ) );
			$host      = is_string( wp_parse_url( $website, PHP_URL_HOST ) )
				? strtolower( preg_replace( '/^www\./i', '', (string) wp_parse_url( $website, PHP_URL_HOST ) ) )
				: '';

			if ( isset( $existing_names[ $norm_name ] ) || ( '' !== $host && 'tampere.games' !== $host && isset( $existing_hosts[ $host ] ) ) ) {
				continue;
			}

			$info_email = self::clean_email_candidate( $comp['info_email'] ?? '' );
			$ceo_email  = self::clean_email_candidate( $comp['ceo_email'] ?? '' );
			$cto_email  = self::clean_email_candidate( $comp['cto_email'] ?? '' );
			$ceo_name   = sanitize_text_field( (string) ( $comp['ceo_name'] ?? '' ) );
			$cto_name   = sanitize_text_field( (string) ( $comp['cto_name'] ?? '' ) );

			if ( ! empty( $website ) && 'tampere.games' !== $host ) {
				$scraped = self::scrape_website_contacts(
					$website,
					array(
						'info_email' => $info_email,
						'ceo_name'   => $ceo_name,
						'ceo_email'  => $ceo_email,
						'cto_name'   => $cto_name,
						'cto_email'  => $cto_email,
					)
				);
				if ( empty( $info_email ) && ! empty( $scraped['info_email'] ) ) {
					$info_email = $scraped['info_email'];
				}
				if ( empty( $ceo_name ) && ! empty( $scraped['ceo_name'] ) ) {
					$ceo_name = $scraped['ceo_name'];
				}
				if ( empty( $ceo_email ) && ! empty( $scraped['ceo_email'] ) ) {
					$ceo_email = $scraped['ceo_email'];
				}
				if ( empty( $cto_name ) && ! empty( $scraped['cto_name'] ) ) {
					$cto_name = $scraped['cto_name'];
				}
				if ( empty( $cto_email ) && ! empty( $scraped['cto_email'] ) ) {
					$cto_email = $scraped['cto_email'];
				}
			}

			$picked = self::pick_primary_recipient( $target_role, $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email );

			$record = Gemini_Avatar_Outreach_DB::create_offer(
				array(
					'company_name'        => $comp['company_name'],
					'industry'            => ! empty( $comp['industry'] ) ? $comp['industry'] : 'Peliala & Pelikehitys (Tampere.Games)',
					'region'              => 'Tampere / Suomi',
					'website'             => $website,
					'company_description' => $comp['company_description'] ?? '',
					'what_they_sell'      => $comp['what_they_sell'] ?? '',
					'recipient_role'      => $picked['role'],
					'recipient_name'      => $picked['name'],
					'recipient_email'     => $picked['email'],
					'info_email'          => $info_email,
					'ceo_name'            => $ceo_name,
					'ceo_email'           => $ceo_email,
					'cto_name'            => $cto_name,
					'cto_email'           => $cto_email,
					'offer_categories'    => $categories,
					'language'            => $language,
					'sources'             => $sources,
					'status'              => 'new',
				)
			);

			if ( ! is_wp_error( $record ) ) {
				$saved[]                      = $record;
				$existing_names[ $norm_name ] = $comp['company_name'];
				if ( '' !== $host ) {
					$existing_hosts[ $host ] = true;
				}
			}
		}

		if ( empty( $saved ) ) {
			return array(
				'success' => false,
				'error'   => 'Kaikki löydetyt tampere.games-peliyhtiöt olivat jo listallasi. Kokeile toista hakusanaa tai seuraavaa eränumeroa.',
			);
		}

		return array(
			'success'       => true,
			'model'         => $res['model'] ?? '',
			'count'         => count( $saved ),
			'scraped_seeds' => count( $all_scraped ),
			'offers'        => $saved,
			'sources'       => $sources,
		);
	}

	/**
	 * Scrape live game studio names and websites directly from https://tampere.games
	 *
	 * @param string $query
	 * @param array  $existing_names
	 * @param array  $existing_hosts
	 * @return array<int, array{name: string, website: string}>
	 */
	private static function scrape_tampere_games_studios( $query = '', array $existing_names = array(), array $existing_hosts = array() ) {
		$candidate_urls = array(
			'https://tampere.games/companies/',
			'https://tampere.games/studios/',
			'https://tampere.games/',
		);

		$skip_hosts = array(
			'tampere.games',
			'tampere.fi',
			'businesstampere.com',
			'linkedin.com',
			'facebook.com',
			'instagram.com',
			'twitter.com',
			'x.com',
			'youtube.com',
			'youtu.be',
			'discord.gg',
			'discord.com',
			'twitch.tv',
			'steampowered.com',
			'store.steampowered.com',
			'wordpress.org',
			'google.com',
			'meetup.com',
			'eventbrite.com',
		);

		$found = array();
		$seen  = array();
		$q_low = mb_strtolower( trim( (string) $query ), 'UTF-8' );

		foreach ( $candidate_urls as $target_url ) {
			$response = wp_remote_get(
				$target_url,
				array(
					'timeout'     => 12,
					'redirection' => 3,
					'headers'     => array(
						'User-Agent'      => 'Mozilla/5.0 (compatible; i4wareB2BResearch/1.0; +https://www.i4ware.fi)',
						'Accept'          => 'text/html,application/xhtml+xml',
						'Accept-Language' => 'en-US,en;q=0.9,fi;q=0.8',
					),
				)
			);

			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				continue;
			}

			$html = (string) wp_remote_retrieve_body( $response );
			if ( '' === $html ) {
				continue;
			}
			if ( preg_match( '#<main\b[^>]*>(.*?)</main>#is', $html, $main_m ) ) {
				$html = $main_m[1];
			}

			if ( preg_match_all( '#<a[^>]+href=["\'](https?://[^"\']+)["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $m ) {
					$raw_url = trim( (string) $m[1] );
					$host    = wp_parse_url( $raw_url, PHP_URL_HOST );
					if ( ! is_string( $host ) || '' === $host ) {
						continue;
					}
					$clean_host = strtolower( preg_replace( '/^www\./i', '', $host ) );
					if ( in_array( $clean_host, $skip_hosts, true ) || isset( $seen[ $clean_host ] ) || isset( $existing_hosts[ $clean_host ] ) ) {
						continue;
					}

					$inner = (string) $m[2];
					$label = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
					if ( '' === $label && preg_match( '/alt=["\']([^"\']{2,90})["\']/i', $inner, $alt_m ) ) {
						$label = trim( html_entity_decode( $alt_m[1], ENT_QUOTES, 'UTF-8' ) );
					}
					$label = preg_replace( '/\s+/', ' ', $label );
					$label = preg_replace( '/\s*(logo|icon|website|verkkosivu)\s*$/iu', '', $label );
					if ( '' === $label || mb_strlen( $label, 'UTF-8' ) < 2 || mb_strlen( $label, 'UTF-8' ) > 90 ) {
						$label = ucfirst( explode( '.', $clean_host )[0] );
					}

					$norm_label = mb_strtolower( $label, 'UTF-8' );
					if ( isset( $existing_names[ $norm_label ] ) ) {
						continue;
					}
					if ( '' !== $q_low && false === mb_stripos( $label . ' ' . $clean_host, $q_low, 0, 'UTF-8' ) ) {
						continue;
					}

					$seen[ $clean_host ] = true;
					$found[]             = array(
						'name'    => sanitize_text_field( $label ),
						'website' => esc_url_raw( $raw_url ),
					);
				}
			}

			if ( count( $found ) >= 10 ) {
				break;
			}
		}

		return $found;
	}

	/**
	 * Research a single specific company (by name or website URL) using Gemini Pro + Google Search
	 *
	 * @param string $query
	 * @param array  $options
	 * @return array
	 */
	public static function research_single_company( $query, array $options = array() ) {
		$query = sanitize_text_field( trim( (string) $query ) );
		if ( empty( $query ) ) {
			return array(
				'success' => false,
				'error'   => 'Anna yrityksen nimi tai verkkosivun osoite.',
			);
		}

		$target_role = sanitize_key( (string) ( $options['target_role'] ?? 'auto' ) );
		$language    = sanitize_key( (string) ( $options['language'] ?? 'fi' ) );
		$categories  = Gemini_Avatar_Outreach_DB::sanitize_categories( $options['offer_categories'] ?? 'all' );

		$system_instruction = "Olet B2B-yritystutkija. Käytä OpenAI Web Search -verkkohakua tutkiaksesi annetun yrityksen julkiset tiedot. "
			. "Älä keksi sähköpostiosoitteita. Palauta AINOASTAAN validi JSON-objekti.";

		$prompt = "Tutki verkkohaulla (web_search) yritys: {$query}\n\n"
			. "Palauta tarkalleen tämä JSON-rakenne (kieli: {$language}):\n"
			. "{\n"
			. "  \"company_name\": \"Virallinen nimi\",\n"
			. "  \"website\": \"https://...\",\n"
			. "  \"industry\": \"Toimiala\",\n"
			. "  \"region\": \"Kaupunki / Maa\",\n"
			. "  \"company_description\": \"Kattava 2–4 virkkeen kuvaus yrityksestä\",\n"
			. "  \"what_they_sell\": \"Tarkka kuvaus tuotteista ja palveluista joita yritys myy\",\n"
			. "  \"info_email\": \"julkinen info@ tms. tai tyhjä\",\n"
			. "  \"ceo_name\": \"Toimitusjohtajan nimi tai tyhjä\",\n"
			. "  \"ceo_email\": \"Julkinen sähköposti tai tyhjä\",\n"
			. "  \"cto_name\": \"Teknologiajohtajan/IT-johtajan nimi tai tyhjä\",\n"
			. "  \"cto_email\": \"Julkinen sähköposti tai tyhjä\"\n"
			. "}";

		$res = self::call_openai( $prompt, $system_instruction, true, 0.2, 3000 );
		if ( empty( $res['success'] ) ) {
			return $res;
		}

		$comp = self::parse_or_repair_json(
			$res['text'],
			'{"company_name":"","website":"","industry":"","region":"","company_description":"","what_they_sell":"","info_email":"","ceo_name":"","ceo_email":"","cto_name":"","cto_email":""}'
		);
		if ( ! is_array( $comp ) || empty( $comp['company_name'] ) ) {
			return array(
				'success' => false,
				'error'   => 'Yrityksen tietojen analysointi epäonnistui. Yritä tarkentaa yrityksen nimeä tai verkkosivua.',
			);
		}

		$website    = esc_url_raw( trim( (string) ( $comp['website'] ?? '' ) ) );
		$info_email = self::clean_email_candidate( $comp['info_email'] ?? '' );
		$ceo_email  = self::clean_email_candidate( $comp['ceo_email'] ?? '' );
		$cto_email  = self::clean_email_candidate( $comp['cto_email'] ?? '' );
		$ceo_name   = sanitize_text_field( (string) ( $comp['ceo_name'] ?? '' ) );
		$cto_name   = sanitize_text_field( (string) ( $comp['cto_name'] ?? '' ) );

		if ( ! empty( $website ) ) {
			$scraped = self::scrape_website_contacts(
				$website,
				array(
					'info_email' => $info_email,
					'ceo_name'   => $ceo_name,
					'ceo_email'  => $ceo_email,
					'cto_name'   => $cto_name,
					'cto_email'  => $cto_email,
				)
			);
			if ( empty( $info_email ) && ! empty( $scraped['info_email'] ) ) {
				$info_email = $scraped['info_email'];
			}
			if ( empty( $ceo_name ) && ! empty( $scraped['ceo_name'] ) ) {
				$ceo_name = $scraped['ceo_name'];
			}
			if ( empty( $ceo_email ) && ! empty( $scraped['ceo_email'] ) ) {
				$ceo_email = $scraped['ceo_email'];
			}
			if ( empty( $cto_name ) && ! empty( $scraped['cto_name'] ) ) {
				$cto_name = $scraped['cto_name'];
			}
			if ( empty( $cto_email ) && ! empty( $scraped['cto_email'] ) ) {
				$cto_email = $scraped['cto_email'];
			}
		}

		$picked = self::pick_primary_recipient( $target_role, $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email );

		$record = Gemini_Avatar_Outreach_DB::create_offer(
			array(
				'company_name'        => $comp['company_name'],
				'industry'            => $comp['industry'] ?? '',
				'region'              => $comp['region'] ?? 'Suomi',
				'website'             => $website,
				'company_description' => $comp['company_description'] ?? '',
				'what_they_sell'      => $comp['what_they_sell'] ?? '',
				'recipient_role'      => $picked['role'],
				'recipient_name'      => $picked['name'],
				'recipient_email'     => $picked['email'],
				'info_email'          => $info_email,
				'ceo_name'            => $ceo_name,
				'ceo_email'           => $ceo_email,
				'cto_name'            => $cto_name,
				'cto_email'           => $cto_email,
				'offer_categories'    => $categories,
				'language'            => $language,
				'sources'             => $res['sources'] ?? array(),
				'status'              => 'new',
			)
		);

		if ( is_wp_error( $record ) ) {
			return array(
				'success' => false,
				'error'   => $record->get_error_message(),
			);
		}

		return array(
			'success' => true,
			'model'   => $res['model'] ?? '',
			'offer'   => $record,
		);
	}

	/**
	 * Enrich an existing saved company with info@, CEO (TJ), and CTO contacts
	 * using BOTH direct website contact/team page scraping AND focused OpenAI Web Search.
	 *
	 * @param int $offer_id
	 * @return array
	 */
	public static function enrich_offer_contacts( $offer_id ) {
		$offer = Gemini_Avatar_Outreach_DB::get_by_id( $offer_id );
		if ( ! $offer ) {
			return array(
				'success' => false,
				'error'   => 'Yritystä ei löytynyt.',
			);
		}

		$website    = trim( (string) ( $offer['website'] ?? '' ) );
		$info_email = self::clean_email_candidate( $offer['info_email'] ?? '' );
		$ceo_name   = sanitize_text_field( (string) ( $offer['ceo_name'] ?? '' ) );
		$ceo_email  = self::clean_email_candidate( $offer['ceo_email'] ?? '' );
		$cto_name   = sanitize_text_field( (string) ( $offer['cto_name'] ?? '' ) );
		$cto_email  = self::clean_email_candidate( $offer['cto_email'] ?? '' );

		// Step 1: Directly fetch company homepage + contact/team/leadership pages
		if ( ! empty( $website ) ) {
			$scraped = self::scrape_website_contacts(
				$website,
				array(
					'info_email' => $info_email,
					'ceo_name'   => $ceo_name,
					'ceo_email'  => $ceo_email,
					'cto_name'   => $cto_name,
					'cto_email'  => $cto_email,
				)
			);
			if ( empty( $info_email ) && ! empty( $scraped['info_email'] ) ) {
				$info_email = $scraped['info_email'];
			}
			if ( empty( $ceo_name ) && ! empty( $scraped['ceo_name'] ) ) {
				$ceo_name = $scraped['ceo_name'];
			}
			if ( empty( $ceo_email ) && ! empty( $scraped['ceo_email'] ) ) {
				$ceo_email = $scraped['ceo_email'];
			}
			if ( empty( $cto_name ) && ! empty( $scraped['cto_name'] ) ) {
				$cto_name = $scraped['cto_name'];
			}
			if ( empty( $cto_email ) && ! empty( $scraped['cto_email'] ) ) {
				$cto_email = $scraped['cto_email'];
			}
		}

		// Step 2: Focused single-company OpenAI Web Search specifically for contacts & leadership
		if ( empty( $info_email ) || empty( $ceo_name ) || empty( $ceo_email ) || empty( $cto_name ) ) {
			$sys = "Olet B2B-yhteystietotutkija. Etsi verkkohaulla (web_search) annetun yrityksen JULKINEN info-/myyntisähköposti sekä Toimitusjohtajan (TJ/CEO) ja Teknologiajohtajan (CTO/IT-johtaja) nimet ja julkiset sähköpostit. "
				. "Tarkista yrityksen omat yhteystiedot/tiimi-sivut sekä Finder.fi, Asiakastieto, Kauppalehti ja Fonecta. Palauta AINOASTAAN validi JSON-objekti.";

			$q = "Etsi julkiset yhteystiedot yritykselle:\n"
				. "- Yritys: {$offer['company_name']}\n"
				. "- Verkkosivu: {$website}\n"
				. "- Toimiala: {$offer['industry']}\n"
				. "- Alue: {$offer['region']}\n\n"
				. "Palauta JSON:\n"
				. "{\n"
				. "  \"website\": \"{$website}\",\n"
				. "  \"info_email\": \"julkinen info@/myynti@/asiakaspalvelu@ tai tyhjä\",\n"
				. "  \"ceo_name\": \"Toimitusjohtajan koko nimi tai tyhjä\",\n"
				. "  \"ceo_email\": \"Toimitusjohtajan julkinen sähköposti tai tyhjä\",\n"
				. "  \"cto_name\": \"Teknologiajohtajan / IT-johtajan koko nimi tai tyhjä\",\n"
				. "  \"cto_email\": \"Teknologiajohtajan julkinen sähköposti tai tyhjä\"\n"
				. "}";

			$res = self::call_openai( $q, $sys, true, 0.1, 2000 );
			if ( ! empty( $res['success'] ) ) {
				$parsed = self::parse_or_repair_json(
					$res['text'],
					'{"website":"","info_email":"","ceo_name":"","ceo_email":"","cto_name":"","cto_email":""}'
				);
				if ( is_array( $parsed ) ) {
					if ( empty( $website ) && ! empty( $parsed['website'] ) ) {
						$website = esc_url_raw( $parsed['website'] );
					}
					if ( empty( $info_email ) ) {
						$info_email = self::clean_email_candidate( $parsed['info_email'] ?? '' );
					}
					if ( empty( $ceo_name ) && ! empty( $parsed['ceo_name'] ) ) {
						$ceo_name = sanitize_text_field( (string) $parsed['ceo_name'] );
					}
					if ( empty( $ceo_email ) ) {
						$ceo_email = self::clean_email_candidate( $parsed['ceo_email'] ?? '' );
					}
					if ( empty( $cto_name ) && ! empty( $parsed['cto_name'] ) ) {
						$cto_name = sanitize_text_field( (string) $parsed['cto_name'] );
					}
					if ( empty( $cto_email ) ) {
						$cto_email = self::clean_email_candidate( $parsed['cto_email'] ?? '' );
					}

					// If OpenAI just gave us the CEO/CTO name or website, re-run quick website match to link personal emails
					if ( ! empty( $website ) && ( empty( $info_email ) || ( ! empty( $ceo_name ) && empty( $ceo_email ) ) || ( ! empty( $cto_name ) && empty( $cto_email ) ) ) ) {
						$scraped2 = self::scrape_website_contacts(
							$website,
							array(
								'info_email' => $info_email,
								'ceo_name'   => $ceo_name,
								'ceo_email'  => $ceo_email,
								'cto_name'   => $cto_name,
								'cto_email'  => $cto_email,
							)
						);
						if ( empty( $info_email ) && ! empty( $scraped2['info_email'] ) ) {
							$info_email = $scraped2['info_email'];
						}
						if ( empty( $ceo_email ) && ! empty( $scraped2['ceo_email'] ) ) {
							$ceo_email = $scraped2['ceo_email'];
						}
						if ( empty( $cto_email ) && ! empty( $scraped2['cto_email'] ) ) {
							$cto_email = $scraped2['cto_email'];
						}
					}
				}
			}
		}

		// Update primary recipient if currently missing email
		$recipient_role  = $offer['recipient_role'] ?? 'info';
		$recipient_name  = $offer['recipient_name'] ?? '';
		$recipient_email = self::clean_email_candidate( $offer['recipient_email'] ?? '' );

		if ( empty( $recipient_email ) ) {
			$picked          = self::pick_primary_recipient( 'auto', $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email );
			$recipient_role  = $picked['role'];
			$recipient_name  = $picked['name'];
			$recipient_email = $picked['email'];
		}

		$updated = Gemini_Avatar_Outreach_DB::update_offer(
			$offer_id,
			array(
				'website'         => $website,
				'info_email'      => $info_email,
				'ceo_name'        => $ceo_name,
				'ceo_email'       => $ceo_email,
				'cto_name'        => $cto_name,
				'cto_email'       => $cto_email,
				'recipient_role'  => $recipient_role,
				'recipient_name'  => $recipient_name,
				'recipient_email' => $recipient_email,
			)
		);

		if ( is_wp_error( $updated ) ) {
			return array(
				'success' => false,
				'error'   => $updated->get_error_message(),
			);
		}

		$found_parts = array();
		if ( ! empty( $info_email ) ) {
			$found_parts[] = 'Info: ' . $info_email;
		}
		if ( ! empty( $ceo_name ) || ! empty( $ceo_email ) ) {
			$found_parts[] = 'TJ: ' . trim( $ceo_name . ' ' . $ceo_email );
		}
		if ( ! empty( $cto_name ) || ! empty( $cto_email ) ) {
			$found_parts[] = 'CTO: ' . trim( $cto_name . ' ' . $cto_email );
		}

		$msg = ! empty( $found_parts )
			? 'Yhteystiedot päivitetty (' . implode( ' | ', $found_parts ) . ')'
			: 'Julkisia sähköposteja ei löytynyt automaattisesti – voit syöttää sähköpostin käsin Muokkaa-ikkunassa.';

		return array(
			'success' => true,
			'message' => $msg,
			'offer'   => $updated,
		);
	}

	/**
	 * Fetch company homepage + contact/team/leadership subpages directly to extract
	 * real public info@ emails (including Cloudflare-obfuscated emails) and CEO/CTO contacts.
	 *
	 * @param string $website_url
	 * @param array  $existing
	 * @return array
	 */
	public static function scrape_website_contacts( $website_url, array $existing = array() ) {
		$result = array(
			'info_email' => self::clean_email_candidate( $existing['info_email'] ?? '' ),
			'ceo_name'   => sanitize_text_field( (string) ( $existing['ceo_name'] ?? '' ) ),
			'ceo_email'  => self::clean_email_candidate( $existing['ceo_email'] ?? '' ),
			'cto_name'   => sanitize_text_field( (string) ( $existing['cto_name'] ?? '' ) ),
			'cto_email'  => self::clean_email_candidate( $existing['cto_email'] ?? '' ),
		);

		$website_url = trim( (string) $website_url );
		if ( empty( $website_url ) ) {
			return $result;
		}
		if ( ! preg_match( '#^https?://#i', $website_url ) ) {
			$website_url = 'https://' . $website_url;
		}

		$parsed = wp_parse_url( $website_url );
		if ( empty( $parsed['host'] ) ) {
			return $result;
		}

		$scheme = ! empty( $parsed['scheme'] ) ? $parsed['scheme'] : 'https';
		$host   = strtolower( $parsed['host'] );
		$domain = preg_replace( '/^www\./i', '', $host );
		$origin = $scheme . '://' . $host;

		$pages_to_fetch = array( $website_url );
		$fetched_html   = array();

		// 1. Fetch homepage
		$home_html = self::fetch_public_html( $website_url );
		if ( ! empty( $home_html ) ) {
			$fetched_html[] = $home_html;

			// Discover internal contact / team / leadership links from homepage
			$contact_links = self::discover_contact_links( $home_html, $origin, $domain );
			foreach ( array_slice( $contact_links, 0, 3 ) as $link ) {
				if ( ! in_array( $link, $pages_to_fetch, true ) ) {
					$pages_to_fetch[] = $link;
				}
			}
		}

		// If homepage didn't yield contact links, try common Finnish & English paths
		if ( count( $pages_to_fetch ) <= 1 ) {
			$pages_to_fetch[] = $origin . '/yhteystiedot';
			$pages_to_fetch[] = $origin . '/contact';
		}

		// 2. Fetch discovered subpages (skip index 0 already fetched)
		for ( $i = 1; $i < count( $pages_to_fetch ) && $i <= 3; $i++ ) {
			$sub_html = self::fetch_public_html( $pages_to_fetch[ $i ] );
			if ( ! empty( $sub_html ) ) {
				$fetched_html[] = $sub_html;
			}
		}

		if ( empty( $fetched_html ) ) {
			return $result;
		}

		$all_emails = array();
		$all_lines  = array();

		foreach ( $fetched_html as $html ) {
			$decoded_html = self::decode_obfuscated_emails_in_html( $html );

			// Collect mailto: and plain emails
			if ( preg_match_all( '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,12}/', $decoded_html, $m ) ) {
				foreach ( $m[0] as $cand ) {
					$clean = self::clean_email_candidate( $cand );
					if ( ! empty( $clean ) && ! self::is_junk_scraped_email( $clean ) ) {
						$all_emails[ strtolower( $clean ) ] = strtolower( $clean );
					}
				}
			}

			// Extract readable lines for CEO / CTO title proximity matching
			$text_html = preg_replace( '#<(script|style|noscript|svg)[^>]*>.*?</\1>#is', ' ', $decoded_html );
			$text_html = preg_replace( '#<(br|p|div|li|tr|h1|h2|h3|h4|h5|section|article)[^>]*>#i', "\n", $text_html );
			$plain     = html_entity_decode( wp_strip_all_tags( $text_html ), ENT_QUOTES, 'UTF-8' );
			foreach ( preg_split( '/\r?\n/', $plain ) as $line ) {
				$line = trim( preg_replace( '/\s+/', ' ', $line ) );
				if ( mb_strlen( $line, 'UTF-8' ) >= 3 && mb_strlen( $line, 'UTF-8' ) <= 220 ) {
					$all_lines[] = $line;
				}
			}
		}

		$email_list = array_values( $all_emails );

		// 3. Pick best info / general email
		if ( empty( $result['info_email'] ) && ! empty( $email_list ) ) {
			$result['info_email'] = self::pick_best_general_email( $email_list, $domain );
		}

		// 4. Scan text blocks for Toimitusjohtaja (CEO) and Teknologiajohtaja (CTO)
		$ceo_found = self::extract_role_from_lines(
			$all_lines,
			'/\b(toimitusjohtaja|managing director|chief executive officer|ceo)\b/iu'
		);
		if ( empty( $result['ceo_name'] ) && ! empty( $ceo_found['name'] ) ) {
			$result['ceo_name'] = $ceo_found['name'];
		}
		if ( empty( $result['ceo_email'] ) && ! empty( $ceo_found['email'] ) ) {
			$result['ceo_email'] = $ceo_found['email'];
		}

		$cto_found = self::extract_role_from_lines(
			$all_lines,
			'/\b(teknologiajohtaja|chief technology officer|cto|it-johtaja|tietohallintojohtaja|kehitysjohtaja|head of technology)\b/iu'
		);
		if ( empty( $result['cto_name'] ) && ! empty( $cto_found['name'] ) ) {
			$result['cto_name'] = $cto_found['name'];
		}
		if ( empty( $result['cto_email'] ) && ! empty( $cto_found['email'] ) ) {
			$result['cto_email'] = $cto_found['email'];
		}

		// 5. Match known CEO/CTO names against extracted company emails (e.g. "Matti Meikäläinen" -> "matti.meikalainen@company.fi")
		if ( ! empty( $result['ceo_name'] ) && empty( $result['ceo_email'] ) && ! empty( $email_list ) ) {
			$matched = self::match_email_to_person_name( $result['ceo_name'], $email_list, $domain );
			if ( ! empty( $matched ) ) {
				$result['ceo_email'] = $matched;
			}
		}
		if ( ! empty( $result['cto_name'] ) && empty( $result['cto_email'] ) && ! empty( $email_list ) ) {
			$matched = self::match_email_to_person_name( $result['cto_name'], $email_list, $domain );
			if ( ! empty( $matched ) ) {
				$result['cto_email'] = $matched;
			}
		}

		return $result;
	}

	/**
	 * Fetch a public webpage safely with short timeout
	 *
	 * @param string $url
	 * @return string
	 */
	private static function fetch_public_html( $url ) {
		$resp = wp_remote_get(
			$url,
			array(
				'timeout'     => 7,
				'redirection' => 3,
				'sslverify'   => false,
				'headers'     => array(
					'User-Agent'      => 'Mozilla/5.0 (compatible; i4wareB2BResearch/1.0; +https://www.i4ware.fi)',
					'Accept'          => 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
					'Accept-Language' => 'fi-FI,fi;q=0.9,en;q=0.8',
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return '';
		}
		$code = wp_remote_retrieve_response_code( $resp );
		if ( $code < 200 || $code >= 400 ) {
			return '';
		}
		$body = wp_remote_retrieve_body( $resp );
		return is_string( $body ) ? substr( $body, 0, 450000 ) : '';
	}

	/**
	 * Discover contact / team / leadership internal links from homepage HTML
	 *
	 * @param string $html
	 * @param string $origin
	 * @param string $domain
	 * @return array
	 */
	private static function discover_contact_links( $html, $origin, $domain ) {
		$scored = array();
		if ( preg_match_all( '/<a[^>]+href=["\']([^"\'#]+)["\'][^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				$href = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
				$text = strtolower( wp_strip_all_tags( $m[2] ) );
				if ( empty( $href ) || 0 === stripos( $href, 'mailto:' ) || 0 === stripos( $href, 'tel:' ) || 0 === stripos( $href, 'javascript:' ) ) {
					continue;
				}
				if ( 0 === strpos( $href, '//' ) ) {
					$href = 'https:' . $href;
				} elseif ( 0 === strpos( $href, '/' ) ) {
					$href = rtrim( $origin, '/' ) . $href;
				} elseif ( ! preg_match( '#^https?://#i', $href ) ) {
					$href = rtrim( $origin, '/' ) . '/' . ltrim( $href, '/' );
				}

				$p = wp_parse_url( $href );
				if ( empty( $p['host'] ) || false === stripos( $p['host'], $domain ) ) {
					continue;
				}

				$combined = strtolower( ( $p['path'] ?? '' ) . ' ' . $text );
				$score    = 0;
				if ( preg_match( '/(yhteystiedot|ota-yhteytta|yhteys|contact)/i', $combined ) ) {
					$score += 10;
				}
				if ( preg_match( '/(tiimi|henkilosto|henkilöstö|johto|johtoryhma|team|leadership|management|people)/i', $combined ) ) {
					$score += 9;
				}
				if ( preg_match( '/(yritys|meista|meistä|about|company)/i', $combined ) ) {
					$score += 4;
				}

				if ( $score > 0 ) {
					$clean_url            = strtok( $href, '?' );
					$scored[ $clean_url ] = max( $scored[ $clean_url ] ?? 0, $score );
				}
			}
		}

		arsort( $scored );
		return array_keys( $scored );
	}

	/**
	 * Decode HTML entities, Cloudflare data-cfemail hex, and [at]/(at) email obfuscations
	 *
	 * @param string $html
	 * @return string
	 */
	private static function decode_obfuscated_emails_in_html( $html ) {
		// Decode Cloudflare Email Protection (<span data-cfemail="...">)
		$html = preg_replace_callback(
			'/data-cfemail=["\']([0-9a-fA-F]{4,})["\']/',
			function ( $m ) {
				$hex     = $m[1];
				$key     = hexdec( substr( $hex, 0, 2 ) );
				$decoded = '';
				$len     = strlen( $hex );
				for ( $i = 2; $i < $len; $i += 2 ) {
					$decoded .= chr( hexdec( substr( $hex, $i, 2 ) ) ^ $key );
				}
				return 'data-cfemail-decoded="' . $decoded . '" ' . $decoded . ' ';
			},
			$html
		);

		$html = html_entity_decode( $html, ENT_QUOTES, 'UTF-8' );
		$html = preg_replace( '/\s*(?:\[at\]|\(at\)|\{at\})\s*/i', '@', $html );
		$html = preg_replace( '/\s*(?:\[dot\]|\(dot\))\s*/i', '.', $html );

		return $html;
	}

	/**
	 * Filter out non-business/asset/tracker emails
	 *
	 * @param string $email
	 * @return bool
	 */
	private static function is_junk_scraped_email( $email ) {
		$lower = strtolower( $email );
		$bad   = array(
			'sentry.io',
			'wixpress.com',
			'example.com',
			'esimerkki.fi',
			'yourdomain',
			'domain.com',
			'wordpress.org',
			'w3.org',
			'schema.org',
			'googleusercontent',
			'noreply@',
			'no-reply@',
			'donotreply@',
			'privacy@',
			'tietosuoja@',
			'gdpr@',
			'dpo@',
			'abuse@',
			'postmaster@',
		);
		foreach ( $bad as $b ) {
			if ( false !== strpos( $lower, $b ) ) {
				return true;
			}
		}
		if ( preg_match( '/\.(png|jpg|jpeg|gif|svg|webp|css|js)$/i', $lower ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Pick best general/info email from a list of emails found on the site
	 *
	 * @param array  $emails
	 * @param string $domain
	 * @return string
	 */
	private static function pick_best_general_email( array $emails, $domain ) {
		$preferred_prefixes = array(
			'info@',
			'asiakaspalvelu@',
			'myynti@',
			'contact@',
			'hello@',
			'toimisto@',
			'office@',
			'sales@',
			'yritys@',
			'yhteys@',
			'support@',
		);

		// 1. Preferred prefix on matching domain
		foreach ( $preferred_prefixes as $prefix ) {
			foreach ( $emails as $e ) {
				if ( 0 === strpos( $e, $prefix ) && false !== stripos( $e, '@' . $domain ) ) {
					return $e;
				}
			}
		}

		// 2. Preferred prefix on any domain (e.g. parent brand domain)
		foreach ( $preferred_prefixes as $prefix ) {
			foreach ( $emails as $e ) {
				if ( 0 === strpos( $e, $prefix ) ) {
					return $e;
				}
			}
		}

		// 3. Any email matching company domain
		foreach ( $emails as $e ) {
			if ( false !== stripos( $e, '@' . $domain ) ) {
				return $e;
			}
		}

		return $emails[0] ?? '';
	}

	/**
	 * Extract executive name & email near a role keyword (Toimitusjohtaja / CTO) in page text lines
	 *
	 * @param array  $lines
	 * @param string $role_regex
	 * @return array
	 */
	private static function extract_role_from_lines( array $lines, $role_regex ) {
		$found = array( 'name' => '', 'email' => '' );
		$total = count( $lines );

		for ( $i = 0; $i < $total; $i++ ) {
			if ( ! preg_match( $role_regex, $lines[ $i ] ) ) {
				continue;
			}

			// Inspect window: 2 lines before through 3 lines after the role title
			$window_start = max( 0, $i - 2 );
			$window_end   = min( $total - 1, $i + 3 );

			for ( $j = $window_start; $j <= $window_end; $j++ ) {
				$line = $lines[ $j ];

				if ( empty( $found['email'] ) && preg_match( '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,12}/', $line, $em ) ) {
					$clean_em = self::clean_email_candidate( $em[0] );
					if ( ! empty( $clean_em ) && ! self::is_junk_scraped_email( $clean_em ) ) {
						$found['email'] = strtolower( $clean_em );
					}
				}

				if ( empty( $found['name'] ) ) {
					// Look for a clean Finnish/International person name (2-3 capitalized words, no @ or digits)
					$stripped = trim( preg_replace( $role_regex, '', $line ) );
					$stripped = trim( preg_replace( '/[|•:,–—\-]+/', ' ', $stripped ) );
					if ( preg_match( '/^([A-ZÅÄÖ][a-zåäöéü\-]{1,22}\s+[A-ZÅÄÖ][a-zåäöéü\-]{1,28}(?:\s+[A-ZÅÄÖ][a-zåäöéü\-]{1,22})?)$/u', $stripped, $nm ) ) {
						$cand_name = trim( $nm[1] );
						if ( ! preg_match( '/\b(Oy|Ab|Ltd|Inc|Suomi|Finland|Yhteystiedot|Contact|Johto|Tiimi|Hallitus|Palvelut)\b/i', $cand_name ) ) {
							$found['name'] = $cand_name;
						}
					}
				}
			}

			if ( ! empty( $found['name'] ) || ! empty( $found['email'] ) ) {
				break;
			}
		}

		return $found;
	}

	/**
	 * Match a person's name (e.g. "Matti Meikäläinen") to a discovered email (e.g. "matti.meikalainen@company.fi")
	 *
	 * @param string $person_name
	 * @param array  $emails
	 * @param string $domain
	 * @return string
	 */
	private static function match_email_to_person_name( $person_name, array $emails, $domain ) {
		$norm = strtolower( remove_accents( trim( (string) $person_name ) ) );
		$parts = preg_split( '/\s+/', preg_replace( '/[^a-z\s-]/', '', $norm ) );
		$parts = array_values( array_filter( $parts ) );
		if ( count( $parts ) < 2 ) {
			return '';
		}
		$first = $parts[0];
		$last  = $parts[ count( $parts ) - 1 ];

		foreach ( $emails as $email ) {
			$local = strtolower( strstr( $email, '@', true ) );
			if ( empty( $local ) ) {
				continue;
			}
			// Match firstname.lastname, f.lastname, or lastname in local part on company domain
			if ( ( false !== strpos( $local, $last ) && ( false !== strpos( $local, $first ) || 0 === strpos( $local, $first[0] ) ) )
				|| ( false !== strpos( $local, $last ) && false !== stripos( $email, '@' . $domain ) )
			) {
				return $email;
			}
		}
		return '';
	}

	/**
	 * Generate tailored marketing email + personalized AI Avatar Assistant offer for a saved company
	 *
	 * @param int $offer_id
	 * @return array
	 */
	public static function generate_tailored_offer( $offer_id ) {
		$offer = Gemini_Avatar_Outreach_DB::get_by_id( $offer_id );
		if ( ! $offer ) {
			return array(
				'success' => false,
				'error'   => 'Yritystä / tarjousta ei löytynyt.',
			);
		}

		$lang       = ! empty( $offer['language'] ) ? $offer['language'] : 'fi';
		$offer_url  = $offer['offer_url'];
		$categories = $offer['categories_list'];
		if ( empty( $categories ) ) {
			$categories = array( 'tuotteet', 'palvelut', 'pelit', 'lahjoitus', 'affiliate' );
		}

		// Build i4ware offering catalog text for the selected pillars
		$catalog_parts = array();
		if ( in_array( 'tuotteet', $categories, true ) ) {
			$catalog_parts[] = Gemini_Avatar_Settings::get( 'outreach_catalog_tuotteet', '' );
		}
		if ( in_array( 'palvelut', $categories, true ) ) {
			$catalog_parts[] = Gemini_Avatar_Settings::get( 'outreach_catalog_palvelut', '' );
		}
		if ( in_array( 'pelit', $categories, true ) ) {
			$catalog_parts[] = Gemini_Avatar_Settings::get( 'outreach_catalog_pelit', '' );
		}
		if ( in_array( 'lahjoitus', $categories, true ) ) {
			$catalog_parts[] = Gemini_Avatar_Settings::get( 'outreach_catalog_lahjoitus', '' );
		}
		if ( in_array( 'affiliate', $categories, true ) ) {
			$catalog_parts[] = Gemini_Avatar_Settings::get_affiliate_catalog_text( $lang );
		}
		$catalog_parts[] = Gemini_Avatar_Settings::get_partnerships_and_customers_text( $lang );
		$catalog_text = implode( "\n\n", array_filter( $catalog_parts ) );

		$role_label = self::get_role_label( $offer['recipient_role'], $lang );
		$sender_name = Gemini_Avatar_Settings::get( 'outreach_sender_name', 'Matti Kiviharju / i4ware Software' );

		$lang_instruction = 'Kirjoita kaikki tuotettavat tekstit sujuvalle, vakuuttavalle ja luontevalle SUOMEN kielelle.';
		if ( 'en' === $lang ) {
			$lang_instruction = 'Write all generated texts in natural, persuasive, executive-level ENGLISH.';
		} elseif ( 'ar' === $lang ) {
			$lang_instruction = 'اكتب جميع النصوص المولّدة باللغة العربية الفصحى الحديثة بأسلوب مهني ومقنع.';
		}

		$system_instruction = "Olet i4ware Softwaren huipputason B2B-myyntistrategi ja copywriter. "
			. "Tehtäväsi on räätälöidä yksilöllinen markkinointisähköposti SEKÄ henkilökohtainen tekoälyavustajan (Gemini Avatar Assistant) tarjousprofiili annetun yrityksen kuvauksen ja sen myymien tuotteiden/palveluiden perusteella.\n"
			. "{$lang_instruction}\n"
			. "TÄRKEÄT SÄÄNNÖT:\n"
			. "1. Viestin TÄYTYY perustua konkreettisesti siihen, mitä kohdeyritys tekee ja myy – ei geneeristä massamainontaa.\n"
			. "2. Mukauta sävy vastaanottajan roolin mukaan:\n"
			. "   - Toimitusjohtaja (CEO): liiketoimintahyöty, kasvu, näkyvyys, ROI, strateginen kumppanuus ja tukimahdollisuudet.\n"
			. "   - Teknologiajohtaja (CTO): arkkitehtuuri, integraatiot, Jira/Atlassian, low-code SDK, tekoäly, web-hotelli/tietoturva, peliteknologia.\n"
			. "   - Info-sähköposti (info): selkeä, ystävällinen ja helposti oikealle päättäjälle edelleen välitettävä esittely.\n"
			. "3. Esittele räätälöidysti sopivimmat kohteet valituista i4ware-kategorioista (Tuotteet, Palvelut, Pelit, Lahjoitus / Tukimaksut, Affiliate-kumppanit) ja mainitse, että vastaanottajalle on avattu oma henkilökohtainen AI-avustaja hash-osoitteessa: {$offer_url}\n"
			. "4. Sähköpostin tulee sisältää TARKKA linkki: {$offer_url} sekä maininta asiakkaistamme (https://www.i4ware.fi/yritys/asiakkaat/) ja kumppaneistamme (https://www.i4ware.fi/yritys/kumppanuudet/).\n"
			. "5. Käytä toimintopainikkeissa (ai_buttons) AINOASTAAN sallittuja oikeita linkkejä (https://www.i4ware.fi/..., https://marketplace.atlassian.com/apps/..., tarjontalistassa olevat viralliset affiliate-kumppanilinkit, #paypal-advertising tai #donate-button).\n"
			. "6. Palauta vastaus AINOASTAAN validina JSON-objektina.";

		$prompt = "KOHDEYRITYKSEN TIEDOT:\n"
			. "- Yrityksen nimi: {$offer['company_name']}\n"
			. "- Toimiala: {$offer['industry']}\n"
			. "- Alue: {$offer['region']}\n"
			. "- Verkkosivu: {$offer['website']}\n"
			. "- Yrityksen kuvaus: {$offer['company_description']}\n"
			. "- Mitä yritys myy / tarjoaa: {$offer['what_they_sell']}\n"
			. "- Vastaanottajan rooli: {$role_label}\n"
			. "- Vastaanottajan nimi: " . ( ! empty( $offer['recipient_name'] ) ? $offer['recipient_name'] : '(ei määritelty)' ) . "\n"
			. "- Valitut i4ware-tarjouskategoriat: " . implode( ', ', $categories ) . "\n"
			. "- Henkilökohtainen hash-linkki AI-avustajalle: {$offer_url}\n"
			. "- Lähettäjä: {$sender_name} (i4ware Software, https://www.i4ware.fi, info@i4ware.fi, +358 40 820 0691)\n\n"
			. "I4WARE SOFTWAREN TARJONTA (KÄYTÄ NÄITÄ FAKTATIEDOINA):\n"
			. $catalog_text . "\n\n"
			. "PALAUTA TARKALLEEN SEURAAVA JSON-OBJEKTI:\n"
			. "{\n"
			. "  \"email_subject\": \"Kohdennettu, kiinnostava otsikko (max 90 merkkiä)\",\n"
			. "  \"email_body\": \"Räätälöity sähköpostiviesti selkeinä kappaleina (plain text rivinvaihdoilla). Mainitse konkreettisesti mitä yritys myy, miten i4ware Softwaren Tuotteet, Palvelut, Pelit, Affiliate-kumppanityökalut ja Lahjoitus/Tukimaksut sopivat heille, ja kutsu avaamaan heidän oma AI-avustajansa linkistä {$offer_url}. Lopeta ystävälliseen allekirjoitukseen ({$sender_name}).\",\n"
			. "  \"ai_greeting\": \"Henkilökohtainen, lämmin ja puheystävällinen tervetuloviesti (2–4 virkettä), jonka Gemini Avatar Assistant sanoo heti, kun {$offer['company_name']} avaa hash-linkin. Mainitse yrityksen nimi ja se mitä he myyvät, sekä kerro että avustaja esittelee heille räätälöidyt Tuotteet, Palvelut, Pelit, Affiliate-kumppanit ja Lahjoitus-/Tukimaksuvaihtoehdot.\",\n"
			. "  \"ai_offer_pitch\": \"Yksityiskohtainen taustaohje AI-avustajalle (5–10 virkettä): miten i4waren Tuotteet, Palvelut, Pelit, toimialaan parhaiten sopivat Affiliate-kumppanit (esim. CRM, ERP, AI, HR, SEO, viestintä) sekä Lahjoitus/Tukimaksut (Stripe, Google Pay, PayPal) yhdistyvät suoraan yrityksen {$offer['company_name']} liiketoimintaan ja myymiin tuotteisiin/palveluihin, sekä suositellut konkreettiset seuraavat askeleet.\",\n"
			. "  \"ai_starters\": [\n"
			. "    \"Räätälöity aloituskysymys 1 (Tuotteet & heidän liiketoimintansa)\",\n"
			. "    \"Räätälöity aloituskysymys 2 (Palvelut / kehitys / web-hotelli)\",\n"
			. "    \"Räätälöity aloituskysymys 3 (Toimialalle sopivimmat Affiliate-kumppanityökalut tai Pelit)\",\n"
			. "    \"Räätälöity aloituskysymys 4 (Lahjoitus, tukimaksut ja kumppanuus Stripe/Google Pay/PayPal)\"\n"
			. "  ],\n"
			. "  \"ai_buttons\": [\n"
			. "    {\"label\": \"Katso tuotteet\", \"target\": \"https://www.i4ware.fi/tuotteet/\", \"type\": \"link\"},\n"
			. "    {\"label\": \"Tutustu palveluihin\", \"target\": \"https://www.i4ware.fi/palvelut/\", \"type\": \"link\"},\n"
			. "    {\"label\": \"Tue & Mainospaikat (Stripe/GPay/PayPal)\", \"target\": \"#paypal-advertising\", \"type\": \"modal\"}\n"
			. "  ]\n"
			. "}";

		$res = self::call_openai( $prompt, $system_instruction, false, 0.45, 4096 );
		if ( empty( $res['success'] ) ) {
			return $res;
		}

		$data = self::parse_or_repair_json(
			$res['text'],
			'{"email_subject":"","email_body":"","ai_greeting":"","ai_offer_pitch":"","ai_starters":[""],"ai_buttons":[{"label":"","target":"","type":"link"}]}'
		);
		if ( ! is_array( $data ) || empty( $data['email_subject'] ) || empty( $data['email_body'] ) ) {
			return array(
				'success' => false,
				'error'   => 'Räätälöidyn tarjousviestin jäsentäminen epäonnistui. Yritä uudelleen.',
				'raw'     => $res['text'],
			);
		}

		$email_body = trim( (string) $data['email_body'] );
		// Guarantee the personalized hash URL is included in the email body
		if ( false === strpos( $email_body, $offer['offer_hash'] ) ) {
			$cta_line = ( 'en' === $lang )
				? "\n\nExplore your personalized offer with our AI Assistant here:\n{$offer_url}"
				: ( ( 'ar' === $lang )
					? "\n\nتحدث مع المساعد الذكي المخصص لشركتكم حول هذا العرض عبر الرابط:\n{$offer_url}"
					: "\n\nTutustu juuri teille räätälöityyn tarjoukseen ja keskustele AI-avustajamme kanssa täällä:\n{$offer_url}" );
			$email_body .= $cta_line;
		}

		// Sanitize starters
		$starters = array();
		if ( ! empty( $data['ai_starters'] ) && is_array( $data['ai_starters'] ) ) {
			foreach ( $data['ai_starters'] as $s ) {
				$clean_s = sanitize_text_field( (string) $s );
				if ( ! empty( $clean_s ) ) {
					$starters[] = $clean_s;
				}
			}
		}
		$starters = array_slice( $starters, 0, 4 );

		// Sanitize and whitelist action buttons
		$buttons = self::sanitize_offer_buttons( $data['ai_buttons'] ?? array(), $lang );

		$updated = Gemini_Avatar_Outreach_DB::update_offer(
			$offer_id,
			array(
				'email_subject'  => $data['email_subject'],
				'email_body'     => $email_body,
				'ai_greeting'    => $data['ai_greeting'] ?? '',
				'ai_offer_pitch' => $data['ai_offer_pitch'] ?? '',
				'ai_starters'    => $starters,
				'ai_buttons'     => $buttons,
				'status'         => ( in_array( $offer['status'], array( 'sent', 'clicked' ), true ) ) ? $offer['status'] : 'ready',
				'last_error'     => '',
			)
		);

		if ( is_wp_error( $updated ) ) {
			return array(
				'success' => false,
				'error'   => $updated->get_error_message(),
			);
		}

		return array(
			'success' => true,
			'model'   => $res['model'] ?? '',
			'offer'   => $updated,
		);
	}

	/**
	 * Send the tailored marketing email via wp_mail (uses VPS SMTP TLS if configured)
	 *
	 * @param int $offer_id
	 * @return array
	 */
	public static function send_offer_email( $offer_id ) {
		$offer = Gemini_Avatar_Outreach_DB::get_by_id( $offer_id );
		if ( ! $offer ) {
			return array(
				'success' => false,
				'error'   => 'Tarjousta ei löytynyt.',
			);
		}

		$to = sanitize_email( $offer['recipient_email'] ?? '' );
		if ( empty( $to ) || ! is_email( $to ) ) {
			return array(
				'success' => false,
				'error'   => 'Vastaanottajan sähköpostiosoite puuttuu tai on virheellinen. Muokkaa sähköpostiosoitetta ennen lähetystä.',
			);
		}

		$subject = trim( (string) ( $offer['email_subject'] ?? '' ) );
		$body    = trim( (string) ( $offer['email_body'] ?? '' ) );

		if ( empty( $subject ) || empty( $body ) ) {
			return array(
				'success' => false,
				'error'   => 'Luo ensin räätälöity markkinointiviesti ennen sähköpostin lähettämistä.',
			);
		}

		$sender_name  = sanitize_text_field( Gemini_Avatar_Settings::get( 'outreach_sender_name', 'Matti Kiviharju / i4ware Software' ) );
		$sender_email = sanitize_email( Gemini_Avatar_Settings::get( 'outreach_sender_email', 'info@i4ware.fi' ) );
		$reply_to     = sanitize_email( Gemini_Avatar_Settings::get( 'outreach_reply_to', 'info@i4ware.fi' ) );

		if ( empty( $sender_email ) || ! is_email( $sender_email ) ) {
			$sender_email = get_option( 'admin_email', 'info@i4ware.fi' );
		}
		if ( empty( $reply_to ) || ! is_email( $reply_to ) ) {
			$reply_to = $sender_email;
		}

		$html_body = self::build_html_email( $offer, $body );

		$dispatch = self::dispatch_html_email( $to, $subject, $html_body, $sender_name, $sender_email, $reply_to );

		if ( ! empty( $dispatch['sent'] ) ) {
			$updated = Gemini_Avatar_Outreach_DB::update_offer(
				$offer_id,
				array(
					'status'     => 'sent',
					'sent_at'    => current_time( 'mysql' ),
					'last_error' => '',
				)
			);

			return array(
				'success' => true,
				'message' => sprintf( 'Markkinointiviesti lähetetty osoitteeseen %1$s (%2$s)!', $to, $dispatch['transport'] ),
				'offer'   => $updated,
			);
		}

		$err = $dispatch['error'];
		Gemini_Avatar_Outreach_DB::update_offer(
			$offer_id,
			array(
				'status'     => 'failed',
				'last_error' => $err,
			)
		);

		return array(
			'success' => false,
			'error'   => $err,
		);
	}

	/**
	 * Send a live SMTP test email from the B2B settings page.
	 *
	 * @param string $recipient_email
	 * @param array  $form_overrides Optional unsaved form values to test immediately.
	 * @return array
	 */
	public static function send_test_smtp_email( $recipient_email, array $form_overrides = array() ) {
		$to = sanitize_email( $recipient_email );
		if ( empty( $to ) || ! is_email( $to ) ) {
			return array(
				'success' => false,
				'error'   => 'Anna kelvollinen vastaanottajan sähköpostiosoite testiviestille.',
			);
		}

		$smtp = Gemini_Avatar_Settings::get_outreach_smtp_config();

		if ( array_key_exists( 'enabled', $form_overrides ) ) {
			$smtp['enabled'] = ! empty( $form_overrides['enabled'] );
		}
		if ( isset( $form_overrides['host'] ) && '' !== trim( (string) $form_overrides['host'] ) ) {
			$smtp['host'] = sanitize_text_field( trim( (string) $form_overrides['host'] ) );
		}
		if ( isset( $form_overrides['port'] ) && (int) $form_overrides['port'] > 0 ) {
			$smtp['port'] = max( 1, min( 65535, (int) $form_overrides['port'] ) );
		}
		if ( isset( $form_overrides['encryption'] ) ) {
			$enc = strtolower( sanitize_key( (string) $form_overrides['encryption'] ) );
			if ( in_array( $enc, array( 'tls', 'ssl', 'none' ), true ) ) {
				$smtp['encryption'] = $enc;
			}
		}
		if ( array_key_exists( 'auth', $form_overrides ) ) {
			$smtp['auth'] = ! empty( $form_overrides['auth'] );
		}
		if ( isset( $form_overrides['username'] ) && '' !== trim( (string) $form_overrides['username'] ) ) {
			$smtp['username'] = sanitize_text_field( trim( (string) $form_overrides['username'] ) );
		}
		if ( isset( $form_overrides['password'] ) && '' !== (string) $form_overrides['password'] ) {
			$smtp['password'] = (string) $form_overrides['password'];
		}
		if ( array_key_exists( 'allow_self_signed', $form_overrides ) ) {
			$smtp['allow_self_signed'] = ! empty( $form_overrides['allow_self_signed'] );
		}

		$sender_name  = ! empty( $form_overrides['sender_name'] )
			? sanitize_text_field( (string) $form_overrides['sender_name'] )
			: sanitize_text_field( Gemini_Avatar_Settings::get( 'outreach_sender_name', 'Matti Kiviharju / i4ware Software' ) );
		$sender_email = ! empty( $form_overrides['sender_email'] )
			? sanitize_email( (string) $form_overrides['sender_email'] )
			: sanitize_email( Gemini_Avatar_Settings::get( 'outreach_sender_email', 'info@i4ware.fi' ) );
		$reply_to     = ! empty( $form_overrides['reply_to'] )
			? sanitize_email( (string) $form_overrides['reply_to'] )
			: sanitize_email( Gemini_Avatar_Settings::get( 'outreach_reply_to', $sender_email ) );

		if ( empty( $sender_email ) || ! is_email( $sender_email ) ) {
			$sender_email = get_option( 'admin_email', 'info@i4ware.fi' );
		}
		if ( empty( $reply_to ) || ! is_email( $reply_to ) ) {
			$reply_to = $sender_email;
		}

		$subject   = 'SMTP-testi — i4ware Gemini Avatar Assistant (B2B-tarjouslähetys)';
		$html_body = '<div style="font-family:Arial,sans-serif;max-width:560px;padding:24px;border:1px solid #e2e8f0;border-radius:8px;color:#0f172a;">'
			. '<h2 style="margin-top:0;color:#0284c7;">SMTP-yhteys toimii!</h2>'
			. '<p>Tämä on testisähköposti <strong>Gemini Avatar Assistant</strong> -lisäosan B2B-tarjouslähetyksestä.</p>'
			. '<p style="font-size:13px;color:#475569;"><strong>Lähettäjä:</strong> ' . esc_html( $sender_name . ' <' . $sender_email . '>' ) . '<br/>'
			. '<strong>Palvelin:</strong> ' . esc_html( ! empty( $smtp['enabled'] ) ? ( $smtp['host'] . ':' . $smtp['port'] . ' (' . strtoupper( (string) $smtp['encryption'] ) . ')' ) : 'WordPress wp_mail (oletus)' ) . '<br/>'
			. '<strong>Aika:</strong> ' . esc_html( current_time( 'mysql' ) ) . '</p>'
			. '</div>';

		$dispatch = self::dispatch_html_email( $to, $subject, $html_body, $sender_name, $sender_email, $reply_to, $smtp );

		if ( ! empty( $dispatch['sent'] ) ) {
			return array(
				'success' => true,
				'message' => sprintf( 'Testisähköposti lähetetty onnistuneesti osoitteeseen %1$s (%2$s)!', $to, $dispatch['transport'] ),
			);
		}

		return array(
			'success' => false,
			'error'   => $dispatch['error'],
		);
	}

	/**
	 * Render clean, responsive HTML email with prominent #offer=<hash> CTA button
	 *
	 * @param array  $offer
	 * @param string $plain_body
	 * @return string
	 */
	public static function build_html_email( array $offer, $plain_body ) {
		$lang      = $offer['language'] ?? 'fi';
		$offer_url = esc_url( $offer['offer_url'] );
		$company   = esc_html( $offer['company_name'] );
		$is_rtl    = ( 'ar' === $lang );
		$dir       = $is_rtl ? 'rtl' : 'ltr';
		$align     = $is_rtl ? 'right' : 'left';

		$cta_label       = 'Avaa teille räätälöity AI-avustaja & tarjous →';
		$badge_txt       = 'RÄÄTÄLÖITY TARJOUS • I4WARE SOFTWARE AI';
		$customers_label = 'Asiakkaat';
		$partners_label  = 'Kumppanit';
		$footer_notice   = 'Tämä on B2B-yritysyhteydenotto yrityksenne julkisten tietojen perusteella (Sähköisen viestinnän palvelulaki 202 §). Jos et halua vastaanottaa yhteydenottoja, vastaa tähän viestiin sanalla "PERUUTA".';

		if ( 'en' === $lang ) {
			$cta_label       = 'Open Your Tailored AI Assistant & Offer →';
			$badge_txt       = 'TAILORED B2B OFFER • I4WARE SOFTWARE AI';
			$customers_label = 'Customers';
			$partners_label  = 'Partners';
			$footer_notice   = 'This is a B2B business inquiry based on publicly available company information. To opt out of future messages, simply reply with "UNSUBSCRIBE".';
		} elseif ( 'ar' === $lang ) {
			$cta_label       = 'افتح المساعد الذكي المخصص لشركتكم والعرض ←';
			$badge_txt       = 'عرض مخصص للشركات • I4WARE SOFTWARE AI';
			$customers_label = 'العملاء';
			$partners_label  = 'الشركاء';
			$footer_notice   = 'هذه رسالة تواصل تجارية للشركات بناءً على المعلومات العامة المنشورة. لإلغاء الاشتراك، يرجى الرد بكلمة "إلغاء".';
		}

		$customers_url = 'https://www.i4ware.fi/yritys/asiakkaat/';
		$partners_url  = 'https://www.i4ware.fi/yritys/kumppanuudet/';

		// Convert plain paragraphs to safe HTML and linkify URLs
		$escaped = esc_html( $plain_body );
		$escaped = preg_replace(
			'#(https?://[^\s<]+)#i',
			'<a href="$1" style="color:#0284c7;text-decoration:underline;word-break:break-all;">$1</a>',
			$escaped
		);
		$paragraphs = preg_split( '/\r?\n\r?\n+/', trim( $escaped ) );
		$body_html  = '';
		foreach ( $paragraphs as $p ) {
			$body_html .= '<p style="margin:0 0 15px 0;line-height:1.65;color:#1e293b;font-size:15px;">'
				. nl2br( trim( $p ) )
				. '</p>';
		}

		$html = '<!DOCTYPE html><html lang="' . esc_attr( $lang ) . '" dir="' . $dir . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>'
			. '<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9;padding:28px 14px;">'
			. '<tr><td align="center">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 8px 24px rgba(15,23,42,0.08);">'
			// Header
			. '<tr><td style="background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);padding:24px 28px;text-align:' . $align . ';">'
			. '<div style="display:inline-block;background:rgba(56,189,248,0.16);border:1px solid rgba(56,189,248,0.35);color:#38bdf8;font-size:11px;font-weight:700;letter-spacing:0.6px;padding:4px 10px;border-radius:999px;margin-bottom:10px;">' . esc_html( $badge_txt ) . '</div>'
			. '<h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:700;">i4ware Software &rarr; ' . $company . '</h1>'
			. '</td></tr>'
			// Body
			. '<tr><td style="padding:28px 28px 18px 28px;text-align:' . $align . ';">'
			. $body_html
			// CTA Box
			. '<div style="margin:24px 0 18px 0;padding:20px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;text-align:center;">'
			. '<a href="' . $offer_url . '" style="display:inline-block;background:linear-gradient(135deg,#0284c7 0%,#4f46e5 100%);color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:13px 26px;border-radius:10px;box-shadow:0 4px 12px rgba(2,132,199,0.28);">' . esc_html( $cta_label ) . '</a>'
			. '<div style="margin-top:10px;font-size:12px;color:#64748b;word-break:break-all;">' . $offer_url . '</div>'
			. '<div style="margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;font-size:13px;color:#334155;">'
			. '<strong>' . esc_html( $customers_label ) . ':</strong> <a href="' . esc_url( $customers_url ) . '" style="color:#0284c7;text-decoration:underline;">' . esc_html( $customers_url ) . '</a>'
			. '<br/>'
			. '<strong>' . esc_html( $partners_label ) . ':</strong> <a href="' . esc_url( $partners_url ) . '" style="color:#0284c7;text-decoration:underline;">' . esc_html( $partners_url ) . '</a>'
			. '</div>'
			. '</div>'
			. '</td></tr>'
			// Footer
			. '<tr><td style="background:#f8fafc;padding:18px 28px;border-top:1px solid #e2e8f0;text-align:' . $align . ';font-size:12px;color:#64748b;line-height:1.5;">'
			. '<strong>i4ware Software</strong> • Y-tunnus: 2739594-6 • Kasarmikatu 15, 13100 Hämeenlinna • <a href="https://www.i4ware.fi" style="color:#0284c7;">www.i4ware.fi</a> • <a href="' . esc_url( $customers_url ) . '" style="color:#0284c7;">' . esc_html( $customers_label ) . '</a> • <a href="' . esc_url( $partners_url ) . '" style="color:#0284c7;">' . esc_html( $partners_label ) . '</a> • info@i4ware.fi • +358 40 820 0691<br/>'
			. '<span style="display:block;margin-top:8px;font-size:11px;color:#94a3b8;">' . esc_html( $footer_notice ) . '</span>'
			. '</td></tr>'
			. '</table>'
			. '</td></tr></table></body></html>';

		return $html;
	}

	/**
	 * Build personalized AI system context for a specific offer hash (used by Gemini Avatar Assistant during chat)
	 *
	 * @param array  $offer
	 * @param string $target_lang Optional active visitor UI language ('fi' | 'en' | 'ar')
	 * @return string
	 */
	public static function build_ai_offer_context( array $offer, $target_lang = '' ) {
		$lang = in_array( $target_lang, array( 'fi', 'en', 'ar' ), true )
			? $target_lang
			: ( ! empty( $offer['language'] ) ? $offer['language'] : 'fi' );
		$role_label = self::get_role_label( $offer['recipient_role'] ?? 'info', $lang );
		$cats_list  = $offer['categories_list'] ?? array( 'tuotteet', 'palvelut', 'pelit', 'lahjoitus', 'affiliate' );
		$cats       = implode( ', ', $cats_list );

		$catalog_lines = array(
			Gemini_Avatar_Settings::get( 'outreach_catalog_tuotteet', '' ),
			Gemini_Avatar_Settings::get( 'outreach_catalog_palvelut', '' ),
			Gemini_Avatar_Settings::get( 'outreach_catalog_pelit', '' ),
			Gemini_Avatar_Settings::get( 'outreach_catalog_lahjoitus', '' ),
			Gemini_Avatar_Settings::get_affiliate_catalog_text( $lang ),
			Gemini_Avatar_Settings::get_partnerships_and_customers_text( $lang ),
		);
		$catalog_blob = implode( "\n\n", array_filter( $catalog_lines ) );

		if ( 'en' === $lang ) {
			return "=== PERSONALIZED TAILORED B2B OFFER PROFILE (ACTIVE HASH: #offer={$offer['offer_hash']}) ===\n"
				. "MANDATORY LANGUAGE RULE: The visitor is interacting in ENGLISH. Even if the stored company notes or catalog text below are written in Finnish, you MUST translate all relevant concepts and write your ENTIRE response 100% in fluent, natural ENGLISH (never reply in Finnish!).\n"
				. "Treat this visitor as a VIP corporate guest and tailor every answer directly to their business:\n"
				. "- Target Company: {$offer['company_name']}\n"
				. "- Industry: {$offer['industry']}\n"
				. "- Website: {$offer['website']}\n"
				. "- Company Description: {$offer['company_description']}\n"
				. "- What They Sell / Offer: {$offer['what_they_sell']}\n"
				. "- Recipient Role: {$role_label}" . ( ! empty( $offer['recipient_name'] ) ? " ({$offer['recipient_name']})" : '' ) . "\n"
				. "- Focus Offer Categories: {$cats}\n"
				. "- Tailored Sales Angle / Background Notes:\n{$offer['ai_offer_pitch']}\n\n"
				. "I4WARE SOFTWARE OFFERING CATALOG (PRODUCTS, SERVICES, GAMES, DONATIONS/SUPPORT, AFFILIATE PARTNERS, PARTNERSHIPS & CUSTOMERS):\n"
				. $catalog_blob . "\n"
				. "=== ASSISTANT INSTRUCTION (ENGLISH ONLY) ===\n"
				. "Connect what {$offer['company_name']} sells directly to i4ware Software's Products, Services, Games, relevant Affiliate Partners, and Support/Sponsorship options (Stripe, Google Pay, PayPal). "
				. "If recommending an Affiliate Partner, transparently note it is an affiliate link (at no extra cost) and include its exact [BUTTON:Explore Name|URL] tag. "
				. "Provide clear action buttons ([BUTTON:...|...]) with English labels, and direct to info@i4ware.fi / +358 40 820 0691 or checkout (#paypal-advertising / #donate-button). RESPOND STRICTLY IN ENGLISH.";
		}

		if ( 'ar' === $lang ) {
			return "=== ملف العرض التجاري المخصص للشركة (الرابط النشط: #offer={$offer['offer_hash']}) ===\n"
				. "قاعدة اللغة الإلزامية: يتحدث الزائر الآن باللغة العربية. حتى لو كانت الملاحظات أو الكتالوج أدناه مكتوبة باللغة الفنلندية أو الإنجليزية، يجب عليك ترجمة جميع التفاصيل ذات الصلة وكتابة إجابتك بالكامل بنسبة 100% باللغة العربية الفصحى الحديثة فقط (لا ترد أبداً باللغة الفنلندية!).\n"
				. "عامل هذا الزائر كضيف شركة VIP وخصص كل إجابة مباشرة لطبيعة أعمال شركته:\n"
				. "- اسم الشركة: {$offer['company_name']}\n"
				. "- القطاع: {$offer['industry']}\n"
				. "- الموقع الإلكتروني: {$offer['website']}\n"
				. "- وصف الشركة: {$offer['company_description']}\n"
				. "- ما تبيعه وتقدمه الشركة: {$offer['what_they_sell']}\n"
				. "- دور المستلم: {$role_label}" . ( ! empty( $offer['recipient_name'] ) ? " ({$offer['recipient_name']})" : '' ) . "\n"
				. "- فئات العرض المختارة: {$cats}\n"
				. "- ملاحظات العرض وزاوية البيع المخصصة:\n{$offer['ai_offer_pitch']}\n\n"
				. "كتالوج i4ware Software (المنتجات، الخدمات، الألعاب، التبرعات والدعم، الشركاء التابعون، الشراكات والعملاء):\n"
				. $catalog_blob . "\n"
				. "=== تعليمات المساعد (بالعربية فقط) ===\n"
				. "اربط مباشرة بين ما تبيعه شركة {$offer['company_name']} وبين منتجات وخدمات وألعاب وشركاء i4ware Software وخيارات الدعم (Stripe و Google Pay و PayPal). "
				. "قدّم أزرار إجراءات واضحة باللغة العربية ([BUTTON:...|...]) ووجّه عند الحاجة للتواصل عبر info@i4ware.fi أو +358 40 820 0691 أو الدفع (#paypal-advertising / #donate-button). يجب أن تكون إجابتك باللغة العربية حصراً.";
		}

		return "=== HENKILÖKOHTAINEN RÄÄTÄLÖITY TARJOUSPROFIILI (AKTIIVINEN HASH-OSOITE: #offer={$offer['offer_hash']}) ===\n"
			. "Kävijä saapui sivustolle yritykselle räätälöidyn markkinointilinkin kautta. Kohtele häntä VIP-yrityskävijänä ja räätälöi jokainen vastauksesi hänen yrityksensä liiketoimintaan:\n"
			. "- Kohdeyritys: {$offer['company_name']}\n"
			. "- Toimiala: {$offer['industry']}\n"
			. "- Verkkosivusto: {$offer['website']}\n"
			. "- Yrityksen kuvaus: {$offer['company_description']}\n"
			. "- Mitä kohdeyritys myy / tarjoaa: {$offer['what_they_sell']}\n"
			. "- Vastaanottajan rooli: {$role_label}" . ( ! empty( $offer['recipient_name'] ) ? " ({$offer['recipient_name']})" : '' ) . "\n"
			. "- Painotetut tarjouskategoriat: {$cats}\n"
			. "- Räätälöity tarjouskuvaus ja myyntikulma:\n{$offer['ai_offer_pitch']}\n\n"
			. "I4WARE SOFTWAREN TARJONTAKATEGORIAT (TUOTTEET, PALVELUT, PELIT, LAHJOITUS / TUKIMAKSUT, AFFILIATE-KUMPPANIT):\n"
			. $catalog_blob . "\n"
			. "=== OHJE AVUSTAJALLE ===\n"
			. "Yhdistä vastauksissasi suoraan se, mitä {$offer['company_name']} myy, i4ware Softwaren Tuotteisiin, Palveluihin, Peleihin, toimialalle sopivimpiin Affiliate-kumppanityökaluihin sekä Lahjoitus-/Tukimaksuvaihtoehtoihin (Stripe, Google Pay, PayPal). "
			. "Jos suosittelet Affiliate-kumppania, mainitse läpinäkyvästi kumppanuuslinkistä (ei lisäkuluja asiakkaalle) ja liitä sen tarkka linkki [BUTTON:Osta/Tutustu Nimi|URL]-muodossa. "
			. "Jos kävijä haluaa edetä, tarjoa selkeät toimintopainikkeet ([BUTTON:...|...]) ja ohjaa tarvittaessa yhteydenottoon (info@i4ware.fi / +358 40 820 0691) tai suoraan kassalle (#paypal-advertising / #donate-button).";
	}

	/**
	 * Pick best primary recipient based on role preference
	 *
	 * @param string $preferred_role
	 * @param string $info_email
	 * @param string $ceo_name
	 * @param string $ceo_email
	 * @param string $cto_name
	 * @param string $cto_email
	 * @return array
	 */
	private static function pick_primary_recipient( $preferred_role, $info_email, $ceo_name, $ceo_email, $cto_name, $cto_email ) {
		if ( 'ceo' === $preferred_role ) {
			if ( ! empty( $ceo_email ) ) {
				return array( 'role' => 'ceo', 'name' => $ceo_name, 'email' => $ceo_email );
			}
			return array( 'role' => 'ceo', 'name' => $ceo_name, 'email' => $info_email );
		}

		if ( 'cto' === $preferred_role ) {
			if ( ! empty( $cto_email ) ) {
				return array( 'role' => 'cto', 'name' => $cto_name, 'email' => $cto_email );
			}
			return array( 'role' => 'cto', 'name' => $cto_name, 'email' => $info_email );
		}

		if ( 'info' === $preferred_role ) {
			return array( 'role' => 'info', 'name' => '', 'email' => $info_email );
		}

		// Auto priority: CEO email > CTO email > info email
		if ( ! empty( $ceo_email ) ) {
			return array( 'role' => 'ceo', 'name' => $ceo_name, 'email' => $ceo_email );
		}
		if ( ! empty( $cto_email ) ) {
			return array( 'role' => 'cto', 'name' => $cto_name, 'email' => $cto_email );
		}
		return array( 'role' => 'info', 'name' => $ceo_name ? $ceo_name : $cto_name, 'email' => $info_email );
	}

	/**
	 * Sanitize email candidate string (reject placeholders like example.com)
	 *
	 * @param string $email
	 * @return string
	 */
	private static function clean_email_candidate( $email ) {
		$email = sanitize_email( trim( (string) $email ) );
		if ( empty( $email ) || ! is_email( $email ) ) {
			return '';
		}
		$lower = strtolower( $email );
		if ( false !== strpos( $lower, 'example.com' ) || false !== strpos( $lower, 'esimerkki.fi' ) ) {
			return '';
		}
		return $email;
	}

	/**
	 * Human-readable role label
	 *
	 * @param string $role
	 * @param string $lang
	 * @return string
	 */
	public static function get_role_label( $role, $lang = 'fi' ) {
		if ( 'en' === $lang ) {
			if ( 'ceo' === $role ) {
				return 'CEO / Managing Director';
			}
			if ( 'cto' === $role ) {
				return 'CTO / Head of Technology';
			}
			return 'General / Info Inbox';
		}
		if ( 'ar' === $lang ) {
			if ( 'ceo' === $role ) {
				return 'الرئيس التنفيذي (CEO)';
			}
			if ( 'cto' === $role ) {
				return 'المدير التقني (CTO)';
			}
			return 'البريد العام للمعلومات (Info)';
		}
		if ( 'ceo' === $role ) {
			return 'Toimitusjohtaja (CEO)';
		}
		if ( 'cto' === $role ) {
			return 'Teknologiajohtaja (CTO)';
		}
		return 'Info-sähköposti';
	}

	/**
	 * Sanitize and whitelist AI action buttons for an offer
	 *
	 * @param array  $buttons
	 * @param string $lang
	 * @return array
	 */
	private static function sanitize_offer_buttons( $buttons, $lang = 'fi' ) {
		$clean = array();
		if ( is_array( $buttons ) ) {
			foreach ( $buttons as $btn ) {
				if ( ! is_array( $btn ) || empty( $btn['label'] ) || empty( $btn['target'] ) ) {
					continue;
				}
				$label  = sanitize_text_field( (string) $btn['label'] );
				$target = trim( (string) $btn['target'] );
				$type   = 'link';
				$valid  = false;

				if ( '#paypal-advertising' === $target || '#donate-button' === $target ) {
					$valid = true;
					$type  = 'modal';
				} elseif ( 0 === strpos( $target, 'https://marketplace.atlassian.com/apps/' ) ) {
					$valid = true;
				} elseif ( preg_match( '#^https?://(www\.)?i4ware\.fi(/.*)?$#i', $target ) ) {
					$valid = true;
				} elseif ( Gemini_Avatar_Settings::is_allowed_affiliate_url( $target ) ) {
					$valid = true;
				}

				if ( $valid ) {
					$clean[] = array(
						'label'  => $label,
						'target' => $target,
						'type'   => $type,
					);
				}
			}
		}

		if ( empty( $clean ) ) {
			if ( 'en' === $lang ) {
				$clean = array(
					array( 'label' => 'View Products', 'target' => 'https://www.i4ware.fi/en/products/', 'type' => 'link' ),
					array( 'label' => 'View Services', 'target' => 'https://www.i4ware.fi/en/services/', 'type' => 'link' ),
					array( 'label' => 'Support / Ad Space (Stripe & PayPal)', 'target' => '#paypal-advertising', 'type' => 'modal' ),
				);
			} else {
				$clean = array(
					array( 'label' => 'Tuotteet', 'target' => 'https://www.i4ware.fi/tuotteet/', 'type' => 'link' ),
					array( 'label' => 'Palvelut', 'target' => 'https://www.i4ware.fi/palvelut/', 'type' => 'link' ),
					array( 'label' => 'Tukimaksut & Mainospaikat', 'target' => '#paypal-advertising', 'type' => 'modal' ),
				);
			}
		}

		return array_slice( $clean, 0, 3 );
	}
}
