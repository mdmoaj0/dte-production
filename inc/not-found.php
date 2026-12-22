<?php
/**
 * Designed 404 page. Uses the same header, hero, and footer as the public site.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Send the branded page-not-found document.
 */
function dte_render_not_found() {
	$path = function_exists( 'dte_request_path' ) ? rtrim( dte_request_path(), '/' ) : '';
	if ( $path === '/emerald-coast' || $path === '/emeraldcoast' ) {
		nocache_headers();
		wp_redirect( home_url( '/panama-city' ), 301 );
		exit;
	}

	$html     = '';
	$location = dte_not_found_location();
	if ( $location ) {
		$html = dte_location_404_document( $location );
	}
	if ( $html === '' ) {
		$html = dte_not_found_document();
	}
	if ( function_exists( 'dte_enhance_html' ) ) {
		$html = dte_enhance_html( $html );
	}
	if ( $location && function_exists( 'dte_apply_location_widgets' ) ) {
		$html = dte_apply_location_widgets( $html, $location );
	}
	if ( $location && function_exists( 'dte_location_apply_directory_social' ) ) {
		$html = dte_location_apply_directory_social( $html, $location );
	}
	if ( $location && function_exists( 'dte_location_apply_greater_cleveland_fixes' ) ) {
		$html = dte_location_apply_greater_cleveland_fixes( $html, $location, '' );
		$gc_slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
		if ( 'greater-cleveland' === $gc_slug ) {
			$html = preg_replace(
				'#(https?://(?:www\.)?dogtrainingelite\.com)?/cleveland/privacy-policy\b#i',
				'$1/greater-cleveland/privacy-policy',
				$html
			);
			$html = is_string( $html ) ? $html : '';
		}
	}
	// Master list #6 — 404 pages must not advertise corporate LocalBusiness schema.
	$html = dte_not_found_strip_business_schema( $html );
	dte_send_html( $html, 404 );
}

/**
 * Remove LocalBusiness JSON-LD from 404 documents.
 *
 * @param string $html 404 HTML.
 * @return string
 */
function dte_not_found_strip_business_schema( $html ) {
	if ( ! is_string( $html ) || $html === '' || false === stripos( $html, 'LocalBusiness' ) ) {
		return $html;
	}
	$out = preg_replace(
		'#<script\b[^>]*type=(["\'])application/ld\+json\1[^>]*>\s*\{[\s\S]*?LocalBusiness[\s\S]*?\}\s*</script>#i',
		'',
		$html
	);
	return is_string( $out ) ? $out : $html;
}

/**
 * Location record for this 404, when the missing URL is under a studio path.
 *
 * @return array<string, mixed>|null
 */
function dte_not_found_location() {
	if ( ! function_exists( 'dte_match_location_prefix' ) || ! function_exists( 'dte_request_path' ) ) {
		return null;
	}

	$match = dte_match_location_prefix( dte_request_path() );
	if ( ! $match ) {
		return null;
	}

	return $match['location'];
}

/**
 * Live location 404 chrome, with menu links pointed at this studio.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_404_document( $location ) {
	$file = get_template_directory() . '/site/404-location.html';
	if ( ! is_readable( $file ) ) {
		return '';
	}

	$html = file_get_contents( $file );
	if ( ! is_string( $html ) || $html === '' ) {
		return '';
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' && ! empty( $location['path'] ) ) {
		$slug = trim( (string) $location['path'], '/' );
	}
	if ( $slug === '' ) {
		return $html;
	}

	$city  = trim( (string) $location['city'] );
	$state = strtoupper( trim( (string) $location['state'] ) );
	$name  = trim( (string) $location['name'] );
	$place = function_exists( 'dte_location_public_place' ) ? dte_location_public_place( $location ) : trim( $city . ( $state !== '' ? ', ' . $state : '' ) );
	if ( $name === '' ) {
		$name = 'Dog Training Elite ' . $city;
	}
	if ( $place === '' ) {
		$place = $city;
	}

	$html = str_replace(
		array(
			'/phoenix/',
			'href="/phoenix"',
			"href='/phoenix'",
			'content="/phoenix"',
			'Dog Training Elite in Phoenix, AZ',
			'Dog Training Elite Phoenix',
			'Arizona - Phoenix',
			'Phoenix, AZ',
		),
		array(
			'/' . $slug . '/',
			'href="/' . $slug . '"',
			"href='/" . $slug . "'",
			'content="/' . $slug . '"',
			'Dog Training Elite in ' . $place,
			$name,
			( $state !== '' ? $state . ' - ' : '' ) . $city,
			$place,
		),
		$html
	);
	$html = str_replace( 'Phoenix', $city !== '' ? $city : $name, $html );

	$phone = trim( (string) $location['phone'] );
	if ( $phone !== '' ) {
		$tel  = preg_replace( '/[^\d+]/', '', $phone );
		$html = str_replace( '480-277-6659', $phone, $html );
		if ( $tel !== '' ) {
			$html = str_replace( 'tel:480-277-6659', 'tel:' . $tel, $html );
		}
	}

	return $html;
}

/**
 * Full HTML document for a missing page.
 *
 * @return string
 */
function dte_not_found_document() {
	$file = get_template_directory() . '/site/404.html';
	if ( is_readable( $file ) ) {
		$html = file_get_contents( $file );
		if ( is_string( $html ) && $html !== '' ) {
			return dte_not_found_personalize( $html );
		}
	}

	return dte_not_found_fallback_document();
}

/**
 * Point the saved 404 form fields at the missing URL, as the live site does.
 *
 * @param string $html Saved national 404 document.
 * @return string
 */
function dte_not_found_personalize( $html ) {
	$path = function_exists( 'dte_request_path' ) ? dte_request_path() : '/404';
	if ( ! is_string( $path ) || $path === '' || $path === '/' || strpbrk( $path, "\"'<>" ) !== false ) {
		$path = '/404';
	}

	return str_replace(
		array(
			'data-form-info="Form_4_/404"',
			'name="url" value="/404"',
			'data-furl="404"',
		),
		array(
			'data-form-info="Form_4_' . esc_attr( $path ) . '"',
			'name="url" value="' . esc_attr( $path ) . '"',
			'data-furl="' . esc_attr( trim( $path, '/' ) ) . '"',
		),
		$html
	);
}

/**
 * Older stand-in used when the saved 404 document is missing.
 *
 * @return string
 */
function dte_not_found_fallback_document() {
	ob_start();
	get_template_part( 'template-parts/about/header' );
	$head = ob_get_clean();

	ob_start();
	get_template_part( 'template-parts/about/main-open' );
	get_template_part( 'template-parts/about/hero' );
	$hero = ob_get_clean();

	$hero = str_replace(
		array(
			'<li class="breadcrumb-item active" aria-current="page">About Us</li>',
			'<h2 class="heading h1"> About Us </h2>',
			'<h2 class="sub subheading "> Dog Training Elite </h2>',
			'href="/locations"><span class="text">Locations</span><i class="fa-sharp fa-solid fa-location-dot"></i>',
			'href="/pricing">Pricing</a>',
			'data-form-info="Form_4_/about"',
			'name="url" value="/about"',
		),
		array(
			'<li class="breadcrumb-item active" aria-current="page">Page not found</li>',
			'<h2 class="heading h1"> Page not found </h2>',
			'<h2 class="sub subheading "> Let\'s find the right page </h2>',
			'href="/"><span class="text">Home</span><i class="fa-sharp fa-solid fa-house"></i>',
			'href="/locations">Locations</a>',
			'data-form-info="Form_4_/404"',
			'name="url" value=""',
		),
		$hero
	);

	ob_start();
	echo dte_not_found_links_html();
	get_template_part( 'template-parts/about/main-close' );
	get_template_part( 'template-parts/about/footer' );
	$rest = ob_get_clean();

	$head = str_replace(
		array(
			'<title>Best In-Home Dog Training. DTE</title>',
			'content="Best In-Home Dog Training. DTE"',
			'content="Dog Training Elite is proud to offer the best in-home dog training. Learn more about our team and services!"',
			'property="og:url" content="/about"',
		),
		array(
			'<title>Page not found. Dog Training Elite</title>',
			'content="Page not found. Dog Training Elite"',
			'content="That page is not on this site. Head home, find a location, or request a free assessment."',
			'property="og:url" content=""',
		),
		$head
	);

	if ( false === strpos( $head, 'name="robots"' ) ) {
		$head = preg_replace( '/<\/title>/', '</title><meta name="robots" content="noindex" />', $head, 1 );
	}

	return $head . $hero . $rest;
}

/**
 * Link row under the hero, using the site's section and button styles.
 *
 * @return string
 */
function dte_not_found_links_html() {
	$base = '';
	$location = dte_not_found_location();
	if ( $location && function_exists( 'dte_location_public_slug' ) ) {
		$slug = dte_location_public_slug( $location );
		if ( $slug !== '' ) {
			$base = '/' . $slug;
		}
	}

	return '<section> <div class="container"> <div class="row"> <div class="col-12 wi-icon-heading "> <i class="icon fa-sharp fa-light fa-map-location-dot " style="--icon-size:2.8125rem"></i> <h2 class="heading "> Where would you like to go? </h2> <h3 class="subheading sub h2"> Popular pages </h3> <div class="content empty-d-none"> <p>The link may be out of date, or the page may have moved. Start from one of these pages, or request a free assessment above.</p> </div> </div> </div> <div class="row"> <div class="col-12"> <div class="btns-col justify-content-center" style="gap:1.12rem"> <a class="btn btn-primary   " href="' . esc_url( $base !== '' ? $base : '/' ) . '">Home</a> <a class="btn btn-secondary   " href="/locations">Locations</a> <a class="btn btn-secondary   " href="' . esc_url( $base . '/training' ) . '">Training</a> <a class="btn btn-secondary   " href="' . esc_url( $base . '/about' ) . '">About</a> <a class="btn btn-secondary   " href="' . esc_url( $base . '/contact' ) . '">Contact</a> </div> </div> </div> </div> </section> ';
}
