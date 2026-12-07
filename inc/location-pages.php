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
 * Cities for this studio: the admin list, plus every city page already on disk or already linked.
 *
 * @param array<string, mixed> $location Location row.
 * @return array<int, array{name:string,slug:string}>
 */
function dte_location_service_cities( $location ) {
	static $cache = array();

	$id = isset( $location['id'] ) ? (int) $location['id'] : 0;
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	$cache_key = $id . ':' . $public;
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$known = dte_location_disk_cities( $location );
	foreach ( dte_location_linked_cities( $location ) as $linked_slug => $label ) {
		if ( ! isset( $known[ $linked_slug ] ) ) {
			$known[ $linked_slug ] = $label;
		}
	}
	$used  = array();
	$cities = array();
	$lines = preg_split( '/\r\n|\r|\n/', isset( $location['areas'] ) ? (string) $location['areas'] : '' );
	if ( ! is_array( $lines ) ) {
		$lines = array();
	}

	foreach ( $lines as $line ) {
		$name = trim( (string) $line );
		if ( $name === '' ) {
			continue;
		}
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
		$cities[] = array(
			'name' => $name,
			'slug' => $slug,
		);
	}

	foreach ( $known as $known_slug => $label ) {
		if ( isset( $used[ $known_slug ] ) ) {
			continue;
		}
		$used[ $known_slug ] = true;
		$cities[] = array(
			'name' => $label,
			'slug' => $known_slug,
		);
	}

	foreach ( dte_location_published_city_slugs( $location ) as $published_slug ) {
		if ( isset( $used[ $published_slug ] ) ) {
			continue;
		}
		$used[ $published_slug ] = true;
		$cities[] = array(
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

	$cache[ $cache_key ] = $cities;

	return $cities;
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
		if ( preg_match( '#https://g\.page/[A-Za-z0-9.\-_/]+(?:\?[A-Za-z0-9=&%._-]*)?#', $html, $match ) ) {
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
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_strip_foreign_instagram( $html, $location ) {
	$slug = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : '';
	if ( $slug === 'richmond' || $slug === 'richmond-va' ) {
		return $html;
	}

	return dte_location_remove_class_cards_labeled( $html, array( 'Watermelon Festival', 'Carytown Watermelon' ) );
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

	$fetched = dte_location_fetch_production_html( $path );
	if ( ! empty( $GLOBALS['dte_city_redirect'] ) ) {
		return '';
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

	$cache_key = 'dte_city_prod_v3_' . md5( $path );
	$cached    = get_transient( $cache_key );
	if ( is_string( $cached ) && strpos( $cached, 'redirect:' ) === 0 && strpos( $cached, '\\' ) === false ) {
		$GLOBALS['dte_city_redirect'] = substr( $cached, 9 );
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
	if ( function_exists( 'dte_locations_replace_div_inner' ) ) {
		$html = dte_locations_replace_div_inner(
			$html,
			'<div class="wi-surrounding-list row">',
			dte_location_cities_links_inner( $location )
		);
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

	$shell = dte_location_pricing_package_shell();
	if ( $shell === '' ) {
		return $html;
	}

	$location = dte_location_phone_with_hub_fallback( $location );
	$phone    = trim( (string) $location['phone'] );
	$tel      = preg_replace( '/[^\d+]/', '', $phone );
	if ( $phone !== '' && is_string( $tel ) && $tel !== '' ) {
		$shell = preg_replace( '#href=(["\'])tel:[^"\']+\1#', 'href="tel:' . esc_attr( $tel ) . '"', $shell );
		$shell = str_replace( array( '720-689-0720', '7206890720' ), $phone, $shell );
	}

	$shell = dte_location_localize_pricing_copy( $shell, $location );
	$shell = '<div class="dte-pricing-packages">' . $shell . '</div>';
	if ( preg_match( '#<div[^>]*\bwi-packages-category-list[^>]*>#i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
		$at = $match[0][1] + strlen( $match[0][0] );
		return substr( $html, 0, $at ) . $shell . substr( $html, $at );
	}

	$updated = preg_replace( '#</main>#i', $shell . '</main>', $html, 1 );
	return is_string( $updated ) ? $updated : $html . $shell;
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
	$phone = trim( (string) $location['phone'] );
	$tel   = preg_replace( '/[^\d+]/', '', $phone );
	if ( $phone === '' || ! is_string( $tel ) || $tel === '' ) {
		return $html;
	}

	$safe = esc_html( $phone );
	$href = esc_attr( 'tel:' . $tel );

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
			$html = dte_location_retitle_generated( $html, 'Dog Training in ' . $place );
		}
	}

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
		$html = dte_location_localize_pricing_copy( $html, $location );
		$html = dte_location_unlock_picked_studio( $html, $path );
	}
	if ( $rest === 'pricing' || substr( $rest, -8 ) === '/pricing' ) {
		$html = dte_unlazy_nitro_images( $html );
	}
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

	return $html;
}

add_action( 'init', 'dte_location_pages_install', 30 );
add_action( 'template_redirect', 'dte_location_page_prepare_request', 1 );
add_filter( 'template_include', 'dte_location_page_template', 99 );
