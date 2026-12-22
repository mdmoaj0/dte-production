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

	// Ticket: DTE West Houston — Bendwood Park Group Class (12700 Kimberley Ln, Houston, TX 77024; Meet near the playground).
	if ( false !== strpos( $html, 'id="group-classes"' ) && false === stripos( $html, 'Bendwood Park' ) ) {
		$wh_card = '<div class="row justify-content-center wi-group-classes-cards-1 mt-6"> '
			. '<div class="col-lg-8 col-12"> '
			. '<div class="item p-6" style="background:var(--light,#fff);border:1px solid var(--quinary,#e5e7eb);border-radius:var(--border-radius,8px)"> '
			. '<h3 class="h5 text-primary mb-2">Bendwood Park Group Class</h3> '
			. '<p class="mb-1"><strong>Address:</strong> 12700 Kimberley Ln, Houston, TX 77024</p> '
			. '<p class="mb-3">Meet near the playground</p> '
			. '<a class="btn btn-primary" href="https://maps.google.com/?q=12700+Kimberley+Ln,+Houston,+TX+77024" target="_blank" rel="noopener">Directions</a> '
			. '</div> </div> </div> ';
		$gc_pos = strpos( $html, 'id="group-classes"' );
		$w_pos  = false !== $gc_pos ? strpos( $html, '<div class="well', $gc_pos ) : false;
		if ( false === $w_pos && false !== $gc_pos ) {
			$w_pos = strpos( $html, 'class="well', $gc_pos );
		}
		$w_gt = false !== $w_pos ? strpos( $html, '>', $w_pos ) : false;
		if ( false !== $w_gt ) {
			$html = substr( $html, 0, $w_gt + 1 ) . $wh_card . substr( $html, $w_gt + 1 );
		}
	}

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
			. '#package-card-in-home-530 .package-icon .dte-package-star,#package-card-facility-530 .package-icon .dte-package-star{color:#9aa3ad!important}'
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

	// Ticket #8092/#8093 (#1 & #9): clean remaining Phoenix refs on leave-a-review; remove client lead form on careers.
	if ( $rest === 'about/reviews/leave-a-review' || ( function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( '/' . $slug . '/' . $rest ) ) ) {
		$html = str_ireplace(
			array(
				'reviews Phoenix AZ',
				'data-furl="phoenix/about/reviews"',
				'"url": "/phoenix"',
			),
			array(
				'reviews Sarasota FL',
				'data-furl="sarasota/about/reviews"',
				'"url": "/sarasota"',
			),
			$html
		);
	}
	if ( $rest === 'about/careers' ) {
		for ( $g = 0; $g < 3 && false !== ( $gi = stripos( $html, 'What Are Your Training Goals' ) ); $g++ ) {
			$f_open = strripos( substr( $html, 0, $gi ), '<form' );
			$f_end  = false !== $f_open ? stripos( $html, '</form>', $gi ) : false;
			if ( false !== $f_open && false !== $f_end && ( $f_end - $f_open ) < 24000 ) {
				$html = substr( $html, 0, $f_open ) . substr( $html, $f_end + strlen( '</form>' ) );
			} else {
				break;
			}
		}
	}

	// Ticket #8094 (Denise Yenchochic): text, link, and typo corrections across /sarasota.
	if ( $rest === 'sitemap' ) {
		$html = preg_replace(
			'#<li>\s*<a\b[^>]*href="[^"]*/training/obedience/classical-conditioning/?"[^>]*>.*?</a>\s*</li>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}
	if ( $rest === 'privacy-policy' ) {
		$html = str_replace( 'Learn howDog Training Elite', 'Learn how Dog Training Elite', $html );
		$html = preg_replace( '#(<a\b[^>]*\bhref=(["\']))/contact\2#i', '$1/' . rawurlencode( $slug ) . '/contact$2', $html );
		$html = is_string( $html ) ? $html : '';
	}
	$html = str_replace(
		array(
			'In House Puppy Training',
			'in house puppy training',
			'in Home &amp; Facility',
			'in Home & Facility',
			'Harbor Heights',
			'selective breedings',
			'along side',
			'german shepherd got training',
			'techniques for to stop mouthing',
			'if they starts',
			'a agility',
			'boot camps in Sarasota, FL</strong></a> provides',
			'this commands',
			'Submit your information Below',
		),
		array(
			'In-Home Puppy Training',
			'In-Home &amp; Facility',
			'In-Home & Facility',
			'Harbour Heights',
			'selective breeding',
			'alongside',
			'German Shepherd dog training',
			'techniques to stop mouthing',
			'if they start',
			'an agility',
			'boot camps in Sarasota, FL</strong></a> provide',
			'these commands',
			'Submit your information below',
		),
		$html
	);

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
			'<meta id="dte-dup-pkgs-stripped" name="dte-dup-pkgs-stripped" content="' . (int) $removed . '" /><style id="dte-dup-pkgs-visible" nitro-exclude>.wi-packages-grouped-full-1 .package-group .package-type-tabs-panes,.wi-packages-grouped-full-1-alt .package-group .package-type-tabs-panes{display:block!important}</style></head>',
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
	// Bare /cleveland is a shared hub gate — not NEO until ?location=northeast-ohio.
	if ( function_exists( 'dte_request_path' ) && function_exists( 'dte_location_is_unpicked_shared_hub' ) ) {
		$req = '/' . trim( (string) dte_request_path(), '/' );
		if ( dte_location_is_unpicked_shared_hub( $req ) ) {
			return false;
		}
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

	// #19: Remove outdated Puppy Essentials Webinar section on NEO pages.
	if ( false !== stripos( $html, 'Puppy Essentials Webinar' ) ) {
		$w_pos = stripos( $html, 'Puppy Essentials Webinar' );
		$sec_open = strripos( substr( $html, 0, $w_pos ), '<section' );
		$sec_end  = false !== $sec_open ? stripos( $html, '</section>', $w_pos ) : false;
		if ( false !== $sec_open && false !== $sec_end && ( $sec_end - $sec_open ) < 12000 ) {
			$html = substr( $html, 0, $sec_open ) . substr( $html, $sec_end + strlen( '</section>' ) );
		}
	}

	// #39: Remove North Olmsted (Greater Cleveland territory) from NEO service-area list.
	if ( false !== stripos( $html, 'north-olmsted-oh' ) ) {
		$html = preg_replace( '#<div\b[^>]*class="[^"]*col-[^"]*"[^>]*>\s*<a\b[^>]*href="[^"]*north-olmsted-oh[^"]*"[^>]*>.*?</a>\s*</div>#is', '', $html );
	}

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

	// Cleveland hub shell keeps "Serving the Greater Cleveland…" — rewrite for NEO after zip/pick.
	$neo_serving = 'Serving Northeast Ohio | Highland Heights, OH';
	$repl        = preg_replace(
		'#(<(?:div|h[1-6])[^>]*>)\s*Serving the Greater Cleveland[^<]*(</(?:div|h[1-6])>)#i',
		'$1' . esc_html( $neo_serving ) . '$2',
		$html
	);
	if ( is_string( $repl ) ) {
		$html = $repl;
	}
	$html = str_ireplace(
		array(
			'Serving the Greater Cleveland, OH Metro Area',
			'Serving the Greater Cleveland Metro Area',
			'Serving the Greater Cleveland, OH Area',
		),
		$neo_serving,
		$html
	);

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
		// Platinum: 8-10 one-on-one sessions + Lifetime group classes.
		'platinum|0'                => array(
			'8-10 one-on-one sessions',
			'Lifetime group classes',
			'Additional support',
			'Elite testing',
			'Specialty task preparation',
		),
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
		'emotional support animal|0' => array(
			'8-10 one-on-one sessions',
			'Lifetime group classes',
			'Additional support',
			'Elite testing',
		),
		'personalized autism canine|0' => array(
			'15-20 one-on-one sessions',
			'Lifetime group classes',
			'Public access testing',
			'Certification',
			'ID cards & registration',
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
 * Ensure an Emotional Support Animal (ESA) package card exists for Kansas City matching Platinum (8-10 sessions, lifetime group classes).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_kansas_city_ensure_esa_card( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( preg_match( '#package-name[^>]*>\s*Emotional Support Animal\s*<#i', $html ) ) {
		return $html;
	}
	if ( false === strpos( $html, 'package-card-in-home-' ) ) {
		return $html;
	}

	$tel = 'tel:8162392766';
	if ( preg_match( '#href="(tel:[^"]+)"#i', $html, $tm ) ) {
		$tel = $tm[1];
	}

	$includes = '';
	foreach ( dte_location_kansas_city_package_includes( 'Emotional Support Animal', false ) as $line ) {
		$includes .= '<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $line ) . ' </div> </div> ';
	}

	$card = '<div class="col-lg-6 col-12 scroll-cols" role="tabpanel" tabindex="0"> '
		. '<div id="package-card-in-home-kc-esa" class="wi-package-card-alt"> '
		. '<div class="package-icon"> <i class="fa-solid fa-star dte-package-star" aria-hidden="true"></i> </div> '
		. '<div class="headings"> <h3 class="h5 package-name"> Emotional Support Animal </h3> <div class="subheading empty-check-d-none"> </div> </div> '
		. '<p class="package-description">Our Emotional Support Animal (ESA) program mirrors our Platinum obedience program, helping your dog develop reliable manners, calmness, and off-leash control to support your emotional well-being.</p> '
		. '<div class="price-details"> <a href="' . esc_attr( $tel ) . '" class="call-link">Call for Pricing</a> <div class="price-disclaimer non-pricing empty-d-none-check"></div> </div> '
		. '<div class="line-item-groups"> <div class="line-item-group"> <div class="line-item-heading"> Package Includes </div> <div class="line-items row">'
		. $includes
		. '</div> </div> </div> </div> </div> ';

	if ( function_exists( 'dte_html_div_span' ) ) {
		foreach ( array( 'package-card-in-home-kc-therapy', 'package-card-in-home-493', 'package-card-in-home-494' ) as $anchor ) {
			$pos = strpos( $html, 'id="' . $anchor . '"' );
			if ( false === $pos ) {
				continue;
			}
			$col_open = strrpos( substr( $html, 0, $pos ), '<div class="col-lg-6' );
			if ( false === $col_open ) {
				continue;
			}
			$span = dte_html_div_span( $html, $col_open );
			if ( $span ) {
				$insert_at = $span[1] + strlen( '</div>' );
				return substr( $html, 0, $insert_at ) . $card . substr( $html, $insert_at );
			}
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
function dte_location_kc_consultation_text( $txt ) {
	if ( false === stripos( $txt, 'assessment' ) && false === stripos( $txt, 'evaluation' ) ) {
		return $txt;
	}
	$txt = str_replace(
		array( 'FREE ASSESSMENT', 'Free Assessment', 'free assessment', 'an assessment', 'an evaluation', 'An evaluation', 'An assessment' ),
		array( 'FREE CONSULTATION', 'Free Consultation', 'free consultation', 'a consultation', 'a consultation', 'A consultation', 'A consultation' ),
		$txt
	);
	$txt = preg_replace( '#\bAssessments\b#', 'Consultations', $txt );
	$txt = preg_replace( '#\bassessments\b#', 'consultations', $txt );
	$txt = preg_replace( '#\bAssessment\b#', 'Consultation', $txt );
	$txt = preg_replace( '#\bassessment\b#', 'consultation', $txt );
	$txt = preg_replace( '#\bEvaluations\b#', 'Consultations', $txt );
	$txt = preg_replace( '#\bevaluations\b#', 'consultations', $txt );
	$txt = preg_replace( '#\bEvaluation\b#', 'Consultation', $txt );
	$txt = preg_replace( '#\bevaluation\b#', 'consultation', $txt );
	return is_string( $txt ) ? $txt : '';
}

function dte_location_apply_kansas_city_fixes( $html, $location, $rest = '' ) {
	unset( $rest );
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_kansas_city_market( $location ) ) {
		return $html;
	}

	$html = dte_location_kansas_city_ensure_therapy_card( $html );
	$html = dte_location_kansas_city_ensure_esa_card( $html );
	$html = str_replace( 'dog Owners look forward', 'dog owners look forward', $html );
	$html = preg_replace( '#\bKansas City((?:\s*</(?:a|strong|span)>)*)[ \t]+,#i', 'Kansas City$1,', $html );
	$html = is_string( $html ) ? $html : '';

	// DTE KC terminology: "Assessment" / "Evaluation" -> "Consultation" in visible text only (O(n) scan, no dot-all regex).
	$out = '';
	$pos = 0;
	$len = strlen( $html );
	while ( $pos < $len ) {
		$lt = strpos( $html, '<', $pos );
		if ( false === $lt ) {
			$seg  = substr( $html, $pos );
			$out .= dte_location_kc_consultation_text( $seg );
			break;
		}
		if ( $lt > $pos ) {
			$out .= dte_location_kc_consultation_text( substr( $html, $pos, $lt - $pos ) );
		}
		if ( 0 === stripos( substr( $html, $lt, 8 ), '<script' ) ) {
			$end = stripos( $html, '</script>', $lt );
			$end = ( false !== $end ) ? $end + 9 : $len;
			$out .= substr( $html, $lt, $end - $lt );
			$pos  = $end;
			continue;
		}
		if ( 0 === stripos( substr( $html, $lt, 7 ), '<style' ) ) {
			$end = stripos( $html, '</style>', $lt );
			$end = ( false !== $end ) ? $end + 8 : $len;
			$out .= substr( $html, $lt, $end - $lt );
			$pos  = $end;
			continue;
		}
		$gt = strpos( $html, '>', $lt );
		if ( false === $gt ) {
			$out .= substr( $html, $lt );
			break;
		}
		$out .= substr( $html, $lt, ( $gt + 1 ) - $lt );
		$pos  = $gt + 1;
	}
	$html = $out;

	// Combine "PTSD Service Dog" + "Psychiatric Service Dog Training" cards on Service Dog Programs.
	if ( false !== strpos( $html, 'PTSD Service Dog' ) && false !== strpos( $html, 'Psychiatric Service Dog Training' ) && function_exists( 'dte_html_div_span' ) ) {
		$html = preg_replace(
			'#(<h3\b[^>]*>\s*)PTSD Service Dog(\s*</h3>)#i',
			'$1PTSD &amp; Psychiatric Service Dog Training$2',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
		$html = str_ireplace(
			'Our service dogs are trained to assist with symptoms such as anxiety, hyper-vigilance, and panic attacks, providing grounding emotional support.',
			'Our psychiatric &amp; PTSD service dog training helps individuals with PTSD, anxiety, depression, hyper-vigilance, and panic attacks by providing emotional grounding and support.',
			$html
		);
		if ( preg_match( '#<h3\b[^>]*>\s*Psychiatric Service Dog Training\s*</h3>#i', $html, $pm, PREG_OFFSET_CAPTURE ) ) {
			$psych_pos = $pm[0][1];
			$col_rel   = strrpos( substr( $html, 0, $psych_pos ), 'class="col-' );
			if ( false !== $col_rel && ( $psych_pos - $col_rel ) < 1600 ) {
				$col_div = strrpos( substr( $html, 0, $col_rel ), '<div' );
				if ( false !== $col_div ) {
					$cspan = dte_html_div_span( $html, $col_div );
					if ( is_array( $cspan ) && ( $cspan[1] - $col_div ) < 10000 ) {
						$html = substr( $html, 0, $col_div ) . substr( $html, $cspan[1] + 6 );
					}
				}
			}
		}
	}

	// DTE KC Service Dog Programs: include "Medical Alert" on the Medical Response card heading.
	if ( false !== strpos( $html, 'Medical Response Dog Training' ) ) {
		$html = preg_replace(
			'#(<h3\b[^>]*>\s*)Medical Response Dog Training(\s*</h3>)#i',
			'$1Medical Alert &amp; Response Dog Training$2',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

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
			if ( $lines && function_exists( 'dte_location_replace_package_includes_block' ) ) {
				$card = dte_location_replace_package_includes_block( $card, $lines );
			}

			// Puppy equipment (KC ticket): Platinum & Gold -> E-Collar + Place Cot; Elite Puppy Prep -> Place Cot.
			$eq_map = array(
				'puppy plus platinum' => array( 'E-Collar', 'Place Cot' ),
				'puppy plus gold'     => array( 'E-Collar', 'Place Cot' ),
				'elite puppy prep'    => array( 'Place Cot' ),
			);
			$lname = strtolower( $name );
			if ( isset( $eq_map[ $lname ] ) && false === stripos( $card, 'Equipment Included' ) && function_exists( 'dte_html_div_span' ) ) {
				$last_grp_end = false;
				$gpos         = 0;
				while ( false !== ( $grp_at = stripos( $card, '<div class="line-item-group', $gpos ) ) ) {
					$gspan = dte_html_div_span( $card, $grp_at );
					if ( ! is_array( $gspan ) ) {
						break;
					}
					$last_grp_end = $gspan[1] + 6;
					$gpos         = $last_grp_end;
				}
				if ( false !== $last_grp_end ) {
					$eq_items = '';
					foreach ( $eq_map[ $lname ] as $eq_label ) {
						$eq_items .= '<div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $eq_label ) . ' </div> </div> ';
					}
					$eq_block = ' <div class="line-item-group collapsible collapsed-desktop"> <div class="line-item-heading"> Equipment Included <i class="fa-solid fa-circle-chevron-up collapse-icon d-none d-lg-block"></i> </div> <div class="line-items row"> ' . $eq_items . '</div> </div>';
					$card     = substr( $card, 0, $last_grp_end ) . $eq_block . substr( $card, $last_grp_end );
				}
			}

			return $card;
		},
		$html
	);

	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// Hide single-tab .package-toggle-row ("In-Home Training" button that does nothing on KC).
	if ( false !== stripos( $html, 'package-toggle-row' ) && false === stripos( $html, 'id="dte-kc-hide-toggle-row"' ) && false !== stripos( $html, '</head>' ) ) {
		$html = str_ireplace( '</head>', '<style id="dte-kc-hide-toggle-row" nitro-exclude>.package-toggle-row{display:none!important}</style></head>', $html );
	}

	// Remove Personal Protection links, nav items, and cards on Kansas City.
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'Personal Protection' );
	}
	if ( false !== stripos( $html, '/kansas-city/training/personal-protection' ) ) {
		$html = preg_replace(
			'#<div\b[^>]*class="col-[^"]*scroll-cols[^"]*"[^>]*>(?:(?!<div\b[^>]*class="col-).){0,2500}/kansas-city/training/personal-protection(?:(?!<div\b[^>]*class="col-).){0,900}</div>\s*</div>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'#<li\b[^>]*>\s*<a\b[^>]*\bhref=(["\'])[^"\']*/kansas-city/training/personal-protection/?\1[^>]*>[^<]*</a>\s*</li>#i',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// Remove "Agility Through Basic Obedience Training" card, nav items, and sitemap links on Kansas City.
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'Agility' );
	}
	if ( false !== stripos( $html, 'Agility Through Basic Obedience Training' ) && function_exists( 'dte_html_div_span' ) ) {
		$ag_guard = 0;
		while ( $ag_guard < 4 && false !== ( $ag_pos = stripos( $html, 'Agility Through Basic Obedience Training' ) ) ) {
			++$ag_guard;
			$col_open = strrpos( substr( $html, 0, $ag_pos ), '<div class="col-' );
			$span     = false !== $col_open ? dte_html_div_span( $html, $col_open ) : null;
			if ( ! is_array( $span ) ) {
				break;
			}
			$html = substr( $html, 0, $col_open ) . substr( $html, $span[1] + 6 );
		}
	}
	if ( false !== stripos( $html, '/kansas-city/training/obedience/agility' ) ) {
		$html = preg_replace(
			'#<li\b[^>]*>\s*<a\b[^>]*\bhref=(["\'])[^"\']*/kansas-city/training/obedience/agility/?\1[^>]*>[^<]*</a>\s*</li>#i',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// Remove Puppy Socialization Classes sitemap/nav links and copy on Kansas City.
	if ( false !== stripos( $html, '/kansas-city/classes/puppy/socialization' ) ) {
		$html = preg_replace(
			'#<li\b[^>]*>\s*<a\b[^>]*\bhref=(["\'])[^"\']*/kansas-city/classes/puppy/socialization/?\1[^>]*>[^<]*</a>\s*</li>#i',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}
	if ( false !== stripos( $html, 'to socialization' ) ) {
		$html = preg_replace(
			'#From basic obedience to socialization\s*(<a\b[^>]*>.*?classes.*?</a>)#is',
			'From basic obedience $1',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// Menu / footer Blog link -> /kansas-city/blog.
	$html = str_ireplace(
		array(
			'href="/blog"',
			"href='/blog'",
			'href="/blog/"',
			'href="https://www.dogtrainingelite.com/blog"',
			'href="https://www.dogtrainingelite.com/blog/"',
			'href="https://dogtrainingelite.com/blog"',
			'href="https://dogtrainingelite.com/blog/"',
		),
		'href="/kansas-city/blog"',
		$html
	);

	// Shell leftovers if a card was missed by the package-name match.
	$html = str_ireplace(
		array(
			'techniques for to stop',
			'16 group classes',
			'8 group classes',
			'Kansas City Command Dog Training',
			'Sitting &amp; Stay Commands',
			'Sitting & Stay Commands',
		),
		array(
			'techniques to stop',
			'Lifetime group classes',
			'24 group classes',
			'Kansas City Command-based Dog Training',
			'Sitting Commands',
			'Sitting Commands',
		),
		$html
	);

	// /kansas-city/training/puppy: remove electronic collar / shock collar wording under "How Puppy Training Works".
	if ( false !== stripos( $html, 'paired with an electronic collar' ) ) {
		$html = preg_replace(
			'#<p>\s*We use a positive puppy training method paired with an electronic collar.*?</p>#is',
			'<p> We use a positive, reward-based puppy training method focused on gentle guidance, consistency, and building confidence. We believe in using constant praise and positive reinforcement to encourage good behavior. The difference becomes apparent when comparing a puppy trained out of fear to a puppy who truly desires to please. </p>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// On /kansas-city/blog (list and single post), hide extra pricing package-group sections and fix known broken Supabase blog images.
	if ( ( false !== strpos( $html, 'id="blog-posts"' ) || false !== strpos( $html, 'wi-blog-long-post' ) ) && false === stripos( $html, 'id="dte-kc-blog-clean"' ) ) {
		$html = str_ireplace(
			array(
				'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/beach-dog.jpeg',
				'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs/dog-training-202.jpg',
				'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/high-energy-dogs.jpg',
			),
			array(
				'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/camping.jpg',
				'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/winter-walk-safety.jpeg',
				'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/naughty-dogs/dog-behaviorial-training-7.jpeg',
			),
			$html
		);
		$html = preg_replace(
			'#</head>#i',
			'<style id="dte-kc-blog-clean">section.package-group{display:none!important}</style></head>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Durham & Raleigh (/durham, /raleigh) MAP obedience pricing updates (Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_apply_durham_raleigh_fixes( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( ! in_array( $slug, array( 'durham', 'raleigh' ), true ) ) {
		return $html;
	}

	$html = str_ireplace(
		array(
			'$2,595 + Collar',
			'$2,595 +Collar',
			'$2,595',
			'$2,695',
			'$1,995 + Collar',
			'$1,995 +Collar',
			'$1,995',
			'$1,895',
			'$1,295 + Collar',
			'$1,295 +Collar',
			'$1,295',
		),
		array(
			'$2,825',
			'$2,825',
			'$2,825',
			'$2,825',
			'$2,225',
			'$2,225',
			'$2,225',
			'$2,225',
			'$1,375',
			'$1,375',
			'$1,375',
		),
		$html
	);

	return is_string( $html ) ? $html : '';
}

/**
 * Colorado (/denver) & Hill Country (/austin?location=hillcountry) fixes (Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Subpath.
 * @return string
 */
function dte_location_apply_colorado_hill_country_fixes( $html, $location, $rest = '' ) {
	unset( $rest );
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}

	$slug     = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	$loc_q    = isset( $_GET['location'] ) ? sanitize_title( wp_unslash( (string) $_GET['location'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$is_co    = ( $slug === 'denver' || $slug === 'colorado' );
	$is_hc    = ( in_array( $slug, array( 'hillcountry', 'hill-country' ), true ) || in_array( $loc_q, array( 'hillcountry', 'hill-country' ), true ) );
	if ( ! $is_co && ! $is_hc ) {
		return $html;
	}

	// Both CO & HC: Silver package has NO Equipment Included, and Commands are ONLY Come/Here, Sit, Down.
	if ( function_exists( 'dte_html_div_span' ) ) {
		$offset = 0;
		$guard  = 0;
		while ( $guard < 6 && preg_match( '#<h3\b[^>]*class="[^"]*package-name[^"]*"[^>]*>\s*Silver\s*</h3>#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			++$guard;
			$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div id="package-card-' );
			if ( false === $card_open ) {
				$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div class="wi-package-card' );
			}
			$span = false !== $card_open ? dte_html_div_span( $html, $card_open ) : null;
			if ( ! is_array( $span ) ) {
				$offset = (int) $m[0][1] + strlen( $m[0][0] );
				continue;
			}
			$card = substr( $html, $span[0], $span[1] + 6 - $span[0] );

			// Remove Equipment Included group on Silver card.
			$eq_pos = stripos( $card, 'Equipment Included' );
			if ( false !== $eq_pos ) {
				$eq_open = strrpos( substr( $card, 0, $eq_pos ), '<div class="line-item-group' );
				$eq_span = false !== $eq_open ? dte_html_div_span( $card, $eq_open ) : null;
				if ( is_array( $eq_span ) ) {
					$card = substr( $card, 0, $eq_open ) . substr( $card, $eq_span[1] + 6 );
				}
			}

			// Remove Heel, Place, Plus more! from Silver Commands.
			$card = preg_replace(
				'#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*></i>\s*(?:Heel|Place|Plus more!)\s*</div>\s*</div>#i',
				'',
				$card
			);
			$card   = is_string( $card ) ? $card : substr( $html, $span[0], $span[1] + 6 - $span[0] );
			$html   = substr( $html, 0, $span[0] ) . $card . substr( $html, $span[1] + 6 );
			$offset = $span[0] + strlen( $card );
		}
	}

	if ( $is_hc ) {
		// Hill Country does not have a facility: remove In-Facility tabs/panes, nav links, and facility address.
		if ( function_exists( 'dte_location_remove_pricing_toggle' ) ) {
			$html = dte_location_remove_pricing_toggle( $html, 'In-Facility' );
		}
		if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
			$html = dte_location_remove_nav_items_labeled( $html, 'In-Facility' );
		}
		$html = str_ireplace(
			array(
				'5001 Farm to Market 165, Dripping Springs, TX 78620',
				'5001 Farm to Market 165, Dripping Springs TX 78620',
				'5001 Farm to Market 165',
			),
			'',
			$html
		);
		// Wire Hill Country Meet the Team link if it is still javascript:void(0).
		$html = preg_replace(
			'#(<a\b[^>]*\bhref=(["\']))javascript:void\(0\)\2([^>]*>\s*(?:<[^>]+>\s*)*Meet (?:the )?(?:Team|Trainers)\b)#i',
			'$1/austin/about/meet-trainers?location=hillcountry$2$3',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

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
			'techniques for to stop',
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
			'techniques to stop',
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
 * True for Oklahoma City or Tulsa markets (David Foster Dec 2026 audits).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_oklahoma_market( $location ) {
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
	if ( function_exists( 'dte_request_path' ) ) {
		$req = trim( (string) dte_request_path(), '/' );
		$hits[] = sanitize_title( strtok( $req, '/' ) );
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, array( 'oklahoma-city', 'oklahomacity', 'okc', 'tulsa', 'oklahoma' ), true ) ) {
			return true;
		}
	}
	if ( ! empty( $location['name'] ) ) {
		$n = (string) $location['name'];
		if ( false !== stripos( $n, 'oklahoma city' ) || false !== stripos( $n, 'tulsa' ) ) {
			return true;
		}
	}
	if ( ! empty( $location['city'] ) ) {
		$c = (string) $location['city'];
		if ( false !== stripos( $c, 'oklahoma city' ) || false !== stripos( $c, 'tulsa' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Oklahoma City slug (not Tulsa).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_oklahoma_city_market( $location ) {
	if ( ! dte_location_is_oklahoma_market( $location ) ) {
		return false;
	}
	$hits = array();
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	if ( function_exists( 'dte_location_slug' ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( function_exists( 'dte_request_path' ) ) {
		$hits[] = sanitize_title( strtok( trim( (string) dte_request_path(), '/' ), '/' ) );
	}
	foreach ( $hits as $hit ) {
		$hit = strtolower( trim( (string) $hit, '/' ) );
		if ( in_array( $hit, array( 'oklahoma-city', 'oklahomacity', 'okc' ), true ) ) {
			return true;
		}
		if ( $hit === 'tulsa' || $hit === 'oklahoma' ) {
			return false;
		}
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'tulsa' ) ) {
		return false;
	}
	if ( ! empty( $location['city'] ) && false !== stripos( (string) $location['city'], 'tulsa' ) ) {
		return false;
	}

	return true;
}

/**
 * Oklahoma City + Tulsa website audit fixes (David Foster Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_oklahoma_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_oklahoma_market( $location ) ) {
		return $html;
	}

	$rest = trim( (string) $rest, '/' );
	$slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( $slug === '' && function_exists( 'dte_location_slug' ) ) {
		$slug = sanitize_title( (string) dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) );
	}
	if ( $slug === '' || $slug === 'oklahoma' ) {
		$slug = dte_location_is_oklahoma_city_market( $location ) ? 'oklahoma-city' : 'tulsa';
	}
	$is_okc   = dte_location_is_oklahoma_city_market( $location ) || $slug === 'oklahoma-city' || $slug === 'okc';
	$is_tulsa = ! $is_okc;

	// Call [Number]Us mash — keep a visible space before mobile "Us".
	$html = preg_replace(
		'#(<span\b[^>]*\bd-inline\b[^>]*\bd-xl-none\b[^>]*>)\s*Us(\s*</span>)#i',
		'$1 Us$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Shared grammar / typo cleanup (both OK sites + package shells).
	$html = str_ireplace(
		array(
			'recieving',
			'recieiving',
			'along side',
			'Teaching your dog this commands can help',
			'Teaching your dog this commands',
			'with receiving expert training',
			'A proud, obedient dog with receiving expert training',
			'Service Dog; Foundation development',
			'howDog Training Elite',
			'or using the Chat with Us feature on the Website',
			'aid in with their',
			'We offer in Home & Facility Training Options',
			'We offer in Home &amp; Facility Training Options',
		),
		array(
			'receiving',
			'receiving',
			'alongside',
			'Teaching your dog this command can help',
			'Teaching your dog this command',
			'receiving expert training',
			'A proud, obedient dog receiving expert training',
			'Service Dog: Foundation development',
			'how Dog Training Elite',
			'or submitting a request form on the Website',
			'aid with their',
			'We offer in-home and facility training options.',
			'We offer in-home and facility training options.',
		),
		$html
	);

	$html = preg_replace(
		'#Elite,\s*Award-[Ww]inning(?!\s+Dog\s+Training)#i',
		'Elite, Award-Winning Dog Training',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Privacy: stray comma + "/" link text; SMS Help → local contact.
	$html = str_ireplace(
		'Dog Training Elite Oklahoma, does not currently meet',
		'Dog Training Elite Oklahoma does not currently meet',
		$html
	);
	$html = preg_replace(
		'#(website available at:\s*)<a\b([^>]*)>\s*/\s*</a>#i',
		'$1<a$2>' . esc_html( 'https://www.dogtrainingelite.com/' . $slug ) . '</a>',
		$html,
		1
	);
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace(
		'#href=(["\'])(?:https?://(?:www\.)?dogtrainingelite\.com)?/contact(?:/)?\1#i',
		'href="/' . $slug . '/contact"',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Hide pricing packages block on legal/sitemap pages for OK markets.
	if ( in_array( $rest, array( 'privacy-policy', 'sitemap', 'accessibility' ), true ) && false === stripos( $html, 'dte-ok-hide-legal-packages' ) ) {
		$hide_css = '<style id="dte-ok-hide-legal-packages">html.dte-studio-picked .dte-pricing-packages,html.dte-studio-picked section.package-group,.dte-pricing-packages,section.package-group{display:none!important;visibility:hidden!important}</style>';
		$head_end = stripos( $html, '</head>' );
		if ( false !== $head_end ) {
			$html = substr( $html, 0, $head_end ) . $hide_css . substr( $html, $head_end );
		}
	}

	// Breadcrumb raw path → Home.
	$html = preg_replace(
		'#(<li[^>]*breadcrumb-item[^>]*>\s*<a\b[^>]*>)\s*/(?:oklahoma-city|tulsa)\s*(</a>)#i',
		'$1Home$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace(
		'#(<a\b[^>]*breadcrumb[^>]*>)\s*/(?:oklahoma-city|tulsa)\s*(</a>)#i',
		'$1Home$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Training Programs intro: "dog training in {City}" should not go to Meet the Team.
	$html = preg_replace(
		'#(href=(["\'])/' . preg_quote( $slug, '#' ) . ')/about/meet-trainers(\2)([^>]*>\s*dog training in [^<]+</a>)#i',
		'$1/training$3$4',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Blog consistency: local /{slug}/blog → national blog (menus + sitemap).
	$html = preg_replace(
		'#href=(["\'])/' . preg_quote( $slug, '#' ) . '/blog(?:/)?(?:\?[^"\']*)?\1#i',
		'href="/blog"',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// Sitemap "Leave a Review!" → leave-a-review form.
	$html = preg_replace(
		'#href=(["\'])/' . preg_quote( $slug, '#' ) . '/(?:about/)?reviews(?:/)?\1([^>]*>\s*Leave a Review!?\s*<)#i',
		'href="/' . $slug . '/about/reviews/leave-a-review"$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// City deep-links that only redirect to the list → point at the list directly.
	$html = preg_replace(
		'#href=(["\'])/' . preg_quote( $slug, '#' ) . '/cities-we-serve/[^"\']+\1#i',
		'href="/' . $slug . '/cities-we-serve"',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	if ( $is_okc ) {
		// OKC is in-home only — drop facility nav chrome + facility-training deep links.
		foreach ( array( 'Visit Us In Our Facility', 'Visit Our Facility', 'In-Facility Training', 'Facility Training' ) as $label ) {
			if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
				$html = dte_location_remove_nav_items_labeled( $html, $label );
			}
		}
		$html = preg_replace(
			'#href=(["\'])/oklahoma-city/facility-training(?:/)?(?:\?[^"\']*)?\1#i',
			'href="/oklahoma-city/training"',
			$html
		);
		$html = is_string( $html ) ? $html : '';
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

		// Classes: balanced method (not "Positive Reinforcement Only" vs e-collar packages).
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
			$html = str_ireplace(
				'At Dog Training Elite, we use positive reinforcement because it&rsquo;s the most effective and humane way to train dogs. Rewarding good behavior helps dogs understand what is expected, resulting in faster and more consistent progress.',
				'At Dog Training Elite, we use a balanced approach: positive reinforcement is the foundation, and we pair it with clear structure and additional communication tools when needed. Rewarding good behavior helps dogs understand what is expected, resulting in faster and more consistent progress.',
				$html
			);
			$html = str_ireplace(
				'Punishment-based training, on the other hand, can lead to fear, anxiety, and even aggression.',
				'Harsh, punishment-only approaches can lead to fear, anxiety, and even aggression — which is why we stay reward-forward and structured.',
				$html
			);

			// "Schooling Your Pup" card → obedience (not contact / "school" facility implication).
			$html = preg_replace(
				'#href=(["\'])/oklahoma-city/contact\1(\s+title=(["\'])Dog Training Elite Oklahoma Dog Training School\3)#i',
				'href="/oklahoma-city/training/obedience"$2',
				$html
			);
			$html = is_string( $html ) ? $html : '';
			// Learn More under that card often points at contact — prefer obedience when near "Schooling".
			if ( false !== stripos( $html, 'Schooling Your Pup' ) ) {
				$html = preg_replace(
					'#(Schooling Your Pup[\s\S]{0,1200}?href=(["\']))/oklahoma-city/contact(\2)#i',
					'$1/oklahoma-city/training/obedience$3',
					$html,
					1
				);
				$html = is_string( $html ) ? $html : '';
			}
			$html = str_ireplace(
				array(
					'Schooling Your Pup in Obedience',
					'dog training school in Oklahoma City, OK',
					'Dog Training Elite Oklahoma Dog Training School',
				),
				array(
					'Obedience Training for Your Pup',
					'obedience training in Oklahoma City, OK',
					'Dog Training Elite Oklahoma Obedience Training',
				),
				$html
			);
		}
	}

	if ( $is_tulsa ) {
		// Directions: prefer street address over ambiguous business name (before DBA rename).
		$tulsa_addr = '6839 E 40th St, Tulsa, OK 74145';
		if ( function_exists( 'dte_location_public_listing_line' ) ) {
			$line = trim( (string) dte_location_public_listing_line( $location ) );
			if ( $line !== '' ) {
				$tulsa_addr = $line;
			}
		} elseif ( ! empty( $location['address'] ) ) {
			$tulsa_addr = trim( (string) $location['address'] );
		}
		$html = preg_replace(
			'#data-google-directions-link="Dog Training Elite(?: Oklahoma| Tulsa)?"#i',
			'data-google-directions-link="' . esc_attr( $tulsa_addr ) . '"',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = str_ireplace(
			array(
				'destination=Dog%20Training%20Elite%20Oklahoma',
				'destination=Dog Training Elite Oklahoma',
				'destination=Dog%20Training%20Elite%20Tulsa',
			),
			'destination=' . rawurlencode( $tulsa_addr ),
			$html
		);

		// Brand: Tulsa should not share the OKC "Dog Training Elite Oklahoma" DBA in chrome.
		$html = str_ireplace(
			array(
				'Dog Training Elite Oklahoma',
				'Dog Training Elite in Oklahoma',
			),
			array(
				'Dog Training Elite Tulsa',
				'Dog Training Elite in Tulsa',
			),
			$html
		);

		// Facility package goals must not reuse in-home "comfort of your own space" copy.
		if ( function_exists( 'dte_location_fix_facility_package_goals' ) ) {
			$html = dte_location_fix_facility_package_goals( $html );
		}
		$search_from = 0;
		while ( false !== ( $pane_pos = stripos( $html, '-facility-pane"', $search_from ) ) ) {
			$next_pane = stripos( $html, 'id="package-toggle-', $pane_pos + 16 );
			$next_sec  = stripos( $html, '</section>', $pane_pos + 16 );
			$pane_end  = strlen( $html );
			if ( false !== $next_pane && $next_pane < $pane_end ) {
				$pane_end = $next_pane;
			}
			if ( false !== $next_sec && $next_sec < $pane_end ) {
				$pane_end = $next_sec;
			}
			$pane = substr( $html, $pane_pos, $pane_end - $pane_pos );
			$pane = str_ireplace(
				array(
					'Training in the comfort of your own space',
					'Manners, safety and boundaries taught on location where behavior issues may arise',
				),
				array(
					'Training in our professional facility',
					'Manners, safety and boundaries practiced in a structured facility setting',
				),
				$pane
			);
			$html        = substr( $html, 0, $pane_pos ) . $pane . substr( $html, $pane_end );
			$search_from = $pane_pos + strlen( $pane );
		}

		// Facility page: plural "facilities" → singular in body copy (avoid corrupting <title>).
		if ( $rest === 'facility-training' ) {
			$body_start = stripos( $html, '</head>' );
			if ( false !== $body_start ) {
				$head_part = substr( $html, 0, $body_start );
				$body_part = substr( $html, $body_start );
				$body_part = preg_replace(
					'#Dog training facilities in Tulsa,\s*OK#i',
					'Dog Training Elite Tulsa\'s facility',
					$body_part
				);
				$body_part = is_string( $body_part ) ? $body_part : '';
				$body_part = str_ireplace(
					array(
						'top dog training facilities',
						'state-of-the-art facilities',
					),
					array(
						'top dog training facility',
						'state-of-the-art facility',
					),
					$body_part
				);
				$html = $head_part . $body_part;
			}
		}

		// Home / cities: mention facility alongside in-home when copy is in-home-only.
		if ( $rest === '' || $rest === 'cities-we-serve' ) {
			$html = str_ireplace(
				'We offer in-home dog training',
				'We offer in-home and facility dog training',
				$html
			);
			$html = str_ireplace(
				'offers in-home and group training classes',
				'offers in-home, facility, and group training classes',
				$html
			);
		}
	}

	// Normalize inconsistent OKC / Tulsa inner-page <title> patterns (bounded to <head>).
	$city_label = $is_okc ? 'Oklahoma City, OK' : 'Tulsa, OK';
	$head_end   = stripos( $html, '</head>' );
	if ( false !== $head_end ) {
		$head_html = substr( $html, 0, $head_end );
		$head_html = preg_replace(
			'#<title>([^<]{1,120})\.\s*(?:DTE|Dog Training Elite)(?:\s+in\s+' . preg_quote( $city_label, '#' ) . ')?\s*</title>#i',
			'<title>$1 | Dog Training Elite ' . $city_label . '</title>',
			$head_html,
			1
		);
		$head_html = str_ireplace(
			array(
				'<title>Elite Dog Training Facilities in Tulsa, OK | Dog Training Elite Tulsa, OK</title>',
				'<title>Elite Dog Training Facilities in Tulsa, OK</title>',
				'<title>Elite Dog Training Classes in Oklahoma City, OK | Dog Training Elite Oklahoma City, OK</title>',
				'<title>Contact Dog Training Elite in ' . $city_label . '</title>',
			),
			array(
				'<title>Facility Training | Dog Training Elite Tulsa, OK</title>',
				'<title>Facility Training | Dog Training Elite Tulsa, OK</title>',
				'<title>Elite Dog Training Classes | Dog Training Elite Oklahoma City, OK</title>',
				'<title>Contact | Dog Training Elite ' . $city_label . '</title>',
			),
			is_string( $head_html ) ? $head_html : ''
		);
		$html = $head_html . substr( $html, $head_end );
	}

	// 1) Tulsa: add Medical Alert Service Dog card if missing.
	if ( $is_tulsa
		&& false === stripos( $html, 'Medical Alert Service Dog' )
		&& false !== strpos( $html, 'id="package-card-in-home-536"' )
		&& function_exists( 'dte_location_gc_package_card_html' )
		&& function_exists( 'dte_html_div_span' )
	) {
		$pos      = strpos( $html, 'id="package-card-in-home-536"' );
		$col_open = false !== $pos ? strrpos( substr( $html, 0, $pos ), '<div class="col-lg-6' ) : false;
		$span     = false !== $col_open ? dte_html_div_span( $html, $col_open ) : null;
		if ( is_array( $span ) ) {
			$insert_at = $span[1] + strlen( '</div>' );
			$card_html = dte_location_gc_package_card_html(
				'package-card-in-home-tulsa-medical-alert',
				'Medical Alert Service Dog',
				'Customized in-home medical alert service dog training tailored to your specific health and safety needs.',
				'Call for Pricing'
			);
			$html      = substr( $html, 0, $insert_at ) . $card_html . substr( $html, $insert_at );
		}
	}

	// 2) Both Tulsa & OKC: remove Puppy Package asterisk disclaimer.
	$html = preg_replace(
		'#<div\b[^>]*class="[^"]*price-disclaimer[^"]*"[^>]*>\s*\*Only available when purchased with a general training package\.\s*</div>#is',
		'',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// 3 & 6) David & Kristin bios (both Tulsa & OKC).
	$html = str_ireplace(
		array( 'For the past 19 years, David has worked', 'have been married 24 years to David' ),
		array( 'For the past 25 years, David has worked', 'have been married 29 years to David' ),
		$html
	);
	$html = preg_replace(
		'#They have 3 children who are all currently in college[^<.]*\.#i',
		'They have 3 adult children and 1 new granddaughter.',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// 4) Fix numeric Fancybox bio IDs (#24_224 etc.) and un-group data-fancybox="team" so clicking a trainer opens only their bio.
	if ( false !== stripos( $html, 'wi-team-cards-bio' ) ) {
		$html = preg_replace(
			'#data-src="\#(24_\d+)"#i',
			'data-src="#dte-bio-$1"',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'#\bdata-fancybox="team"#i',
			'data-fancybox',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'#(<div\b[^>]*class="[^"]*\bwi-team-cards-bio\b[^"]*"[^>]*\bid=")(24_\d+)(")#i',
			'$1dte-bio-$2$3',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 5) Add Rebecca to Tulsa Team only (/tulsa/about/meet-trainers).
	if ( $is_tulsa
		&& ( $rest === 'about/meet-trainers' || $rest === 'meet-trainers' )
		&& false !== stripos( $html, 'wi-team-cards-bio' )
		&& false === stripos( $html, 'dte-bio-tulsa-rebecca' )
	) {
		$rebecca_img  = esc_url( trailingslashit( get_stylesheet_directory_uri() ) . 'assets/tulsa-team/rebecca.jpg' );
		$rebecca_bio  = 'Rebecca has a degree in biology with a passion for animal behavior and psychology. She has always had dogs in her life, owning them, doing pet-sitting instead of babysitting, and now working as a boarding kennel manager alongside being able to follow her lifelong dream of being a dog trainer. When not at work, she loves to curl up with a blanket, a book, and a dog on her lap for a cozy evening. She believes that dogs are wonderful members of the family, and that good training is the key to peace of mind with your dog, both at home and out in the world.';
		$rebecca_card = '<div class="col-lg-4 col-xl-3 col-md-6 col-12"><div class="item"><div class="img"><img alt="Rebecca - Trainer" src="' . $rebecca_img . '" style="object-position:top" /></div><div class="box"><div class="details"><div class="h6 text-primary mb-1"> Rebecca </div><div class="h6 sub text-quaternary title"> Trainer </div></div><div class="bio-btn"><button class="btn btn-primary" data-fancybox="team-tulsa-rebecca" data-src="#dte-bio-tulsa-rebecca">Read Bio</button></div></div></div></div>';
		$rebecca_modal = '<div class="wi-team-cards-bio container" data-move-to-body id="dte-bio-tulsa-rebecca" style="display:none"><div class="row"><div class="col-lg-4 mb-lg-0 mb-10"><div class="img"><img style="object-position:top" alt="Rebecca - Trainer" src="' . $rebecca_img . '" /></div></div><div class="col-lg-8"><div class="h5 text-primary mb-1 text-lg-start text-center"> Rebecca </div><div class="h5 sub text-primary mb-5 text-lg-start text-center">Trainer | Dog Training Elite Tulsa</div><div class="content"><p>' . esc_html( $rebecca_bio ) . '</p></div></div></div><a class="btn btn-primary" data-fancybox-close href="javascript:;">Close</a></div>';

		// Insert card right before the closing </div> of the team row (just before the first .wi-team-cards-bio).
		$first_bio = stripos( $html, '<div class="wi-team-cards-bio' );
		if ( false !== $first_bio ) {
			$row_close = strrpos( substr( $html, 0, $first_bio ), '</div>' );
			if ( false !== $row_close ) {
				$html = substr( $html, 0, $row_close ) . $rebecca_card . substr( $html, $row_close );
			}
		}
		// Append Rebecca modal right after the last .wi-team-cards-bio.
		$last_bio = strripos( $html, '<div class="wi-team-cards-bio' );
		if ( false !== $last_bio && function_exists( 'dte_html_div_span' ) ) {
			$bspan = dte_html_div_span( $html, $last_bio );
			if ( is_array( $bspan ) ) {
				$after_last = $bspan[1] + 6;
				$html       = substr( $html, 0, $after_last ) . $rebecca_modal . substr( $html, $after_last );
			}
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * True for Greenville / Upstate SC market (Jared Smearman Dec 2026 ticket).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_greenville_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	$candidates = array();
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$candidates[] = dte_location_public_slug( $location );
	}
	if ( function_exists( 'dte_location_slug' ) && ! empty( $location['path'] ) ) {
		$candidates[] = dte_location_slug( $location['path'] );
	}
	if ( ! empty( $location['slug'] ) ) {
		$candidates[] = $location['slug'];
	}
	foreach ( $candidates as $cand ) {
		$hit = sanitize_title( (string) $cand );
		if ( in_array( $hit, array( 'greenville', 'upstate-sc', 'upstatesc' ), true ) ) {
			return true;
		}
	}
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'upstate sc' ) ) {
		return true;
	}
	if ( ! empty( $location['city'] ) && false !== stripos( (string) $location['city'], 'greenville' ) ) {
		return true;
	}
	return false;
}

/**
 * Greenville / Upstate SC fixes: packages/prices, In-Home vs In-Facility tabs,
 * doubled "Upstate SC, SC", accessibility email, River Rd #109 address,
 * /greenville/blog menu link, and single-H1 heading structure.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_greenville_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_greenville_market( $location ) ) {
		return $html;
	}

	$rest = trim( (string) $rest, '/' );

	// 0) Remove Wisetack top financing bar & footer Payment Options link (Upstate SC / Greenville).
	if ( false !== stripos( $html, 'wisetack.us' ) || false !== stripos( $html, 'Pay over time with monthly financing' ) ) {
		if ( function_exists( 'dte_html_div_span' ) ) {
			$tb_pos = 0;
			$guard  = 0;
			while ( $guard < 6 && preg_match( '#<div\b[^>]*\bwi-top-bar\b[^>]*>#i', $html, $tb_m, PREG_OFFSET_CAPTURE, $tb_pos ) ) {
				++$guard;
				$start = (int) $tb_m[0][1];
				$span  = dte_html_div_span( $html, $start );
				if ( ! is_array( $span ) ) {
					$tb_pos = $start + 4;
					continue;
				}
				$end   = $span[1] + 6;
				$block = substr( $html, $start, $end - $start );
				if ( false !== stripos( $block, 'wisetack.us' ) || false !== stripos( $block, 'monthly financing' ) ) {
					$html   = substr( $html, 0, $start ) . substr( $html, $end );
					$tb_pos = $start;
				} else {
					$tb_pos = $end;
				}
			}
		}
		$html = preg_replace(
			'#<li\b[^>]*>\s*<a\b[^>]*\bhref=(["\'])https?://(?:www\.)?wisetack\.us[^"\']*\1[^>]*>[^<]*</a>\s*</li>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 1) Doubled state: "Upstate SC, SC" -> "Upstate SC".
	$html = str_ireplace(
		array( 'Upstate SC, SC', 'Upstate SC,SC' ),
		'Upstate SC',
		$html
	);

	// 2) Address: "Ste 108 & 109" -> "#109".
	$html = str_ireplace(
		array(
			'2514 River Rd Ste 108 & 109, Piedmont, SC 29673',
			'2514 River Rd Ste 108 &amp; 109, Piedmont, SC 29673',
			'Ste 108 & 109',
			'Ste 108 &amp; 109',
		),
		array(
			'2514 River Rd #109, Piedmont, SC 29673',
			'2514 River Rd #109, Piedmont, SC 29673',
			'#109',
			'#109',
		),
		$html
	);

	// 3) Accessibility email: fill blank email slot.
	if ( $rest === 'accessibility' && false === stripos( $html, 'upstatesc@dogtrainingelite.com' ) ) {
		$html = preg_replace(
			'#(email our team at)\s+(with the words)#i',
			'$1 <a href="mailto:upstatesc@dogtrainingelite.com">upstatesc@dogtrainingelite.com</a> $2',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 4) Menu / footer Blog link -> /greenville/blog.
	$html = str_ireplace(
		array(
			'href="/blog"',
			"href='/blog'",
			'href="/blog/"',
			'href="https://www.dogtrainingelite.com/blog"',
			'href="https://www.dogtrainingelite.com/blog/"',
			'href="https://dogtrainingelite.com/blog"',
			'href="https://dogtrainingelite.com/blog/"',
		),
		'href="/greenville/blog"',
		$html
	);

	// 5) Page H1 headings: Training (0 -> 1), Pricing (2 -> 1), Group Classes (2 -> 1).
	if ( $rest === 'training' && false === stripos( $html, '<h1' ) ) {
		$html = preg_replace(
			'#<h2(\b[^>]*\bheading\b[^>]*)>\s*(Dog Training Elite Upstate SC)\s*</h2>#i',
			'<h1$1>$2</h1>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	} elseif ( $rest === 'pricing' ) {
		$html = preg_replace(
			'#<h1(\b[^>]*\bsubheading\b[^>]*)>\s*(Professional Dog Training in Greenville, SC)\s*</h1>#i',
			'<h2$1>$2</h2>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	} elseif ( $rest === 'training/group-classes' || $rest === 'classes' ) {
		$html = preg_replace(
			'#<h1(\b[^>]*\bheading\b[^>]*)>\s*(Are Dog Training Group Classes Necessary\?)\s*</h1>#i',
			'<h2$1>$2</h2>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 5b) Restore Group Class schedule/signup cards on /greenville/training/group-classes (from Vercel backup).
	if ( $rest === 'training/group-classes' && false === stripos( $html, 'id="dte-greenville-group-classes"' ) && false === stripos( $html, 'app.acuityscheduling.com/schedule/517169a3' ) ) {
		$gv_cards = array(
			array(
				'name'   => 'Group Class',
				'time'   => 'Thursdays @ 6:00pm',
				'desc'   => 'Group class for clients who have completed their one on one sessions or camp!',
				'loc'    => 'Dog Training Elite Upstate SC',
				'addr'   => '2514 River Road <br> Suite 109<br> Piedmont, SC, 29673',
				'dir'    => 'https://www.google.com/maps/search/?api=1&query=2514+River+Rd+Suite+109+Piedmont+SC+29673',
				'note'   => 'Please park in our parking lot.',
				'signup' => 'https://app.acuityscheduling.com/schedule/517169a3/?appointmentTypeIds%5B%5D=93188632',
				'map'    => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d418746.87303649524!2d-82.39861224999999!3d34.920000050000006!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xa5d1d875aba1a4a7%3A0xd4e285d271d2d25!2sDog%20Training%20Elite%20Upstate%20SC!5e0!3m2!1sen!2sus!4v1728583977341!5m2!1sen!2sus',
			),
			array(
				'name'   => 'Group Class',
				'time'   => 'Saturdays @ 9:00am',
				'desc'   => 'For clients who have completed camp or their one on one sessions!',
				'loc'    => 'Conestee Park',
				'addr'   => '840 Mauldin Rd <br> Greenville, SC, 29607',
				'dir'    => 'https://www.google.com/maps/search/?api=1&query=840+Mauldin+Rd+Greenville+SC+29607',
				'note'   => 'Note: for our Saturday classes we are now meeting near the gardens by the baseball fields in the lower parking lot at Conestee Park.',
				'signup' => 'https://app.acuityscheduling.com/schedule/517169a3/?appointmentTypeIds%5B%5D=93188489',
				'map'    => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3277.061334358179!2d-82.35162076322936!3d34.779231210202056!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x885825004390c065%3A0xe433db3be673f803!2sConestee%20Nature%20Playscape!5e0!3m2!1sen!2sus!4v1782243363112!5m2!1sen!2sus',
			),
			array(
				'name'   => 'Therapy &amp; Service Dog Group Class',
				'time'   => 'Saturdays @ 10:30am',
				'desc'   => 'This group class is for clients with therapy or service dogs. If there and no available spots left at 9A, you may also sign up!',
				'loc'    => 'Conestee Park',
				'addr'   => '840 Mauldin Road <br> Greenville, SC, 29607',
				'dir'    => 'https://www.google.com/maps/search/?api=1&query=840+Mauldin+Rd+Greenville+SC+29607',
				'note'   => 'Note: for our Saturday classes we are now meeting near the gardens by the baseball fields in the lower parking lot at Conestee Park.',
				'signup' => 'https://app.acuityscheduling.com/schedule/517169a3/?appointmentTypeIds%5B%5D=94273340',
				'map'    => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3277.061334358179!2d-82.35162076322936!3d34.779231210202056!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x885825004390c065%3A0xe433db3be673f803!2sConestee%20Nature%20Playscape!5e0!3m2!1sen!2sus!4v1782243363112!5m2!1sen!2sus',
			),
			array(
				'name'   => 'Group Class',
				'time'   => 'Fridays @ 1:00PM',
				'desc'   => '',
				'loc'    => 'Dog Training Elite Upstate SC',
				'addr'   => '2514 River Road <br> Suite 109 <br> Piedmont, SC, 29673',
				'dir'    => 'https://www.google.com/maps/search/?api=1&query=2514+River+Rd+Suite+109+Piedmont+SC+29673',
				'note'   => 'Please park in our parking lot',
				'signup' => 'https://app.acuityscheduling.com/schedule/517169a3/?appointmentTypeIds%5B%5D=94258878',
				'map'    => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d1678159.107496394!2d-82.474744!3d34.764295!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xa5d1d875aba1a4a7%3A0xd4e285d271d2d25!2sDog%20Training%20Elite%20Upstate%20SC!5e0!3m2!1sen!2sus!4v1782410464675!5m2!1sen!2sus',
			),
		);
		$gv_block = '<div class="container wi-group-classes-cards-1 stacked" id="dte-greenville-group-classes"><div class="row">';
		foreach ( $gv_cards as $c ) {
			$gv_block .= '<div class="col-lg-6"><div class="well item box-shadow" style="--background-color:var(--light);--border-color:0">'
				. '<div class="big-map"><iframe referrerpolicy="no-referrer-when-downgrade" style="border:0" allow="autoplay; encrypted-media; gyroscope;" loading="lazy" src="' . esc_url( $c['map'] ) . '"></iframe></div>'
				. '<div class="details"><h2 class="h5 name">' . $c['name'] . '</h2><h3 class="h4 sub date-time">' . esc_html( $c['time'] ) . '</h3>'
				. '<div class="description">' . esc_html( $c['desc'] ) . '</div></div>'
				. '<hr class="color-quinary separator center-" style="--color:quinary;--height:.0625rem;--margin:1.25rem">'
				. '<div class="location-details"><div class="location"><h4 class="h6 location-name">' . esc_html( $c['loc'] ) . '</h4>'
				. '<p class="address">' . $c['addr'] . '</p>'
				. '<a class="directions-link" href="' . esc_url( $c['dir'] ) . '" target="_blank" rel="nofollow">Directions <i class="fa-regular fa-chevron-right" aria-hidden="true"></i></a></div>'
				. '<div class="additional-details">' . esc_html( $c['note'] ) . '</div></div>'
				. '<div class="button"><a class="sign-up btn btn-primary w-100" href="' . esc_url( $c['signup'] ) . '" target="_blank" rel="noopener">Sign Up</a></div>'
				. '</div></div>';
		}
		$gv_block .= '</div></div>';
		$anchor_pos = stripos( $html, 'GROUP CLASS INFORMATION' );
		if ( false !== $anchor_pos ) {
			$sec_end = stripos( $html, '</section>', $anchor_pos );
			if ( false !== $sec_end ) {
				$html = substr( $html, 0, $sec_end ) . $gv_block . substr( $html, $sec_end );
			}
		}
	}

	// 6) Packages & prices + In-Home vs In-Facility tabs (bounded pane/card edits).
	$specs = array(
		'Platinum' => array(
			'price' => '$3,999',
			'sub'   => ' ',
			'desc'  => 'Seven one-on-ones, with a group class invite after the fifth appointment (the one at a dog-friendly public location). Includes six months of group class.',
		),
		'Gold'     => array(
			'price' => '$2,899',
			'sub'   => 'Hybrid (In-Home &amp; In-Facility)',
			'desc'  => 'Five one-on-ones (two at home, two at our facility, one at a dog-friendly public location), with six months of group class.',
		),
		'Silver'   => array(
			'price' => '$2,199',
			'sub'   => ' ',
			'desc'  => 'Four one-on-ones at our facility, with three months of group class.',
		),
	);

	// Capture home-pane's full .wi-package-cards-alt wrapper (or <div class="row"> on /pricing) before filtering.
	$home_cards_wrap = '';
	$hp_pos          = stripos( $html, 'id="package-toggle-487-home-pane"' );
	$fp_pos          = stripos( $html, 'id="package-toggle-487-facility-pane"' );
	if ( false !== $hp_pos && false !== $fp_pos && $fp_pos > $hp_pos ) {
		$hp_slice = substr( $html, $hp_pos, $fp_pos - $hp_pos );
		$wrap_rel = stripos( $hp_slice, 'data-hsv2-slides-scroll-desktop' );
		if ( false === $wrap_rel ) {
			$wrap_rel = stripos( $hp_slice, '<div class="row">' );
		}
		if ( false !== $wrap_rel ) {
			$wrap_div = strrpos( substr( $hp_slice, 0, $wrap_rel + 1 ), '<div' );
			if ( false !== $wrap_div && function_exists( 'dte_html_div_span' ) ) {
				$wspan = dte_html_div_span( $hp_slice, $wrap_div );
				if ( is_array( $wspan ) && ( $wspan[1] - $wrap_div ) < 80000 ) {
					$home_cards_wrap = substr( $hp_slice, $wrap_div, ( $wspan[1] + 6 ) - $wrap_div );
				}
			}
		}
	}

	// Ensure Obedience package-category-obedience shows both In-Home and In-Facility tabs on /pricing.
	if ( $rest === 'pricing' ) {
		$html = preg_replace(
			'#(<section\b[^>]*class="[^"]*)\bin-home-1\b([^"]*"[^>]*id="package-category-obedience")#i',
			'$1$2',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	foreach ( array( 'home', 'facility' ) as $tab ) {
		$pane_marker = 'id="package-toggle-487-' . $tab . '-pane"';
		$pane_pos    = stripos( $html, $pane_marker );
		if ( false === $pane_pos ) {
			continue;
		}
		$next_pane = stripos( $html, 'id="package-toggle-487-', $pane_pos + strlen( $pane_marker ) );
		$next_sec  = stripos( $html, '</section>', $pane_pos + strlen( $pane_marker ) );
		$pane_end  = strlen( $html );
		if ( false !== $next_pane && $next_pane < $pane_end ) {
			$pane_end = $next_pane;
		}
		if ( false !== $next_sec && $next_sec < $pane_end ) {
			$pane_end = $next_sec;
		}
		$pane = substr( $html, $pane_pos, $pane_end - $pane_pos );

		// If facility-pane has no cards, clone home-pane's .wi-package-cards-alt wrapper first.
		if ( $tab === 'facility' && false === stripos( $pane, 'id="package-card-' ) && $home_cards_wrap !== '' ) {
			$cloned_wrap = str_ireplace( 'id="package-card-in-home-', 'id="package-card-facility-', $home_cards_wrap );
			$pane        = preg_replace(
				'#(<div class="container">\s*)(</div>)#i',
				'$1' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $cloned_wrap ) . '$2',
				$pane,
				1
			);
			$pane = is_string( $pane ) ? $pane : '';
		}

		$seen_cards = array();
		$scan_from  = 0;
		while ( false !== ( $card_rel = stripos( $pane, 'id="package-card-', $scan_from ) ) ) {
			$div_start = strrpos( substr( $pane, 0, $card_rel ), '<div' );
			if ( false === $div_start ) {
				break;
			}
			$span = function_exists( 'dte_html_div_span' ) ? dte_html_div_span( $pane, $div_start ) : null;
			if ( ! is_array( $span ) || ( $span[1] - $div_start ) > 20000 ) {
				$scan_from = $card_rel + 16;
				continue;
			}
			$card_html = substr( $pane, $div_start, ( $span[1] + 6 ) - $div_start );
			$matched   = '';
			foreach ( array( 'Platinum', 'Gold', 'Silver' ) as $pkg_name ) {
				if ( preg_match( '#<h3[^>]*class="[^"]*package-name[^"]*"[^>]*>\s*' . preg_quote( $pkg_name, '#' ) . '\s*</h3>#i', $card_html ) ) {
					$matched = $pkg_name;
					break;
				}
			}
			if ( $matched === '' ) {
				$scan_from = $span[1] + 6;
				continue;
			}

			// Tab visibility + duplicate card removal:
			// Silver = In-Facility only; Platinum = In-Home only; Gold = both (Hybrid).
			$drop_card = ( $tab === 'home' && $matched === 'Silver' )
				|| ( $tab === 'facility' && $matched === 'Platinum' )
				|| isset( $seen_cards[ $matched ] );

			if ( $drop_card ) {
				$drop_start = $div_start;
				$drop_end   = $span[1] + 6;
				$col_rel    = strrpos( substr( $pane, 0, $div_start ), 'class="col-' );
				if ( false !== $col_rel && ( $div_start - $col_rel ) < 120 ) {
					$col_div = strrpos( substr( $pane, 0, $col_rel ), '<div' );
					if ( false !== $col_div ) {
						$cspan = dte_html_div_span( $pane, $col_div );
						if ( is_array( $cspan ) && ( $cspan[1] - $col_div ) < 22000 ) {
							$drop_start = $col_div;
							$drop_end   = $cspan[1] + 6;
						}
					}
				}
				$pane      = substr( $pane, 0, $drop_start ) . substr( $pane, $drop_end );
				$scan_from = $drop_start;
				continue;
			}

			$seen_cards[ $matched ] = true;
			$spec                   = $specs[ $matched ];
			$price_esc              = str_replace( '$', '\\$', $spec['price'] );
			$card_html              = preg_replace(
				'#(<div class="subheading[^"]*">).*?(</div>)#is',
				'$1 ' . $spec['sub'] . ' $2',
				$card_html,
				1
			);
			$card_html              = preg_replace(
				'#(<p class="package-description">).*?(</p>)#is',
				'$1 ' . $spec['desc'] . ' $2',
				is_string( $card_html ) ? $card_html : '',
				1
			);
			if ( false !== stripos( is_string( $card_html ) ? $card_html : '', 'class="price"' ) ) {
				$card_html = preg_replace(
					'#(<div class="price">).*?(</div>)#is',
					'$1 ' . $price_esc . ' $2',
					is_string( $card_html ) ? $card_html : '',
					1
				);
			} else {
				$card_html = preg_replace(
					'#<a\b[^>]*class="[^"]*call-link[^"]*"[^>]*>\s*Call for Pricing\s*</a>#i',
					'<div class="price"> ' . $price_esc . ' </div>',
					is_string( $card_html ) ? $card_html : '',
					1
				);
			}
			if ( $matched === 'Platinum' ) {
				$card_html = str_ireplace(
					array( '8 one-on-one sessions', '12 group classes' ),
					array( '7 one-on-one sessions', '6 months of group classes' ),
					is_string( $card_html ) ? $card_html : ''
				);
			} elseif ( $matched === 'Gold' ) {
				$card_html = str_ireplace(
					'8 group classes',
					'6 months of group classes',
					is_string( $card_html ) ? $card_html : ''
				);
			} elseif ( $matched === 'Silver' ) {
				if ( function_exists( 'dte_location_green_bay_card_set_group' ) ) {
					$card_html = dte_location_green_bay_card_set_group(
						is_string( $card_html ) ? $card_html : '',
						'Package Includes',
						array( '4 one-on-one sessions', '3 months of group classes' ),
						'col-6',
						'fa-solid fa-sharp fa-check'
					);
				}
				if ( $tab === 'facility' ) {
					$card_html = str_ireplace(
						'Training in the comfort of your own space',
						'Training at our professional facility',
						is_string( $card_html ) ? $card_html : ''
					);
				}
			}
			$card_html = is_string( $card_html ) ? $card_html : '';
			$pane      = substr( $pane, 0, $div_start ) . $card_html . substr( $pane, $span[1] + 6 );
			$scan_from = $div_start + strlen( $card_html );
		}

		$html = substr( $html, 0, $pane_pos ) . $pane . substr( $html, $pane_end );
	}

	return is_string( $html ) ? $html : '';
}

/**
 * True for Las Vegas market (Nick Smith Dec 2026 ticket).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_las_vegas_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	$candidates = array();
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$candidates[] = dte_location_public_slug( $location );
	}
	if ( function_exists( 'dte_location_slug' ) && ! empty( $location['path'] ) ) {
		$candidates[] = dte_location_slug( $location['path'] );
	}
	if ( ! empty( $location['slug'] ) ) {
		$candidates[] = $location['slug'];
	}
	foreach ( $candidates as $cand ) {
		$hit = sanitize_title( (string) $cand );
		if ( in_array( $hit, array( 'las-vegas', 'lasvegas', 'sw-las-vegas', 'southwest-las-vegas' ), true ) ) {
			return true;
		}
	}
	if ( ! empty( $location['city'] ) && false !== stripos( (string) $location['city'], 'las vegas' ) ) {
		return true;
	}
	return false;
}

/**
 * Las Vegas: remove "Place Cot" from Equipment Included on all studio pages.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_apply_las_vegas_fixes( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_las_vegas_market( $location ) ) {
		return $html;
	}
	if ( function_exists( 'dte_location_remove_place_cot_items' ) ) {
		$html = dte_location_remove_place_cot_items( $html );
	}

	// Remove Puppy Plus package card (and empty Puppy Training Packages section if no other puppy cards remain).
	if ( function_exists( 'dte_html_div_span' ) ) {
		$offset = 0;
		$guard  = 0;
		while ( $guard < 6 && preg_match( '#<h3\b[^>]*class="[^"]*package-name[^"]*"[^>]*>\s*Puppy\s+Plus\s*</h3>#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			++$guard;
			$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div id="package-card-' );
			if ( false === $card_open ) {
				$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div class="wi-package-card' );
			}
			$span = false !== $card_open ? dte_html_div_span( $html, $card_open ) : null;
			if ( ! is_array( $span ) ) {
				$offset = (int) $m[0][1] + strlen( $m[0][0] );
				continue;
			}
			$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] + 6 );
		}
	}
	if ( function_exists( 'dte_matching_close' ) && false !== ( $ppos = stripos( $html, 'Puppy Training Packages' ) ) ) {
		$sec_open = strrpos( substr( $html, 0, $ppos ), '<section' );
		$sec_end  = false !== $sec_open ? dte_matching_close( $html, $sec_open, 'section' ) : false;
		if ( false !== $sec_open && false !== $sec_end ) {
			$sec_html = substr( $html, $sec_open, $sec_end - $sec_open );
			if ( ! preg_match( '#<h3\b[^>]*class="[^"]*package-name#i', $sec_html ) ) {
				$html = substr( $html, 0, $sec_open ) . substr( $html, $sec_end );
			}
		}
	}

	// Sync exact /las-vegas/pricing prices onto homepage & other package cards (both "Call for Pricing" and stale prices).
	if ( function_exists( 'dte_html_div_span' ) ) {
		$lv_prices = array(
			'Platinum'                    => '$2,945',
			'Gold'                        => '$2,275',
			'Silver'                      => '$1,445',
			'Psychiatric Service Dog'     => '$4,145',
			'Therapy Dog'                 => '$2,945',
			'Emotional Support Animal'    => '$2,945',
			'Personalized Autism Canine'  => '$5,925',
		);
		foreach ( $lv_prices as $pkg_name => $price_label ) {
			$offset = 0;
			$guard  = 0;
			while ( $guard < 4 && preg_match( '#<h3\b[^>]*class="[^"]*package-name[^"]*"[^>]*>\s*' . preg_quote( $pkg_name, '#' ) . '\s*</h3>#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
				++$guard;
				$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div id="package-card-' );
				if ( false === $card_open ) {
					$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div class="wi-package-card' );
				}
				$span = false !== $card_open ? dte_html_div_span( $html, $card_open ) : null;
				if ( ! is_array( $span ) ) {
					$offset = (int) $m[0][1] + strlen( $m[0][0] );
					continue;
				}
				$card     = substr( $html, $span[0], $span[1] + 6 - $span[0] );
				$new_card = preg_replace_callback(
					'#<div\b[^>]*class="[^"]*\bprice\b[^"]*"[^>]*>.*?</div>|<a\b[^>]*class="[^"]*call-link[^"]*"[^>]*>\s*Call for Pricing\s*</a>#is',
					function () use ( $price_label ) {
						return '<div class="price">' . esc_html( $price_label ) . '</div>';
					},
					$card,
					1
				);
				if ( ! is_string( $new_card ) || $new_card === $card ) {
					$new_card = preg_replace_callback(
						'#\$\d[\d,]*#',
						function () use ( $price_label ) {
							return esc_html( $price_label );
						},
						$card,
						1
					);
				}
				if ( ! is_string( $new_card ) || $new_card === $card ) {
					$new_card = str_ireplace( 'Call for Pricing', esc_html( $price_label ), $card );
				}
				if ( is_string( $new_card ) && $new_card !== $card ) {
					$html   = substr( $html, 0, $span[0] ) . $new_card . substr( $html, $span[1] + 6 );
					$offset = $span[0] + strlen( $new_card );
				} else {
					$offset = $span[1] + 6;
				}
			}
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Greater New Hampshire / Manchester (/manchester): remove German Shepherds & Malinois from Breed Recommendations.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_apply_manchester_fixes( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( ! in_array( $slug, array( 'manchester', 'greater-nh', 'greater-new-hampshire' ), true ) ) {
		return $html;
	}

	if ( false !== stripos( $html, 'German Shepherds:' ) || false !== stripos( $html, 'Malinois:' ) ) {
		$html = preg_replace(
			'#<li\b[^>]*>\s*<strong>\s*(?:German Shepherds|Malinois):.*?</li>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	if ( false !== stripos( $html, 'service-dogs-133' ) && false === stripos( $html, 'dte-nh-vet-img-fix' ) ) {
		$css  = '<style id="dte-nh-vet-img-fix">img[src*="service-dogs-133"],img[nitro-lazy-src*="service-dogs-133"]{object-position:50% 80%!important}</style>';
		$html = false !== stripos( $html, '</head>' )
			? str_ireplace( '</head>', $css . '</head>', $html )
			: $css . $html;
	}

	// Pricing & Service/Therapy package stars, group-class counts, and equipment inclusions.
	if ( false !== stripos( $html, 'wi-package-card-alt' ) && function_exists( 'dte_html_div_span' ) ) {
		if ( false === stripos( $html, 'dte-nh-package-stars-css' ) ) {
			$star_css = '<style id="dte-nh-package-stars-css">.dte-nh-star-platinum{color:#8e99a8!important}.dte-nh-star-silver{color:#b0b8c2!important}</style>';
			$html     = false !== stripos( $html, '</head>' )
				? str_ireplace( '</head>', $star_css . '</head>', $html )
				: $star_css . $html;
		}

		$nh_full_equipment = array( 'E-collar', 'Place cot', 'Leash', 'Biothane buckle collar', 'Prong collar' );
		$out               = '';
		$offset            = 0;
		$guard             = 0;
		while ( $guard < 60 && preg_match( '#<div\b[^>]*class="[^"]*\bwi-package-card-alt\b[^"]*"[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			++$guard;
			$start = (int) $m[0][1];
			$span  = dte_html_div_span( $html, $start );
			if ( ! $span ) {
				break;
			}
			$out   .= substr( $html, $offset, $span[0] - $offset );
			$card   = substr( $html, $span[0], $span[1] - $span[0] );
			$offset = $span[1];

			$pkg_name = '';
			if ( preg_match( '#<h\d\b[^>]*class="[^"]*\bpackage-name\b[^"]*"[^>]*>(.*?)</h\d>#is', $card, $nm ) ) {
				$pkg_name = strtolower( trim( preg_replace( '#\s+#', ' ', wp_strip_all_tags( $nm[1] ) ) ) );
			}

			if ( $pkg_name === 'platinum' ) {
				if ( false !== strpos( $card, 'dte-package-star' ) ) {
					$card = str_replace( 'dte-package-star', 'dte-package-star dte-nh-star-platinum', $card );
				} else {
					$card = preg_replace(
						'#<img\b[^>]*(?:platinum-star\.svg|\balt=["\']Platinum["\'])[^>]*>#i',
						'<i class="fa-solid fa-star dte-package-star dte-nh-star-platinum" aria-hidden="true"></i>',
						$card
					);
					$card = is_string( $card ) ? $card : '';
				}
				$card = str_ireplace( '12 group classes', 'Unlimited group classes', $card );
				if ( function_exists( 'dte_location_green_bay_card_set_group' ) ) {
					$card = dte_location_green_bay_card_set_group( $card, 'Equipment Included', $nh_full_equipment, 'col-6', 'fa-solid fa-sharp fa-check' );
				}
			} elseif ( $pkg_name === 'gold' ) {
				$card = str_ireplace( '8 group classes', '12 group classes', $card );
				if ( function_exists( 'dte_location_green_bay_card_set_group' ) ) {
					$card = dte_location_green_bay_card_set_group( $card, 'Equipment Included', $nh_full_equipment, 'col-6', 'fa-solid fa-sharp fa-check' );
				}
			} elseif ( $pkg_name === 'silver' ) {
				if ( false !== strpos( $card, 'dte-package-star' ) ) {
					$card = str_replace( 'dte-package-star', 'dte-package-star dte-nh-star-silver', $card );
				} else {
					$card = preg_replace(
						'#<img\b[^>]*(?:silver-star\.svg|\balt=["\']Silver["\'])[^>]*>#i',
						'<i class="fa-solid fa-star dte-package-star dte-nh-star-silver" aria-hidden="true"></i>',
						$card
					);
					$card = is_string( $card ) ? $card : '';
				}
				if ( function_exists( 'dte_location_green_bay_card_set_group' ) ) {
					$card = dte_location_green_bay_card_set_group( $card, 'Equipment Included', array( 'E-collar' ), 'col-6', 'fa-solid fa-sharp fa-check' );
				}
			} elseif (
				false !== strpos( $pkg_name, 'service dog' )
				|| false !== strpos( $pkg_name, 'therapy dog' )
				|| false !== strpos( $pkg_name, 'emotional support' )
				|| false !== strpos( $pkg_name, 'autism' )
			) {
				if ( function_exists( 'dte_location_green_bay_card_set_group' ) ) {
					$card = dte_location_green_bay_card_set_group( $card, 'Equipment Included', $nh_full_equipment, 'col-6', 'fa-solid fa-sharp fa-check' );
				}
			}

			$out .= $card;
		}
		$out .= substr( $html, $offset );
		$html = $out;
	}

	// Gallery & Instagram feed (/manchester/about/gallery): replace corporate stock & 2023 IG tiles with local Dec 2026 @dogtrainingelitenewhampshire assets.
	if ( false !== stripos( $html, 'id="gallery-photos"' ) || false !== stripos( $html, 'id="instagram-feed"' ) ) {
		$nh_gallery_base = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/manchester-gallery/';
		$nh_ig_posts     = array(
			array( 'DhPHzYjTRlo', 'https://www.instagram.com/p/DhPHzYjTRlo/', 'Dog Training Elite Greater New Hampshire celebration post' ),
			array( 'DhNsi4fCcX3', 'https://www.instagram.com/p/DhNsi4fCcX3/', 'Collie training with Dog Training Elite Greater New Hampshire' ),
			array( 'DhGSwpHjW-f', 'https://www.instagram.com/p/DhGSwpHjW-f/', 'Dog Training Elite Greater New Hampshire training update' ),
			array( 'DhEF_uoTEMb', 'https://www.instagram.com/reel/DhEF_uoTEMb/', 'Mastiff training reel by Dog Training Elite Greater New Hampshire' ),
			array( 'DhA4BRvnfRL', 'https://www.instagram.com/p/DhA4BRvnfRL/', 'Dog Training Elite Greater New Hampshire client dog' ),
			array( 'Dg-dg8EJ5gS', 'https://www.instagram.com/reel/Dg-dg8EJ5gS/', 'Service dog training reel by Dog Training Elite Greater New Hampshire' ),
			array( 'Dg8J4pwjzku', 'https://www.instagram.com/p/Dg8J4pwjzku/', 'Collie training by Dog Training Elite Greater New Hampshire' ),
			array( 'Dg3SKk7xrrN', 'https://www.instagram.com/reel/Dg3SKk7xrrN/', 'Dog Training Elite Greater New Hampshire reel' ),
			array( 'Dg1FysfzM3n', 'https://www.instagram.com/reel/Dg1FysfzM3n/', 'Dog Training Elite Greater New Hampshire training clip' ),
			array( 'Dgz5MRnHKHY', 'https://www.instagram.com/p/Dgz5MRnHKHY/', 'Dog Training Elite Greater New Hampshire photo' ),
			array( 'DgxpBBAjJlI', 'https://www.instagram.com/p/DgxpBBAjJlI/', 'Dog Training Elite Greater New Hampshire photo' ),
			array( 'DgvjFkgDZWi', 'https://www.instagram.com/p/DgvjFkgDZWi/', 'Dog Training Elite Greater New Hampshire photo' ),
		);

		$gal_pos = stripos( $html, '<div class="gallery">' );
		if ( false !== $gal_pos && function_exists( 'dte_html_div_span' ) ) {
			$span = dte_html_div_span( $html, $gal_pos );
			if ( $span ) {
				$gal_items = '';
				foreach ( $nh_ig_posts as $p ) {
					$img_url    = esc_url( $nh_gallery_base . $p[0] . '.jpg' );
					$alt_attr   = esc_attr( $p[2] );
					$gal_items .= '<a href="' . $img_url . '" data-fancybox="images" class="item"><img alt="' . $alt_attr . '" src="' . $img_url . '" /></a>';
				}
				$html = substr( $html, 0, $span[0] ) . $gal_items . substr( $html, $span[1] );
			}
		}

		$ig_pos = stripos( $html, '<div class="row wi-instagram-tiles-1">' );
		if ( false !== $ig_pos ) {
			$ig_tiles = '';
			foreach ( array_slice( $nh_ig_posts, 0, 8 ) as $p ) {
				$img_url   = esc_url( $nh_gallery_base . $p[0] . '.jpg' );
				$post_url  = esc_url( $p[1] );
				$alt_attr  = esc_attr( $p[2] );
				$ig_tiles .= '<div class="col-lg-3 col-6"><a class="post" href="' . $post_url . '" target="_blank" rel="nofollow"><img data-skip-webp alt="' . $alt_attr . '" src="' . $img_url . '" /><div class="button"><div class="btn btn-primary"><i class="fa-brands fa-instagram"></i><span>Read Post</span></div></div></a></div>';
			}
			$replaced = preg_replace(
				'#(<div class="row wi-instagram-tiles-1">).*?(</div>\s*(?:<div\b[^>]*>\s*){1,3}<a\b[^>]*>\s*See More on Instagram)#is',
				'$1' . $ig_tiles . '$2',
				$html,
				1,
				$ig_count
			);
			if ( is_string( $replaced ) && $ig_count > 0 ) {
				$html = $replaced;
			}
		}
	}

	// Reviews (/manchester/about/reviews): append additional real 5-star Google reviews + Google fallback link.
	if ( false !== stripos( $html, 'cl-reviews-full-3' ) && false === stripos( $html, 'dte-nh-reviews-expanded' ) ) {
		$rev_file = trailingslashit( get_stylesheet_directory() ) . 'assets/manchester-reviews.json';
		if ( file_exists( $rev_file ) ) {
			$extra_revs = json_decode( (string) file_get_contents( $rev_file ), true );
			$list_pos   = stripos( $html, '<div class="reviews-list">' );
			if ( is_array( $extra_revs ) && false !== $list_pos && function_exists( 'dte_html_div_span' ) ) {
				$span = dte_html_div_span( $html, $list_pos );
				if ( $span ) {
					$existing_chunk = substr( $html, $span[0], $span[1] - $span[0] );
					$stars_html     = '<div class="stars"><span class="fa-solid fa-sharp fa-star review-star"></span><span class="fa-solid fa-sharp fa-star review-star"></span><span class="fa-solid fa-sharp fa-star review-star"></span><span class="fa-solid fa-sharp fa-star review-star"></span><span class="fa-solid fa-sharp fa-star review-star"></span></div>';
					$added_html     = '';
					foreach ( $extra_revs as $rev ) {
						if ( empty( $rev['author'] ) || empty( $rev['text'] ) ) {
							continue;
						}
						if ( false !== stripos( $existing_chunk, (string) $rev['author'] ) ) {
							continue;
						}
						$added_html .= '<div class="review dte-nh-reviews-expanded"><div class="source-info"><div class="source"><i class="fa-google fab"></i></div><div class="info"><div class="name">' . esc_html( (string) $rev['author'] ) . '</div><div class="date-source">' . esc_html( (string) ( $rev['date'] ?? '' ) ) . ' - <span class="text-capitalize">google</span></div></div></div>' . $stars_html . '<div class="review-wrapper"><div class="review-content">' . esc_html( (string) $rev['text'] ) . '</div></div></div>';
					}
					if ( $added_html !== '' ) {
						$more_btn = '<div class="text-center mt-4"><a class="btn btn-primary" href="https://share.google/eZHjkHC4WNi6VgNZn" target="_blank" rel="noopener noreferrer">Read All Reviews on Google</a></div>';
						$html     = substr( $html, 0, $span[1] ) . $added_html . '</div>' . $more_btn . substr( $html, $span[1] + 6 );
					}
				}
			}
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Augusta (/augusta) comprehensive content, packages, typos, training method, blog, and Cities We Serve fixes (Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_augusta_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( $slug !== 'augusta' ) {
		return $html;
	}
	$rest = trim( (string) $rest, '/' );

	// 1) Team bios & Valerie Mosier's title.
	$html = str_ireplace(
		array(
			'As a father grandfather',
			'As a mother grandmother',
			'Valerie Mosier - Owner Trainer',
			'Valerie Mosier – Owner Trainer',
		),
		array(
			'As a father and grandfather',
			'As a mother and grandmother',
			'Valerie Mosier - Owner &amp; Director of Operations',
			'Valerie Mosier - Owner &amp; Director of Operations',
		),
		$html
	);
	$html = preg_replace(
		'#(Valerie Mosier.{0,220}?)Owner\s*(?:&amp;|&)?\s*Trainer#is',
		'$1Owner &amp; Director of Operations',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// 2) Remaining service removals & package copy updates.
	$html = str_ireplace(
		array(
			'; facility options available.',
			'; facility options available',
			'facility options available.',
			'facility options available',
			'private dog training classes after obedience training is completed',
			'Military / Retired Vet Programs',
			'...or we can assist with puppy selection through a litter visit.',
			'or we can assist with puppy selection through a litter visit.',
			'Service dogs trained through our programs have full public access and housing rights, ensuring they can accompany you wherever you go.',
			'Can be more accurate and advanced than technology',
			'14 one-on-one sessions',
			'Call 762-223-2550Us',
		),
		array(
			'.',
			'',
			'',
			'',
			'group classes after obedience training is completed',
			'Veteran Service Dog Training',
			'',
			'',
			'',
			'',
			'16 one-on-one sessions',
			'Call 762-223-2550',
		),
		$html
	);
	// Remove Puppy Essentials Webinar box & access button on puppy pages.
	if ( false !== stripos( $html, 'Puppy Essentials Webinar' ) ) {
		if ( function_exists( 'dte_html_div_span' ) ) {
			$w_guard = 0;
			while ( $w_guard < 4 && false !== ( $wpos = stripos( $html, 'Puppy Essentials Webinar' ) ) ) {
				++$w_guard;
				$open = strrpos( substr( $html, 0, $wpos ), '<div class="col-' );
				if ( false === $open ) {
					$open = strrpos( substr( $html, 0, $wpos ), '<div class="well' );
				}
				$span = false !== $open ? dte_html_div_span( $html, $open ) : null;
				if ( ! is_array( $span ) ) {
					break;
				}
				$html = substr( $html, 0, $open ) . substr( $html, $span[1] + 6 );
			}
		}
		$html = preg_replace( '#<p\b[^>]*>[^<]*Puppy Essentials Webinar.*?</p>#is', '', $html );
		if ( false !== ( $mpos = stripos( $html, 'id="puppy-webinar-form"' ) ) && function_exists( 'dte_html_div_span' ) ) {
			$mopen = strrpos( substr( $html, 0, $mpos ), '<div class="modal' );
			$mspan = false !== $mopen ? dte_html_div_span( $html, $mopen ) : null;
			if ( is_array( $mspan ) ) {
				$html = substr( $html, 0, $mspan[0] ) . substr( $html, $mspan[1] + 6 );
			}
		}
		$html = is_string( $html ) ? $html : '';
	}
	// Remove "Our group class schedule is coming soon..." and psychiatric partnerships sentence.
	$html = preg_replace( '#Our group class schedule is coming soon[^<.]*\.#i', '', $html );
	$html = preg_replace( '#We also work closely with foundations,\s*mental health and medical communities[^<.]*\.#i', '', $html );
	$html = preg_replace( '#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*></i>\s*Puppy selection\s*</div>\s*</div>#i', '', $html );
	$html = preg_replace( '#<p\b[^>]*>[^<]*Military and Retired Vet Programs.*?</p>#is', '', $html );
	$html = is_string( $html ) ? $html : '';

	// 3 & 6) Typos, factual fixes, meta descriptions, accessibility.
	$html = str_ireplace(
		array(
			'By working with puppy trainers in, new puppy owners',
			'Come, down, loose-leash walking, and down',
			'We even offers customized training schedules',
			'Growling or bearing teeth',
			'Obedience training are key components of this stage.',
			'when an owner says "down," their dog automatically sits',
			'when an owner says &ldquo;down,&rdquo; their dog automatically sits',
			'German Shepherd training with our in-home option is entirely possible.',
			'Regardless of your dogs specific breed.',
			'increased quality of love',
			'they dog will be trained',
			'These dogs provide are trained to perform',
			'your families life',
			"carry you puppy's rewards",
			'carry you puppy&#8217;s rewards',
			'positive reinforcement and classic conditioning',
			'If you need training for you puppy',
			'you pup will receive',
			"nurturing you dog's natural abilities",
			'when training you goldendoodle puppy',
			'Our hands-on techniques keeps you actively involved',
			'if you\'re looking to hire a agility trainer',
			'hire a agility trainer',
			'constant tension and paranoia within suffers',
			'Augusta trainer , your dog',
			'Some other techniques for to stop mouthing',
			'if they starts mouthing',
			'training a pet on ones own',
			'training methods nurtures',
			'“come” Once you',
			'"come" Once you',
			'diffuse situations',
			'dog Owners',
			'Teaching your dog this commands',
			'Learn howDog Training Elite',
			'a reliable german shepherd got training',
			'Looking forAugusta seizure alert dog training?',
			'Looking for Augusta seizure alert dog training?',
			'obedience and protection training.',
			'(participating locations)',
			'Only certain breeds are suited to service work.',
			'Labradors have been the No. 1 most popular dog breed in America for close to three decades.',
			'combinations of brown, white, and orange',
			'training them to be therapy dogs or perform service tasks can be done relatively quickly',
			"French bulldogs don't require much mental stimulation",
			'French bulldogs don&#8217;t require much mental stimulation',
			"stay in position until given a release command like 'come' or 'heel'",
			'stay in position until given a release command like &#8216;come&#8217; or &#8216;heel&#8217;',
			'miniature horses are often trained',
			'All therapy dogs must be certified before they can offer their services to the community.',
			'Emotional support animals are not protected by the ADA, but residential buildings must permit emotional support animals.',
			'Service dogs prevent and mediate all of these behaviors',
			'A simple paw or nudge is all it takes to prevent a meltdown.',
			'are allowed to go anywhere their owner goes',
			"trained to identify the subtle changes in an individual's blood chemistry",
			'Control blood sugar with insulin.',
			'Whether you are searching for obedience training, you can count on',
			'The use of an electronic collar is vastly different in two main ways.',
			'Working with and controlling aggression is one of our specialties in your local area.',
			'pit bulls are the most adoptable breed in need of loving homes',
			'nicknamed \'nanny dogs\'',
			'nicknamed &lsquo;nanny dogs&rsquo;',
			'bear-baiting',
			'bear–baiting',
			'seizure alert dog training',
			'schedule a free estimation',
			'Dogs drink more than their body weight in water.',
			'Service animals can accompany you onto a plane in a carrier under the seat in front of you or on your lap.',
			'Updated: October 2022',
		),
		array(
			'By working with puppy trainers in Augusta, new puppy owners',
			'Come, sit, loose-leash walking, and down',
			'We even offer customized training schedules',
			'Growling or baring teeth',
			'Obedience training is a key component of this stage.',
			'when an owner says "sit," their dog automatically sits',
			'when an owner says &ldquo;sit,&rdquo; their dog automatically sits',
			'Golden Retriever training with our in-home option is entirely possible.',
			'',
			'increased quality of life',
			'the dog will be trained',
			'These dogs are trained to perform',
			"your family's life",
			"carry your puppy's rewards",
			"carry your puppy&#8217;s rewards",
			'positive reinforcement and classical conditioning',
			'If you need training for your puppy',
			'your pup will receive',
			"nurturing your dog's natural abilities",
			'when training your goldendoodle puppy',
			'Our hands-on techniques keep you actively involved',
			"if you're looking to hire an agility trainer",
			'hire an agility trainer',
			'constant tension and paranoia within sufferers',
			'Augusta trainer, your dog',
			'Some other techniques to stop mouthing',
			'if they start mouthing',
			"training a pet on one's own",
			'training methods nurture',
			'“come.” Once you',
			'"come." Once you',
			'defuse situations',
			'dog owners',
			'Teaching your dog this command',
			'Learn how Dog Training Elite',
			'reliable German Shepherd training',
			'Looking for Augusta seizure response dog training?',
			'Looking for Augusta seizure response dog training?',
			'obedience training.',
			'',
			"Service work depends on each dog's temperament.",
			"Labradors held the No. 1 spot for 31 years and are still one of America's most popular breeds.",
			'combinations of black, white and tan, or lemon, red and white',
			'training them to be therapy dogs or perform service tasks',
			'French bulldogs need less exercise than many breeds, but they still need daily play and training.',
			'French bulldogs need less exercise than many breeds, but they still need daily play and training.',
			"stay in position until given a release word like 'break'",
			"stay in position until given a release word like 'break'",
			'miniature horses can also be trained',
			'Most hospitals, schools and other facilities require therapy dogs to be registered with a therapy dog organization.',
			'Emotional support animals are not protected by the ADA.',
			'Service dogs can help reduce these behaviors',
			'A paw or nudge can help interrupt a meltdown.',
			'are allowed in most public places',
			'trained to notice scent changes linked to low blood sugar',
			'Use insulin to control blood sugar.',
			'Whatever training you need, you can count on',
			'',
			'Working with and controlling aggression is one of our specialties.',
			'pit bulls are one of the most common breeds in shelters waiting for loving homes',
			'',
			'',
			'bull-baiting',
			'bull-baiting',
			'seizure response dog training',
			'schedule a free assessment',
			'',
			'Service dogs typically ride on the floor at your feet.',
			'Updated: December 2026',
		),
		$html
	);

	// 4) Training method & e-collar consistency (balanced training + TENS-unit e-collar without vibration).
	$html = str_ireplace(
		array(
			'Positive Reinforcement Only',
			'we only use positive tactics',
			'never resorts to punishment',
			'punishment should never be used',
			'pain or punishment is never used in any form',
			'electronic vibrating collar',
			'vibration collar',
			'Other dog trainers use harsh static collars or spray collars which have been shown to be less effective.',
			'We use a clicker to mark the exact moment your dog performs the correct behavior.',
		),
		array(
			'Balanced Training',
			'we use balanced training (rewards paired with calm, fair corrections)',
			'uses calm, fair corrections and never harsh punishment',
			'harsh punishment should never be used',
			'harsh punishment is never used in any form',
			'electronic collar (using gentle TENS-unit technology)',
			'electronic collar (using gentle TENS-unit technology)',
			'',
			"We use marker words like 'yes' or 'good' to mark the exact moment your dog performs the correct behavior. Owners who prefer can use a clicker instead.",
		),
		$html
	);
	if ( false !== stripos( $html, 'paired with an electronic collar' ) ) {
		$html = preg_replace(
			'#<p>\s*We use a positive puppy training method paired with an electronic collar.*?</p>#is',
			'<p>Puppies are trained with positive reinforcement only—using praise, play, and treats to encourage good behavior and build lasting confidence.</p>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 5) Blog: hide Dog Sitting or Boarding card and rewrite leftover Austin refs on Augusta blog pages.
	if ( $rest === 'blog' || 0 === strpos( $rest, 'blog' ) ) {
		if ( false !== stripos( $html, 'dog-sitting-or-boarding' ) && function_exists( 'dte_html_div_span' ) ) {
			$bpos = stripos( $html, 'dog-sitting-or-boarding' );
			$col  = false !== $bpos ? strrpos( substr( $html, 0, $bpos ), '<div class="col-' ) : false;
			$span = false !== $col ? dte_html_div_span( $html, $col ) : null;
			if ( is_array( $span ) ) {
				$html = substr( $html, 0, $col ) . substr( $html, $span[1] + 6 );
			}
		}
		$html = str_ireplace(
			array(
				'Dog Training Elite in Austin Metro',
				'Dog Training Elite in Austin, TX',
				'trusted Austin local dog trainer',
				'in Austin, TX',
				'Austin Metro',
			),
			array(
				'Dog Training Elite Augusta',
				'Dog Training Elite Augusta',
				'trusted Augusta local dog trainer',
				'in Augusta, GA',
				'Augusta',
			),
			$html
		);
	}

	// 7) Cities We Serve: remove North & Pelion, rename Fort Gordon -> Fort Eisenhower, fix SC state on 7 SC towns, add Martinez & North Augusta.
	if ( false !== stripos( $html, '/augusta/cities-we-serve/north' ) ) {
		$html = preg_replace(
			'#<(?:li|div|a)\b[^>]*href=(["\'])[^"\']*/augusta/cities-we-serve/(?:north|pelion)/?\1[^>]*>.*?</(?:li|div|a)>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}
	$html = str_ireplace(
		array(
			'/augusta/cities-we-serve/fort-gordon',
			'Fort Gordon',
			'Aiken, GA',
			'Beech Island, GA',
			'Belvedere, GA',
			'Clarks Hill, GA',
			'Graniteville, GA',
			'Murphy Village, GA',
			'North Augusta, GA',
		),
		array(
			'/augusta/cities-we-serve/fort-eisenhower',
			'Fort Eisenhower',
			'Aiken, SC',
			'Beech Island, SC',
			'Belvedere, SC',
			'Clarks Hill, SC',
			'Graniteville, SC',
			'Murphy Village, SC',
			'North Augusta, SC',
		),
		$html
	);
	if ( false !== strpos( $html, 'wi-surrounding-list' ) ) {
		$add = '';
		if ( false === stripos( $html, '/augusta/cities-we-serve/martinez' ) ) {
			$add .= '<a class="city-item" href="/augusta/cities-we-serve/martinez">Martinez, GA</a>';
		}
		if ( false === stripos( $html, '/augusta/cities-we-serve/north-augusta' ) ) {
			$add .= '<a class="city-item" href="/augusta/cities-we-serve/north-augusta">North Augusta, SC</a>';
		}
		if ( $add !== '' ) {
			$html = preg_replace(
				'#(<div\b[^>]*class="[^"]*wi-surrounding-list[^"]*"[^>]*>)(.*?)(</div>)#is',
				'$1$2' . $add . '$3',
				$html,
				1
			);
			$html = is_string( $html ) ? $html : '';
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Savannah (/savannah) comprehensive content, packages, typos, training method, blog, and Cities We Serve fixes (Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_savannah_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( $slug !== 'savannah' ) {
		return $html;
	}
	$rest = trim( (string) $rest, '/' );

	// 1) Team bios, Valerie Mosier title, and Jackson Hendrix gallery captions.
	$html = str_ireplace(
		array(
			'As a father grandfather',
			'As a mother grandmother',
			'Valerie Mosier - Owner Trainer',
			'Valerie Mosier – Owner Trainer',
		),
		array(
			'As a father and grandfather',
			'As a mother and grandmother',
			'Valerie Mosier - Owner &amp; Director of Operations',
			'Valerie Mosier - Owner &amp; Director of Operations',
		),
		$html
	);
	$html = preg_replace( '#(Valerie Mosier.{0,220}?)Owner\s*(?:&amp;|&)?\s*Trainer#is', '$1Owner &amp; Director of Operations', $html );
	$html = is_string( $html ) ? $html : '';

	// 2) Service removals & package copy updates.
	$html = str_ireplace(
		array(
			'; facility options available.',
			'; facility options available',
			'facility options available.',
			'facility options available',
			'private dog training classes after obedience training is completed',
			'Military / Retired Vet Programs',
			'...or we can assist with puppy selection through a litter visit.',
			'or we can assist with puppy selection through a litter visit.',
			'Service dogs trained through our programs have full public access and housing rights, ensuring they can accompany you wherever you go.',
			'Can be more accurate and advanced than technology',
			'14 one-on-one sessions',
			'Call 912-712-0236Us',
		),
		array(
			'.',
			'',
			'',
			'',
			'group classes after obedience training is completed',
			'Veteran Service Dog Training',
			'',
			'',
			'',
			'',
			'16 one-on-one sessions',
			'Call 912-712-0236',
		),
		$html
	);
	$html = preg_replace( '#Our group class schedule is coming soon[^<.]*\.#i', '', $html );
	$html = preg_replace( '#We also work closely with foundations,\s*mental health and medical communities[^<.]*\.#i', '', $html );
	$html = preg_replace( '#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*></i>\s*Puppy selection\s*</div>\s*</div>#i', '', $html );
	$html = is_string( $html ) ? $html : '';

	// 3, 4, 6) Typos, factual fixes, balanced training, e-collar, meta descriptions, accessibility.
	$html = str_ireplace(
		array(
			'By working with puppy trainers in, new puppy owners',
			'Come, down, loose-leash walking, and down',
			'We even offers customized training schedules',
			'Growling or bearing teeth',
			'Obedience training are key components of this stage.',
			'when an owner says "down," their dog automatically sits',
			'when an owner says &ldquo;down,&rdquo; their dog automatically sits',
			'German Shepherd training with our in-home option is entirely possible.',
			'Regardless of your dogs specific breed.',
			'increased quality of love',
			'they dog will be trained',
			'These dogs provide are trained to perform',
			'your families life',
			"carry you puppy's rewards",
			'carry you puppy&#8217;s rewards',
			'positive reinforcement and classic conditioning',
			'If you need training for you puppy',
			'you pup will receive',
			"nurturing you dog's natural abilities",
			'when training you goldendoodle puppy',
			'Our hands-on techniques keeps you actively involved',
			"if you're looking to hire a agility trainer",
			'hire a agility trainer',
			'constant tension and paranoia within suffers',
			'Savannah trainer , your dog',
			'Some other techniques for to stop mouthing',
			'if they starts mouthing',
			'training a pet on ones own',
			'training methods nurtures',
			'“come” Once you',
			'"come" Once you',
			'diffuse situations',
			'dog Owners',
			'Teaching your dog this commands',
			'Learn howDog Training Elite',
			'a reliable german shepherd got training',
			'Looking for Savannah seizure alert dog training?',
			'Looking forSavannah seizure alert dog training?',
			'obedience and protection training.',
			'(participating locations)',
			'Only certain breeds are suited to service work.',
			'Labradors have been the No. 1 most popular dog breed in America for close to three decades.',
			'combinations of brown, white, and orange',
			'training them to be therapy dogs or perform service tasks can be done relatively quickly',
			"French bulldogs don't require much mental stimulation",
			'French bulldogs don&#8217;t require much mental stimulation',
			"stay in position until given a release command like 'come' or 'heel'",
			'stay in position until given a release command like &#8216;come&#8217; or &#8216;heel&#8217;',
			'miniature horses are often trained',
			'All therapy dogs must be certified before they can offer their services to the community.',
			'Emotional support animals are not protected by the ADA, but residential buildings must permit emotional support animals.',
			'Service dogs prevent and mediate all of these behaviors',
			'A simple paw or nudge is all it takes to prevent a meltdown.',
			'are allowed to go anywhere their owner goes',
			"trained to identify the subtle changes in an individual's blood chemistry",
			'Control blood sugar with insulin.',
			'Whether you are searching for obedience training, you can count on',
			'The use of an electronic collar is vastly different in two main ways.',
			'Working with and controlling aggression is one of our specialties in your local area.',
			'pit bulls are the most adoptable breed in need of loving homes',
			"nicknamed 'nanny dogs'",
			'nicknamed &lsquo;nanny dogs&rsquo;',
			'bear-baiting',
			'bear–baiting',
			'seizure alert dog training',
			'schedule a free estimation',
			'Dogs drink more than their body weight in water.',
			'Service animals can accompany you onto a plane in a carrier under the seat in front of you or on your lap.',
			'Updated: October 2022',
			'Positive Reinforcement Only',
			'we only use positive tactics',
			'never resorts to punishment',
			'punishment should never be used',
			'pain or punishment is never used in any form',
			'electronic vibrating collar',
			'vibration collar',
			'Other dog trainers use harsh static collars or spray collars which have been shown to be less effective.',
			'We use a clicker to mark the exact moment your dog performs the correct behavior.',
		),
		array(
			'By working with puppy trainers in Savannah, new puppy owners',
			'Come, sit, loose-leash walking, and down',
			'We even offer customized training schedules',
			'Growling or baring teeth',
			'Obedience training is a key component of this stage.',
			'when an owner says "sit," their dog automatically sits',
			'when an owner says &ldquo;sit,&rdquo; their dog automatically sits',
			'Golden Retriever training with our in-home option is entirely possible.',
			'',
			'increased quality of life',
			'the dog will be trained',
			'These dogs are trained to perform',
			"your family's life",
			"carry your puppy's rewards",
			"carry your puppy&#8217;s rewards",
			'positive reinforcement and classical conditioning',
			'If you need training for your puppy',
			'your pup will receive',
			"nurturing your dog's natural abilities",
			'when training your goldendoodle puppy',
			'Our hands-on techniques keep you actively involved',
			"if you're looking to hire an agility trainer",
			'hire an agility trainer',
			'constant tension and paranoia within sufferers',
			'Savannah trainer, your dog',
			'Some other techniques to stop mouthing',
			'if they start mouthing',
			"training a pet on one's own",
			'training methods nurture',
			'“come.” Once you',
			'"come." Once you',
			'defuse situations',
			'dog owners',
			'Teaching your dog this command',
			'Learn how Dog Training Elite',
			'reliable German Shepherd training',
			'Looking for Savannah seizure response dog training?',
			'Looking for Savannah seizure response dog training?',
			'obedience training.',
			'',
			"Service work depends on each dog's temperament.",
			"Labradors held the No. 1 spot for 31 years and are still one of America's most popular breeds.",
			'combinations of black, white and tan, or lemon, red and white',
			'training them to be therapy dogs or perform service tasks',
			'French bulldogs need less exercise than many breeds, but they still need daily play and training.',
			'French bulldogs need less exercise than many breeds, but they still need daily play and training.',
			"stay in position until given a release word like 'break'",
			"stay in position until given a release word like 'break'",
			'miniature horses can also be trained',
			'Most hospitals, schools and other facilities require therapy dogs to be registered with a therapy dog organization.',
			'Emotional support animals are not protected by the ADA.',
			'Service dogs can help reduce these behaviors',
			'A paw or nudge can help interrupt a meltdown.',
			'are allowed in most public places',
			'trained to notice scent changes linked to low blood sugar',
			'Use insulin to control blood sugar.',
			'Whatever training you need, you can count on',
			'',
			'Working with and controlling aggression is one of our specialties.',
			'pit bulls are one of the most common breeds in shelters waiting for loving homes',
			'',
			'',
			'bull-baiting',
			'bull-baiting',
			'seizure response dog training',
			'schedule a free assessment',
			'',
			'Service dogs typically ride on the floor at your feet.',
			'Updated: December 2026',
			'Balanced Training',
			'we use balanced training (rewards paired with calm, fair corrections)',
			'uses calm, fair corrections and never harsh punishment',
			'harsh punishment should never be used',
			'harsh punishment is never used in any form',
			'electronic collar (using gentle TENS-unit technology)',
			'electronic collar (using gentle TENS-unit technology)',
			'',
			"We use marker words like 'yes' or 'good' to mark the exact moment your dog performs the correct behavior. Owners who prefer can use a clicker instead.",
		),
		$html
	);

	// 5) Blog: rewrite leftover Austin refs on Savannah blog pages.
	if ( $rest === 'blog' || 0 === strpos( $rest, 'blog' ) ) {
		$html = str_ireplace(
			array(
				'Dog Training Elite in Austin Metro',
				'Dog Training Elite in Austin, TX',
				'trusted Austin local dog trainer',
				'in Austin, TX',
				'Austin Metro',
			),
			array(
				'Dog Training Elite Savannah',
				'Dog Training Elite Savannah',
				'trusted Savannah local dog trainer',
				'in Savannah, GA',
				'Savannah',
			),
			$html
		);
	}

	// 7) Cities We Serve: change GA -> SC on Bluffton, Hardeeville, Hilton Head Island, Ridgeland, Beaufort, and add Beaufort, SC.
	$html = str_ireplace(
		array(
			'Bluffton, GA',
			'Hardeeville, GA',
			'Hilton Head Island, GA',
			'Ridgeland, GA',
			'Beaufort, GA',
		),
		array(
			'Bluffton, SC',
			'Hardeeville, SC',
			'Hilton Head Island, SC',
			'Ridgeland, SC',
			'Beaufort, SC',
		),
		$html
	);

	return is_string( $html ) ? $html : '';
}

/**
 * Charleston (/charleston) comprehensive content, packages, typos, training method, blog, and Cities We Serve fixes (Dec 2026).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_charleston_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( $slug !== 'charleston' ) {
		return $html;
	}
	$rest = trim( (string) $rest, '/' );

	// 1) Team bios & Valerie Mosier title.
	$html = str_ireplace(
		array(
			'As a father grandfather',
			'As a mother grandmother',
			', living in the Charleston area',
			' living in the Charleston area',
			'Valerie Mosier - Owner Trainer',
			'Valerie Mosier – Owner Trainer',
		),
		array(
			'As a father and grandfather',
			'As a mother and grandmother',
			'',
			'',
			'Valerie Mosier - Owner &amp; Director of Operations',
			'Valerie Mosier - Owner &amp; Director of Operations',
		),
		$html
	);
	$html = preg_replace( '#(Valerie Mosier.{0,220}?)Owner\s*(?:&amp;|&)?\s*Trainer#is', '$1Owner &amp; Director of Operations', $html );
	$html = is_string( $html ) ? $html : '';

	// 2) Service removals & package copy updates.
	$html = str_ireplace(
		array(
			'; facility options available.',
			'; facility options available',
			'facility options available.',
			'facility options available',
			'private dog training classes after obedience training is completed',
			'Military / Retired Vet Programs',
			'...or we can assist with puppy selection through a litter visit.',
			'or we can assist with puppy selection through a litter visit.',
			'Service dogs trained through our programs have full public access and housing rights, ensuring they can accompany you wherever you go.',
			'Can be more accurate and advanced than technology',
			'14 one-on-one sessions',
			'Call 843-351-1696Us',
		),
		array(
			'.',
			'',
			'',
			'',
			'group classes after obedience training is completed',
			'Veteran Service Dog Training',
			'',
			'',
			'',
			'',
			'16 one-on-one sessions',
			'Call 843-351-1696',
		),
		$html
	);
	// Remove Puppy Plus package card (and empty Puppy Training Packages section if no other puppy cards remain).
	if ( false !== stripos( $html, 'Puppy Plus' ) && function_exists( 'dte_html_div_span' ) ) {
		$offset = 0;
		$guard  = 0;
		while ( $guard < 6 && preg_match( '#<h3\b[^>]*class="[^"]*package-name[^"]*"[^>]*>\s*Puppy\s+Plus\s*</h3>#i', $html, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			++$guard;
			$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div id="package-card-' );
			if ( false === $card_open ) {
				$card_open = strrpos( substr( $html, 0, (int) $m[0][1] ), '<div class="wi-package-card' );
			}
			$span = false !== $card_open ? dte_html_div_span( $html, $card_open ) : null;
			if ( ! is_array( $span ) ) {
				$offset = (int) $m[0][1] + strlen( $m[0][0] );
				continue;
			}
			$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] + 6 );
		}
		if ( function_exists( 'dte_matching_close' ) && false !== ( $ppos = stripos( $html, 'Puppy Training Packages' ) ) ) {
			$sec_open = strrpos( substr( $html, 0, $ppos ), '<section' );
			$sec_end  = false !== $sec_open ? dte_matching_close( $html, $sec_open, 'section' ) : false;
			if ( false !== $sec_open && false !== $sec_end ) {
				$sec_html = substr( $html, $sec_open, $sec_end - $sec_open );
				if ( ! preg_match( '#<h3\b[^>]*class="[^"]*package-name#i', $sec_html ) ) {
					$html = substr( $html, 0, $sec_open ) . substr( $html, $sec_end );
				}
			}
		}
	}
	// Remove Puppy Essentials Webinar box & access button on puppy pages.
	if ( false !== stripos( $html, 'Puppy Essentials Webinar' ) ) {
		if ( function_exists( 'dte_html_div_span' ) ) {
			$w_guard = 0;
			while ( $w_guard < 4 && false !== ( $wpos = stripos( $html, 'Puppy Essentials Webinar' ) ) ) {
				++$w_guard;
				$open = strrpos( substr( $html, 0, $wpos ), '<div class="col-' );
				if ( false === $open ) {
					$open = strrpos( substr( $html, 0, $wpos ), '<div class="well' );
				}
				$span = false !== $open ? dte_html_div_span( $html, $open ) : null;
				if ( ! is_array( $span ) ) {
					break;
				}
				$html = substr( $html, 0, $open ) . substr( $html, $span[1] + 6 );
			}
		}
		$html = preg_replace( '#<p\b[^>]*>[^<]*Puppy Essentials Webinar.*?</p>#is', '', $html );
		if ( false !== ( $mpos = stripos( $html, 'id="puppy-webinar-form"' ) ) && function_exists( 'dte_html_div_span' ) ) {
			$mopen = strrpos( substr( $html, 0, $mpos ), '<div class="modal' );
			$mspan = false !== $mopen ? dte_html_div_span( $html, $mopen ) : null;
			if ( is_array( $mspan ) ) {
				$html = substr( $html, 0, $mspan[0] ) . substr( $html, $mspan[1] + 6 );
			}
		}
		$html = is_string( $html ) ? $html : '';
	}
	$html = preg_replace( '#Our group class schedule is coming soon[^<.]*\.#i', '', $html );
	$html = preg_replace( '#We also work closely with foundations,\s*mental health and medical communities[^<.]*\.#i', '', $html );
	$html = preg_replace( '#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*></i>\s*Puppy selection\s*</div>\s*</div>#i', '', $html );
	$html = preg_replace( '#<p\b[^>]*>[^<]*Military and Retired Vet Programs.*?</p>#is', '', $html );
	$html = is_string( $html ) ? $html : '';

	// 3, 4, 6) Typos, factual fixes, balanced training, e-collar, meta descriptions, accessibility.
	$html = str_ireplace(
		array(
			'By working with puppy trainers in, new puppy owners',
			'Come, down, loose-leash walking, and down',
			'We even offers customized training schedules',
			'Growling or bearing teeth',
			'Obedience training are key components of this stage.',
			'when an owner says "down," their dog automatically sits',
			'when an owner says &ldquo;down,&rdquo; their dog automatically sits',
			'German Shepherd training with our in-home option is entirely possible.',
			'Regardless of your dogs specific breed.',
			'increased quality of love',
			'they dog will be trained',
			'These dogs provide are trained to perform',
			'your families life',
			"carry you puppy's rewards",
			'carry you puppy&#8217;s rewards',
			'positive reinforcement and classic conditioning',
			'If you need training for you puppy',
			'you pup will receive',
			"nurturing you dog's natural abilities",
			'when training you goldendoodle puppy',
			'Our hands-on techniques keeps you actively involved',
			"if you're looking to hire a agility trainer",
			'hire a agility trainer',
			'constant tension and paranoia within suffers',
			'Dog Training Elite Lowcountry trainer , your dog',
			'Charleston trainer , your dog',
			'Some other techniques for to stop mouthing',
			'if they starts mouthing',
			'training a pet on ones own',
			'training methods nurtures',
			'“come” Once you',
			'"come" Once you',
			'diffuse situations',
			'dog Owners',
			'Teaching your dog this commands',
			'Learn howDog Training Elite',
			'a reliable german shepherd got training',
			'Looking for Charleston seizure alert dog training?',
			'Looking forCharleston seizure alert dog training?',
			'obedience and protection training.',
			'(participating locations)',
			'Only certain breeds are suited to service work.',
			'Labradors have been the No. 1 most popular dog breed in America for close to three decades.',
			'combinations of brown, white, and orange',
			'training them to be therapy dogs or perform service tasks can be done relatively quickly',
			"French bulldogs don't require much mental stimulation",
			'French bulldogs don&#8217;t require much mental stimulation',
			"stay in position until given a release command like 'come' or 'heel'",
			'stay in position until given a release command like &#8216;come&#8217; or &#8216;heel&#8217;',
			'miniature horses are often trained',
			'All therapy dogs must be certified before they can offer their services to the community.',
			'Emotional support animals are not protected by the ADA, but residential buildings must permit emotional support animals.',
			'Service dogs prevent and mediate all of these behaviors',
			'A simple paw or nudge is all it takes to prevent a meltdown.',
			'are allowed to go anywhere their owner goes',
			"trained to identify the subtle changes in an individual's blood chemistry",
			'Control blood sugar with insulin.',
			'Whether you are searching for obedience training, you can count on',
			'The use of an electronic collar is vastly different in two main ways.',
			'Working with and controlling aggression is one of our specialties in your local area.',
			'pit bulls are the most adoptable breed in need of loving homes',
			"nicknamed 'nanny dogs'",
			'nicknamed &lsquo;nanny dogs&rsquo;',
			'bear-baiting',
			'bear–baiting',
			'seizure alert dog training',
			'schedule a free estimation',
			'Dogs drink more than their body weight in water.',
			'Service animals can accompany you onto a plane in a carrier under the seat in front of you or on your lap.',
			'Updated: October 2022',
			'Positive Reinforcement Only',
			'we only use positive tactics',
			'never resorts to punishment',
			'punishment should never be used',
			'pain or punishment is never used in any form',
			'electronic vibrating collar',
			'vibration collar',
			'Other dog trainers use harsh static collars or spray collars which have been shown to be less effective.',
			'We use a clicker to mark the exact moment your dog performs the correct behavior.',
		),
		array(
			'By working with puppy trainers in Charleston, new puppy owners',
			'Come, sit, loose-leash walking, and down',
			'We even offer customized training schedules',
			'Growling or baring teeth',
			'Obedience training is a key component of this stage.',
			'when an owner says "sit," their dog automatically sits',
			'when an owner says &ldquo;sit,&rdquo; their dog automatically sits',
			'Golden Retriever training with our in-home option is entirely possible.',
			'',
			'increased quality of life',
			'the dog will be trained',
			'These dogs are trained to perform',
			"your family's life",
			"carry your puppy's rewards",
			"carry your puppy&#8217;s rewards",
			'positive reinforcement and classical conditioning',
			'If you need training for your puppy',
			'your pup will receive',
			"nurturing your dog's natural abilities",
			'when training your goldendoodle puppy',
			'Our hands-on techniques keep you actively involved',
			"if you're looking to hire an agility trainer",
			'hire an agility trainer',
			'constant tension and paranoia within sufferers',
			'Dog Training Elite Lowcountry trainer, your dog',
			'Charleston trainer, your dog',
			'Some other techniques to stop mouthing',
			'if they start mouthing',
			"training a pet on one's own",
			'training methods nurture',
			'“come.” Once you',
			'"come." Once you',
			'defuse situations',
			'dog owners',
			'Teaching your dog this command',
			'Learn how Dog Training Elite',
			'reliable German Shepherd training',
			'Looking for Charleston seizure response dog training?',
			'Looking for Charleston seizure response dog training?',
			'obedience training.',
			'',
			"Service work depends on each dog's temperament.",
			"Labradors held the No. 1 spot for 31 years and are still one of America's most popular breeds.",
			'combinations of black, white and tan, or lemon, red and white',
			'training them to be therapy dogs or perform service tasks',
			'French bulldogs need less exercise than many breeds, but they still need daily play and training.',
			'French bulldogs need less exercise than many breeds, but they still need daily play and training.',
			"stay in position until given a release word like 'break'",
			"stay in position until given a release word like 'break'",
			'miniature horses can also be trained',
			'Most hospitals, schools and other facilities require therapy dogs to be registered with a therapy dog organization.',
			'Emotional support animals are not protected by the ADA.',
			'Service dogs can help reduce these behaviors',
			'A paw or nudge can help interrupt a meltdown.',
			'are allowed in most public places',
			'trained to notice scent changes linked to low blood sugar',
			'Use insulin to control blood sugar.',
			'Whatever training you need, you can count on',
			'',
			'Working with and controlling aggression is one of our specialties.',
			'pit bulls are one of the most common breeds in shelters waiting for loving homes',
			'',
			'',
			'bull-baiting',
			'bull-baiting',
			'seizure response dog training',
			'schedule a free assessment',
			'',
			'Service dogs typically ride on the floor at your feet.',
			'Updated: December 2026',
			'Balanced Training',
			'we use balanced training (rewards paired with calm, fair corrections)',
			'uses calm, fair corrections and never harsh punishment',
			'harsh punishment should never be used',
			'harsh punishment is never used in any form',
			'electronic collar (using gentle TENS-unit technology)',
			'electronic collar (using gentle TENS-unit technology)',
			'',
			"We use marker words like 'yes' or 'good' to mark the exact moment your dog performs the correct behavior. Owners who prefer can use a clicker instead.",
		),
		$html
	);
	if ( false !== stripos( $html, 'paired with an electronic collar' ) ) {
		$html = preg_replace(
			'#<p>\s*We use a positive puppy training method paired with an electronic collar.*?</p>#is',
			'<p>Puppies are trained with positive reinforcement only—using praise, play, and treats to encourage good behavior and build lasting confidence.</p>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 5) Blog: hide Dog Sitting or Boarding card and rewrite leftover Austin refs on Charleston blog pages.
	if ( $rest === 'blog' || 0 === strpos( $rest, 'blog' ) ) {
		if ( false !== stripos( $html, 'blog?post=dog-sitting-or-boarding' ) && function_exists( 'dte_html_div_span' ) ) {
			$offset = 0;
			$guard  = 0;
			while ( $guard < 4 && false !== ( $bpos = stripos( $html, 'blog?post=dog-sitting-or-boarding', $offset ) ) ) {
				++$guard;
				$col  = strrpos( substr( $html, 0, $bpos ), '<div class="col-' );
				$span = false !== $col ? dte_html_div_span( $html, $col ) : null;
				if ( is_array( $span ) ) {
					$html   = substr( $html, 0, $span[0] ) . substr( $html, $span[1] + 6 );
					$offset = $span[0];
				} else {
					$offset = $bpos + 33;
				}
			}
		}
		$html = str_ireplace(
			array(
				'Dog Training Elite in Austin Metro',
				'Dog Training Elite in Austin, TX',
				'trusted Austin local dog trainer',
				'in Austin, TX',
				'Austin, TX',
				'Austin Metro',
			),
			array(
				'Dog Training Elite Lowcountry',
				'Dog Training Elite Lowcountry',
				'trusted Charleston local dog trainer',
				'in Charleston, SC',
				'Charleston, SC',
				'Charleston',
			),
			$html
		);
	}

	// 7) Cities We Serve: remove Myrtle Beach area, Savannah-served cities, duplicate Lowcountry/Seabrook, and fix Sullivan's Island spelling.
	$removed_city_slugs = 'adrian|allen|atlantic-beach|bucksport|bucksville|burgess|conway|garden-city|homewood|little-river|longs|murrells-inlet|myrtle-beach|north-myrtle-beach|pawleys-island|red-hill|socastee|surfside-beach|toddville|wampee|white-oak|wilson-landing|worthams-ferry|dog-training-beaufort|dog-training-bluffton|dog-training-hardeeville|dog-training-hilton-head-island|dog-training-ridgeland|beaufort|bluffton|hardeeville|hilton-head-island|ridgeland|lowcountry|dog-training-lowcountry|dog-training-seabrook';
	if ( false !== stripos( $html, '/charleston/cities-we-serve/' ) ) {
		$html = preg_replace(
			'#<(?:li|div|a)\b[^>]*href=(["\'])[^"\']*/charleston/cities-we-serve/(?:' . $removed_city_slugs . ')/?\1[^>]*>.*?</(?:li|div|a)>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}
	$html = str_ireplace( 'Sullivans Island', "Sullivan's Island", $html );

	return is_string( $html ) ? $html : '';
}

/**
 * Richmond (/richmond): remove facility training references (tabs, nav links, copy).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_richmond_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( $slug !== 'richmond' && $slug !== 'richmond-va' ) {
		return $html;
	}

	if ( function_exists( 'dte_location_remove_pricing_toggle' ) ) {
		$html = dte_location_remove_pricing_toggle( $html, 'In-Facility' );
		$html = dte_location_remove_pricing_toggle( $html, 'Facility' );
	}
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'In-Facility' );
		$html = dte_location_remove_nav_items_labeled( $html, 'Facility Training' );
	}

	$html = str_ireplace(
		array(
			'; facility options available.',
			'; facility options available',
			'facility options available.',
			'facility options available',
			'both in-home and in-facility training',
			'both in-home and facility training',
			'We offer in Home &amp; Facility Training Options',
			'We offer in Home & Facility Training Options',
			'in Home &amp; Facility Training',
			'in Home & Facility Training',
			'in-home and in-facility training',
			'in-home and facility training',
			'in-home or in-facility training',
			'in-home or facility training',
			'and in-facility',
			'or in-facility',
		),
		array(
			'.',
			'',
			'',
			'',
			'in-home training',
			'in-home training',
			'We offer In-Home Training Options',
			'We offer In-Home Training Options',
			'In-Home Training',
			'In-Home Training',
			'in-home training',
			'in-home training',
			'in-home training',
			'in-home training',
			'',
			'',
		),
		$html
	);

	return is_string( $html ) ? $html : '';
}

/**
 * Grand Rapids / West Michigan (/grand-rapids): remove all dollar pricing and display "Call for Pricing".
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_grand_rapids_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( ! in_array( $slug, array( 'grand-rapids', 'grand-rapids-mi', 'west-michigan', 'westmichigan' ), true ) ) {
		return $html;
	}

	// Replace dollar prices inside package cards with "Call for Pricing".
	$html = preg_replace(
		'#<(div|span|p)\b[^>]*class="[^"]*\bprice\b[^"]*"[^>]*>\s*\$[^<]*</\1>#i',
		'<a href="tel:6166001393" class="call-link">Call for Pricing</a>',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	$html = preg_replace(
		'#(<a\b[^>]*class="[^"]*call-link[^"]*"[^>]*>)\s*\$[^<]*(</a>)#i',
		'${1}Call for Pricing${2}',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	return $html;
}

/**
 * San Antonio (/san-antonio): Priority 1 package & camp inclusions, camp hours, and reviews fallback.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under the studio.
 * @return string
 */
function dte_location_apply_san_antonio_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? strtolower( trim( (string) dte_location_public_slug( $location ), '/' ) ) : '';
	if ( $slug !== 'san-antonio' ) {
		return $html;
	}
	$rest = trim( (string) $rest, '/' );

	// 1) Camp drop-off & pickup hours in homepage facility block (separate from general business hours).
	if ( false !== stripos( $html, 'Facility Drop Off/Pickup Hours' ) && false === stripos( $html, 'Camp drop-off:' ) ) {
		$html = preg_replace(
			'#(<div\b[^>]*class="[^"]*details-header[^"]*"[^>]*>\s*Facility Drop Off/Pickup Hours\s*</div>)#i',
			'$1<div class="mb-3 text-tertiary dte-sa-camp-hours"><strong>Camp drop-off:</strong> 7:30–10 a.m.<br><strong>Camp pickup:</strong> 4–6 p.m.</div>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 2) Update package cards by exact ID using dte_html_div_span.
	if ( function_exists( 'dte_html_div_span' ) ) {
		$update_card = function ( $html_in, $card_id, $new_title, $new_desc, $new_includes = array(), $strip_commands = array() ) {
			$pos = strpos( $html_in, 'id="' . $card_id . '"' );
			if ( false === $pos ) {
				return $html_in;
			}
			$div_open = strrpos( substr( $html_in, 0, $pos + 1 ), '<div' );
			$span     = false !== $div_open ? dte_html_div_span( $html_in, $div_open ) : null;
			if ( ! is_array( $span ) ) {
				return $html_in;
			}
			$card = substr( $html_in, $span[0], $span[1] + 6 - $span[0] );

			if ( $new_title !== '' ) {
				$card = preg_replace(
					'#(<h3\b[^>]*class="[^"]*package-name[^"]*"[^>]*>).*?(</h3>)#is',
					'$1 ' . esc_html( $new_title ) . ' $2',
					$card,
					1
				);
			}
			if ( $new_desc !== '' ) {
				$card = preg_replace(
					'#(<p\b[^>]*class="[^"]*package-description[^"]*"[^>]*>).*?(</p>)#is',
					'$1 ' . esc_html( $new_desc ) . ' $2',
					$card,
					1
				);
			}
			if ( ! empty( $strip_commands ) ) {
				foreach ( $strip_commands as $cmd ) {
					$card = preg_replace(
						'#<div class="col-6">\s*<div class="line-item">\s*<i\b[^>]*>.*?</i>\s*' . preg_quote( $cmd, '#' ) . '\s*</div>\s*</div>#is',
						'',
						$card
					);
				}
			}
			if ( ! empty( $new_includes ) ) {
				$items_html = '';
				foreach ( $new_includes as $inc_label ) {
					$items_html .= '<div class="col-6"><div class="line-item"><i class="fa-solid fa-sharp fa-check"></i> ' . esc_html( $inc_label ) . '</div></div>';
				}
				if ( preg_match( '#Package Includes#i', $card ) ) {
					$card = preg_replace(
						'#(Package Includes\s*</div>\s*<div class="line-items row">)(.*?)(</div>\s*</div>)#is',
						'$1' . $items_html . '$3',
						$card,
						1
					);
				}
			}

			if ( ! is_string( $card ) ) {
				return $html_in;
			}
			return substr( $html_in, 0, $span[0] ) . $card . substr( $html_in, $span[1] + 6 );
		};

		// Priority 1 — In-Home packages.
		$html = $update_card(
			$html,
			'package-card-in-home-492',
			'Gold',
			'Gold offers basic obedience and loose-leash walking with the goal of a well-behaved dog at home and in public. Includes 5 private lessons and 6 months of group classes.',
			array( '5 private lessons', '6 months of group classes' ),
			array( 'Formal Heel', 'Heel' )
		);
		$html = $update_card(
			$html,
			'package-card-in-home-530',
			'Platinum',
			'Platinum offers advanced obedience and off-leash control, including formal Heel. Includes 8 private lessons, lifetime group classes, lifetime trainer support, and AKC Canine Good Citizen testing.',
			array( '8 private lessons', 'Lifetime group classes', 'Lifetime trainer support', 'AKC Canine Good Citizen testing' )
		);
		$html = $update_card(
			$html,
			'package-card-in-home-494',
			'Psychiatric Service Dog',
			'A psychiatric service dog provides aid in times of high anxiety, stress, and other psychiatric needs while maintaining exceptional obedience. Includes 12 private lessons and lifetime group classes.',
			array( '12 private lessons', 'Lifetime group classes' )
		);
		$html = $update_card(
			$html,
			'package-card-in-home-493',
			'Therapy Dog',
			'Therapy dogs volunteer alongside their handler to provide comfort in permitted settings. Includes 8 private lessons and lifetime group classes.',
			array( '8 private lessons', 'Lifetime group classes' )
		);
		$html = $update_card(
			$html,
			'package-card-in-home-536',
			'Personalized Autism Canine',
			'A personalized autism canine assists the handler and family with daily tasks and exceptional obedience. Includes 15 private lessons and lifetime group classes.',
			array( '15 private lessons', 'Lifetime group classes' )
		);
		$html = $update_card(
			$html,
			'package-card-in-home-557',
			'Puppy Gold',
			'Puppy Gold introduces your puppy to foundational obedience and good behavior. Includes 8 private lessons and 6 months of group classes.',
			array( '8 private lessons', '6 months of group classes' )
		);
		// Puppy Platinum: specify lifetime group classes (lesson count 11 vs 12 pending client confirmation).
		$html = $update_card(
			$html,
			'package-card-in-home-556',
			'Puppy Platinum',
			'Puppy Platinum builds a strong foundation toward advanced obedience and off-leash reliability, including lifetime group classes.',
			array( 'Lifetime group classes' )
		);

		// Priority 1 — In-Facility Camp packages.
		$html = $update_card(
			$html,
			'package-card-facility-492',
			'Gold Camp',
			'Gold Camp offers basic obedience and loose-leash walking through immersive day camp. Includes 5 camp days, 2 post-camp private lessons, and 6 months of group classes.',
			array( '5 camp days', '2 post-camp private lessons', '6 months of group classes' )
		);
		$html = $update_card(
			$html,
			'package-card-facility-530',
			'Platinum Camp',
			'Platinum Camp builds advanced obedience and off-leash control. Includes 10 camp days, 4 post-camp private lessons, lifetime group classes, lifetime trainer support, and AKC Canine Good Citizen testing.',
			array( '10 camp days', '4 post-camp private lessons', 'Lifetime group classes', 'Lifetime trainer support', 'AKC Canine Good Citizen testing' )
		);
		$html = $update_card(
			$html,
			'package-card-facility-494',
			'Psychiatric Service Dog Camp',
			'Psychiatric Service Dog Camp combines immersive camp training with private follow-up. Includes 15 camp days, 6 post-camp private lessons, and lifetime group classes.',
			array( '15 camp days', '6 post-camp private lessons', 'Lifetime group classes' )
		);
		$html = $update_card(
			$html,
			'package-card-facility-531',
			'Puppy Foundations Camp',
			'Puppy Foundations Camp introduces your puppy to foundational skills and socialization. Includes 5 camp days, 4 private in-home puppy lessons, and 6 months of group classes.',
			array( '5 camp days', '4 private in-home puppy lessons', '6 months of group classes' )
		);

		// Add Personalized Autism Canine Camp if missing from facility cards.
		if ( false === strpos( $html, 'id="package-card-facility-536"' ) && false !== ( $f494 = strpos( $html, 'id="package-card-facility-494"' ) ) ) {
			$col_open = strrpos( substr( $html, 0, $f494 ), '<div class="col-' );
			$col_span = false !== $col_open ? dte_html_div_span( $html, $col_open ) : null;
			if ( is_array( $col_span ) ) {
				$clone = substr( $html, $col_span[0], $col_span[1] + 6 - $col_span[0] );
				$clone = str_replace( 'package-card-facility-494', 'package-card-facility-536', $clone );
				$html  = substr( $html, 0, $col_span[1] + 6 ) . $clone . substr( $html, $col_span[1] + 6 );
				$html  = $update_card(
					$html,
					'package-card-facility-536',
					'Personalized Autism Canine Camp',
					'Personalized Autism Canine Camp combines immersive day camp with private handler lessons. Includes 15 camp days, 6 private lessons, and lifetime group classes.',
					array( '15 camp days', '6 private lessons', 'Lifetime group classes' )
				);
			}
		}
	}

	// Remove any leftover 16-class limit wording on Psychiatric Service Dog pages.
	$html = preg_replace( '#\bup to 16\s+(?:group\s+)?classes\b#i', 'lifetime group classes', $html );
	$html = is_string( $html ) ? $html : '';

	// 3) Reviews page fallback: add direct Google Reviews link when feed is empty.
	if ( ( $rest === 'about/reviews' || false !== strpos( $rest, 'reviews' ) ) && false === stripos( $html, 'dte-sa-reviews-fallback' ) ) {
		$fallback = '<div class="dte-sa-reviews-fallback text-center my-6">'
			. '<p class="mb-3">Read verified reviews from Dog Training Elite San Antonio clients on Google:</p>'
			. '<a class="btn btn-primary" href="https://search.google.com/local/reviews?placeid=ChIJZ9Nvu0H1XIYRYuHc1RytdCw" target="_blank" rel="noopener noreferrer">View San Antonio Google Reviews</a>'
			. '</div>';
		if ( preg_match( '#(<div\b[^>]*class="[^"]*(?:cl-reviews-full-3|reviews-list)[^"]*"[^>]*>|<div\b[^>]*id="[^"]*reviews[^"]*"[^>]*>|<section\b[^>]*class="[^"]*reviews[^"]*"[^>]*>)#i', $html ) ) {
			$html = preg_replace(
				'#(<div\b[^>]*class="[^"]*(?:cl-reviews-full-3|reviews-list)[^"]*"[^>]*>|<div\b[^>]*id="[^"]*reviews[^"]*"[^>]*>|<section\b[^>]*class="[^"]*reviews[^"]*"[^>]*>)#i',
				'$1' . $fallback,
				$html,
				1
			);
			$html = is_string( $html ) ? $html : '';
		}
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

	// Layout: ensure card images stay clipped inside their fixed-height box and never cover text.
	if ( false === stripos( $html, 'dte-slc-layout-fix' ) ) {
		$css = '<style id="dte-slc-layout-fix">'
			. '.wi-subnav-card-slider-1 .scroll-cols .page,.wi-content-cards .wi-subnav-card .page{position:relative;overflow:hidden}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page .img,.wi-content-cards .wi-subnav-card .page .img{position:relative;width:100%;overflow:hidden}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page .img picture,.wi-content-cards .wi-subnav-card .page .img picture{display:block;width:100%;height:100%}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page .img img,.wi-content-cards .wi-subnav-card .page .img img{width:100%;height:100%;object-fit:cover;display:block}'
			. '.wi-subnav-card-slider-1 .scroll-cols .page .details,.wi-content-cards .wi-subnav-card .details,.wi-content-cards .wi-subnav-card .content{position:relative;z-index:2;background:var(--light,#fff)}'
			. '.dte-package-star{color:#c9a227;font-size:2rem;display:inline-block;margin:.25rem 0}'
			. '.dte-popular-star{color:#fff;font-size:1rem;margin-right:.35rem}'
			. '</style>';
		$html = str_replace( '</head>', $css . '</head>', $html );
	}

	// Oakley Dec 15: remove discontinued Porter Way Park group class on all SLC pages (incl. facility-training).
	if ( false !== stripos( $html, 'Porter Way Park' ) && function_exists( 'dte_location_remove_class_cards_labeled' ) ) {
		$html = dte_location_remove_class_cards_labeled( $html, array( 'Porter Way Park' ) );
	}

	return $html;
}

/**
 * Indianapolis & Carmel/Fishers fixes (ticket Dec 2026 — Doug Pfaff).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest.
 * @return string
 */
function dte_location_apply_indianapolis_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( ! in_array( $slug, array( 'indianapolis', 'carmel-fishers', 'carmel', 'fishers' ), true ) ) {
		return $html;
	}

	// #1 Personal Protection — not offered (nav helper only).
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'Personal Protection' );
	}

	// #2 Leave-a-review: strip Arizona team leftover + point Book Online at location contact.
	if ( $rest === 'about/reviews/leave-a-review' || ( function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( '/' . $slug . '/' . $rest ) ) ) {
		if ( function_exists( 'dte_team_remove_named_cards' ) ) {
			$html = dte_team_remove_named_cards( $html, array( 'Neal Mestas', 'Karen', 'Azure', 'Alexa' ) );
		}
		if ( function_exists( 'dte_location_strip_az_leave_review_team' ) ) {
			$html = dte_location_strip_az_leave_review_team( $html );
		}
		foreach ( array( 'Neal Mestas', 'Azure', 'Alexa' ) as $az_name ) {
			if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
				$html = dte_location_strip_named_team_blocks( $html, $az_name );
			}
		}
		if ( false !== stripos( $html, 'Neal Mestas' ) || false !== stripos( $html, 'DTE Arizona' ) || false !== stripos( $html, 'Arizona DTE' ) ) {
			if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
				$html = dte_location_strip_named_team_blocks( $html, 'Karen' );
			}
		}
		$html = preg_replace( '#Owner\s*&\s*Trainer\s*-\s*DTE Arizona#i', '', $html );
		$html = is_string( $html ) ? $html : '';
	}

	// #7 Broken Book Online scheduler (HTTP 503): route Book Online buttons to location Contact page.
	$contact = '/' . rawurlencode( $slug ) . '/contact';
	$html    = preg_replace(
		'~<a\b[^>]*\bhref=(["\'])#\1[^>]*\bdata-bs-target=(["\'])#scheduler\2[^>]*>~i',
		'<a class="option" href="' . esc_attr( $contact ) . '">',
		$html
	);
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace(
		'~(<a\b[^>]*\bhref=(["\']))(?:#|[^"\']*phoenix[^"\']*)\2([^>]*>\s*Book Online\s*</a>)~i',
		'$1' . $contact . '$2$3',
		$html
	);
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace(
		'#<button\b[^>]*>\s*Book Online\s*</button>#i',
		'<a class="btn btn-primary" href="' . esc_attr( $contact ) . '">Book Online</a>',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// #4 Sonia Padjen removal on any team block.
	if ( function_exists( 'dte_team_remove_named_cards' ) ) {
		$html = dte_team_remove_named_cards( $html, array( 'Sonia Padjen' ) );
	}
	if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
		$html = dte_location_strip_named_team_blocks( $html, 'Sonia Padjen' );
	}

	// #11 Current facility photo (468 Gradle Dr.jpg).
	$fac_img = trailingslashit( get_template_directory_uri() ) . 'assets/images/facilities/468-gradle-dr.jpg';
	$html    = str_replace(
		array(
			'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/facilities/indianapolis/webp/indianapolis-facility-29.webp',
			'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/facilities/indianapolis/indianapolis-facility-29.jpg',
			'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/facilities/dallas/webp/dallas-facility-35.webp',
			'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/facilities/dallas/dallas-facility-35.jpg',
		),
		$fac_img,
		$html
	);

	// #14 Remove redirecting Classical Conditioning links on Obedience pages.
	if ( false !== stripos( $html, 'classical-conditioning' ) ) {
		$html = preg_replace(
			'#<a\b[^>]*href="[^"]*classical-conditioning[^"]*"[^>]*>\s*Learn More\b.*?</a>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'#<a\b[^>]*href="[^"]*classical-conditioning[^"]*"[^>]*>(.*?)</a>#is',
			'$1',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// #5, #8, #10, #17-#35: Facility address, pricing language, Elite Training Camp, and typos.
	$html = str_ireplace(
		array(
			'Dog Training Elite Facility Carmel / FIshers',
			'9745 Randall Drive<br /> Suite 120<br /> Carmel , IN, 46280',
			'9745 Randall Drive, Suite 120, Carmel, IN 46280',
			'9745 Randall Drive',
			'9745+Randall',
			'9745%20Randall',
			'Suite 120',
			'46280',
			'Call for Pricing',
			'*Prices and package details are non-transferable to other DTE locations or new management. May require purchase of additional training equipment.',
			'*Prices and package details are non-transferable to other DTE locations or new management.',
			'day camp',
			'Hoisier',
			'eastside',
			'Tom, live',
			'Carmel , IN',
			'Indianapolis , IN',
			'Enter Your Zipcode to See Local Packages',
			'service updates.Message',
			'Messaging Terms.Consent',
			'Nondangerous',
			'godlen retriever',
			'recieving',
			'recieiving',
			'well-manered',
			'behaviorial',
			'retreivers',
			'A goup of dogs',
			'german sheperd',
			'obediant',
			'An golden retriever',
			'recieve',
			'ausie',
			'autsim',
			'german shepard',
			'german shephard',
			'labrado ',
			'goldendoolde',
			'serivce',
		),
		array(
			'Dog Training Elite Facility, 468 Gradle Drive, Suite 100, Carmel, IN 46032',
			'468 Gradle Drive<br /> Suite 100<br /> Carmel, IN 46032',
			'468 Gradle Drive, Suite 100, Carmel, IN 46032',
			'468 Gradle Drive',
			'468+Gradle',
			'468%20Gradle',
			'Suite 100',
			'46032',
			'Call for Details',
			'',
			'',
			'Elite Training Camp',
			'Hoosier',
			'east side',
			'Tom live',
			'Carmel, IN',
			'Indianapolis, IN',
			'Enter Your ZIP Code to See Local Packages',
			'service updates. Message',
			'Messaging Terms. Consent',
			'Non-dangerous',
			'golden retriever',
			'receiving',
			'receiving',
			'well-mannered',
			'behavioral',
			'retrievers',
			'A group of dogs',
			'German Shepherd',
			'obedient',
			'A golden retriever',
			'receive',
			'Aussie',
			'autism',
			'German Shepherd',
			'German Shepherd',
			'Labrador ',
			'Goldendoodle',
			'service',
		),
		$html
	);

	// #14 Carmel/Fishers: ensure Facebook review option on leave-a-review if missing.
	if ( 'carmel-fishers' === $slug && ( $rest === 'about/reviews/leave-a-review' || ( function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( '/' . $slug . '/' . $rest ) ) ) ) {
		if ( false === stripos( $html, 'Review us on Facebook' ) && false !== stripos( $html, 'dte-leave-review-google' ) ) {
			$fb_btn = ' <a class="review-option" href="https://www.facebook.com/dogtrainingeliteindianapolis/reviews" rel="nofollow noopener" target="_blank">Review us on Facebook</a>';
			$html   = preg_replace( '#(<a\b[^>]*class="[^"]*dte-leave-review-google[^"]*"[^>]*>.*?</a>)#is', '$1' . $fb_btn, $html, 1 );
			$html   = is_string( $html ) ? $html : '';
		}
	}

	return $html;
}

/**
 * Rhode Island (/providence) pricing updates (ticket Dec 2026 — Dan Sanderson).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest.
 * @return string
 */
function dte_location_apply_providence_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( ! in_array( $slug, array( 'providence', 'rhode-island' ), true ) ) {
		return $html;
	}
	if ( false === strpos( $html, 'package-card-' ) ) {
		return $html;
	}

	$prices = array(
		'package-card-in-home-492' => '$1,995', // Gold
		'package-card-in-home-530' => '$2,795', // Platinum
		'package-card-in-home-493' => '$3,395', // Therapy Dog
		'package-card-in-home-533' => '$2,795', // Emotional Support Animal
		'package-card-in-home-494' => '$3,995', // Psychiatric Service Dog
	);

	foreach ( $prices as $card_id => $price_label ) {
		$pos = strpos( $html, 'id="' . $card_id . '"' );
		if ( false === $pos ) {
			continue;
		}
		$next     = strpos( $html, 'id="package-card-', $pos + 20 );
		$end      = ( false !== $next ) ? $next : min( strlen( $html ), $pos + 6000 );
		$card     = substr( $html, $pos, $end - $pos );
		$new_card = preg_replace_callback(
			'#<div\b[^>]*class=["\']price["\'][^>]*>.*?</div>|<a\b[^>]*class="[^"]*call-link[^"]*"[^>]*>\s*Call for Pricing\s*</a>#is',
			function () use ( $price_label ) {
				return '<div class="price">' . esc_html( $price_label ) . '</div>';
			},
			$card,
			1
		);
		if ( is_string( $new_card ) && $new_card !== $card ) {
			$html = substr( $html, 0, $pos ) . $new_card . substr( $html, $end );
		}
	}

	return $html;
}

/**
 * Build a minimal package card matching Oak's .wi-package-card-alt markup.
 *
 * @param string $card_id Card DOM id.
 * @param string $title   Package title.
 * @param string $desc    Short description.
 * @param string $price   Formatted price.
 * @return string
 */
function dte_location_gc_package_card_html( $card_id, $title, $desc, $price ) {
	return '<div class="col-lg-6 col-12 scroll-cols" role="tabpanel" tabindex="0"> '
		. '<div id="' . esc_attr( $card_id ) . '" class="wi-package-card-alt"> '
		. '<div class="package-icon"> <i class="fa-solid fa-star dte-package-star" aria-hidden="true"></i> </div> '
		. '<div class="headings"> <h3 class="h5 package-name"> ' . esc_html( $title ) . ' </h3> <div class="subheading empty-check-d-none"> </div> </div> '
		. '<p class="package-description"> ' . esc_html( $desc ) . ' </p> '
		. '<div class="price-details"> <div class="price">' . esc_html( $price ) . '</div> <div class="price-disclaimer non-pricing empty-d-none-check"> </div> </div> '
		. '</div> </div> ';
}

/**
 * Greater Cleveland pricing updates (ticket Dec 2026 — Josh Lopez).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest.
 * @return string
 */
function dte_location_apply_greater_cleveland_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( 'greater-cleveland' !== $slug ) {
		return $html;
	}

	if ( false !== strpos( $html, 'package-card-' ) ) {

	$prices = array(
		'package-card-in-home-530'  => '$2,795',
		'package-card-in-home-492'  => '$1,995',
		'package-card-facility-530' => '$3,295',
		'package-card-facility-492' => '$2,495',
		'package-card-in-home-494'  => '$3,795',
		'package-card-in-home-493'  => '$3,175',
		'package-card-facility-494' => '$5,625',
		'package-card-facility-493' => '$3,795',
	);

	foreach ( $prices as $card_id => $price_label ) {
		$pos = strpos( $html, 'id="' . $card_id . '"' );
		if ( false === $pos ) {
			continue;
		}
		$next = strpos( $html, 'id="package-card-', $pos + 20 );
		$end  = ( false !== $next ) ? $next : min( strlen( $html ), $pos + 6000 );
		$card = substr( $html, $pos, $end - $pos );
		$new_card = preg_replace_callback(
			'#<a\b[^>]*class="[^"]*call-link[^"]*"[^>]*>\s*Call for Pricing\s*</a>#i',
			function () use ( $price_label ) {
				return '<div class="price">' . esc_html( $price_label ) . '</div>';
			},
			$card,
			1
		);
		if ( is_string( $new_card ) && $new_card !== $card ) {
			$html = substr( $html, 0, $pos ) . $new_card . substr( $html, $end );
		}
	}

	// Add the 3 missing GC packages from Josh's pricing list.
	if ( function_exists( 'dte_html_div_span' ) ) {
		$append_cards = array(
			array(
				'after' => 'package-card-in-home-492',
				'id'    => 'package-card-in-home-gc-silver',
				'title' => 'Silver',
				'desc'  => 'Foundational in-home obedience training tailored to your dog and family.',
				'price' => '$1,445',
			),
			array(
				'after' => 'package-card-in-home-535',
				'id'    => 'package-card-in-home-gc-medical-alert',
				'title' => 'Medical Alert Service Dog',
				'desc'  => 'Customized in-home medical alert service dog training tailored to your specific health and safety needs.',
				'price' => '$8,600',
			),
			array(
				'after' => 'package-card-facility-493',
				'id'    => 'package-card-facility-gc-autism',
				'title' => 'Personalized Autism',
				'desc'  => 'In-facility camp training for a personalized autism service dog tailored to support your family.',
				'price' => '$4,795',
			),
		);
		foreach ( $append_cards as $item ) {
			if ( false !== strpos( $html, 'id="' . $item['id'] . '"' ) ) {
				continue;
			}
			$pos = strpos( $html, 'id="' . $item['after'] . '"' );
			if ( false === $pos ) {
				continue;
			}
			$col_open = strrpos( substr( $html, 0, $pos ), '<div class="col-lg-6' );
			if ( false === $col_open ) {
				continue;
			}
			$span = dte_html_div_span( $html, $col_open );
			if ( ! $span ) {
				continue;
			}
			$insert_at = $span[1] + strlen( '</div>' );
			$card_html = dte_location_gc_package_card_html( $item['id'], $item['title'], $item['desc'], $item['price'] );
			$html      = substr( $html, 0, $insert_at ) . $card_html . substr( $html, $insert_at );
		}
	}
	} // End package-card- pricing updates.

	$rest_norm = trim( (string) $rest, '/' );

	// 1) Contact & Locations address fixes: replace Mesa/Phoenix/AZ addresses with 23150 Lorain Rd, North Olmsted, OH 44070.
	$html = preg_replace(
		'#2909 S Dobson Rd\s*<br\s*/?>\s*(?:<div[^>]*>\s*Unit 15\s*<br\s*/?>\s*</div>\s*)?(?:Suite 15\s*<br\s*/?>\s*)?Mesa,\s*AZ\s*85202#is',
		'23150 Lorain Rd<br /> North Olmsted, OH 44070',
		$html
	);
	$html = is_string( $html ) ? $html : '';
	$html = str_ireplace(
		array(
			'2909 S Dobson Rd, Unit 15, Mesa, AZ 85202',
			'2909 S Dobson Rd Suite 15<br /> Mesa, AZ 85202',
			'20 E Thomas Road. Suite 2200<br /> Greater Cleveland, OH 85012',
			'20 E Thomas Road, Suite 2200, Greater Cleveland, OH 85012',
			'3853 E Derringer Way <br /> Gilbert, AZ 85248',
			'7272 E. Indian School Road Suite 540<br /> Scottsdale, AZ 85251',
			'{chunk:address_check}',
			'{/chunk:address_check}',
		),
		array(
			'23150 Lorain Rd, North Olmsted, OH 44070',
			'23150 Lorain Rd<br /> North Olmsted, OH 44070',
			'23150 Lorain Rd<br /> North Olmsted, OH 44070',
			'23150 Lorain Rd, North Olmsted, OH 44070',
			'23150 Lorain Rd<br /> North Olmsted, OH 44070',
			'23150 Lorain Rd<br /> North Olmsted, OH 44070',
			'',
			'',
		),
		$html
	);

	// 2) Locations page (/greater-cleveland/locations): remove AZ studio cards/rows, promote Locations H1, and dedupe 2150 W 117 St.
	if ( $rest_norm === 'locations' ) {
		foreach ( array( 'Dog Training Elite Gilbert', 'Dog Training Elite Mesa', 'Dog Training Elite Scottsdale', 'Arizona - Gilbert', 'Arizona - Scottsdale', 'Arizona - Mesa' ) as $az_loc ) {
			if ( function_exists( 'dte_location_remove_blocks_containing' ) ) {
				$html = dte_location_remove_blocks_containing( $html, $az_loc, 'div' );
			}
		}
		if ( false !== stripos( $html, '23150 Lorain Rd' ) && false !== stripos( $html, '2150 W 117 St' ) && function_exists( 'dte_location_remove_blocks_containing' ) ) {
			$html = dte_location_remove_blocks_containing( $html, '2150 W 117 St', 'div' );
		}
		$html = preg_replace( '#<h2([^>]*)>\s*Locations\s*</h2>#i', '<h1$1>Locations</h1>', $html, 1 );
		$html = is_string( $html ) ? $html : '';
		$html = str_ireplace(
			array( 'href="/gilbert"', 'href="/mesa"', 'href="/scottsdale"' ),
			'href="/greater-cleveland"',
			$html
		);
	}

	// 2b) Pricing page (/greater-cleveland/pricing): single H1 and hide empty Personal Protection section.
	if ( $rest_norm === 'pricing' ) {
		$html = preg_replace(
			'#<h1([^>]*)>\s*(PROFESSIONAL DOG TRAINING IN GREATER CLEVELAND, OH)\s*</h1>#i',
			'<h2$1>$2</h2>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace_callback(
			'#<section\b[^>]*id=["\']package-category-personal-protection["\'][^>]*>.*?</section>#is',
			static function ( $m ) {
				return ( false === stripos( $m[0], 'package-card-' ) ) ? '' : $m[0];
			},
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 3) Rewrite /cleveland links -> /greater-cleveland (preserving /greater-cleveland).
	$html = preg_replace(
		'#(href=["\'](?:https?://(?:www\.)?dogtrainingelite\.com)?)/cleveland(?=/|["\'])#i',
		'$1/greater-cleveland',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// 4) Accessibility & Privacy Policy fixes.
	$html = str_ireplace(
		array( '480-277-6659', 'tel:4802776659', 'Updated: October 2022', 'Learn howDog Training Elite', 'Dog Training Elite in Cleveland Metro', 'Dog Training Elite Northeast Ohio' ),
		array( '216-677-5673', 'tel:2166775673', 'Updated: December 2026', 'Learn how Dog Training Elite', 'Dog Training Elite Greater Cleveland', 'Dog Training Elite Greater Cleveland' ),
		$html
	);
	$html = preg_replace( '#(?<!\d)16-677-5673#', '216-677-5673', $html );
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace( '#tel:166775673\b#', 'tel:2166775673', $html );
	$html = is_string( $html ) ? $html : '';
	$html = preg_replace(
		'#or email our team at\s+(?:with\b|at\b)?#i',
		'or email our team at josh@dogtrainingelite.com ',
		$html
	);
	$html = is_string( $html ) ? $html : '';
	if ( $rest_norm === 'privacy-policy' ) {
		$html = preg_replace(
			'#href=["\'](?:https?://(?:www\.)?dogtrainingelite\.com)?/contact/?["\']#i',
			'href="/greater-cleveland/contact"',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// 5) Strip Arizona trainer blocks & fix Phoenix/Arizona wording, SEO/breadcrumbs, typos, and empty links.
	if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
		foreach ( array( 'Neal Mestas', 'Karen-arizona', 'Azure', 'Alexa' ) as $az_trainer ) {
			if ( false !== stripos( $html, $az_trainer ) ) {
				$html = dte_location_strip_named_team_blocks( $html, $az_trainer );
			}
		}
	}
	$html = str_ireplace(
		array(
			'Greater Cleveland AZ',
			'Phoenix, AZ',
			'families in the Phoenix community',
			'Phoenix In House Puppy Training',
			'Phoenix In-House Puppy & Dog Training',
			'Phoenix In-House Puppy &amp; Dog Training',
			'Phoenix Command Dog Training',
			'Phoenix Dog Agility Trainers',
			'Phoenix Autism Service Dog Training',
			'How to Stop Puppy Biting Phoenix',
			'joined our Arizona DTE family',
			'DTE Arizona',
			'Painsville',
			'you pup',
			'a agility trainer',
			'german shepherd gottraining',
			'Come, down, loose-leash walking, and down',
			'Dog Training Elite Greater Cleveland - "',
			'https://www.dogtrainingelite.com/phoenix',
			'https://dogtrainingelite.com/phoenix',
			'https://www.facebook.com/dogtrainingelitephoenix',
			'https://www.instagram.com/dte.arizona/',
			'"/phoenix/',
			'"/phoenix"',
		),
		array(
			'Greater Cleveland, OH',
			'Greater Cleveland, OH',
			'families in the Greater Cleveland community',
			'Greater Cleveland In-House Puppy Training',
			'Greater Cleveland In-House Puppy & Dog Training',
			'Greater Cleveland In-House Puppy &amp; Dog Training',
			'Greater Cleveland Command Dog Training',
			'Greater Cleveland Dog Agility Trainers',
			'Greater Cleveland Autism Service Dog Training',
			'How to Stop Puppy Biting Greater Cleveland',
			'joined our Greater Cleveland DTE family',
			'DTE Greater Cleveland',
			'Painesville',
			'your pup',
			'an agility trainer',
			'German Shepherd got training',
			'Come, sit, down, and loose-leash walking',
			'Dog Training Elite Greater Cleveland"',
			'https://www.dogtrainingelite.com/greater-cleveland',
			'https://dogtrainingelite.com/greater-cleveland',
			'https://www.facebook.com/DogTrainingEliteGreaterCleveland',
			'https://www.instagram.com/dogtrainingelitegcleveland/',
			'"/greater-cleveland/',
			'"/greater-cleveland"',
		),
		$html
	);
	$html = preg_replace( '#\bPhoenix\b#i', 'Greater Cleveland', $html );
	$html = is_string( $html ) ? $html : '';

	// 6) Broken / empty links (Payment Options & See Training Packages).
	$html = preg_replace(
		'#(<a\b[^>]*?)href=["\'](?:\#|)["\']([^>]*>\s*(?:Payment Options|See Training Packages|Learn More)\s*</a>)#i',
		'$1href="/greater-cleveland/pricing"$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// 7) Gallery & Instagram feed (/greater-cleveland/about/gallery): replace with local @dogtrainingelitegcleveland Instagram photos.
	if ( $rest_norm === 'about/gallery' && ( false !== stripos( $html, '<div class="gallery">' ) || false !== stripos( $html, 'wi-instagram-tiles-1' ) ) ) {
		$gc_gallery_base = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/greater-cleveland-gallery/';
		$gc_ig_posts     = array(
			array( 'DhNsitKidVV', 'https://www.instagram.com/p/DhNsitKidVV/', 'Dog Training Elite Greater Cleveland photo' ),
			array( 'DhGSwT5JX_b', 'https://www.instagram.com/p/DhGSwT5JX_b/', 'Collie training by Dog Training Elite Greater Cleveland' ),
			array( 'DhAzU5uBkn1', 'https://www.instagram.com/reel/DhAzU5uBkn1/', 'Dog Training Elite Greater Cleveland reel' ),
			array( 'DhAy4hzh1cu', 'https://www.instagram.com/reel/DhAy4hzh1cu/', 'Mastiff and collie training by Dog Training Elite Greater Cleveland' ),
			array( 'DhAyGwoh5gU', 'https://www.instagram.com/reel/DhAyGwoh5gU/', 'Collie training reel by Dog Training Elite Greater Cleveland' ),
			array( 'DhAxcPJh6xz', 'https://www.instagram.com/reel/DhAxcPJh6xz/', 'Dog Training Elite Greater Cleveland reel' ),
			array( 'Dg-dopuAbM4', 'https://www.instagram.com/reel/Dg-dopuAbM4/', 'Service dog training by Dog Training Elite Greater Cleveland' ),
			array( 'Dg8J4aHmmpj', 'https://www.instagram.com/p/Dg8J4aHmmpj/', 'Collie training by Dog Training Elite Greater Cleveland' ),
			array( 'Dg5d4XZhGuW', 'https://www.instagram.com/reel/Dg5d4XZhGuW/', 'Dog Training Elite Greater Cleveland training reel' ),
			array( 'DWXX_JGp22X', 'https://www.instagram.com/reel/DWXX_JGp22X/', 'Video by Dog Training Elite Greater Cleveland' ),
			array( 'DWXXl5FpC8M', 'https://www.instagram.com/reel/DWXXl5FpC8M/', 'Video by Dog Training Elite Greater Cleveland' ),
			array( 'DVyKYm4DgTy', 'https://www.instagram.com/reel/DVyKYm4DgTy/', 'Video by Dog Training Elite Greater Cleveland' ),
		);
		$gal_pos = stripos( $html, '<div class="gallery">' );
		if ( false !== $gal_pos && function_exists( 'dte_html_div_span' ) ) {
			$span = dte_html_div_span( $html, $gal_pos );
			if ( $span ) {
				$gal_items = '';
				foreach ( $gc_ig_posts as $p ) {
					$img_url    = esc_url( $gc_gallery_base . $p[0] . '.jpg' );
					$alt_attr   = esc_attr( $p[2] );
					$gal_items .= '<a href="' . $img_url . '" data-fancybox="images" class="item"><img alt="' . $alt_attr . '" src="' . $img_url . '" /></a>';
				}
				$html = substr( $html, 0, $span[0] ) . $gal_items . substr( $html, $span[1] );
			}
		}
		if ( false !== stripos( $html, 'wi-instagram-tiles-1' ) ) {
			$ig_tiles = '';
			foreach ( array_slice( $gc_ig_posts, 0, 8 ) as $p ) {
				$img_url   = esc_url( $gc_gallery_base . $p[0] . '.jpg' );
				$post_url  = esc_url( $p[1] );
				$alt_attr  = esc_attr( $p[2] );
				$ig_tiles .= '<div class="col-lg-3 col-6"><a class="post" href="' . $post_url . '" target="_blank" rel="nofollow"><img data-skip-webp alt="' . $alt_attr . '" src="' . $img_url . '" /><div class="button"><div class="btn btn-primary"><i class="fa-brands fa-instagram"></i><span>Read Post</span></div></div></a></div>';
			}
			$replaced = preg_replace(
				'#(<div[^>]*\bwi-instagram-tiles-1\b[^>]*>).*?(</div>\s*(?:<div\b[^>]*>\s*){1,3}<a\b[^>]*>\s*See More on Instagram)#is',
				'$1' . $ig_tiles . '$2',
				$html,
				1,
				$ig_count
			);
			if ( is_string( $replaced ) && $ig_count > 0 ) {
				$html = $replaced;
			}
		}
	}

	return $html;
}

/**
 * True when this location row belongs to Northeast Wisconsin (/green-bay).
 *
 * @param array<string, mixed> $location Location row.
 * @return bool
 */
function dte_location_is_green_bay_market( $location ) {
	if ( ! is_array( $location ) ) {
		return false;
	}
	$family = array( 'green-bay', 'northeast-wisconsin', 'gb-appleton' );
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
	if ( ! empty( $location['name'] ) && false !== stripos( (string) $location['name'], 'northeast wisconsin' ) ) {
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
 * Current Northeast Wisconsin roster from Meet the Team (for Leave a Review).
 *
 * @return array<int, array<string, mixed>>
 */
function dte_location_green_bay_team_members() {
	$base = 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/team/locations/northeast-wisconsin/';

	return array(
		array(
			'id'         => 'gb_team_24_397',
			'name'       => 'Ramiro Rodriguez',
			'title'      => 'Owner & Lead Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'ramiro.jpg',
			'paragraphs' => array(
				'Ramiro Rodriguez is the owner and head trainer at Dog Training Elite - Green Bay / Appleton. Ramiro spent most of his career in supply chain, computer programming, technology and also served 13 years in the Army Reserve as an Officer. Ramiro grew up in Neenah, WI and always had animals including dogs, turtles, and even a rabbit. After 10 years in corporate America, Ramiro decided that he wanted a more fulfilling career in training dogs.',
				'When Ramiro is not training dogs he loves spending time with his wife and kids, Stephany, Vincent and Layla. He also loves golfing, hunting, going up north to the cabin. Ramiro and his wife have three dogs Wally, Pepper and Caddie.',
			),
		),
		array(
			'id'         => 'gb_team_24_398',
			'name'       => 'Stephany Rodriguez',
			'title'      => 'Facility Manager & Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'stephany-rodriguez.jpg',
			'paragraphs' => array(
				"Stephany Rodriguez is the head of Operations and Trainer for Dog Training Elite for Green Bay / Appleton. Stephany's passion for animals began at a young age. She grew up on a dairy farm in rural Wisconsin caring for cows, cats, dogs, chickens, and goats. After helping on her family farm for over a decade, Stephany pursued a career in the Military and has been serving since 2005.",
				'Stephany worked as a civilian in the Army Reserve for 9 years before transitioning to pursue a career with Dog Training Elite alongside her husband Ramiro. When not working, Stephany loves hanging out with her husband and two kids Vincent and Layla. She is also passionate about getting involved in her community, golfing, fitness, and spending time with her fur babies Wally, Pepper, and Caddie.',
			),
		),
		array(
			'id'         => 'gb_team_24_555',
			'name'       => 'Marcy Heiman',
			'title'      => 'Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'marcy-heiman.jpg',
			'paragraphs' => array(
				'After almost a decade of production work Marcy realized she wanted to have a more purposeful career. Her passion for caring for animals started at a young age, but really blossomed after owning her first dog! In 2021, she pursued fostering for a local rescue. Since then, Marcy has fostered over 200 dogs of all sizes, breeds, and ages. With the knowledge and experience she gained working in rescue; Marcy followed her dream and pursued a career with Dog Training Elite as a trainer.',
				'Although her life revolves around taking care of her own four dogs and endless amounts of fosters; Marcy also enjoys crafting, hiking, reading, and photography.',
			),
		),
		array(
			'id'         => 'gb_team_24_983',
			'name'       => 'Hannah Randall',
			'title'      => 'Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'hannah-vanilla.jpg',
			'paragraphs' => array(
				"Hannah's passion for dogs and dog training began when she got her first dog, Chai, an Alaskan Malamute. Within just a few days, it became clear that Chai needed training. As they progressed through their training, Hannah's confidence grew, and their bond strengthened. This experience ignited a long-lasting fascination with dog training.",
				"Hannah's background in healthcare as a CNA and surgical technologist has nurtured her love for learning and empathy. However, her love for working with dogs has only deepened over the years. To further her knowledge, she is currently pursuing a master's degree in Animal Science and Behavior, with an expected graduation at the end of the year.",
				'In her spare time, Hannah daydreams about which dog breed to get next, researches online certifications in canine and healthcare-related training, and practices competitive obedience for rally courses with her chocolate lab, Vanilla. She also enjoys participating in yoga, volunteering in the community with therapy work alongside Vanilla, and engaging in any activity that allows her to experience life to the fullest.',
			),
		),
		array(
			'id'         => 'gb_team_24_1075',
			'name'       => 'Larissa Sobiek',
			'title'      => 'Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'larissa-s-wisconsin.jpg',
			'paragraphs' => array(
				"Larissa's love for animals began at a very young age. Growing up, she was always eager to learn everything she could about dogs, cats, horses, and small animals. From early on, Larissa knew she wanted to work with animals and never pictured herself doing anything else.",
				'Her passion for dog training truly blossomed when she got her first dog, Zero. As a teenager, she took on the challenge of training him herself to be her service dog—an experience that sparked a deep interest in canine behavior and communication.',
				"As her journey continued, Larissa discovered Dog Training Elite and immediately jumped at the opportunity to help others build stronger communication and connections with their dogs. When she's not working, Larissa enjoys hiking and exploring with her boyfriend and their two dogs, Zero and Salem. She also loves fitness, practicing yoga, or simply relaxing at home with a good book.",
			),
		),
		array(
			'id'         => 'gb_team_24_1088',
			'name'       => 'Mitch Kiel',
			'title'      => 'Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'mitch-zena.jpg',
			'paragraphs' => array(
				'Mitch grew up on a family farm in Wisconsin, where his love for animals began. When his first dog—an Australian Cattle Dog named April—was unexpectedly dropped off at the farm one evening, it sparked a lifelong passion for working with dogs. From an early age, Mitch knew he wanted to build a future helping dogs and their owners thrive.',
				"After 15 years in construction working in roofing, precast concrete, and residential home building, Mitch chose to pursue what he loves most. He's proud to be part of Dog Training Elite Northeast Wisconsin, where he combines his strong work ethic with his passion for helping dogs and their families succeed.",
				'Outside of training, Mitch enjoys jiu-jitsu, spending time with his niece and nephew, and is dedicated to continuing to grow as a trainer to help clients and their pups live their best lives together.',
			),
		),
		array(
			'id'         => 'gb_team_24_1109',
			'name'       => 'Tina Tisch',
			'title'      => 'Trainer | Dog Training Elite Northeast Wisconsin',
			'photo'      => $base . 'tina.jpg',
			'paragraphs' => array(
				'Tina is a lifelong dog lover who graduated from UW–La Crosse with a degree in Community Health Education, driven by a passion for improving the well-being of others.',
				'Her journey into dog training began after her family rescued an English Setter with bite and aggression challenges. Working alongside a professional trainer sparked her interest in canine behavior, communication, and the powerful bond between dogs and their owners.',
				'Today, Tina combines her background in health education with her love for dogs to help clients build confident, well-behaved companions. With additional experience as a dental assistant, she brings strong communication and customer care skills to every training experience—ensuring each client feels supported, understood, and confident throughout the process.',
				'In her free time, Tina enjoys spending time with her niece and nephews, playing soccer, and working on puzzles.',
			),
		),
	);
}

/**
 * Replace the inherited Arizona roster on /green-bay/about/reviews/leave-a-review
 * with Northeast Wisconsin trainers from Meet the Team.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_green_bay_replace_leave_review_team( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	if ( false === strpos( $html, 'id="gb_team_24_397"' ) && false !== stripos( $html, 'wi-team-cards-slider-1' ) && function_exists( 'dte_html_div_span' ) ) {
		$cards_html = '';
		$bios_html  = '';
		foreach ( dte_location_green_bay_team_members() as $member ) {
			$alt        = esc_attr( $member['name'] . ' - ' . $member['title'] );
			$src        = esc_url( $member['photo'] );
			$bid        = esc_attr( $member['id'] );
			$cards_html .= '<div class="col-lg-3 col-md-5 col-sm-10 col-11 scroll-cols" role="tabpanel" tabindex="0">'
				. '<button data-fancybox="team" data-src="#' . $bid . '" class="item">'
				. '<picture><img alt="' . $alt . '" src="' . $src . '" class="img" style="object-position:top" decoding="async" /></picture>'
				. '<div class="name-wrapper wrapping-display-name"><div class="name">' . esc_html( $member['name'] ) . '</div></div>'
				. '</button></div>';

			$p_html = '';
			foreach ( $member['paragraphs'] as $para ) {
				$p_html .= '<p>' . esc_html( $para ) . '</p>';
			}
			$bios_html .= '<div class="wi-team-cards-slider-bio container" data-move-to-body id="' . $bid . '">'
				. '<div class="row"><div class="col-lg-4 mb-lg-0 mb-10"><div class="img">'
				. '<picture><img style="object-position:top" alt="' . $alt . '" src="' . $src . '" decoding="async" /></picture>'
				. '</div></div><div class="col-lg-8">'
				. '<h5 class="text-primary mb-1 text-lg-start text-center">' . esc_html( $member['name'] ) . '</h5>'
				. '<h5 class="sub text-primary mb-5 text-lg-start text-center">' . esc_html( $member['title'] ) . '</h5>'
				. '<div class="content mb-4">' . $p_html . '</div>'
				. '<a class="btn btn-primary" data-fancybox-close>Close</a>'
				. '</div></div></div>';
		}

		// Replace the <div class="row slider"> inner HTML inside .wi-team-cards-slider-1.
		$wrap_pos = strpos( $html, 'class="container wi-team-cards-slider-1"' );
		if ( false !== $wrap_pos ) {
			$row_pos = strpos( $html, '<div class="row slider">', $wrap_pos );
			if ( false !== $row_pos && ( $row_pos - $wrap_pos ) < 4000 ) {
				$span = dte_html_div_span( $html, $row_pos );
				if ( $span ) {
					$html = substr( $html, 0, $span[0] ) . $cards_html . substr( $html, $span[1] );
				}
			}
		}

		// Remove the 4 Arizona slider bio modals and insert Green Bay bios once.
		$bios_inserted = false;
		foreach ( array( '24_139', '24_427', '24_389', '24_608' ) as $az_id ) {
			$bpos = strpos( $html, 'id="' . $az_id . '"' );
			if ( false === $bpos ) {
				continue;
			}
			$div_open = strrpos( substr( $html, 0, $bpos ), '<div' );
			if ( false === $div_open ) {
				continue;
			}
			$span = dte_html_div_span( $html, $div_open );
			if ( ! $span || ( $span[1] - $div_open ) > 12000 ) {
				continue;
			}
			$replacement = $bios_inserted ? '' : $bios_html;
			$bios_inserted = true;
			$html = substr( $html, 0, $div_open ) . $replacement . substr( $html, $span[1] + 6 );
		}
		if ( ! $bios_inserted ) {
			$cta_pos = strpos( $html, '/green-bay/about/meet-trainers' );
			if ( false !== $cta_pos ) {
				$sec_close = stripos( $html, '</section>', $cta_pos );
				if ( false !== $sec_close ) {
					$html = substr( $html, 0, $sec_close ) . $bios_html . substr( $html, $sec_close );
				}
			}
		}

		if ( false === strpos( $html, 'id="dte-gb-leave-team-style"' ) ) {
			$css = '<style id="dte-gb-leave-team-style">.wi-team-cards-slider-bio{display:none!important}.fancybox-content.wi-team-cards-slider-bio{display:block!important;background:#fff!important;padding:1.5rem!important;max-width:920px!important}</style>';
			$head = stripos( $html, '</head>' );
			if ( false !== $head ) {
				$html = substr( $html, 0, $head ) . $css . substr( $html, $head );
			}
		}
	}

	// Defensive cleanup: never allow Arizona trainer leftovers to survive.
	foreach ( array( 'Neal Mestas', 'Azure', 'Alexa' ) as $az_name ) {
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, $az_name );
		}
	}
	if ( false !== stripos( $html, 'Neal Mestas' ) || false !== stripos( $html, 'DTE Arizona' ) ) {
		if ( function_exists( 'dte_location_strip_named_team_blocks' ) ) {
			$html = dte_location_strip_named_team_blocks( $html, 'Karen' );
		}
	}

	return $html;
}

/**
 * Replace one line-item-group list inside a package card slice using balanced div bounds.
 *
 * @param string             $card      Package card HTML.
 * @param string             $heading   Heading text (e.g. "Package Includes").
 * @param array<int, string> $lines     Bullet labels.
 * @param string             $col_class Column class ("col-12" or "col-6").
 * @param string             $icon      FontAwesome icon class.
 * @return string
 */
function dte_location_green_bay_card_set_group( $card, $heading, $lines, $col_class = 'col-6', $icon = 'fa-solid fa-sharp fa-check' ) {
	if ( ! is_string( $card ) || $card === '' || ! is_array( $lines ) || ! function_exists( 'dte_html_div_span' ) ) {
		return $card;
	}
	if ( ! preg_match( '#<div class="line-item-heading">\s*' . preg_quote( $heading, '#' ) . '\b#i', $card, $m, PREG_OFFSET_CAPTURE ) ) {
		return $card;
	}
	$row_pos = strpos( $card, '<div class="line-items row">', (int) $m[0][1] );
	if ( false === $row_pos ) {
		return $card;
	}
	$span = dte_html_div_span( $card, $row_pos );
	if ( ! $span ) {
		return $card;
	}
	$items = '';
	foreach ( $lines as $line ) {
		$items .= '<div class="' . esc_attr( $col_class ) . '"> <div class="line-item"> <i class="' . esc_attr( $icon ) . '"></i> ' . esc_html( $line ) . ' </div> </div> ';
	}

	return substr( $card, 0, $span[0] ) . $items . substr( $card, $span[1] );
}

/**
 * Update metadata and copy fields on a single Green Bay package card slice.
 *
 * @param string               $card Package card HTML.
 * @param array<string, mixed> $spec Replacement specification.
 * @return string
 */
function dte_location_green_bay_update_card( $card, $spec ) {
	if ( isset( $spec['id'] ) && $spec['id'] !== '' ) {
		$card = preg_replace( '#id="package-card-[^"]+"#i', 'id="' . esc_attr( $spec['id'] ) . '"', $card, 1 );
		$card = is_string( $card ) ? $card : '';
	}
	if ( isset( $spec['name'] ) ) {
		$name_val = esc_html( $spec['name'] );
		$card     = preg_replace_callback(
			'#(<h3\b[^>]*class="[^"]*package-name[^"]*"[^>]*>).*?(</h3>)#is',
			static function ( $m ) use ( $name_val ) {
				return $m[1] . ' ' . $name_val . ' ' . $m[2];
			},
			$card,
			1
		);
		$card = is_string( $card ) ? $card : '';
	}
	if ( array_key_exists( 'subhead', $spec ) ) {
		$sub_val = esc_html( (string) $spec['subhead'] );
		$card    = preg_replace_callback(
			'#(<div\b[^>]*class="[^"]*subheading[^"]*"[^>]*>).*?(</div>)#is',
			static function ( $m ) use ( $sub_val ) {
				return $m[1] . ( $sub_val !== '' ? ' ' . $sub_val . ' ' : ' ' ) . $m[2];
			},
			$card,
			1
		);
		$card = is_string( $card ) ? $card : '';
	}
	if ( isset( $spec['description'] ) ) {
		$desc_val = esc_html( $spec['description'] );
		$card     = preg_replace_callback(
			'#(<p\b[^>]*class="[^"]*package-description[^"]*"[^>]*>).*?(</p>)#is',
			static function ( $m ) use ( $desc_val ) {
				return $m[1] . ' ' . $desc_val . ' ' . $m[2];
			},
			$card,
			1
		);
		$card = is_string( $card ) ? $card : '';
	}
	if ( ! empty( $spec['strip_lifetime_tag'] ) ) {
		$card = preg_replace( '#<div class="tag">\s*<i[^>]*fa-dog[^>]*></i>\s*<span>\s*Lifetime Support\s*</span>\s*</div>#i', '', $card );
		$card = is_string( $card ) ? $card : '';
	} elseif ( ! empty( $spec['clear_tags'] ) ) {
		$tags_pos = strpos( $card, '<div class="tags">' );
		if ( false !== $tags_pos && function_exists( 'dte_html_div_span' ) ) {
			$span = dte_html_div_span( $card, $tags_pos );
			if ( $span ) {
				$card = substr( $card, 0, $tags_pos ) . substr( $card, $span[1] + 6 );
			}
		}
	}
	if ( ! empty( $spec['goals'] ) ) {
		$card = dte_location_green_bay_card_set_group( $card, 'Training Goals', $spec['goals'], 'col-12', 'fa-solid fa-sharp fa-check' );
	}
	if ( ! empty( $spec['includes'] ) ) {
		$card = dte_location_green_bay_card_set_group( $card, 'Package Includes', $spec['includes'], 'col-6', 'fa-solid fa-sharp fa-check' );
	}
	if ( ! empty( $spec['commands'] ) ) {
		$col  = ! empty( $spec['commands_col'] ) ? $spec['commands_col'] : 'col-6';
		$card = dte_location_green_bay_card_set_group( $card, 'Commands', $spec['commands'], $col, 'fa-solid fa-check' );
	}
	if ( ! empty( $spec['equipment'] ) ) {
		$col  = ! empty( $spec['equipment_col'] ) ? $spec['equipment_col'] : 'col-6';
		$card = dte_location_green_bay_card_set_group( $card, 'Equipment Included', $spec['equipment'], $col, 'fa-solid fa-sharp fa-check' );
	}

	return $card;
}

/**
 * Remove the enclosing scroll column / card wrapper for any package card matching a marker.
 *
 * @param string $html   Page HTML.
 * @param string $marker Card id substring.
 * @return string
 */
function dte_location_green_bay_remove_card_col( $html, $marker ) {
	if ( ! is_string( $html ) || false === strpos( $html, $marker ) || ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}
	$guard  = 0;
	$offset = 0;
	while ( $guard < 6 && false !== ( $pos = strpos( $html, $marker, $offset ) ) ) {
		++$guard;
		$win_start = max( 0, $pos - 220 );
		$window    = substr( $html, $win_start, $pos - $win_start );
		$col_rel   = strripos( $window, '<div class="col-' );
		$open_pos  = false !== $col_rel ? $win_start + $col_rel : strripos( $window, '<div id="package-card-' );
		if ( false === $open_pos ) {
			$offset = $pos + strlen( $marker );
			continue;
		}
		$span = dte_html_div_span( $html, $open_pos );
		if ( ! $span || ( $span[1] - $open_pos ) > 24000 ) {
			$offset = $pos + strlen( $marker );
			continue;
		}
		$html   = substr( $html, 0, $open_pos ) . substr( $html, $span[1] + 6 );
		$offset = $open_pos;
	}

	return $html;
}

/**
 * Remove Biothane Leash line items across all Green Bay package cards.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_remove_biothane_items( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'Biothane' ) ) {
		return $html;
	}
	$updated = preg_replace(
		'#<div class="col-(?:6|12)">\s*<div class="line-item">\s*<i\b[^>]*>\s*</i>\s*Biothane Leash\s*</div>\s*</div>#i',
		'',
		$html
	);
	return is_string( $updated ) ? $updated : $html;
}

/**
 * Update all Green Bay training package cards per ticket & July/Oct 2026 program docs.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_apply_green_bay_packages( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' || ( false === strpos( $html, 'package-card-' ) && false === strpos( $html, 'package-category-' ) ) ) {
		return $html;
	}
	if ( ! function_exists( 'dte_html_div_span' ) ) {
		return $html;
	}

	// Remove Silver (discontinued), Emotional Support Animal (not listed in Green Bay Specialty offerings), and Biothane Leash.
	$html = dte_location_green_bay_remove_card_col( $html, 'id="package-card-in-home-529"' );
	$html = dte_location_green_bay_remove_card_col( $html, 'id="package-card-in-home-533"' );
	$html = dte_location_remove_biothane_items( $html );

	$in_home_platinum = array(
		'subhead'     => '*Available with or without lifetime support',
		'description' => 'Platinum is designed for long-term success, providing lifetime guidance, continued group classes, and support through every stage of your dog’s life—with no additional training costs for the lifetime of your dog.',
		'includes'    => array(
			'7-8 In-Home Sessions',
			'24-Lifetime Group Class',
			'Lifetime Training Support (Optional)',
			'Elite Testing (Canine Good Citizen)',
			'Specialty Task Preparation',
		),
		'equipment'   => array( 'E-Collar', 'Additional Training Kit' ),
	);

	$in_home_gold = array(
		'description' => 'Build the foundation for a well-mannered dog with essential obedience, clear communication, and reliable behavior at home and in everyday settings.',
		'goals'       => array(
			'Training in the comfort of your own space',
			'Focuses on foundational obedience commands and everyday manners at home.',
			'Listening skills so your dog comes when called, even when there are distractions',
		),
		'includes'    => array( '5 In-Home Sessions', '12 Group Classes' ),
		'commands'    => array( 'Come/Here', 'Sit', 'Down', 'Heel', 'Place' ),
		'equipment'   => array( 'E-Collar', 'Additional Training Kit' ),
	);

	$fac_platinum_life = array(
		'id'          => 'package-card-facility-gb-platinum-lifetime',
		'name'        => 'Platinum + Lifetime Support',
		'subhead'     => '',
		'description' => 'Platinum plus Lifetime support training camp is designed for long-term success, continued growth, and lifetime support — with no future training costs. This premium program combines immersive facility-based learning with personalized in-home coaching to create reliable real-world results. Your dog will work hands-on with our experienced trainers during structured training camp days while you receive continued guidance and support through every stage of your dog’s life.',
		'goals'       => array(
			'Day camp style training program with structured learning at our facility — drop your dog off in the morning and pick them up in the evening',
			'Confidence building through guided exposure to new environments, people, and real-world situations',
			'Daily trainer feedback and progress reviews to keep you involved throughout the process',
			'Canine Good Citizen (CGC) preparation and advanced Elite Testing standards',
			'Specialty task preparation tailored to your dog’s individual goals and potential',
			'Lifetime group classes and ongoing training support for continued growth and success',
			'Personalized in-home coaching focused on developing a confident, reliable, and well-rounded companion dog at home and in everyday life',
		),
		'includes'    => array(
			'8 Day Training Camp Program',
			'4 one-on-one (In-Home) sessions',
			'Lifetime Group Class',
			'Lifetime Training Support',
			'Elite Testing (Canine Good Citizen)',
			'Specialty Task Preparation',
		),
		'commands'    => array(
			'Come/Here',
			'Sit',
			'Down',
			'Heel',
			'Place',
			'Plus customized goals & follow up lessons',
		),
		'equipment'   => array( 'E-Collar', 'Additional Training Kit' ),
	);

	$fac_platinum = array(
		'name'               => 'Platinum',
		'subhead'            => '',
		'strip_lifetime_tag' => true,
		'description'        => 'Platinum Training Camp is designed for owners looking to build advanced obedience, improved reliability, and stronger everyday manners. This program combines structured facility training with private in-home lessons to help reinforce consistent behavior at home and in real-world environments.',
		'goals'              => array(
			'Day camp style training program with structured learning at our facility — drop your dog off in the morning and pick them up in the evening',
			'Accelerated, hands-on training focused on real-world results and lasting behavior change',
			'Build reliable manners and listening skills — even around distractions',
			'Daily trainer feedback and progress reviews to keep you involved throughout the process',
			'Private in-home coaching sessions and continued group classes to help transition training success into everyday life',
		),
		'includes'           => array(
			'7 Day Training Camp Program',
			'3 one-on-one (In-Home) sessions',
			'24 group classes',
		),
		'commands'           => array(
			'Come/Here',
			'Sit',
			'Down',
			'Heel',
			'Place',
			'Plus more!',
			'Plus customized follow up lessons',
		),
		'equipment'          => array( 'E-Collar', 'Additional Training Kit' ),
	);

	$fac_gold = array(
		'name'        => 'Gold',
		'description' => 'Gold Training Camp is a great starting point for building foundational obedience and everyday manners. This program combines structured facility training with private in-home lessons to help create clear communication, better behavior, and a strong foundation for long-term success at home and in public settings.',
		'goals'       => array(
			'Foundational obedience and everyday manners',
			'Better leash walking, listening skills, and responsiveness',
			'Improved behavior at home and around everyday distractions',
			'Building confidence, structure, and clear communication for success at home',
		),
		'includes'    => array(
			'4 Day Training Camp Program',
			'2 one-on-one (in-home) sessions',
			'12 group classes',
		),
		'commands'    => array( 'Come/Here', 'Sit', 'Down', 'Heel', 'Place' ),
		'equipment'   => array( 'E-Collar', 'Additional Training Kit' ),
	);

	// 1) Inject Platinum + Lifetime Support before existing facility Platinum (id="package-card-facility-530").
	if ( false === strpos( $html, 'id="package-card-facility-gb-platinum-lifetime"' )
		&& false !== ( $fac_pos = strpos( $html, 'id="package-card-facility-530"' ) ) ) {
		$win_s   = max( 0, $fac_pos - 180 );
		$col_rel = strripos( substr( $html, $win_s, $fac_pos - $win_s ), '<div class="col-' );
		if ( false !== $col_rel ) {
			$col_open = $win_s + $col_rel;
			$span     = dte_html_div_span( $html, $col_open );
			if ( $span && ( $span[1] - $col_open ) < 24000 ) {
				$col_slice = substr( $html, $col_open, $span[1] + 6 - $col_open );
				$life_col  = dte_location_green_bay_update_card( $col_slice, $fac_platinum_life );
				$html      = substr( $html, 0, $col_open ) . $life_col . ' ' . substr( $html, $col_open );
			}
		}
	}

	// 2) Update existing Obedience In-Home and In-Facility cards.
	$card_updates = array(
		'package-card-in-home-530'  => $in_home_platinum,
		'package-card-in-home-492'  => $in_home_gold,
		'package-card-facility-530' => $fac_platinum,
		'package-card-facility-492' => $fac_gold,
	);
	foreach ( $card_updates as $cid => $spec ) {
		$pos = strpos( $html, 'id="' . $cid . '"' );
		if ( false === $pos ) {
			continue;
		}
		$exact_open = strrpos( substr( $html, max( 0, $pos - 30 ), 35 ), '<div' );
		if ( false === $exact_open ) {
			continue;
		}
		$exact_abs = max( 0, $pos - 30 ) + $exact_open;
		$exact_sp  = dte_html_div_span( $html, $exact_abs );
		if ( ! $exact_sp || ( $exact_sp[1] - $exact_abs ) > 22000 ) {
			continue;
		}
		$slice   = substr( $html, $exact_abs, $exact_sp[1] + 6 - $exact_abs );
		$updated = dte_location_green_bay_update_card( $slice, $spec );
		$html    = substr( $html, 0, $exact_abs ) . $updated . substr( $html, $exact_sp[1] + 6 );
	}

	// 3) Specialty Programs: ensure Personalized Autism Canine card is present alongside Psychiatric & Therapy.
	if ( false === strpos( $html, 'id="package-card-in-home-gb-autism"' )
		&& false === strpos( $html, 'id="package-card-in-home-536"' )
		&& false !== ( $psy_pos = strpos( $html, 'id="package-card-in-home-494"' ) ) ) {
		$win_s   = max( 0, $psy_pos - 180 );
		$col_rel = strripos( substr( $html, $win_s, $psy_pos - $win_s ), '<div class="col-' );
		if ( false !== $col_rel ) {
			$col_open = $win_s + $col_rel;
			$span     = dte_html_div_span( $html, $col_open );
			if ( $span && ( $span[1] - $col_open ) < 24000 ) {
				$col_slice   = substr( $html, $col_open, $span[1] + 6 - $col_open );
				$autism_spec = array(
					'id'          => 'package-card-in-home-gb-autism',
					'name'        => 'Personalized Autism Canine',
					'subhead'     => '',
					'description' => 'A personalized autism canine can go nearly anywhere with the handler, and will assist the handler and family with daily tasks. Personalized autism canines learn to master basic obedience, as well as perform select specialty tasks.',
					'goals'       => array(
						'Increased social interaction',
						'Improved independence',
						'Redirection of repetitive behaviors',
						'Mobility and stability assistance',
						'Improved quality of sleep',
						'Increased vocabulary',
						'Sensory assistance (safety)',
						'Deep pressure tasks',
						'Overall calmer environment',
						'Faster recovery of a lost child',
					),
					'includes'    => array(
						'12 one-on-one sessions',
						'16 group classes',
						'Public access testing',
						'Certification',
						'ID cards',
						'Registration',
					),
					'commands'    => array( 'Come/Here', 'Sit', 'Down', 'Heel', 'Place', 'Plus more!' ),
					'equipment'   => array( 'E-Collar', 'Additional Training Kit' ),
				);
				$autism_col = dte_location_green_bay_update_card( $col_slice, $autism_spec );
				$insert_at  = $span[1] + 6;
				$html       = substr( $html, 0, $insert_at ) . ' ' . $autism_col . substr( $html, $insert_at );
			}
		}
	}

	// 4) Puppy Programs: add Puppy Foundations Elite Training Camp in In-Facility tab.
	if ( false === strpos( $html, 'id="package-card-facility-gb-puppy-foundations"' )
		&& false !== ( $pup_cat = strpos( $html, 'id="package-category-puppy"' ) ) ) {
		// Make In-Facility tab visible in Puppy section.
		$sec_open = strrpos( substr( $html, max( 0, $pup_cat - 220 ), 225 ), '<section' );
		if ( false !== $sec_open ) {
			$sec_abs = max( 0, $pup_cat - 220 ) + $sec_open;
			$tag_end = strpos( $html, '>', $sec_abs );
			if ( false !== $tag_end ) {
				$tag  = substr( $html, $sec_abs, $tag_end - $sec_abs + 1 );
				$tag  = str_replace( 'in-facility-no', 'in-facility-1', $tag );
				$html = substr( $html, 0, $sec_abs ) . $tag . substr( $html, $tag_end + 1 );
			}
		}

		$pup_src_pos = strpos( $html, 'id="package-card-in-home-556"' );
		$pup_pane    = strpos( $html, 'id="package-toggle-489-facility-pane"' );
		if ( false !== $pup_src_pos && false !== $pup_pane ) {
			$win_s   = max( 0, $pup_src_pos - 180 );
			$col_rel = strripos( substr( $html, $win_s, $pup_src_pos - $win_s ), '<div class="col-' );
			$col_abs = false !== $col_rel ? $win_s + $col_rel : false;
			$src_sp  = false !== $col_abs ? dte_html_div_span( $html, $col_abs ) : null;
			$pane_sp = dte_html_div_span( $html, strrpos( substr( $html, max( 0, $pup_pane - 60 ), 65 ), '<div' ) + max( 0, $pup_pane - 60 ) );
			if ( $src_sp && $pane_sp && ( $src_sp[1] - $col_abs ) < 24000 ) {
				$col_slice = substr( $html, $col_abs, $src_sp[1] + 6 - $col_abs );
				$pup_spec  = array(
					'id'            => 'package-card-facility-gb-puppy-foundations',
					'name'          => 'Puppy Foundations Elite Training Camp',
					'subhead'       => 'Facility-based camp for puppies under 6 months of age',
					'clear_tags'    => true,
					'description'   => 'Puppy Foundations Camp is a short, facility-based introductory program designed to jump-start early learning, social exposure, crate comfort, and foundational skills for puppies under six months of age. This program focuses on using positive reinforcement techniques to shape and build confidence, environmental neutrality, gentle exposure, and the early structure needed for long-term success. We use positive reinforcement and structured learning to jump start your puppy’s daily routine and early command work. After camp, we target proper puppy socialization with our puppy group classes!',
					'goals'         => array(
						'Potty training routines and crate conditioning.',
						'Foundational obedience, including recall, sit, down, place, and leash introduction.',
						'Confidence building, healthy socialization, and everyday puppy manners.',
						'Prepare puppies for reliable obedience through continued training in one of our adult programs.',
						'Designed specifically for puppies under six months of age.',
					),
					'includes'      => array(
						'5 day puppy training camp',
						'3 one-on-one sessions',
						'2-months puppy group class',
					),
					'commands'      => array(
						'Early introduction to foundational obedience including:',
						'Name recognition',
						'Proper leash manners',
						'Foundational command introduction including come/here, sit, place, down and heel',
					),
					'commands_col'  => 'col-12',
					'equipment'     => array(
						'Puppy starter package including our puppy handbook, clicker, 4ft. leash and starter treats',
					),
					'equipment_col' => 'col-12',
				);
				$pup_card_col = dte_location_green_bay_update_card( $col_slice, $pup_spec );
				$pane_html    = substr( $html, $pane_sp[0], $pane_sp[1] - $pane_sp[0] );
				$slider_wrap  = '<div class="container"> <div class="wi-horizontal-scroll-v2 contained- mobile-only- desktop-only-1 scrollbar-desktop- scrollbar-mobile- scrollbar-color-default arrows-desktop-1 arrows-mobile- arrows-bg-color-default arrows-hover-bg-color-default arrows-color-default arrows-hover-color-default arrows-border-color-default arrows-hover-border-color-default faded-edges- faded-edges-color-light faded-edges-at-container- center-on-disable-1"><div class="row justify-content-center slider">' . $pup_card_col . '</div></div> </div>';
				$empty_cont   = preg_replace( '#<div class="container">\s*</div>\s*$#i', $slider_wrap, $pane_html, 1, $cnt );
				if ( is_string( $empty_cont ) && $cnt > 0 ) {
					$html = substr( $html, 0, $pane_sp[0] ) . $empty_cont . substr( $html, $pane_sp[1] );
				} else {
					$html = substr( $html, 0, $pane_sp[1] ) . $slider_wrap . substr( $html, $pane_sp[1] );
				}
			}
		}
	}

	return $html;
}

/**
 * Charlotte (/charlotte) fixes: packages/prices, Flexi Leash, Troutman city (phone left untouched for CallRail).
 *
 * Strictly scoped to Charlotte so no other DTE location is affected.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under /charlotte.
 * @return string
 */
function dte_location_apply_charlotte_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$slug = '';
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$slug = sanitize_title( (string) dte_location_public_slug( $location ) );
	} elseif ( ! empty( $location['slug'] ) ) {
		$slug = sanitize_title( (string) $location['slug'] );
	}
	if ( 'charlotte' !== $slug ) {
		return $html;
	}

	$rest = trim( (string) $rest, '/' );

	// 1) Add Troutman to Cities We Serve list on home & cities-we-serve.
	if ( ( '' === $rest || 'cities-we-serve' === $rest ) && false === stripos( $html, 'Troutman' ) ) {
		if ( preg_match( '#<div\b[^>]*\bclass=(["\'])[^"\']*\bwi-surrounding-list\b[^"\']*\1[^>]*>#i', $html, $lm, PREG_OFFSET_CAPTURE )
			&& function_exists( 'dte_html_div_span' )
		) {
			$span = dte_html_div_span( $html, (int) $lm[0][1] );
			if ( is_array( $span ) ) {
				$html = substr( $html, 0, $span[1] ) . '<div class="col-lg-3 col-6"><span class="city">Troutman</span></div>' . substr( $html, $span[1] );
			}
		}
	}

	// 2) Update package cards (prices, includes, Flexi Leash equipment, Puppy Plus remove Package Includes).
	if ( false !== strpos( $html, 'wi-package-card-alt' ) ) {
		$specs = array(
			'platinum' => array(
				'price'    => '$3,425',
				'includes' => array( '7 one-on-one sessions', 'Unlimited group classes', 'Additional support', 'Elite testing', 'Specialty task preparation' ),
			),
			'gold' => array(
				'price'    => '$2,455',
				'includes' => array( '5 one-on-one sessions', '15 group classes' ),
			),
			'silver' => array(
				'price'    => '',
				'includes' => array( '3 one-on-one sessions' ),
			),
			'personalized autism canine' => array(
				'price'    => '$6,895',
				'includes' => array( '9 one-on-one sessions', 'Unlimited group classes', 'Public access training', 'AKC testing', 'DTE Certification and registration' ),
			),
			'medical alert dog' => array(
				'price'    => 'Starting at $11,485',
				'includes' => array( '9 one-on-one obedience & public access sessions + scent training sessions', 'Unlimited group classes', 'AKC testing', 'DTE Certification and registration' ),
			),
			'medical alert service dog' => array(
				'price'    => 'Starting at $11,485',
				'includes' => array( '9 one-on-one obedience & public access sessions + scent training sessions', 'Unlimited group classes', 'AKC testing', 'DTE Certification and registration' ),
			),
			'psychiatric service dog' => array(
				'price'    => '$4,885',
				'includes' => array( '9 one-on-one sessions', 'Unlimited group classes', 'Public access training', 'AKC testing', 'DTE Certification and registration' ),
			),
			'therapy dog' => array(
				'price'    => '$4,169',
				'includes' => array( '8 one-on-one sessions', 'Unlimited group classes', 'AKC testing', 'DTE Certification and registration' ),
			),
			'emotional support animal' => array(
				'price'    => '$3,995',
				'includes' => array( '6 one-on-one sessions', 'Unlimited group classes', 'AKC testing', 'DTE Certification and registration' ),
			),
			'mobility support service dog' => array(
				'price'    => '',
				'includes' => array( '20+ one-on-one sessions', 'Unlimited group classes', 'Public access training', 'AKC testing', 'DTE Certification and registration' ),
			),
		);

		$updated = preg_replace_callback(
			'#<div id="(package-card-(?:in-home|facility)[^"]*)" class="wi-package-card-alt">.*?(?=<div id="package-card-(?:in-home|facility)|\z)#is',
			static function ( $m ) use ( $specs ) {
				$card = $m[0];
				if ( ! preg_match( '#class="[^"]*package-name[^"]*"[^>]*>\s*([^<]+)#i', $card, $tm )
					&& ! preg_match( '#<h[23][^>]*>\s*([^<]+?)\s*</h[23]>#i', $card, $tm )
				) {
					return $card;
				}
				$name  = strtolower( trim( preg_replace( '/\s+/', ' ', html_entity_decode( $tm[1], ENT_QUOTES, 'UTF-8' ) ) ) );

				// Puppy Plus: remove Package Includes section.
				if ( 'puppy plus' === $name && function_exists( 'dte_html_div_span' ) ) {
					$inc_at = stripos( $card, 'Package Includes' );
					if ( false !== $inc_at ) {
						$grp_open = strrpos( substr( $card, 0, $inc_at ), '<div class="line-item-group' );
						$grp_span = false !== $grp_open ? dte_html_div_span( $card, $grp_open ) : null;
						if ( is_array( $grp_span ) ) {
							$card = substr( $card, 0, $grp_open ) . substr( $card, $grp_span[1] + 6 );
						}
					}
				} elseif ( isset( $specs[ $name ] ) ) {
					$spec = $specs[ $name ];
					if ( '' !== $spec['price'] ) {
						$card = str_replace( 'Call for Pricing', esc_html( $spec['price'] ), $card );
					}
					if ( ! empty( $spec['includes'] ) && function_exists( 'dte_location_replace_package_includes_block' ) ) {
						$card = dte_location_replace_package_includes_block( $card, $spec['includes'] );
					}
				}

				// Add Flexi Leash to Equipment Included if card has Equipment Included and not already present.
				if ( false !== stripos( $card, 'Equipment Included' ) && false === stripos( $card, 'Flexi Leash' ) && function_exists( 'dte_html_div_span' ) ) {
					$eq_at   = stripos( $card, 'Equipment Included' );
					$row_pos = stripos( $card, '<div class="line-items row', $eq_at );
					$row_sp  = false !== $row_pos ? dte_html_div_span( $card, $row_pos ) : null;
					if ( is_array( $row_sp ) ) {
						$flexi = ' <div class="col-6"> <div class="line-item"> <i class="fa-solid fa-sharp fa-check"></i> Flexi Leash </div> </div>';
						$card  = substr( $card, 0, $row_sp[1] ) . $flexi . substr( $card, $row_sp[1] );
					}
				}

				return $card;
			},
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	return $html;
}

/**
 * Kentuckiana (/kentuckiana) fixes: alt-text, county wording, CTA spacing, Medical Alert card.
 *
 * Strictly scoped to Kentuckiana so no other DTE location is affected.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under /kentuckiana.
 * @return string
 */
function dte_location_apply_kentuckiana_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$slug = '';
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$slug = sanitize_title( (string) dte_location_public_slug( $location ) );
	} elseif ( ! empty( $location['slug'] ) ) {
		$slug = sanitize_title( (string) $location['slug'] );
	}
	if ( 'kentuckiana' !== $slug ) {
		return $html;
	}

	$html = str_ireplace(
		array(
			'About Dog Training Elite Northeast Atlanta',
			'the greater Hardin County &amp; Harrison County areas',
			'the greater Hardin County & Harrison County areas',
		),
		array(
			'About Dog Training Elite Kentuckiana',
			'the greater Bullitt and Hardin Counties, KY and Harrison County, IN areas',
			'the greater Bullitt and Hardin Counties, KY and Harrison County, IN areas',
		),
		$html
	);

	// "Call 502-383-5993 Us" -> "Call 502-383-5993".
	$cta_fixed = preg_replace(
		'#(<a\b[^>]*>\s*Call\s+<span\b[^>]*>502-383-5993</span>)\s*Us\s*(</a>)#i',
		'$1$2',
		$html
	);
	if ( is_string( $cta_fixed ) ) {
		$html = $cta_fixed;
	}
	$html = str_replace( 'Call 502-383-5993 Us', 'Call 502-383-5993', $html );

	// Add Medical Alert Service Dog card under Service & Therapy Dog Packages.
	if ( false === stripos( $html, 'Medical Alert Service Dog' )
		&& false !== strpos( $html, 'id="package-card-in-home-536"' )
		&& function_exists( 'dte_html_div_span' )
		&& function_exists( 'dte_location_gc_package_card_html' )
	) {
		$pos = strpos( $html, 'id="package-card-in-home-536"' );
		$col_open = false !== $pos ? strrpos( substr( $html, 0, $pos ), '<div class="col-lg-6' ) : false;
		$span     = false !== $col_open ? dte_html_div_span( $html, $col_open ) : null;
		if ( is_array( $span ) ) {
			$insert_at = $span[1] + strlen( '</div>' );
			$card_html = dte_location_gc_package_card_html(
				'package-card-in-home-kentuckiana-medical-alert',
				'Medical Alert Service Dog',
				'Customized in-home medical alert service dog training tailored to your specific health and safety needs.',
				'Call for Pricing'
			);
			$html      = substr( $html, 0, $insert_at ) . $card_html . substr( $html, $insert_at );
		}
	}

	return $html;
}

/**
 * Northeast Wisconsin (/green-bay) audit & program fixes (Stephany Rodriguez ticket Dec 2026).
 *
 * Strictly scoped to Green Bay so no other DTE location is affected.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path rest under /green-bay.
 * @return string
 */
function dte_location_apply_green_bay_fixes( $html, $location, $rest = '' ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_green_bay_market( $location ) ) {
		return $html;
	}

	$rest        = trim( (string) $rest, '/' );
	$get_started = '/green-bay/get-started';

	// R7/R8/R9: Remove Personal Protection header/footer nav links and cards across /green-bay.
	if ( function_exists( 'dte_location_remove_nav_items_labeled' ) ) {
		$html = dte_location_remove_nav_items_labeled( $html, 'Personal Protection' );
	}
	if ( false !== stripos( $html, '/green-bay/training/personal-protection' ) ) {
		$html = preg_replace(
			'#<div\b[^>]*class="col-[^"]*scroll-cols[^"]*"[^>]*>(?:(?!<div\b[^>]*class="col-).){0,2500}/green-bay/training/personal-protection(?:(?!<div\b[^>]*class="col-).){0,900}</div>\s*</div>#is',
			'',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// R33: Keep header & footer Blog links pointed at /green-bay/blog (not national /blog).
	foreach ( array( 'header', 'footer' ) as $tag ) {
		$offset = 0;
		$guard  = 0;
		$open   = '<' . $tag;
		$close  = '</' . $tag . '>';
		while ( $guard < 4 && false !== ( $start = stripos( $html, $open, $offset ) ) ) {
			++$guard;
			$end = stripos( $html, $close, $start );
			if ( false === $end || ( $end - $start ) > 200000 ) {
				$offset = $start + strlen( $open );
				continue;
			}
			$length = $end + strlen( $close ) - $start;
			$slice  = substr( $html, $start, $length );
			$fixed  = preg_replace(
				'#(\shref=)(["\'])(?:https?://(?:www\.)?dogtrainingelite\.com)?/blog/?\2#i',
				'$1$2/green-bay/blog$2',
				$slice
			);
			$fixed  = is_string( $fixed ) ? $fixed : $slice;
			$html   = substr( $html, 0, $start ) . $fixed . substr( $html, $start + $length );
			$offset = $start + strlen( $fixed );
		}
	}

	// R44/R45/R46: Remove empty footer Payment Options link.
	$html = preg_replace(
		'#<li\b[^>]*>\s*<a\b[^>]*\bhref=(["\'])\s*\1[^>]*>\s*Payment Options\s*</a>\s*</li>#i',
		'',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// R35/R37: Point "Leave a Review!" CTAs at /green-bay/about/reviews/leave-a-review.
	$html = preg_replace(
		'#\bhref=(["\'])/green-bay/(?:about/)?reviews/?\1([^>]*>\s*Leave a Review!?\s*</a>)#i',
		'href="/green-bay/about/reviews/leave-a-review"$2',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	// R34/R36/R38-R43: Repair Classical Conditioning links -> dedicated #classical-conditioning anchor on Obedience page.
	if ( $rest === 'training/obedience' ) {
		$html = preg_replace(
			'#(<li\b[^>]*class="pt-3"[^>]*)(>\s*<strong>\s*Classical Conditioning Training:\s*</strong>)#i',
			'$1 id="classical-conditioning"$2',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
		$html = str_ireplace(
			array( 'href="/green-bay/training/obedience/classical-conditioning"', "href='/green-bay/training/obedience/classical-conditioning'" ),
			'href="#classical-conditioning"',
			$html
		);
	} elseif ( false !== stripos( $html, '/green-bay/training/obedience/classical-conditioning' ) ) {
		$html = str_ireplace(
			array( 'href="/green-bay/training/obedience/classical-conditioning"', "href='/green-bay/training/obedience/classical-conditioning'" ),
			'href="/green-bay/training/obedience#classical-conditioning"',
			$html
		);
	}

	// R4/R5: Reroute broken #scheduler "Book Online" controls to /green-bay/get-started.
	if ( false !== stripos( $html, 'scheduler' ) || false !== stripos( $html, 'Book Online' ) ) {
		$html = preg_replace(
			'~<a\b([^>]*)\bhref=(["\'])#\2([^>]*)\bdata-bs-target=(["\'])#scheduler\4([^>]*)>~i',
			'<a class="option" href="' . esc_attr( $get_started ) . '">',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'~(<a\b[^>]*\bhref=(["\']))#\2([^>]*>\s*(?:<[^>]+>\s*)*Book Online\s*(?:</[^>]+>\s*)*</a>)~i',
			'$1' . $get_started . '$2$3',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'#<button\b[^>]*>\s*Book Online\s*</button>#i',
			'<a class="btn btn-primary" href="' . esc_attr( $get_started ) . '">Book Online</a>',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// R6 & R46 & R78: /green-bay/about/reviews/leave-a-review fixes.
	if ( $rest === 'about/reviews/leave-a-review' || ( function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( '/green-bay/' . $rest ) ) ) {
		$html = dte_location_green_bay_replace_leave_review_team( $html );
		// Remove empty Payment Options card (.scroll-cols containing Payment Options + href="").
		if ( false !== stripos( $html, 'Payment Options' ) && function_exists( 'dte_html_div_span' ) ) {
			$pay_at = strpos( $html, 'Payment Options' );
			if ( false !== $pay_at ) {
				$win_s   = max( 0, $pay_at - 900 );
				$col_rel = strripos( substr( $html, $win_s, $pay_at - $win_s ), '<div class="col-' );
				if ( false !== $col_rel ) {
					$col_open = $win_s + $col_rel;
					$span     = dte_html_div_span( $html, $col_open );
					if ( $span && ( $span[1] - $col_open ) < 6000 ) {
						$slice = substr( $html, $col_open, $span[1] + 6 - $col_open );
						if ( false !== strpos( $slice, 'href=""' ) ) {
							$html = substr( $html, 0, $col_open ) . substr( $html, $span[1] + 6 );
						}
					}
				}
			}
		}
		$old_lr_meta = 'Hear directly from our clients! Explore testimonials from DTE customers in Northeast Wisconsin, WI who have seen results through our professional training services.';
		$new_lr_meta = 'Share your experience with Dog Training Elite Northeast Wisconsin. Leave a review for our Green Bay and Appleton team.';
		$html        = str_ireplace( $old_lr_meta, $new_lr_meta, $html );
	}

	// R10: Doberman page meta description — remove protection training claim.
	if ( $rest === 'professional-dog-trainers/doberman-training' ) {
		$html = str_ireplace(
			'Looking for skilled Doberman training in Green Bay / Appleton, WI? Dog Training Elite offers top-notch obedience and protection training.',
			'Get personalized Doberman obedience and behavior training in Green Bay and Appleton, WI, with Dog Training Elite Northeast Wisconsin.',
			$html
		);
	}

	// R11: Therapy Dog page — remove diabetes claim, reference only locally offered programs.
	if ( $rest === 'training/therapy-dog-training-program' ) {
		$html = str_ireplace(
			'At DTE, we provide specialized training for service dogs that assist individuals with autism, diabetes, and PTSD.',
			'At DTE, we provide specialized training for psychiatric service dogs and personalized autism support dogs.',
			$html
		);
	}

	// R52: Service Dog page — clearly distinguish educational examples from locally offered programs.
	if ( $rest === 'training/service-dog' ) {
		$html = str_ireplace(
			'Alert service dogs alert their handler to these situations to prevent a life-threatening emergency. Alert dogs also help those with extreme allergies detect potential allergens in food.',
			'Alert service dogs are general examples of specialized service tasks; locally, Dog Training Elite Northeast Wisconsin focuses on Psychiatric Service Dog Training, Personalized Autism Canine Training, and Therapy Dog Training.',
			$html
		);
		$html = str_ireplace(
			'From mobility support and physical assistance to emotional well-being and more, Dog Training Elite is committed to providing personalized, high-quality training that makes a lasting impact.',
			'Our locally offered specialty programs at Dog Training Elite Northeast Wisconsin focus on Psychiatric Service Dog Training, Personalized Autism Canine Training, and Therapy Dog Training.',
			$html
		);
	}

	// R13-R24: Convert the 12 unbuilt city links on home and Cities We Serve into plain-text labels.
	if ( '' === $rest || 'cities-we-serve' === $rest ) {
		$unbuilt = array(
			'freedom',
			'greater-green-bay',
			'kaukauna',
			'menasha',
			'neenah',
			'new-franken',
			'new-london',
			'oshkosh',
			'suamico',
			'waupaca',
			'weyauwega',
			'winneconne',
		);
		$slug_re = implode( '|', $unbuilt );
		$html    = preg_replace(
			'#<a\b([^>]*\bhref=(["\'])(?:https?://(?:www\.)?dogtrainingelite\.com)?/green-bay/cities-we-serve/(?:' . $slug_re . ')/?\2[^>]*)>(.*?)</a>#is',
			'<span class="city">$3</span>',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// R47: Pitbull training anchor ID match.
	if ( $rest === 'professional-dog-trainers/pitbull-training' ) {
		$html = str_replace( '<section id="golden-retriever-training"', '<section id="pitbull-training"', $html );
	}

	// R49: Privacy Policy bare "/" reference and local Contact link.
	if ( $rest === 'privacy-policy' ) {
		$html = preg_replace(
			'#(website available at:\s*)<a\b([^>]*)>\s*/\s*</a>#i',
			'$1<a href="/green-bay">https://www.dogtrainingelite.com/green-bay</a>',
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
		$html = preg_replace(
			'#\bhref=(["\'])(?:https?://[^"\']+)?/contact/?\1#i',
			'href="/green-bay/contact"',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	// R50: Add H1 on /green-bay/training ("Dog Training Programs in Green Bay and Appleton, WI").
	if ( $rest === 'training' && 0 === preg_match( '/<h1\b/i', $html ) ) {
		$replaced = preg_replace(
			'#<h2 class="heading ">\s*Dog Training Elite Northeast Wisconsin\s*</h2>#i',
			'<h1 class="heading h2">Dog Training Programs in Green Bay and Appleton, WI</h1>',
			$html,
			1
		);
		if ( is_string( $replaced ) && $replaced !== $html ) {
			$html = $replaced;
		} else {
			$replaced = preg_replace(
				'#<h3 class="h2 text-center mb-10">\s*Victory Begins With Elite Education\s*</h3>#i',
				'<h1 class="h2 text-center mb-10">Dog Training Programs in Green Bay and Appleton, WI</h1>',
				$html,
				1
			);
			if ( is_string( $replaced ) ) {
				$html = $replaced;
			}
		}
	}

	// R65/R66: Singular facility copy on /green-bay/facility-training & address formatting.
	if ( $rest === 'facility-training' ) {
		$html = str_ireplace(
			array(
				'at one of our top dog training facilities in Green Bay / Appleton, WI',
				'Elite Dog Training Facilities in Green Bay / Appleton, WI',
				'Dog Training Facilities in Green Bay / Appleton, WI',
				'one of our top dog training facilities in Green Bay / Appleton, WI',
				'Explore our top dog training facilities in Green Bay / Appleton, WI',
				'top dog training facilities',
				'dog training facilities in Green Bay / Appleton, WI</strong></em></a> offer',
				'dog training facilities in Green Bay / Appleton, WI',
				'state-of-the-art facilities',
			),
			array(
				'at our dog training facility in Green Bay / Appleton, WI',
				'Elite Dog Training Facility in Green Bay / Appleton, WI',
				'Dog Training Facility in Green Bay / Appleton, WI',
				'our dog training facility in Green Bay / Appleton, WI',
				'Explore our dog training facility in Green Bay / Appleton, WI',
				'top dog training facility',
				'dog training facility in Green Bay / Appleton, WI</strong></em></a> offers',
				'dog training facility in Green Bay / Appleton, WI',
				'state-of-the-art facility',
			),
			$html
		);
	}
	if ( $rest === 'facility-training' || $rest === 'training/group-classes' ) {
		$html = str_ireplace(
			array(
				'1536 S. Park Ave <br /> Neenah, WI, 54956',
				'1536 S. Park Ave <br />Neenah, WI, 54956',
				'1536 S. Park Ave Neenah, WI, 54956',
				'900 Greene Ave <br /> Allouez, WI, 54301',
				'900 Greene Ave <br />Allouez, WI, 54301',
				'900 Greene Ave Allouez, WI, 54301',
			),
			array(
				'1536 S. Park Ave., Neenah, WI 54956',
				'1536 S. Park Ave., Neenah, WI 54956',
				'1536 S. Park Ave., Neenah, WI 54956',
				'900 Greene Ave., Allouez, WI 54301',
				'900 Greene Ave., Allouez, WI 54301',
				'900 Greene Ave., Allouez, WI 54301',
			),
			$html
		);
	}

	// R51 + July/Oct 2026 package updates across all Green Bay pages containing package cards.
	$html = dte_location_apply_green_bay_packages( $html, $location );

	// R53-R78: Page-specific & shared Green Bay copy, metadata, and typo polish.
	$html = str_replace(
		array(
			'continue successes.',
			'We offer in Home &amp; Facility Training Options',
			'We offer in Home & Facility Training Options',
			'Sitting &amp; Stay Commands',
			'Sitting & Stay Commands',
			'Hire the Last Dog Trainer you Will Ever Need',
			'Enter Your Zipcode to See Local Packages',
			'Enter Your Zipcode to See Your Local Trainer!',
			'Enter your zipcode to find the trainers near you',
			'placeholder="Zipcode"',
			'>Zipcode<',
			'>Zipcode *<',
			'Learn Why Dog owners choose Dog Training Elite',
			'along side',
			'Behavior touch up',
			'well trained dogs',
			'well trained dog',
			'Northeast Wisconsin, WI',
			'working with an obediant dog',
			'Submit your information Below',
			'Learn howDog Training Elite',
			'german shepherd got training in Green Bay / Appleton, WI you have come to the right place',
			'Breed Specific Dog Training',
			'DTE. E-Collar in Dog Training in Green Bay / Appleton, WI',
			'E-Collar in Dog Training',
			'e collar',
			'in Green Bay / Appleton WI',
			'in Green Bay / Appleton, WI</strong></a> provides',
			'Dog Training Elite. How to Stop Puppy Biting Green Bay / Appleton',
			"Green Bay / Appleton, WI's Commitment to Accessibility",
			'Green Bay / Appleton, WI’s Commitment to Accessibility',
			'Green Bay / Appleton, WI&#8217;s Commitment to Accessibility',
			'Dog Training Elite in Green Bay / Appleton, WI&#039;s Commitment to Accessibility',
			"Dog Training Elite in Green Bay / Appleton, WI's Commitment to Accessibility",
			'Our Dog Training Elite in Green Bay / Appleton, WI Sitemap',
			'Which is Better?.',
		),
		array(
			'maintain their progress.',
			'We offer in-home and facility training options',
			'We offer in-home and facility training options',
			'Sit and Stay Commands',
			'Sit and Stay Commands',
			'Hire the Last Dog Trainer You Will Ever Need',
			'Enter Your ZIP Code to See Local Packages',
			'Enter Your ZIP Code to See Your Local Trainer!',
			'Enter your ZIP code to find the trainers near you',
			'placeholder="ZIP code"',
			'>ZIP code<',
			'>ZIP code *<',
			'Learn why dog owners choose Dog Training Elite',
			'alongside',
			'behavior touch-up',
			'well-trained dogs',
			'well-trained dog',
			'Northeast Wisconsin',
			'working with an obedient dog',
			'Submit your information below',
			'Learn how Dog Training Elite',
			'German Shepherd dog training in Green Bay / Appleton, WI, you have come to the right place',
			'Breed-Specific Dog Training',
			'E-Collar Dog Training in Green Bay and Appleton, WI | Dog Training Elite',
			'E-Collar Dog Training',
			'e-collar',
			'in Green Bay / Appleton, WI',
			'in Green Bay / Appleton, WI</strong></a> provide',
			'How to Stop Puppy Biting in Green Bay and Appleton, WI | Dog Training Elite',
			'Dog Training Elite Northeast Wisconsin’s Commitment to Accessibility',
			'Dog Training Elite Northeast Wisconsin’s Commitment to Accessibility',
			'Dog Training Elite Northeast Wisconsin’s Commitment to Accessibility',
			'Dog Training Elite Northeast Wisconsin’s Commitment to Accessibility',
			'Dog Training Elite Northeast Wisconsin’s Commitment to Accessibility',
			'Dog Training Elite Northeast Wisconsin Sitemap',
			'Which is Better?',
		),
		$html
	);

	// R70-R77: Ensure blog <title> never leaves a period directly after ? or !
	if ( 'blog' === $rest || 0 === strpos( $rest, 'blog/' ) ) {
		$html = preg_replace_callback(
			'#<title>(.*?)</title>#is',
			static function ( $m ) {
				$clean = preg_replace( '/([?!])\s*\./', '$1', $m[1] );
				return '<title>' . ( is_string( $clean ) ? $clean : $m[1] ) . '</title>';
			},
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	return $html;
}

/**
 * Hydrate empty/404 blog card images across all locations using verified DTE blog & dog photos.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_fix_blog_images( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$slug_map = array(
		'how-service-dogs-help-children-with-autism'                    => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-kids/dogs-kids-11.jpg',
		'how-service-dogs-improve-the-lives-of-children-with-autism'    => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-kids/dogs-kids-11.jpg',
		'how-to-train-a-bad-dog'                                        => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-owners/owner-dog-training-72.jpg',
		'keep-your-dog-warm-outside-during-winter'                      => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/winter-walk-safety.jpeg',
		'how-to-keep-your-dog-warm-outside-during-winter'               => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/winter-walk-safety.jpeg',
		'training-your-dog-for-holiday-visitors'                        => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/holiday-puppy-training.jpg',
		'how-to-train-your-dog-for-holiday-visitors'                    => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/holiday-puppy-training.jpg',
		'training-gifts-for-your-dog'                                   => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/holiday-dog.jpeg',
		'gifts-for-your-dog'                                            => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/holiday-dog.jpeg',
		'camping-with-your-canine'                                      => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/camping.jpg',
		'camping-with-your-canine-tips'                                 => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/camping.jpg',
		'how-to-choose-the-best-dog-breed-for-your-lifestyle'           => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/different-dog-breeds.jpg',
		'how-to-choose-the-best-dog-breed-for-your-needs-and-lifestyle' => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/different-dog-breeds.jpg',
		'dog-sitting-or-boarding-which-is-better'                       => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/doggy-sitting-and-boarding.jpg',
		'dog-sitting-or-boarding'                                       => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/doggy-sitting-and-boarding.jpg',
		'spending-your-summer-with-a-service-dog'                       => 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-service/service-dogs-45.jpg',
	);
	$fallbacks = array(
		'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-service/service-dogs-45.jpg',
		'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-owners/owner-dog-training-72.jpg',
		'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/shows-demos/dog-training-demo-100.jpg',
		'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-owners/owner-dog-training-11.jpg',
		'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/images/dogs-kids/dogs-kids-11.jpg',
		'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media/oak/files/blog/camping.jpg',
	);
	$idx  = 0;
	$html = preg_replace_callback(
		'#(<div\b[^>]*class="[^"]*\bimg\b[^"]*"[^>]*>\s*<picture\b[^>]*>)(?:\s|<source\b[^>]*>)*(</picture>\s*</div>)#is',
		static function ( $m ) use ( $fallbacks, &$idx ) {
			$url = $fallbacks[ $idx % count( $fallbacks ) ];
			++$idx;
			return $m[1] . '<img src="' . esc_url( $url ) . '" alt="Dog Training Elite" loading="lazy">' . $m[2];
		},
		$html
	);
	$html = is_string( $html ) ? $html : '';

	if ( false === stripos( $html, 'dte-blog-img-fix' ) ) {
		$map_json = wp_json_encode( $slug_map );
		$fb_json  = wp_json_encode( $fallbacks );
		$js = '<script id="dte-blog-img-fix">(function(){var m=' . $map_json . ',f=' . $fb_json . ',k=0;function slugOf(card){var a=card&&card.querySelector("a[href*=\\"post=\\"]");if(!a)return "";var x=a.getAttribute("href").match(/[?&]post=([^&#]+)/);return x?decodeURIComponent(x[1]):"";}function fix(i){if(i.dataset.dteBlogFixed)return;i.dataset.dteBlogFixed="1";var card=i.closest(".post,.post-card");var s=slugOf(card);i.src=(s&&m[s])?m[s]:f[k++%f.length];i.removeAttribute("srcset");}function run(){document.querySelectorAll(".post .img picture,.post-card .img picture").forEach(function(p){var img=p.querySelector("img");if(!img){img=document.createElement("img");img.alt="Dog Training Elite";p.appendChild(img);fix(img);return;}var s=slugOf(p.closest(".post,.post-card"));if(s&&m[s]&&img.src!==m[s]){img.src=m[s];img.removeAttribute("srcset");}});document.querySelectorAll(".post img,.post-card img,main img").forEach(function(i){if((i.complete&&i.naturalWidth===0)||(i.src&&i.src.indexOf("data:image/svg")===0&&!i.getAttribute("nitro-lazy-src")))fix(i);else i.addEventListener("error",function(){fix(i);},{once:true});});}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",run);else run();window.addEventListener("load",run);})();</script>';
		$html = false !== stripos( $html, '</body>' ) ? str_ireplace( '</body>', $js . '</body>', $html ) : $html . $js;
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
	$slug  = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( $state === 'AZ' || in_array( $slug, array( 'davis-weber-county', 'northern-utah', 'park-city' ), true ) ) {
		return $html;
	}

	if ( function_exists( 'dte_location_remove_marked_divs' ) ) {
		$html = dte_location_remove_marked_divs( $html, 'wi-group-classes-cards-1' );
	}

	$markers = array(
		'Discovery Park',
		'Gilbert, AZ',
		'Gilbert,AZ',
		'Goodyear, AZ',
		'Scottsdale, AZ',
		'Glendale, AZ',
		'Mesa, AZ',
		'Phoenix, AZ',
		'Loma Linda Park',
		'Northsight Park',
		'Goodyear Obedience Group Class',
		'Scottsdale Obedience Group Class',
		'Glendale Obedience Group Class',
	);
	foreach ( $markers as $marker ) {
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

function dte_location_apply_utah_group_classes( $html, $location ) {
	$slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';
	if ( ! in_array( $slug, array( 'davis-weber-county', 'northern-utah', 'park-city' ), true ) ) {
		return $html;
	}

	if ( $slug === 'park-city' ) {
		$html = preg_replace(
			'#https://dtenorthernutah\.setmore\.com/classes/0053f654-f3ac-4f25-ac88-7f128e4de01f(?:\?[^"\'\s<>]*)?#i',
			'https://booking.setmore.com/scheduleappointment/9a5358b1-fa30-4386-97cf-bb96a80e4067/session/eff731f6-8407-4349-bba9-72487eb3cc9c_20261216T233000Z',
			$html
		);
		$html = is_string( $html ) ? $html : '';
		if ( false === strpos( $html, 'See our Packages!' ) ) {
			$html = preg_replace(
				'#(<div class="button">\s*<a class="sign-up btn btn-primary w-100"[^>]*>Sign Up \( Clients Only \)</a>\s*</div>)#i',
				'$1<div class="mt-3"><p class="mb-1 small"><em>Not a client yet?</em></p><a class="btn btn-primary w-100" href="/park-city/pricing">See our Packages!</a></div>',
				$html
			);
			$html = is_string( $html ) ? $html : '';
		}
	} else {
		$html = preg_replace(
			array(
				'#https://dtenorthernutah\.setmore\.com/classes/296cf2a6-453e-4158-ae5e-5fc6fb6976f7(?:\?[^"\'\s<>]*)?#i',
				'#https://dtenorthernutah\.setmore\.com/classes/01bf4346-ab04-4259-984b-dcada3da13b7(?:\?[^"\'\s<>]*)?#i',
			),
			array(
				'https://booking.setmore.com/scheduleappointment/9a5358b1-fa30-4386-97cf-bb96a80e4067/session/74a56dd7-e374-4c18-b037-a5fc3f4cebd3_20261212T170000Z',
				'https://booking.setmore.com/scheduleappointment/9a5358b1-fa30-4386-97cf-bb96a80e4067/session/32db4afa-8de5-4e23-8617-d4ddedde47f4_20261212T190000Z',
			),
			$html
		);
		$html = is_string( $html ) ? $html : '';
		$html = str_ireplace(
			array(
				'Saturdays @ 9:00am (June-August)<br />Saturdays @ 10:00am (September-May)',
				'Saturdays @ 11:00am (June-August)<br />Saturdays @ 12:00pm (September-May)',
			),
			array(
				'SATURDAYS (June-August @ 9:00 AM)<br />SATURDAYS (September-May @ 10:00 AM)',
				'SATURDAYS (June-August @ 11:00 AM)<br />SATURDAYS (September-May @ 12:00 PM)',
			),
			$html
		);
		// Update card titles to Mount Ogden Obedience Group Class & West Bountiful Obedience Group Class.
		$html = preg_replace(
			array(
				'#(<h2 class="h5 name">\s*)Obedience Group Class(\s*</h2>\s*<h3 class="h4 sub date-time">\s*SATURDAYS \(June-August @ 9:00 AM\))#i',
				'#(<h2 class="h5 name">\s*)Obedience Group Class(\s*</h2>\s*<h3 class="h4 sub date-time">\s*SATURDAYS \(June-August @ 11:00 AM\))#i',
			),
			array(
				'$1Mount Ogden Obedience Group Class$2',
				'$1West Bountiful Obedience Group Class$2',
			),
			$html
		);
		$html = is_string( $html ) ? $html : '';
		if ( false === strpos( $html, 'See our Packages!' ) ) {
			$html = preg_replace(
				'#(<div class="button">\s*<a class="sign-up btn btn-primary w-100"[^>]*>Sign Up \( Clients Only \)</a>\s*</div>)#i',
				'$1<div class="mt-3"><p class="mb-1 small"><em>Not a client yet?</em></p><a class="btn btn-primary w-100" href="/davis-weber-county/training">See our Packages!</a></div>',
				$html
			);
			$html = is_string( $html ) ? $html : '';
		}
	}

	// Ensure Google Maps iframes inside group-classes cards load immediately.
	if ( false !== stripos( $html, 'wi-group-classes-cards-1' ) ) {
		$html = preg_replace(
			'#(<iframe\b[^>]*?)\bnitro-lazy-src=(["\'])(https://www\.google\.com/maps/embed[^"\']+)\2#i',
			'$1src="$3"',
			$html
		);
		$html = is_string( $html ) ? $html : '';
	}

	return $html;
}

/**
 * Studio defaults for Cleveland metro group-class cards (GC + NEO).
 *
 * @param string $which greater-cleveland|northeast-ohio.
 * @return array{name:string,phone:string,address:string,areas:string,map_q:string}
 */
function dte_location_cleveland_group_studio( $which ) {
	$which = sanitize_title( (string) $which );
	$row   = null;
	if ( function_exists( 'dte_get_location_by_exact_slug' ) ) {
		$row = dte_get_location_by_exact_slug( $which );
	}

	$phone = ( is_array( $row ) && trim( (string) ( $row['phone'] ?? '' ) ) !== '' )
		? trim( (string) $row['phone'] )
		: '';
	$address = '';
	if ( is_array( $row ) ) {
		if ( function_exists( 'dte_location_public_listing_line' ) ) {
			$address = trim( (string) dte_location_public_listing_line( $row ) );
		}
		if ( $address === '' ) {
			$address = trim( (string) ( $row['address'] ?? '' ) );
		}
	}
	$name = ( is_array( $row ) && trim( (string) ( $row['name'] ?? '' ) ) !== '' )
		? trim( (string) $row['name'] )
		: '';

	if ( $which === 'greater-cleveland' ) {
		return array(
			'name'    => $name !== '' ? $name : 'Dog Training Elite Greater Cleveland',
			'phone'   => $phone !== '' ? $phone : '216-677-5673',
			'address' => $address !== '' ? $address : '23150 Lorain Rd, North Olmsted, OH 44070',
			'areas'   => 'Bay Village, Rocky River, and Westlake',
			'map_q'   => $address !== '' ? $address : '23150 Lorain Rd, North Olmsted, OH 44070',
		);
	}

	return array(
		'name'    => $name !== '' ? $name : 'Dog Training Elite Northeast Ohio',
		'phone'   => $phone !== '' ? $phone : '440-528-0721',
		'address' => $address !== '' ? $address : '6119 Highland Rd, Highland Heights, OH 44143',
		'areas'   => 'Willoughby and nearby Northeast Ohio communities',
		'map_q'   => $address !== '' ? $address : '6119 Highland Rd, Highland Heights, OH 44143',
	);
}

/**
 * One group-class card (no invented times — call for schedule).
 *
 * @param array{name:string,phone:string,address:string,areas:string,map_q:string} $studio Studio facts.
 * @return string
 */
function dte_location_cleveland_group_card_html( $studio ) {
	$phone_disp = trim( (string) ( $studio['phone'] ?? '' ) );
	$digits     = preg_replace( '/\D+/', '', $phone_disp );
	if ( strlen( (string) $digits ) === 11 && $digits[0] === '1' ) {
		$digits = substr( $digits, 1 );
	}
	if ( strlen( (string) $digits ) === 10 && function_exists( 'dte_location_format_phone' ) ) {
		$phone_disp = dte_location_format_phone( $digits );
	}
	$tel = $digits !== '' ? 'tel:' . $digits : '#';
	$map = 'https://maps.google.com/maps?q=' . rawurlencode( (string) $studio['map_q'] ) . '&z=15&output=embed';

	return '<div class="col-lg-6">'
		. '<div class="well item desktop-only- mobile-only- box-shadow" style="--background-color: var(--light); --border-color: 0;">'
		. '<div class="big-map"><iframe src="' . esc_url( $map ) . '" referrerpolicy="no-referrer-when-downgrade" style="border:0;" loading="lazy" title="' . esc_attr( $studio['name'] ) . ' map"></iframe></div>'
		. '<div class="details">'
		. '<h2 class="h5 name">Obedience Group Classes</h2>'
		. '<h3 class="h4 sub date-time">Call for current class times</h3>'
		. '<div class="description">Clients-only group sessions in ' . esc_html( $studio['areas'] )
		. ' after obedience training is completed. Contact the studio for the current schedule and signup.</div>'
		. '</div>'
		. '<hr class="color-quinary separator center-" style="--color: quinary; --height: 0.0625rem; --margin: 1.25rem; --width: 100%;">'
		. '<div class="location-details"><div class="location">'
		. '<h4 class="h6 location-name">' . esc_html( $studio['name'] ) . '</h4>'
		. '<p class="address">' . esc_html( $studio['address'] ) . '</p>'
		. '<a class="directions-link" href="#" data-google-directions-link="' . esc_attr( $studio['address'] ) . '" target="_blank" rel="nofollow">Directions <i class="fa-regular fa-chevron-right"></i></a>'
		. '</div></div>'
		. '<div class="button"><a class="sign-up btn btn-primary w-100" href="' . esc_url( $tel ) . '">Call to Sign Up'
		. ( $phone_disp !== '' ? ' · ' . esc_html( $phone_disp ) : '' )
		. '</a></div>'
		. '</div></div>';
}

/**
 * Whether this request is Cleveland hub / Greater Cleveland / Northeast Ohio.
 *
 * @param array<string, mixed> $location Location row.
 * @param string               $path     Request path.
 * @return bool
 */
function dte_location_is_cleveland_metro_group_market( $location, $path = '' ) {
	$path = trim( (string) $path, '/' );
	if ( $path === '' && function_exists( 'dte_request_path' ) ) {
		$path = trim( (string) dte_request_path(), '/' );
	}
	$seg0 = $path !== '' ? sanitize_title( strtok( $path, '/' ) ) : '';
	if ( in_array( $seg0, array( 'cleveland', 'greater-cleveland', 'northeast-ohio' ), true ) ) {
		return true;
	}

	$hits = array();
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$hits[] = dte_location_public_slug( $location );
	}
	if ( function_exists( 'dte_location_slug' ) && is_array( $location ) ) {
		$hits[] = dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' );
	}
	if ( is_array( $location ) && ! empty( $location['path'] ) ) {
		$hits[] = sanitize_title( basename( trim( (string) $location['path'], '/' ) ) );
	}
	foreach ( $hits as $hit ) {
		$hit = sanitize_title( (string) $hit );
		if ( in_array( $hit, array( 'cleveland', 'greater-cleveland', 'northeast-ohio', 'neohio' ), true ) ) {
			return true;
		}
	}
	if ( is_array( $location ) && ! empty( $location['name'] ) ) {
		$n = (string) $location['name'];
		if ( false !== stripos( $n, 'greater cleveland' ) || false !== stripos( $n, 'northeast ohio' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Restore Cleveland metro group-class cards after AZ schedule strip.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $rest     Path under studio.
 * @param string               $path     Full request path.
 * @return string
 */
function dte_location_apply_cleveland_group_classes( $html, $location, $rest = '', $path = '' ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$rest = trim( (string) $rest, '/' );
	if ( $rest !== 'training/group-classes' && $rest !== 'classes' ) {
		return $html;
	}
	if ( ! dte_location_is_cleveland_metro_group_market( $location, $path ) ) {
		return $html;
	}
	if ( false !== stripos( $html, 'id="dte-cleveland-group-classes"' ) || false !== stripos( $html, 'dte-cleveland-group-classes' ) ) {
		return $html;
	}

	$path = trim( (string) $path, '/' );
	if ( $path === '' && function_exists( 'dte_request_path' ) ) {
		$path = trim( (string) dte_request_path(), '/' );
	}
	$seg0 = $path !== '' ? sanitize_title( strtok( $path, '/' ) ) : '';
	$pick = '';
	if ( function_exists( 'dte_requested_hub_member' ) ) {
		$pick = dte_requested_hub_member( 'cleveland' );
	}
	$slug = function_exists( 'dte_location_public_slug' ) ? sanitize_title( (string) dte_location_public_slug( $location ) ) : '';

	$which = array();
	if ( $seg0 === 'greater-cleveland' || $slug === 'greater-cleveland' ) {
		$which = array( 'greater-cleveland' );
	} elseif ( $seg0 === 'northeast-ohio' || $slug === 'northeast-ohio' || $pick === 'northeast-ohio' ) {
		$which = array( 'northeast-ohio' );
	} elseif ( $seg0 === 'cleveland' ) {
		// Hub URL Josh/Megan use — show both metro studios so the page is not empty.
		$which = array( 'greater-cleveland', 'northeast-ohio' );
	} else {
		$which = array( 'northeast-ohio' );
	}

	$cards = '';
	foreach ( $which as $key ) {
		$cards .= dte_location_cleveland_group_card_html( dte_location_cleveland_group_studio( $key ) );
	}
	if ( $cards === '' ) {
		return $html;
	}

	$block = '<div class="container wi-group-classes-cards-1 stacked dte-cleveland-group-classes" id="dte-cleveland-group-classes">'
		. '<div class="row">' . $cards . '</div></div>';
	$css   = '<style id="dte-cleveland-group-classes-css">#group-classes .wi-form-location-select,#group-classes .outside-radius-element{display:none!important}'
		. '#group-classes h2.zipcode-header,#group-classes .zipcode-header{display:none!important}</style>';

	if ( false === stripos( $html, 'id="dte-cleveland-group-classes-css"' ) && false !== stripos( $html, '</head>' ) ) {
		$html = preg_replace( '#</head>#i', $css . '</head>', $html, 1 );
	}

	// Prefer replacing an existing (possibly emptied) cards container.
	if ( preg_match( '#<div\b[^>]*\bwi-group-classes-cards-1\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE ) && function_exists( 'dte_html_div_span' ) ) {
		$open = (int) $m[0][1];
		$span = dte_html_div_span( $html, $open );
		if ( $span ) {
			$html = substr( $html, 0, $open ) . $block . substr( $html, $span[1] + strlen( '</div>' ) );
		}
	} else {
		$anchor = stripos( $html, 'id="group-classes"' );
		if ( false === $anchor ) {
			$anchor = stripos( $html, "id='group-classes'" );
		}
		if ( false !== $anchor ) {
			$window = substr( $html, $anchor, 5000 );
			$needle = 'distractions screaming for their attention';
			$rel    = stripos( $window, $needle );
			if ( false !== $rel ) {
				$p_rel = stripos( $window, '</p>', $rel );
				if ( false !== $p_rel ) {
					$at   = $anchor + $p_rel + 4;
					$html = substr( $html, 0, $at ) . $block . substr( $html, $at );
				}
			}
		}
	}

	// Drop the leftover zip-finder prompt in this section once cards exist.
	$zip = 'Please Enter Your Zipcode to Find Group Classes Near You!';
	$zpos = stripos( $html, $zip );
	if ( false !== $zpos ) {
		$html = substr( $html, 0, $zpos ) . substr( $html, $zpos + strlen( $zip ) );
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
	if ( ! function_exists( 'dte_html_div_span' ) || ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$marker = (string) $marker;
	if ( $marker === '' ) {
		return $html;
	}

	$guard = 0;
	// Match marker only inside a DIV opening tag — CSS in <style> also names these classes.
	$pattern = '#<div\b[^>]*' . preg_quote( $marker, '#' ) . '[^>]*>#i';
	while ( $guard < 10 ) {
		++$guard;
		if ( ! preg_match( $pattern, $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$open = (int) $m[0][1];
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
 * Hub with no ?location= still needs the zip wall.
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
 * Shared-metro hub URL with no franchise selected yet.
 *
 * @param string $path Request path.
 * @return bool
 */
function dte_location_is_unpicked_shared_hub( $path ) {
	$segments = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
	if ( ! $segments || ! function_exists( 'dte_shared_hubs' ) ) {
		return false;
	}

	$slug = sanitize_title( $segments[0] );
	$hubs = dte_shared_hubs();
	if ( ! isset( $hubs[ $slug ] ) ) {
		return false;
	}

	return ! dte_location_studio_is_picked( $path );
}

/**
 * Old shared-city UX: city title + zip only until a franchise is chosen.
 * Hides call buttons, facility address, and location-card name/address.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
function dte_location_neutralize_unpicked_hub( $html, $path ) {
	if ( ! is_string( $html ) || $html === '' || ! dte_location_is_unpicked_shared_hub( $path ) ) {
		return $html;
	}

	if ( preg_match( '#<html\b[^>]*\bclass="#i', $html ) ) {
		$html = preg_replace( '#(<html\b[^>]*\bclass=")([^"]*)#i', '$1$2 dte-hub-unpicked', $html, 1 );
	} elseif ( preg_match( '#<html\b#i', $html ) ) {
		$html = preg_replace( '#<html\b#i', '<html class="dte-hub-unpicked"', $html, 1 );
	}

	if ( false === strpos( $html, 'id="dte-hub-unpicked"' ) ) {
		$unscreened = preg_replace( '#(<section\b[^>]*\bnv3-location-select\b[^>]*?)\bnitro-offscreen\b\s*#i', '$1', $html );
		if ( is_string( $unscreened ) ) {
			$html = $unscreened;
		}
		$css = '<style id="dte-hub-unpicked" nitro-exclude>'
			. 'html.dte-hub-unpicked a[href^="tel:"],'
			. 'html.dte-hub-unpicked .dte-facility-address,'
			. 'html.dte-hub-unpicked .wi-location-landing h6,'
			. 'html.dte-hub-unpicked .wi-location-landing .fran-dba,'
			. 'html.dte-hub-unpicked .wi-location-landing .fran-name,'
			. 'html.dte-hub-unpicked .wi-location-landing .address,'
			. 'html.dte-hub-unpicked .wi-location-landing address{display:none!important}'
			. 'html.dte-hub-unpicked .nv3-location-select,'
			. 'html.dte-hub-unpicked section:has(.wi-form-location-select),'
			. 'html.dte-hub-unpicked .wi-form-location-select,'
			. 'html.dte-hub-unpicked .zipcode-header,'
			. 'html.dte-hub-unpicked .outside-radius-element{display:block!important;visibility:visible!important}'
			. '</style>';
		$js  = '<script nitro-exclude>document.documentElement.classList.add("dte-hub-unpicked");document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".nv3-location-select,.wi-form-location-select").forEach(function(el){var s=el.closest("section");if(s)s.classList.remove("nitro-offscreen");});});</script>';
		if ( stripos( $html, '</head>' ) !== false ) {
			$repl = preg_replace( '#</head>#i', $css . $js . '</head>', $html, 1 );
			if ( is_string( $repl ) ) {
				$html = $repl;
			}
		} else {
			$html = $css . $js . $html;
		}
	}

	// Neutralize franchise identity left in the mirrored shell / schema.
	$path_segs = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
	$hub       = ! empty( $path_segs[0] ) ? sanitize_title( (string) $path_segs[0] ) : '';
	$city_labels = array(
		'austin'       => 'Austin',
		'boston'       => 'Boston',
		'chicago'      => 'Chicago',
		'cleveland'    => 'Cleveland',
		'houston'      => 'Houston',
		'orlando'      => 'Orlando',
		'philadelphia' => 'Philadelphia',
		'tampa'        => 'Tampa',
	);
	$city         = isset( $city_labels[ $hub ] ) ? $city_labels[ $hub ] : ucwords( str_replace( '-', ' ', $hub ) );
	$neutral_name = 'Dog Training Elite ' . $city;
	$safe_name    = esc_html( $neutral_name );
	$safe_city    = esc_html( $city );

	$repl = preg_replace(
		'#(<h6[^>]*>)\s*Dog Training Elite[^<]*(</h6>)#i',
		'$1' . $safe_name . '$2',
		$html
	);
	if ( is_string( $repl ) ) {
		$html = $repl;
	}

	// Hero sub lines that name a franchise metro (Greater Tampa, Northeast Ohio, etc.).
	$repl = preg_replace(
		'#(<div class="h4 sub[^"]*"[^>]*>)\s*Serving the [^<]*(</div>)#i',
		'$1Serving the ' . $safe_city . ' Area$2',
		$html,
		1
	);
	if ( is_string( $repl ) ) {
		$html = $repl;
	}

	// LocalBusiness schema: neutral name, strip franchise telephone/street (bounded blocks).
	$needle = 'application/ld+json';
	$offset = 0;
	while ( ( $pos = stripos( $html, $needle, $offset ) ) !== false ) {
		$head = substr( $html, 0, $pos );
		$start = strrpos( $head, '<script' );
		$end   = stripos( $html, '</script>', $pos );
		if ( false === $start || false === $end ) {
			break;
		}
		$block_len = $end + 9 - $start;
		if ( $block_len > 80000 ) {
			$offset = $end + 9;
			continue;
		}
		$block = substr( $html, $start, $block_len );
		if ( false === stripos( $block, 'LocalBusiness' ) && false === stripos( $block, 'ProfessionalService' ) ) {
			$offset = $end + 9;
			continue;
		}
		$new_block = $block;
		// All LocalBusiness DBA names in the block (graphs can list more than one).
		$new_block = preg_replace(
			'#"name"\s*:\s*"Dog Training Elite [^"]*"#',
			'"name": ' . wp_json_encode( $neutral_name ),
			$new_block
		);
		$new_block = preg_replace( '#,?\s*"telephone"\s*:\s*"[^"]*"#', '', $new_block );
		$new_block = preg_replace( '#,?\s*"tel"\s*:\s*"[^"]*"#', '', $new_block );
		$new_block = preg_replace( '#,?\s*"streetAddress"\s*:\s*"[^"]*"#', '', $new_block );
		$new_block = preg_replace( '#,?\s*"postalCode"\s*:\s*"[^"]*"#', '', $new_block );
		if ( ! is_string( $new_block ) ) {
			$offset = $end + 9;
			continue;
		}
		$html   = substr_replace( $html, $new_block, $start, $block_len );
		$offset = $start + strlen( $new_block );
	}

	// Image alts / badge copy that still name a franchise DBA.
	$repl = preg_replace(
		'#\bDog Training Elite (?:Northeast Ohio|Greater Cleveland|Greater Tampa|West Houston|North East Houston|South Houston|ChiTown|Chicagoland|South Boston|Hill Country|North Orlando|Greater Philadelphia|West Philadelphia)\b#i',
		$neutral_name,
		$html
	);
	if ( is_string( $repl ) ) {
		$html = $repl;
	}

	return is_string( $html ) ? $html : '';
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
		. 'html.dte-studio-picked header .item-append{display:flex!important;align-items:center!important;flex-wrap:nowrap;gap:.5rem}'
		. 'html.dte-studio-picked header .item-append .phone-btn{white-space:nowrap;align-self:center;line-height:1.2}'
		. '@media (max-width:575.98px){'
		. 'html.dte-studio-picked header .main-nav{gap:.35rem!important}'
		. 'html.dte-studio-picked header .main-nav .logo{flex:0 1 auto!important;max-width:84px!important;min-width:0!important}'
		. 'html.dte-studio-picked header .main-nav .logo img{max-width:100%!important;height:auto!important}'
		. 'html.dte-studio-picked header .main-nav .items{flex:1 1 auto!important;min-width:0!important;justify-content:flex-end!important;gap:.35rem!important}'
		. 'html.dte-studio-picked header .item-append{gap:.3rem!important}'
		. 'html.dte-studio-picked header .item-append .btn,html.dte-studio-picked header .item-append .phone-btn{font-size:.66rem!important;padding:.38rem .46rem!important;line-height:1.1!important;white-space:nowrap!important}'
		. '}'
		. 'html.dte-studio-picked .wi-package-card,html.dte-studio-picked .wi-package-card-alt,'
		. 'html.dte-studio-picked .dte-pricing-packages,html.dte-studio-picked .package-group{visibility:visible!important;display:block}'
		. '</style>';
	$js = $keep_zip
		? '<script nitro-exclude>document.documentElement.classList.add("dte-studio-picked");</script>'
		: <<<'JS'
<script nitro-exclude>(function(){
  document.documentElement.classList.add('dte-studio-picked');
  function isPageHero(box){
    if (!box || !box.classList) return false;
    if (box.classList.contains('nv3-location-select')) return false;
    if (box.classList.contains('hero-section')) return true;
    if (box.querySelector('.hero-container, h1.heading, .wi-icon-heading .heading')) return true;
    return false;
  }
  function hideZipCopy(box){
    box.querySelectorAll('h1,h2,h3,.h1,.h2,.h3,.subheading,.zipcode-header').forEach(function(el){
      var t = (el.textContent || '').toLowerCase();
      if (t.indexOf('zip') !== -1) el.style.setProperty('display','none','important');
    });
  }
  function hideZipWalls(){
    document.querySelectorAll('.wi-form-location-select').forEach(function(form){
      form.style.setProperty('display','none','important');
      var box = form.closest('section, article, .widget, .wi-teaser');
      if (!box || box.querySelector('.wi-package-card, .dte-pricing-packages, .package-group')) return;
      // Do not collapse real heroes (Meet the Team) — that smashed About into the header.
      if (isPageHero(box)) { hideZipCopy(box); return; }
      var t = (box.innerText || '').toLowerCase();
      if (t.indexOf('zip') !== -1 && t.indexOf('platinum') === -1) box.style.setProperty('display','none','important');
    });
    document.querySelectorAll('h1,h2,h3,.h1,.h2,.h3').forEach(function(h){
      var t = (h.textContent || '').toLowerCase();
      if (t.indexOf('enter your zip') === -1) return;
      var box = h.closest('section, article, .widget, .wi-teaser');
      if (!box || box.querySelector('.wi-package-card, .dte-pricing-packages, .package-group')) return;
      if (isPageHero(box)) { h.style.setProperty('display','none','important'); return; }
      box.style.setProperty('display','none','important');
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

/**
 * Keep Management → Location phone visible after CallRail/Nitro client swaps.
 *
 * Logged-in editors often see the admin number (uncached PHP). Anonymous
 * browsers can get a swapped or cached number; this re-asserts the row phone.
 *
 * @param string $html  Page HTML.
 * @param string $phone Display phone.
 * @param string $tel   Digits for tel: href.
 * @return string
 */
function dte_location_lock_admin_phone_script( $html, $phone, $tel ) {
	if ( ! is_string( $html ) || $html === '' || $phone === '' || $tel === '' ) {
		return $html;
	}
	if ( false !== strpos( $html, 'id="dte-admin-phone-lock"' ) ) {
		return $html;
	}

	$payload = wp_json_encode(
		array(
			'phone' => $phone,
			'tel'   => $tel,
		)
	);
	if ( ! is_string( $payload ) || $payload === '' ) {
		return $html;
	}

	$js = <<<'JS'
<script id="dte-admin-phone-lock" nitro-exclude>(function(){
  var cfg = __DTE_PHONE_CFG__;
  if (!cfg || !cfg.tel) return;
  var busy = false;
  function apply(){
    if (busy) return;
    busy = true;
    try {
      var href = 'tel:' + cfg.tel;
      document.querySelectorAll('a[href^="tel:"], a.phone-btn, button.phone-btn').forEach(function(el){
        if (el.matches && el.matches('[href^="sms:"]')) return;
        if (el.classList && el.classList.contains('text-btn')) return;
        if (el.hasAttribute('href') && el.getAttribute('href') !== href) el.setAttribute('href', href);
        // Picked studio: dial — do not open the empty shared zip modal.
        var target = (el.getAttribute('data-bs-target') || el.getAttribute('data-target') || '');
        if (target === '#shared_territory_modal' || el.classList.contains('phone-btn')) {
          el.removeAttribute('data-bs-toggle');
          el.removeAttribute('data-bs-target');
          el.removeAttribute('data-toggle');
          el.removeAttribute('data-target');
          var oc = el.getAttribute('onclick') || '';
          if (/preventDefault/i.test(oc)) el.removeAttribute('onclick');
        }
        var num = el.querySelector && el.querySelector('.phone-btn-number');
        if (num && num.textContent !== cfg.phone) num.textContent = cfg.phone;
        else if (!num) {
          var t = (el.textContent || '').trim();
          if (/^(\+?1[\s.\-]?)?\(?\d{3}\)?[\s.\-]?\d{3}[\s.\-]?\d{4}$/.test(t) && t !== cfg.phone) {
            el.textContent = cfg.phone;
          }
        }
      });
    } finally { busy = false; }
  }
  apply();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', apply);
  setTimeout(apply, 800);
  setTimeout(apply, 2500);
  try {
    var mo = new MutationObserver(function(){ apply(); });
    mo.observe(document.documentElement, {childList:true, subtree:true, characterData:true, attributes:true, attributeFilter:['href']});
    setTimeout(function(){ try { mo.disconnect(); } catch(e){} }, 8000);
  } catch(e) {}
})();</script>
JS;
	$js = str_replace( '__DTE_PHONE_CFG__', $payload, $js );

	if ( stripos( $html, '</body>' ) !== false ) {
		$repl = preg_replace( '#</body>#i', $js . '</body>', $html, 1 );
		return is_string( $repl ) ? $repl : $html . $js;
	}

	return $html . $js;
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

	// Hub ?location= pages are often edge-cached without the new Management phone.
	// Keep them out of Nitro/page-cache so WP Location phone always wins.
	if ( isset( $_GET['location'] ) && sanitize_title( wp_unslash( (string) $_GET['location'] ) ) !== '' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		}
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
				$inner = preg_replace_callback(
					'#(<span\b[^>]*phone-btn-number[^>]*>)(.*?)(</span>)#is',
					static function ( $sp ) use ( $safe ) {
						return $sp[1] . $safe . $sp[3];
					},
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

	// Shared hubs: Oak wires phone / Call Us to #shared_territory_modal (zip picker).
	// After a studio is picked we hide that zip UI, so the modal looks empty —
	// strip the modal hooks so the tel: link actually dials.
	$html = dte_location_strip_shared_territory_phone_modal( $html );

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
	$html    = is_string( $updated ) ? $updated : $html;

	return dte_location_lock_admin_phone_script( $html, $phone, $tel );
}

/**
 * Public /pricing path for a studio (hub members keep hub URL + ?location=).
 *
 * @param array<string, mixed> $location Location row.
 * @param string               $path     Request path.
 * @return string
 */
function dte_location_public_pricing_path( $location, $path = '' ) {
	$path = trim( (string) $path, '/' );
	$seg0 = $path !== '' ? sanitize_title( strtok( $path, '/' ) ) : '';

	$slug = '';
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$slug = sanitize_title( (string) dte_location_public_slug( $location ) );
	}
	if ( $slug === '' && function_exists( 'dte_location_slug' ) && is_array( $location ) ) {
		$slug = sanitize_title( (string) dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) );
	}

	if ( $seg0 !== '' && function_exists( 'dte_shared_hubs' ) && isset( dte_shared_hubs()[ $seg0 ] ) ) {
		$pick = function_exists( 'dte_requested_hub_member' ) ? dte_requested_hub_member( $seg0 ) : '';
		if ( $pick !== '' ) {
			return '/' . $seg0 . '/pricing?location=' . rawurlencode( $pick );
		}
		if ( $slug !== '' && $slug !== $seg0 && function_exists( 'dte_is_shared_hub_member' ) && dte_is_shared_hub_member( $slug ) ) {
			return '/' . $seg0 . '/pricing?location=' . rawurlencode( $slug );
		}
		return '/' . $seg0 . '/pricing';
	}

	if ( $slug !== '' && function_exists( 'dte_shared_hub_for_member' ) ) {
		$hub = dte_shared_hub_for_member( $slug );
		if ( $hub !== '' ) {
			return '/' . $hub . '/pricing?location=' . rawurlencode( $slug );
		}
		return '/' . $slug . '/pricing';
	}

	if ( $seg0 !== '' ) {
		return '/' . $seg0 . '/pricing';
	}

	return '/pricing';
}

/**
 * Send Pricing / See Training Packages CTAs to the studio pricing page
 * instead of the shared "Get started / enter zip" modal (#popupSharedPricing).
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @param string               $path     Request path.
 * @return string
 */
function dte_location_send_pricing_ctas_to_page( $html, $location, $path = '' ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// ONLY /cleveland/training/group-classes (Josh) and standalone /greater-cleveland/* (Megan).
	$path_norm  = trim( (string) $path, '/' );
	$is_gc      = (bool) preg_match( '#^greater-cleveland(?:/|$)#i', $path_norm );
	$is_cle_cls = (bool) preg_match( '#^cleveland/(?:training/group-classes|classes)/?$#i', $path_norm );
	if ( ! $is_gc && ! $is_cle_cls ) {
		return $html;
	}

	$pricing      = $is_gc ? '/greater-cleveland/pricing' : '/cleveland/pricing';
	$pricing_attr = esc_url( $pricing );

	// 1) Header "Pricing" (and any control) that opens #popupSharedPricing → real pricing URL.
	$updated = preg_replace_callback(
		'#<(a|button)\b([^>]*)>#i',
		static function ( $m ) use ( $pricing_attr ) {
			$tag   = $m[1];
			$attrs = $m[2];
			if ( ! preg_match( '/data-(?:bs-)?target=(["\'])#popupSharedPricing\1/i', $attrs ) ) {
				return $m[0];
			}
			$attrs = preg_replace( '#\s*data-bs-toggle=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-bs-target=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-toggle=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-target=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*onclick=(["\'])[^"\']*preventDefault[^"\']*\1#i', '', $attrs );
			if ( preg_match( '#\bhref=(["\'])[^"\']*\1#i', $attrs ) ) {
				$attrs = preg_replace( '#\bhref=(["\'])[^"\']*\1#i', 'href="' . $pricing_attr . '"', $attrs );
			} else {
				$attrs .= ' href="' . $pricing_attr . '"';
			}
			return '<' . $tag . $attrs . '>';
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// 2) "See (Our) Training Packages" anchors → same pricing URL (not /get-started or wrong hub).
	$updated = preg_replace_callback(
		'#<a\b([^>]*)>((?:[^<]|<(?!/a>))*?Training\s+Packages(?:[^<]|<(?!/a>))*?)</a>#is',
		static function ( $m ) use ( $pricing_attr ) {
			$attrs = $m[1];
			$inner = $m[2];
			$attrs = preg_replace( '#\s*data-bs-toggle=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-bs-target=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-toggle=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-target=(["\'])[^"\']*\1#i', '', $attrs );
			if ( preg_match( '#\bhref=(["\'])[^"\']*\1#i', $attrs ) ) {
				$attrs = preg_replace( '#\bhref=(["\'])[^"\']*\1#i', 'href="' . $pricing_attr . '"', $attrs );
			} else {
				$attrs .= ' href="' . $pricing_attr . '"';
			}
			return '<a' . $attrs . '>' . $inner . '</a>';
		},
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// On standalone /greater-cleveland/*, also rewrite any ?v=pkg hrefs to /greater-cleveland/pricing.
	if ( $is_gc ) {
		$updated = preg_replace(
			'#href=(["\'])(?:https?://[^"\']*)?(?:/greater-cleveland)?/?\?v=pkg\1#i',
			'href="' . $pricing_attr . '"',
			$html
		);
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	return $html;
}

/**
 * Remove shared-territory modal triggers from call/phone links so tel: works.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_location_strip_shared_territory_phone_modal( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$updated = preg_replace_callback(
		'#<(a|button)\b([^>]*)>#i',
		static function ( $m ) {
			$attrs = $m[2];
			$is_phone = (bool) preg_match( '#\bphone-btn\b#i', $attrs );
			$is_tel   = (bool) preg_match( '#href=(["\'])tel:#i', $attrs );
			$is_modal = (bool) preg_match( '/data-(?:bs-)?target=(["\'])#shared_territory_modal\1/i', $attrs );
			if ( ! $is_modal && ! ( $is_phone && preg_match( '/data-(?:bs-)?toggle=(["\'])modal\1/i', $attrs ) ) ) {
				return $m[0];
			}
			if ( ! $is_phone && ! $is_tel && ! $is_modal ) {
				return $m[0];
			}
			// Keep non-call controls that open the shared modal (e.g. nav "Select location").
			if ( ! $is_phone && ! $is_tel ) {
				return $m[0];
			}

			$attrs = preg_replace( '#\s*data-bs-toggle=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-bs-target=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-toggle=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*data-target=(["\'])[^"\']*\1#i', '', $attrs );
			$attrs = preg_replace( '#\s*onclick=(["\'])[^"\']*preventDefault[^"\']*\1#i', '', $attrs );
			return '<' . $m[1] . $attrs . '>';
		},
		$html
	);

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
  function clearMsg(form){
    if (!form) return;
    var old = form.querySelector('.dte-zip-not-in-area');
    if (old && old.parentNode) old.parentNode.removeChild(old);
  }
  function showMsg(form, zipEl, title, body, showLocLink){
    clearMsg(form);
    var box = document.createElement('div');
    box.className = 'dte-zip-not-in-area';
    box.setAttribute('role', 'alert');
    box.style.cssText = 'margin-top:8px;padding:10px 12px;border-radius:6px;background:#fff4f4;border:1px solid #e0a0a0;color:#7a1c1c;font-size:14px;line-height:1.4;text-align:left;';
    var strong = document.createElement('strong');
    strong.textContent = title + ' ';
    box.appendChild(strong);
    var span = document.createElement('span');
    span.textContent = body;
    box.appendChild(span);
    if (showLocLink){
      box.appendChild(document.createTextNode(' '));
      var a = document.createElement('a');
      a.href = '/locations';
      a.textContent = 'View all locations';
      a.style.cssText = 'color:#004aad;font-weight:600;text-decoration:underline;';
      box.appendChild(a);
    }
    var rowEl = form.querySelector('.row') || zipEl.closest('.form-group') || zipEl;
    if (rowEl && rowEl.parentNode) rowEl.parentNode.insertBefore(box, rowEl.nextSibling);
    else form.appendChild(box);
  }
  function run(form){
    if (!form || !form.querySelector) return false;
    if (form.closest && form.closest('.oak_contact_form, .oak_contact_form_wrapper')) return false;
    var zipEl = form.querySelector('.zip-location');
    if (!zipEl) return false;
    var z = digits(zipEl.value);
    zipEl.setCustomValidity('');
    clearMsg(form);
    if (z.length !== 5){
      showMsg(form, zipEl, 'Invalid ZIP code:', 'Please enter a valid 5-digit ZIP code.', false);
      try { zipEl.focus(); } catch(err){}
      return true;
    }
    var row = find(z);
    if (!row){
      showMsg(form, zipEl, 'Not in your area:', 'We do not currently have a Dog Training Elite location serving ZIP ' + z + '.', true);
      try { zipEl.focus(); } catch(err){}
      return true;
    }
    go(row);
    return true;
  }
  function isLocationPickerZip(el){
    if (!el || !el.classList || !el.classList.contains('zip-location')) return false;
    var form = el.closest ? el.closest('form') : null;
    if (form && form.closest && form.closest('.oak_contact_form, .oak_contact_form_wrapper')) return false;
    return true;
  }
  ['input', 'keyup', 'change', 'blur'].forEach(function(evt){
    document.addEventListener(evt, function(e){
      var el = e.target;
      if (!isLocationPickerZip(el)) return;
      e.stopImmediatePropagation();
      if (evt === 'input'){
        el.setCustomValidity('');
        clearMsg(el.closest('form'));
      }
    }, true);
  });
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
	$hub_unpicked = dte_location_is_unpicked_shared_hub( $path );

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
		// Unpicked shared hubs keep the city URL in nav (cleveland/tampa), not the first member slug.
		$path_segs = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
		$nav_slug  = ( $hub_unpicked && ! empty( $path_segs[0] ) ) ? sanitize_title( (string) $path_segs[0] ) : $slug;
		$has_phoenix_url = strpos( $html, 'href="/phoenix/' ) !== false || strpos( $html, 'href="/phoenix"' ) !== false;
		if ( $has_phoenix_url ) {
			$html = dte_location_adopt_phoenix_shell( $html, $location );
		} else {
			$html = dte_location_prefix_nav( $html, $nav_slug !== '' ? $nav_slug : $slug );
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
	// Cleveland hub / GC / NEO: restore local group-class cards after AZ strip (runs even when hub is unpicked).
	if ( ( $rest === 'training/group-classes' || $rest === 'classes' ) && function_exists( 'dte_location_apply_cleveland_group_classes' ) ) {
		$html = dte_location_apply_cleveland_group_classes( $html, $location, $rest, $path );
	}
	if ( ( $rest === 'training/group-classes' || $rest === 'classes' ) && function_exists( 'dte_location_apply_utah_group_classes' ) ) {
		$html = dte_location_apply_utah_group_classes( $html, $location );
	}

	if ( $rest === '' && ! $hub_unpicked && function_exists( 'dte_apply_location_frontend' ) ) {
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
	// Franchise-specific rewrites only after a studio is picked on shared hubs.
	if ( ! $hub_unpicked ) {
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
		if ( function_exists( 'dte_location_apply_greater_cleveland_fixes' ) ) {
			$html = dte_location_apply_greater_cleveland_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_providence_fixes' ) ) {
			$html = dte_location_apply_providence_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_indianapolis_fixes' ) ) {
			$html = dte_location_apply_indianapolis_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_kansas_city_fixes' ) ) {
			$html = dte_location_apply_kansas_city_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_durham_raleigh_fixes' ) ) {
			$html = dte_location_apply_durham_raleigh_fixes( $html, $location );
		}
		if ( function_exists( 'dte_location_apply_colorado_hill_country_fixes' ) ) {
			$html = dte_location_apply_colorado_hill_country_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_minneapolis_fixes' ) ) {
			$html = dte_location_apply_minneapolis_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_oklahoma_fixes' ) ) {
			$html = dte_location_apply_oklahoma_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_greenville_fixes' ) ) {
			$html = dte_location_apply_greenville_fixes( $html, $location, $rest );
		}
	if ( function_exists( 'dte_location_apply_las_vegas_fixes' ) ) {
			$html = dte_location_apply_las_vegas_fixes( $html, $location );
		}
		if ( function_exists( 'dte_location_apply_green_bay_fixes' ) ) {
			$html = dte_location_apply_green_bay_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_kentuckiana_fixes' ) ) {
			$html = dte_location_apply_kentuckiana_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_charlotte_fixes' ) ) {
			$html = dte_location_apply_charlotte_fixes( $html, $location, $rest );
		}
	}

	// #34: Ensure rel="canonical" and a single <h1> on /cleveland/cities-we-serve and /cleveland/about/payment-options.
	$req_norm = '/' . trim( (string) ( function_exists( 'dte_request_path' ) ? dte_request_path() : '' ), '/' );
	if ( in_array( $req_norm, array( '/cleveland/cities-we-serve', '/cleveland/about/payment-options' ), true ) ) {
		if ( false === stripos( $html, 'rel="canonical"' ) && false === stripos( $html, "rel='canonical'" ) ) {
			$head_close = stripos( $html, '</head>' );
			if ( false !== $head_close ) {
				$canon = '<link rel="canonical" href="https://www.dogtrainingelite.com' . esc_attr( $req_norm ) . '" />';
				$html  = substr( $html, 0, $head_close ) . $canon . substr( $html, $head_close );
			}
		}
		if ( 0 === preg_match( '/<h1\b/i', $html ) ) {
			$hdr_end = stripos( $html, '</header>' );
			$search_from = false !== $hdr_end ? $hdr_end : 0;
			$tail = substr( $html, $search_from );
			$new_tail = preg_replace( '#<h2(\b[^>]*)>(.*?)</h2>#is', '<h1$1>$2</h1>', $tail, 1 );
			if ( is_string( $new_tail ) && $new_tail !== $tail ) {
				$html = substr( $html, 0, $search_from ) . $new_tail;
			}
		}
	}

	if ( $rest === 'cities-we-serve' && ! dte_location_html_is_published_cities_index( $html ) ) {
		if ( $saved ) {
			$html = dte_location_fill_service_cities( $html, $location );
		} else {
			if ( ! $hub_unpicked && $slug !== '' && function_exists( 'dte_apply_location_frontend' ) ) {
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

	if ( ! $hub_unpicked ) {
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
		if ( function_exists( 'dte_location_apply_greater_cleveland_fixes' ) ) {
			$html = dte_location_apply_greater_cleveland_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_providence_fixes' ) ) {
			$html = dte_location_apply_providence_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_indianapolis_fixes' ) ) {
			$html = dte_location_apply_indianapolis_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_kansas_city_fixes' ) ) {
			$html = dte_location_apply_kansas_city_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_durham_raleigh_fixes' ) ) {
			$html = dte_location_apply_durham_raleigh_fixes( $html, $location );
		}
		if ( function_exists( 'dte_location_apply_colorado_hill_country_fixes' ) ) {
			$html = dte_location_apply_colorado_hill_country_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_minneapolis_fixes' ) ) {
			$html = dte_location_apply_minneapolis_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_oklahoma_fixes' ) ) {
			$html = dte_location_apply_oklahoma_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_greenville_fixes' ) ) {
			$html = dte_location_apply_greenville_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_las_vegas_fixes' ) ) {
			$html = dte_location_apply_las_vegas_fixes( $html, $location );
		}
		if ( function_exists( 'dte_location_apply_manchester_fixes' ) ) {
			$html = dte_location_apply_manchester_fixes( $html, $location );
		}
		if ( function_exists( 'dte_location_apply_augusta_fixes' ) ) {
			$html = dte_location_apply_augusta_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_savannah_fixes' ) ) {
			$html = dte_location_apply_savannah_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_charleston_fixes' ) ) {
			$html = dte_location_apply_charleston_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_richmond_fixes' ) ) {
			$html = dte_location_apply_richmond_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_grand_rapids_fixes' ) ) {
			$html = dte_location_apply_grand_rapids_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_san_antonio_fixes' ) ) {
			$html = dte_location_apply_san_antonio_fixes( $html, $location, $rest );
		}
		if ( function_exists( 'dte_location_apply_green_bay_fixes' ) ) {
			$html = dte_location_apply_green_bay_fixes( $html, $location, $rest );
		}
		// Package shell can restore In-Home-active tabs; re-apply facility page fixes.
		if ( $rest === 'facility-training' && function_exists( 'dte_location_sarasota_facility_training_fixes' ) && function_exists( 'dte_location_is_sarasota_market' ) && dte_location_is_sarasota_market( $location ) ) {
			$html = dte_location_sarasota_facility_training_fixes( $html );
		}
		if ( ( 'blog' === $rest || 0 === strpos( $rest, 'blog/' ) ) && function_exists( 'dte_location_is_sarasota_market' ) && dte_location_is_sarasota_market( $location ) && false === stripos( $html, 'dte-sarasota-blog-addr-fix' ) ) {
			$css  = '<style id="dte-sarasota-blog-addr-fix">.hero-section .dte-facility-address,.dte-facility-address{color:var(--tertiary,#4a4a4a)!important}</style>';
			$html = false !== stripos( $html, '</head>' ) ? str_ireplace( '</head>', $css . '</head>', $html ) : $css . $html;
		}
	}
	if ( ( 'blog' === $rest || 0 === strpos( $rest, 'blog/' ) ) && function_exists( 'dte_location_fix_blog_images' ) ) {
		$html = dte_location_fix_blog_images( $html );
	}
	if ( $rest === 'pricing' || substr( $rest, -8 ) === '/pricing' ) {
		$html = dte_unlazy_nitro_images( $html );
		if ( $slug !== '' ) {
			dte_location_remember_pricing_packages( $html, $slug );
		}
	}
	// Home/mirrors can show ",695" after preg_replace ate "$2" — restore from /pricing.
	$html = dte_location_repair_mangled_package_prices( $html, $location );
	if ( function_exists( 'dte_location_apply_durham_raleigh_fixes' ) ) {
		$html = dte_location_apply_durham_raleigh_fixes( $html, $location );
	}
	if ( function_exists( 'dte_apply_location_widgets' ) ) {
		$html = dte_apply_location_widgets( $html, $location );
		if ( 'greater-cleveland' === $slug ) {
			$html = preg_replace(
				'#(https?://(?:www\.)?dogtrainingelite\.com)?/cleveland/privacy-policy\b#i',
				'$1/greater-cleveland/privacy-policy',
				$html
			);
			$html = is_string( $html ) ? $html : '';
		}
	}
	if ( ! $hub_unpicked && function_exists( 'dte_location_apply_directory_social' ) ) {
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

	// Packages / widgets can re-inject old tel: links — phone must win last (picked hubs only).
	if ( ! $hub_unpicked ) {
		$html = dte_location_apply_phone( $html, $location );
	}

	$html = dte_location_neutralize_unpicked_hub( $html, $path );

	// Late: ONLY Cleveland group-classes Pricing / See Training Packages → /cleveland/pricing.
	if ( function_exists( 'dte_location_send_pricing_ctas_to_page' ) ) {
		$html = dte_location_send_pricing_ctas_to_page( $html, $location, $path );
	}

	return $html;
}

add_action( 'init', 'dte_location_pages_install', 30 );
add_action( 'template_redirect', 'dte_location_page_prepare_request', 1 );
add_filter( 'template_include', 'dte_location_page_template', 99 );
