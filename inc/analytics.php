<?php
/**
 * New DTE Website GA4 mapping (corporate G-HPMBELEV0X).
 *
 * Location G- IDs live in inc/analytics-locations.json. Strips Ninthroot
 * GTM-P59BWML and G-Z0LBF0W6QT. Does not inject the Nov 19 test container.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Parsed inc/analytics-locations.json.
 *
 * @return array<string, mixed>
 */
function dte_analytics_config() {
	static $config = null;
	if ( is_array( $config ) ) {
		return $config;
	}

	$path = get_template_directory() . '/inc/analytics-locations.json';
	$raw  = is_readable( $path ) ? file_get_contents( $path ) : '';
	$data = is_string( $raw ) && $raw !== '' ? json_decode( $raw, true ) : null;
	$config = is_array( $data ) ? $data : array();

	return $config;
}

/**
 * Corporate .com measurement ID. Uma, 19 Nov 2026.
 *
 * @return string
 */
function dte_ga4_corporate_measurement_id() {
	$config = dte_analytics_config();
	$id     = isset( $config['corporate']['measurement_id'] ) ? (string) $config['corporate']['measurement_id'] : '';

	return $id !== '' ? $id : 'G-HPMBELEV0X';
}

/**
 * New GTM container in account 6322554634.
 *
 * Empty until that container exists. Do not put GTM-W8Q93ZN5 here.
 *
 * @return string
 */
function dte_gtm_website_container_id() {
	$config = dte_analytics_config();

	return isset( $config['corporate']['gtm_id'] ) ? (string) $config['corporate']['gtm_id'] : '';
}

/**
 * Microsoft Clarity project ID.
 *
 * @return string
 */
function dte_clarity_project_id() {
	$config = dte_analytics_config();
	$id     = isset( $config['corporate']['clarity_id'] ) ? trim( (string) $config['corporate']['clarity_id'] ) : '';

	return preg_match( '/^[a-z0-9]+$/i', $id ) ? $id : '';
}

/**
 * Test / legacy IDs that must not be injected.
 *
 * @return string[]
 */
function dte_analytics_blocked_ids() {
	$config = dte_analytics_config();
	$ids    = isset( $config['blocked'] ) && is_array( $config['blocked'] ) ? $config['blocked'] : array();
	$ids    = array_values( array_filter( array_map( 'strtoupper', array_map( 'strval', $ids ) ) ) );
	$always = array( 'GTM-W8Q93ZN5', 'G-RVYGLQ3P87', 'GTM-W5L6R523', 'GTM-P59BWML', 'G-Z0LBF0W6QT' );

	return array_values( array_unique( array_merge( $always, $ids ) ) );
}

/**
 * Location slug → GA4 property (tracker column W) and web stream G- ID.
 *
 * Source: inc/analytics-locations.json. Fill measurement_id when the G- stream exists.
 *
 * @return array<string, array{property_id:string,measurement_id:string,name:string}>
 */
function dte_ga4_location_map() {
	$config    = dte_analytics_config();
	$locations = isset( $config['locations'] ) && is_array( $config['locations'] ) ? $config['locations'] : array();
	$map       = array();

	foreach ( $locations as $slug => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$key         = sanitize_title( (string) $slug );
		$map[ $key ] = array(
			'property_id'    => isset( $row['property_id'] ) ? (string) $row['property_id'] : '',
			'measurement_id' => isset( $row['measurement_id'] ) ? (string) $row['measurement_id'] : '',
			'name'           => isset( $row['name'] ) ? (string) $row['name'] : $key,
		);
	}

	return $map;
}

/**
 * Analytics row for a location slug, including public aliases.
 *
 * @param string $slug Path segment such as albuquerque or austin.
 * @return array{property_id:string,measurement_id:string,name:string}
 */
function dte_ga4_location_row( $slug ) {
	$slug = sanitize_title( $slug );
	$map  = dte_ga4_location_map();
	$keys = array( $slug );
	if ( function_exists( 'dte_location_slug_keys' ) ) {
		$keys = dte_location_slug_keys( $slug );
	} elseif ( function_exists( 'dte_slug_aliases' ) ) {
		foreach ( dte_slug_aliases() as $from => $to ) {
			if ( $from === $slug ) {
				$keys[] = $to;
			}
			if ( $to === $slug ) {
				$keys[] = $from;
			}
		}
	}

	foreach ( array_unique( $keys ) as $key ) {
		if ( isset( $map[ $key ] ) ) {
			return $map[ $key ];
		}
	}

	return array(
		'property_id'    => '',
		'measurement_id' => '',
		'name'           => '',
	);
}

/**
 * True when this ID must not be added to the page.
 *
 * @param string $id Measurement or container ID.
 * @return bool
 */
function dte_analytics_id_is_blocked( $id ) {
	$id = strtoupper( trim( (string) $id ) );
	return $id !== '' && in_array( $id, dte_analytics_blocked_ids(), true );
}

/**
 * True when markup loads a blocked test container or measurement ID.
 *
 * @param string $markup Script HTML.
 * @return bool
 */
function dte_analytics_markup_is_blocked( $markup ) {
	foreach ( dte_analytics_blocked_ids() as $id ) {
		if ( stripos( (string) $markup, $id ) !== false ) {
			return true;
		}
	}

	return false;
}

/**
 * Drop blocked GTM / gtag snippets from mirrored Ninthroot markup.
 * Leaves Google Ads AW-439887999 and other carry-forward pixels in place.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_analytics_strip_blocked_markup( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	foreach ( dte_analytics_blocked_ids() as $id ) {
		$q = preg_quote( $id, '#' );
		$patterns = array(
			'#<script\b[^>]*>\s*\(function\s*\(\s*w\s*,\s*d\s*,\s*s\s*,\s*l\s*,\s*i\s*\).*?[\'"]' . $q . '[\'"]\s*\)\s*;\s*</script>#is',
			'#<noscript>\s*<iframe\b[^>]*googletagmanager\.com/ns\.html\?[^"\'>]*id=' . $q . '[^>]*>\s*</iframe>\s*</noscript>#is',
			'#<script\b[^>]*src=(["\'])[^"\']*googletagmanager\.com/gtag/js\?id=' . $q . '[^"\']*\1[^>]*>\s*</script>#is',
			'#gtag\(\s*[\'"]config[\'"]\s*,\s*[\'"]' . $q . '[\'"][^)]*\)\s*;?#i',
			'#[\'"]' . $q . '[\'"]\s*,\s*#',
			'#,\s*[\'"]' . $q . '[\'"]#',
			'#[\'"]' . $q . '[\'"]#',
		);
		foreach ( $patterns as $pattern ) {
			$updated = preg_replace( $pattern, '', $html );
			if ( is_string( $updated ) ) {
				$html = $updated;
			}
		}
	}

	return $html;
}

/**
 * Context for the current request (Albuquerque pilot and later locations).
 *
 * @return array<string, string>
 */
function dte_analytics_page_context() {
	$context = array(
		'franchise_location' => '',
		'franchise_slug'     => '',
		'ga4_property_id'    => '',
		'ga4_measurement_id' => '',
		'zip'                => '',
		'landing_page'       => '',
	);

	if ( function_exists( 'dte_match_location_prefix' ) && function_exists( 'dte_request_path' ) ) {
		$req   = dte_request_path();
		$match = dte_match_location_prefix( $req );
		if ( $match && ! empty( $match['location'] ) ) {
			$location = $match['location'];
			$path_segs = array_values( array_filter( explode( '/', (string) $req ), 'strlen' ) );
			$hub_slug  = ! empty( $path_segs[0] ) ? sanitize_title( (string) $path_segs[0] ) : '';
			$unpicked  = function_exists( 'dte_location_is_unpicked_shared_hub' ) && dte_location_is_unpicked_shared_hub( $req );

			// Shared city gate: do not attribute analytics to the first hub member until zip/?location=.
			if ( $unpicked && $hub_slug !== '' ) {
				$context['franchise_location'] = 'Dog Training Elite ' . ucwords( str_replace( '-', ' ', $hub_slug ) );
				$context['franchise_slug']     = $hub_slug;
				return $context;
			}

			$slug = function_exists( 'dte_location_slug' )
				? dte_location_slug( $location['path'] )
				: sanitize_title( (string) $location['path'] );
			$row  = dte_ga4_location_row( $slug );

			$context['franchise_location'] = isset( $location['name'] ) && $location['name'] !== ''
				? (string) $location['name']
				: ( isset( $row['name'] ) ? $row['name'] : $slug );
			$context['franchise_slug']     = $slug;
			$context['ga4_property_id']    = isset( $row['property_id'] ) ? (string) $row['property_id'] : '';
			$context['ga4_measurement_id'] = isset( $row['measurement_id'] ) ? (string) $row['measurement_id'] : '';
			if ( ! empty( $location['address'] ) && preg_match( '/\b(\d{5})(?:-\d{4})?\b/', (string) $location['address'], $zip ) ) {
				$context['zip'] = $zip[1];
			}
		}
	}

	return $context;
}

/**
 * Request hostname without port.
 *
 * @return string
 */
function dte_analytics_request_host() {
	$host = '';
	if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
		$host = strtolower( (string) wp_unslash( $_SERVER['HTTP_HOST'] ) );
	}
	if ( $host === '' ) {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	return (string) preg_replace( '/:\d+$/', '', $host );
}

/**
 * True on the public .com host that should collect into G-HPMBELEV0X.
 *
 * @return bool
 */
function dte_analytics_is_live_host() {
	return in_array( dte_analytics_request_host(), array( 'dogtrainingelite.com', 'www.dogtrainingelite.com' ), true );
}

/**
 * True when staging should send to GA4 DebugView (?dte_debug=1).
 *
 * @return bool
 */
function dte_analytics_debug_requested() {
	if ( ! isset( $_GET['dte_debug'] ) ) {
		return false;
	}
	$value = strtolower( (string) wp_unslash( $_GET['dte_debug'] ) );

	return $value !== '' && $value !== '0' && $value !== 'false' && $value !== 'off';
}

/**
 * Load gtag config on live .com, or on staging when DebugView is requested.
 *
 * @return bool
 */
function dte_analytics_should_send() {
	return dte_analytics_is_live_host() || dte_analytics_debug_requested();
}

/**
 * Head snippet: dataLayer, gtag to G-HPMBELEV0X, optional new GTM, analytics helper.
 *
 * @return string
 */
function dte_analytics_head_markup() {
	$corporate = dte_ga4_corporate_measurement_id();
	$gtm       = dte_gtm_website_container_id();
	$context   = dte_analytics_page_context();
	$script    = get_template_directory_uri() . '/site/public/scripts/dte-analytics.js?v=vendasta2';
	$live      = dte_analytics_is_live_host();
	$debug     = dte_analytics_debug_requested();
	$send      = $live || $debug;

	$boot = array(
		'corporate_measurement_id' => $corporate,
		'debug'                    => $debug,
		'send'                     => $send,
		'franchise_location'       => $context['franchise_location'],
		'franchise_slug'           => $context['franchise_slug'],
		'ga4_property_id'          => $context['ga4_property_id'],
		'ga4_measurement_id'       => $context['ga4_measurement_id'],
		'zip'                      => $context['zip'],
	);

	$html  = "\n<!-- dte-analytics -->\n";
	$html .= '<script>window.dataLayer=window.dataLayer||[];window.DTE_ANALYTICS=' . wp_json_encode( $boot ) . ';</script>' . "\n";

	if ( $send && $gtm !== '' && ! dte_analytics_id_is_blocked( $gtm ) ) {
		$html .= "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm ) . "');</script>\n";
	} elseif ( $send && $corporate !== '' && ! dte_analytics_id_is_blocked( $corporate ) ) {
		$debug_js = $debug ? ',{debug_mode:true}' : '';
		$local    = isset( $context['ga4_measurement_id'] ) ? (string) $context['ga4_measurement_id'] : '';
		$html    .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $corporate ) . '"></script>' . "\n";
		$html    .= "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . esc_js( $corporate ) . "'" . $debug_js . ');';
		if ( $local !== '' && $local !== $corporate && ! dte_analytics_id_is_blocked( $local ) ) {
			$html .= "gtag('config','" . esc_js( $local ) . "'" . $debug_js . ');';
		}
		$html .= "</script>\n";
	}

	$html .= '<script src="' . esc_url( $script ) . '" defer></script>' . "\n";

	$clarity = dte_clarity_project_id();
	if ( $clarity !== '' ) {
		$html .= '<script type="text/javascript">'
			. '(function(c,l,a,r,i,t,y){'
			. 'c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};'
			. 't=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;'
			. 'y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);'
			. '})(window, document, "clarity", "script", "' . esc_js( $clarity ) . '");'
			. '</script>' . "\n";
	}

	return $html;
}

/**
 * Noscript iframe when a new GTM container is set.
 *
 * @return string
 */
function dte_analytics_body_markup() {
	$gtm = dte_gtm_website_container_id();
	if ( $gtm === '' || dte_analytics_id_is_blocked( $gtm ) ) {
		return '';
	}

	return "\n<!-- dte-analytics-body -->\n<noscript><iframe src=\"https://www.googletagmanager.com/ns.html?id=" . esc_attr( $gtm ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
}

/**
 * Insert corporate analytics. Strips GTM-P59BWML and G-Z0LBF0W6QT first.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_analytics( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$html = dte_analytics_strip_blocked_markup( $html );
	if ( strpos( $html, 'dte-analytics' ) !== false ) {
		return $html;
	}

	$head = dte_analytics_head_markup();
	if ( preg_match( '#</head>#i', $html ) ) {
		$html = preg_replace( '#</head>#i', $head . '</head>', $html, 1 );
	} else {
		$html = $head . $html;
	}

	$body = dte_analytics_body_markup();
	if ( $body !== '' ) {
		$with  = preg_replace( '#<body\b[^>]*>#i', '$0' . $body, $html, 1, $count );
		$html  = $count ? $with : $html . $body;
	}

	return is_string( $html ) ? $html : '';
}
