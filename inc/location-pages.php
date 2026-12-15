<?php
/**
 * Denver and Montgomery County pages whose copy differs from the national
 * templates. Each live URL is stored as HTML and published under Pages.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_LOCATION_PAGES_VERSION = '5';

/**
 * Nested paths that have location-specific copy.
 *
 * @return array<int, string>
 */
function dte_location_page_rests() {
	return array(
		'about',
		'about/careers',
		'about/faqs',
		'about/gallery',
		'about/in-the-community',
		'about/in-the-community/e-collar-dog-training',
		'about/in-the-community/military-retired-vet-programs',
		'about/meet-trainers',
		'about/reviews',
		'about/reviews/leave-a-review',
		'accessibility',
		'behavior-solutions',
		'behavior-solutions/biting',
		'behavior-solutions/destructive-chewing-and-digging',
		'behavior-solutions/excessive-barking',
		'behavior-solutions/fear-and-reactiveness',
		'behavior-solutions/potty-training',
		'behavior-solutions/separation-anxiety',
		'behavior-solutions/socialization',
		'behavior-solutions/staying-and-coming',
		'classes',
		'classes/puppy',
		'classes/puppy/socialization',
		'contact',
		'get-started',
		'pricing',
		'privacy-policy',
		'sms-terms',
		'terms',
		'terms-and-conditions',
		'professional-dog-trainers',
		'professional-dog-trainers/beagle-training',
		'professional-dog-trainers/border-collie-training',
		'professional-dog-trainers/boxer-dog-training',
		'professional-dog-trainers/doberman-training',
		'professional-dog-trainers/french-bulldog-training',
		'professional-dog-trainers/german-shepherd-training',
		'professional-dog-trainers/golden-doodle-dog-training',
		'professional-dog-trainers/golden-retriever-puppy-training',
		'professional-dog-trainers/labrador-puppy-training',
		'professional-dog-trainers/pitbull-training',
		'sitemap',
		'training',
		'training/anxiety-aggression',
		'training/group-classes',
		'training/obedience',
		'training/obedience/agility',
		'training/obedience/classical-conditioning',
		'training/obedience/off-leash',
		'training/obedience/positive-reinforcement',
		'training/obedience/puppy',
		'training/personal-protection',
		'training/puppy',
		'training/puppy/crate-training',
		'training/service-dog',
		'training/service-dog/autism-support',
		'training/service-dog/medical-response-dog-training',
		'training/service-dog/medical-response-dog-training/diabetic-alert',
		'training/service-dog/mobility-support',
		'training/service-dog/psychiatric-service-dog-training',
		'training/service-dog/ptsd-service-dog',
		'training/therapy-dog-training-program',
	);
}

/**
 * Location slug to extra nested paths that exist only there.
 *
 * @return array<string, string[]>
 */
function dte_location_page_extra_rests() {
	$extra = array(
		'denver'            => array( 'reviews', 'blog' ),
		'montgomery-county' => array( 'blog', 'training/therapy-dog-training-program' ),
	);

	foreach ( dte_location_page_disk_rests() as $slug => $rests ) {
		$extra[ $slug ] = array_values(
			array_unique(
				array_merge(
					isset( $extra[ $slug ] ) ? $extra[ $slug ] : array(),
					$rests
				)
			)
		);
	}

	return $extra;
}

/**
 * Nested paths that already have a downloaded index.html.
 *
 * @return array<string, string[]>
 */
function dte_location_page_disk_rests() {
	static $found = null;
	if ( $found !== null ) {
		return $found;
	}

	$found = array();
	$root  = get_template_directory() . '/site/restored-pages';
	foreach ( dte_location_page_slugs() as $slug ) {
		$dir = $root . '/' . $slug;
		if ( ! is_dir( $dir ) ) {
			continue;
		}

		$rests     = array();
		$iterator  = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS )
		);
		$dir_len   = strlen( $dir );
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() || $file->getFilename() !== 'index.html' ) {
				continue;
			}
			$rel = str_replace( '\\', '/', substr( $file->getPath(), $dir_len ) );
			$rel = trim( $rel, '/' );
			if ( $rel !== '' ) {
				$rests[] = $rel;
			}
		}
		$found[ $slug ] = $rests;
	}

	return $found;
}

/**
 * Location slugs that have downloaded page templates.
 *
 * @return string[]
 */
function dte_location_page_slugs() {
	return array( 'denver', 'montgomery-county' );
}

/**
 * Public paths for downloaded location pages.
 *
 * @return string[]
 */
function dte_location_page_paths() {
	static $paths = null;
	if ( $paths !== null ) {
		return $paths;
	}

	$paths   = array();
	$extras  = dte_location_page_extra_rests();
	foreach ( dte_location_page_slugs() as $slug ) {
		$paths[] = '/' . $slug;
		$rests = dte_location_page_rests();
		if ( ! empty( $extras[ $slug ] ) ) {
			$rests = array_merge( $rests, $extras[ $slug ] );
		}
		foreach ( $rests as $rest ) {
			$paths[] = '/' . $slug . '/' . $rest;
		}
	}

	$paths = array_values( array_unique( $paths ) );

	return $paths;
}

/**
 * File that holds the downloaded HTML for a location page.
 *
 * @param string $path Public path.
 * @return string
 */
function dte_location_page_file( $path ) {
	$clean = trim( (string) $path, '/' );
	return get_template_directory() . '/site/restored-pages/' . $clean . '/index.html';
}

/**
 * Whether this URL is a downloaded location page.
 *
 * @param string $path Request path.
 * @return bool
 */
function dte_is_location_page_path( $path ) {
	return in_array( $path, dte_location_page_paths(), true );
}

/**
 * Saved HTML for a location page, if the download exists.
 *
 * @param string $path Request path.
 * @return string
 */
function dte_location_page_html( $path ) {
	$file = dte_location_page_file( $path );
	if ( ! is_readable( $file ) ) {
		return '';
	}

	$html = file_get_contents( $file );
	return is_string( $html ) ? $html : '';
}

/**
 * True when this URL is served from a downloaded live location page.
 *
 * @param string $path Request path.
 * @return bool
 */
function dte_is_restored_location_request( $path = '' ) {
	if ( $path === '' && function_exists( 'dte_request_path' ) ) {
		$path = dte_request_path();
	}

	return dte_location_page_html( $path ) !== '';
}

/**
 * WordPress page records for the downloaded location URLs.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_location_page_definitions() {
	static $pages = null;
	if ( $pages !== null ) {
		return $pages;
	}

	$by_key = array();
	$order  = 900;
	foreach ( dte_location_page_slugs() as $slug ) {
		$label = ( $slug === 'montgomery-county' ) ? 'Montgomery County' : 'Denver';
		$by_key[ 'loc-' . $slug ] = array(
			'key'        => 'loc-' . $slug,
			'title'      => $label,
			'slug'       => $slug,
			'path'       => '/' . $slug,
			'parent'     => '',
			'template'   => 'location-page.php',
			'panel'      => '',
			'menu_order' => $order,
		);
		$order++;

		$extras = dte_location_page_extra_rests();
		$rests  = dte_location_page_rests();
		if ( ! empty( $extras[ $slug ] ) ) {
			$rests = array_merge( $rests, $extras[ $slug ] );
		}

		foreach ( $rests as $rest ) {
			$segments = explode( '/', $rest );
			$parent   = 'loc-' . $slug;
			$built    = '/' . $slug;
			foreach ( $segments as $index => $segment ) {
				$built .= '/' . $segment;
				$key    = 'loc-' . $slug . '-' . implode( '-', array_slice( $segments, 0, $index + 1 ) );
				if ( empty( $by_key[ $key ] ) ) {
					$by_key[ $key ] = array(
						'key'        => $key,
						'title'      => dte_location_page_title( $label, $segment ),
						'slug'       => $segment,
						'path'       => $built,
						'parent'     => $parent,
						'template'   => 'location-page.php',
						'panel'      => '',
						'menu_order' => $order,
					);
					$order++;
				}
				$parent = $key;
			}
		}
	}

	return array_values( $by_key );
}

/**
 * Admin title for a location page.
 *
 * @param string $location Location label.
 * @param string $segment  Last path segment.
 * @return string
 */
function dte_location_page_title( $location, $segment ) {
	$label = ucwords( str_replace( '-', ' ', $segment ) );
	return $location . ' — ' . $label;
}

/**
 * Publish missing location pages in Pages without rebuilding the whole map.
 */
function dte_location_pages_install() {
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( get_option( 'dte_location_pages_version' ) === DTE_LOCATION_PAGES_VERSION ) {
		return;
	}
	if ( ! function_exists( 'dte_pages_find' ) || ! function_exists( 'dte_pages_insert' ) ) {
		return;
	}

	$defs = dte_location_page_definitions();
	foreach ( $defs as $page ) {
		$id = dte_pages_find( $page['key'], $page['path'] );
		if ( $id ) {
			if ( ! empty( $page['template'] ) ) {
				update_post_meta( $id, '_wp_page_template', $page['template'] );
			}
			continue;
		}
		$parent_id = 0;
		if ( $page['parent'] !== '' ) {
			foreach ( $defs as $maybe ) {
				if ( $maybe['key'] === $page['parent'] ) {
					$parent_id = dte_pages_find( $maybe['key'], $maybe['path'] );
					break;
				}
			}
			if ( ! $parent_id ) {
				continue;
			}
		}
		dte_pages_insert( $page, $parent_id );
	}

	if ( function_exists( 'dte_pages_relink_parents' ) ) {
		dte_pages_relink_parents();
	}

	update_option( 'dte_location_pages_version', DTE_LOCATION_PAGES_VERSION );
}

/**
 * Clear the 404 that WordPress sets before the location template runs.
 */
function dte_location_page_prepare_request() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! function_exists( 'dte_request_path' ) || ! dte_is_location_page_path( dte_request_path() ) ) {
		return;
	}
	if ( dte_location_page_html( dte_request_path() ) === '' ) {
		return;
	}

	global $wp_query;
	if ( $wp_query instanceof WP_Query ) {
		$wp_query->is_404 = false;
	}
	status_header( 200 );
}

/**
 * Use the shared location page template for a downloaded URL.
 *
 * @param string $template Current template.
 * @return string
 */
function dte_location_page_template( $template ) {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return $template;
	}
	if ( ! function_exists( 'dte_request_path' ) || ! dte_is_location_page_path( dte_request_path() ) ) {
		return $template;
	}
	if ( dte_location_page_html( dte_request_path() ) === '' ) {
		return $template;
	}

	return get_template_directory() . '/location-page.php';
}

/**
 * Cities We Serve index or a city under it.
 *
 * @param string $rest Path after the location slug.
 * @return bool
 */
function dte_location_rest_is_service_area( $rest ) {
	return $rest === 'cities-we-serve' || strpos( (string) $rest, 'cities-we-serve/' ) === 0;
}

/**
 * Comparable key for a city name.
 *
 * @param string $name City name.
 * @return string
 */
function dte_location_city_key( $name ) {
	$key = strtolower( remove_accents( (string) $name ) );
	$key = preg_replace( '/[^a-z0-9]+/', '', $key );

	return is_string( $key ) ? $key : '';
}

/**
 * Readable label for a saved city folder.
 *
 * @param string $slug Folder slug.
 * @return string
 */
function dte_location_city_label_from_slug( $slug ) {
	$name = preg_replace( '/^(dog-training-|dog-trainer-)/', '', (string) $slug );
	$name = str_replace( '-', ' ', is_string( $name ) ? $name : (string) $slug );

	return ucwords( $name );
}

/**
 * Display name for a production city slug that was not in the studio list.
 *
 * @param string               $slug     City slug.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_published_city_label( $slug, $location ) {
	$name = preg_replace( '/^(dog-training-|dog-trainer-)/', '', (string) $slug );
	$name = preg_replace( '/-(dog-trainer|dog-training)$/', '', is_string( $name ) ? $name : (string) $slug );
	$state = strtolower( trim( (string) $location['state'] ) );
	if ( $state !== '' && is_string( $name ) && substr( $name, -1 - strlen( $state ) ) === '-' . $state ) {
		$name = substr( $name, 0, -1 - strlen( $state ) );
	}
	$name = str_replace( '-', ' ', is_string( $name ) ? $name : (string) $slug );

	return ucwords( trim( $name ) );
}

/**
 * City slugs published on production for this studio and missing locally.
 *
 * @param array<string, mixed> $location Location row.
 * @return string[]
 */
function dte_location_published_city_slugs( $location ) {
	static $map = null;

	if ( null === $map ) {
		$file   = get_template_directory() . '/inc/published-city-slugs.php';
		$loaded = is_file( $file ) ? include $file : array();
		$map    = is_array( $loaded ) ? $loaded : array();
	}

	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $public === '' || empty( $map[ $public ] ) || ! is_array( $map[ $public ] ) ) {
		return array();
	}

	$slugs = array();
	foreach ( $map[ $public ] as $slug ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug !== '' ) {
			$slugs[] = $slug;
		}
	}

	return $slugs;
}

/**
 * Bare city slug without dog-training- / dog-trainer- prefix.
 *
 * @param string $slug City slug.
 * @return string
 */
function dte_location_normalize_city_slug( $slug ) {
	$slug = sanitize_title( (string) $slug );
	$bare = preg_replace( '/^(dog-training-|dog-trainer-)/', '', $slug );

	return is_string( $bare ) && $bare !== '' ? $bare : $slug;
}

/**
 * Whether a cities-we-serve slug is published for this studio.
 * Matches both short forms (columbia) and Oak forms (dog-trainer-columbia).
 *
 * @param array<string, mixed> $location  Location row.
 * @param string               $city_slug Request city slug.
 * @return bool
 */
function dte_location_is_published_city( $location, $city_slug ) {
	$published = dte_location_published_city_slugs( $location );
	if ( ! $published ) {
		return false;
	}

	$raw  = sanitize_title( (string) $city_slug );
	$bare = dte_location_normalize_city_slug( $raw );
	if ( $raw === '' && $bare === '' ) {
		return false;
	}

	foreach ( $published as $slug ) {
		if ( $slug === $raw || dte_location_normalize_city_slug( $slug ) === $bare ) {
			return true;
		}
	}

	return false;
}

/**
 * City folders already saved for this studio.
 *
 * @param array<string, mixed> $location Location row.
 * @return array<string, string> Slug to label.
 */
function dte_location_disk_cities( $location ) {
	static $cache = array();

	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( isset( $cache[ $public ] ) ) {
		return $cache[ $public ];
	}

	$dirs = array();
	if ( function_exists( 'dte_location_slug' ) && function_exists( 'dte_location_slug_keys' ) ) {
		foreach ( dte_location_slug_keys( dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) ) as $key ) {
			$dirs[] = get_template_directory() . '/site/restored-pages/' . $key . '/cities-we-serve';
		}
	}
	if ( $public !== '' ) {
		$dirs[] = get_template_directory() . '/site/restored-pages/' . $public . '/cities-we-serve';
	}

	$found = array();
	foreach ( array_unique( $dirs ) as $dir ) {
		if ( ! is_dir( $dir ) ) {
			continue;
		}
		$entries = scandir( $dir );
		if ( ! is_array( $entries ) ) {
			continue;
		}
		foreach ( $entries as $entry ) {
			if ( $entry === '.' || $entry === '..' ) {
				continue;
			}
			if ( ! is_file( $dir . '/' . $entry . '/index.html' ) ) {
				continue;
			}
			$found[ $entry ] = dte_location_city_label_from_slug( $entry );
		}
	}

	$cache[ $public ] = $found;

	return $found;
}

/**
 * City URLs already linked from this studio's home page.
 *
 * @param array<string, mixed> $location Location row.
 * @return array<string, string> Slug to label.
 */
function dte_location_linked_cities( $location ) {
	static $cache = array();

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}

	$found = array();
	$html  = $slug === '' ? '' : dte_location_home_shell( $location );
	if ( $html !== '' && $slug !== '' ) {
		$pattern = '#<[a-z0-9]+\b[^>]*href=(["\'])(?:https?:\/\/(?:www\.)?dogtrainingelite\.com)?/' . preg_quote( $slug, '#' ) . '/cities-we-serve/([a-z0-9-]+)/?\1[^>]*>(.*?)</[a-z0-9]+>#is';
		if ( preg_match_all( $pattern, $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$label = trim( wp_strip_all_tags( $match[3] ) );
				if ( $label === '' ) {
					$label = dte_location_city_label_from_slug( $match[2] );
				}
				$found[ $match[2] ] = $label;
			}
		}
	}

	$cache[ $slug ] = $found;

	return $found;
}

/**
 * Split Surrounding Areas into city names (newlines, commas, or pipes).
 *
 * @param string $areas Raw areas field.
 * @return array<int, string>
 */
function dte_location_areas_lines( $areas ) {
	$areas = str_replace( array( "\r\n", "\r" ), "\n", (string) $areas );
	$areas = preg_replace( '/\s*[|,]\s*/', "\n", $areas );
	$lines = preg_split( '/\n+/', is_string( $areas ) ? $areas : '' );
	if ( ! is_array( $lines ) ) {
		return array();
	}

	$out = array();
	foreach ( $lines as $line ) {
		$name = trim( (string) $line );
		if ( '' !== $name ) {
			$out[] = $name;
		}
	}

	return $out;
}

/**
 * Cities for this studio.
 *
 * When Surrounding Areas has values, that list is the source of truth (so admin
 * can add/remove cities). If the field is empty, fall back to city pages on
 * disk, home links, and published city pages.
 *
 * @param array<string, mixed> $location Location row.
 * @return array<int, array{name:string,slug:string}>
 */
function dte_location_service_cities( $location ) {
	static $cache = array();

	$id = isset( $location['id'] ) ? (int) $location['id'] : 0;
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$cache_key = $id . ':' . $public . ':' . md5( isset( $location['areas'] ) ? (string) $location['areas'] : '' );
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$known = dte_location_disk_cities( $location );
	foreach ( dte_location_linked_cities( $location ) as $linked_slug => $label ) {
		if ( ! isset( $known[ $linked_slug ] ) ) {
			$known[ $linked_slug ] = $label;
		}
	}
	$used   = array();
	$cities = array();
	$lines  = dte_location_areas_lines( isset( $location['areas'] ) ? (string) $location['areas'] : '' );

	foreach ( $lines as $name ) {
		$slug = sanitize_title( $name );
		if ( $slug === '' ) {
			continue;
		}
		$key = dte_location_city_key( $name );
		foreach ( $known as $known_slug => $label ) {
			$known_key = dte_location_city_key( $label );
			if ( $known_slug === $slug || $known_slug === 'dog-training-' . $slug || $known_slug === $slug . '-dog-training' || ( $key !== '' && $known_key === $key ) ) {
				$slug = $known_slug;
				break;
			}
		}
		if ( isset( $used[ $slug ] ) ) {
			continue;
		}
		$used[ $slug ] = true;
		$cities[]      = array(
			'name' => $name,
			'slug' => $slug,
		);
	}

	// Admin list wins when set; otherwise keep legacy disk/link discovery.
	if ( $cities ) {
		usort(
			$cities,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		$cities = dte_location_filter_sarasota_hidden_cities( $location, $cities );
		$cache[ $cache_key ] = $cities;

		return $cities;
	}

	foreach ( $known as $known_slug => $label ) {
		if ( isset( $used[ $known_slug ] ) ) {
			continue;
		}
		$used[ $known_slug ] = true;
		$cities[]            = array(
			'name' => $label,
			'slug' => $known_slug,
		);
	}

	foreach ( dte_location_published_city_slugs( $location ) as $published_slug ) {
		if ( isset( $used[ $published_slug ] ) ) {
			continue;
		}
		$used[ $published_slug ] = true;
		$cities[]                = array(
			'name' => dte_location_published_city_label( $published_slug, $location ),
			'slug' => $published_slug,
		);
	}

	usort(
		$cities,
		static function ( $a, $b ) {
			return strcasecmp( $a['name'], $b['name'] );
		}
	);

	$cities = dte_location_filter_sarasota_hidden_cities( $location, $cities );
	$cache[ $cache_key ] = $cities;

	return $cities;
}

/**
 * Drop Ticket 7469 hidden cities from a Sarasota service-city list.
 *
 * @param array<string, mixed>                    $location Location row.
 * @param array<int, array{name:string,slug:string}> $cities Cities.
 * @return array<int, array{name:string,slug:string}>
 */
function dte_location_filter_sarasota_hidden_cities( $location, $cities ) {
	if ( ! $cities || ! function_exists( 'dte_location_is_sarasota_market' ) || ! dte_location_is_sarasota_market( $location ) ) {
		return $cities;
	}
	if ( ! function_exists( 'dte_location_sarasota_hidden_cities' ) ) {
		return $cities;
	}

	$deny = array();
	foreach ( dte_location_sarasota_hidden_cities() as $hidden ) {
		$deny[ dte_location_city_key( $hidden ) ] = true;
		$deny[ sanitize_title( $hidden ) ]         = true;
	}

	return array_values(
		array_filter(
			$cities,
			static function ( $city ) use ( $deny ) {
				$key  = dte_location_city_key( $city['name'] );
				$slug = sanitize_title( $city['slug'] );
				$bare = dte_location_normalize_city_slug( $city['slug'] );

				return empty( $deny[ $key ] ) && empty( $deny[ $slug ] ) && empty( $deny[ $bare ] );
			}
		)
	);
}

/**
 * One city from the admin list or a saved city folder.
 *
 * @param array<string, mixed> $location Location row.
 * @param string               $slug     City slug.
 * @return array{name:string,slug:string}|null
 */
function dte_location_city_by_slug( $location, $slug ) {
	$slug = sanitize_title( $slug );
	if ( $slug === '' ) {
		return null;
	}
	foreach ( dte_location_service_cities( $location ) as $city ) {
		if ( $city['slug'] === $slug || sanitize_title( $city['slug'] ) === $slug ) {
			return $city;
		}
	}

	return null;
}

/**
 * Point a copied studio shell at another location slug.
 *
 * @param string $html Page HTML.
 * @param string $from Source slug.
 * @param string $to   Destination slug.
 * @return string
 */
function dte_location_reprefix( $html, $from, $to ) {
	$from = trim( (string) $from, '/' );
	$to   = trim( (string) $to, '/' );
	if ( $from === '' || $to === '' || $from === $to ) {
		return $html;
	}

	return str_replace(
		array(
			'href="/' . $from . '/',
			'href="/' . $from . '"',
			"href='/" . $from . '/',
			"href='/" . $from . "'",
			'content="/' . $from . '/',
			'content="/' . $from . '"',
			'https://dogtrainingelite.com/' . $from,
			'https://www.dogtrainingelite.com/' . $from,
		),
		array(
			'href="/' . $to . '/',
			'href="/' . $to . '"',
			"href='/" . $to . '/',
			"href='/" . $to . "'",
			'content="/' . $to . '/',
			'content="/' . $to . '"',
			'https://dogtrainingelite.com/' . $to,
			'https://www.dogtrainingelite.com/' . $to,
		),
		$html
	);
}

/**
 * Menu paths that belong to the current studio, not the national site.
 *
 * @param string $html Page HTML.
 * @param string $slug Location slug.
 * @return string
 */
function dte_location_prefix_nav( $html, $slug ) {
	$slug = trim( (string) $slug, '/' );
	if ( $slug === '' || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$paths = array(
		'/contact',
		'/pricing',
		'/get-started',
		'/sitemap',
		'/privacy-policy',
		'/accessibility',
		'/professional-dog-trainers',
		'/locations',
	);
	$location = function_exists( 'dte_get_location_by_slug' ) ? dte_get_location_by_slug( $slug ) : null;
	if ( $location && function_exists( 'dte_location_offers_facility' ) && dte_location_offers_facility( $location ) ) {
		array_unshift( $paths, '/facility-training' );
	}
	if ( function_exists( 'dte_template_paths' ) ) {
		$paths = array_merge( $paths, dte_template_paths() );
	}
	if ( function_exists( 'dte_location_page_rests' ) ) {
		foreach ( dte_location_page_rests() as $rest ) {
			$paths[] = '/' . $rest;
		}
	}

	$paths = array_values( array_unique( $paths ) );
	usort(
		$paths,
		static function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);

	foreach ( $paths as $path ) {
		if ( $path === '/' || $path === '/blog' || strpos( $path, '/blog/' ) === 0 ) {
			continue;
		}
		$html = str_replace(
			array(
				'href="' . $path . '"',
				'href="' . $path . '/',
				'href="' . $path . '#',
				"href='" . $path . "'",
				"href='" . $path . '/',
				"href='" . $path . '#',
			),
			array(
				'href="/' . $slug . $path . '"',
				'href="/' . $slug . $path . '/',
				'href="/' . $slug . $path . '#',
				"href='/" . $slug . $path . "'",
				"href='/" . $slug . $path . '/',
				"href='/" . $slug . $path . '#',
			),
			$html
		);
	}

	return str_replace(
		array( 'href="/"', "href='/'" ),
		array( 'href="/' . $slug . '"', "href='/" . $slug . "'" ),
		$html
	);
}

/**
 * Facebook, Google, and Instagram profile URLs already published on this studio's home page.
 *
 * @param array<string, mixed> $location Location row.
 * @return array{facebook:string,google:string,instagram:string}
 */
function dte_location_profile_urls( $location ) {
	static $cache = array();

	$path   = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : $path;
	$member = function_exists( 'dte_requested_hub_member' ) ? dte_requested_hub_member( $public ) : '';
	$key    = $path . '|' . $member;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$urls = array(
		'facebook'  => '',
		'google'    => '',
		'instagram' => '',
	);

	$directory = function_exists( 'dte_location_directory_social' ) ? dte_location_directory_social( $location ) : null;
	if ( is_array( $directory ) ) {
		$urls['facebook']  = (string) $directory['facebook'];
		$urls['instagram'] = (string) $directory['instagram'];
		$urls['google']    = isset( $directory['google'] ) ? (string) $directory['google'] : '';
	}

	$html = $public === '' ? '' : dte_location_page_html( '/' . $public );
	if ( $html !== '' ) {
		if ( $urls['facebook'] === '' && ! is_array( $directory ) && preg_match_all( '#https://(?:www\.)?facebook\.com/([A-Za-z0-9.\-_]+)#', $html, $matches ) ) {
			foreach ( $matches[1] as $index => $handle ) {
				if ( in_array( strtolower( $handle ), array( 'tr', 'sharer', 'dialog', 'plugins', 'share' ), true ) ) {
					continue;
				}
				$urls['facebook'] = $matches[0][ $index ];
				break;
			}
		}
		if ( $urls['google'] === '' && preg_match( '#https://(?:g\.page/[A-Za-z0-9.\-_/]+|maps\.app\.goo\.gl/[A-Za-z0-9]+|share\.google/[A-Za-z0-9]+)(?:\?[A-Za-z0-9=&%._-]*)?#', $html, $match ) ) {
			$urls['google'] = $match[0];
		}
		if ( $urls['instagram'] === '' && ! is_array( $directory ) && preg_match( '#https://(?:www\.)?instagram\.com/[A-Za-z0-9.\-_]+/?#', $html, $match ) ) {
			$urls['instagram'] = $match[0];
		}
	}

	$cache[ $key ] = $urls;

	return $urls;
}

/**
 * Swap leftover Phoenix market copy onto this studio.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_replace_phoenix_copy( $html, $location ) {
	$city  = trim( (string) $location['city'] );
	$place = function_exists( 'dte_location_place' ) ? dte_location_place( $location ) : $city;
	$name  = trim( (string) $location['name'] );
	if ( $name === '' && $city !== '' ) {
		$name = 'Dog Training Elite ' . $city;
	}
	if ( $city === '' || strcasecmp( $city, 'Phoenix' ) === 0 ) {
		return $html;
	}

	$here = $place !== '' ? $place : $city;

	return str_ireplace(
		array(
			'Phoenix Protection Dog Training',
			'for Phoenix Protection',
			'best Phoenix protection',
			'Phoenix, AZ',
			'Dog Training Elite Phoenix',
			' in Phoenix',
			' near Phoenix',
			' for Phoenix',
		),
		array(
			$city . ' Protection Dog Training',
			'for ' . $city . ' Protection',
			'best ' . $city . ' protection',
			$here,
			$name,
			' in ' . $city,
			' near ' . $city,
			' for ' . $city,
		),
		$html
	);
}

/**
 * Suncoast-only content corrections (Place Cot, Phoenix Command residue, Greater Tampa labels).
 *
 * Does not invent a cities-served list — that still needs the franchisee's area list.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path after the location slug.
 * @return string
 */
function dte_location_apply_suncoast_fixes( $html, $location, $rest = '' ) {
	$slug   = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$stored = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$req    = function_exists( 'dte_request_path' ) ? '/' . trim( (string) dte_request_path(), '/' ) : '';
	$on_suncoast = ( 'suncoast' === $slug || 'suncoast' === $stored || 0 === strpos( $req, '/suncoast' ) );
	if ( ! $on_suncoast ) {
		return $html;
	}
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	// #4 — Suncoast does not include place cots in packages.
	$html = dte_location_remove_place_cot_items( $html );

	// #3 — Phoenix shell leftover heading / meta on staying-and-coming.
	if ( false !== stripos( $html, 'Phoenix Command Dog Training' ) ) {
		$replacement = ( 'behavior-solutions/staying-and-coming' === $rest )
			? 'Staying and Coming Dog Training'
			: 'Suncoast Dog Training';
		$html = str_ireplace( 'Phoenix Command Dog Training', $replacement, $html );
		$html = str_ireplace( 'Phoenix command dog training', strtolower( $replacement ), $html );
	}

	// #2 (partial) — remove Greater Tampa branding until their city list is provided.
	$html = str_ireplace(
		array(
			'Serving the Greater Tampa, FL Metro Area',
			'Dog Training Elite Greater Tampa',
			'How Dog Training Elite Greater Tampa strengthens the community',
			'Areas We Service Near Tampa, FL',
			'Dog Training in Tampa, FL',
			'Dog Training Elite in Tampa',
			'our dog training in Tampa, FL',
			'puppy training in Tampa, FL',
			'group dog training classes in Tampa, FL',
			'obedience training for dogs in Tampa, FL',
			'Tampa service dog training',
			'Tampa aggressive dog training',
			'Tampa therapy dog training',
			'Professional Tampa Dog Trainers',
			'to the Tampa, FL area',
			'trainers in Tampa today',
			'Local Dog Training Services in Tampa',
		),
		array(
			'Serving Clearwater and the Suncoast, FL area',
			'Dog Training Elite Suncoast',
			'How Dog Training Elite Suncoast strengthens the community',
			'Areas We Service Near Clearwater, FL',
			'Dog Training in Clearwater / Suncoast, FL',
			'Dog Training Elite Suncoast',
			'our dog training in Clearwater / Suncoast, FL',
			'puppy training in Clearwater / Suncoast, FL',
			'group dog training classes in Clearwater / Suncoast, FL',
			'obedience training for dogs in Clearwater / Suncoast, FL',
			'Suncoast service dog training',
			'Suncoast aggressive dog training',
			'Suncoast therapy dog training',
			'Professional Suncoast Dog Trainers',
			'to the Clearwater / Suncoast, FL area',
			'trainers in Clearwater / Suncoast today',
			'Local Dog Training Services in Clearwater / Suncoast',
		),
		$html
	);

	return $html;
}

/**
 * Remove package "Place Cot" line items from HTML.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_remove_place_cot_items( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'Place Cot' ) ) {
		return $html;
	}

	// Exact spacing seen on live Suncoast package cards.
	$html = str_ireplace(
		array(
			'<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> Place Cot </div> </div>',
			'<div class="col-6"><div class="line-item"><i class="fa-solid fa-sharp fa-check"></i> Place Cot </div></div>',
			'<div class="col-6"><div class="line-item"><i class="fa-solid fa-sharp fa-check"></i>Place Cot</div></div>',
		),
		'',
		$html
	);

	$updated = preg_replace(
		'#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*>\s*</i>\s*Place Cot\s*</div>\s*</div>#i',
		'',
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// Absolute fallback — never leave the words on Suncoast pages.
	$html = str_ireplace( 'Place Cot', '', $html );

	return $html;
}

/**
 * Remove package "ID card(s)" line items from HTML.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_remove_id_card_items( $html ) {
	if ( ! is_string( $html ) || ! preg_match( '/ID\s*cards?/i', $html ) ) {
		return $html;
	}

	$updated = preg_replace(
		'#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*>\s*</i>\s*ID\s*cards?\s*</div>\s*</div>#i',
		'',
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	$html = preg_replace( '/\bID\s*cards?\b/i', '', $html );
	return is_string( $html ) ? $html : '';
}

/**
 * West Houston franchise paths (three public sites + hub member).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_west_houston_market( $location ) {
	$family = array( 'west-houston', 'katy', 'katy-tx', 'the-woodlands', 'the-woodlands-tx', 'woodlands' );
	$hits   = array();
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	$path = isset( $location['path'] ) ? strtolower( trim( (string) $location['path'], '/' ) ) : '';
	if ( $path !== '' ) {
		$hits[] = $path;
		$parts  = preg_split( '#[/?]#', $path );
		if ( is_array( $parts ) && $parts ) {
			$hits[] = (string) end( $parts );
		}
	}
	// Hub picker: /houston?location=west-houston (do not treat bare /houston as West Houston).
	if ( isset( $_GET['location'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$hits[] = sanitize_title( wp_unslash( (string) $_GET['location'] ) );
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'west houston' ) ) {
		return true;
	}
	if ( ! empty( $location['city'] ) && false !== stripos( (string) $location['city'], 'west houston' ) ) {
		return true;
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, $family, true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Package Includes lines from West Houston franchise ticket (Dec 2026).
 *
 * @param string $name        Package card title.
 * @param bool   $is_facility True for boot camp / in-facility cards.
 * @return array<int, string>|null
 */
function dte_location_west_houston_package_includes( $name, $is_facility ) {
	$name = trim( preg_replace( '/\s+/', ' ', $name ) );
	$key  = strtolower( $name );

	$map = array(
		'platinum|0'                       => array( '8+ one-on-one sessions', 'Additional Support', 'Specialty task preparation', '1 year plus 1 monthly after of group classes', 'Elite Testing' ),
		'platinum|1'                       => array( '10 day camp training days', '3 one-on-one sessions', 'Additional Support', '1 year plus 1 monthly after of group classes' ),
		'gold|0'                           => array( '5 one-on-one sessions', '3 months group classes' ),
		'gold|1'                           => array( '5 day camp training days', '2 one-on-one sessions', '3 months group classes' ),
		'silver|0'                         => array( '3 one-on-one sessions' ),
		'psychiatric service dog|0'        => array( '15+ one-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification', 'Additional Support' ),
		'psychiatric service dog|1'        => array( '15-day camp training days', 'One-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification', 'Additional Support' ),
		'therapy dog|0'                    => array( '9 one-on-one sessions', '1 year plus 1 monthly after of group classes', 'Certification', 'Elite Therapy Dog Testing', 'Additional Support' ),
		'therapy dog|1'                    => array( '10-day camp training days', 'One-on-one sessions', '1 year plus 1 monthly after of group classes', 'Certification', 'Elite Therapy Testing', 'Additional Support' ),
		'emotional support animal|0'       => array( '8+ one-on-one sessions', 'Additional Support', '1 year plus 1 monthly after of group classes' ),
		'emotional support animal|1'       => array( '10 day camp training days', '3 one-on-one sessions', 'Additional Support', '1 year plus 1 monthly after of group classes' ),
		'personalized autism canine|0'     => array( '18+ one-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification', 'Additional Support' ),
		'personalized autism canine|1'     => array( '15-day camp training days', 'One-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification' ),
		'medical alert dog|0'              => array( '20+ one-on-one sessions', 'Public Access Training', 'Puppy Selection', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification', 'Additional Support' ),
		'medical alert dog|1'              => array( '15-day camp training days', 'One-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification' ),
		'mobility support service dog|0'   => array( '20+ one-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification', 'Additional Support' ),
		'mobility support service dog|1'   => array( '15-day camp training days', 'One-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification' ),
		'mobility support|0'               => array( '20+ one-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification', 'Additional Support' ),
		'mobility support|1'               => array( '15-day camp training days', 'One-on-one sessions', 'Public Access Training', 'Registration', '1 year plus 1 monthly after of group classes', 'Certification' ),
		'puppy plus platinum|0'            => array( 'One-on-one sessions', '1 year plus 1 monthly after of group classes', 'Additional Support' ),
		'puppy plus gold|0'                => array( 'One-on-one sessions', '3 months group classes' ),
		'elite puppy prep|0'               => array( '3 one-on-one sessions', 'Puppy Webinar' ),
		'elite puppy|0'                    => array( '3 one-on-one sessions', 'Puppy Webinar' ),
		'puppy plus|0'                     => array( 'One-on-one sessions', '1 year plus 1 monthly after of group classes', 'Additional Support' ),
	);

	$flag = $is_facility ? '1' : '0';
	foreach ( $map as $pattern => $lines ) {
		list( $label, $mode ) = explode( '|', $pattern );
		if ( $mode !== $flag ) {
			continue;
		}
		if ( $key === $label || 0 === strpos( $key, $label ) ) {
			return $lines;
		}
	}

	return null;
}

/**
 * Replace the Package Includes row inside one package card.
 *
 * @param string             $card  Card HTML.
 * @param array<int, string> $lines Include lines.
 * @return string
 */
function dte_location_replace_package_includes_block( $card, $lines ) {
	$items = '';
	foreach ( $lines as $line ) {
		$items .= '<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $line ) . ' </div> </div> ';
	}

	// Replace the full Package Includes row (up to the next line-item-group), not just the first cell.
	$updated = preg_replace(
		'#(<div class="line-item-heading">\s*Package Includes\b.*?</div>\s*<div class="line-items row">).*?(</div>\s*</div>\s*<div class="line-item-group)#is',
		'$1' . $items . '$2',
		$card,
		1
	);
	return is_string( $updated ) ? $updated : $card;
}

/**
 * Align West Houston / Katy / The Woodlands packages to franchisee ticket.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_apply_west_houston_packages( $html, $location ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	// Hub /houston?location=west-houston can resolve as a generic Houston row;
	// still apply when page copy clearly identifies West Houston.
	$west_copy = ( false !== stripos( $html, 'Dog Training Elite West Houston' )
		|| false !== stripos( $html, 'West Houston, TX' ) );
	if ( ! $west_copy && ! dte_location_is_west_houston_market( $location ) ) {
		return $html;
	}

	$html = dte_location_remove_place_cot_items( $html );
	$html = dte_location_remove_id_card_items( $html );

	$updated = preg_replace_callback(
		'#<div id="(package-card-(in-home|facility)-\d+(?:-2)?)" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)-|\z)#is',
		static function ( $m ) {
			$card        = $m[0];
			$is_facility = ( false !== strpos( $m[1], 'facility-' ) )
				|| (bool) preg_match( '/\d+\s*-?\s*day camp/i', $card );

			if ( ! preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
				&& ! preg_match( '#<h[23][^>]*>\s*([^<]+?)\s*</h[23]>#i', $card, $tm )
			) {
				return $card;
			}
			$name  = trim( html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) );
			$lines = dte_location_west_houston_package_includes( $name, $is_facility );
			if ( ! $lines ) {
				return $card;
			}
			return dte_location_replace_package_includes_block( $card, $lines );
		},
		$html
	);

	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// Shell leftover counts if cards were not matched.
	$html = str_ireplace(
		array(
			'12 group classes',
			'16 group classes',
			'8 group classes',
		),
		array(
			'1 year plus 1 monthly after of group classes',
			'1 year plus 1 monthly after of group classes',
			'3 months group classes',
		),
		$html
	);

	$html = dte_location_remove_place_cot_items( $html );
	$html = dte_location_remove_id_card_items( $html );

	if ( false === strpos( $html, 'id="dte-west-houston-packages"' ) ) {
		$replaced = 0;
		$html     = str_replace( '</head>', '<meta id="dte-west-houston-packages" name="dte-west-houston-packages" content="1" /></head>', $html, $replaced );
		if ( ! $replaced ) {
			$html = '<meta id="dte-west-houston-packages" name="dte-west-houston-packages" content="1" />' . $html;
		}
	}

	return $html;
}

/**
 * True when this row is Denise / Southwest Florida (Sarasota) market.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_sarasota_market( $location ) {
	$family = array( 'sarasota', 'southwest-florida', 'swfl', 'venice', 'sarasota-venice' );
	$hits   = array();
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, $family, true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Cities Megan pinned for removal on Ticket 7469 (Pastel cities-we-serve).
 *
 * @return array<int, string>
 */
function dte_location_sarasota_hidden_cities() {
	return array(
		'Acline',
		'Arcadia',
		'Babcock Ranch',
		'Boca Grande',
		'Cape Coral',
		'Charlotte County',
		'Charlottte Park',
		'Charlotte Park',
		'Cleveland',
		'Duette',
		'Fort Ogden',
		'Foxleigh',
		'Lake Suzy',
		'Manatee County',
		'Memphis',
		'North Fort Myers',
		'Palmetto',
		'Samoset',
		'Solana',
	);
}

/**
 * Facility-training page fixes for Ticket 7469 (hours + duplicate package panes).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_sarasota_facility_training_fixes( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// Hours of operation in the Visit Us / location details box (Pastel #13120921).
	if ( false === stripos( $html, 'dte-sarasota-facility-hours' ) && false !== strpos( $html, 'wi-location-landing' ) ) {
		$hours = '<div class="mb-5 text-tertiary dte-sarasota-facility-hours" id="dte-sarasota-facility-hours">'
			. '<strong>Hours of Operation</strong><br />'
			. 'Monday to Friday: 9am to 5pm<br />'
			. 'Saturday and Sunday: Closed'
			. '</div>';
		// Insert before the phone CTA in the Visit Us column (address block has nested divs).
		$updated = preg_replace(
			'#(Venice,\s*FL\s*34293\s*</div>\s*)(<div class="flex-grow-1[^"]*"[^>]*>)#i',
			'$1' . $hours . '$2',
			$html,
			1
		);
		if ( ! is_string( $updated ) || $updated === $html ) {
			$updated = preg_replace(
				'#(<div class="details-header">\s*We offer in Home[^<]*</div>)#i',
				'$1 ' . $hours,
				$html,
				1
			);
		}
		if ( is_string( $updated ) && $updated !== '' ) {
			$html = $updated;
		}
	}

	// Directions button: use street address (Pastel #13120937 map/btn "something went wrong").
	// One-shot via marker so multi-pass hooks cannot mangle attributes.
	$addr = '1562 S Tamiami Trail, Unit 4, Venice, FL 34293';
	$dir  = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $addr );
	$href = esc_url( $dir );
	$daddr = esc_attr( $addr );
	if ( false === stripos( $html, 'data-dte-sarasota-directions="1"' ) ) {
		$fixed_btn = '<a href="' . $href . '" data-google-directions-link="' . $daddr . '" data-dte-sarasota-directions="1" target="_blank" rel="nofollow" class="btn btn-primary directions-btn">';
		// Prefer replacing a normal opening tag; fall back to cutting from <a …directions-btn to the next >.
		$updated = preg_replace(
			'#<a\b(?=[^>]*\bdirections-btn\b)[^>]*>#i',
			$fixed_btn,
			$html,
			1
		);
		if ( ! is_string( $updated ) || $updated === $html ) {
			$pos = stripos( $html, 'directions-btn' );
			if ( false !== $pos ) {
				$start = strrpos( substr( $html, 0, $pos ), '<a' );
				$end   = ( false === $start ) ? false : strpos( $html, '>', $pos );
				if ( false !== $start && false !== $end && ( $end - $start ) < 2500 ) {
					$html = substr( $html, 0, $start ) . $fixed_btn . substr( $html, $end + 1 );
				}
			}
		} else {
			$html = $updated;
		}
	}
	// Un-lazy the Visit Us facility map iframe so Nitro blank/error shells cannot stick.
	if ( preg_match( '#<div class="map">\s*<iframe\b[^>]*>#i', $html, $im, PREG_OFFSET_CAPTURE ) ) {
		$tag = $im[0][0];
		$at  = (int) $im[0][1];
		if ( preg_match( '#\bnitro-lazy-src=(["\'])(https://www\.google\.com/maps/embed\?[^"\']+)\1#i', $tag, $src ) ) {
			// Do not treat nitro-lazy-src as a real src= attribute.
			if ( ! preg_match( '#(?:^|\s)src=#i', $tag ) ) {
				$tag = preg_replace( '#<iframe\b#i', '<iframe src="' . $src[2] . '" loading="lazy"', $tag, 1 );
				$html = substr( $html, 0, $at ) . $tag . substr( $html, $at + strlen( $im[0][0] ) );
			}
		}
	}

	// Package toggles: hide inactive panes (Pastel #13120976 — In-Home + Facility both visible).
	// Also prefer Facility tab active on this page.
	if ( false === stripos( $html, 'id="dte-sarasota-facility-tabs"' ) ) {
		$css = '<style id="dte-sarasota-facility-tabs">'
			. '.package-type-tabs-panes > .tab-pane:not(.active):not(.show){display:none!important}'
			. '.tab-content.package-type-tabs-panes > .tab-pane:not(.active){display:none!important}'
			. '</style>';
		if ( stripos( $html, '</head>' ) !== false ) {
			$html = preg_replace( '#</head>#i', $css . '</head>', is_string( $html ) ? $html : '', 1 );
		} else {
			$html = $css . ( is_string( $html ) ? $html : '' );
		}
	}
	// Flip default active tab from In-Home → In-Facility on facility-training.
	$html = preg_replace(
		'#class="nav-link active"(\s+id="package-toggle-\d+-home-tab")#i',
		'class="nav-link"$1',
		is_string( $html ) ? $html : ''
	);
	$html = preg_replace(
		'#class="nav-link"(\s+id="package-toggle-\d+-facility-tab")#i',
		'class="nav-link active"$1',
		is_string( $html ) ? $html : ''
	);
	$html = preg_replace(
		'#class="tab-pane active"(\s+id="package-toggle-\d+-home-pane")#i',
		'class="tab-pane"$1',
		is_string( $html ) ? $html : ''
	);
	$html = preg_replace(
		'#class="tab-pane"(\s+id="package-toggle-\d+-facility-pane")#i',
		'class="tab-pane active"$1',
		is_string( $html ) ? $html : ''
	);

	return is_string( $html ) ? $html : '';
}

/**
 * Remove city labels from Sarasota Cities We Serve markup and JSON-LD (Ticket 7469).
 *
 * @param string             $html   Page HTML.
 * @param array<int, string> $cities Display names to drop.
 * @return string
 */
function dte_location_sarasota_strip_cities( $html, $cities ) {
	if ( ! is_string( $html ) || $html === '' || ! $cities ) {
		return $html;
	}

	foreach ( $cities as $city ) {
		$city = trim( (string) $city );
		if ( $city === '' ) {
			continue;
		}
		$slug = sanitize_title( $city );
		$quot = preg_quote( $city, '#' );
		$slug_q = preg_quote( $slug, '#' );

		// Full cities-we-serve grid cell: <div class="col-..."><a class="city" href=".../slug">Name</a></div>
		$updated = preg_replace(
			'#<div\b[^>]*\bclass=(["\'])[^"\']*\bcol-[^"\']*\1[^>]*>\s*<a\b[^>]*\bclass=(["\'])[^"\']*\bcity\b[^"\']*\2[^>]*href=(["\'])[^"\']*cities-we-serve/(?:dog-training-)?' . $slug_q . '/?\3[^>]*>\s*' . $quot . '\s*</a>\s*</div>#i',
			'',
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
		// Visible grid cell / link fallbacks.
		$updated = preg_replace(
			'#<div\b[^>]*\bclass=(["\'])[^"\']*\bcity\b[^"\']*\1[^>]*>\s*' . $quot . '\s*</div>#i',
			'',
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
		$updated = preg_replace(
			'#<a\b[^>]*href=(["\'])[^"\']*cities-we-serve/(?:dog-training-)?' . $slug_q . '/?\1[^>]*>\s*' . $quot . '\s*</a>#i',
			'',
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}

		// Leftover schema City object (with optional trailing comma cleanup).
		$updated = preg_replace(
			'#\{\s*"@type"\s*:\s*"City"\s*,\s*"name"\s*:\s*"' . $quot . '"\s*\}\s*,?#i',
			'',
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	// Tidy ", ," / trailing commas before ] in areaServed arrays.
	$tidy = preg_replace( '#,\s*,#', ',', $html );
	if ( is_string( $tidy ) ) {
		$html = $tidy;
	}
	$tidy = preg_replace( '#,\s*\]#', ']', $html );
	if ( is_string( $tidy ) ) {
		$html = $tidy;
	}

	return $html;
}

/**
 * Replace broken Oak/Nitro platinum/gold/silver star SVGs with Font Awesome.
 * Those supabase *-star.svg files often render blank (empty SVG shells).
 *
 * Uses a bounded <img> walk (not full-doc /s regex) so large location HTML
 * cannot trip PCRE limits and leave blank icons in place.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_repair_package_stars( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$needs = ( false !== stripos( $html, 'platinum-star' ) )
		|| ( false !== stripos( $html, 'gold-star' ) )
		|| ( false !== stripos( $html, 'silver-star' ) )
		|| ( false !== stripos( $html, 'star.wash' ) )
		|| ( false !== stripos( $html, 'blue star logo' ) );
	if ( ! $needs ) {
		return $html;
	}

	$star = '<i class="fa-solid fa-star dte-package-star" aria-hidden="true"></i>';
	$pop  = '<i class="fa-solid fa-star dte-package-star dte-popular-star" aria-hidden="true"></i>';

	$out    = '';
	$offset = 0;
	$len    = strlen( $html );
	$guard  = 0;
	while ( $guard < 400 && $offset < $len ) {
		++$guard;
		$at = stripos( $html, '<img', $offset );
		if ( false === $at ) {
			$out .= substr( $html, $offset );
			break;
		}
		$out .= substr( $html, $offset, $at - $offset );
		$end = strpos( $html, '>', $at );
		if ( false === $end || ( $end - $at ) > 4000 ) {
			// Malformed / oversized tag — copy through one char and continue.
			$out   .= substr( $html, $at, 4 );
			$offset = $at + 4;
			continue;
		}
		$tag = substr( $html, $at, $end - $at + 1 );
		$low = strtolower( $tag );
		if ( false !== strpos( $low, 'platinum-star.svg' )
			|| false !== strpos( $low, 'gold-star.svg' )
			|| false !== strpos( $low, 'silver-star.svg' )
			|| preg_match( '#\balt=(["\'])(?:platinum|gold|silver)\1#i', $tag ) ) {
			$out .= $star;
		} elseif ( false !== strpos( $low, 'star.wash.svg' )
			|| false !== stripos( $tag, 'blue star logo' ) ) {
			$out .= $pop;
		} else {
			$out .= $tag;
		}
		$offset = $end + 1;
	}
	if ( $out !== '' ) {
		$html = $out;
	}

	// Style + hide any blank Oak stars that somehow remain (refresh if an older stub exists).
	$css = '<style id="dte-package-star-style">'
		. '.dte-package-star{color:#c9a227;font-size:2rem;display:inline-block;margin:.25rem 0;line-height:1}'
		. '.dte-popular-star{color:#1e4f8a;font-size:1.25rem}'
		. 'img[src*="platinum-star.svg"],img[src*="gold-star.svg"],img[src*="silver-star.svg"],img[src*="star.wash.svg"],'
		. 'img[nitro-lazy-src*="platinum-star.svg"],img[nitro-lazy-src*="gold-star.svg"],img[nitro-lazy-src*="silver-star.svg"],img[nitro-lazy-src*="star.wash.svg"]'
		. '{display:none!important}'
		. '</style>';
	if ( preg_match( '#<style id="dte-package-star-style">.*?</style>#is', $html ) ) {
		$html = preg_replace( '#<style id="dte-package-star-style">.*?</style>#is', $css, $html, 1 );
	} else {
		$head = stripos( $html, '</head>' );
		if ( false !== $head ) {
			$html = substr( $html, 0, $head ) . $css . substr( $html, $head );
		}
	}

	return $html;
}

/**
 * Facility tab panes must not reuse In-Home "comfort of your own space" goals.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_fix_facility_package_goals( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'comfort of your own space' ) ) {
		return $html;
	}
	// Only touch facility / -2 duplicate cards (bounded card walks, not full-doc /s).
	$updated = preg_replace_callback(
		'#<div id="(package-card-(?:facility-\d+|in-home-\d+-2))" class="wi-package-card-alt">#i',
		static function ( $m ) {
			return $m[0];
		},
		$html
	);
	if ( ! is_string( $updated ) ) {
		$updated = $html;
	}
	$parts = preg_split( '/(?=<div id="package-card-(?:in-home|facility)-\d+(?:-2)?" class="wi-package-card-alt">)/i', $updated );
	if ( ! is_array( $parts ) || count( $parts ) < 2 ) {
		return $html;
	}
	$out = array_shift( $parts );
	foreach ( $parts as $part ) {
		if ( preg_match( '#^<div id="package-card-(?:facility-\d+|in-home-\d+-2)"#i', $part ) ) {
			$part = str_ireplace(
				'Training in the comfort of your own space',
				'Training in our professional facility',
				$part
			);
		}
		$out .= $part;
	}
	return $out;
}

/**
 * Remove a team card / bio block that contains a trainer name (leave-a-review shells).
 *
 * @param string $html Page HTML.
 * @param string $name Trainer display name.
 * @return string
 */
function dte_location_strip_named_team_blocks( $html, $name ) {
	$name = trim( (string) $name );
	if ( $name === '' || ! is_string( $html ) || false === stripos( $html, $name ) || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	$guard  = 0;
	$offset = 0;
	while ( $guard < 8 && false !== ( $at = stripos( $html, $name, $offset ) ) ) {
		++$guard;
		$lookback = 2500;
		$from     = max( 0, $at - $lookback );
		$window   = substr( $html, $from, $at - $from );
		// Prefer column / slider card wrappers over tiny name divs.
		$open = false;
		foreach ( array( 'scroll-cols', 'wi-team-cards', 'col-lg-3', 'col-lg-4' ) as $hint ) {
			$hint_at = strripos( $window, $hint );
			if ( false === $hint_at ) {
				continue;
			}
			$chunk = substr( $window, 0, $hint_at + strlen( $hint ) );
			$open  = strrpos( $chunk, '<div' );
			if ( false !== $open ) {
				break;
			}
		}
		if ( false === $open ) {
			$open = strrpos( $window, '<div' );
		}
		if ( false === $open ) {
			$offset = $at + strlen( $name );
			continue;
		}
		$start = $from + $open;
		$span  = dte_html_div_span( $html, $start );
		// Only drop compact card/bio blocks — never a page-sized wrapper.
		if ( ! $span || ( $span[1] - $start ) > 12000 || ( $span[1] - $start ) < 80 ) {
			$offset = $at + strlen( $name );
			continue;
		}
		$html   = substr( $html, 0, $start ) . substr( $html, $span[1] + 6 );
		$offset = $start;
	}

	return $html;
}

/**
 * Drop leave-a-review team slider shells that still show Phoenix/AZ trainers.
 *
 * Nitro-minified shells often have unbalanced divs, so prefer CSS hide plus
 * bounded button/column cuts instead of full-document div balancing.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_strip_az_leave_review_team( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if (
		false === stripos( $html, 'Neal Mestas' )
		&& false === stripos( $html, 'DTE Arizona' )
		&& false === stripos( $html, 'locations/arizona/' )
	) {
		return $html;
	}

	if ( false === stripos( $html, 'id="dte-sarasota-leave-az"' ) ) {
		$css = '<style id="dte-sarasota-leave-az">.wi-team-cards-slider-1,.wi-team-cards-slider-bio{display:none!important}</style>';
		$with = preg_replace( '#</head>#i', $css . '</head>', $html, 1 );
		$html = is_string( $with ) ? $with : ( $css . $html );
	}

	$heading = preg_replace( '#<h3\b[^>]*>\s*Need to talk to a member of our team\?\s*</h3>#i', '', $html );
	if ( is_string( $heading ) ) {
		$html = $heading;
	}

	// Bounded cuts: remove arizona trainer <button.item> cards (max 4KB window).
	$guard  = 0;
	$offset = 0;
	while ( $guard < 8 && false !== ( $at = stripos( $html, 'locations/arizona/', $offset ) ) ) {
		++$guard;
		$from  = max( 0, $at - 800 );
		$chunk = substr( $html, $from, 4000 );
		$btn   = strripos( substr( $chunk, 0, $at - $from ), '<button' );
		if ( false === $btn ) {
			$offset = $at + 16;
			continue;
		}
		$btn_abs = $from + $btn;
		$close   = stripos( $html, '</button>', $btn_abs );
		if ( false === $close || ( $close - $btn_abs ) > 5000 ) {
			$offset = $at + 16;
			continue;
		}
		$end = $close + 9;
		// Prefer dropping the column wrapper when it is compact.
		$col_window = substr( $html, max( 0, $btn_abs - 200 ), min( 200, $btn_abs ) );
		$col_open   = strripos( $col_window, '<div class="col-' );
		if ( false !== $col_open ) {
			$col_abs = max( 0, $btn_abs - 200 ) + $col_open;
			$col_end = stripos( $html, '</div>', $end );
			if ( false !== $col_end && ( $col_end - $col_abs ) < 6000 ) {
				$html   = substr( $html, 0, $col_abs ) . substr( $html, $col_end + 6 );
				$offset = $col_abs;
				continue;
			}
		}
		$html   = substr( $html, 0, $btn_abs ) . substr( $html, $end );
		$offset = $btn_abs;
	}

	return $html;
}

/**
 * Denise Yenchochic / Sarasota ticket fixes (leave-a-review AZ team, PP, payment, a11y).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_sarasota_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_sarasota_market( $location ) ) {
		return $html;
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : 'sarasota';
	if ( $slug === '' ) {
		$slug = 'sarasota';
	}
	$phone = trim( (string) ( isset( $location['phone'] ) ? $location['phone'] : '' ) );
	if ( $phone === '' ) {
		$phone = '941-655-9278';
	}

	// #5 Facility address Unit 4 (header / home / chrome).
	if ( false === stripos( $html, 'Unit 4, Venice' ) ) {
		$html = str_replace(
			'1562 S Tamiami Trail, Venice, FL 34293',
			'1562 S Tamiami Trail, Unit 4, Venice, FL 34293',
			$html
		);
	}

	// #3 Personal Protection — not offered (nav helper only; avoid /s over full HTML).
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'Personal Protection' );
	}

	// #8 Payment Options footer/card with empty href.
	$pay_fix = preg_replace(
		'#(<a\b[^>]*\bhref=(["\']))\2([^>]*>\s*Payment Options\s*</a>)#i',
		'$1/' . rawurlencode( $slug ) . '/contact$2$3',
		$html
	);
	if ( is_string( $pay_fix ) ) {
		$html = $pay_fix;
	}

	// FreshDesk 7469 — remove named trainers from Meet the Trainers (mirrored Oak cards).
	if ( $rest === 'about/meet-trainers' && function_exists( 'dte_team_remove_named_cards' ) ) {
		$html = dte_team_remove_named_cards(
			$html,
			array(
				'Blaize Kellington',           // Pastel #13121147
				'Danielle Kellington-Welsh',   // Pastel #13121145
				'Sherri Stango',               // Pastel #13121146
			)
		);
	}

	// FreshDesk 7469 — drop retired cities from list markup + leftover JSON-LD.
	if ( $rest === 'cities-we-serve' || strpos( (string) $rest, 'cities-we-serve/' ) === 0 ) {
		$html = dte_location_sarasota_strip_cities( $html, dte_location_sarasota_hidden_cities() );
	}

	// FreshDesk 7469 — facility-training: hours + hide inactive package tab panes (duplicate cards).
	if ( $rest === 'facility-training' ) {
		$html = dte_location_sarasota_facility_training_fixes( $html );
	}

	// #1 Leave-a-review: strip Phoenix/AZ team leftover + point Book Online at assessment.
	if ( $rest === 'about/reviews/leave-a-review' || ( function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( '/' . $slug . '/' . $rest ) ) ) {
		if ( function_exists( 'dte_team_remove_named_cards' ) ) {
			$html = dte_team_remove_named_cards( $html, array( 'Neal Mestas', 'Karen', 'Azure', 'Alexa' ) );
		}
		if ( function_exists( 'dte_location_strip_az_leave_review_team' ) ) {
			$html = dte_location_strip_az_leave_review_team( $html );
		}
		// Prefer full names only — short names like "Karen" match too broadly.
		foreach ( array( 'Neal Mestas', 'Azure', 'Alexa' ) as $az_name ) {
			$html = dte_location_strip_named_team_blocks( $html, $az_name );
		}
		// Karen: only when paired with nearby Arizona trainer context.
		if ( false !== stripos( $html, 'Neal Mestas' ) || false !== stripos( $html, 'DTE Arizona' ) || false !== stripos( $html, 'Arizona DTE' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Karen' );
		}
		$az_label = preg_replace( '#Owner\s*&\s*Trainer\s*-\s*DTE Arizona#i', '', $html );
		if ( is_string( $az_label ) ) {
			$html = $az_label;
		}
		$contact = '/' . rawurlencode( $slug ) . '/contact';
		// Live shell: Book Online is nested inside <a href="#" data-bs-target="#scheduler">.
		// Use ~ delimiters — #scheduler would break a #-delimited pattern.
		$book = preg_replace(
			'~<a\b[^>]*\bhref=(["\'])#\1[^>]*\bdata-bs-target=(["\'])#scheduler\2[^>]*>~i',
			'<a class="option" href="' . esc_attr( $contact ) . '">',
			$html
		);
		if ( is_string( $book ) ) {
			$html = $book;
		}
		$book_plain = preg_replace(
			'#(<a\b[^>]*\bhref=(["\']))(?:#|[^"\']*phoenix[^"\']*)\2([^>]*>\s*Book Online\s*</a>)#i',
			'$1' . $contact . '$2$3',
			$html
		);
		if ( is_string( $book_plain ) ) {
			$html = $book_plain;
		}
		$book_btn = preg_replace(
			'#<button\b[^>]*>\s*Book Online\s*</button>#i',
			'<a class="btn btn-primary" href="' . esc_attr( $contact ) . '">Book Online</a>',
			$html
		);
		if ( is_string( $book_btn ) ) {
			$html = $book_btn;
		}
	}

	// #10 Accessibility copy: wrong phone + blank email.
	if ( $rest === 'accessibility' ) {
		$html = str_ireplace( '941-926-6751', $phone, $html );
		$html = preg_replace(
			'#email our team at(\s+)with the words#i',
			'contact us through our <a href="/' . esc_attr( $slug ) . '/contact">Contact page</a>$1with the words',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace( '#\bat\s+_{2,}\b#', 'via our Contact page', $html );
		$html = is_string( $html ) ? $html : '';
	}

	// Package chrome used across Sarasota pages.
	$html = dte_location_repair_package_stars( $html );
	$html = dte_location_fix_facility_package_goals( $html );

	return $html;
}

/**
 * Drop services this studio does not offer (facility, camps, academy).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_strip_unoffered_services( $html, $location ) {
	if ( function_exists( 'dte_location_offers_facility' ) && dte_location_offers_facility( $location ) ) {
		return $html;
	}

	$html = preg_replace( '#<a\b[^>]*href="[^"]*facility-?training[^"]*"[^>]*>.*?</a>#is', '', $html );
	$html = is_string( $html ) ? $html : '';

	foreach ( array( 'Visit Us In Our Facility', 'Visit Our Facility', 'In-Facility Training', 'In Facility Training', 'Facility Training' ) as $label ) {
		$html = dte_location_remove_nav_items_labeled( $html, $label );
	}

	$html = dte_location_remove_pricing_toggle( $html, 'In-Facility' );
	$html = dte_location_remove_pricing_toggle( $html, 'Facility' );
	$html = dte_location_remove_class_cards_labeled(
		$html,
		array( 'In-Facility Training', 'In Facility Training', 'Camps', 'Academy', 'Elite Training Camp', 'Bootcamp' )
	);

	return $html;
}

/**
 * Remove always-visible duplicate package panes (Ticket 7955).
 *
 * Oak often leaves a `.no-toggle-package-type-tabs-panes` block with `-2` cards
 * after the real In-Home / In-Facility tab panes, so Platinum/Gold/etc. show twice.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_strip_duplicate_package_panes( $html ) {
	if ( ! is_string( $html ) || $html === '' || false === stripos( $html, 'no-toggle-package-type-tabs-panes' ) ) {
		return $html;
	}
	if ( ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	// Keep no-toggle blocks when they are the only package source.
	$has_primary = (bool) preg_match( '#id=(["\'])package-card-in-home-\d+\1#i', $html );
	if ( ! $has_primary ) {
		return $html;
	}

	$removed = 0;
	$guard   = 0;
	$pos     = 0;
	while ( $guard < 12 ) {
		++$guard;
		if ( ! preg_match( '#<div\b[^>]*\bclass=(["\'])[^"\']*\bno-toggle-package-type-tabs-panes\b[^"\']*\1[^>]*>#i', $html, $match, PREG_OFFSET_CAPTURE, $pos ) ) {
			break;
		}
		$start = (int) $match[0][1];
		$span  = dte_html_div_span( $html, $start );
		if ( ! is_array( $span ) ) {
			$pos = $start + 4;
			continue;
		}
		$end   = $span[1] + 6;
		$block = substr( $html, $start, $end - $start );
		if ( false === stripos( $block, 'wi-package-card' ) ) {
			$pos = $end;
			continue;
		}
		$html = substr( $html, 0, $start ) . substr( $html, $end );
		++$removed;
		$pos = $start;
	}

	if ( $removed > 0 && false === stripos( $html, 'id="dte-dup-pkgs-stripped"' ) ) {
		$html = str_replace(
			'</head>',
			'<meta id="dte-dup-pkgs-stripped" name="dte-dup-pkgs-stripped" content="' . (int) $removed . '" /></head>',
			$html
		);
	}

	return $html;
}

/**
 * Remove a package-toggle tab (and its pane) whose button contains $label.
 *
 * @param string $html  Page HTML.
 * @param string $label Tab label fragment.
 * @return string
 */
function dte_location_remove_element_by_id( $html, $id ) {
	$id = trim( (string) $id );
	if ( $id === '' || ! is_string( $html ) ) {
		return $html;
	}

	$at = false;
	foreach ( array( 'id="' . $id . '"', "id='" . $id . "'" ) as $needle ) {
		$at = stripos( $html, $needle );
		if ( $at !== false ) {
			break;
		}
	}
	if ( $at === false ) {
		return $html;
	}

	$start = strrpos( substr( $html, 0, $at ), '<' );
	if ( $start === false ) {
		return $html;
	}

	if ( function_exists( 'dte_html_div_span' ) && 0 === strncasecmp( substr( $html, $start, 4 ), '<div', 4 ) ) {
		$span = dte_html_div_span( $html, $start );
		if ( is_array( $span ) ) {
			return substr( $html, 0, $start ) . substr( $html, $span[1] + 6 );
		}
	}

	if ( ! preg_match( '/^<([a-z0-9]+)/i', substr( $html, $start ), $tag ) ) {
		return $html;
	}
	$close = '</' . $tag[1] . '>';
	$end   = stripos( $html, $close, $at );
	if ( $end === false ) {
		return $html;
	}

	return substr( $html, 0, $start ) . substr( $html, $end + strlen( $close ) );
}

function dte_location_remove_pricing_toggle( $html, $label ) {
	if ( ! is_string( $html ) || $html === '' || stripos( $html, $label ) === false ) {
		return $html;
	}

	$quoted = preg_quote( $label, '#' );
	$guard  = 0;
	while ( $guard < 10 && preg_match( '#<button\b([^>]*)>((?:(?!</button).)*' . $quoted . '(?:(?!</button).)*)</button>#is', $html, $match, PREG_OFFSET_CAPTURE ) ) {
		++$guard;
		$attrs     = $match[1][0];
		$btn_start = (int) $match[0][1];
		$btn_end   = $btn_start + strlen( $match[0][0] );
		$pane_id   = '';
		if ( preg_match( '#aria-controls=(["\'])([^"\']+)\1#i', $attrs, $id_match ) ) {
			$pane_id = $id_match[2];
		}

		$before  = substr( $html, 0, $btn_start );
		$li      = strripos( $before, '<li' );
		$li_end  = stripos( $html, '</li>', $btn_end );
		if ( $li !== false && $li_end !== false && ( $btn_start - $li ) < 500 ) {
			$html = substr( $html, 0, $li ) . substr( $html, $li_end + 5 );
		} else {
			$html = substr( $html, 0, $btn_start ) . substr( $html, $btn_end );
		}

		if ( $pane_id !== '' ) {
			$html = dte_location_remove_element_by_id( $html, $pane_id );
		}
	}

	return $html;
}

/**
 * Remove class-slider cards whose heading matches one of the labels.
 *
 * @param string   $html   Page HTML.
 * @param string[] $labels Headings to drop.
 * @return string
 */
function dte_location_remove_class_cards_labeled( $html, $labels ) {
	if ( ! is_string( $html ) || $html === '' || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	foreach ( $labels as $label ) {
		$guard = 0;
		while ( $guard < 8 && preg_match( '#<(h[1-6])\b[^>]*>\s*' . preg_quote( $label, '#' ) . '\s*</\1>#i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
			++$guard;
			$at    = (int) $match[0][1];
			$slice = substr( $html, 0, $at );
			$col   = strrpos( $slice, '<div class="col-' );
			if ( $col === false ) {
				$col = strrpos( $slice, '<div class="page">' );
			}
			if ( $col === false ) {
				break;
			}
			$span = dte_html_div_span( $html, $col );
			if ( ! $span ) {
				break;
			}
			$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] );
		}
	}

	return $html;
}

/**
 * Remove menu/list items whose visible text is $label.
 *
 * @param string $html  Page HTML.
 * @param string $label Link text.
 * @return string
 */
function dte_location_remove_nav_items_labeled( $html, $label ) {
	$quoted = preg_quote( $label, '#' );
	$updated = preg_replace(
		'#<li\b[^>]*>\s*<a\b[^>]*>\s*(?:<[^>]+>\s*)*' . $quoted . '\s*(?:</[^>]+>\s*)*</a>\s*</li>#is',
		'',
		$html
	);

	return is_string( $updated ) ? $updated : $html;
}

/**
 * True for Huntsville / Madison County (AL) studio.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_huntsville_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? (string) dte_location_public_slug( $location ) : '';
	$stored = function_exists( 'dte_location_slug' ) ? (string) dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$family = array( 'huntsville', 'madison', 'madison-county', 'huntsville-al' );
	return in_array( $slug, $family, true ) || in_array( $stored, $family, true );
}

/**
 * JB Pitsinger — Huntsville group class names + times.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_huntsville_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_huntsville_market( $location ) ) {
		return $html;
	}

	// Rename class titles (group-classes cards + any chrome copies).
	$html = str_ireplace( 'Huntsville Group Class', 'Beginner Group Class', $html );
	$html = str_ireplace( 'Madison Group Class', 'Intermediate Group Class', $html );

	// Megan correction — Madidson typo on Intermediate venue line.
	$html = str_ireplace( 'Madidson', 'Madison', $html );

	// Correct times (Megan: Intermediate 11am, Puppy 1:00pm; Beginner stays 10am).
	$time_map = array(
		'Saturdays @ 9:00am'   => 'Saturdays @ 10:00am',
		'Saturdays @ 9:00 am'  => 'Saturdays @ 10:00am',
		'Saturdays @ 9am'      => 'Saturdays @ 10:00am',
		'Saturdays @ 9 am'     => 'Saturdays @ 10:00am',
		// Undo prior 11→12 force; keep / restore Intermediate at 11am.
		'Saturdays @ 12:00pm'  => 'Saturdays @ 11:00am',
		'Saturdays @ 12:00 pm' => 'Saturdays @ 11:00am',
		'Saturdays @ 12pm'     => 'Saturdays @ 11:00am',
		'Saturdays @ 12 pm'    => 'Saturdays @ 11:00am',
		// Undo prior 1→1:30 force; Puppy at 1:00pm.
		'Saturdays @ 1:30pm'   => 'Saturdays @ 1:00pm',
		'Saturdays @ 1:30 pm'  => 'Saturdays @ 1:00pm',
		'Saturdays @ 1:30'     => 'Saturdays @ 1:00pm',
	);
	foreach ( $time_map as $from => $to ) {
		$html = str_ireplace( $from, $to, $html );
	}

	return $html;
}

/**
 * True for Austin (TX) studio — not Hill Country.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_austin_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	// Shared hub /austin?location=… — Austin (Jenny) only; never Hill Country.
	$family  = array( 'austin', 'austintx' );
	$exclude = array( 'hillcountry', 'hill-country' );
	$hits    = array();
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	$path = isset( $location['path'] ) ? strtolower( trim( (string) $location['path'], '/' ) ) : '';
	if ( $path !== '' ) {
		$hits[] = $path;
	}
	if ( isset( $_GET['location'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$hits[] = sanitize_title( wp_unslash( (string) $_GET['location'] ) );
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'hill country' ) ) {
		return false;
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, $exclude, true ) ) {
			return false;
		}
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, $family, true ) ) {
			return true;
		}
	}
	if ( ! empty( $location['name'] ) && preg_match( '/\bAustin\b/i', (string) $location['name'] )
		&& false === stripos( (string) $location['name'], 'hill country' ) ) {
		return true;
	}
	return false;
}

/**
 * Jenny / Austin — Setmore group-class signup (clients).
 *
 * @return string
 */
function dte_location_austin_group_signup_url() {
	return 'https://dogtrainingeliteld9y.setmore.com/dogtrainingelite';
}

/**
 * Inject Austin group-class Sign Up CTA on the group-classes page.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_austin_inject_group_signup( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( false !== stripos( $html, 'dogtrainingeliteld9y.setmore.com' )
		|| false !== stripos( $html, 'dte-austin-group-signup' ) ) {
		return $html;
	}

	$url = dte_location_austin_group_signup_url();
	$cta = '<div class="text-center my-6 dte-austin-group-signup">'
		. '<a class="sign-up btn btn-primary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">Sign Up for Group Classes</a>'
		. '</div>';

	// Prefer: after the clients-only intro paragraph in #group-classes.
	$anchor = stripos( $html, 'id="group-classes"' );
	if ( false === $anchor ) {
		$anchor = stripos( $html, "id='group-classes'" );
	}
	if ( false !== $anchor ) {
		$window = substr( $html, $anchor, 4500 );
		$needle = 'distractions screaming for their attention';
		$rel    = stripos( $window, $needle );
		if ( false !== $rel ) {
			$p_rel = stripos( $window, '</p>', $rel );
			if ( false !== $p_rel ) {
				$at   = $anchor + $p_rel + 4;
				$html = substr( $html, 0, $at ) . $cta . substr( $html, $at );
				return $html;
			}
		}
	}

	// Fallback: above the zipcode finder heading on this page.
	$zip = 'Please Enter Your Zipcode to Find Group Classes Near You!';
	$zpos = stripos( $html, $zip );
	if ( false !== $zpos ) {
		$html = substr( $html, 0, $zpos ) . $cta . substr( $html, $zpos );
	}

	return $html;
}

/**
 * Jenny / Austin — home serving-area copy + group-class signup.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_austin_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_austin_market( $location ) ) {
		return $html;
	}

	// Home / chrome: Austin does not serve Hill Country (separate franchise).
	$html = str_ireplace(
		'Serving the Greater Austin / Hill Country Metro Area',
		'Serving Greater Austin',
		$html
	);
	$html = str_ireplace(
		'Serving the greater Austin / Hill Country Metro Area',
		'Serving Greater Austin',
		$html
	);
	$html = str_ireplace(
		'Greater Austin / Hill Country Metro Area',
		'Greater Austin',
		$html
	);
	$html = str_ireplace(
		'greater Austin / Hill Country',
		'Greater Austin',
		$html
	);

	$rest = trim( (string) $rest, '/' );
	if ( $rest === 'training/group-classes' || $rest === 'classes' ) {
		$html = dte_location_austin_inject_group_signup( $html );
	}

	return $html;
}

/**
 * True for Northeast Ohio studio (Cleveland hub ?location=northeast-ohio).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_northeast_ohio_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	$family = array( 'northeast-ohio', 'neohio', 'northeastohio' );
	$hits   = array();
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	if ( isset( $_GET['location'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$hits[] = sanitize_title( wp_unslash( (string) $_GET['location'] ) );
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'northeast ohio' ) ) {
		return true;
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, $family, true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Package Includes from Northeast Ohio franchise ticket (Dec 2026).
 *
 * @param string $name        Package card title.
 * @param bool   $is_facility Facility tab (NE Ohio only offers ETC in-facility).
 * @return array<int, string>|null
 */
function dte_location_northeast_ohio_package_includes( $name, $is_facility ) {
	$name = trim( preg_replace( '/\s+/', ' ', $name ) );
	$key  = strtolower( $name );
	$map  = array(
		// In-home obedience.
		'platinum|0'                     => array( '9 one-on-one sessions', 'Unlimited group classes', 'Additional support' ),
		'gold|0'                         => array( '6 one-on-one sessions', '12 group classes' ),
		'silver|0'                       => array( '3 one-on-one sessions', '8 group classes' ),
		// Service / therapy (in-home only for NE Ohio).
		'psychiatric service dog|0'      => array( 'Unlimited group classes', 'Canine Good Citizen Testing', 'Task Training', 'Public access testing', 'Certification', 'ID cards', 'Registration' ),
		'therapy dog|0'                  => array( 'Unlimited group classes', 'Canine Good Citizen Testing', 'Certification', 'ID cards' ),
		'emotional support animal|0'     => array( '9 one-on-one sessions', 'Unlimited group classes', 'Basic obedience', 'Personalized command' ),
		'personalized autism canine|0'   => array( 'Unlimited group classes', 'Canine Good Citizen Testing', 'Public access testing', 'Certification', 'ID cards', 'Registration' ),
		// Puppy Plus before Puppy so "puppy plus" does not hit the short label.
		'puppy plus|0'                   => array( '4 one-on-one puppy foundational sessions', 'Group classes (with paired obedience package)', 'Place Cot', 'Additional support' ),
		'puppy|0'                        => array( 'Puppy foundational sessions', 'Group classes', 'Additional support' ),
		// Facility: only ETC when present.
		'platinum elite training camp|1' => array( 'Elite Training Camp days', 'Follow-up in-home lessons', 'Unlimited group classes', 'Additional support' ),
		'platinum elite|1'               => array( 'Elite Training Camp days', 'Follow-up in-home lessons', 'Unlimited group classes', 'Additional support' ),
		'etc|1'                          => array( 'Elite Training Camp days', 'Follow-up in-home lessons', 'Unlimited group classes', 'Additional support' ),
	);

	$flag       = $is_facility ? '1' : '0';
	$exact_only = array( 'puppy', 'gold', 'silver' );
	foreach ( $map as $pattern => $lines ) {
		list( $label, $mode ) = explode( '|', $pattern );
		if ( $mode !== $flag ) {
			continue;
		}
		if ( $key === $label ) {
			return $lines;
		}
		if ( in_array( $label, $exact_only, true ) ) {
			continue;
		}
		if ( 0 === strpos( $key, $label ) ) {
			return $lines;
		}
	}
	return null;
}

/**
 * Inject In-Facility tab + Platinum Elite Training Camp only (obedience section).
 *
 * @param string $html Page HTML.
 * @return string
 */
/**
 * Build Platinum Elite Training Camp card HTML from an in-home Platinum card slice.
 *
 * @param string $platinum_card Platinum card HTML.
 * @return string
 */
function dte_location_northeast_ohio_build_etc_card( $platinum_card ) {
	$etc = $platinum_card;
	$etc = preg_replace( '#package-card-in-home-\d+#i', 'package-card-facility-neohio-etc', $etc, 1 );
	if ( ! is_string( $etc ) ) {
		return '';
	}
	$etc = preg_replace( '#(package-name[^>]*>\s*)Platinum(\s*<)#i', '$1Platinum Elite Training Camp$2', $etc, 1 );
	if ( ! is_string( $etc ) ) {
		return '';
	}
	$etc = preg_replace(
		'#(<p class="package-description">).*?(</p>)#is',
		'$1Platinum Elite Training Camp (ETC) is our in-facility day-camp obedience program with follow-up in-home lessons, unlimited group classes, and ongoing support.$2',
		$etc,
		1
	);
	if ( ! is_string( $etc ) ) {
		return '';
	}
	$lines = dte_location_northeast_ohio_package_includes( 'Platinum Elite Training Camp', true );
	if ( $lines && function_exists( 'dte_location_replace_package_includes_block' ) ) {
		$etc = dte_location_replace_package_includes_block( $etc, $lines );
	}
	if ( function_exists( 'dte_location_remove_place_cot_items' ) ) {
		$etc = dte_location_remove_place_cot_items( $etc );
	}
	return is_string( $etc ) ? $etc : '';
}

/**
 * Inject / fill In-Facility tab with Platinum Elite Training Camp only (obedience).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_northeast_ohio_ensure_etc_facility( $html ) {
	if ( ! is_string( $html ) || $html === '' || false !== strpos( $html, 'id="package-card-facility-neohio-etc"' ) ) {
		return $html;
	}

	$offset = 0;
	while ( preg_match( '#id="package-toggle-(\d+)-home-pane"#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
		$tid    = $m[1][0];
		$pos    = (int) $m[0][1];
		$offset = $pos + strlen( $m[0][0] );

		$pane_open = strrpos( substr( $html, 0, $pos + 1 ), '<' );
		if ( false === $pane_open ) {
			continue;
		}
		$depth    = 0;
		$len      = strlen( $html );
		$i        = $pane_open;
		$pane_end = null;
		while ( $i < $len && $i < $pane_open + 60000 ) {
			$next_open  = strpos( $html, '<div', $i );
			$next_close = strpos( $html, '</div>', $i );
			if ( false === $next_close ) {
				break;
			}
			if ( false !== $next_open && $next_open < $next_close ) {
				++$depth;
				$i = $next_open + 4;
				continue;
			}
			--$depth;
			$i = $next_close + 6;
			if ( 0 === $depth ) {
				$pane_end = $next_close;
				break;
			}
		}
		if ( null === $pane_end ) {
			continue;
		}
		$window = substr( $html, $pane_open, $pane_end - $pane_open );
		if ( ! preg_match( '#package-name[^>]*>\s*Platinum\s*<#i', $window )
			|| ! preg_match( '#package-name[^>]*>\s*Silver\s*<#i', $window )
			|| preg_match( '#package-name[^>]*>\s*Psychiatric#i', $window )
		) {
			continue;
		}

		if ( ! preg_match(
			'#<div id="package-card-in-home-\d+" class="wi-package-card-alt">.*?package-name[^>]*>\s*Platinum\s*<.*?(?=<div id="package-card-in-home-|\z)#is',
			$window,
			$pm
		) ) {
			continue;
		}

		$etc = dte_location_northeast_ohio_build_etc_card( $pm[0] );
		if ( $etc === '' ) {
			continue;
		}

		$etc_block = '<div class="row justify-content-center"> <div class="col-12 col-md-6 col-lg-4">' . $etc . '</div> </div>';
		$fac_id    = 'package-toggle-' . $tid . '-facility-pane';
		$fac_pos   = strpos( $html, 'id="' . $fac_id . '"' );

		if ( false !== $fac_pos ) {
			$slice = substr( $html, $fac_pos, 1500 );
			if ( false !== strpos( $slice, 'package-card' ) ) {
				return $html;
			}
			// Insert into the empty "<div class=\"container\"> </div>" after type-heading only.
			$container_at = strpos( $slice, '<div class="container">' );
			if ( false === $container_at ) {
				continue;
			}
			$abs = $fac_pos + $container_at + strlen( '<div class="container">' );
			// Only fill when the container is empty / whitespace before its close.
			$close = strpos( $html, '</div>', $abs );
			if ( false === $close || $close - $abs > 40 ) {
				continue;
			}
			$between = trim( substr( $html, $abs, $close - $abs ) );
			if ( $between !== '' ) {
				continue;
			}
			return substr( $html, 0, $abs ) . $etc_block . substr( $html, $abs );
		}

		// No facility pane yet — add tab + pane after the home tab / inside toggle-content.
		$tab_needle = 'id="package-toggle-' . $tid . '-home-tab"';
		$tab_pos    = strpos( $html, $tab_needle );
		if ( false === $tab_pos ) {
			continue;
		}
		$li_close = stripos( $html, '</li>', $tab_pos );
		if ( false === $li_close ) {
			continue;
		}
		$tab_li = '<li class="nav-item" role="presentation"> <button class="nav-link" id="package-toggle-'
			. esc_attr( $tid )
			. '-facility-tab" data-bs-toggle="tab" data-bs-target="#'
			. esc_attr( $fac_id )
			. '" type="button" role="tab" aria-controls="'
			. esc_attr( $fac_id )
			. '" aria-selected="false"> In-Facility Training </button> </li>';
		$html = substr( $html, 0, $li_close + 5 ) . $tab_li . substr( $html, $li_close + 5 );

		$home_pane = 'id="package-toggle-' . $tid . '-home-pane"';
		$hp        = strpos( $html, $home_pane );
		if ( false === $hp ) {
			return $html;
		}
		// Find end of home pane via bounded depth walk, insert facility pane after it.
		$pane_open = strrpos( substr( $html, 0, $hp + 1 ), '<' );
		$depth     = 0;
		$len       = strlen( $html );
		$i         = $pane_open;
		$end       = null;
		while ( $i < $len && $i < $pane_open + 60000 ) {
			$next_open  = strpos( $html, '<div', $i );
			$next_close = strpos( $html, '</div>', $i );
			if ( false === $next_close ) {
				break;
			}
			if ( false !== $next_open && $next_open < $next_close ) {
				++$depth;
				$i = $next_open + 4;
				continue;
			}
			--$depth;
			$i = $next_close + 6;
			if ( 0 === $depth ) {
				$end = $next_close + 6;
				break;
			}
		}
		if ( null === $end ) {
			return $html;
		}
		$pane = '<div class="tab-pane" id="'
			. esc_attr( $fac_id )
			. '" role="tabpanel" aria-labelledby="package-toggle-'
			. esc_attr( $tid )
			. '-facility-tab"> <div class="container type-heading"> <div class="row"> <div class="col-12 text-center"> <i class="fa-sharp fa-light fa-building type-icon" aria-hidden="true"></i> <h3> In-Facility Training </h3> </div> </div> </div> <div class="container">'
			. $etc_block
			. '</div> </div>';
		return substr( $html, 0, $end ) . $pane . substr( $html, $end );
	}

	return $html;
}

/**
 * Hide empty In-Facility tabs (service/puppy) — NE Ohio only offers ETC in-facility.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_northeast_ohio_hide_empty_facility_tabs( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$hide_ids = array();
	$offset   = 0;
	while ( preg_match( '#id="(package-toggle-\d+-facility-pane)"#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
		$pane_id = $m[1][0];
		$pos     = (int) $m[0][1];
		$offset  = $pos + strlen( $m[0][0] );
		$slice   = substr( $html, $pos, 2500 );
		if ( false !== strpos( $slice, 'id="package-card-' ) ) {
			continue;
		}
		$hide_ids[] = $pane_id;
		$hide_ids[] = str_replace( '-facility-pane', '-facility-tab', $pane_id );
	}

	if ( ! $hide_ids || false !== strpos( $html, 'id="dte-neohio-hide-empty-facility"' ) ) {
		return $html;
	}

	$selectors = array();
	foreach ( array_unique( $hide_ids ) as $id ) {
		$selectors[] = '#' . $id;
		$selectors[] = 'li.nav-item:has(>#' . $id . ')';
	}
	$css  = '<style id="dte-neohio-hide-empty-facility">' . implode( ',', $selectors ) . '{display:none!important}</style>';
	$head = stripos( $html, '</head>' );
	if ( false !== $head ) {
		$html = substr( $html, 0, $head ) . $css . substr( $html, $head );
	}

	return $html;
}

/**
 * Ensure a standalone Puppy card exists beside Puppy Plus (keeps Plus intact).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_northeast_ohio_ensure_puppy_card( $html ) {
	if ( ! is_string( $html ) || $html === '' || false !== strpos( $html, 'package-card-in-home-neohio-puppy' ) ) {
		return $html;
	}

	// Find the Puppy Plus card opening by id near the package-name.
	if ( ! preg_match(
		'#<div id="(package-card-in-home-\d+)" class="wi-package-card-alt">(?:(?!<div id="package-card-).){0,400}package-name[^>]*>\s*Puppy Plus\s*<#is',
		$html,
		$m,
		PREG_OFFSET_CAPTURE
	) ) {
		return $html;
	}

	$open_pos = (int) $m[0][1];
	$tel      = '';
	if ( preg_match( '#href="(tel:[^"]+)"#i', substr( $html, $open_pos, 2500 ), $tm ) ) {
		$tel = $tm[1];
	}
	if ( $tel === '' ) {
		$tel = 'tel:4402901500';
	}

	$includes = '';
	$lines    = dte_location_northeast_ohio_package_includes( 'Puppy', false );
	if ( is_array( $lines ) ) {
		foreach ( $lines as $line ) {
			$includes .= '<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $line ) . ' </div> </div> ';
		}
	}

	$card = '<div id="package-card-in-home-neohio-puppy" class="wi-package-card-alt"> <div class="headings"> <h3 class="h5 package-name"> Puppy </h3> <div class="subheading empty-check-d-none"> Designed for puppies 8 - 24 weeks of age </div> </div> <p class="package-description">Puppy foundational training to build manners, socialization, and core obedience skills for young dogs.</p> <div class="price-details"> <a href="'
		. esc_attr( $tel )
		. '" class="call-link">Call for Pricing</a> <div class="price-disclaimer non-pricing empty-d-none-check"></div> </div> <div class="line-item-groups"> <div class="line-item-group"> <div class="line-item-heading"> Package Includes </div> <div class="line-items row">'
		. $includes
		. '</div> </div> </div> </div> ';

	return substr( $html, 0, $open_pos ) . $card . substr( $html, $open_pos );
}

/**
 * Service / therapy packages: show +$1,000 from Platinum (ticket).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_northeast_ohio_service_price_labels( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$label = '+$' . '1,000 from Platinum';
	foreach ( array( 'Psychiatric Service Dog', 'Therapy Dog', 'Personalized Autism Canine' ) as $name ) {
		// Anchor on package-name so nav/copy hits do not win.
		if ( ! preg_match(
			'#package-name[^>]*>\s*' . preg_quote( $name, '#' ) . '\s*<#i',
			$html,
			$hm,
			PREG_OFFSET_CAPTURE
		) ) {
			continue;
		}
		$hint  = (int) $hm[0][1];
		$start = max( 0, $hint - 400 );
		$slice = substr( $html, $start, 6000 );
		if ( ! preg_match(
			'#<div id="package-card-in-home-[^"]+" class="wi-package-card-alt">.*?package-name[^>]*>\s*'
			. preg_quote( $name, '#' )
			. '\s*<.*?(?=<div id="package-card-(?:in-home|facility)|\z)#is',
			$slice,
			$m
		) ) {
			continue;
		}
		$card = $m[0];
		if ( false === stripos( $card, 'Call for Pricing' ) ) {
			continue;
		}
		$new_card = str_ireplace( 'Call for Pricing', $label, $card );
		if ( is_string( $new_card ) && $new_card !== $card ) {
			$html = str_replace( $card, $new_card, $html );
		}
	}

	return $html;
}

/**
 * Northeast Ohio package corrections (ticket Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest.
 * @return string
 */
function dte_location_apply_northeast_ohio_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_northeast_ohio_market( $location ) ) {
		return $html;
	}

	$html = dte_location_northeast_ohio_ensure_etc_facility( $html );
	$html = dte_location_northeast_ohio_ensure_puppy_card( $html );
	$html = dte_location_northeast_ohio_hide_empty_facility_tabs( $html );

	// Place Cot only on Puppy Plus — strip everywhere first, then restore via includes.
	$html = dte_location_remove_place_cot_items( $html );

	$updated = preg_replace_callback(
		'#<div id="(package-card-(in-home|facility)[^"]*)" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)|\z)#is',
		static function ( $m ) {
			$card        = $m[0];
			$is_facility = ( false !== strpos( $m[1], 'facility' ) );

			if ( ! preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
				&& ! preg_match( '#<h[23][^>]*>\s*([^<]+?)\s*</h[23]>#i', $card, $tm )
			) {
				return $card;
			}
			$name  = trim( html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) );
			$lines = dte_location_northeast_ohio_package_includes( $name, $is_facility );
			if ( ! $lines ) {
				return $card;
			}
			return dte_location_replace_package_includes_block( $card, $lines );
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	$html = dte_location_northeast_ohio_service_price_labels( $html );

	// Puppy Plus goals: ETC / Platinum / Gold order; drop Service Dog goal copy.
	$html = str_ireplace(
		array(
			'Gold/Platinum: Shape a solid foundation',
			'Service Dog; Foundation development for specific jobs: introduction to task work; introduction to public access; socialization and neutralization training; foundation for specialized tasks',
			'*For potential Service Dog puppies: We will work on foundation development for specific jobs: introduction to task work; introduction to public access; socialization and neutralization training; and foundation for specialized tasks. Please call for additional details.',
		),
		array(
			'ETC/Platinum/Gold: Shape a solid foundation',
			'',
			'',
		),
		$html
	);

	// Drop Platinum shell lines franchisee rejected.
	$html = str_ireplace(
		array(
			'Elite testing',
			'Elite Testing',
			'Specialty task preparation',
			'Special Task Preparation',
		),
		'',
		$html
	);

	// Remove empty check rows left after stripping those labels.
	$cleaned = preg_replace(
		'#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*>\s*</i>\s*</div>\s*</div>#i',
		'',
		$html
	);
	if ( is_string( $cleaned ) ) {
		$html = $cleaned;
	}

	// Hide empty Equipment Included groups (Place Cot was the only item).
	$cleaned = preg_replace(
		'#<div class="line-item-group">\s*<div class="line-item-heading">\s*Equipment Included\b.*?</div>\s*<div class="line-items row">\s*</div>\s*</div>#is',
		'',
		$html
	);
	if ( is_string( $cleaned ) ) {
		$html = $cleaned;
	}

	$html = dte_location_northeast_ohio_chrome_fixes( $html, $location, $rest );

	if ( false === strpos( $html, 'id="dte-northeast-ohio-packages"' ) ) {
		$head = stripos( $html, '</head>' );
		$meta = '<meta id="dte-northeast-ohio-packages" name="dte-northeast-ohio-packages" content="1" />';
		if ( false !== $head ) {
			$html = substr( $html, 0, $head ) . $meta . substr( $html, $head );
		}
	}

	return $html;
}

/**
 * NEO chrome / schema / naming / icons (master list leftovers). Cleveland hub only.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest.
 * @return string
 */
function dte_location_northeast_ohio_chrome_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// #17 — Personal Protection not offered.
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'Personal Protection' );
	}

	// #21 — empty Payment Options href.
	$pay = preg_replace(
		'#(<a\b[^>]*\bhref=(["\']))\2([^>]*>\s*Payment Options\s*</a>)#i',
		'$1/cleveland/about/payment-options$2$3',
		$html
	);
	if ( is_string( $pay ) ) {
		$html = $pay;
	}

	// #23 — Painsville typo.
	$html = str_ireplace(
		array( 'Painsville', 'painsville' ),
		array( 'Painesville', 'painesville' ),
		$html
	);

	// #43 — awkward "Northeast Ohio, OH".
	$html = str_ireplace(
		array(
			'Dog Training Elite Northeast Ohio, OH',
			'Northeast Ohio, OH',
			'in Cleveland Metro',
			'Cleveland Metro',
		),
		array(
			'Dog Training Elite Northeast Ohio',
			'Northeast Ohio',
			'in Northeast Ohio',
			'Northeast Ohio',
		),
		$html
	);

	// #19 — hide outdated Puppy Essentials Webinar blocks (bounded card/section only).
	if ( false !== stripos( $html, 'Puppy Essentials Webinar' ) ) {
		$cleaned = preg_replace(
			'#<(article|section|div)\b[^>]{0,200}>[^<]{0,400}Puppy Essentials Webinar[\s\S]{0,4000}?</\1>#i',
			'',
			$html,
			8
		);
		if ( is_string( $cleaned ) ) {
			$html = $cleaned;
		}
		$html = str_ireplace( 'Puppy Essentials Webinar', '', $html );
	}

	// #14 — package icons: FA star when package-icon is empty / missing img|i.
	$iconed = preg_replace_callback(
		'#(<div id="package-card-[^"]+" class="wi-package-card-alt">\s*)(<div class="package-icon">\s*</div>|<div class="headings">)#i',
		static function ( $m ) {
			if ( 0 === stripos( $m[2], '<div class="headings">' ) ) {
				return $m[1] . '<div class="package-icon"><i class="fa-solid fa-star dte-package-star" aria-hidden="true"></i></div> ' . $m[2];
			}
			return $m[1] . '<div class="package-icon"><i class="fa-solid fa-star dte-package-star" aria-hidden="true"></i></div>';
		},
		$html
	);
	if ( is_string( $iconed ) ) {
		$html = $iconed;
	}

	// #36 — home title / OG toward NEO + Highland Heights (leave on-page H1 alone).
	if ( $rest === '' || $rest === 'pricing' || $rest === 'contact' ) {
		$title = ( $rest === 'pricing' )
			? 'Dog Training Packages in Northeast Ohio | Highland Heights'
			: ( ( $rest === 'contact' )
				? 'Contact Dog Training Elite Northeast Ohio | Highland Heights'
				: 'Dog Training in Northeast Ohio | Highland Heights, OH' );
		$attr  = esc_attr( $title );
		$t1    = preg_replace( '#<title>[^<]*</title>#i', '<title>' . esc_html( $title ) . '</title>', $html, 1 );
		if ( is_string( $t1 ) ) {
			$html = $t1;
		}
		$t2 = preg_replace( '#(<meta property="og:title" content=")[^"]*#i', '$1' . $attr, $html, 1 );
		if ( is_string( $t2 ) ) {
			$html = $t2;
		}
	}

	// #16 / #32 — force NEO facility into LocalBusiness JSON-LD (all blocks).
	$html = dte_location_northeast_ohio_fix_schema( $html, $location );

	// #34 — ensure cities hub has a canonical when missing.
	if ( ( $rest === 'cities-we-serve' || $rest === '' ) && false === stripos( $html, 'rel="canonical"' ) ) {
		$canon = ( $rest === 'cities-we-serve' ) ? 'https://www.dogtrainingelite.com/cleveland/cities-we-serve' : 'https://www.dogtrainingelite.com/cleveland';
		$head  = stripos( $html, '</head>' );
		if ( false !== $head ) {
			$html = substr( $html, 0, $head ) . '<link rel="canonical" href="' . esc_url( $canon ) . '" />' . substr( $html, $head );
		}
	}

	return $html;
}

/**
 * Patch LocalBusiness schema for NEO facility address / geo / name.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_northeast_ohio_fix_schema( $html, $location ) {
	$address = '6119 Highland Rd, Highland Heights, OH 44143';
	$lat     = '41.552763';
	$lng     = '-81.458618';
	$name    = 'Dog Training Elite Northeast Ohio';
	$phone   = trim( (string) ( isset( $location['phone'] ) ? $location['phone'] : '' ) );
	if ( $phone === '' ) {
		$phone = '440-528-0721';
	}
	if ( function_exists( 'dte_location_public_facility_address' ) ) {
		$fac = dte_location_public_facility_address( $location );
		if ( is_string( $fac ) && $fac !== '' ) {
			$address = $fac;
		}
	}
	$point = function_exists( 'dte_location_point' ) ? dte_location_point( $location ) : null;
	if ( is_array( $point ) && ! empty( $point['lat'] ) && ! empty( $point['lng'] ) ) {
		$lat = (string) $point['lat'];
		$lng = (string) $point['lng'];
	}

	$patched = preg_replace_callback(
		'#<script\b[^>]*type=(["\'])application/ld\+json\1[^>]*>\s*(\{[\s\S]*?\})\s*</script>#i',
		static function ( $m ) use ( $address, $lat, $lng, $name, $phone ) {
			$json = $m[2];
			if ( false === stripos( $json, 'LocalBusiness' ) ) {
				return $m[0];
			}
			// Skip corporate Sandy leftovers if somehow present on location pages.
			if ( false !== stripos( $json, 'Sandy' ) || false !== stripos( $json, '801-336-5222' ) ) {
				return '';
			}
			$json = preg_replace( '#"name"\s*:\s*"[^"]*"#', '"name": ' . wp_json_encode( $name ), $json, 1 );
			$json = preg_replace( '#"telephone"\s*:\s*"[^"]*"#', '"telephone": ' . wp_json_encode( $phone ), $json, 1 );
			$json = preg_replace( '#"streetAddress"\s*:\s*"[^"]*"#', '"streetAddress": ' . wp_json_encode( $address ), $json );
			$json = preg_replace( '#"addressLocality"\s*:\s*"[^"]*"#', '"addressLocality": "Highland Heights"', $json );
			$json = preg_replace( '#"addressRegion"\s*:\s*"[^"]*"#', '"addressRegion": "OH"', $json );
			$json = preg_replace( '#"postalCode"\s*:\s*"[^"]*"#', '"postalCode": "44143"', $json );
			$json = preg_replace( '#"latitude"\s*:\s*"[^"]*"#', '"latitude": ' . wp_json_encode( $lat ), $json );
			$json = preg_replace( '#"longitude"\s*:\s*"[^"]*"#', '"longitude": ' . wp_json_encode( $lng ), $json );
			$json = preg_replace( '#"url"\s*:\s*"/cleveland"#', '"url": "https://www.dogtrainingelite.com/cleveland"', $json );
			if ( ! is_string( $json ) || $json === '' ) {
				return $m[0];
			}
			return '<script type="application/ld+json">' . $json . '</script>';
		},
		$html
	);

	return is_string( $patched ) ? $patched : $html;
}

/**
 * True for Salt Lake City (Oakley) — not Northern Utah / Utah County.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_salt_lake_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	$family = array( 'salt-lake-city', 'slc' );
	$hits   = array();
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	foreach ( $hits as $hit ) {
		if ( in_array( strtolower( trim( (string) $hit, '/' ) ), $family, true ) ) {
			return true;
		}
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'salt lake' ) ) {
		return true;
	}
	return false;
}

/**
 * SLC public / tracking phone → franchisee line shown on Setmore.
 *
 * @return string
 */
function dte_location_salt_lake_display_phone() {
	return '801-266-4802';
}

/**
 * SLC facility / about photo (replaces Dallas stock next to map).
 *
 * @return string Absolute media URL when possible.
 */
function dte_location_salt_lake_facility_photo_url() {
	$path = '/oak/files/images/team/locations/salt-lake-city/DTE-SLC-About.jpg';
	if ( function_exists( 'dte_media_base' ) ) {
		$base = rtrim( (string) dte_media_base(), '/' );
		if ( $base !== '' ) {
			return $base . $path;
		}
	}
	return 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media' . $path;
}

/**
 * Oakley / SLC package includes (source of truth from ticket).
 *
 * @param string $name        Package card title.
 * @param bool   $is_facility Facility tab.
 * @return array<int, string>|null
 */
function dte_location_salt_lake_package_includes( $name, $is_facility ) {
	$name = trim( preg_replace( '/\s+/', ' ', $name ) );
	$key  = strtolower( $name );
	$map  = array(
		// Obedience in-home.
		'silver|0'                     => array( '4 in-home lessons' ),
		'gold|0'                       => array( '5 in-home lessons', '12 group classes' ),
		'platinum|0'                   => array( '8 in-home lessons', 'Unlimited group classes', 'Lifetime support' ),
		// Obedience facility.
		'gold|1'                       => array( '5 day day-camp', '2 in-home lessons', '16 group classes' ),
		'platinum|1'                   => array( '10 day day-camp', '3 in-home lessons', 'Unlimited group classes', 'Lifetime support' ),
		'platinum elite|1'             => array( '10 day day-camp', '3 in-home lessons', 'Unlimited group classes', 'Lifetime support' ),
		// Puppy.
		'gold puppy|0'                 => array( '6 in-home lessons', 'Unlimited puppy group classes up to 6 months of age' ),
		'puppy plus|0'                 => array( '6 in-home lessons', 'Unlimited puppy group classes up to 6 months of age' ),
		'platinum puppy|1'             => array( '10 day day-camp', '4 in-home lessons', 'Unlimited puppy group classes up to 6 months of age' ),
		'elite puppy day camp|1'       => array( '10 day day-camp', '4 in-home lessons', 'Unlimited puppy group classes up to 6 months of age' ),
		'elite puppy|1'                => array( '10 day day-camp', '4 in-home lessons', 'Unlimited puppy group classes up to 6 months of age' ),
		// Therapy / ESA.
		'therapy dog|0'                => array( '8 in-home lessons', 'Unlimited group classes', 'Lifetime support', 'Therapy dog testing', 'Bandana & ID cards' ),
		'therapy dog|1'                => array( '8 in-home lessons', 'Unlimited group classes', 'Lifetime support', 'Therapy dog testing', 'Bandana & ID cards' ),
		'emotional support animal|0'   => array( '8 in-home lessons', 'Unlimited group classes', 'Lifetime support', 'Emotional support letter & certificate' ),
		'emotional support animal|1'   => array( '8 in-home lessons', 'Unlimited group classes', 'Lifetime support', 'Emotional support letter & certificate' ),
		// Service.
		'psychiatric service dog|0'    => array( '4 public access lessons', '8 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'psychiatric service dog|1'    => array( '4 public access lessons', '8 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'personalized autism canine|0' => array( '4 public access lessons', '10 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'personalized autism canine|1' => array( '4 public access lessons', '10 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'mobility support|0'           => array( '4 public access lessons', '12 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'mobility support|1'           => array( '4 public access lessons', '12 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'mobility support service dog|0' => array( '4 public access lessons', '12 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'mobility support service dog|1' => array( '4 public access lessons', '12 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'medical alert dog|0'          => array( '4 public access lessons', '18 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'medical alert dog|1'          => array( '4 public access lessons', '18 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'medical response|0'           => array( '4 public access lessons', '12 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		'medical response|1'           => array( '4 public access lessons', '12 task lessons', 'Unlimited group classes', 'Lifetime support', 'ID cards', 'Service vest', 'Certificate of completion' ),
		// Personal protection.
		'personal protection - level 1|0' => array( '12 in-home lessons', '15 group classes', 'Bark & hold, initial bite work' ),
		'personal protection - level 1|1' => array( '12 in-home lessons', '15 group classes', 'Bark & hold, initial bite work' ),
		'personal protection - level 2|0' => array( '12 in-home lessons', '15 group classes', 'Bite work & targeting' ),
		'personal protection - level 2|1' => array( '12 in-home lessons', '15 group classes', 'Bite work & targeting' ),
		'personal protection - level 3|0' => array( '12 in-home lessons', 'Unlimited group classes', 'Passive protection & off leash bite work' ),
		'personal protection - level 3|1' => array( '12 in-home lessons', 'Unlimited group classes', 'Passive protection & off leash bite work' ),
		'personal protection - level 4|0' => array( '12 in-home lessons', 'Unlimited group classes', 'Home invasion & car break in simulations' ),
		'personal protection - level 4|1' => array( '12 in-home lessons', 'Unlimited group classes', 'Home invasion & car break in simulations' ),
		'level 1|0'                    => array( '12 in-home lessons', '15 group classes', 'Bark & hold, initial bite work' ),
		'level 1|1'                    => array( '12 in-home lessons', '15 group classes', 'Bark & hold, initial bite work' ),
		'level 2|0'                    => array( '12 in-home lessons', '15 group classes', 'Bite work & targeting' ),
		'level 2|1'                    => array( '12 in-home lessons', '15 group classes', 'Bite work & targeting' ),
		'level 3|0'                    => array( '12 in-home lessons', 'Unlimited group classes', 'Passive protection & off leash bite work' ),
		'level 3|1'                    => array( '12 in-home lessons', 'Unlimited group classes', 'Passive protection & off leash bite work' ),
		'level 4|0'                    => array( '12 in-home lessons', 'Unlimited group classes', 'Home invasion & car break in simulations' ),
		'level 4|1'                    => array( '12 in-home lessons', 'Unlimited group classes', 'Home invasion & car break in simulations' ),
	);

	$flag = $is_facility ? '1' : '0';
	foreach ( $map as $pattern => $lines ) {
		list( $label, $mode ) = explode( '|', $pattern );
		if ( $mode !== $flag ) {
			continue;
		}
		if ( $key === $label || 0 === strpos( $key, $label ) ) {
			return $lines;
		}
	}
	return null;
}

/**
 * Apply Oakley package includes across SLC package cards.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_apply_salt_lake_packages( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$updated = preg_replace_callback(
		'#<div id="(package-card-(in-home|facility)-\d+(?:-2)?)" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)-|\z)#is',
		static function ( $m ) {
			$card        = $m[0];
			$is_facility = ( false !== strpos( $m[1], 'facility-' ) )
				|| (bool) preg_match( '/\d+\s*-?\s*day camp/i', $card );

			if ( ! preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
				&& ! preg_match( '#<h[23][^>]*class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
				&& ! preg_match( '#<h[23][^>]*>\s*([^<]+?)\s*</h[23]>#i', $card, $tm )
			) {
				return $card;
			}
			$name = trim( html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) );
			$lname = strtolower( $name );

			// Drop extra in-home puppy product SLC does not offer.
			if ( ! $is_facility && ( $lname === 'elite puppy prep' || false !== stripos( $name, 'Elite Puppy Prep' ) ) ) {
				return '';
			}

			// Rename facility Platinum to franchisee label.
			if ( $is_facility && $lname === 'platinum' ) {
				$card = preg_replace(
					'#(package-name[^>]*>\s*)Platinum(\s*<)#i',
					'$1Platinum Elite Training Camp$2',
					$card,
					1
				);
				$name = 'Platinum Elite Training Camp';
			}
			if ( ! $is_facility && ( $lname === 'puppy plus' || $lname === 'gold puppy' ) ) {
				$card = preg_replace(
					'#(package-name[^>]*>\s*)(?:Puppy Plus|Gold Puppy)(\s*<)#i',
					'$1Gold Puppy$2',
					$card,
					1
				);
				$name = 'Gold Puppy';
			}
			if ( $is_facility && ( false !== stripos( $name, 'Elite Puppy' ) || $lname === 'puppy plus' || $lname === 'platinum puppy' ) ) {
				$card = preg_replace(
					'#(package-name[^>]*>\s*)[^<]+(\s*<)#i',
					'$1Platinum Puppy$2',
					$card,
					1
				);
				$name = 'Platinum Puppy';
			}

			// Scrub leftover Elite Puppy Prep marketing copy inside kept cards.
			$card = str_ireplace(
				'With our Elite Puppy Prep program, your puppy will be ready to learn advanced obedience training and other specialty trainings you want for your pup.',
				'This program gets your puppy ready for advanced obedience and the specialty training you want for your pup.',
				$card
			);

			$lines = dte_location_salt_lake_package_includes( $name, $is_facility );
			if ( ! $lines ) {
				return $card;
			}
			return dte_location_replace_package_includes_block( $card, $lines );
		},
		$html
	);

	$html = is_string( $updated ) ? $updated : $html;

	// Bounded post-pass: facility Platinum title (in case card walk missed nested markup).
	$html = preg_replace(
		'#(id="package-card-facility-\d+(?:-2)?"[^>]*>.{0,900}?package-name[^>]*>\s*)Platinum(\s*</)#is',
		'$1Platinum Elite Training Camp$2',
		$html
	);
	if ( ! is_string( $html ) ) {
		return '';
	}

	// SLC shell often only has Facility Gold for obedience — inject Elite Training Camp.
	$html = dte_location_salt_lake_ensure_facility_platinum( $html );

	return is_string( $html ) ? $html : '';
}

/**
 * Ensure Facility Platinum Elite Training Camp card exists (clone Facility Gold if needed).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_salt_lake_ensure_facility_platinum( $html ) {
	if ( ! is_string( $html ) || $html === '' || false !== stripos( $html, 'Platinum Elite Training Camp' ) ) {
		return $html;
	}

	$updated = preg_replace_callback(
		'#(<div id="package-card-facility-\d+" class="wi-package-card-alt">.*?)(?=<div id="package-card-)#is',
		static function ( $m ) {
			$card = $m[1];
			if ( ! preg_match( '#package-name[^>]*>\s*Gold\s*<#i', $card ) ) {
				return $m[0];
			}
			$clone = $card;
			$clone = preg_replace( '#package-card-facility-\d+#i', 'package-card-facility-elite-platinum', $clone, 1 );
			$clone = preg_replace( '#(package-name[^>]*>\s*)Gold(\s*<)#i', '$1Platinum Elite Training Camp$2', $clone, 1 );
			$clone = preg_replace(
				'#(<p class="package-description">).*?(</p>)#is',
				'$1Platinum Elite Training Camp is our in-facility advanced obedience / behavioral program with day-camp training, follow-up in-home lessons, unlimited group classes, and lifetime support.$2',
				$clone,
				1
			);
			$lines = dte_location_salt_lake_package_includes( 'Platinum Elite Training Camp', true );
			if ( $lines && function_exists( 'dte_location_replace_package_includes_block' ) ) {
				$clone = dte_location_replace_package_includes_block( $clone, $lines );
			}
			return $card . $clone;
		},
		$html,
		1
	);

	return is_string( $updated ) ? $updated : $html;
}

/**
 * One generic Setmore signup for SLC group classes (not per-class product links).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_salt_lake_unify_group_signup( $html ) {
	$hub = 'https://dogtrainingelite9007.setmore.com/';
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// Point every Setmore class product URL at the hub booking page.
	$html = preg_replace(
		'#https?://dogtrainingelite9007\.setmore\.com/[^"\'\s<>]*#i',
		$hub,
		$html
	);
	if ( ! is_string( $html ) ) {
		return $html;
	}

	// Keep a single Sign Up control: hide extras after the first in the cards block.
	if ( false === stripos( $html, 'dte-slc-one-signup' ) ) {
		$css = '<style id="dte-slc-one-signup">.wi-group-classes-cards-1 a.sign-up{display:none!important}.wi-group-classes-cards-1 .well.item:first-child a.sign-up,.wi-group-classes-cards-1 .item:first-of-type a.sign-up{display:inline-block!important;width:auto!important}</style>';
		$cta = '<div class="text-center my-6 dte-slc-group-signup"><a class="sign-up btn btn-primary" href="' . esc_url( $hub ) . '" target="_blank" rel="noopener noreferrer">Sign Up for Group Classes</a></div>';
		$html = str_replace( '</head>', $css . '</head>', $html );
		$anchor = stripos( $html, 'id="group-classes"' );
		if ( false !== $anchor ) {
			$window = substr( $html, $anchor, 4500 );
			$rel    = stripos( $window, 'distractions screaming for their attention' );
			if ( false !== $rel ) {
				$p_rel = stripos( $window, '</p>', $rel );
				if ( false !== $p_rel ) {
					$at   = $anchor + $p_rel + 4;
					$html = substr( $html, 0, $at ) . $cta . substr( $html, $at );
				}
			}
		}
	}

	return $html;
}

/**
 * True for Kansas City market.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_kansas_city_market( $location ) {
	$hits = array();
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	$path = isset( $location['path'] ) ? strtolower( trim( (string) $location['path'], '/' ) ) : '';
	if ( $path !== '' ) {
		$hits[] = $path;
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( $hit === 'kansas-city' || $hit === 'kansascity' ) {
			return true;
		}
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'kansas city' ) ) {
		return true;
	}
	if ( ! empty( $location['city'] ) && false !== stripos( (string) $location['city'], 'kansas city' ) ) {
		return true;
	}

	return false;
}

/**
 * Kansas City Therapy Dog Package Includes (franchise ticket Dec 2026).
 *
 * @return array<int, string>
 */
function dte_location_kansas_city_therapy_includes() {
	return array(
		'10-12 one-on-one sessions',
		'Lifetime group classes',
		'Elite Therapy Dog testing',
		'Certification',
		'Specialty task preparation',
	);
}

/**
 * Kansas City package includes by card name (franchise tickets Dec 2026).
 *
 * @param string $name        Package card title.
 * @param bool   $is_facility True for facility / camp cards.
 * @return array<int, string>|null
 */
function dte_location_kansas_city_package_includes( $name, $is_facility = false ) {
	$name = trim( preg_replace( '/\s+/', ' ', (string) $name ) );
	$key  = strtolower( $name );
	$flag = $is_facility ? '1' : '0';

	$map = array(
		// Gold: 24 group classes (was 8 / “6 months”).
		'gold|0'                    => array( '5 one-on-one sessions', '24 group classes' ),
		'gold|1'                    => array( '5 day camp training days', '2 one-on-one sessions', '24 group classes' ),
		// Psychiatric Support: 15 sessions + lifetime groups (was 12 / 16).
		'psychiatric service dog|0' => array(
			'15 one-on-one sessions',
			'Lifetime group classes',
			'Public access testing',
			'Certification',
			'ID cards & registration',
		),
		'psychiatric service dog|1' => array(
			'15-day camp training days',
			'One-on-one sessions',
			'Lifetime group classes',
			'Public access testing',
			'Certification',
			'ID cards & registration',
		),
		'therapy dog|0'             => dte_location_kansas_city_therapy_includes(),
		'therapy dog|1'             => array(
			'10-12 one-on-one sessions',
			'Lifetime group classes',
			'Elite Therapy Dog testing',
			'Certification',
			'Specialty task preparation',
		),
	);

	foreach ( $map as $pattern => $lines ) {
		list( $label, $mode ) = explode( '|', $pattern );
		if ( $mode !== $flag ) {
			continue;
		}
		if ( $key === $label || 0 === strpos( $key, $label ) ) {
			return $lines;
		}
	}

	return null;
}

/**
 * Ensure a Therapy Dog package card exists for Kansas City.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_kansas_city_ensure_therapy_card( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( preg_match( '#package-name[^>]*>\s*Therapy Dog\s*<#i', $html ) ) {
		return $html;
	}

	$tel = 'tel:8162392766';
	if ( preg_match( '#href="(tel:[^"]+)"#i', $html, $tm ) ) {
		$tel = $tm[1];
	}

	$includes = '';
	foreach ( dte_location_kansas_city_package_includes( 'Therapy Dog', false ) as $line ) {
		$includes .= '<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $line ) . ' </div> </div> ';
	}

	$card = '<div id="package-card-in-home-kc-therapy" class="wi-package-card-alt"> <div class="headings"> <h3 class="h5 package-name"> Therapy Dog </h3> </div> <p class="package-description">A therapy dog volunteers along side the handler to provide comfort for others wherever a therapy dog is permitted. Therapy dogs learn to master basic obedience, as well as perform select specialty commands.</p> <div class="price-details"> <a href="'
		. esc_attr( $tel )
		. '" class="call-link">Call for Pricing</a> <div class="price-disclaimer non-pricing empty-d-none-check"></div> </div> <div class="line-item-groups"> <div class="line-item-group"> <div class="line-item-heading"> Package Includes </div> <div class="line-items row">'
		. $includes
		. '</div> </div> </div> </div> ';

	// Prefer inserting after Psychiatric Service Dog inside the service/therapy group.
	if ( preg_match(
		'#(<div id="package-card-in-home-[^"]+" class="wi-package-card-alt">.*?package-name[^>]*>\s*Psychiatric Service Dog\s*<.*?)(?=<div id="package-card-(?:in-home|facility)|</div>\s*</div>\s*</section>)#is',
		$html,
		$m,
		PREG_OFFSET_CAPTURE
	) ) {
		$end = (int) $m[0][1] + strlen( $m[0][0] );
		return substr( $html, 0, $end ) . $card . substr( $html, $end );
	}

	if ( preg_match( '#(id="package-category-service-therapy"[^>]*>)#i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		// Fall back: insert before the next package-group section end by placing after first package-card in that section.
		$start = (int) $m[0][1];
		$slice = substr( $html, $start, 80000 );
		if ( preg_match( '#<div id="package-card-in-home-[^"]+" class="wi-package-card-alt">#i', $slice, $cm, PREG_OFFSET_CAPTURE ) ) {
			$at = $start + (int) $cm[0][1];
			return substr( $html, 0, $at ) . $card . substr( $html, $at );
		}
	}

	return $html;
}

/**
 * Kansas City package corrections — Gold, Psychiatric, Therapy (franchise tickets Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest.
 * @return string
 */
function dte_location_apply_kansas_city_fixes( $html, $location, $rest = '' ) {
	unset( $rest );
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_kansas_city_market( $location ) ) {
		return $html;
	}

	$html = dte_location_kansas_city_ensure_therapy_card( $html );

	$updated = preg_replace_callback(
		'#<div id="(package-card-(in-home|facility)[^"]*)" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)|\z)#is',
		static function ( $m ) {
			$card        = $m[0];
			$is_facility = ( false !== strpos( $m[1], 'facility' ) )
				|| (bool) preg_match( '/\d+\s*-?\s*day camp/i', $card );

			if ( ! preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
				&& ! preg_match( '#<h[23][^>]*>\s*([^<]+?)\s*</h[23]>#i', $card, $tm )
			) {
				return $card;
			}
			$name  = trim( html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) );
			$lines = dte_location_kansas_city_package_includes( $name, $is_facility );
			if ( ! $lines || ! function_exists( 'dte_location_replace_package_includes_block' ) ) {
				return $card;
			}
			return dte_location_replace_package_includes_block( $card, $lines );
		},
		$html
	);

	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// Shell leftovers if a card was missed by the package-name match.
	$html = str_ireplace(
		array(
			'16 group classes',
			'8 group classes',
		),
		array(
			'Lifetime group classes',
			'24 group classes',
		),
		$html
	);

	return is_string( $html ) ? $html : '';
}

/**
 * Twin Cities / Minneapolis market gate.
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_minneapolis_market( $location ) {
	$hits = array();
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	$path = isset( $location['path'] ) ? strtolower( trim( (string) $location['path'], '/' ) ) : '';
	if ( $path !== '' ) {
		$hits[] = $path;
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, array( 'minneapolis', 'twin-cities', 'twincities', 'msp' ), true ) ) {
			return true;
		}
	}
	if ( ! empty( $location['name'] ) && ( false !== stripos( (string) $location['name'], 'twin cities' ) || false !== stripos( (string) $location['name'], 'minneapolis' ) ) ) {
		return true;
	}
	if ( ! empty( $location['city'] ) && ( false !== stripos( (string) $location['city'], 'minneapolis' ) || false !== stripos( (string) $location['city'], 'twin cities' ) ) ) {
		return true;
	}

	return false;
}

/**
 * Twin Cities Silver package includes (franchise audit Dec 2026).
 *
 * @return array<int, string>
 */
function dte_location_minneapolis_silver_includes() {
	return array(
		'3 one-on-one sessions',
		'8 group classes',
	);
}

/**
 * Adjust Twin Cities Platinum/Gold session counts in-place (keep other include lines).
 *
 * @param string $card Package card HTML.
 * @param string $name Package name.
 * @return string
 */
function dte_location_minneapolis_tune_package_card( $card, $name ) {
	$key = strtolower( trim( preg_replace( '/\s+/', ' ', (string) $name ) ) );
	if ( $key === 'platinum' || 0 === strpos( $key, 'platinum' ) ) {
		$card = preg_replace( '/\d+\s+one-on-one sessions/i', '12 one-on-one sessions', $card, 1 );
		$card = is_string( $card ) ? $card : '';
		$card = preg_replace( '/\d+\s+group classes/i', '16 group classes', $card, 1 );
		return is_string( $card ) ? $card : '';
	}
	if ( $key === 'gold' || 0 === strpos( $key, 'gold' ) ) {
		$card = preg_replace( '/\d+\s+group classes/i', '8 group classes', $card, 1 );
		return is_string( $card ) ? $card : '';
	}

	return $card;
}

/**
 * Ensure a Silver obedience package card exists for Twin Cities.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_minneapolis_ensure_silver_card( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( preg_match( '#package-name[^>]*>\s*Silver\s*<#i', $html ) ) {
		return $html;
	}

	$tel = 'tel:7633736904';
	if ( preg_match( '#href="(tel:[^"]+)"#i', $html, $tm ) ) {
		$tel = $tm[1];
	}

	$includes = '';
	foreach ( dte_location_minneapolis_silver_includes() as $line ) {
		$includes .= '<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $line ) . ' </div> </div> ';
	}

	$card = '<div id="package-card-in-home-msp-silver" class="wi-package-card-alt"> <div class="headings"> <h3 class="h5 package-name"> Silver </h3> </div> <p class="package-description">Silver builds foundational obedience with focused one-on-one sessions and group class support.</p> <div class="price-details"> <a href="'
		. esc_attr( $tel )
		. '" class="call-link">Call for Pricing</a> <div class="price-disclaimer non-pricing empty-d-none-check"></div> </div> <div class="line-item-groups"> <div class="line-item-group"> <div class="line-item-heading"> Package Includes </div> <div class="line-items row">'
		. $includes
		. '</div> </div> </div> </div> ';

	// Insert after the obedience Gold card only (exact name Gold).
	if ( ! preg_match_all(
		'#<div id="package-card-in-home-[^"]+" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)|\z)#is',
		$html,
		$cards,
		PREG_OFFSET_CAPTURE
	) ) {
		return $html;
	}
	foreach ( $cards[0] as $hit ) {
		$block = $hit[0];
		$start = (int) $hit[1];
		if ( ! preg_match( '#package-name[^>]*>\s*Gold\s*<#i', $block ) ) {
			continue;
		}
		if ( preg_match( '#package-name[^>]*>\s*[^<]*Puppy#i', $block ) || false !== stripos( $block, 'Puppy Plus' ) ) {
			continue;
		}
		$end = $start + strlen( $block );
		return substr( $html, 0, $end ) . $card . substr( $html, $end );
	}

	return $html;
}

/**
 * Twin Cities (/minneapolis) franchise audit fixes — Dec 2026 ticket.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_minneapolis_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_minneapolis_market( $location ) ) {
		return $html;
	}

	$rest = trim( (string) $rest, '/' );

	// Raw Oak template tags left in mirror HTML.
	$html = preg_replace( '#\{nav_main\}#i', '', $html );
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace( '#\{loop:item\}.*?\{/loop:item\}#is', '', $html );
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace( '#\{loop:hours\}.*?\{/loop:hours\}#is', '', $html );
	$html = is_string( $html ) ? $html : '';
	$html = str_ireplace( array( '{item}', '{period}' ), '', $html );

	// Call [Number]Us mash — keep a visible space before mobile "Us".
	$html = preg_replace(
		'#(<span\b[^>]*\bd-inline\b[^>]*\bd-xl-none\b[^>]*>)\s*Us(\s*</span>)#i',
		'$1 Us$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Common typos / grammar in copy and alts.
	$html = str_ireplace(
		array(
			'recieving',
			'recieiving',
			'behaviorial',
			'An golden',
			'along side',
			'selective breedings',
			"Twin Cities's",
			'Teaching your dog this commands',
			'with receiving expert training',
		),
		array(
			'receiving',
			'receiving',
			'behavioral',
			'A golden',
			'alongside',
			'selective breeding',
			"Twin Cities'",
			'Teaching your dog these commands',
			'receiving expert training',
		),
		$html
	);

	// About: years of experience.
	$html = str_ireplace(
		array(
			'over 45 years of proven experience',
			'over 45 years',
			'45 years of proven experience',
		),
		array(
			'40+ years of proven experience',
			'40+ years',
			'40+ years of proven experience',
		),
		$html
	);

	// Training: competitor trademark + preferred heading.
	$html = str_ireplace(
		array(
			'Off Leash K9 Training',
			'Off-Leash K9 Training',
			'off leash k9 training',
			'Off Leash K9',
			'off leash k9',
		),
		array(
			'Off-Leash Dog Training',
			'Off-Leash Dog Training',
			'off-leash dog training',
			'Off-Leash Dog',
			'off-leash dog',
		),
		$html
	);
	$html = preg_replace(
		'#Minneapolis\s*/\s*St\.?\s*Paul\s+Off-?Leash\s+K9\s+Training#i',
		'Minneapolis / St. Paul Off-Leash Dog Training',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// No facility / camps / academy programs.
	if ( function_exists( 'dte_location_remove_pricing_toggle' ) ) {
		$html = dte_location_remove_pricing_toggle( $html, 'In-Facility' );
		$html = dte_location_remove_pricing_toggle( $html, 'Facility' );
	}
	if ( function_exists( 'dte_location_remove_class_cards_labeled' ) ) {
		$html = dte_location_remove_class_cards_labeled(
			$html,
			array( 'In-Facility Training', 'In Facility Training', 'Camps', 'Academy', 'Elite Training Camp', 'Bootcamp' )
		);
	}
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		foreach ( array( 'Visit Us In Our Facility', 'Visit Our Facility', 'In-Facility Training', 'Facility Training' ) as $label ) {
			$html = dte_location_remove_nav_items_labeled( $html, $label );
		}
	}

	// Classes page: balanced methodology (not "Positive Reinforcement Only").
	if ( $rest === 'classes' ) {
		$html = str_ireplace(
			array(
				'Positive Reinforcement Only',
				'Why Dog Training Elite is Committed to Positive Reinforcement',
			),
			array(
				'Balanced Training, Built on Positive Reinforcement',
				'Why Dog Training Elite Uses Balanced Training',
			),
			$html
		);
		$old_pro = 'At Dog Training Elite, we use positive reinforcement because it&rsquo;s the most effective and humane way to train dogs. Rewarding good behavior helps dogs understand what is expected, resulting in faster and more consistent progress.';
		$new_pro = 'At Dog Training Elite, we use a balanced approach: positive reinforcement is the foundation, and we pair it with clear structure and additional communication tools when needed. Rewarding good behavior helps dogs understand what is expected, resulting in faster and more consistent progress.';
		$html    = str_ireplace( $old_pro, $new_pro, $html );
		$old_pro2 = 'We focus on positive reinforcement to build a safe, supportive environment where your dog can make lasting behavioral changes.';
		$new_pro2 = 'We focus on balanced, reward-forward training to build a safe, supportive environment where your dog can make lasting behavioral changes.';
		$html     = str_ireplace( $old_pro2, $new_pro2, $html );
	}

	// Package counts + Silver card (home, contact, pricing, and embedded package blocks).
	$html    = dte_location_minneapolis_ensure_silver_card( $html );
	$updated = preg_replace_callback(
		'#<div id="(package-card-(in-home|facility)[^"]*)" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)|\z)#is',
		static function ( $m ) {
			$card = $m[0];
			if ( ! preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
				&& ! preg_match( '#<h[23][^>]*>\s*([^<]+?)\s*</h[23]>#i', $card, $tm )
			) {
				return $card;
			}
			$name = trim( html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) );
			// Skip Puppy Plus cards (Gold copy may mention "puppy" in body text).
			if ( false !== stripos( $name, 'Puppy' ) ) {
				return $card;
			}
			return dte_location_minneapolis_tune_package_card( $card, $name );
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Oakley / Salt Lake City — phone, facility photo, packages, stars, signup, layout.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_salt_lake_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_salt_lake_market( $location ) ) {
		return $html;
	}

	// Printed number from location matrix / local Locations admin (not CallRail swap 385-236-0505).
	$phone  = '385-743-9185';
	$digits = '3857439185';
	foreach ( array( '385-236-0505', '(385) 236-0505', '385.236.0505', '3852360505' ) as $from ) {
		$html = str_ireplace( $from, $phone, $html );
	}
	$html = str_ireplace( 'tel:3852360505', 'tel:' . $digits, $html );

	// Replace Dallas facility stock (jpg + /webp/ variants) with SLC photo.
	$slc_photo = dte_location_salt_lake_facility_photo_url();
	$html      = preg_replace(
		'#https?://[^"\'\s>]+/facilities/dallas/(?:webp/)?dallas-facility-(?:24|35)\.(?:jpg|jpeg|png|webp)#i',
		$slc_photo,
		$html
	);
	if ( ! is_string( $html ) ) {
		return '';
	}
	foreach ( array( 'dallas-facility-35', 'dallas-facility-24' ) as $dallas ) {
		$html = str_ireplace(
			array(
				'/oak/files/images/facilities/dallas/' . $dallas . '.jpg',
				'/oak/files/images/facilities/dallas/' . $dallas . '.webp',
				'/oak/files/images/facilities/dallas/webp/' . $dallas . '.webp',
				'/oak/files/images/facilities/dallas/webp/' . $dallas . '.jpg',
			),
			$slc_photo,
			$html
		);
	}

	$html = dte_location_repair_package_stars( $html );
	$html = preg_replace(
		'#<img\b[^>]*(?:alt=["\'](?:Platinum|Gold|Silver)["\']|platinum-star|gold-star|silver-star)[^>]*>#i',
		'<i class="fa-solid fa-star dte-package-star" aria-hidden="true"></i>',
		$html
	);
	if ( ! is_string( $html ) ) {
		return '';
	}
	$html = preg_replace(
		'#<img\b[^>]*alt=["\'][^"\']*blue star logo[^"\']*["\'][^>]*>#i',
		'<i class="fa-solid fa-star dte-package-star dte-popular-star" aria-hidden="true"></i>',
		$html
	);
	if ( ! is_string( $html ) ) {
		return '';
	}

	$html = dte_location_apply_salt_lake_packages( $html );
	if ( function_exists( 'dte_location_fix_facility_package_goals' ) ) {
		$html = dte_location_fix_facility_package_goals( $html );
	}

	// Unify Setmore anywhere product deep-links appear (group-classes + facility embeds).
	$rest = trim( (string) $rest, '/' );
	if ( $rest === 'training/group-classes' || $rest === 'classes' || false !== stripos( $html, 'dogtrainingelite9007.setmore.com' ) ) {
		$html = dte_location_salt_lake_unify_group_signup( $html );
	}

	// Layout: training/content cards must not stack images over labels.
	if ( false === stripos( $html, 'dte-slc-layout-fix' ) ) {
		$css = '<style id="dte-slc-layout-fix">'
			. '.wi-subnav-card-slider-1 .scroll-cols,.wi-content-cards .row{display:flex;flex-wrap:wrap;gap:1rem}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page,.wi-content-cards .wi-subnav-card{position:relative;overflow:hidden;flex:1 1 16rem;max-width:100%}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page img,.wi-subnav-card-slider-1 .scroll-cols .page picture,'
			. '.wi-content-cards .wi-subnav-card img,.wi-content-cards .wi-subnav-card picture,'
			. '.wi-content-cards .wi-subnav-card .img,.wi-content-cards .wi-subnav-card .image{position:relative!important;inset:auto!important;left:auto!important;right:auto!important;top:auto!important;max-width:100%;width:100%;height:auto;display:block;object-fit:cover}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page .details,.wi-content-cards .wi-subnav-card .details{position:relative;z-index:2;background:var(--light,#fff)}'
			. '.dte-package-star{color:#c9a227;font-size:2rem;display:inline-block;margin:.25rem 0}'
			. '.dte-popular-star{color:#fff;font-size:1rem;margin-right:.35rem}'
			. '</style>';
		$html = str_replace( '</head>', $css . '</head>', $html );
	}

	return $html;
}

/**
 * Drop Gilbert/AZ class times from other markets' group-classes pages.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_strip_foreign_class_schedule( $html, $location ) {
	$state = strtoupper( trim( (string) $location['state'] ) );
	if ( $state === 'AZ' ) {
		return $html;
	}

	if ( function_exists( 'dte_location_remove_marked_divs' ) ) {
		$html = dte_location_remove_marked_divs( $html, 'wi-group-classes-cards-1' );
	}

	foreach ( array( 'Discovery Park', 'Gilbert, AZ', 'Gilbert,AZ' ) as $marker ) {
		$html = dte_location_remove_class_cards_labeled( $html, array( $marker ) );
		if ( stripos( $html, $marker ) === false ) {
			continue;
		}
		$html = dte_location_remove_blocks_containing( $html, $marker, 'tr' );
		$html = dte_location_remove_blocks_containing( $html, $marker, 'article' );
		$html = dte_location_remove_blocks_containing( $html, $marker, 'li' );
	}

	return $html;
}

/**
 * Remove an element whose inner HTML contains $marker.
 *
 * @param string $html   Page HTML.
 * @param string $marker Text to find.
 * @param string $tag    Tag name.
 * @return string
 */
function dte_location_remove_blocks_containing( $html, $marker, $tag ) {
	if ( ! is_string( $html ) || $html === '' || stripos( $html, $marker ) === false ) {
		return $html;
	}

	$open = '<' . $tag;
	$close = '</' . $tag . '>';
	$guard = 0;
	while ( $guard < 12 && false !== ( $at = stripos( $html, $marker ) ) ) {
		++$guard;
		$slice = substr( $html, 0, $at );
		$start = strripos( $slice, $open );
		$end   = $start === false ? false : stripos( $html, $close, $at );
		if ( $start === false || $end === false || ( $end - $start ) > 20000 ) {
			break;
		}
		$html = substr( $html, 0, $start ) . substr( $html, $end + strlen( $close ) );
	}

	return $html;
}

/**
 * Hide national Instagram posts that belong to another city.
 *
 * Pastel #52 safety net: strip by asset path and caption alt, not only headings
 * (IG tiles put Watermelon / Laydon text in img alt=).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_strip_foreign_instagram( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$slug = sanitize_title( (string) $slug );

	// Known leaked franchise asset folders → skip when this IS that studio.
	$foreign_folders = array(
		'richmond-va' => array( 'richmond', 'richmond-va' ),
		'central-ma'  => array( 'central-ma' ),
	);
	$deny_folders = array();
	foreach ( $foreign_folders as $folder => $owners ) {
		if ( ! in_array( $slug, $owners, true ) ) {
			$deny_folders[] = $folder;
		}
	}

	if ( $deny_folders && function_exists( 'dte_html_div_span' ) && false !== stripos( $html, '__instagram_assets__/' ) ) {
		foreach ( $deny_folders as $folder ) {
			$needle = '__instagram_assets__/' . $folder . '/';
			$guard  = 0;
			while ( $guard < 20 && false !== ( $at = stripos( $html, $needle ) ) ) {
				++$guard;
				$from    = max( 0, $at - 1200 );
				$window  = substr( $html, $from, $at - $from );
				$col_rel = strripos( $window, '<div class="col-' );
				if ( false === $col_rel ) {
					break;
				}
				$col_at = $from + $col_rel;
				$span   = dte_html_div_span( $html, $col_at );
				if ( ! is_array( $span ) || ( $span[1] - $col_at ) > 20000 ) {
					break;
				}
				$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] + 6 );
			}
		}
	}

	// Caption / alt denylist (heading strip alone misses IG tiles).
	$bad_alts = array( 'Watermelon Festival', 'Carytown Watermelon', 'Laydon', 'Layden' );
	if ( $slug === 'richmond' || $slug === 'richmond-va' ) {
		$bad_alts = array( 'Laydon', 'Layden' );
	}
	if ( $slug === 'central-ma' ) {
		$bad_alts = array( 'Watermelon Festival', 'Carytown Watermelon' );
	}

	$html = dte_location_remove_class_cards_labeled( $html, $bad_alts );

	// Also drop col tiles whose img alt contains the phrase.
	if ( function_exists( 'dte_html_div_span' ) ) {
		foreach ( $bad_alts as $phrase ) {
			$guard = 0;
			while ( $guard < 12 && preg_match( '#alt=(["\'])[^"\']*' . preg_quote( $phrase, '#' ) . '[^"\']*\1#i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
				++$guard;
				$at      = (int) $m[0][1];
				$from    = max( 0, $at - 1200 );
				$window  = substr( $html, $from, $at - $from );
				$col_rel = strripos( $window, '<div class="col-' );
				if ( false === $col_rel ) {
					// Prevent infinite loop on non-col matches.
					$html = substr( $html, 0, $at ) . substr( $html, $at + strlen( $m[0][0] ) );
					continue;
				}
				$col_at = $from + $col_rel;
				$span   = dte_html_div_span( $html, $col_at );
				if ( ! is_array( $span ) || ( $span[1] - $col_at ) > 20000 ) {
					$html = substr( $html, 0, $at ) . substr( $html, $at + strlen( $m[0][0] ) );
					continue;
				}
				$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] + 6 );
			}
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Use a Phoenix studio page as this location's page.
 *
 * @param string               $html     Phoenix page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_adopt_phoenix_shell( $html, $location ) {
	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' || $slug === 'phoenix' ) {
		return $html;
	}

	$html = dte_location_reprefix( $html, 'phoenix', $slug );
	$html = dte_location_prefix_nav( $html, $slug );

	$city  = trim( (string) $location['city'] );
	$place = function_exists( 'dte_location_place' ) ? dte_location_place( $location ) : $city;
	$name  = trim( (string) $location['name'] );
	if ( $name === '' && $city !== '' ) {
		$name = 'Dog Training Elite ' . $city;
	}
	if ( $city !== '' && strcasecmp( $city, 'Phoenix' ) !== 0 ) {
		$html = dte_location_replace_phoenix_copy( $html, $location );
	}

	$profiles = dte_location_profile_urls( $location );
	if ( $profiles['facebook'] !== '' ) {
		$html = preg_replace( '#https://(?:www\.)?facebook\.com/dogtrainingelitephoenix\b#i', $profiles['facebook'], $html );
	}
	if ( $profiles['google'] !== '' ) {
		$html = preg_replace( '#https://g\.page/DogTrainingElitePhoenix(?:\?gm)?#', $profiles['google'], $html );
	}
	if ( $profiles['instagram'] !== '' ) {
		$instagram = trailingslashit( $profiles['instagram'] );
		$html      = str_replace(
			array( 'https://www.instagram.com/dte.arizona/', 'https://www.instagram.com/dte.arizona' ),
			array( $instagram, untrailingslashit( $instagram ) ),
			$html
		);
	} else {
		$updated = preg_replace( '#<a\b[^>]*href="https://www\.instagram\.com/dte\.arizona/?"[^>]*>.*?</a>#is', '', $html );
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}
	if ( function_exists( 'dte_location_directions_url' ) ) {
		$direct = esc_url( dte_location_directions_url( $location ) );
		if ( $direct !== '' ) {
			$updated = preg_replace( '~https://www\.google\.com/maps/dir/\?api=1(?:&|&amp;|&#0*38;)destination=[^"\'\s<]+~', $direct, $html );
			if ( is_string( $updated ) ) {
				$html = $updated;
			}
		}
	}
	$address = function_exists( 'dte_location_public_listing_line' )
		? dte_location_public_listing_line( $location )
		: trim( (string) $location['address'] );
	if ( $address !== '' ) {
		$updated = preg_replace( '#data-google-directions-link="[^"]*"#', 'data-google-directions-link="' . esc_attr( $address ) . '"', $html );
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
		$updated = preg_replace(
			'#<div class="mb-5 text-tertiary">.*?<div class="flex-grow-1#s',
			'<div class="mb-5 text-tertiary"> ' . esc_html( $address ) . ' </div> <div class="flex-grow-1',
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}
	$served = dte_location_service_cities( $location );
	if ( $served ) {
		$items = array();
		foreach ( $served as $city ) {
			$items[] = '{ "@type": "City", "name": ' . wp_json_encode( $city['name'] ) . ' }';
		}
		$updated = preg_replace( '#"areaServed"\s*:\s*\[.*?\]#s', '"areaServed": [' . implode( ',', $items ) . ']', $html, 1 );
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}
	if ( function_exists( 'dte_location_map_embed' ) ) {
		$map = esc_url( dte_location_map_embed( $location ) );
		if ( $map !== '' ) {
			$updated = preg_replace( '#(<iframe\b[^>]*\bsrc=")[^"]*(?:maps\.google\.com|google\.com/maps)[^"]*(")#', '$1' . $map . '$2', $html );
			if ( is_string( $updated ) ) {
				$html = $updated;
			}
		}
	}

	$state = strtoupper( trim( (string) $location['state'] ) );
	if ( $state !== 'AZ' ) {
		$html = dte_location_remove_marked_divs( $html, 'wi-group-classes-cards-1' );
		$studio = $name !== '' ? $name : 'Dog Training Elite';
		$html   = str_replace(
			array(
				"Arizona's leading dog trainers!",
				'Arizona’s leading dog trainers!',
				'Dog Training Elite AZ',
			),
			array(
				$studio,
				$studio,
				$studio,
			),
			$html
		);
	}

	return $html;
}

/**
 * Remove every div whose opening tag contains a marker, including its children.
 *
 * @param string $html   Page HTML.
 * @param string $marker Class or other text in the opening tag.
 * @return string
 */
function dte_location_remove_marked_divs( $html, $marker ) {
	if ( ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	$guard = 0;
	while ( $guard < 10 ) {
		++$guard;
		$at = strpos( $html, $marker );
		if ( false === $at ) {
			return $html;
		}
		$open = strrpos( substr( $html, 0, $at ), '<div' );
		if ( false === $open ) {
			return $html;
		}
		$span = dte_html_div_span( $html, $open );
		if ( ! $span ) {
			return $html;
		}
		$html = substr( $html, 0, $open ) . substr( $html, $span[1] + strlen( '</div>' ) );
	}

	return $html;
}

/**
 * Studio home HTML used when a location has no saved file for a new URL.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_home_shell( $location ) {
	static $cache = array();

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' ) {
		return '';
	}
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}

	$html = dte_location_page_html( '/' . $slug );
	if ( $html === '' && function_exists( 'dte_mirror_fetch_html' ) ) {
		$fetched = dte_mirror_fetch_html( $slug . '/index.html' );
		if ( is_string( $fetched ) ) {
			$html = $fetched;
		}
	}
	if ( $html === '' && $slug !== 'phoenix' && function_exists( 'dte_mirror_fetch_html' ) ) {
		$fetched = dte_mirror_fetch_html( 'phoenix/index.html' );
		if ( is_string( $fetched ) && $fetched !== '' ) {
			$html = dte_location_reprefix( $fetched, 'phoenix', $slug );
		}
	}

	$cache[ $slug ] = $html;

	return $html;
}

/**
 * Saved city page, or a shell that the location record will fill in.
 *
 * @param string                              $path  Request path.
 * @param array{location:array<string,mixed>,rest:string} $match Location match.
 * @return string
 */
function dte_location_service_document( $path, $match ) {
	$saved = dte_location_page_html( $path );
	if ( $saved !== '' ) {
		return $saved;
	}

	$rest     = isset( $match['rest'] ) ? (string) $match['rest'] : '';
	$location = isset( $match['location'] ) ? $match['location'] : array();
	if ( $rest === 'cities-we-serve' ) {
		$key = function_exists( 'dte_page_object_key' ) ? dte_page_object_key( $path ) : ltrim( (string) $path, '/' ) . '/index.html';
		if ( function_exists( 'dte_mirror_fetch_html' ) ) {
			$fetched = dte_mirror_fetch_html( $key );
			if ( is_string( $fetched ) && $fetched !== '' ) {
				return $fetched;
			}
		}

		return dte_location_home_shell( $location );
	}

	$city_slug = substr( $rest, strlen( 'cities-we-serve/' ) );
	if ( $city_slug === '' || strpos( $city_slug, '/' ) !== false ) {
		return '';
	}
	if ( ! dte_location_city_by_slug( $location, $city_slug ) ) {
		return '';
	}
	// Unpublished city slugs must 404 — do not soft-serve a home clone.
	if ( function_exists( 'dte_location_is_published_city' ) && ! dte_location_is_published_city( $location, $city_slug ) ) {
		return '';
	}

	$fetched = dte_location_fetch_production_html( $path );
	if ( ! empty( $GLOBALS['dte_city_redirect'] ) ) {
		// Live hub soft-301 for a published city: ignore and generate a city shell instead.
		if ( function_exists( 'dte_location_redirect_is_cities_hub' ) && dte_location_redirect_is_cities_hub( $path, $GLOBALS['dte_city_redirect'] ) ) {
			unset( $GLOBALS['dte_city_redirect'] );
		} else {
			return '';
		}
	}
	if ( $fetched === '' ) {
		$key = function_exists( 'dte_page_object_key' ) ? dte_page_object_key( $path ) : ltrim( (string) $path, '/' ) . '/index.html';
		if ( function_exists( 'dte_mirror_fetch_html' ) ) {
			$mirror = dte_mirror_fetch_html( $key );
			if ( is_string( $mirror ) && $mirror !== '' && strpos( $mirror, 'nitro-deferred-styles' ) === false ) {
				$fetched = $mirror;
			}
		}
	}
	if ( $fetched !== '' ) {
		$GLOBALS['dte_city_document_fetched'] = true;
		return $fetched;
	}

	return dte_location_home_shell( $location );
}

/**
 * True when a production Location redirect points at the Cities We Serve hub
 * (live soft-404 for a city page), not a real city→city move.
 *
 * @param string $path   Request path.
 * @param string $target Redirect target path.
 * @return bool
 */
function dte_location_redirect_is_cities_hub( $path, $target ) {
	$path   = '/' . trim( (string) $path, '/' );
	$target = '/' . trim( (string) $target, '/' );
	if ( $target === '/' || $path === '/' ) {
		return false;
	}
	if ( ! preg_match( '#^/([^/]+)/cities-we-serve(?:/([^/]+))?$#', $path, $pm ) ) {
		return false;
	}
	$loc = $pm[1];
	$hub = '/' . $loc . '/cities-we-serve';
	return $target === $hub || $target === '/' . $loc;
}

/**
 * Production HTML for a city URL. Cached for a day so the page is not downloaded on every view.
 *
 * @param string $path Request path.
 * @return string
 */
function dte_location_fetch_production_html( $path ) {
	$path = '/' . trim( (string) $path, '/' );
	if ( $path === '/' || strpos( $path, '..' ) !== false ) {
		return '';
	}

	$cache_key = 'dte_city_prod_v4_' . md5( $path );
	$cached    = get_transient( $cache_key );
	if ( is_string( $cached ) && strpos( $cached, 'redirect:' ) === 0 && strpos( $cached, '\\' ) === false ) {
		$target = substr( $cached, 9 );
		// Do not honor cached hub soft-301s — generate a city shell instead.
		if ( ! dte_location_redirect_is_cities_hub( $path, $target ) ) {
			$GLOBALS['dte_city_redirect'] = $target;
		}
		return '';
	}
	if ( is_string( $cached ) && $cached !== '' && strpos( $cached, 'nitro-deferred-styles' ) === false ) {
		return $cached;
	}

	$response = wp_remote_get(
		'https://dogtrainingelite.com' . $path . '?nonitro=1',
		array(
			'timeout'     => 20,
			'redirection' => 0,
			'headers'     => array(
				'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return '';
	}
	$status = (int) wp_remote_retrieve_response_code( $response );
	if ( $status >= 300 && $status < 400 ) {
		$target = dte_location_production_redirect_target( $path, wp_remote_retrieve_header( $response, 'location' ) );
		if ( $target !== '' && $target !== $path ) {
			// Live soft-404 to the Cities hub: do not cache/redirect — fall through to a generated shell.
			if ( dte_location_redirect_is_cities_hub( $path, $target ) ) {
				return '';
			}
			set_transient( $cache_key, 'redirect:' . $target, DAY_IN_SECONDS );
			$GLOBALS['dte_city_redirect'] = $target;
		}
		return '';
	}
	if ( $status < 200 || $status >= 300 ) {
		return '';
	}

	$html = wp_remote_retrieve_body( $response );
	if ( ! is_string( $html ) || strlen( $html ) < 1000 ) {
		return '';
	}
	if ( preg_match( '#<title>[^<]*404#i', $html ) || strpos( $html, '404. Page Not Found' ) !== false ) {
		return '';
	}
	if ( strpos( $html, 'nitro-deferred-styles' ) !== false ) {
		return '';
	}

	set_transient( $cache_key, $html, DAY_IN_SECONDS );

	return $html;
}

/**
 * Local path for a production city redirect. Same-page query changes are ignored.
 *
 * @param string $path     Request path.
 * @param string $location Location header.
 * @return string
 */
function dte_location_production_redirect_target( $path, $location ) {
	$location = trim( (string) $location );
	if ( $location === '' ) {
		return '';
	}

	$parts = wp_parse_url( $location );
	if ( ! is_array( $parts ) ) {
		return '';
	}
	$host = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
	if ( $host !== '' && $host !== 'dogtrainingelite.com' && $host !== 'www.dogtrainingelite.com' ) {
		return '';
	}

	$target = isset( $parts['path'] ) ? '/' . trim( (string) wp_unslash( $parts['path'] ), '/' ) : '/';
	$target = str_replace( '\\', '', $target );
	if ( $target === '//' ) {
		$target = '/';
	}
	$request = '/' . trim( (string) $path, '/' );

	return $target === $request ? '' : $target;
}

/**
 * True when this HTML is the published city landing page, not a studio homepage shell.
 *
 * @param string $html Page HTML.
 * @return bool
 */
function dte_location_html_is_published_city_page( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return false;
	}
	if ( strpos( $html, 'Professional Dog Trainers near' ) !== false ) {
		return true;
	}

	return (bool) preg_match( '#<h1\b[^>]*>\s*Services in\b#i', $html );
}

/**
 * City link columns for the Cities We Serve list.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_cities_links_inner( $location ) {
	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$html = '';
	$index = 0;
	foreach ( dte_location_service_cities( $location ) as $city ) {
		$active = 0 === $index ? ' active' : '';
		$href   = '/' . $slug . '/cities-we-serve/' . $city['slug'];
		$html  .= '<div class="col-lg-3 col-6"><a class="city' . $active . '" href="' . esc_url( $href ) . '">' . esc_html( $city['name'] ) . '</a></div>';
		++$index;
	}

	return $html;
}

/**
 * Replace the saved city list and its heading from the location record.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_fill_service_cities( $html, $location ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'wi-surrounding-list' ) ) {
		return $html;
	}
	if ( ! function_exists( 'dte_locations_replace_div_inner' ) || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	$inner = dte_location_cities_links_inner( $location );
	$open  = '<div class="wi-surrounding-list row">';
	if ( false !== strpos( $html, $open ) ) {
		$html = dte_locations_replace_div_inner( $html, $open, $inner );
	} else {
		// Class order may differ; find the surrounding-list div opener.
		if ( preg_match( '/<div\b[^>]*\bwi-surrounding-list\b[^>]*>/', $html, $match, PREG_OFFSET_CAPTURE ) ) {
			$at   = (int) $match[0][1];
			$span = dte_html_div_span( $html, $at );
			if ( $span ) {
				$html = substr( $html, 0, $span[0] ) . $inner . substr( $html, $span[1] );
			}
		}
	}

	$city = trim( (string) $location['city'] );
	if ( $city !== '' ) {
		$updated = preg_replace(
			'#(<h4 class="mb-1">)\s*Services in\s[^<]*#',
			'$1Services in ' . esc_html( $city ) . ' ',
			$html,
			1
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	$place = function_exists( 'dte_location_public_place' ) ? dte_location_public_place( $location ) : $city;
	if ( $place !== '' ) {
		$updated = preg_replace(
			'#Areas We Service Near\s[^<"\n]+#',
			'Areas We Service Near ' . esc_html( $place ),
			$html,
			8
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	return $html;
}

/**
 * City grid for a studio that does not have a saved Cities We Serve page.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_cities_section_html( $location ) {
	$city = trim( (string) $location['city'] );
	if ( $city === '' ) {
		$city = trim( (string) $location['name'] );
	}

	return '<section id="cities-we-serve-list"><div class="container"><div class="row"><div class="col-12">'
		. '<div class="well py-12 px-lg-10 px-5 text-light" style="--background-color: var(--secondary); --border-color: 0;">'
		. '<div class="row"><div class="col-auto mb-md-0 mb-3"><i class="fa-light fa-sharp fa-shield-dog nine-fs nine-fs-lg" style="--nine-fs: 2.8125rem; --nine-fs-lg: 3.75rem;"></i></div>'
		. '<div class="col-auto"><h4 class="mb-1">Services in ' . esc_html( $city ) . '</h4><h4 class="sub mb-0">And Surrounding Areas</h4></div>'
		. '<div class="col-12"><hr class="light" style="opacity: 0.4;"></div>'
		. '<div class="col-12"><div class="wi-surrounding-list row">' . dte_location_cities_links_inner( $location ) . '</div></div>'
		. '</div></div></div></div></div></section>';
}

/**
 * Add the city grid when the page shell does not already have one.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_insert_cities_section( $html, $location ) {
	if ( strpos( $html, 'wi-surrounding-list' ) !== false ) {
		return dte_location_fill_service_cities( $html, $location );
	}

	$block   = dte_location_cities_section_html( $location );
	$updated = preg_replace( '#</h1>#i', '</h1>' . $block, $html, 1 );
	if ( is_string( $updated ) && $updated !== $html ) {
		return $updated;
	}
	$updated = preg_replace( '#</h2>#i', '</h2>' . $block, $html, 1 );
	if ( is_string( $updated ) && $updated !== $html ) {
		return $updated;
	}

	return $block . $html;
}

/**
 * True when this document is the published Cities We Serve page.
 *
 * That page keeps its own hero. A generated shell uses the studio homepage
 * and has to be retitled.
 *
 * @param string $html Page HTML.
 * @return bool
 */
function dte_location_html_is_published_cities_index( $html ) {
	if ( ! is_string( $html ) || $html === '' || strpos( $html, 'wi-surrounding-list' ) === false ) {
		return false;
	}

	if ( preg_match( '#<title>\s*Areas We Service Near#i', $html ) ) {
		return true;
	}

	return (bool) preg_match( '#<h1\b[^>]*>\s*Make Life with Your Dog#i', $html );
}

/**
 * Set the visible title on a page generated from the location record.
 *
 * @param string $html  Page HTML.
 * @param string $title Title text.
 * @return string
 */
function dte_location_retitle_generated( $html, $title ) {
	$title = trim( $title );
	if ( $title === '' ) {
		return $html;
	}

	$safe = esc_html( $title );
	$attr = esc_attr( $title );
	$html = preg_replace( '#<title>[^<]*</title>#i', '<title>' . $safe . '</title>', $html, 1 );
	$html = preg_replace( '#(<meta property="og:title" content=")[^"]*#i', '$1' . $attr, $html, 1 );
	$html = preg_replace( '#(<meta name="description" content=")[^"]*#i', '$1' . $attr, $html, 1 );
	$html = preg_replace( '#(<h1\b[^>]*>)\s*[^<]*?(</h1>)#i', '$1 ' . $safe . ' $2', $html, 1 );
	$html = preg_replace( '#(<h2\b[^>]*\bclass="[^"]*\bheading h1\b[^"]*"[^>]*>)\s*[^<]*?(</h2>)#i', '$1 ' . $safe . ' $2', $html, 1 );

	return is_string( $html ) ? $html : '';
}

/**
 * Update <title> and og:title only — leave the on-page hero H1 alone.
 *
 * @param string $html  Page HTML.
 * @param string $title Title text.
 * @return string
 */
function dte_location_retitle_document( $html, $title ) {
	$title = trim( $title );
	if ( $title === '' || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$safe = esc_html( $title );
	$attr = esc_attr( $title );
	$html = preg_replace( '#<title>[^<]*</title>#i', '<title>' . $safe . '</title>', $html, 1 );
	$html = preg_replace( '#(<meta property="og:title" content=")[^"]*#i', '$1' . $attr, $html, 1 );

	return is_string( $html ) ? $html : '';
}

/**
 * #5 Force Howard County city <title>/og:title from the request path.
 * Path-based so it cannot miss when the location row slug/alias differs.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_location_retitle_howard_county_city_pages( $html, $path = '' ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( $path === '' && function_exists( 'dte_request_path' ) ) {
		$path = dte_request_path();
	}
	$path = '/' . trim( (string) $path, '/' );
	if ( ! preg_match( '#^/howard-county/cities-we-serve/([a-z0-9-]+)/?$#i', $path, $match ) ) {
		return $html;
	}

	$city_slug = sanitize_title( $match[1] );
	$place     = function_exists( 'dte_location_published_city_label' )
		? dte_location_published_city_label( $city_slug, array( 'state' => 'MD' ) )
		: ucwords( str_replace( '-', ' ', preg_replace( '/^(dog-training-|dog-trainer-)/', '', $city_slug ) ) );
	$place = trim( (string) $place );
	if ( $place === '' ) {
		return $html;
	}
	if ( ! preg_match( '/,\s*MD$/i', $place ) ) {
		$place .= ', MD';
	}

	return dte_location_retitle_document( $html, 'Dog Training in ' . $place );
}

/**
 * Call buttons and schema phone follow the location record.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_phone_with_hub_fallback( $location ) {
	$phone = trim( (string) ( $location['phone'] ?? '' ) );
	if ( $phone !== '' ) {
		return $location;
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$hub  = ( $slug !== '' && function_exists( 'dte_shared_hub_for_member' ) ) ? dte_shared_hub_for_member( $slug ) : '';
	if ( $hub === '' && $slug !== '' && function_exists( 'dte_shared_hubs' ) && isset( dte_shared_hubs()[ $slug ] ) ) {
		$hub = $slug;
	}
	if ( $hub === '' || ! function_exists( 'dte_get_location_by_exact_slug' ) ) {
		return $location;
	}

	$hub_row = dte_get_location_by_exact_slug( $hub );
	if ( $hub_row && trim( (string) $hub_row['phone'] ) !== '' ) {
		$location['phone'] = $hub_row['phone'];
	}

	return $location;
}

/**
 * Phones that must win over mirror HTML / stale admin cache.
 *
 * /san-francisco still shipped Oak's 415-853-8348 even after Locations admin
 * edits — mirror tel: links stayed put. Force the CallRail/organic line.
 *
 * @param array<string, mixed>|null $location Location row.
 * @return string Display phone or empty.
 */
function dte_location_forced_display_phone( $location = null ) {
	$slug = '';
	if ( is_array( $location ) ) {
		if ( function_exists( 'dte_location_public_slug' ) ) {
			$slug = dte_location_public_slug( $location );
		}
		if ( $slug === '' && function_exists( 'dte_location_slug' ) ) {
			$slug = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
		}
	}
	// Also key off the live request path (slug row can disagree with /san-francisco).
	if ( $slug === '' && function_exists( 'dte_request_path' ) ) {
		$path = trim( (string) dte_request_path(), '/' );
		$slug = sanitize_title( strtok( $path, '/' ) );
	}
	$slug = sanitize_title( (string) $slug );

	$forced = array(
		'san-francisco' => '(415) 738-0943',
	);

	return isset( $forced[ $slug ] ) ? $forced[ $slug ] : '';
}

/**
 * Hard swap San Francisco phones by request path (last-resort, before output).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_force_san_francisco_phone_html( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$path = function_exists( 'dte_request_path' ) ? trim( (string) dte_request_path(), '/' ) : '';
	$top  = sanitize_title( strtok( $path, '/' ) );
	if ( $top !== 'san-francisco' ) {
		return $html;
	}

	$phone = '(415) 738-0943';
	$tel   = '4157380943';
	$html  = str_ireplace(
		array(
			'(415) 853-8348',
			'415-853-8348',
			'415.853.8348',
			'4158538348',
			'tel:4158538348',
		),
		array(
			$phone,
			$phone,
			$phone,
			$tel,
			'tel:' . $tel,
		),
		$html
	);

	// Catch remaining tel: / display variants via apply_phone helpers.
	if ( function_exists( 'dte_location_apply_phone' ) ) {
		$html = dte_location_apply_phone(
			$html,
			array(
				'path'  => '/san-francisco',
				'phone' => $phone,
			)
		);
	}

	if ( ! headers_sent() ) {
		header( 'x-dte-sf-phone: 4157380943' );
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Hub with no ?location= still needs the zip wall. Solo studios and
 * ?location={member} already picked a franchise.
 *
 * @param string $path Request path.
 * @return bool
 */
function dte_location_studio_is_picked( $path ) {
	$segments = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
	if ( ! $segments || ! function_exists( 'dte_shared_hubs' ) ) {
		return true;
	}

	$slug = sanitize_title( $segments[0] );
	$hubs = dte_shared_hubs();
	if ( ! isset( $hubs[ $slug ] ) ) {
		return true;
	}

	return function_exists( 'dte_requested_hub_member' ) && dte_requested_hub_member( $slug ) !== '';
}

/**
 * Oak hides packages until locations_js runs. Nitro does not load that
 * file, so PHP unlocks when a studio is already in the URL.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_unlock_picked_studio( $html, $path = '' ) {
	if ( stripos( $html, '<html' ) === false ) {
		return $html;
	}

	if ( preg_match( '#<html\b[^>]*\bclass="#i', $html ) ) {
		$html = preg_replace( '#(<html\b[^>]*\bclass=")([^"]*)#i', '$1$2 dte-studio-picked', $html, 1 );
	} else {
		$html = preg_replace( '#<html\b#i', '<html class="dte-studio-picked"', $html, 1 );
	}

	$keep_zip = (bool) preg_match( '#/(contact|get-started)(/|$)#', (string) $path );

	$css = '<style id="dte-studio-picked" nitro-exclude>'
		. 'html.dte-studio-picked .wi-form-location-select{display:none!important}'
		. 'html.dte-studio-picked .outside-radius-element{display:none!important}'
		. ( $keep_zip ? '' : 'html.dte-studio-picked .zipcode-header{display:none!important}' )
		. 'html.dte-studio-picked .wi-package-card,html.dte-studio-picked .wi-package-card-alt,.dte-pricing-packages,.package-group{visibility:visible!important;display:block}'
		. '</style>';
	$js = $keep_zip
		? '<script nitro-exclude>document.documentElement.classList.add("dte-studio-picked");</script>'
		: <<<'JS'
<script nitro-exclude>(function(){
  document.documentElement.classList.add('dte-studio-picked');
  function hideZipWalls(){
    document.querySelectorAll('.wi-form-location-select').forEach(function(form){
      form.style.setProperty('display','none','important');
      var box = form.closest('section, article, .widget, .wi-teaser');
      if (!box || box.querySelector('.wi-package-card, .dte-pricing-packages, .package-group')) return;
      var t = (box.innerText || '').toLowerCase();
      if (t.indexOf('zip') !== -1 && t.indexOf('platinum') === -1) box.style.setProperty('display','none','important');
    });
    document.querySelectorAll('h1,h2,h3,.h1,.h2,.h3').forEach(function(h){
      var t = (h.textContent || '').toLowerCase();
      if (t.indexOf('enter your zip') === -1) return;
      var box = h.closest('section, article, .widget, .wi-teaser');
      if (box && !box.querySelector('.wi-package-card, .dte-pricing-packages, .package-group')) {
        box.style.setProperty('display','none','important');
      }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', hideZipWalls);
  else hideZipWalls();
})();</script>
JS;

	if ( stripos( $html, '</head>' ) !== false ) {
		return preg_replace( '#</head>#i', $css . $js . '</head>', $html, 1 );
	}

	return $css . $js . $html;
}

/**
 * Denver restored pricing cards (Call for Pricing). Used when Oak left the list empty.
 *
 * @return string
 */
function dte_location_pricing_package_shell() {
	static $html = null;
	if ( is_string( $html ) ) {
		return $html;
	}

	$file = get_template_directory() . '/inc/pricing-package-shell.html';
	$html = is_readable( $file ) ? (string) file_get_contents( $file ) : '';

	return $html;
}

/**
 * Transient key for a studio's pricing package-group HTML.
 *
 * @param string $slug Public location slug.
 * @return string
 */
function dte_location_pricing_packages_cache_key( $slug ) {
	return 'dte_pricing_pkgs_v1_' . preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $slug ) );
}

/**
 * Pull the obedience / service / puppy package-group sections (bounded string walk).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_extract_package_groups( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return '';
	}

	$start = stripos( $html, '<section class="package-group' );
	if ( false === $start ) {
		$start = stripos( $html, "<section class='package-group" );
	}
	if ( false === $start ) {
		return '';
	}

	$puppy = stripos( $html, 'id="package-category-puppy"', $start );
	if ( false === $puppy ) {
		$puppy = stripos( $html, "id='package-category-puppy'", $start );
	}
	if ( false === $puppy ) {
		return '';
	}

	$len   = strlen( $html );
	$i     = $puppy;
	$depth = 0;
	while ( $i < $len ) {
		$open  = stripos( $html, '<section', $i );
		$close = stripos( $html, '</section>', $i );
		if ( false === $close ) {
			break;
		}
		if ( false !== $open && $open < $close ) {
			++$depth;
			$i = $open + 8;
			continue;
		}
		--$depth;
		$end = $close + 10;
		if ( $depth <= 0 ) {
			return substr( $html, $start, $end - $start );
		}
		$i = $end;
	}

	return '';
}

/**
 * Apply location phone digits onto package HTML.
 *
 * @param string               $pkgs     Package-group HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_prepare_pricing_packages( $pkgs, $location ) {
	if ( ! is_string( $pkgs ) || $pkgs === '' ) {
		return '';
	}

	$location = dte_location_phone_with_hub_fallback( $location );
	$phone    = trim( (string) $location['phone'] );
	$tel      = preg_replace( '/[^\d+]/', '', $phone );
	if ( $phone !== '' && is_string( $tel ) && $tel !== '' ) {
		$pkgs = preg_replace( '#href=(["\'])tel:[^"\']+\1#', 'href="tel:' . esc_attr( $tel ) . '"', $pkgs );
		$pkgs = str_replace( array( '720-689-0720', '7206890720' ), $phone, $pkgs );
	}

	return dte_location_localize_pricing_copy( $pkgs, $location );
}

/**
 * Remember package groups when a location /pricing page is rendered (no extra network).
 *
 * @param string $html Page HTML.
 * @param string $slug Public location slug.
 * @return void
 */
function dte_location_remember_pricing_packages( $html, $slug ) {
	$slug = trim( (string) $slug, '/' );
	if ( $slug === '' ) {
		return;
	}
	$pkgs = dte_location_extract_package_groups( $html );
	if ( $pkgs === '' || false === stripos( $pkgs, 'wi-package-card' ) ) {
		return;
	}
	set_transient( dte_location_pricing_packages_cache_key( $slug ), $pkgs, WEEK_IN_SECONDS );
}

/**
 * Load this studio's /pricing package groups from transient, local seed file, or restored HTML.
 * No network — safe for front-end render.
 *
 * @param string $slug Public location slug.
 * @return string
 */
function dte_location_load_pricing_packages( $slug ) {
	$slug = trim( (string) $slug, '/' );
	if ( $slug === '' ) {
		return '';
	}

	$key    = dte_location_pricing_packages_cache_key( $slug );
	$cached = get_transient( $key );
	if ( is_string( $cached ) && $cached !== '' && false !== stripos( $cached, 'wi-package-card' ) ) {
		return $cached;
	}

	$file = get_template_directory() . '/inc/data/pricing-packages/' . $slug . '.html';
	if ( is_readable( $file ) ) {
		$pkgs = (string) file_get_contents( $file );
		if ( $pkgs !== '' && false !== stripos( $pkgs, 'wi-package-card' ) ) {
			set_transient( $key, $pkgs, WEEK_IN_SECONDS );
			return $pkgs;
		}
	}

	$pricing = dte_location_page_html( '/' . $slug . '/pricing' );
	if ( $pricing !== '' ) {
		$pkgs = dte_location_extract_package_groups( $pricing );
		if ( $pkgs !== '' ) {
			set_transient( $key, $pkgs, WEEK_IN_SECONDS );
			return $pkgs;
		}
	}

	return '';
}

/**
 * On /get-started, swap prices/programs to the same studio's /pricing package template.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path after location slug.
 * @return string
 */
function dte_location_apply_get_started_pricing_packages( $html, $location, $rest ) {
	if ( 'get-started' !== (string) $rest || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' && function_exists( 'dte_location_slug' ) ) {
		$slug = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	$pkgs = dte_location_load_pricing_packages( $slug );
	if ( $pkgs === '' ) {
		return $html;
	}

	$pkgs = dte_location_prepare_pricing_packages( $pkgs, $location );
	if ( $pkgs === '' ) {
		return $html;
	}

	$old = dte_location_extract_package_groups( $html );
	if ( $old !== '' ) {
		return str_replace( $old, $pkgs, $html );
	}

	$wrapped = '<div class="dte-pricing-packages">' . $pkgs . '</div>';
	if ( preg_match( '#<div[^>]*\bwi-packages-category-list[^>]*>#i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
		$at = $match[0][1] + strlen( $match[0][0] );
		return substr( $html, 0, $at ) . $wrapped . substr( $html, $at );
	}

	// Escape $ so package prices like $2,695 are not eaten as backrefs.
	$updated = preg_replace( '#</main>#i', addcslashes( $wrapped, '\\$' ) . '</main>', $html, 1 );
	return is_string( $updated ) ? $updated : $html . $wrapped;
}

/**
 * Insert package cards when the location page has the category list but no cards.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_fill_empty_packages( $html, $location ) {
	if ( preg_match( '#<(div|article|section)[^>]*\bwi-package-card#i', $html ) ) {
		return $html;
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' && function_exists( 'dte_location_slug' ) ) {
		$slug = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}

	$shell = dte_location_load_pricing_packages( $slug );
	if ( $shell === '' ) {
		$shell = dte_location_pricing_package_shell();
	}
	if ( $shell === '' ) {
		return $html;
	}

	$shell = dte_location_prepare_pricing_packages( $shell, $location );
	$shell = '<div class="dte-pricing-packages">' . $shell . '</div>';
	if ( preg_match( '#<div[^>]*\bwi-packages-category-list[^>]*>#i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
		$at = $match[0][1] + strlen( $match[0][0] );
		return substr( $html, 0, $at ) . $shell . substr( $html, $at );
	}

	// Escape $ so package prices like $2,695 are not eaten as backrefs.
	$updated = preg_replace( '#</main>#i', addcslashes( $shell, '\\$' ) . '</main>', $html, 1 );
	return is_string( $updated ) ? $updated : $html . $shell;
}

/**
 * Restore package prices mangled by preg_replace $N backrefs ("$2,695" → ",695").
 * Prefers this studio's /pricing package HTML; falls back to name→price map.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_repair_mangled_package_prices( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	// Classic damage: dollar + digit eaten, leaving ",695".
	if ( ! preg_match( '/(?<![\d$]),\d{3}\b/', $html ) ) {
		return $html;
	}

	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === '' && function_exists( 'dte_location_slug' ) ) {
		$slug = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}

	$pkgs = $slug !== '' ? dte_location_load_pricing_packages( $slug ) : '';
	if ( is_string( $pkgs ) && $pkgs !== '' && false === preg_match( '/(?<![\d$]),\d{3}\b/', $pkgs ) ) {
		$pkgs = dte_location_prepare_pricing_packages( $pkgs, $location );
		$old  = dte_location_extract_package_groups( $html );
		if ( $old !== '' && $pkgs !== '' ) {
			return str_replace( $old, $pkgs, $html );
		}
	}

	// Fallback from /providence pricing (and matching franchise price sheet).
	$map = array(
		'psychiatric service dog'  => '$3,895',
		'emotional support animal' => '$2,695',
		'therapy dog'              => '$2,895',
		'puppy plus'               => '$2,695',
		'platinum'                 => '$2,695',
		'gold'                     => '$1,895',
		'silver'                   => '$1,295',
	);

	$parts = preg_split( '/(?=<div id="package-card-)/i', $html );
	if ( ! is_array( $parts ) || count( $parts ) < 2 ) {
		return $html;
	}

	foreach ( $parts as $i => $part ) {
		if ( $i === 0 || ! preg_match( '#^<div id="package-card-#i', $part ) ) {
			continue;
		}
		$name = '';
		if ( preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $part, $nm ) ) {
			$name = strtolower( trim( wp_strip_all_tags( $nm[1] ) ) );
		} elseif ( preg_match( '#<h[1-6][^>]*>\s*([^<]+)#i', $part, $nm ) ) {
			$name = strtolower( trim( wp_strip_all_tags( $nm[1] ) ) );
		}
		if ( $name === '' ) {
			continue;
		}
		$price = '';
		foreach ( $map as $label => $amount ) {
			if ( $name === $label || 0 === strpos( $name, $label ) ) {
				$price = $amount;
				break;
			}
		}
		if ( $price === '' || false === preg_match( '/(?<![\d$]),\d{3}\b/', $part ) ) {
			continue;
		}
		// substr avoids preg_replace eating "$2" in "$2,695".
		$at = preg_match( '/(?<![\d$]),\d{3}\b/', $part, $m, PREG_OFFSET_CAPTURE );
		if ( ! $at ) {
			continue;
		}
		$start       = (int) $m[0][1];
		$len         = strlen( $m[0][0] );
		$parts[ $i ] = substr( $part, 0, $start ) . $price . substr( $part, $start + $len );
	}

	return implode( '', $parts );
}

/**
 * Swap leftover Denver/Colorado wording in the pricing card shell.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_localize_pricing_copy( $html, $location ) {
	$slug = function_exists( 'dte_location_slug' ) ? dte_location_slug( $location['path'] ) : '';
	if ( $slug === '' || $slug === 'denver' ) {
		return $html;
	}

	$place = function_exists( 'dte_location_heading_place' ) ? dte_location_heading_place( $location ) : trim( (string) $location['city'] );
	if ( $place === '' ) {
		return $html;
	}

	$html = str_replace( 'Dog Training Elite Colorado', 'Dog Training Elite ' . $place, $html );
	$html = str_replace( 'in Denver', 'in ' . $place, $html );

	return $html;
}

/**
 * Nitro leaves pricing graphics as empty SVG placeholders. Use the real URL.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_unlazy_nitro_images( $html ) {
	$updated = preg_replace_callback(
		'#<(img|source)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#i',
		static function ( $m ) {
			$attrs = $m[2];
			if ( ! preg_match( '#nitro-lazy-src(set)?=(["\'])([^"\']+)\2#i', $attrs, $lazy ) ) {
				return $m[0];
			}
			$real = trim( html_entity_decode( $lazy[3], ENT_QUOTES, 'UTF-8' ) );
			if ( $real === '' || strpos( $real, 'data:image' ) === 0 ) {
				return $m[0];
			}
			$attr = $lazy[1] === 'set' ? 'srcset' : 'src';
			$safe = esc_attr( $real );
			if ( preg_match( '#(?:^|\s)' . $attr . '=#i', $attrs ) ) {
				$attrs = preg_replace( '#(?:^|\s)' . $attr . '=(["\'])[^"\']*\1#i', ' ' . $attr . '="' . $safe . '"', $attrs, 1 );
			} else {
				$attrs .= ' ' . $attr . '="' . $safe . '"';
			}
			$attrs = preg_replace( '#\s*\bnitro-lazy-empty\b#i', '', $attrs );
			return '<' . $m[1] . $attrs . '>';
		},
		$html
	);

	return is_string( $updated ) ? $updated : $html;
}

function dte_location_apply_phone( $html, $location ) {
	$location = dte_location_phone_with_hub_fallback( $location );
	$forced   = dte_location_forced_display_phone( $location );
	if ( $forced !== '' ) {
		$location['phone'] = $forced;
	}
	$phone = trim( (string) $location['phone'] );
	$tel   = preg_replace( '/[^\d+]/', '', $phone );
	if ( $phone === '' || ! is_string( $tel ) || $tel === '' ) {
		return $html;
	}

	$safe = esc_html( $phone );
	$href = esc_attr( 'tel:' . $tel );

	// Strip known stale San Francisco Oak number left in plain text / attrs.
	if ( $tel === '4157380943' ) {
		$html = str_ireplace(
			array(
				'(415) 853-8348',
				'415-853-8348',
				'415.853.8348',
				'4158538348',
				'tel:4158538348',
			),
			array(
				$phone,
				$phone,
				$phone,
				$tel,
				'tel:' . $tel,
			),
			$html
		);
		if ( ! headers_sent() ) {
			header( 'x-dte-sf-phone: 4157380943' );
		}
	}

	$is_sms_or_text = static function ( $attrs, $inner ) {
		$blob  = strtolower( $attrs . ' ' . wp_strip_all_tags( (string) $inner ) );
		$label = strtolower( trim( wp_strip_all_tags( (string) $inner ) ) );
		if ( preg_match( '#href=(["\'])sms:#i', $attrs ) ) {
			return true;
		}
		if ( strpos( $attrs, 'text-btn' ) !== false ) {
			return true;
		}
		return $label === 'text' || strpos( $blob, 'sms:' ) !== false;
	};

	$updated = preg_replace_callback(
		'#<(a|button)\b([^>]*\bphone-btn\b[^>]*)>(.*?)</\1>#is',
		static function ( $m ) use ( $href, $safe, $is_sms_or_text ) {
			if ( $is_sms_or_text( $m[2], $m[3] ) ) {
				return $m[0];
			}

			$attrs = preg_replace( '#\s*href=(["\'])[^"\']*\1#i', '', $m[2] );
			if ( preg_match( '#aria-label=#i', $attrs ) ) {
				$attrs = preg_replace( '#aria-label=(["\'])[^"\']*\1#i', 'aria-label="' . esc_attr( $safe ) . '"', $attrs );
			} else {
				$attrs .= ' aria-label="' . esc_attr( $safe ) . '"';
			}
			$inner = $m[3];
			if ( preg_match( '#<span\b[^>]*phone-btn-number#i', $inner ) ) {
				$inner = preg_replace(
					'#(<span\b[^>]*phone-btn-number[^>]*>)(.*?)(</span>)#is',
					'$1' . $safe . '$3',
					$inner
				);
				return '<a' . $attrs . ' href="' . $href . '">' . $inner . '</a>';
			}

			return '<a' . $attrs . ' href="' . $href . '">' . $safe . '</a>';
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	$updated = preg_replace_callback(
		'#<a\b([^>]*href=(["\'])tel:[^"\']+\2[^>]*)>(.*?)</a>#is',
		static function ( $m ) use ( $href, $safe, $is_sms_or_text ) {
			if ( $is_sms_or_text( $m[1], $m[3] ) ) {
				return $m[0];
			}

			$label = strtolower( trim( wp_strip_all_tags( $m[3] ) ) );
			$attrs = preg_replace( '#href=(["\'])tel:[^"\']+\1#i', 'href="' . $href . '"', $m[1] );
			$inner = $m[3];
			if ( $label !== 'call us' && $label !== 'text' ) {
				$inner = preg_replace(
					'#(?:\+?1[\s.\-]?)?\(?\d{3}\)?[\s.\-]?\d{3}[\s.\-]?\d{4}#',
					$safe,
					$inner
				);
			}

			return '<a' . $attrs . '>' . $inner . '</a>';
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	$updated = preg_replace_callback(
		'#<(a|button)\b([^>]*)>(.*?)</\1>#is',
		static function ( $m ) use ( $href, $is_sms_or_text ) {
			if ( $is_sms_or_text( $m[2], $m[3] ) ) {
				return $m[0];
			}

			$label = strtolower( trim( wp_strip_all_tags( $m[3] ) ) );
			if ( $label !== 'call us' ) {
				return $m[0];
			}

			$attrs = $m[2];
			if ( preg_match( '#\bhref=#i', $attrs ) ) {
				$attrs = preg_replace( '#href=(["\'])[^"\']*\1#i', 'href="' . $href . '"', $attrs );
			} else {
				$attrs .= ' href="' . $href . '"';
			}

			return '<' . $m[1] . $attrs . '>' . $m[3] . '</' . $m[1] . '>';
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	$updated = preg_replace( '#href=(["\'])tel:[^"\']+\1#', 'href="' . $href . '"', $html );
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// Responsive Call CTA: desktop number + mobile "Us" must not mash into "Call 555-1234Us".
	$call_fix = preg_replace(
		'#(<span\b[^>]*\bd-inline\b[^>]*\bd-xl-none\b[^>]*>)\s*Us(\s*</span>)#i',
		'$1 Us$2',
		$html
	);
	if ( is_string( $call_fix ) ) {
		$html = $call_fix;
	}

	$updated = preg_replace( '#"telephone":\s*"[^"]*"#', '"telephone": ' . wp_json_encode( $phone ), $html );
	return is_string( $updated ) ? $updated : $html;
}

/**
 * Slim zip → studio map from Oak locations_js (no geojson).
 *
 * @return array<int, array{alias:string,hub:string,zips:string}>
 */
function dte_oak_zip_directory() {
	static $dir = null;
	if ( is_array( $dir ) ) {
		return $dir;
	}

	$file = get_template_directory() . '/inc/oak-zip-directory.php';
	$loaded = is_readable( $file ) ? include $file : array();
	$dir    = is_array( $loaded ) ? $loaded : array();

	$out = array();
	foreach ( $dir as $row ) {
		$alias = isset( $row['alias'] ) ? sanitize_title( (string) $row['alias'] ) : '';
		$hub   = isset( $row['hub'] ) ? sanitize_title( (string) $row['hub'] ) : '';
		if ( $alias === '' && $hub === '' ) {
			continue;
		}
		if ( function_exists( 'dte_is_shared_hub_member' ) && dte_is_shared_hub_member( $alias ) ) {
			$member_hub = function_exists( 'dte_shared_hub_for_member' ) ? dte_shared_hub_for_member( $alias ) : '';
			$out[]      = array(
				'alias' => $alias,
				'hub'   => $member_hub !== '' ? $member_hub : ( $hub !== '' ? $hub : $alias ),
				'zips'  => isset( $row['zips'] ) ? (string) $row['zips'] : '',
			);
			continue;
		}
		$resolved = dte_zip_dir_resolve_slug( $alias !== '' ? $alias : $hub );
		$out[]    = array(
			'alias' => $resolved,
			'hub'   => $resolved,
			'zips'  => isset( $row['zips'] ) ? (string) $row['zips'] : '',
		);
	}
	$dir = $out;

	return $dir;
}

/**
 * Follow slug aliases until a live location path.
 *
 * @param string $slug Oak or sheet slug.
 * @return string
 */
function dte_zip_dir_resolve_slug( $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( $slug === '' || ! function_exists( 'dte_slug_aliases' ) ) {
		return $slug;
	}
	$aliases = dte_slug_aliases();
	$n       = 0;
	while ( isset( $aliases[ $slug ] ) && $n < 6 ) {
		$next = sanitize_title( (string) $aliases[ $slug ] );
		if ( $next === '' || $next === $slug ) {
			break;
		}
		$slug = $next;
		$n++;
	}
	return $slug;
}

/**
 * Zip submit works without Nitro/jQuery: match Oak zips and go to the studio page.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_ensure_zip_locations_js( $html ) {
	if ( strpos( $html, 'zip-location' ) === false && strpos( $html, 'wi-form-location-select' ) === false ) {
		return $html;
	}

	$dir = dte_oak_zip_directory();
	if ( $dir === array() ) {
		return $html;
	}

	$json = wp_json_encode( $dir );
	$js   = <<<'JS'
(function(){
  var dir = window.DTE_ZIP_DIR || [];
  function digits(v){ return String(v||'').replace(/\D/g,'').slice(0,5); }
  function find(z){
    var i, row, list;
    for (i=0;i<dir.length;i++){
      row = dir[i];
      list = String(row.zips||'').split(',');
      for (var j=0;j<list.length;j++){ if (String(list[j]).trim()===z) return row; }
    }
    return null;
  }
  function go(row){
    var parts = location.pathname.replace(/\/+$/,'').split('/').filter(Boolean);
    var rest = parts.slice(1).join('/');
    var dest = '/' + row.hub + (rest ? '/' + rest : '');
    if (row.alias && row.alias !== row.hub) dest += '?location=' + encodeURIComponent(row.alias) + '&v=pkg';
    else dest += (dest.indexOf('?') >= 0 ? '&' : '?') + 'v=pkg';
    location.assign(dest);
  }
  function run(form){
    if (!form || !form.querySelector) return false;
    if (form.closest && form.closest('.oak_contact_form, .oak_contact_form_wrapper')) return false;
    var zipEl = form.querySelector('.zip-location');
    if (!zipEl) return false;
    var z = digits(zipEl.value);
    if (z.length !== 5) return false;
    var row = find(z);
    zipEl.setCustomValidity('');
    if (!row){
      zipEl.setCustomValidity('We could not find a trainer for that zip code.');
      zipEl.reportValidity();
      return true;
    }
    go(row);
    return true;
  }
  document.addEventListener('submit', function(e){
    var form = e.target;
    if (!run(form)) return;
    e.preventDefault();
    e.stopImmediatePropagation();
  }, true);
  document.addEventListener('click', function(e){
    var btn = e.target && e.target.closest ? e.target.closest('button, input[type="submit"], .form-btn') : null;
    if (!btn) return;
    var form = btn.closest('form');
    if (!run(form)) return;
    e.preventDefault();
    e.stopImmediatePropagation();
  }, true);
})();
JS;

	$tag  = '<script type="application/json" id="dte-zip-dir" nitro-exclude>' . $json . '</script>';
	$tag .= '<script nitro-exclude>window.DTE_ZIP_DIR=' . $json . ';' . $js . '</script>';

	if ( stripos( $html, '</head>' ) !== false ) {
		return preg_replace( '#</head>#i', $tag . '</head>', $html, 1 );
	}

	return $tag . $html;
}

/**
 * Apply the location record to every public page under that studio.
 *
 * Saved pages keep their copy and URLs. Phone, the home card, and the
 * Cities We Serve list follow Management → Location.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_apply_location_admin( $html, $path ) {
	if ( ! function_exists( 'dte_match_location_prefix' ) ) {
		return $html;
	}

	$match = dte_match_location_prefix( $path );
	if ( ! $match ) {
		if ( function_exists( 'dte_apply_location_frontend' ) ) {
			return dte_apply_location_frontend( $html, $path );
		}
		return $html;
	}

	$location = $match['location'];
	$rest     = (string) $match['rest'];
	$saved    = dte_location_page_html( $path ) !== '';
	$slug     = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$stored   = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : $slug;

	// Suncoast is served from the Tampa HTML shell. Keep Tampa's own /tampa
	// links on Tampa; on Suncoast point them at /suncoast (Free Assessment).
	if ( $stored === 'suncoast' || $slug === 'suncoast' ) {
		$html = dte_location_reprefix( $html, 'tampa', 'suncoast' );
	}
	if ( $stored === 'north-boston' || $slug === 'north-boston' ) {
		$html = dte_location_reprefix( $html, 'boston', 'north-boston' );
	}

	$fetched_city = ! empty( $GLOBALS['dte_city_document_fetched'] );
	if ( ! $saved && $slug !== '' && $slug !== 'phoenix' && ! $fetched_city ) {
		$has_phoenix_url = strpos( $html, 'href="/phoenix/' ) !== false || strpos( $html, 'href="/phoenix"' ) !== false;
		if ( $has_phoenix_url ) {
			$html = dte_location_adopt_phoenix_shell( $html, $location );
		} else {
			$html = dte_location_prefix_nav( $html, $slug );
		}
	}

	if ( $slug !== 'phoenix' ) {
		$html = dte_location_replace_phoenix_copy( $html, $location );
	}
	$html = dte_location_strip_unoffered_services( $html, $location );
	$html = dte_location_strip_duplicate_package_panes( $html );
	$html = dte_location_repair_package_stars( $html );
	$html = dte_location_strip_foreign_instagram( $html, $location );
	if ( $rest === 'training/group-classes' || $rest === 'classes' || $rest === '' ) {
		$html = dte_location_strip_foreign_class_schedule( $html, $location );
	}

	if ( $rest === '' && function_exists( 'dte_apply_location_frontend' ) ) {
		$html = dte_apply_location_frontend( $html, $path );
		// Shared Tampa HTML shell: retitle from the location city (Suncoast, etc.).
		$loc_slug = function_exists( 'dte_location_slug' ) ? dte_location_slug( $location['path'] ) : '';
		if ( in_array( $loc_slug, array( 'suncoast', 'greater-cleveland', 'north-boston' ), true ) && function_exists( 'dte_location_heading_place' ) ) {
			$place = dte_location_heading_place( $location );
			if ( $place !== '' ) {
				$html = dte_location_retitle_generated( $html, 'Dog Training in ' . $place );
			}
		}
	} elseif ( '' !== $rest && false !== strpos( $html, 'wi-surrounding-list' ) && function_exists( 'dte_location_fill_service_cities' ) ) {
		// Non-home pages that still print the surrounding list.
		$html = dte_location_fill_service_cities( $html, $location );
	}

	// After other transforms so package cards cannot keep Place Cot / Tampa labels.
	$html = dte_location_apply_suncoast_fixes( $html, $location, $rest );
	if ( function_exists( 'dte_location_apply_west_houston_packages' ) ) {
		$html = dte_location_apply_west_houston_packages( $html, $location );
	}
	if ( function_exists( 'dte_location_apply_sarasota_fixes' ) ) {
		$html = dte_location_apply_sarasota_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_huntsville_fixes' ) ) {
		$html = dte_location_apply_huntsville_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_austin_fixes' ) ) {
		$html = dte_location_apply_austin_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_salt_lake_fixes' ) ) {
		$html = dte_location_apply_salt_lake_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_northeast_ohio_fixes' ) ) {
		$html = dte_location_apply_northeast_ohio_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_kansas_city_fixes' ) ) {
		$html = dte_location_apply_kansas_city_fixes( $html, $location, $rest );
	}
	if ( function_exists( 'dte_location_apply_minneapolis_fixes' ) ) {
		$html = dte_location_apply_minneapolis_fixes( $html, $location, $rest );
	}

	if ( $rest === 'cities-we-serve' && ! dte_location_html_is_published_cities_index( $html ) ) {
		if ( $saved ) {
			$html = dte_location_fill_service_cities( $html, $location );
		} else {
			if ( $slug !== '' && function_exists( 'dte_apply_location_frontend' ) ) {
				$html = dte_apply_location_frontend( $html, '/' . $slug );
			}
			$place = function_exists( 'dte_location_public_place' ) ? dte_location_public_place( $location ) : trim( (string) $location['city'] );
			$html  = dte_location_retitle_generated( $html, 'Areas We Service Near ' . $place );
			$html  = dte_location_insert_cities_section( $html, $location );
		}
	}

	// Ticket 7469 — re-strip after any late cities fill so denylist cannot be overwritten.
	if (
		( $rest === 'cities-we-serve' || strpos( $rest, 'cities-we-serve/' ) === 0 )
		&& function_exists( 'dte_location_is_sarasota_market' )
		&& dte_location_is_sarasota_market( $location )
		&& function_exists( 'dte_location_sarasota_strip_cities' )
		&& function_exists( 'dte_location_sarasota_hidden_cities' )
	) {
		$html = dte_location_sarasota_strip_cities( $html, dte_location_sarasota_hidden_cities() );
	}

	if ( ! $saved && strpos( $rest, 'cities-we-serve/' ) === 0 && ! $fetched_city && ! dte_location_html_is_published_city_page( $html ) ) {
		$city = dte_location_city_by_slug( $location, substr( $rest, strlen( 'cities-we-serve/' ) ) );
		if ( $city ) {
			if ( $slug !== '' && function_exists( 'dte_apply_location_frontend' ) ) {
				$html = dte_apply_location_frontend( $html, '/' . $slug );
			}
			$place = $city['name'];
			$state = strtoupper( trim( (string) $location['state'] ) );
			if ( $state !== '' ) {
				$place .= ', ' . $state;
			}
			// Title + H1: city landing pattern (not a bare home clone).
			$html = dte_location_retitle_generated( $html, 'Dog Training in ' . $place );
			$h1   = 'Services in ' . $city['name'];
			$safe = esc_html( $h1 );
			$repl = preg_replace( '#(<h1\b[^>]*>)\s*[^<]*?(</h1>)#i', '$1 ' . $safe . ' $2', $html, 1 );
			if ( is_string( $repl ) ) {
				$html = $repl;
			}
		}
	}

	// #5 Howard County city pages: path-based title (also applied again at send).
	$html = dte_location_retitle_howard_county_city_pages( $html, $path );

	$html = dte_location_apply_phone( $html, $location );
	if ( function_exists( 'dte_location_fill_schema' ) ) {
		$html = dte_location_fill_schema( $html, $location );
	}
	if ( function_exists( 'dte_location_strip_unpublished_street' ) ) {
		$html = dte_location_strip_unpublished_street( $html, $location );
	}
	if ( function_exists( 'dte_location_inject_public_facility' ) ) {
		$html = dte_location_inject_public_facility( $html, $location );
	}
	$html = dte_location_ensure_zip_locations_js( $html );
	if ( dte_location_studio_is_picked( $path ) ) {
		$html = dte_location_fill_empty_packages( $html, $location );
		$html = dte_location_apply_get_started_pricing_packages( $html, $location, $rest );
		// Shell / pricing packages can reintroduce duplicate no-toggle panes.
		$html = dte_location_strip_duplicate_package_panes( $html );
		$html = dte_location_localize_pricing_copy( $html, $location );
		$html = dte_location_unlock_picked_studio( $html, $path );
		if ( function_exists( 'dte_location_apply_west_houston_packages' ) ) {
			$html = dte_location_apply_west_houston_packages( $html, $location );
		}
		if ( function_exists( 'dte_location_apply_northeast_ohio_fixes' ) ) {
			$html = dte_location_apply_northeast_ohio_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_kansas_city_fixes' ) ) {
			$html = dte_location_apply_kansas_city_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_minneapolis_fixes' ) ) {
			$html = dte_location_apply_minneapolis_fixes( $html, $location, $rest );
		}
		// Package shell can restore In-Home-active tabs; re-apply facility page fixes.
		if ( $rest === 'facility-training' && function_exists( 'dte_location_sarasota_facility_training_fixes' ) && function_exists( 'dte_location_is_sarasota_market' ) && dte_location_is_sarasota_market( $location ) ) {
			$html = dte_location_sarasota_facility_training_fixes( $html );
		}
	}
	if ( $rest === 'pricing' || substr( $rest, -8 ) === '/pricing' ) {
		$html = dte_unlazy_nitro_images( $html );
		if ( $slug !== '' ) {
			dte_location_remember_pricing_packages( $html, $slug );
		}
	}
	// Home/mirrors can show ",695" after preg_replace ate "$2" — restore from /pricing.
	$html = dte_location_repair_mangled_package_prices( $html, $location );
	if ( function_exists( 'dte_apply_location_widgets' ) ) {
		$html = dte_apply_location_widgets( $html, $location );
	}
	if ( function_exists( 'dte_location_apply_directory_social' ) ) {
		$html = dte_location_apply_directory_social( $html, $location );
	}
	if ( function_exists( 'dte_apply_leave_review_gate' ) ) {
		$html = dte_apply_leave_review_gate( $html, $path );
	}
	if ( function_exists( 'dte_ensure_leave_review_cta' ) ) {
		$html = dte_ensure_leave_review_cta( $html, $path );
	}

	// Late pass: package shell / widgets can reintroduce blank Oak stars or dup panes.
	$html = dte_location_strip_duplicate_package_panes( $html );
	$html = dte_location_repair_package_stars( $html );

	// Packages / widgets can re-inject old tel: links — phone must win last.
	$html = dte_location_apply_phone( $html, $location );

	return $html;
}

add_action( 'init', 'dte_location_pages_install', 30 );
add_action( 'template_redirect', 'dte_location_page_prepare_request', 1 );
add_filter( 'template_include', 'dte_location_page_template', 99 );
