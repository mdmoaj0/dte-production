<?php
/**
 * Publish the designed marketing pages under Pages.
 *
 * Each page keeps its template and Customizer copy. This file only creates
 * the WordPress page records so they appear in admin with the live URLs.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_PAGES_VERSION = '2';

/**
 * Designed pages to publish, with SEO from pages.csv when present.
 *
 * Parents must appear before their children.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_pages_definitions() {
	static $pages = null;
	if ( $pages !== null ) {
		return $pages;
	}

	$builtin = array();
	foreach ( dte_pages_builtin() as $page ) {
		$builtin[ $page['key'] ] = $page;
	}

	$csv = function_exists( 'dte_records_read_csv' )
		? dte_records_read_csv( get_template_directory() . '/pages.csv' )
		: array();

	$pages = array();
	$seen  = array();
	foreach ( $csv as $row ) {
		$page = dte_pages_from_row( $row, $builtin );
		if ( ! $page ) {
			continue;
		}
		$pages[]            = $page;
		$seen[ $page['key'] ] = true;
	}

	foreach ( $builtin as $key => $page ) {
		if ( empty( $seen[ $key ] ) ) {
			$pages[] = $page;
		}
	}

	if ( function_exists( 'dte_location_page_definitions' ) ) {
		foreach ( dte_location_page_definitions() as $page ) {
			if ( empty( $seen[ $page['key'] ] ) ) {
				$pages[]              = $page;
				$seen[ $page['key'] ] = true;
			}
		}
	}

	usort( $pages, 'dte_pages_sort' );

	return $pages;
}

/**
 * Built-in page map. pages.csv can fill SEO and keep these URLs.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_pages_builtin() {
	return array(
		array(
			'key'       => 'home',
			'title'     => 'Home',
			'slug'      => 'home',
			'path'      => '/',
			'parent'    => '',
			'template'  => 'front-page.php',
			'panel'     => 'dte_home',
			'front'     => true,
			'menu_order'=> 1,
		),
		array(
			'key'       => 'about',
			'title'     => 'About',
			'slug'      => 'about',
			'path'      => '/about',
			'parent'    => '',
			'template'  => 'about.php',
			'panel'     => 'dte_about',
			'menu_order'=> 10,
		),
		array(
			'key'       => 'about-reviews',
			'title'     => 'Reviews',
			'slug'      => 'reviews',
			'path'      => '/about/reviews',
			'parent'    => 'about',
			'template'  => 'about-reviews.php',
			'panel'     => 'dte_reviews',
			'menu_order'=> 11,
		),
		array(
			'key'       => 'about-faqs',
			'title'     => 'FAQs',
			'slug'      => 'faqs',
			'path'      => '/about/faqs',
			'parent'    => 'about',
			'template'  => 'about-faqs.php',
			'panel'     => 'dte_faqs',
			'menu_order'=> 12,
		),
		array(
			'key'       => 'about-meet-trainers',
			'title'     => 'Meet the Trainers',
			'slug'      => 'meet-trainers',
			'path'      => '/about/meet-trainers',
			'parent'    => 'about',
			'template'  => 'about-meet-trainers.php',
			'panel'     => 'dte_trainers',
			'menu_order'=> 13,
		),
		array(
			'key'       => 'about-gallery',
			'title'     => 'Gallery',
			'slug'      => 'gallery',
			'path'      => '/about/gallery',
			'parent'    => 'about',
			'template'  => 'about-gallery.php',
			'panel'     => 'dte_galpg',
			'menu_order'=> 14,
		),
		array(
			'key'       => 'blog',
			'title'     => 'Blog',
			'slug'      => 'blog',
			'path'      => '/blog',
			'parent'    => '',
			'template'  => 'blog.php',
			'panel'     => 'dte_blogpg',
			'menu_order'=> 20,
		),
		array(
			'key'       => 'training',
			'title'     => 'Training',
			'slug'      => 'training',
			'path'      => '/training',
			'parent'    => '',
			'template'  => 'training.php',
			'panel'     => 'dte_train',
			'menu_order'=> 30,
		),
		array(
			'key'       => 'training-obedience',
			'title'     => 'Obedience',
			'slug'      => 'obedience',
			'path'      => '/training/obedience',
			'parent'    => 'training',
			'template'  => 'training-obedience.php',
			'panel'     => 'dte_obey',
			'menu_order'=> 31,
		),
		array(
			'key'       => 'training-puppy',
			'title'     => 'Puppy',
			'slug'      => 'puppy',
			'path'      => '/training/puppy',
			'parent'    => 'training',
			'template'  => 'training-puppy.php',
			'panel'     => 'dte_puppy',
			'menu_order'=> 32,
		),
		array(
			'key'       => 'training-service-dog',
			'title'     => 'Service Dog',
			'slug'      => 'service-dog',
			'path'      => '/training/service-dog',
			'parent'    => 'training',
			'template'  => 'training-service-dog.php',
			'panel'     => 'dte_service',
			'menu_order'=> 33,
		),
		array(
			'key'       => 'training-anxiety-aggression',
			'title'     => 'Anxiety & Aggression',
			'slug'      => 'anxiety-aggression',
			'path'      => '/training/anxiety-aggression',
			'parent'    => 'training',
			'template'  => 'training-anxiety-aggression.php',
			'panel'     => 'dte_anxiety',
			'menu_order'=> 34,
		),
		array(
			'key'       => 'training-therapy-dog',
			'title'     => 'Therapy Dog',
			'slug'      => 'therapy-dog-training-program',
			'path'      => '/training/therapy-dog-training-program',
			'parent'    => 'training',
			'template'  => 'training-therapy-dog.php',
			'panel'     => 'dte_therapy',
			'menu_order'=> 35,
		),
		array(
			'key'       => 'training-personal-protection',
			'title'     => 'Personal Protection',
			'slug'      => 'personal-protection',
			'path'      => '/training/personal-protection',
			'parent'    => 'training',
			'template'  => 'training-personal-protection.php',
			'panel'     => 'dte_protect',
			'menu_order'=> 36,
		),
		array(
			'key'       => 'training-group-classes',
			'title'     => 'Group Classes',
			'slug'      => 'group-classes',
			'path'      => '/training/group-classes',
			'parent'    => 'training',
			'template'  => 'training-group-classes.php',
			'panel'     => 'dte_group',
			'menu_order'=> 37,
		),
		array(
			'key'       => 'behavior-solutions',
			'title'     => 'Behavior Solutions',
			'slug'      => 'behavior-solutions',
			'path'      => '/behavior-solutions',
			'parent'    => '',
			'template'  => 'behavior-solutions.php',
			'panel'     => 'dte_behave',
			'menu_order'=> 40,
		),
		array(
			'key'       => 'behavior-socialization',
			'title'     => 'Socialization',
			'slug'      => 'socialization',
			'path'      => '/behavior-solutions/socialization',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-socialization.php',
			'panel'     => 'dte_social',
			'menu_order'=> 41,
		),
		array(
			'key'       => 'behavior-biting',
			'title'     => 'Biting',
			'slug'      => 'biting',
			'path'      => '/behavior-solutions/biting',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-biting.php',
			'panel'     => 'dte_biting',
			'menu_order'=> 42,
		),
		array(
			'key'       => 'behavior-fear',
			'title'     => 'Fear & Reactiveness',
			'slug'      => 'fear-and-reactiveness',
			'path'      => '/behavior-solutions/fear-and-reactiveness',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-fear-and-reactiveness.php',
			'panel'     => 'dte_fear',
			'menu_order'=> 43,
		),
		array(
			'key'       => 'behavior-barking',
			'title'     => 'Excessive Barking',
			'slug'      => 'excessive-barking',
			'path'      => '/behavior-solutions/excessive-barking',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-excessive-barking.php',
			'panel'     => 'dte_barking',
			'menu_order'=> 44,
		),
		array(
			'key'       => 'behavior-staying',
			'title'     => 'Staying and Coming',
			'slug'      => 'staying-and-coming',
			'path'      => '/behavior-solutions/staying-and-coming',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-staying-and-coming.php',
			'panel'     => 'dte_staying',
			'menu_order'=> 45,
		),
		array(
			'key'       => 'behavior-chewing',
			'title'     => 'Destructive Chewing and Digging',
			'slug'      => 'destructive-chewing-and-digging',
			'path'      => '/behavior-solutions/destructive-chewing-and-digging',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-destructive-chewing-and-digging.php',
			'panel'     => 'dte_chewing',
			'menu_order'=> 46,
		),
		array(
			'key'       => 'behavior-potty',
			'title'     => 'Potty Training',
			'slug'      => 'potty-training',
			'path'      => '/behavior-solutions/potty-training',
			'parent'    => 'behavior-solutions',
			'template'  => 'behavior-solutions-potty-training.php',
			'panel'     => 'dte_potty',
			'menu_order'=> 47,
		),
	);
}

/**
 * Overlay CSV fields onto a designed page without dropping required keys.
 *
 * Empty CSV cells are ignored so an import cannot wipe titles or SEO.
 *
 * @param array<string, mixed> $page Built-in page.
 * @param array<string, mixed> $row  CSV row.
 * @return array<string, mixed>
 */
function dte_pages_merge_row( $page, $row ) {
	$keys = array(
		'title',
		'slug',
		'path',
		'parent',
		'template',
		'panel',
		'status',
		'menu_order',
		'front',
		'seo_title',
		'meta_description',
		'meta_keywords',
		'og_title',
		'og_description',
		'canonical',
	);

	foreach ( $keys as $key ) {
		if ( ! isset( $row[ $key ] ) ) {
			continue;
		}
		$value = trim( (string) $row[ $key ] );
		if ( $value === '' ) {
			continue;
		}
		if ( $key === 'menu_order' ) {
			$page[ $key ] = (int) $value;
		} elseif ( $key === 'front' ) {
			$page[ $key ] = in_array( strtolower( $value ), array( '1', 'true', 'yes' ), true );
		} else {
			$page[ $key ] = $value;
		}
	}

	return $page;
}

/**
 * Build a page definition from a CSV row, using the designed map when known.
 *
 * @param array<string, mixed>              $row     CSV row.
 * @param array<string, array<string, mixed>> $builtin Designed pages keyed by key.
 * @return array<string, mixed>|null
 */
function dte_pages_from_row( $row, $builtin ) {
	$key = isset( $row['key'] ) ? sanitize_key( (string) $row['key'] ) : '';
	if ( $key === '' ) {
		return null;
	}

	$title  = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
	$slug   = isset( $row['slug'] ) ? sanitize_title( (string) $row['slug'] ) : '';
	$path   = isset( $row['path'] ) ? trim( (string) $row['path'] ) : '';
	$parent = isset( $row['parent'] ) ? sanitize_key( (string) $row['parent'] ) : '';

	if ( $slug === '' ) {
		$slug = $key;
	}
	if ( $title === '' ) {
		$title = ucwords( str_replace( '-', ' ', $key ) );
	}
	if ( $path === '' ) {
		if ( $key === 'home' ) {
			$path = '/';
		} elseif ( $parent !== '' && isset( $builtin[ $parent ]['path'] ) ) {
			$base = rtrim( (string) $builtin[ $parent ]['path'], '/' );
			$path = ( $base === '' ? '' : $base ) . '/' . $slug;
		} else {
			$path = '/' . $slug;
		}
	}

	$base = isset( $builtin[ $key ] ) ? $builtin[ $key ] : array(
		'key'        => $key,
		'title'      => $title,
		'slug'       => $slug,
		'path'       => $path,
		'parent'     => $parent,
		'template'   => '',
		'panel'      => '',
		'front'      => false,
		'menu_order' => 0,
	);

	return dte_pages_merge_row( $base, $row );
}

/**
 * Parents first, then menu order, so nested URLs stay intact on import.
 *
 * @param array<string, mixed> $a Page.
 * @param array<string, mixed> $b Page.
 * @return int
 */
function dte_pages_sort( $a, $b ) {
	$ad = dte_pages_path_depth( isset( $a['path'] ) ? (string) $a['path'] : '' );
	$bd = dte_pages_path_depth( isset( $b['path'] ) ? (string) $b['path'] : '' );
	if ( $ad !== $bd ) {
		return $ad - $bd;
	}

	return (int) $a['menu_order'] - (int) $b['menu_order'];
}

/**
 * Nesting depth for a public path. Home is 0.
 *
 * @param string $path Public path.
 * @return int
 */
function dte_pages_path_depth( $path ) {
	if ( $path === '/' || $path === '' ) {
		return 0;
	}

	return substr_count( trim( $path, '/' ), '/' ) + 1;
}

/**
 * Create or refresh the published page records once per version.
 */
function dte_pages_install() {
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	if ( get_option( 'dte_pages_version' ) === DTE_PAGES_VERSION ) {
		return;
	}

	if ( dte_pages_count_managed() > 0 ) {
		update_option( 'dte_pages_version', DTE_PAGES_VERSION );
		return;
	}

	if ( ! dte_pages_sync() ) {
		return;
	}

	update_option( 'dte_pages_version', DTE_PAGES_VERSION );
	set_transient( 'dte_pages_seeded_notice', 1, DAY_IN_SECONDS );
}

/**
 * How many designed pages already exist in Pages (including trash).
 *
 * @return int
 */
function dte_pages_count_managed() {
	$found = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_dte_page_key',
		)
	);

	return $found ? count( $found ) : 0;
}

/**
 * Insert missing pages and keep slugs, parents, and templates aligned.
 *
 * @return bool
 */
function dte_pages_sync() {
	$ids     = array();
	$created = 0;

	foreach ( dte_pages_definitions() as $page ) {
		$parent_id = 0;
		if ( $page['parent'] !== '' ) {
			if ( empty( $ids[ $page['parent'] ] ) ) {
				return false;
			}
			$parent_id = $ids[ $page['parent'] ];
		}

		$id = dte_pages_find( $page['key'], $page['path'] );
		if ( ! $id && ! empty( $page['front'] ) ) {
			$front = (int) get_option( 'page_on_front' );
			if ( $front && get_post_type( $front ) === 'page' ) {
				$id = $front;
			}
		}

		if ( $id ) {
			dte_pages_refresh( $id, $page, $parent_id );
		} else {
			$id = dte_pages_insert( $page, $parent_id );
			if ( is_wp_error( $id ) || ! $id ) {
				return false;
			}
			$id = (int) $id;
			$created++;
		}

		$ids[ $page['key'] ] = $id;
	}

	if ( empty( $ids['home'] ) ) {
		return false;
	}

	if ( get_option( 'show_on_front' ) !== 'page' || (int) get_option( 'page_on_front' ) !== $ids['home'] ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}

	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}

	flush_rewrite_rules( false );
	dte_pages_relink_parents();
	update_option( 'dte_pages_created', $created );

	return true;
}

/**
 * Find a managed page by key, then by its public path.
 *
 * @param string $key  Stable page key.
 * @param string $path Public path, such as /about/reviews.
 * @return int
 */
function dte_pages_find( $key, $path ) {
	$found = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_dte_page_key',
			'meta_value'     => $key,
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}

	$lookup = ( $path === '/' ) ? 'home' : ltrim( $path, '/' );
	$page   = get_page_by_path( $lookup, OBJECT, 'page' );
	if ( $page instanceof WP_Post ) {
		$existing = (string) get_post_meta( $page->ID, '_dte_page_key', true );
		if ( $existing !== '' && $existing !== $key ) {
			return 0;
		}
		update_post_meta( $page->ID, '_dte_page_key', $key );
		return (int) $page->ID;
	}

	return 0;
}

/**
 * Create one published page.
 *
 * @param array<string, mixed> $page      Page definition.
 * @param int                  $parent_id Parent page ID.
 * @return int
 */
function dte_pages_insert( $page, $parent_id ) {
	$payload = array(
		'post_title'     => $page['title'],
		'post_name'      => $page['slug'],
		'post_status'    => 'publish',
		'post_type'      => 'page',
		'post_parent'    => $parent_id,
		'post_content'   => '<!-- dte-page -->',
		'menu_order'     => isset( $page['menu_order'] ) ? (int) $page['menu_order'] : 0,
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
		'meta_input'     => array(
			'_dte_page_key' => $page['key'],
		),
	);

	$id = wp_insert_post( $payload, true );

	if ( is_wp_error( $id ) ) {
		return $id;
	}

	if ( ! empty( $page['template'] ) ) {
		update_post_meta( (int) $id, '_wp_page_template', $page['template'] );
	}

	dte_pages_write_seo( (int) $id, $page, true );

	return (int) $id;
}

/**
 * Keep an existing page on the designed URL and template.
 *
 * @param int                  $id        Page ID.
 * @param array<string, mixed> $page      Page definition.
 * @param int                  $parent_id Parent page ID.
 */
function dte_pages_refresh( $id, $page, $parent_id ) {
	$post = get_post( $id );
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	$update = array(
		'ID'             => $id,
		'post_parent'    => $parent_id,
		'post_name'      => $page['slug'],
		'menu_order'     => $page['menu_order'],
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);

	if ( $post->post_status === 'trash' ) {
		return;
	}

	wp_update_post( $update );
	update_post_meta( $id, '_dte_page_key', $page['key'] );
	if ( ! empty( $page['template'] ) ) {
		update_post_meta( $id, '_wp_page_template', $page['template'] );
	}
	dte_pages_write_seo( $id, $page, false );
}

/**
 * Whether this page is one of the designed theme pages.
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function dte_pages_is_managed( $post_id ) {
	return get_post_meta( $post_id, '_dte_page_key', true ) !== '';
}

/**
 * Definition for a managed page, if any.
 *
 * @param int $post_id Page ID.
 * @return array<string, mixed>|null
 */
function dte_pages_definition_for( $post_id ) {
	$key = get_post_meta( $post_id, '_dte_page_key', true );
	if ( $key === '' ) {
		return null;
	}

	foreach ( dte_pages_definitions() as $page ) {
		if ( $page['key'] === $key ) {
			return $page;
		}
	}

	return null;
}

/**
 * Templates whose body copy is edited in the WordPress page editor.
 *
 * @return array<int, string>
 */
function dte_pages_content_templates() {
	return array(
		'privacy-policy.php',
	);
}

/**
 * Whether this managed page keeps an editable content body in admin.
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function dte_pages_is_content_editable( $post_id ) {
	$page = dte_pages_definition_for( $post_id );
	if ( ! $page ) {
		return false;
	}

	if ( ! empty( $page['editable'] ) ) {
		return true;
	}

	$template = isset( $page['template'] ) ? (string) $page['template'] : '';
	return $template !== '' && in_array( $template, dte_pages_content_templates(), true );
}

/**
 * Hide the unused content editor on designed Customizer pages.
 * Content-editable managed pages (e.g. Privacy Policy) keep the editor.
 */
function dte_pages_hide_editor() {
	$post_id = 0;
	if ( isset( $_GET['post'] ) ) {
		$post_id = (int) $_GET['post'];
	}

	if ( ! $post_id || ! dte_pages_is_managed( $post_id ) ) {
		return;
	}

	if ( dte_pages_is_content_editable( $post_id ) ) {
		return;
	}

	remove_post_type_support( 'page', 'editor' );
}

/**
 * Keep Gutenberg from opening on designed pages.
 * Content-editable pages use the classic editor so legal HTML stays intact.
 *
 * @param bool    $use  Whether to use the block editor.
 * @param WP_Post $post Post being edited.
 * @return bool
 */
function dte_pages_disable_block_editor( $use, $post ) {
	if ( $post instanceof WP_Post && $post->post_type === 'page' && dte_pages_is_managed( $post->ID ) ) {
		return false;
	}

	return $use;
}

/**
 * Explain that copy is edited in the Customizer.
 *
 * @param string $post_type Post type.
 * @param WP_Post $post     Current post.
 */
function dte_pages_metaboxes( $post_type, $post ) {
	if ( $post_type !== 'page' || ! $post instanceof WP_Post ) {
		return;
	}

	if ( dte_pages_is_managed( $post->ID ) ) {
		add_meta_box(
			'dte_page_template',
			__( 'Designed page', 'dogtrainingelite' ),
			'dte_pages_metabox',
			'page',
			'side',
			'high'
		);
	}

	add_meta_box(
		'dte_page_seo',
		__( 'SEO', 'dogtrainingelite' ),
		'dte_pages_seo_metabox',
		'page',
		'normal',
		'high'
	);
}

/**
 * Customizer shortcut for a designed page.
 *
 * @param WP_Post $post Current page.
 */
function dte_pages_metabox( $post ) {
	$page = dte_pages_definition_for( $post->ID );
	if ( ! $page ) {
		return;
	}

	$url = home_url( $page['path'] );
	?>
	<?php if ( dte_pages_is_content_editable( (int) $post->ID ) ) : ?>
		<p><?php esc_html_e( 'Edit the page body in the editor below. Header, footer, and page styling stay the same on the live site.', 'dogtrainingelite' ); ?></p>
	<?php elseif ( ! empty( $page['panel'] ) ) : ?>
		<?php
		$customize = add_query_arg(
			array(
				'url'              => $url,
				'autofocus[panel]' => $page['panel'],
			),
			admin_url( 'customize.php' )
		);
		?>
		<p><?php esc_html_e( 'This page uses a designed template. Headings, text, links, and images are edited in Appearance → Customize. Import pages.csv from Pages → All Pages. Draft or trash this page here to take it off the site.', 'dogtrainingelite' ); ?></p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( $customize ); ?>"><?php esc_html_e( 'Edit in Customizer', 'dogtrainingelite' ); ?></a>
		</p>
	<?php else : ?>
		<p><?php esc_html_e( 'This national page is published here for its URL and SEO. Draft or trash it here to take it off the site.', 'dogtrainingelite' ); ?></p>
	<?php endif; ?>
	<p>
		<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View page', 'dogtrainingelite' ); ?></a>
	</p>
	<?php
}

/**
 * SEO fields on the page editor, matching Quick Edit.
 *
 * @param WP_Post $post Current page.
 */
function dte_pages_seo_metabox( $post ) {
	$seo = dte_pages_seo_for( (int) $post->ID, dte_pages_definition_for( $post->ID ) );
	wp_nonce_field( 'dte_pages_seo', 'dte_pages_seo_nonce' );
	?>
	<div class="dte-seo-metabox">
		<?php foreach ( dte_pages_seo_fields() as $key => $field ) : ?>
			<?php
			$name  = 'dte_' . $key;
			$value = isset( $seo[ $key ] ) ? $seo[ $key ] : '';
			?>
			<p>
				<label for="<?php echo esc_attr( $name ); ?>"><strong><?php echo esc_html( $field['label'] ); ?></strong></label>
				<?php if ( $field['type'] === 'textarea' ) : ?>
					<textarea class="widefat" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" rows="3"><?php echo esc_textarea( $value ); ?></textarea>
				<?php else : ?>
					<input class="widefat" type="<?php echo $field['type'] === 'url' ? 'url' : 'text'; ?>" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * One-time notice after the pages are published.
 */
function dte_pages_admin_notice() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}

	if ( isset( $_GET['dte_imported'] ) ) {
		$added   = isset( $_GET['added'] ) ? (int) $_GET['added'] : 0;
		$updated = isset( $_GET['updated'] ) ? (int) $_GET['updated'] : 0;
		$read    = isset( $_GET['read'] ) ? (int) $_GET['read'] : 0;
		$failed  = isset( $_GET['failed'] ) ? (int) $_GET['failed'] : 0;
		$errors  = get_transient( 'dte_pages_import_errors' );
		if ( is_array( $errors ) ) {
			delete_transient( 'dte_pages_import_errors' );
		} else {
			$errors = array();
		}
		?>
		<div class="notice <?php echo $failed ? 'notice-warning' : 'notice-success'; ?> is-dismissible">
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: rows read, 2: added count, 3: updated count, 4: failed count */
						__( 'Imported pages into Pages. %1$d rows read, %2$d added, %3$d updated, %4$d failed.', 'dogtrainingelite' ),
						$read,
						$added,
						$updated,
						$failed
					)
				);
				?>
			</p>
			<?php if ( $errors ) : ?>
				<ul>
					<?php foreach ( $errors as $error ) : ?>
						<li><?php echo esc_html( $error ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	if ( ! get_transient( 'dte_pages_seeded_notice' ) ) {
		return;
	}

	delete_transient( 'dte_pages_seeded_notice' );
	$count = count( dte_pages_definitions() );
	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of pages */
					_n(
						'%d designed page was published under Pages.',
						'%d designed pages were published under Pages.',
						$count,
						'dogtrainingelite'
					),
					$count
				)
			);
			?>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'View Pages', 'dogtrainingelite' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * Show the designed template name on the Pages list.
 *
 * @param array<string, string> $columns List columns.
 * @return array<string, string>
 */
function dte_pages_columns( $columns ) {
	$columns['dte_template'] = __( 'Template', 'dogtrainingelite' );
	return $columns;
}

/**
 * Print the designed template name.
 *
 * @param string $column  Column key.
 * @param int    $post_id Page ID.
 */
function dte_pages_column_content( $column, $post_id ) {
	if ( $column !== 'dte_template' ) {
		return;
	}

	$page = dte_pages_definition_for( $post_id );
	if ( ! $page ) {
		echo '—';
	} else {
		echo esc_html( ! empty( $page['template'] ) ? $page['template'] : __( 'HTML', 'dogtrainingelite' ) );
	}

	$seo = dte_pages_seo_for( $post_id, $page );
	echo '<div class="hidden" hidden>';
	foreach ( $seo as $key => $value ) {
		printf(
			'<input type="hidden" class="dte-seo-%s" value="%s">',
			esc_attr( $key ),
			esc_attr( $value )
		);
	}
	echo '</div>';
}

/**
 * SEO fields inside the native Quick Edit form.
 *
 * @param string $column    Current list column.
 * @param string $post_type Post type.
 */
function dte_pages_quick_edit( $column, $post_type ) {
	if ( $post_type !== 'page' || $column !== 'dte_template' ) {
		return;
	}

	$fields = dte_pages_seo_fields();
	$left   = array( 'seo_title', 'meta_description', 'meta_keywords' );
	$right  = array( 'og_title', 'og_description', 'canonical' );

	wp_nonce_field( 'dte_pages_seo', 'dte_pages_seo_nonce' );
	?>
	<fieldset class="inline-edit-col-left dte-seo-box">
		<legend class="inline-edit-legend"><?php esc_html_e( 'SEO', 'dogtrainingelite' ); ?></legend>
		<div class="inline-edit-col">
			<?php foreach ( $left as $key ) : ?>
				<?php dte_pages_quick_edit_field( $key, $fields[ $key ] ); ?>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<fieldset class="inline-edit-col-right dte-seo-box">
		<div class="inline-edit-col">
			<?php foreach ( $right as $key ) : ?>
				<?php dte_pages_quick_edit_field( $key, $fields[ $key ] ); ?>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php
}

/**
 * One Quick Edit control using the core title / input layout.
 *
 * @param string               $key   Field key.
 * @param array{label:string,type:string} $field Field.
 */
function dte_pages_quick_edit_field( $key, $field ) {
	$name = 'dte_' . $key;
	?>
	<label class="inline-edit-group">
		<span class="title"><?php echo esc_html( $field['label'] ); ?></span>
		<span class="input-text-wrap">
			<?php if ( $field['type'] === 'textarea' ) : ?>
				<textarea name="<?php echo esc_attr( $name ); ?>" rows="2"></textarea>
			<?php else : ?>
				<input type="<?php echo $field['type'] === 'url' ? 'url' : 'text'; ?>" name="<?php echo esc_attr( $name ); ?>" value="">
			<?php endif; ?>
		</span>
	</label>
	<?php
}

/**
 * Save SEO from Quick Edit or the page editor.
 *
 * @param int     $post_id Page ID.
 * @param WP_Post $post    Saved page.
 */
function dte_pages_save_seo_request( $post_id, $post ) {
	if ( $post->post_type !== 'page' || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! empty( $GLOBALS['dte_pages_saving_seo'] ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['dte_pages_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dte_pages_seo_nonce'] ) ), 'dte_pages_seo' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	$page      = array();
	$submitted = false;
	foreach ( dte_pages_seo_fields() as $key => $field ) {
		$name = 'dte_' . $key;
		if ( ! isset( $_POST[ $name ] ) ) {
			continue;
		}
		$submitted = true;
		$raw       = wp_unslash( $_POST[ $name ] );
		if ( $field['type'] === 'textarea' ) {
			$page[ $key ] = sanitize_textarea_field( $raw );
		} elseif ( $field['type'] === 'url' ) {
			$page[ $key ] = esc_url_raw( $raw );
		} else {
			$page[ $key ] = sanitize_text_field( $raw );
		}
	}
	if ( ! $submitted ) {
		return;
	}

	$GLOBALS['dte_pages_saving_seo'] = true;
	dte_pages_write_seo( $post_id, $page, true, true );
	$GLOBALS['dte_pages_saving_seo'] = false;
}

/**
 * Quick Edit script and native-looking SEO field styles.
 *
 * @param string $hook Current admin hook.
 */
function dte_pages_admin_assets( $hook ) {
	if ( $hook !== 'edit.php' ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->post_type !== 'page' ) {
		return;
	}

	$js = 'assets/js/admin-pages.js';
	wp_enqueue_script(
		'dte-admin-pages',
		get_template_directory_uri() . '/' . $js,
		array( 'jquery', 'inline-edit-post' ),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);

	wp_add_inline_style(
		'common',
		'.inline-edit-row fieldset.dte-seo-box{clear:none}'
		. '.inline-edit-row fieldset.dte-seo-box .title{width:8em}'
		. '.inline-edit-row fieldset.dte-seo-box .input-text-wrap{margin-left:8em}'
		. '.inline-edit-row fieldset.dte-seo-box textarea{width:100%;max-width:100%;height:4em}'
		. '.inline-edit-row fieldset.dte-seo-box label{display:block;margin:.4em 0}'
	);
}

/**
 * Keep designed pages on their assigned templates after an edit.
 *
 * @param int     $post_id Page ID.
 * @param WP_Post $post    Saved page.
 */
function dte_pages_lock_template( $post_id, $post ) {
	if ( $post->post_type !== 'page' || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$page = dte_pages_definition_for( $post_id );
	if ( ! $page || empty( $page['template'] ) ) {
		return;
	}

	update_post_meta( $post_id, '_wp_page_template', $page['template'] );
}

/**
 * SEO meta keys stored on each designed page.
 *
 * @return array<string, string>
 */
function dte_pages_seo_keys() {
	return array(
		'_dte_seo_title'         => 'seo_title',
		'_dte_meta_description'  => 'meta_description',
		'_dte_meta_keywords'     => 'meta_keywords',
		'_dte_og_title'          => 'og_title',
		'_dte_og_description'    => 'og_description',
		'_dte_canonical'         => 'canonical',
	);
}

/**
 * SEO fields shown in Quick Edit and the page editor.
 *
 * @return array<string, array{label:string,type:string}>
 */
function dte_pages_seo_fields() {
	return array(
		'seo_title'        => array(
			'label' => __( 'SEO title', 'dogtrainingelite' ),
			'type'  => 'text',
		),
		'meta_description' => array(
			'label' => __( 'Meta description', 'dogtrainingelite' ),
			'type'  => 'textarea',
		),
		'meta_keywords'    => array(
			'label' => __( 'Meta keywords', 'dogtrainingelite' ),
			'type'  => 'text',
		),
		'og_title'         => array(
			'label' => __( 'OG title', 'dogtrainingelite' ),
			'type'  => 'text',
		),
		'og_description'   => array(
			'label' => __( 'OG description', 'dogtrainingelite' ),
			'type'  => 'textarea',
		),
		'canonical'        => array(
			'label' => __( 'Canonical URL', 'dogtrainingelite' ),
			'type'  => 'url',
		),
	);
}

/**
 * Write SEO onto a page. Empty values are skipped so nothing is wiped.
 *
 * @param int                  $id        Page ID.
 * @param array<string, mixed> $page      Page data.
 * @param bool                 $overwrite Replace stored values when the incoming value is not empty.
 */
function dte_pages_write_seo( $id, $page, $overwrite = false, $allow_empty = false ) {
	foreach ( dte_pages_seo_keys() as $meta => $key ) {
		if ( ! isset( $page[ $key ] ) ) {
			continue;
		}
		$value = trim( (string) $page[ $key ] );
		if ( $value === '' ) {
			if ( $allow_empty ) {
				delete_post_meta( $id, $meta );
			}
			continue;
		}
		if ( ! $overwrite && get_post_meta( $id, $meta, true ) !== '' ) {
			continue;
		}
		update_post_meta( $id, $meta, $value );
	}

	$title = (string) get_post_meta( $id, '_dte_seo_title', true );
	$desc  = (string) get_post_meta( $id, '_dte_meta_description', true );
	if ( $title !== '' ) {
		update_post_meta( $id, '_yoast_wpseo_title', $title );
		update_post_meta( $id, 'rank_math_title', $title );
	} elseif ( $allow_empty ) {
		delete_post_meta( $id, '_yoast_wpseo_title' );
		delete_post_meta( $id, 'rank_math_title' );
	}
	if ( $desc !== '' ) {
		update_post_meta( $id, '_yoast_wpseo_metadesc', $desc );
		update_post_meta( $id, 'rank_math_description', $desc );
		if ( empty( $GLOBALS['dte_pages_saving_seo'] ) && ( $overwrite || get_post_field( 'post_excerpt', $id ) === '' ) ) {
			$GLOBALS['dte_pages_saving_seo'] = true;
			wp_update_post(
				array(
					'ID'           => $id,
					'post_excerpt' => $desc,
				)
			);
			$GLOBALS['dte_pages_saving_seo'] = false;
		}
	} elseif ( $allow_empty ) {
		delete_post_meta( $id, '_yoast_wpseo_metadesc' );
		delete_post_meta( $id, 'rank_math_description' );
	}
}

/**
 * SEO currently stored on a page, falling back to the CSV defaults.
 *
 * @param int                       $id   Page ID.
 * @param array<string, mixed>|null $page Definition.
 * @return array<string, string>
 */
function dte_pages_seo_for( $id, $page = null ) {
	$seo = array(
		'seo_title'         => '',
		'meta_description'  => '',
		'meta_keywords'     => '',
		'og_title'          => '',
		'og_description'    => '',
		'canonical'         => '',
	);

	if ( is_array( $page ) ) {
		foreach ( $seo as $key => $unused ) {
			if ( ! empty( $page[ $key ] ) ) {
				$seo[ $key ] = (string) $page[ $key ];
			}
		}
	}

	if ( $id ) {
		foreach ( dte_pages_seo_keys() as $meta => $key ) {
			$stored = get_post_meta( $id, $meta, true );
			if ( $stored !== '' ) {
				$seo[ $key ] = (string) $stored;
			}
		}
	}

	return $seo;
}

/**
 * Current designed page for this request.
 *
 * @return array<string, mixed>|null
 */
function dte_pages_current() {
	if ( ! function_exists( 'dte_request_path' ) ) {
		return null;
	}

	return dte_pages_definition_by_path( dte_request_path() );
}

/**
 * Apply stored title and meta tags to the public HTML.
 *
 * Missing values leave the original markup in place.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_pages_apply_seo( $html ) {
	if ( function_exists( 'dte_blog_query_value' ) && dte_blog_query_value( 'post' ) !== '' ) {
		return $html;
	}

	// Paginated archives carry their own title and description. The stored
	// SEO record belongs to page 1, and article requests are already skipped.
	if ( function_exists( 'dte_blog_requested_page' ) && dte_blog_requested_page() > 1 && function_exists( 'dte_request_path' ) ) {
		$path = dte_request_path();
		$location_blog = function_exists( 'dte_blog_location_match' ) ? dte_blog_location_match( $path ) : null;
		if ( $path === '/blog' || $location_blog ) {
			return $html;
		}
	}

	$page = dte_pages_current();
	if ( ! $page ) {
		return $html;
	}

	$id  = dte_pages_find( $page['key'], $page['path'] );
	$seo = dte_pages_seo_for( $id, $page );

	if ( $seo['seo_title'] !== '' ) {
		$html = preg_replace( '#<title>.*?</title>#s', '<title>' . esc_html( $seo['seo_title'] ) . '</title>', $html, 1 );
	}
	$html = dte_pages_replace_attr( $html, 'meta', 'name', 'description', 'content', $seo['meta_description'] );
	$html = dte_pages_replace_attr( $html, 'meta', 'name', 'keywords', 'content', $seo['meta_keywords'] );
	$html = dte_pages_replace_attr( $html, 'meta', 'property', 'og:title', 'content', $seo['og_title'] !== '' ? $seo['og_title'] : $seo['seo_title'] );
	$html = dte_pages_replace_attr( $html, 'meta', 'property', 'og:description', 'content', $seo['og_description'] !== '' ? $seo['og_description'] : $seo['meta_description'] );
	$canonical = $seo['canonical'] !== '' ? $seo['canonical'] : $page['path'];
	$html      = dte_pages_replace_attr( $html, 'meta', 'property', 'og:url', 'content', $canonical );

	return $html;
}

/**
 * Replace one tag attribute when a value is present.
 *
 * @param string $html     Document HTML.
 * @param string $tag      Tag name.
 * @param string $match    Attribute used to find the tag.
 * @param string $match_value Expected attribute value.
 * @param string $attr     Attribute to replace.
 * @param string $value    New value.
 * @return string
 */
function dte_pages_replace_attr( $html, $tag, $match, $match_value, $attr, $value ) {
	if ( $value === '' ) {
		return $html;
	}

	$pattern = sprintf(
		'#(<%s\b[^>]*\b%s="%s"[^>]*\b%s=")[^"]*(")#i',
		preg_quote( $tag, '#' ),
		preg_quote( $match, '#' ),
		preg_quote( $match_value, '#' ),
		preg_quote( $attr, '#' )
	);

	return preg_replace( $pattern, '${1}' . esc_attr( $value ) . '${2}', $html, 1 ) ?: $html;
}

/**
 * Import and export tools on Pages → All Pages.
 */
function dte_pages_list_tools() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->id !== 'edit-page' || ! current_user_can( 'edit_pages' ) ) {
		return;
	}

	$import_url = wp_nonce_url( admin_url( 'admin-post.php?action=dte_import_pages' ), 'dte_import_pages' );
	$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=dte_export_pages' ), 'dte_export_pages' );
	?>
	<div class="notice notice-info" style="padding:12px 16px;margin:12px 0;">
		<p style="margin:0 0 8px">
			<strong><?php esc_html_e( 'Site pages', 'dogtrainingelite' ); ?></strong>
			<?php esc_html_e( 'Import pages.csv here to publish every national page in this list. Draft, trash, or delete them here like any WordPress page.', 'dogtrainingelite' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
			<?php wp_nonce_field( 'dte_import_pages' ); ?>
			<input type="hidden" name="action" value="dte_import_pages">
			<label class="screen-reader-text" for="dte-pages-csv"><?php esc_html_e( 'pages.csv', 'dogtrainingelite' ); ?></label>
			<input type="file" id="dte-pages-csv" name="dte_pages_csv" accept=".csv,text/csv">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Import CSV', 'dogtrainingelite' ); ?></button>
			<a class="button" href="<?php echo esc_url( $import_url ); ?>"><?php esc_html_e( 'Import theme pages.csv', 'dogtrainingelite' ); ?></a>
			<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export CSV', 'dogtrainingelite' ); ?></a>
		</form>
	</div>
	<?php
}

/**
 * Publish pages.csv into Pages → All Pages.
 */
function dte_pages_handle_import() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'You cannot import pages.', 'dogtrainingelite' ) );
	}
	check_admin_referer( 'dte_import_pages' );

	$theme_csv = get_template_directory() . '/pages.csv';
	$rows      = function_exists( 'dte_records_read_csv' ) ? dte_records_read_csv( $theme_csv ) : array();
	if ( ! empty( $_FILES['dte_pages_csv']['tmp_name'] ) && is_uploaded_file( $_FILES['dte_pages_csv']['tmp_name'] ) ) {
		$uploaded = dte_records_read_csv( $_FILES['dte_pages_csv']['tmp_name'] );
		if ( $uploaded ) {
			$rows = array_merge( $rows, $uploaded );
		}
	}

	$result  = dte_pages_import_rows( $rows );
	$added   = is_wp_error( $result ) ? 0 : (int) $result['added'];
	$updated = is_wp_error( $result ) ? 0 : (int) $result['updated'];
	$read    = is_wp_error( $result ) ? count( $rows ) : (int) $result['read'];
	$failed  = is_wp_error( $result ) ? 0 : (int) $result['failed'];

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type'    => 'page',
				'dte_imported' => is_wp_error( $result ) ? '0' : '1',
				'added'        => $added,
				'updated'      => $updated,
				'read'         => $read,
				'failed'       => $failed,
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}

/**
 * Download the current designed pages as CSV.
 */
function dte_pages_handle_export() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'You cannot export pages.', 'dogtrainingelite' ) );
	}
	check_admin_referer( 'dte_export_pages' );

	$columns = array( 'key', 'title', 'slug', 'path', 'parent', 'template', 'panel', 'status', 'menu_order', 'front', 'seo_title', 'meta_description', 'meta_keywords', 'og_title', 'og_description', 'canonical' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=pages.csv' );

	$out = fopen( 'php://output', 'w' );
	fprintf( $out, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );
	fputcsv( $out, $columns );
	foreach ( dte_pages_definitions() as $page ) {
		$id     = dte_pages_find( $page['key'], $page['path'] );
		$seo    = dte_pages_seo_for( $id, $page );
		$status = $id ? (string) get_post_status( $id ) : 'missing';
		$row    = array_merge( $page, $seo, array( 'status' => $status, 'front' => ! empty( $page['front'] ) ? '1' : '0' ) );
		$line   = array();
		foreach ( $columns as $column ) {
			$line[] = isset( $row[ $column ] ) ? $row[ $column ] : '';
		}
		fputcsv( $out, $line );
	}
	fclose( $out );
	exit;
}

/**
 * Designed pages with live publish status and SEO.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_pages_list() {
	$items = array();
	foreach ( dte_pages_definitions() as $page ) {
		$id     = dte_pages_find( $page['key'], $page['path'] );
		$seo    = dte_pages_seo_for( $id, $page );
		$status = 'missing';
		if ( $id ) {
			$post_status = get_post_status( $id );
			$status      = $post_status ? (string) $post_status : 'missing';
		}
		$items[] = array_merge(
			$page,
			$seo,
			array(
				'id'     => $id,
				'front'  => ! empty( $page['front'] ) ? '1' : '0',
				'status' => $status,
			)
		);
	}

	return $items;
}

/**
 * Update SEO on one designed page. Creates the page if it is not published yet.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return int|WP_Error
 */
function dte_pages_save( $raw ) {
	$id   = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	$page = $id ? dte_pages_definition_for( $id ) : null;
	if ( ! $page ) {
		$key = isset( $raw['key'] ) ? sanitize_key( (string) $raw['key'] ) : '';
		foreach ( dte_pages_definitions() as $item ) {
			if ( $item['key'] === $key ) {
				$page = $item;
				break;
			}
		}
	}
	if ( ! $page ) {
		return new WP_Error( 'dte_page_key', __( 'That is not one of the designed pages. Import pages.csv to publish the set.', 'dogtrainingelite' ) );
	}

	unset( $raw['slug'], $raw['path'], $raw['parent'], $raw['template'], $raw['panel'] );
	$page = dte_pages_merge_row( $page, $raw );
	$id   = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	if ( ! $id ) {
		$id = dte_pages_find( $page['key'], $page['path'] );
	}

	if ( $id ) {
		dte_pages_refresh( $id, $page, dte_pages_parent_id( $page ) );
		if ( ! empty( $page['title'] ) && get_post_status( $id ) !== 'trash' ) {
			wp_update_post(
				array(
					'ID'         => $id,
					'post_title' => $page['title'],
				)
			);
		}
		dte_pages_write_seo( $id, $page, true );
		return $id;
	}

	$created = dte_pages_insert( $page, dte_pages_parent_id( $page ) );
	if ( is_wp_error( $created ) ) {
		return $created;
	}
	if ( ! $created ) {
		return new WP_Error( 'dte_page_create', __( 'The page could not be published.', 'dogtrainingelite' ) );
	}

	dte_pages_finish_front();
	return $created;
}

/**
 * Parent page ID for a designed page.
 *
 * @param array<string, mixed> $page Page definition.
 * @return int
 */
function dte_pages_parent_id( $page ) {
	if ( empty( $page['parent'] ) ) {
		return 0;
	}

	foreach ( dte_pages_definitions() as $item ) {
		if ( $item['key'] === $page['parent'] ) {
			return dte_pages_find( $item['key'], $item['path'] );
		}
	}

	return 0;
}

/**
 * Definition for a public path, if this URL is in the page map.
 *
 * @param string $path Request path.
 * @return array<string, mixed>|null
 */
function dte_pages_definition_by_path( $path ) {
	foreach ( dte_pages_definitions() as $page ) {
		if ( $page['path'] === $path ) {
			return $page;
		}
	}

	return null;
}

/**
 * Whether a designed path may be served on the front end.
 *
 * Only published pages are public. Draft, pending, private, future,
 * and trash all show the 404 page. URLs that are not in pages.csv
 * still come from the HTML mirror until they are imported.
 *
 * @param string $path Request path.
 * @return bool
 */
function dte_pages_can_serve( $path ) {
	if ( is_customize_preview() ) {
		return true;
	}

	$def = dte_pages_definition_by_path( $path );
	if ( ! $def ) {
		return true;
	}

	$id = dte_pages_find( $def['key'], $def['path'] );
	if ( ! $id ) {
		if ( function_exists( 'dte_is_template_path' ) && dte_is_template_path( $path ) ) {
			return get_option( 'dte_pages_version' ) ? false : true;
		}
		return true;
	}

	return get_post_status( $id ) === 'publish';
}

/**
 * True when this request is a published designed page.
 *
 * @param string $path Public path.
 * @return bool
 */
function dte_pages_request_is( $path ) {
	if ( ! function_exists( 'dte_request_path' ) || dte_request_path() !== $path ) {
		return false;
	}

	return dte_pages_can_serve( $path );
}

/**
 * After the designed-page intercepts, send unpublished URLs to the 404 page.
 *
 * @param string $template Template path.
 * @return string
 */
function dte_pages_block_unpublished( $template ) {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return $template;
	}
	if ( ! function_exists( 'dte_request_path' ) || ! function_exists( 'dte_is_template_path' ) ) {
		return $template;
	}

	$path = dte_request_path();
	if ( dte_pages_can_serve( $path ) ) {
		return $template;
	}
	if ( ! dte_pages_definition_by_path( $path ) && ! dte_is_template_path( $path ) ) {
		return $template;
	}

	global $wp_query;
	if ( $wp_query instanceof WP_Query ) {
		$wp_query->set_404();
	}
	status_header( 404 );
	nocache_headers();

	$not_found = get_query_template( '404' );
	return $not_found ? $not_found : $template;
}

/**
 * Undo the 200 status the designed pages set when that page is not public.
 */
function dte_pages_restore_unpublished_404() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! function_exists( 'dte_request_path' ) || ! function_exists( 'dte_is_template_path' ) ) {
		return;
	}

	$path = dte_request_path();
	if ( dte_pages_can_serve( $path ) ) {
		return;
	}
	if ( ! dte_pages_definition_by_path( $path ) && ! dte_is_template_path( $path ) ) {
		return;
	}

	global $wp_query;
	if ( $wp_query instanceof WP_Query ) {
		$wp_query->set_404();
	}
	status_header( 404 );
	nocache_headers();
}

/**
 * Trash designed pages. Draft/trash on Pages is respected on the site.
 *
 * @param array<int, int> $ids Page IDs.
 * @param bool            $all Trash every designed page.
 * @return int
 */
function dte_pages_delete_ids( $ids, $all = false ) {
	$removed = 0;
	foreach ( dte_pages_list() as $item ) {
		$id = (int) $item['id'];
		if ( ! $id || $item['status'] === 'trash' ) {
			continue;
		}
		if ( ! $all && ! in_array( $id, array_map( 'intval', (array) $ids ), true ) ) {
			continue;
		}
		if ( wp_trash_post( $id ) ) {
			$removed++;
		}
	}

	return $removed;
}

/**
 * Publish or update designed pages from CSV rows. Nothing is deleted.
 *
 * @param array<int, array<string, mixed>> $rows Rows.
 * @return array{added:int,updated:int}|WP_Error
 */
function dte_pages_import_rows( $rows ) {
	$added   = 0;
	$updated = 0;
	$failed  = 0;
	$errors  = array();
	$known   = array();
	foreach ( dte_pages_builtin() as $page ) {
		$known[ $page['key'] ] = $page;
	}

	$by_key = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$page = dte_pages_from_row( $row, $known );
		if ( ! $page ) {
			continue;
		}
		$known[ $page['key'] ]  = $page;
		$by_key[ $page['key'] ] = $page;
	}

	$queue = array_values( $by_key );
	usort( $queue, 'dte_pages_sort' );

	foreach ( $queue as $page ) {
		$id = dte_pages_find( $page['key'], $page['path'] );
		if ( $id ) {
			if ( get_post_status( $id ) === 'trash' ) {
				wp_untrash_post( $id );
			}
			dte_pages_refresh( $id, $page, dte_pages_parent_id( $page ) );
			wp_update_post(
				array(
					'ID'          => $id,
					'post_title'  => $page['title'],
					'post_status' => 'publish',
					'post_name'   => $page['slug'],
				)
			);
			dte_pages_write_seo( $id, $page, true );
			$updated++;
			continue;
		}

		$id = dte_pages_insert( $page, dte_pages_parent_id( $page ) );
		if ( is_wp_error( $id ) ) {
			$failed++;
			$errors[] = $page['key'] . ': ' . $id->get_error_message();
			continue;
		}
		if ( $id ) {
			$added++;
		} else {
			$failed++;
			$errors[] = $page['key'] . ': ' . __( 'The page could not be published.', 'dogtrainingelite' );
		}
	}

	if ( $errors ) {
		set_transient( 'dte_pages_import_errors', array_slice( $errors, 0, 20 ), MINUTE_IN_SECONDS );
	}

	dte_pages_relink_parents();
	dte_pages_finish_front();

	return array(
		'read'    => count( $by_key ),
		'added'   => $added,
		'updated' => $updated,
		'failed'  => $failed,
	);
}

/**
 * Reattach child pages after a batched import so nested URLs stay intact.
 */
function dte_pages_relink_parents() {
	foreach ( dte_pages_definitions() as $page ) {
		if ( $page['parent'] === '' ) {
			continue;
		}
		$id        = dte_pages_find( $page['key'], $page['path'] );
		$parent_id = dte_pages_parent_id( $page );
		if ( ! $id || ! $parent_id ) {
			continue;
		}
		$post = get_post( $id );
		if ( $post instanceof WP_Post && (int) $post->post_parent !== $parent_id ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_parent' => $parent_id,
				)
			);
		}
	}
}

/**
 * Keep the homepage and pretty permalinks after a publish pass.
 */
function dte_pages_finish_front() {
	$home = dte_pages_find( 'home', '/' );
	if ( $home && ( get_option( 'show_on_front' ) !== 'page' || (int) get_option( 'page_on_front' ) !== $home ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules( false );
	}
}

add_action( 'init', 'dte_pages_install', 20 );
add_action( 'after_switch_theme', 'dte_pages_install' );
add_action( 'admin_notices', 'dte_pages_list_tools', 1 );
add_action( 'admin_post_dte_import_pages', 'dte_pages_handle_import' );
add_action( 'admin_post_dte_export_pages', 'dte_pages_handle_export' );
add_action( 'load-post.php', 'dte_pages_hide_editor' );
add_filter( 'use_block_editor_for_post', 'dte_pages_disable_block_editor', 10, 2 );
add_action( 'add_meta_boxes', 'dte_pages_metaboxes', 10, 2 );
add_action( 'admin_notices', 'dte_pages_admin_notice' );
add_filter( 'manage_pages_columns', 'dte_pages_columns' );
add_action( 'manage_pages_custom_column', 'dte_pages_column_content', 10, 2 );
add_action( 'quick_edit_custom_box', 'dte_pages_quick_edit', 10, 2 );
add_action( 'admin_enqueue_scripts', 'dte_pages_admin_assets' );
add_action( 'save_post_page', 'dte_pages_save_seo_request', 15, 2 );
add_action( 'save_post_page', 'dte_pages_lock_template', 20, 2 );
add_action( 'template_redirect', 'dte_pages_restore_unpublished_404', 2 );
add_filter( 'template_include', 'dte_pages_block_unpublished', 100 );
