<?php
/**
 * Standalone i4ware Media Editorial Layout (/media)
 * Selectable via template-media.php ("i4ware Media Editorial (/media)").
 *
 * @package i4waresoftware
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lang = function_exists( 'pll_current_language' ) ? strtolower( (string) pll_current_language() ) : 'fi';
$req_uri_path = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( (string) strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) ) : '';
if ( preg_match( '#/en/media/?$#', $req_uri_path ) ) {
	$lang = 'en';
} elseif ( preg_match( '#/ar/media/?$#', $req_uri_path ) ) {
	$lang = 'ar';
}
if ( isset( $_GET['lang'] ) ) {
	$q_lang = strtolower( sanitize_text_field( wp_unslash( $_GET['lang'] ) ) );
	if ( in_array( $q_lang, array( 'fi', 'en', 'ar' ), true ) ) {
		$lang = $q_lang;
	}
}
if ( ! in_array( $lang, array( 'fi', 'en', 'ar' ), true ) ) {
	$lang = 'fi';
}

$theme_uri  = get_template_directory_uri();
$media_uri  = $theme_uri . '/assets/media-layout';
$home_url   = home_url( '/' );
$ver        = '2.2.0';

// Site Name and Customizer Logo (Custom Logo -> Site Icon -> theme default logo)
$i4m_site_name = trim( (string) get_bloginfo( 'name' ) );
if ( '' === $i4m_site_name ) {
	$i4m_site_name = 'i4ware Software';
}

$i4m_custom_logo_url = '';
$i4m_custom_logo_id  = (int) get_theme_mod( 'custom_logo' );
if ( $i4m_custom_logo_id > 0 ) {
	$i4m_logo_src = wp_get_attachment_image_url( $i4m_custom_logo_id, 'full' );
	if ( $i4m_logo_src ) {
		$i4m_custom_logo_url = $i4m_logo_src;
	}
}
if ( '' === $i4m_custom_logo_url && function_exists( 'get_site_icon_url' ) ) {
	$i4m_site_icon = get_site_icon_url( 512 );
	if ( $i4m_site_icon ) {
		$i4m_custom_logo_url = $i4m_site_icon;
	}
}
if ( '' === $i4m_custom_logo_url ) {
	$i4m_custom_logo_url = $theme_uri . '/assets/i4ware-software.png';
}

// Customizer Media Library images (Editorial 3D image & Hero image)
$i4m_editorial_img_url = $media_uri . '/editorial-swirl-3d.jpg';
$i4m_editorial_img_alt = 'Sculptural 3D abstract swirl';
$i4m_editorial_img_id  = (int) get_theme_mod( 'i4ware_media_editorial_image', 0 );
if ( $i4m_editorial_img_id > 0 ) {
	$i4m_ed_src = wp_get_attachment_image_url( $i4m_editorial_img_id, 'full' );
	if ( $i4m_ed_src ) {
		$i4m_editorial_img_url = $i4m_ed_src;
		$i4m_ed_alt            = trim( (string) get_post_meta( $i4m_editorial_img_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $i4m_ed_alt ) {
			$i4m_editorial_img_alt = $i4m_ed_alt;
		}
	}
}

$i4m_hero_img_url = $media_uri . '/hero-architecture-bw.jpg';
$i4m_hero_img_alt = 'Minimalist monochrome architectural geometry';
$i4m_hero_img_id  = (int) get_theme_mod( 'i4ware_media_hero_image', 0 );
if ( $i4m_hero_img_id > 0 ) {
	$i4m_hr_src = wp_get_attachment_image_url( $i4m_hero_img_id, 'full' );
	if ( $i4m_hr_src ) {
		$i4m_hero_img_url = $i4m_hr_src;
		$i4m_hr_alt       = trim( (string) get_post_meta( $i4m_hero_img_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $i4m_hr_alt ) {
			$i4m_hero_img_alt = $i4m_hr_alt;
		}
	}
}

$i4m_work_images = array();
for ( $i4m_w = 1; $i4m_w <= 6; $i4m_w++ ) {
	$i4m_wid = (int) get_theme_mod( 'i4ware_media_work_image_' . $i4m_w, 0 );
	$i4m_work_images[ $i4m_w ] = array( 'url' => '', 'alt' => '' );
	if ( $i4m_wid > 0 ) {
		$i4m_wsrc = wp_get_attachment_image_url( $i4m_wid, 'large' );
		if ( $i4m_wsrc ) {
			$i4m_work_images[ $i4m_w ] = array(
				'url' => $i4m_wsrc,
				'alt' => trim( (string) get_post_meta( $i4m_wid, '_wp_attachment_image_alt', true ) ),
			);
		}
	}
}

// Build Fi / En / Ar language switcher items (uses Polylang URLs on real WP pages, or /media virtual routes)
$i4m_is_virtual_media = ! ( function_exists( 'is_page' ) && is_page() ) && ! ( function_exists( 'is_front_page' ) && is_front_page() );
$i4m_lang_items       = array(
	'fi' => array(
		'code'   => 'fi',
		'label'  => 'Fi',
		'title'  => 'Suomi',
		'url'    => $i4m_is_virtual_media ? home_url( '/media/' ) : home_url( '/' ),
		'active' => ( 'fi' === $lang ),
	),
	'en' => array(
		'code'   => 'en',
		'label'  => 'En',
		'title'  => 'English',
		'url'    => $i4m_is_virtual_media ? home_url( '/en/media/' ) : home_url( '/en/' ),
		'active' => ( 'en' === $lang ),
	),
	'ar' => array(
		'code'   => 'ar',
		'label'  => 'Ar',
		'title'  => 'العربية',
		'url'    => $i4m_is_virtual_media ? home_url( '/ar/media/' ) : home_url( '/ar/' ),
		'active' => ( 'ar' === $lang ),
	),
);

if ( ! $i4m_is_virtual_media && function_exists( 'pll_the_languages' ) ) {
	$i4m_pll_raw = pll_the_languages( array( 'raw' => 1 ) );
	if ( is_array( $i4m_pll_raw ) ) {
		foreach ( $i4m_pll_raw as $i4m_pll_lang ) {
			$i4m_slug = isset( $i4m_pll_lang['slug'] ) ? sanitize_key( $i4m_pll_lang['slug'] ) : '';
			if ( isset( $i4m_lang_items[ $i4m_slug ] ) ) {
				if ( ! empty( $i4m_pll_lang['url'] ) ) {
					$i4m_lang_items[ $i4m_slug ]['url'] = $i4m_pll_lang['url'];
				}
				$i4m_lang_items[ $i4m_slug ]['active'] = ! empty( $i4m_pll_lang['current_lang'] );
			}
		}
	}
}

// Tagline (WordPress Site Tagline, automatically translated via Polylang for FI / EN / AR)
$i4m_tagline = trim( (string) get_bloginfo( 'description' ) );
if ( '' === $i4m_tagline ) {
	$i4m_tagline = trim( (string) get_theme_mod( "hero_title_$lang", '' ) );
}
if ( '' === $i4m_tagline ) {
	$i4m_tagline = 'Digital way to vision';
}

// AI Content Notice with Polylang support (FI / EN / AR)
$i4m_ai_defaults = array(
	'fi' => 'Sisältö on tehty AI:lla',
	'en' => 'Content is generated with AI',
	'ar' => 'تم إنشاء المحتوى بواسطة الذكاء الاصطناعي',
);
$i4m_ai_note_text = isset( $i4m_ai_defaults[ $lang ] ) ? $i4m_ai_defaults[ $lang ] : $i4m_ai_defaults['en'];
if ( function_exists( 'pll__' ) ) {
	$i4m_pll_fi_translated = pll__( $i4m_ai_defaults['fi'] );
	if ( 'fi' === $lang && ! empty( $i4m_pll_fi_translated ) ) {
		$i4m_ai_note_text = $i4m_pll_fi_translated;
	} elseif ( ! empty( $i4m_pll_fi_translated ) && $i4m_pll_fi_translated !== $i4m_ai_defaults['fi'] ) {
		$i4m_ai_note_text = $i4m_pll_fi_translated;
	} else {
		$i4m_pll_lang_specific = pll__( $i4m_ai_note_text );
		if ( ! empty( $i4m_pll_lang_specific ) ) {
			$i4m_ai_note_text = $i4m_pll_lang_specific;
		}
	}
}

// Current WordPress page title, body content (leipäteksti), and child pages (matching default template)
$i4m_has_wp_post  = false;
$i4m_page_title   = '';
$i4m_page_content = '';
$i4m_child_pages  = array();
if ( ! $i4m_is_virtual_media && have_posts() ) {
	the_post();
	$i4m_has_wp_post  = true;
	$i4m_page_title   = trim( wp_strip_all_tags( get_the_title() ) );
	$i4m_raw_content  = get_the_content();
	if ( '' !== trim( (string) $i4m_raw_content ) ) {
		$i4m_page_content = apply_filters( 'the_content', $i4m_raw_content );
	}
	$i4m_child_pages = get_pages(
		array(
			'child_of'    => get_the_ID(),
			'sort_column' => 'menu_order',
		)
	);
}

$i4m_fallback_leads = array(
	'fi' => 'Me rakennamme yritykselle vision mukaisen digitaalisen palvelu- ja asiakaskokemuksen. Uudistamme digitaalista liiketoimintaa tekoälyllä, Atlassian-tuotteilla ja räätälöidyillä ohjelmistoilla. i4ware Software on innovatiivinen kumppani, joka perehtyy yritysten liiketoimintaan ja tekee niihin soveltuvia tulevaisuuden ratkaisuja.',
	'en' => 'We build digital service and customer experiences aligned with your vision. We renew digital business with AI solutions, Atlassian Marketplace products, and custom software engineering. i4ware Software is an innovative partner dedicated to understanding your business and crafting future-ready digital solutions.',
	'ar' => 'نبني تجارب خدمات وعملاء رقمية متوافقة مع رؤيتكم. نجدد الأعمال الرقمية بحلول الذكاء الاصطناعي ومنتجات Atlassian Marketplace والبرمجيات المخصصة. i4ware Software شريك مبتكر يكرس جهوده لفهم أعمالكم وتطوير حلول رقمية جاهزة للمستقبل.',
);
$i4m_fallback_lead = trim( (string) get_theme_mod( "hero_text_$lang", '' ) );
if ( '' === $i4m_fallback_lead ) {
	$i4m_fallback_lead = isset( $i4m_fallback_leads[ $lang ] ) ? $i4m_fallback_leads[ $lang ] : $i4m_fallback_leads['en'];
}

// Customizer Hero Section title & text per language (Ulkoasu -> Mukauta -> Hero Section)
$i4m_custom_hero_titles = array(
	'fi' => trim( (string) get_theme_mod( 'hero_title_fi', 'Mitä teemme?' ) ),
	'en' => trim( (string) get_theme_mod( 'hero_title_en', 'What do we do?' ) ),
	'ar' => trim( (string) get_theme_mod( 'hero_title_ar', 'ماذا نفعل؟' ) ),
);
$i4m_custom_hero_texts = array(
	'fi' => trim( (string) get_theme_mod( 'hero_text_fi', 'Luomme koodia, joka ratkaisee ongelmasi.' ) ),
	'en' => trim( (string) get_theme_mod( 'hero_text_en', 'We create code that solves your problems.' ) ),
	'ar' => trim( (string) get_theme_mod( 'hero_text_ar', 'نبتكر برمجيات تحل مشكلاتك.' ) ),
);
$i4m_ice_hero_title = ! empty( $i4m_custom_hero_titles[ $lang ] ) ? $i4m_custom_hero_titles[ $lang ] : $i4m_custom_hero_titles['fi'];
$i4m_ice_hero_text  = ! empty( $i4m_custom_hero_texts[ $lang ] ) ? $i4m_custom_hero_texts[ $lang ] : $i4m_custom_hero_texts['fi'];

$i4m_custom_hero_btn_texts = array(
	'fi' => trim( (string) get_theme_mod( 'hero_button_text_fi', 'Atlassian Marketplace' ) ),
	'en' => trim( (string) get_theme_mod( 'hero_button_text_en', 'Atlassian Marketplace' ) ),
	'ar' => trim( (string) get_theme_mod( 'hero_button_text_ar', 'Atlassian Marketplace' ) ),
);
$i4m_ice_hero_btn_text = ! empty( $i4m_custom_hero_btn_texts[ $lang ] ) ? $i4m_custom_hero_btn_texts[ $lang ] : 'Atlassian Marketplace';
$i4m_ice_hero_btn_url  = trim( (string) get_theme_mod( 'hero_button_link', 'https://marketplace.atlassian.com/search?query=i4ware' ) );
if ( '' === $i4m_ice_hero_btn_url ) {
	$i4m_ice_hero_btn_url = 'https://marketplace.atlassian.com/search?query=i4ware';
}

// Polylang-aware "Katso blogi" link text & URL (FI / EN / AR)
$i4m_blog_cta_defaults = array(
	'fi' => 'Katso blogi',
	'en' => 'Read our blog',
	'ar' => 'تصفح المدونة',
);
$i4m_blog_cta_text = isset( $i4m_blog_cta_defaults[ $lang ] ) ? $i4m_blog_cta_defaults[ $lang ] : $i4m_blog_cta_defaults['en'];
if ( function_exists( 'pll__' ) ) {
	$i4m_pll_blog_fi = pll__( $i4m_blog_cta_defaults['fi'] );
	if ( 'fi' === $lang && ! empty( $i4m_pll_blog_fi ) ) {
		$i4m_blog_cta_text = $i4m_pll_blog_fi;
	} elseif ( ! empty( $i4m_pll_blog_fi ) && $i4m_pll_blog_fi !== $i4m_blog_cta_defaults['fi'] ) {
		$i4m_blog_cta_text = $i4m_pll_blog_fi;
	} else {
		$i4m_pll_blog_lang = pll__( $i4m_blog_cta_text );
		if ( ! empty( $i4m_pll_blog_lang ) ) {
			$i4m_blog_cta_text = $i4m_pll_blog_lang;
		}
	}
}

$i4m_blog_url     = '';
$i4m_blog_page_id = (int) get_option( 'page_for_posts' );
if ( $i4m_blog_page_id <= 0 ) {
	foreach ( array( 'yritys/blogi', 'blogi', 'blog' ) as $i4m_blog_path ) {
		$i4m_found_blog = get_page_by_path( $i4m_blog_path );
		if ( $i4m_found_blog instanceof WP_Post ) {
			$i4m_blog_page_id = (int) $i4m_found_blog->ID;
			break;
		}
	}
}
if ( $i4m_blog_page_id > 0 ) {
	if ( function_exists( 'pll_get_post' ) ) {
		$i4m_translated_blog_id = (int) pll_get_post( $i4m_blog_page_id, $lang );
		if ( $i4m_translated_blog_id > 0 ) {
			$i4m_blog_page_id = $i4m_translated_blog_id;
		}
	}
	$i4m_blog_url = (string) get_permalink( $i4m_blog_page_id );
}
if ( '' === $i4m_blog_url ) {
	if ( 'en' === $lang ) {
		$i4m_blog_url = home_url( '/en/blog/' );
	} elseif ( 'ar' === $lang ) {
		$i4m_blog_url = home_url( '/ar/blog/' );
	} else {
		$i4m_blog_url = home_url( '/yritys/blogi/' );
	}
}

// Helper for Polylang-aware footer link label + URL resolution (FI / EN / AR)
$i4m_resolve_pll_label = function ( array $defaults ) use ( $lang ) {
	$text = isset( $defaults[ $lang ] ) ? $defaults[ $lang ] : $defaults['en'];
	if ( function_exists( 'pll__' ) ) {
		$tr_fi = pll__( $defaults['fi'] );
		if ( 'fi' === $lang && ! empty( $tr_fi ) ) {
			return $tr_fi;
		}
		if ( ! empty( $tr_fi ) && $tr_fi !== $defaults['fi'] ) {
			return $tr_fi;
		}
		$tr_lang = pll__( $text );
		if ( ! empty( $tr_lang ) ) {
			return $tr_lang;
		}
	}
	return $text;
};

$i4m_resolve_pll_page_url = function ( array $paths, array $fallbacks ) use ( $lang ) {
	$page_id = 0;
	foreach ( $paths as $path ) {
		$found = get_page_by_path( $path );
		if ( $found instanceof WP_Post ) {
			$page_id = (int) $found->ID;
			break;
		}
	}
	if ( $page_id > 0 ) {
		if ( function_exists( 'pll_get_post' ) ) {
			$translated_id = (int) pll_get_post( $page_id, $lang );
			if ( $translated_id > 0 ) {
				$page_id = $translated_id;
			}
		}
		$permalink = (string) get_permalink( $page_id );
		if ( '' !== $permalink ) {
			return $permalink;
		}
	}
	return isset( $fallbacks[ $lang ] ) ? $fallbacks[ $lang ] : $fallbacks['fi'];
};

$i4m_footer_links = array(
	array(
		'url'      => $i4m_resolve_pll_page_url(
			array( 'yritys/asiakkaat', 'asiakkaat', 'company/customers', 'customers' ),
			array(
				'fi' => home_url( '/yritys/asiakkaat/' ),
				'en' => home_url( '/en/company/customers/' ),
				'ar' => home_url( '/ar/company/customers/' ),
			)
		),
		'defaults' => array(
			'fi' => 'Asiakkaat',
			'en' => 'Customers',
			'ar' => 'العملاء',
		),
	),
	array(
		'url'      => $i4m_resolve_pll_page_url(
			array( 'yritys/kumppanuudet', 'kumppanuudet', 'company/partnerships', 'partnerships' ),
			array(
				'fi' => home_url( '/yritys/kumppanuudet/' ),
				'en' => home_url( '/en/company/partnerships/' ),
				'ar' => home_url( '/ar/company/partnerships/' ),
			)
		),
		'defaults' => array(
			'fi' => 'Kumppanuudet',
			'en' => 'Partnerships',
			'ar' => 'الشراكات',
		),
	),
	array(
		'url'      => $i4m_blog_url,
		'defaults' => array(
			'fi' => 'Blogi',
			'en' => 'Blog',
			'ar' => 'المدونة',
		),
	),
);

// Load TK Mega Menu items (same menu location as default theme) for the left-rail drawer as well
$i4m_tk_parents  = array();
$i4m_tk_children = array();
$i4m_nav_locs    = get_nav_menu_locations();
if ( ! empty( $i4m_nav_locs['tk_mega'] ) ) {
	$i4m_tk_items = wp_get_nav_menu_items( $i4m_nav_locs['tk_mega'], array( 'update_post_term_cache' => false ) );
	if ( ! empty( $i4m_tk_items ) && is_array( $i4m_tk_items ) ) {
		usort(
			$i4m_tk_items,
			function ( $a, $b ) {
				return (int) $a->menu_order <=> (int) $b->menu_order;
			}
		);
		foreach ( $i4m_tk_items as $i4m_item ) {
			if ( 0 === (int) $i4m_item->menu_item_parent ) {
				$i4m_tk_parents[ $i4m_item->ID ] = $i4m_item;
			} else {
				$i4m_tk_children[ $i4m_item->menu_item_parent ][] = $i4m_item;
			}
		}
	}
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="i4m-html" data-i4m-lang="<?php echo esc_attr( $lang ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<link rel="preconnect" href="https://fonts.googleapis.com" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
	<?php wp_head(); ?>
	<?php if ( function_exists( 'has_site_icon' ) && has_site_icon() ) : ?>
		<link rel="shortcut icon" href="<?php echo esc_url( get_site_icon_url( 32 ) ); ?>" />
	<?php else : ?>
		<link rel="shortcut icon" href="<?php echo esc_url( $theme_uri . '/assets/favicon.ico' ); ?>" />
	<?php endif; ?>
	<link href="https://vjs.zencdn.net/8.23.3/video-js.css" rel="stylesheet" />
	<link rel="stylesheet" href="<?php echo esc_url( $theme_uri . '/assets/css/media-layout.css?ver=' . $ver ); ?>" />
</head>
<body <?php body_class( 'i4m-media-page' ); ?>>
<?php if ( function_exists( 'wp_body_open' ) ) { wp_body_open(); } ?>

<!-- FIXED LEFT VERTICAL RAIL (Customizer Logo • Hairline • Menu • Hairline • Language) -->
<aside class="i4m-left-rail" id="i4m-left-rail" aria-label="Sivunavigaatio">
	<a href="<?php echo esc_url( $home_url ); ?>" class="i4m-rail-logo" aria-label="<?php echo esc_attr( $i4m_site_name ); ?>">
		<img src="<?php echo esc_url( $i4m_custom_logo_url ); ?>"
			alt="<?php echo esc_attr( $i4m_site_name ); ?>"
			class="i4m-rail-logo-img" />
	</a>

	<div class="i4m-rail-line" aria-hidden="true"></div>

	<button type="button" class="i4m-rail-menu-btn" id="i4m-rail-menu-btn" aria-label="Avaa valikko" aria-controls="i4m-drawer-overlay">
		<span class="bar bar-top"></span>
		<span class="bar"></span>
		<span class="bar"></span>
	</button>

	<div class="i4m-rail-line" aria-hidden="true"></div>

	<nav class="i4m-rail-lang-nav" aria-label="Language switcher">
		<a href="<?php echo esc_url( $i4m_lang_items['en']['url'] ); ?>"
			class="i4m-rail-lang-btn<?php echo $i4m_lang_items['en']['active'] ? ' is-active' : ''; ?>"
			data-lang-code="en"
			hreflang="en"
			<?php echo $i4m_lang_items['en']['active'] ? 'aria-current="page"' : ''; ?>>In English</a>
		<a href="<?php echo esc_url( $i4m_lang_items['ar']['url'] ); ?>"
			class="i4m-rail-lang-btn<?php echo $i4m_lang_items['ar']['active'] ? ' is-active' : ''; ?>"
			data-lang-code="ar"
			hreflang="ar"
			<?php echo $i4m_lang_items['ar']['active'] ? 'aria-current="page"' : ''; ?>>In Arabic</a>
		<a href="<?php echo esc_url( $i4m_lang_items['fi']['url'] ); ?>"
			class="i4m-rail-lang-btn<?php echo $i4m_lang_items['fi']['active'] ? ' is-active' : ''; ?>"
			data-lang-code="fi"
			hreflang="fi"
			<?php echo $i4m_lang_items['fi']['active'] ? 'aria-current="page"' : ''; ?>>In Finnish</a>
	</nav>
</aside>

<!-- FLOATING TOP-RIGHT CYAN CTA (Visible on light canvas, adapts smoothly) -->
<a href="#i4m-footer" class="i4m-floating-cta" id="i4m-floating-cta"
	data-fi="Ota yhteyttä" data-en="Contact us">
	<?php echo ( 'en' === $lang ) ? 'Contact us' : 'Ota yhteyttä'; ?>
</a>

<!-- FULL-SCREEN EDITORIAL NAVIGATION DRAWER -->
<div class="i4m-drawer-overlay" id="i4m-drawer-overlay" aria-hidden="true" role="dialog" aria-label="Päävalikko">
	<button type="button" class="i4m-drawer-close" id="i4m-drawer-close" aria-label="Sulje valikko">&times;</button>
	<?php if ( ! empty( $i4m_tk_parents ) ) : ?>
		<div class="i4m-drawer-mega-grid">
			<?php foreach ( $i4m_tk_parents as $i4m_pid => $i4m_parent ) : ?>
				<section class="i4m-drawer-col">
					<h3><?php echo esc_html( $i4m_parent->title ); ?></h3>
					<?php if ( ! empty( $i4m_tk_children[ $i4m_pid ] ) ) : ?>
						<ul>
							<?php foreach ( $i4m_tk_children[ $i4m_pid ] as $i4m_child ) : ?>
								<?php
								$i4m_title  = $i4m_child->title ? $i4m_child->title : $i4m_child->post_title;
								$i4m_url    = $i4m_child->url ? $i4m_child->url : '#';
								$i4m_target = $i4m_child->target ? ' target="' . esc_attr( $i4m_child->target ) . '" rel="noopener"' : '';
								?>
								<li><a href="<?php echo esc_url( $i4m_url ); ?>"<?php echo $i4m_target; ?>><?php echo esc_html( $i4m_title ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php elseif ( ! empty( $i4m_parent->url ) ) : ?>
						<ul>
							<li><a href="<?php echo esc_url( $i4m_parent->url ); ?>"><?php echo esc_html( $i4m_parent->title ); ?></a></li>
						</ul>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<ul class="i4m-drawer-links">
			<li><a href="#i4m-services" data-fi="Palvelut" data-en="Services">Palvelut</a></li>
			<li><a href="#i4m-vision" data-fi="Yritys" data-en="Company">Yritys</a></li>
			<li><a href="#i4m-works" data-fi="Työt" data-en="Works">Työt</a></li>
			<li><a href="<?php echo esc_url( $home_url . 'tuotteet/' ); ?>" data-fi="Tuotteet" data-en="Products">Tuotteet</a></li>
			<li><a href="<?php echo esc_url( $home_url . 'yritys/kumppanuudet/' ); ?>" data-fi="Kumppanuudet" data-en="Partnerships">Kumppanuudet</a></li>
			<li><a href="<?php echo esc_url( $home_url . 'yritys/asiakkaat/' ); ?>" data-fi="Asiakkaat" data-en="Customers">Asiakkaat</a></li>
			<li><a href="<?php echo esc_url( $home_url . 'yritys/blogi/' ); ?>" data-fi="Blogi" data-en="Blog">Blogi</a></li>
			<li><a href="#i4m-footer" data-fi="Yhteys" data-en="Contact">Yhteys</a></li>
		</ul>
	<?php endif; ?>
	<div class="i4m-drawer-meta">
		<span><strong>i4ware Software</strong> &bull; Y-tunnus 2739594-6</span>
		<a href="mailto:info@i4ware.fi">info@i4ware.fi</a>
		<a href="tel:+358408200691">+358 40 820 0691</a>
	</div>
</div>

<main class="i4m-main">

	<!-- ======================================================================
	     SECTION 1: OBSIDIAN HERO
	     ====================================================================== -->
	<section class="i4m-hero" id="i4m-hero">
		<div class="i4m-container">
			<header class="i4m-topbar">
				<a href="<?php echo esc_url( $home_url ); ?>" class="i4m-wordmark">
					<?php echo esc_html( $i4m_site_name ); ?>
				</a>
				<div class="i4m-topbar-menu">
					<?php
					if ( function_exists( 'tk_render_mega_menu' ) ) {
						tk_render_mega_menu();
					}
					?>
					<nav class="i4m-lang-switcher" aria-label="Kielivalikko">
						<?php foreach ( $i4m_lang_items as $i4m_lang_item ) : ?>
							<a href="<?php echo esc_url( $i4m_lang_item['url'] ); ?>"
								class="i4m-lang-link<?php echo $i4m_lang_item['active'] ? ' is-active' : ''; ?>"
								data-lang-code="<?php echo esc_attr( $i4m_lang_item['code'] ); ?>"
								hreflang="<?php echo esc_attr( $i4m_lang_item['code'] ); ?>"
								title="<?php echo esc_attr( $i4m_lang_item['title'] ); ?>"
								<?php echo $i4m_lang_item['active'] ? 'aria-current="page"' : ''; ?>>
								<?php echo esc_html( $i4m_lang_item['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</nav>
				</div>
			</header>

			<div class="i4m-hero-body"<?php echo ( 'ar' === $lang ) ? ' dir="rtl"' : ''; ?>>
				<div class="i4m-ai-note ai-content-note"<?php echo ( 'ar' === $lang ) ? ' dir="rtl"' : ''; ?>
					data-fi="<?php echo esc_attr( $i4m_ai_defaults['fi'] ); ?>"
					data-en="<?php echo esc_attr( $i4m_ai_defaults['en'] ); ?>"
					data-ar="<?php echo esc_attr( $i4m_ai_defaults['ar'] ); ?>">
					<?php echo esc_html( $i4m_ai_note_text ); ?>
				</div>

				<h1 class="i4m-hero-title"><?php echo esc_html( $i4m_tagline ); ?></h1>

				<?php if ( $i4m_has_wp_post && ! is_front_page() && '' !== $i4m_page_title && 0 !== strcasecmp( $i4m_page_title, $i4m_tagline ) ) : ?>
					<h2 class="i4m-hero-page-title"><?php echo esc_html( $i4m_page_title ); ?></h2>
				<?php endif; ?>

				<?php if ( '' !== $i4m_page_content ) : ?>
					<div class="i4m-hero-content entry-content">
						<?php echo $i4m_page_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php if ( ! empty( $i4m_child_pages ) ) : ?>
							<ul class="child-pages">
								<?php foreach ( $i4m_child_pages as $i4m_child_page ) : ?>
									<li>
										<a href="<?php echo esc_url( get_permalink( $i4m_child_page->ID ) ); ?>">
											<?php echo esc_html( $i4m_child_page->post_title ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<p class="i4m-hero-lead"
						data-fi="<?php echo esc_attr( $i4m_fallback_leads['fi'] ); ?>"
						data-en="<?php echo esc_attr( $i4m_fallback_leads['en'] ); ?>"
						data-ar="<?php echo esc_attr( $i4m_fallback_leads['ar'] ); ?>">
						<?php echo esc_html( $i4m_fallback_lead ); ?>
					</p>
				<?php endif; ?>
			</div>

			<div class="i4m-hero-bottom">
				<div class="i4m-hero-action"<?php echo ( 'ar' === $lang ) ? ' dir="rtl"' : ''; ?>>
					<a href="<?php echo esc_url( $i4m_blog_url ); ?>" class="i4m-arrow-link">
						<span data-fi="<?php echo esc_attr( $i4m_blog_cta_defaults['fi'] ); ?>"
							data-en="<?php echo esc_attr( $i4m_blog_cta_defaults['en'] ); ?>"
							data-ar="<?php echo esc_attr( $i4m_blog_cta_defaults['ar'] ); ?>">
							<?php echo esc_html( $i4m_blog_cta_text ); ?>
						</span>
						<span class="i4m-long-arrow" aria-hidden="true">
							<svg width="46" height="12" viewBox="0 0 46 12" fill="none" stroke="currentColor" stroke-width="1.2"<?php echo ( 'ar' === $lang ) ? ' style="transform: scaleX(-1);"' : ''; ?>>
								<line x1="0" y1="6" x2="44" y2="6" />
								<polyline points="39,1.5 44.5,6 39,10.5" />
							</svg>
						</span>
					</a>
				</div>

				<div class="i4m-hero-bleed-media">
					<img src="<?php echo esc_url( $i4m_hero_img_url ); ?>"
						alt="<?php echo esc_attr( $i4m_hero_img_alt ); ?>" loading="eager" />
				</div>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 2: LIGHT EDITORIAL CANVAS (Ice Block • 3D Swirl • Stone Card)
	     ====================================================================== -->
	<section class="i4m-editorial-section" id="i4m-vision">
		<!-- Top-left Ice-Slate Band overlapping beneath B&W Hero Media -->
		<div class="i4m-ice-band-wrap">
			<div class="i4m-ice-block"<?php echo ( 'ar' === $lang ) ? ' dir="rtl"' : ''; ?>>
				<h2 data-fi="<?php echo esc_attr( $i4m_custom_hero_titles['fi'] ); ?>"
					data-en="<?php echo esc_attr( $i4m_custom_hero_titles['en'] ); ?>"
					data-ar="<?php echo esc_attr( $i4m_custom_hero_titles['ar'] ); ?>">
					<?php echo esc_html( $i4m_ice_hero_title ); ?>
				</h2>
				<p data-fi="<?php echo esc_attr( $i4m_custom_hero_texts['fi'] ); ?>"
					data-en="<?php echo esc_attr( $i4m_custom_hero_texts['en'] ); ?>"
					data-ar="<?php echo esc_attr( $i4m_custom_hero_texts['ar'] ); ?>">
					<?php echo nl2br( esc_html( $i4m_ice_hero_text ) ); ?>
				</p>
				<a href="<?php echo esc_url( $i4m_ice_hero_btn_url ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					class="i4m-ice-btn">
					<span data-fi="<?php echo esc_attr( $i4m_custom_hero_btn_texts['fi'] ); ?>"
						data-en="<?php echo esc_attr( $i4m_custom_hero_btn_texts['en'] ); ?>"
						data-ar="<?php echo esc_attr( $i4m_custom_hero_btn_texts['ar'] ); ?>">
						<?php echo esc_html( $i4m_ice_hero_btn_text ); ?>
					</span>
					<span aria-hidden="true"><?php echo ( 'ar' === $lang ) ? '&larr;' : '&rarr;'; ?></span>
				</a>
			</div>
			<div></div>
		</div>

		<!-- Asymmetric 3D Swirl + Overlapping Warm Stone Card -->
		<div class="i4m-container">
			<div class="i4m-vision-stage">
				<div class="i4m-swirl-art">
					<img src="<?php echo esc_url( $i4m_editorial_img_url ); ?>"
						alt="<?php echo esc_attr( $i4m_editorial_img_alt ); ?>" loading="lazy" />
				</div>

				<div class="i4m-stone-card" id="i4m-stone-card" role="button" tabindex="0" aria-expanded="false">
					<span class="i4m-stone-plus" aria-hidden="true"></span>
					<div>
						<h3 class="i4m-stone-title"
							data-fi="Visiosta käytännön teoiksi."
							data-en="From vision into tangible action.">
							Visiosta käytännön teoiksi.
						</h3>

						<div class="i4m-stone-details">
							<div class="i4m-process-grid">
								<div class="i4m-process-item">
									<strong data-fi="01. Strategia &amp; määrittely" data-en="01. Strategy &amp; Discovery">01. Strategia &amp; määrittely</strong>
									<span data-fi="Perehdymme liiketoimintaanne, asiakkaisiinne ja tavoitteisiin ennen ensimmäistäkään koodiriviä."
										data-en="We analyze your business model, customers, and objectives before writing a single line of code.">
										Perehdymme liiketoimintaanne, asiakkaisiinne ja tavoitteisiin ennen ensimmäistäkään koodiriviä.
									</span>
								</div>
								<div class="i4m-process-item">
									<strong data-fi="02. Design &amp; arkkitehtuuri" data-en="02. Design &amp; Architecture">02. Design &amp; arkkitehtuuri</strong>
									<span data-fi="Selkeä pohjoismainen käyttökokemus ja kestävä tekninen perusta pilveen, WordPressiin tai Jiraan."
										data-en="Clean Nordic user experience paired with a resilient architecture for Cloud, WordPress, or Jira.">
										Selkeä pohjoismainen käyttökokemus ja kestävä tekninen perusta pilveen, WordPressiin tai Jiraan.
									</span>
								</div>
								<div class="i4m-process-item">
									<strong data-fi="03. Kehitys &amp; tekoäly" data-en="03. Engineering &amp; AI">03. Kehitys &amp; tekoäly</strong>
									<span data-fi="Ketterä toteutus React-, Laravel-, PHP-, OpenAI- ja Gemini-teknologioilla sekä Fish Audio -ääniratkaisuilla."
										data-en="Agile delivery with React, Laravel, PHP, OpenAI, Gemini, and interactive AI audio assistants.">
										Ketterä toteutus React-, Laravel-, PHP-, OpenAI- ja Gemini-teknologioilla sekä Fish Audio -ääniratkaisuilla.
									</span>
								</div>
								<div class="i4m-process-item">
									<strong data-fi="04. Julkaisu &amp; kasvu" data-en="04. Launch &amp; Growth">04. Julkaisu &amp; kasvu</strong>
									<span data-fi="Huippunopea Leaseweb-hostaus Amsterdamissa, tietoturvapäivitykset ja jatkuva kehityskumppanuus."
										data-en="High-speed Leaseweb Amsterdam hosting, security maintenance, and continuous growth partnership.">
										Huippunopea Leaseweb-hostaus Amsterdamissa, tietoturvapäivitykset ja jatkuva kehityskumppanuus.
									</span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 3: TYÖT (Selected Works / Products Showcase)
	     ====================================================================== -->
	<section class="i4m-works-section" id="i4m-works">
		<div class="i4m-container">
			<h2 class="i4m-section-heading" data-fi="Työt" data-en="Works">Työt</h2>

			<div class="i4m-works-grid">
				<!-- Case 1 -->
				<a href="https://marketplace.atlassian.com/apps/3844312374/timesheet-for-jira-for-railroad" target="_blank" rel="noopener noreferrer" class="i4m-work-card">
					<div class="i4m-work-visual bg-obsidian<?php echo ! empty( $i4m_work_images[1]['url'] ) ? ' has-custom-img' : ''; ?>">
						<?php if ( ! empty( $i4m_work_images[1]['url'] ) ) : ?>
							<img src="<?php echo esc_url( $i4m_work_images[1]['url'] ); ?>" alt="<?php echo esc_attr( $i4m_work_images[1]['alt'] ?: 'Timesheet for Jira' ); ?>" class="i4m-work-bg-img" loading="lazy" />
						<?php endif; ?>
						<span class="i4m-work-tag">ATLASSIAN MARKETPLACE</span>
						<span class="i4m-work-visual-title">Timesheet for Jira<br/>Railroad · Healthcare · Cities</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Timesheet for Jira -tuoteperhe" data-en="Timesheet for Jira Suite">Timesheet for Jira -tuoteperhe</h3>
							<p class="i4m-work-desc" data-fi="Yritystason työajanseuranta ja tuntiraportointi rautatie-, terveydenhuolto- ja kuntasektorille Jira Cloudiin." data-en="Enterprise time tracking and worklog reporting for Railroad, Healthcare, and Cities on Jira Cloud.">Yritystason työajanseuranta ja tuntiraportointi rautatie-, terveydenhuolto- ja kuntasektorille Jira Cloudiin.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 2 -->
				<a href="<?php echo esc_url( $home_url . 'tuotteet/i4ware-ai-assistant-reaaliaikainen-chat/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-ice<?php echo ! empty( $i4m_work_images[2]['url'] ) ? ' has-custom-img' : ''; ?>">
						<?php if ( ! empty( $i4m_work_images[2]['url'] ) ) : ?>
							<img src="<?php echo esc_url( $i4m_work_images[2]['url'] ); ?>" alt="<?php echo esc_attr( $i4m_work_images[2]['alt'] ?: 'i4ware AI Avatar' ); ?>" class="i4m-work-bg-img" loading="lazy" />
						<?php endif; ?>
						<span class="i4m-work-tag" data-fi="TEKOÄLY &amp; AVATAR" data-en="AI &amp; VOICE AVATAR">TEKOÄLY &amp; AVATAR</span>
						<span class="i4m-work-visual-title">i4ware AI Avatar<br/>OpenAI · Gemini · Fish Audio</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Puhuva AI-avatar &amp; B2B-automaatio" data-en="Talking AI Avatar &amp; B2B Automation">Puhuva AI-avatar &amp; B2B-automaatio</h3>
							<p class="i4m-work-desc" data-fi="Räätälöidyt tekoälyavustajat, ääneen reagoivat avatarit ja yrityskohtaiset hash-tarjouskokemukset." data-en="Tailored AI assistants, audio-reactive animated avatars, and personalized company offer flows.">Räätälöidyt tekoälyavustajat, ääneen reagoivat avatarit ja yrityskohtaiset hash-tarjouskokemukset.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 3 -->
				<a href="<?php echo esc_url( $home_url . 'tuotteet/i4ware-sdk/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-stone<?php echo ! empty( $i4m_work_images[3]['url'] ) ? ' has-custom-img' : ''; ?>">
						<?php if ( ! empty( $i4m_work_images[3]['url'] ) ) : ?>
							<img src="<?php echo esc_url( $i4m_work_images[3]['url'] ); ?>" alt="<?php echo esc_attr( $i4m_work_images[3]['alt'] ?: 'i4ware SDK' ); ?>" class="i4m-work-bg-img" loading="lazy" />
						<?php endif; ?>
						<span class="i4m-work-tag">LOW-CODE &amp; SAAS</span>
						<span class="i4m-work-visual-title">i4ware SDK &amp;<br/>Laskutuspilvi</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="i4ware SDK &amp; Pilvialustat" data-en="i4ware SDK &amp; Cloud Platforms">i4ware SDK &amp; Pilvialustat</h3>
							<p class="i4m-work-desc" data-fi="Nopea low-code-sovelluskehitysalusta, API-integraatiot ja PDF-laskutuksen pilvipalvelu." data-en="Rapid low-code application platform, API integrations, and automated PDF invoicing cloud.">Nopea low-code-sovelluskehitysalusta, API-integraatiot ja PDF-laskutuksen pilvipalvelu.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 4 -->
				<a href="<?php echo esc_url( $home_url . 'palvelut/web-hotellipalvelu-wordpress-ja-open-source-php-sovellusten-hostaus/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-cyan-deep<?php echo ! empty( $i4m_work_images[4]['url'] ) ? ' has-custom-img' : ''; ?>">
						<?php if ( ! empty( $i4m_work_images[4]['url'] ) ) : ?>
							<img src="<?php echo esc_url( $i4m_work_images[4]['url'] ); ?>" alt="<?php echo esc_attr( $i4m_work_images[4]['alt'] ?: 'Web Hosting & WordPress Studio' ); ?>" class="i4m-work-bg-img" loading="lazy" />
						<?php endif; ?>
						<span class="i4m-work-tag">INFRASTRUCTURE &amp; WP</span>
						<span class="i4m-work-visual-title">Leaseweb Hosting &amp;<br/>WordPress Studio</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Web-hotelli &amp; WordPress-kehitys" data-en="Web Hosting &amp; WordPress Studio">Web-hotelli &amp; WordPress-kehitys</h3>
							<p class="i4m-work-desc" data-fi="SSL Grade A+ -web-hotelli Amsterdamissa (20 €/kk + ALV) sekä räätälöidyt teemat ja lisäosat." data-en="SSL Grade A+ hosting in Amsterdam (€20/mo + VAT) alongside bespoke WordPress engineering.">SSL Grade A+ -web-hotelli Amsterdamissa (20 €/kk + ALV) sekä räätälöidyt teemat ja lisäosat.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 5 -->
				<a href="<?php echo esc_url( $home_url . 'pelit/' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-violet-noir<?php echo ! empty( $i4m_work_images[5]['url'] ) ? ' has-custom-img' : ''; ?>">
						<?php if ( ! empty( $i4m_work_images[5]['url'] ) ) : ?>
							<img src="<?php echo esc_url( $i4m_work_images[5]['url'] ); ?>" alt="<?php echo esc_attr( $i4m_work_images[5]['alt'] ?: 'Game Development & Gamification' ); ?>" class="i4m-work-bg-img" loading="lazy" />
						<?php endif; ?>
						<span class="i4m-work-tag" data-fi="PELIT &amp; PELILLISTÄMINEN" data-en="GAMES &amp; GAMIFICATION">PELIT &amp; PELILLISTÄMINEN</span>
						<span class="i4m-work-visual-title">Interactive Games &amp;<br/>Brand Experiences</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Pelikehitys &amp; Pelillistäminen" data-en="Game Development &amp; Gamification">Pelikehitys &amp; Pelillistäminen</h3>
							<p class="i4m-work-desc" data-fi="Selainpelit, interaktiiviset kampanjapelit ja tekoälyllä rikastetut brändikokemukset." data-en="Browser games, interactive campaign experiences, and AI-powered brand gamification.">Selainpelit, interaktiiviset kampanjapelit ja tekoälyllä rikastetut brändikokemukset.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>

				<!-- Case 6 -->
				<a href="<?php echo esc_url( $home_url . '#paypal-advertising' ); ?>" class="i4m-work-card">
					<div class="i4m-work-visual bg-slate<?php echo ! empty( $i4m_work_images[6]['url'] ) ? ' has-custom-img' : ''; ?>">
						<?php if ( ! empty( $i4m_work_images[6]['url'] ) ) : ?>
							<img src="<?php echo esc_url( $i4m_work_images[6]['url'] ); ?>" alt="<?php echo esc_attr( $i4m_work_images[6]['alt'] ?: 'Ad Spaces & Support Payments' ); ?>" class="i4m-work-bg-img" loading="lazy" />
						<?php endif; ?>
						<span class="i4m-work-tag" data-fi="KUMPPANUUS &amp; MAKSUT" data-en="PARTNERSHIPS &amp; PAYMENTS">KUMPPANUUS &amp; MAKSUT</span>
						<span class="i4m-work-visual-title">Stripe · Google Pay ·<br/>PayPal Checkout</span>
					</div>
					<div class="i4m-work-meta-row">
						<div>
							<h3 class="i4m-work-title" data-fi="Mainospaikat &amp; Tukimaksut" data-en="Ad Spaces &amp; Support Payments">Mainospaikat &amp; Tukimaksut</h3>
							<p class="i4m-work-desc" data-fi="Kaupallinen mainosnäkyvyys ja projektien tukeminen turvallisesti Stripellä, Google Paylla ja PayPalilla." data-en="Commercial ad placements and project support with automated VAT calculation and PDF receipts.">Kaupallinen mainosnäkyvyys ja projektien tukeminen turvallisesti Stripellä, Google Paylla ja PayPalilla.</p>
						</div>
						<span class="i4m-work-arrow" aria-hidden="true">&rarr;</span>
					</div>
				</a>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 4: PALVELUT (Minimalist Expandable Editorial Index)
	     ====================================================================== -->
	<section class="i4m-services-section" id="i4m-services">
		<div class="i4m-container">
			<h2 class="i4m-section-heading" data-fi="Palvelut" data-en="Services">Palvelut</h2>

			<div class="i4m-services-list">
				<div class="i4m-service-row is-open">
					<button type="button" class="i4m-service-trigger" aria-expanded="true">
						<span class="i4m-service-name" data-fi="Ohjelmistokehitys &amp; Integraatiot" data-en="Software Engineering &amp; Integrations">Ohjelmistokehitys &amp; Integraatiot</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Räätälöidyt verkkosovellukset, SaaS-alustat, Laravel-, React-, Node.js- ja PHP-ratkaisut sekä luotettavat ERP-, CRM- ja API-integraatiot."
							data-en="Custom web applications, SaaS platforms, Laravel, React, Node.js, and PHP solutions alongside rock-solid ERP, CRM, and API integrations.">
							Räätälöidyt verkkosovellukset, SaaS-alustat, Laravel-, React-, Node.js- ja PHP-ratkaisut sekä luotettavat ERP-, CRM- ja API-integraatiot.
						</p>
						<a href="<?php echo esc_url( $home_url . 'palvelut/' ); ?>" data-fi="Lue lisää palveluista →" data-en="Explore services →">Lue lisää palveluista &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Tekoälyratkaisut &amp; AI-avatarit" data-en="AI Solutions &amp; Talking Avatars">Tekoälyratkaisut &amp; AI-avatarit</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="OpenAI-, Google Gemini- ja Fish Audio -pohjaiset myynti- ja asiakaspalveluavustajat, B2B-markkinointiautomaatio ja yrityskohtaiset tietopohjat."
							data-en="OpenAI, Google Gemini, and Fish Audio powered sales and customer service avatars, B2B outreach automation, and private knowledge bases.">
							OpenAI-, Google Gemini- ja Fish Audio -pohjaiset myynti- ja asiakaspalveluavustajat, B2B-markkinointiautomaatio ja yrityskohtaiset tietopohjat.
						</p>
						<a href="<?php echo esc_url( $home_url . 'tuotteet/i4ware-ai-assistant-reaaliaikainen-chat/' ); ?>" data-fi="Tutustu AI-ratkaisuihin →" data-en="Discover AI solutions →">Tutustu AI-ratkaisuihin &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Atlassian Marketplace &amp; Jira-konsultointi" data-en="Atlassian Marketplace &amp; Jira Consulting">Atlassian Marketplace &amp; Jira-konsultointi</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Timesheet for Jira -sovellukset (Railroad, Healthcare, Cities) sekä räätälöidyt Atlassian Forge -laajennukset vaativiin yritysympäristöihin."
							data-en="Timesheet for Jira apps (Railroad, Healthcare, Cities) and bespoke Atlassian Forge extensions for demanding enterprise workflows.">
							Timesheet for Jira -sovellukset (Railroad, Healthcare, Cities) sekä räätälöidyt Atlassian Forge -laajennukset vaativiin yritysympäristöihin.
						</p>
						<a href="https://marketplace.atlassian.com/search?query=i4ware" target="_blank" rel="noopener noreferrer" data-fi="Avaa Atlassian Marketplace →" data-en="Open Atlassian Marketplace →">Avaa Atlassian Marketplace &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Verkkopalvelut, WordPress &amp; Web-hotelli" data-en="Web Services, WordPress &amp; Managed Hosting">Verkkopalvelut, WordPress &amp; Web-hotelli</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Huippunopeat WordPress-sivustot, räätälöidyt teemat ja lisäosat sekä tietoturvallinen Leaseweb Amsterdam -web-hotelli (20 €/kk + ALV)."
							data-en="High-performance WordPress sites, custom themes and plugins, plus secure Leaseweb Amsterdam hosting (€20/month + VAT).">
							Huippunopeat WordPress-sivustot, räätälöidyt teemat ja lisäosat sekä tietoturvallinen Leaseweb Amsterdam -web-hotelli (20 €/kk + ALV).
						</p>
						<a href="<?php echo esc_url( $home_url . 'palvelut/wordpress-kehitys/' ); ?>" data-fi="Katso WordPress-kehitys →" data-en="View WordPress development →">Katso WordPress-kehitys &rarr;</a>
					</div>
				</div>

				<div class="i4m-service-row">
					<button type="button" class="i4m-service-trigger" aria-expanded="false">
						<span class="i4m-service-name" data-fi="Pelikehitys, Design &amp; Kumppanuudet" data-en="Game Development, Design &amp; Partnerships">Pelikehitys, Design &amp; Kumppanuudet</span>
						<span class="i4m-service-plus" aria-hidden="true">+</span>
					</button>
					<div class="i4m-service-panel">
						<p data-fi="Interaktiiviset selainpelit, pelillistetyt markkinointikokemukset, brändisuunnittelu sekä kaupalliset mainos- ja tukikumppanuudet."
							data-en="Interactive browser games, gamified marketing experiences, brand design, and commercial advertising &amp; sponsorship partnerships.">
							Interaktiiviset selainpelit, pelillistetyt markkinointikokemukset, brändisuunnittelu sekä kaupalliset mainos- ja tukikumppanuudet.
						</p>
						<a href="<?php echo esc_url( $home_url . 'yritys/yhteystiedot-ja-tiimi/' ); ?>" data-fi="Pyydä tarjous →" data-en="Request a quote →">Pyydä tarjous &rarr;</a>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ======================================================================
	     SECTION 5: OBSIDIAN FOOTER (Matches Screenshot 3)
	     ====================================================================== -->
	<footer class="i4m-footer" id="i4m-footer">
		<!-- Subtle Giant Monogram Watermark in Bottom-Left -->
		<svg class="i4m-footer-watermark" viewBox="0 0 200 200" fill="#ffffff" aria-hidden="true">
			<path d="M24 176 L72 44 L104 44 L56 176 Z"/>
			<path d="M84 176 L132 44 L164 44 L116 176 Z"/>
			<path d="M144 176 L166 116 L192 176 Z"/>
		</svg>

		<div class="i4m-container">
			<div class="i4m-footer-top-row">
				<a href="<?php echo esc_url( $home_url . 'yritys/yhteystiedot-ja-tiimi/' ); ?>" class="i4m-footer-cta-link">
					<span data-fi="Toteuta visiosi" data-en="Realize your vision">Toteuta visiosi</span>
					<span class="i4m-footer-cta-arrow" aria-hidden="true">
						<svg width="38" height="22" viewBox="0 0 38 22" fill="none" stroke="currentColor" stroke-width="1.8">
							<line x1="0" y1="11" x2="35" y2="11" />
							<polyline points="26,2 36,11 26,20" />
						</svg>
					</span>
				</a>

				<a href="mailto:info@i4ware.fi?subject=Tarjouspyynt%C3%B6%20%E2%80%94%20i4ware%20Software" class="i4m-footer-contact-btn"
					data-fi="Ota yhteyttä" data-en="Contact us">
					Ota yhteyttä
				</a>
			</div>

			<p class="i4m-footer-capabilities"
				data-fi="Ohjelmistokehitys · Atlassian Marketplace (Jira) · Integraatiot ja API-alustat · Verkkopalvelut ja WordPress · Tekoälyratkaisut · Design · Pelikehitys · Web-hotellipalvelu · Ratkaisu- ja teknologiakonsultointi"
				data-en="Software Engineering · Atlassian Marketplace (Jira) · Integrations &amp; API Platforms · Web Services &amp; WordPress · AI Solutions · Design · Game Development · Managed Web Hosting · Technology Consulting">
				Ohjelmistokehitys · Atlassian Marketplace (Jira) · Integraatiot ja API-alustat · Verkkopalvelut ja WordPress · Tekoälyratkaisut · Design · Pelikehitys · Web-hotellipalvelu · Ratkaisu- ja teknologiakonsultointi
			</p>

			<div class="i4m-footer-grid">
				<div>
					<ul class="i4m-footer-nav"<?php echo ( 'ar' === $lang ) ? ' dir="rtl"' : ''; ?>>
						<?php foreach ( $i4m_footer_links as $i4m_fl ) : ?>
							<li>
								<a href="<?php echo esc_url( $i4m_fl['url'] ); ?>"
									data-fi="<?php echo esc_attr( $i4m_fl['defaults']['fi'] ); ?>"
									data-en="<?php echo esc_attr( $i4m_fl['defaults']['en'] ); ?>"
									data-ar="<?php echo esc_attr( $i4m_fl['defaults']['ar'] ); ?>">
									<?php echo esc_html( $i4m_resolve_pll_label( $i4m_fl['defaults'] ) ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="i4m-footer-locations">
					<div class="i4m-location-item">
						<h4>Tampere</h4>
						<p>i4ware Software<br/>Y-tunnus 2739594-6</p>
					</div>
					<div class="i4m-location-item">
						<h4 data-fi="Yhteystiedot" data-en="Direct Contact">Yhteystiedot</h4>
						<p><a href="mailto:info@i4ware.fi">info@i4ware.fi</a><br/><a href="tel:+358408200691">+358 40 820 0691</a></p>
					</div>
					<div class="i4m-location-item">
						<h4>Atlassian Marketplace</h4>
						<p><a href="https://marketplace.atlassian.com/search?query=i4ware" target="_blank" rel="noopener noreferrer">Railroad · Healthcare · Cities</a></p>
					</div>
				</div>
			</div>
		</div>
	</footer>
</main>

<script src="<?php echo esc_url( $theme_uri . '/assets/js/media-layout.js?ver=' . $ver ); ?>" defer></script>
<?php wp_footer(); ?>
</body>
</html>
