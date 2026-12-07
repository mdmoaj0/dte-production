<?php
/**
 * Location blogs inside the WordPress Posts screen.
 *
 * One post keeps its live address. Cities are chosen on the post, and the
 * Posts list can be filtered by city. An unedited story still uses the saved
 * live page.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_BLOG_PLACE = 'dte_blog_place';

add_action( 'init', 'dte_blog_wp_register' );
add_action( 'admin_init', 'dte_blog_wp_ensure_terms' );
add_action( 'admin_menu', 'dte_blog_wp_admin_menu' );
add_action( 'restrict_manage_posts', 'dte_blog_wp_city_filter' );
add_action( 'pre_get_posts', 'dte_blog_wp_filter_query' );
add_filter( 'posts_clauses', 'dte_blog_wp_kind_clauses', 10, 2 );
add_filter( 'views_edit-post', 'dte_blog_wp_views' );
add_action( 'manage_posts_custom_column', 'dte_blog_wp_column', 10, 2 );
add_filter( 'manage_post_posts_columns', 'dte_blog_wp_columns' );
add_action( 'add_meta_boxes', 'dte_blog_wp_meta_box' );
add_action( 'save_post_post', 'dte_blog_wp_save', 20 );
add_action( 'admin_notices', 'dte_blog_wp_notice' );
add_action( 'admin_footer-edit.php', 'dte_blog_wp_list_loader' );

/**
 * City taxonomy used only in the admin filter.
 */
function dte_blog_wp_register() {
	register_taxonomy(
		DTE_BLOG_PLACE,
		'post',
		array(
			'labels'            => array(
				'name' => __( 'Blog cities', 'dogtrainingelite' ),
			),
			'public'            => false,
			'show_ui'           => false,
			'show_admin_column' => false,
			'rewrite'           => false,
			'query_var'         => false,
			'hierarchical'      => false,
		)
	);
}

/**
 * True while the live posts are being copied into Posts.
 *
 * @return bool
 */
function dte_blog_wp_importing() {
	return ! empty( $GLOBALS['dte_blog_wp_importing'] );
}

/**
 * City labels keyed by public slug.
 *
 * @return array<string, string>
 */
function dte_blog_wp_place_options() {
	static $options = null;
	if ( null !== $options ) {
		return $options;
	}

	$options = array();
	if ( ! function_exists( 'dte_get_locations' ) || ! function_exists( 'dte_location_public_slug' ) ) {
		return $options;
	}

	foreach ( dte_get_locations() as $location ) {
		$slug = dte_location_public_slug( $location );
		if ( $slug === '' || isset( $options[ $slug ] ) ) {
			continue;
		}
		$city  = trim( (string) $location['city'] );
		$name  = trim( (string) $location['name'] );
		$state = strtoupper( trim( (string) $location['state'] ) );
		$label = $city !== '' ? $city : $name;
		if ( $state !== '' ) {
			$label .= ', ' . $state;
		}
		$options[ $slug ] = $label;
	}

	asort( $options );

	return $options;
}

/**
 * Create or rename a city term when the location list changes.
 */
function dte_blog_wp_ensure_terms() {
	$places = array( 'national' => __( 'Main blog', 'dogtrainingelite' ) ) + dte_blog_wp_place_options();
	$hash   = md5( (string) wp_json_encode( $places ) );
	if ( get_option( 'dte_blog_wp_terms_hash' ) === $hash ) {
		return;
	}

	foreach ( $places as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, DTE_BLOG_PLACE );
		if ( ! $term ) {
			wp_insert_term( $label, DTE_BLOG_PLACE, array( 'slug' => $slug ) );
			continue;
		}
		if ( $term->name !== $label ) {
			wp_update_term( (int) $term->term_id, DTE_BLOG_PLACE, array( 'name' => $label ) );
		}
	}

	update_option( 'dte_blog_wp_terms_hash', $hash, false );
}

/**
 * Posts submenus for the three blog lists.
 */
function dte_blog_wp_admin_menu() {
	$pages = array(
		'dte-published-blogs'    => __( 'Published blogs', 'dogtrainingelite' ),
		'dte-location-blogs'     => __( 'Location blogs', 'dogtrainingelite' ),
		'dte-independent-blogs'  => __( 'Independent blogs', 'dogtrainingelite' ),
	);
	foreach ( $pages as $slug => $label ) {
		add_submenu_page(
			'edit.php',
			$label,
			$label,
			'edit_posts',
			$slug,
			'dte_blog_wp_redirect_list'
		);
	}
}

/**
 * Open the Posts list for the chosen blog kind.
 */
function dte_blog_wp_redirect_list() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit posts.', 'dogtrainingelite' ) );
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$map  = array(
		'dte-published-blogs'   => 'published',
		'dte-location-blogs'    => 'location',
		'dte-independent-blogs' => 'independent',
	);
	$kind = isset( $map[ $page ] ) ? $map[ $page ] : 'published';

	wp_safe_redirect( admin_url( 'edit.php?dte_blog_kind=' . $kind ) );
	exit;
}

/**
 * Blog list requested on this admin screen.
 *
 * @return string published, location, independent, or empty.
 */
function dte_blog_wp_requested_kind() {
	$kind = isset( $_GET['dte_blog_kind'] ) ? sanitize_key( wp_unslash( $_GET['dte_blog_kind'] ) ) : '';
	if ( in_array( $kind, array( 'published', 'location', 'independent' ), true ) ) {
		return $kind;
	}
	if ( ! empty( $_GET['dte_managed'] ) ) {
		return 'published';
	}
	$place = isset( $_GET['dte_place'] ) ? sanitize_title( wp_unslash( $_GET['dte_place'] ) ) : '';
	if ( 'national' === $place ) {
		return 'independent';
	}
	if ( $place !== '' ) {
		return 'location';
	}

	return '';
}

/**
 * City dropdown on the Posts list.
 *
 * @param string $post_type Current list type.
 */
function dte_blog_wp_city_filter( $post_type ) {
	if ( 'post' !== $post_type ) {
		return;
	}

	$current = isset( $_GET['dte_place'] ) ? sanitize_title( wp_unslash( $_GET['dte_place'] ) ) : '';
	$places  = array( 'national' => __( 'Main blog', 'dogtrainingelite' ) ) + dte_blog_wp_place_options();
	echo '<label class="screen-reader-text" for="dte-place-filter">' . esc_html__( 'Filter by city', 'dogtrainingelite' ) . '</label>';
	echo '<select name="dte_place" id="dte-place-filter">';
	echo '<option value="">' . esc_html__( 'All cities', 'dogtrainingelite' ) . '</option>';
	foreach ( $places as $slug => $label ) {
		echo '<option value="' . esc_attr( $slug ) . '"' . selected( $current, $slug, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';
}

/**
 * Apply the published, location, and independent blog lists.
 *
 * @param WP_Query $query Admin query.
 */
function dte_blog_wp_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-post' !== $screen->id ) {
		return;
	}

	$kind  = dte_blog_wp_requested_kind();
	$place = isset( $_GET['dte_place'] ) ? sanitize_title( wp_unslash( $_GET['dte_place'] ) ) : '';
	if ( 'national' === $place ) {
		$place = '';
	}
	if ( $kind === '' ) {
		return;
	}

	$query->set( 'post_status', 'publish' );
	$query->set( 'dte_blog_kind', $kind );
	$query->set(
		'meta_query',
		array(
			array(
				'key'   => '_dte_managed_blog',
				'value' => '1',
			),
		)
	);
	if ( $place !== '' && 'independent' !== $kind ) {
		$query->set(
			'tax_query',
			array(
				array(
					'taxonomy' => DTE_BLOG_PLACE,
					'field'    => 'slug',
					'terms'    => $place,
				),
			)
		);
	}
}

/**
 * Add the three blog lists above the Posts screen.
 *
 * @param array<string, string> $views Existing views.
 * @return array<string, string>
 */
function dte_blog_wp_views( $views ) {
	$kind = dte_blog_wp_requested_kind();
	if ( $kind !== '' ) {
		foreach ( $views as $key => $html ) {
			$views[ $key ] = str_replace( ' class="current"', '', $html );
		}
	}

	$counts = dte_blog_wp_kind_counts();
	$labels = array(
		'published'   => __( 'Published blogs', 'dogtrainingelite' ),
		'location'    => __( 'Location blogs', 'dogtrainingelite' ),
		'independent' => __( 'Independent blogs', 'dogtrainingelite' ),
	);
	foreach ( $labels as $key => $label ) {
		$class            = $kind === $key ? ' class="current"' : '';
		$url              = admin_url( 'edit.php?dte_blog_kind=' . $key );
		$views[ 'dte_' . $key ] = '<a href="' . esc_url( $url ) . '"' . $class . '>' . esc_html( $label ) . ' <span class="count">(' . number_format_i18n( $counts[ $key ] ) . ')</span></a>';
	}

	return $views;
}

/**
 * Post ids sitting on a city blog, or only on the main blog.
 *
 * @param bool $national True for the main blog term.
 * @return string
 */
function dte_blog_wp_place_id_sql( $national ) {
	global $wpdb;

	$compare = $national ? '=' : '<>';

	return $wpdb->prepare(
		"SELECT tr.object_id FROM {$wpdb->term_relationships} tr
		INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		WHERE tt.taxonomy = %s AND t.slug {$compare} %s",
		DTE_BLOG_PLACE,
		'national'
	);
}

/**
 * How many published articles sit in each blog list.
 *
 * @return array{published:int,location:int,independent:int}
 */
function dte_blog_wp_kind_counts() {
	static $counts = null;
	if ( is_array( $counts ) ) {
		return $counts;
	}

	global $wpdb;

	$base = "FROM {$wpdb->posts} p
		INNER JOIN {$wpdb->postmeta} man ON man.post_id = p.ID AND man.meta_key = '_dte_managed_blog' AND man.meta_value = '1'
		WHERE p.post_type = 'post' AND p.post_status = 'publish'";
	$city     = dte_blog_wp_place_id_sql( false );
	$national = dte_blog_wp_place_id_sql( true );
	$counts   = array(
		'published'   => (int) $wpdb->get_var( "SELECT COUNT(*) {$base}" ),
		'location'    => (int) $wpdb->get_var( "SELECT COUNT(*) {$base} AND p.ID IN ({$city})" ),
		'independent' => (int) $wpdb->get_var( "SELECT COUNT(*) {$base} AND p.ID IN ({$national}) AND p.ID NOT IN ({$city})" ),
	);

	return $counts;
}

/**
 * Keep location blogs on city terms and independent blogs on the main blog only.
 *
 * @param array<string, string> $clauses Query clauses.
 * @param WP_Query              $query   Query being filtered.
 * @return array<string, string>
 */
function dte_blog_wp_kind_clauses( $clauses, $query ) {
	$kind = $query->get( 'dte_blog_kind' );
	if ( 'location' !== $kind && 'independent' !== $kind ) {
		return $clauses;
	}

	global $wpdb;

	$city     = dte_blog_wp_place_id_sql( false );
	$national = dte_blog_wp_place_id_sql( true );
	if ( 'location' === $kind ) {
		$clauses['where'] .= " AND {$wpdb->posts}.ID IN ({$city})";
	} else {
		$clauses['where'] .= " AND {$wpdb->posts}.ID IN ({$national}) AND {$wpdb->posts}.ID NOT IN ({$city})";
	}

	return $clauses;
}

/**
 * Arguments for one page of a blog list.
 *
 * @param string $kind     published, location, or independent.
 * @param string $place    Location slug, used for the location list.
 * @param string $search   Title search.
 * @param int    $paged    Page number.
 * @param int    $per_page Rows per page.
 * @return array<string, mixed>
 */
function dte_blog_wp_admin_args( $kind, $place, $search, $paged, $per_page ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, (int) $per_page ),
		'paged'               => max( 1, (int) $paged ),
		'orderby'             => 'title',
		'order'               => 'ASC',
		'ignore_sticky_posts' => true,
		'dte_blog_kind'       => $kind,
		'meta_query'          => array(
			array(
				'key'   => '_dte_managed_blog',
				'value' => '1',
			),
		),
	);
	if ( $search !== '' ) {
		$args['s'] = $search;
	}
	if ( 'location' === $kind && $place !== '' && 'national' !== $place ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => DTE_BLOG_PLACE,
				'field'    => 'slug',
				'terms'    => $place,
			),
		);
	}

	return $args;
}

/**
 * Public article address for a managed post.
 *
 * @param int    $post_id Post id.
 * @param string $place   Location slug when the list is for one city.
 * @return string
 */
function dte_blog_wp_public_path( $post_id, $place = '' ) {
	$slug = (string) get_post_meta( $post_id, '_dte_blog_slug', true );
	if ( $slug === '' ) {
		$post = get_post( $post_id );
		$slug = $post ? $post->post_name : '';
	}
	$place = sanitize_title( $place );
	if ( $place !== '' && 'national' !== $place ) {
		$base = '/' . $place . '/blog';
	} elseif ( get_post_meta( $post_id, '_dte_blog_national', true ) === '1' ) {
		$base = '/blog';
	} else {
		$base = '/blog';
		foreach ( dte_blog_wp_resolved_places( $post_id ) as $one ) {
			if ( 'national' !== $one ) {
				$base = '/' . $one . '/blog';
				break;
			}
		}
	}

	return $base . '?post=' . rawurlencode( $slug );
}

/**
 * Short assignment label for a managed post.
 *
 * @param int $post_id Post id.
 * @return string
 */
function dte_blog_wp_assignment_label( $post_id ) {
	if ( get_post_meta( $post_id, '_dte_managed_blog', true ) !== '1' ) {
		return '';
	}

	$mode     = (string) get_post_meta( $post_id, '_dte_blog_assign', true );
	$picked   = get_post_meta( $post_id, '_dte_blog_places', true );
	$picked   = is_array( $picked ) ? $picked : array();
	$national = get_post_meta( $post_id, '_dte_blog_national', true ) === '1';
	$options  = dte_blog_wp_place_options();

	if ( $national && 'only' === $mode && ! $picked ) {
		return __( 'Main blog', 'dogtrainingelite' );
	}
	if ( 'all' === $mode ) {
		$text = __( 'All locations', 'dogtrainingelite' );
	} elseif ( 'except' === $mode ) {
		$text = sprintf(
			/* translators: %d: number of cities left out. */
			_n( 'All except %d city', 'All except %d cities', count( $picked ), 'dogtrainingelite' ),
			count( $picked )
		);
	} elseif ( count( $picked ) === 1 && isset( $options[ $picked[0] ] ) ) {
		$text = $options[ $picked[0] ];
	} else {
		$text = sprintf(
			/* translators: %d: number of cities. */
			_n( '%d location', '%d locations', count( $picked ), 'dogtrainingelite' ),
			count( $picked )
		);
	}
	if ( $national ) {
		$text .= ', ' . __( 'main blog', 'dogtrainingelite' );
	}

	return $text;
}

/**
 * Cover the Posts list while a city filter is loading.
 */
function dte_blog_wp_list_loader() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-post' !== $screen->id ) {
		return;
	}

	$kind = dte_blog_wp_requested_kind();
	?>
	<style>
		.dte-posts-loader{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;gap:10px;background:rgba(255,255,255,.78);color:#04233a;font-weight:600}
		.dte-posts-loader[hidden]{display:none}
		.dte-posts-loader span.spin{width:22px;height:22px;border:3px solid #d5dde6;border-top-color:#0762a8;border-radius:50%;animation:dte-posts-spin .7s linear infinite}
		@keyframes dte-posts-spin{to{transform:rotate(360deg)}}
	</style>
	<div class="dte-posts-loader" id="dte-posts-loader" role="status" hidden>
		<span class="spin" aria-hidden="true"></span>
		<span><?php esc_html_e( 'Loading posts', 'dogtrainingelite' ); ?></span>
	</div>
	<script>
		(function () {
			var select = document.getElementById('dte-place-filter');
			var loader = document.getElementById('dte-posts-loader');
			if (!select || !loader) {
				return;
			}
			var kind = <?php echo wp_json_encode( $kind ); ?>;
			select.addEventListener('change', function () {
				var params = new URLSearchParams(window.location.search);
				params.set('post_type', 'post');
				params.delete('paged');
				if (!select.value) {
					params.delete('dte_place');
					if (!kind) {
						kind = 'published';
					}
					params.set('dte_blog_kind', kind);
				} else if (select.value === 'national') {
					params.delete('dte_place');
					params.set('dte_blog_kind', 'independent');
				} else {
					params.set('dte_place', select.value);
					params.set('dte_blog_kind', 'location');
				}
				loader.hidden = false;
				window.location = 'edit.php?' + params.toString();
			});
		}());
	</script>
	<?php
}

/**
 * Add the assignment column.
 *
 * @param array<string, string> $columns Columns.
 * @return array<string, string>
 */
function dte_blog_wp_columns( $columns ) {
	if ( dte_blog_wp_requested_kind() === '' && empty( $_GET['dte_place'] ) ) {
		return $columns;
	}

	$next = array();
	foreach ( $columns as $key => $label ) {
		$next[ $key ] = $label;
		if ( 'title' === $key ) {
			$next['dte_places'] = __( 'Shown on', 'dogtrainingelite' );
		}
	}

	return $next;
}

/**
 * Assignment summary for one row.
 *
 * @param string $column Column key.
 * @param int    $post_id Post id.
 */
function dte_blog_wp_column( $column, $post_id ) {
	if ( 'dte_places' !== $column ) {
		return;
	}

	echo esc_html( dte_blog_wp_assignment_label( $post_id ) );
}

/**
 * City assignment box on the post editor.
 */
function dte_blog_wp_meta_box() {
	add_meta_box(
		'dte-blog-places',
		__( 'Location blogs', 'dogtrainingelite' ),
		'dte_blog_wp_meta_box_html',
		'post',
		'normal',
		'high'
	);
}

/**
 * Render the assignment box.
 *
 * @param WP_Post $post Post being edited.
 */
function dte_blog_wp_meta_box_html( $post ) {
	$managed  = get_post_meta( $post->ID, '_dte_managed_blog', true ) === '1';
	$mode     = (string) get_post_meta( $post->ID, '_dte_blog_assign', true );
	$picked   = get_post_meta( $post->ID, '_dte_blog_places', true );
	$picked   = is_array( $picked ) ? $picked : array();
	$national = get_post_meta( $post->ID, '_dte_blog_national', true ) === '1';
	$canon    = (string) get_post_meta( $post->ID, '_dte_blog_canonical_mode', true );
	$custom   = (string) get_post_meta( $post->ID, '_dte_blog_canonical_url', true );
	$slug     = (string) get_post_meta( $post->ID, '_dte_blog_slug', true );
	if ( ! in_array( $mode, array( 'all', 'only', 'except' ), true ) ) {
		$mode = 'only';
	}
	if ( ! in_array( $canon, array( 'self', 'national', 'custom' ), true ) ) {
		$canon = 'self';
	}
	if ( $slug === '' ) {
		$slug = $post->post_name;
	}

	wp_nonce_field( 'dte_blog_wp', 'dte_blog_wp_nonce' );
	$address = $slug !== '' ? home_url( '/boston/blog?post=' . rawurlencode( $slug ) ) : '';
	?>
	<style>
		.dte-blog-wp-places{max-height:280px;overflow:auto;border:1px solid #dcdcde;padding:8px 12px;margin-top:8px}
		.dte-blog-wp-places label{display:block;margin:4px 0}
		.dte-blog-wp-choice{display:block;margin:6px 0}
	</style>
	<?php if ( $managed ) : ?>
		<input type="hidden" name="dte_blog_manage" value="1" />
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: article slug used in the public address. */
					__( 'Public address: /city/blog?post=%s. That address stays. The live page stays as it is until the story is changed.', 'dogtrainingelite' ),
					$slug
				)
			);
			?>
		</p>
	<?php else : ?>
		<label class="dte-blog-wp-choice">
			<input type="checkbox" name="dte_blog_manage" value="1" />
			<?php esc_html_e( 'Show this post on the location blogs', 'dogtrainingelite' ); ?>
		</label>
	<?php endif; ?>

	<p><strong><?php esc_html_e( 'Where should this post appear?', 'dogtrainingelite' ); ?></strong></p>
	<label class="dte-blog-wp-choice"><input type="radio" name="dte_blog_assign" value="all" <?php checked( $mode, 'all' ); ?> /> <?php esc_html_e( 'All locations', 'dogtrainingelite' ); ?></label>
	<label class="dte-blog-wp-choice"><input type="radio" name="dte_blog_assign" value="only" <?php checked( $mode, 'only' ); ?> /> <?php esc_html_e( 'Only the cities checked below', 'dogtrainingelite' ); ?></label>
	<label class="dte-blog-wp-choice"><input type="radio" name="dte_blog_assign" value="except" <?php checked( $mode, 'except' ); ?> /> <?php esc_html_e( 'All locations except the cities checked below', 'dogtrainingelite' ); ?></label>
	<label class="dte-blog-wp-choice"><input type="checkbox" name="dte_blog_national" value="1" <?php checked( $national ); ?> /> <?php esc_html_e( 'Also show it on the main blog', 'dogtrainingelite' ); ?></label>

	<p>
		<label for="dte-blog-place-search" class="screen-reader-text"><?php esc_html_e( 'Find a city', 'dogtrainingelite' ); ?></label>
		<input type="search" id="dte-blog-place-search" placeholder="<?php esc_attr_e( 'Find a city', 'dogtrainingelite' ); ?>" />
	</p>
	<div class="dte-blog-wp-places" id="dte-blog-place-list">
		<?php foreach ( dte_blog_wp_place_options() as $place => $label ) : ?>
			<label data-dte-place="<?php echo esc_attr( strtolower( $label . ' ' . $place ) ); ?>">
				<input type="checkbox" name="dte_blog_places[]" value="<?php echo esc_attr( $place ); ?>" <?php checked( in_array( $place, $picked, true ) ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
		<?php endforeach; ?>
	</div>

	<p><strong><?php esc_html_e( 'Address for search engines', 'dogtrainingelite' ); ?></strong></p>
	<p><?php esc_html_e( 'This is used after the story is edited. Until then, each live page keeps the address it already has.', 'dogtrainingelite' ); ?></p>
	<label class="dte-blog-wp-choice"><input type="radio" name="dte_blog_canonical_mode" value="self" <?php checked( $canon, 'self' ); ?> /> <?php esc_html_e( 'This location’s own address', 'dogtrainingelite' ); ?></label>
	<label class="dte-blog-wp-choice"><input type="radio" name="dte_blog_canonical_mode" value="national" <?php checked( $canon, 'national' ); ?> /> <?php esc_html_e( 'The main blog address', 'dogtrainingelite' ); ?></label>
	<label class="dte-blog-wp-choice"><input type="radio" name="dte_blog_canonical_mode" value="custom" <?php checked( $canon, 'custom' ); ?> /> <?php esc_html_e( 'A different address', 'dogtrainingelite' ); ?></label>
	<p><input type="url" class="widefat" name="dte_blog_canonical_url" value="<?php echo esc_attr( $custom ); ?>" placeholder="<?php echo esc_attr( $address ); ?>" /></p>
	<script>
		(function () {
			var search = document.getElementById('dte-blog-place-search');
			if (!search) return;
			search.addEventListener('input', function () {
				var query = search.value.toLowerCase();
				document.querySelectorAll('#dte-blog-place-list [data-dte-place]').forEach(function (row) {
					row.style.display = row.getAttribute('data-dte-place').indexOf(query) === -1 ? 'none' : '';
				});
			});
		}());
	</script>
	<?php
}

/**
 * Save city assignment from the post editor.
 *
 * @param int $post_id Post id.
 */
function dte_blog_wp_save( $post_id ) {
	if ( dte_blog_wp_importing() || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['dte_blog_wp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dte_blog_wp_nonce'] ) ), 'dte_blog_wp' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$already = get_post_meta( $post_id, '_dte_managed_blog', true ) === '1';
	$manage  = ! empty( $_POST['dte_blog_manage'] );
	if ( ! $manage && ! $already ) {
		return;
	}

	$mode   = isset( $_POST['dte_blog_assign'] ) ? sanitize_key( wp_unslash( $_POST['dte_blog_assign'] ) ) : 'only';
	$canon  = isset( $_POST['dte_blog_canonical_mode'] ) ? sanitize_key( wp_unslash( $_POST['dte_blog_canonical_mode'] ) ) : 'self';
	$custom = isset( $_POST['dte_blog_canonical_url'] ) ? trim( (string) wp_unslash( $_POST['dte_blog_canonical_url'] ) ) : '';
	$raw    = isset( $_POST['dte_blog_places'] ) ? (array) wp_unslash( $_POST['dte_blog_places'] ) : array();
	$known  = dte_blog_wp_place_options();
	$picked = array();
	foreach ( $raw as $place ) {
		$place = sanitize_title( $place );
		if ( isset( $known[ $place ] ) ) {
			$picked[] = $place;
		}
	}
	$picked = array_values( array_unique( $picked ) );
	if ( ! in_array( $mode, array( 'all', 'only', 'except' ), true ) ) {
		$mode = 'only';
	}
	if ( ! in_array( $canon, array( 'self', 'national', 'custom' ), true ) ) {
		$canon = 'self';
	}
	if ( 'custom' === $canon && $custom !== '' && ! preg_match( '#^https?://#i', $custom ) ) {
		$custom = '/' . ltrim( $custom, '/' );
	}

	$post = get_post( $post_id );
	$slug = (string) get_post_meta( $post_id, '_dte_blog_slug', true );
	if ( $slug === '' && $post ) {
		$slug = sanitize_title( $post->post_name );
	}
	if ( $slug === '' && $post ) {
		$slug = sanitize_title( $post->post_title );
	}

	update_post_meta( $post_id, '_dte_managed_blog', '1' );
	update_post_meta( $post_id, '_dte_blog_assign', $mode );
	update_post_meta( $post_id, '_dte_blog_places', $picked );
	update_post_meta( $post_id, '_dte_blog_national', empty( $_POST['dte_blog_national'] ) ? '0' : '1' );
	update_post_meta( $post_id, '_dte_blog_canonical_mode', $canon );
	update_post_meta( $post_id, '_dte_blog_canonical_url', 'custom' === $canon ? $custom : '' );
	if ( $slug !== '' ) {
		update_post_meta( $post_id, '_dte_blog_slug', $slug );
	}

	dte_blog_wp_sync_terms( $post_id );
	if ( function_exists( 'dte_blog_pages_sync_post' ) ) {
		dte_blog_pages_sync_post( $post_id );
	}
	if ( $slug !== '' ) {
		dte_blog_wp_apply_story( $post_id, $slug );
	}
}

/**
 * Cities this post is assigned to, including the main blog when selected.
 *
 * @param int $post_id Post id.
 * @return string[]
 */
function dte_blog_wp_resolved_places( $post_id ) {
	$mode     = (string) get_post_meta( $post_id, '_dte_blog_assign', true );
	$picked   = get_post_meta( $post_id, '_dte_blog_places', true );
	$picked   = is_array( $picked ) ? $picked : array();
	$national = get_post_meta( $post_id, '_dte_blog_national', true ) === '1';
	$cities   = array_keys( dte_blog_wp_place_options() );

	if ( 'all' === $mode ) {
		$places = $cities;
	} elseif ( 'except' === $mode ) {
		$places = array_values( array_diff( $cities, $picked ) );
	} else {
		$places = array_values( array_intersect( $cities, $picked ) );
	}
	if ( $national ) {
		$places[] = 'national';
	}

	return $places;
}

/**
 * Write the assigned cities onto the filter taxonomy.
 *
 * @param int $post_id Post id.
 */
function dte_blog_wp_sync_terms( $post_id ) {
	dte_blog_wp_ensure_terms();
	wp_set_object_terms( $post_id, dte_blog_wp_resolved_places( $post_id ), DTE_BLOG_PLACE, false );
}

/**
 * Copy an edited story onto the assigned places. Unedited stories are left alone.
 *
 * @param int    $post_id Post id.
 * @param string $slug    Public article slug.
 */
function dte_blog_wp_apply_story( $post_id, $slug ) {
	$post = get_post( $post_id );
	if ( ! $post || ! function_exists( 'dte_blog_posts_get' ) ) {
		return;
	}

	$hash     = md5( $post->post_title . "\n" . $post->post_content );
	$original = (string) get_post_meta( $post_id, '_dte_blog_original', true );
	if ( $original !== '' && $hash === $original ) {
		return;
	}

	$excerpt = $post->post_excerpt !== '' ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 40, '...' );
	$date    = get_the_date( 'F j, Y', $post );
	$mode    = (string) get_post_meta( $post_id, '_dte_blog_canonical_mode', true );
	$custom  = (string) get_post_meta( $post_id, '_dte_blog_canonical_url', true );
	if ( ! in_array( $mode, array( 'self', 'national', 'custom' ), true ) ) {
		$mode = 'self';
	}

	foreach ( dte_blog_wp_resolved_places( $post_id ) as $place ) {
		dte_blog_wp_write_row(
			$slug,
			'national' === $place ? '' : $place,
			array(
				'title'          => $post->post_title,
				'excerpt'        => $excerpt,
				'body'           => $post->post_content,
				'post_date'      => $date,
				'canonical_mode' => $mode,
				'canonical_url'  => 'custom' === $mode ? $custom : '',
				'customized'     => 1,
			)
		);
	}
}

/**
 * Update one stored row without replacing a story already edited for that place.
 *
 * @param string               $slug   Article slug.
 * @param string               $place  Location slug, or empty for the main blog.
 * @param array<string, mixed> $fields Story fields.
 */
function dte_blog_wp_write_row( $slug, $place, $fields ) {
	global $wpdb;

	if ( ! function_exists( 'dte_blog_posts_install' ) || ! function_exists( 'dte_blog_posts_get' ) ) {
		return;
	}

	dte_blog_posts_install();
	$existing = dte_blog_posts_get( $slug, $place );
	if ( $existing && (int) $existing['customized'] === 1 && $existing['body'] !== $fields['body'] ) {
		return;
	}

	$table = dte_blog_posts_table();
	$data  = array(
		'title'          => $fields['title'],
		'excerpt'        => $fields['excerpt'],
		'body'           => $fields['body'],
		'post_date'      => $fields['post_date'],
		'canonical_mode' => $fields['canonical_mode'],
		'canonical_url'  => $fields['canonical_url'],
		'customized'     => 1,
	);
	if ( $existing ) {
		$wpdb->update( $table, $data, array( 'id' => $existing['id'] ) );
		return;
	}

	$max = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" );
	$wpdb->insert(
		$table,
		array_merge(
			$data,
			array(
				'slug'          => $slug,
				'location_slug' => $place,
				'source_slug'   => $place === '' ? 'national' : $place,
				'image'         => '',
				'menu_order'    => $max + 1,
			)
		)
	);
}

/**
 * Short explanation on the location-blog list.
 */
function dte_blog_wp_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-post' !== $screen->id || empty( $_GET['dte_managed'] ) ) {
		return;
	}

	echo '<div class="notice notice-info"><p>' . esc_html__( 'Filter by city to see the posts on that blog. On a post, choose all locations, only checked cities, or all locations except the checked cities. Public addresses stay the same, and a live page stays as it is until its story is edited.', 'dogtrainingelite' ) . '</p></div>';
}

/**
 * Give a new location the posts that are assigned to every location.
 *
 * @param array<string, mixed> $location Location row.
 */
function dte_blog_wp_grant_location( $location ) {
	if ( ! function_exists( 'dte_location_public_slug' ) ) {
		return;
	}
	$slug = dte_location_public_slug( $location );
	if ( $slug === '' ) {
		return;
	}

	delete_option( 'dte_blog_wp_terms_hash' );
	dte_blog_wp_ensure_terms();

	$ids = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'numberposts'    => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_dte_managed_blog',
					'value' => '1',
				),
				array(
					'key'     => '_dte_blog_assign',
					'value'   => array( 'all', 'except' ),
					'compare' => 'IN',
				),
			),
		)
	);
	foreach ( $ids as $post_id ) {
		$mode   = (string) get_post_meta( $post_id, '_dte_blog_assign', true );
		$picked = get_post_meta( $post_id, '_dte_blog_places', true );
		$picked = is_array( $picked ) ? $picked : array();
		if ( 'except' === $mode && in_array( $slug, $picked, true ) ) {
			continue;
		}
		wp_set_object_terms( (int) $post_id, $slug, DTE_BLOG_PLACE, true );
	}
	if ( function_exists( 'dte_blog_pages_seed' ) ) {
		dte_blog_pages_seed();
	}
}

/**
 * Copy each stored live article into one WordPress post.
 *
 * Existing public rows and saved pages are not removed. Running this again
 * does not overwrite a post that is already in Posts.
 *
 * @return array{created:int,skipped:int,collisions:int,failed:int}
 */
function dte_blog_wp_import() {
	global $wpdb;

	$empty = array(
		'created'    => 0,
		'skipped'    => 0,
		'collisions' => 0,
		'failed'     => 0,
	);
	if ( ! function_exists( 'dte_blog_posts_table' ) || ! function_exists( 'dte_blog_posts_get' ) ) {
		return $empty;
	}

	set_time_limit( 0 );
	$GLOBALS['dte_blog_wp_importing'] = true;
	wp_suspend_cache_addition( true );
	wp_defer_term_counting( true );
	kses_remove_filters();
	add_filter( 'wp_revisions_to_keep', '__return_zero', 100 );
	dte_blog_posts_install();
	delete_option( 'dte_blog_wp_terms_hash' );
	dte_blog_wp_ensure_terms();

	$table    = dte_blog_posts_table();
	$universe = $wpdb->get_col( "SELECT DISTINCT location_slug FROM {$table} WHERE location_slug <> ''" );
	$known    = array_keys( dte_blog_wp_place_options() );
	$universe = array_values( array_intersect( (array) $universe, $known ) );
	$slugs    = $wpdb->get_col( "SELECT DISTINCT slug FROM {$table} WHERE slug <> ''" );
	$counts   = $empty;

	foreach ( (array) $slugs as $slug ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug === '' || ! function_exists( 'dte_blog_slug_ok' ) || ! dte_blog_slug_ok( $slug ) ) {
			++$counts['failed'];
			continue;
		}
		if ( dte_blog_wp_find( $slug ) ) {
			++$counts['skipped'];
			continue;
		}
		$occupied = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $occupied instanceof WP_Post ) {
			++$counts['collisions'];
			continue;
		}

		$row = dte_blog_wp_source_row( $slug );
		if ( ! $row ) {
			++$counts['failed'];
			continue;
		}

		$places = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT location_slug FROM {$table} WHERE slug = %s AND location_slug <> ''", $slug ) );
		$places = array_values( array_intersect( (array) $places, $known ) );
		sort( $places );
		$mode = $universe && count( array_diff( $universe, $places ) ) === 0 ? 'all' : 'only';
		$national = dte_blog_wp_on_national( $slug );
		$stamp    = strtotime( (string) $row['post_date'] );
		$date     = $stamp ? date( 'Y-m-d H:i:s', $stamp ) : current_time( 'mysql' );
		$post_id  = wp_insert_post(
			array(
				'post_title'    => $row['title'] !== '' ? $row['title'] : $slug,
				'post_name'     => $slug,
				'post_content'  => $row['body'],
				'post_excerpt'  => $row['excerpt'],
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_author'   => 1,
				'post_date'     => $date,
				'post_date_gmt' => get_gmt_from_date( $date ),
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			++$counts['failed'];
			continue;
		}

		update_post_meta( $post_id, '_dte_managed_blog', '1' );
		update_post_meta( $post_id, '_dte_blog_slug', $slug );
		update_post_meta( $post_id, '_dte_blog_assign', $mode );
		update_post_meta( $post_id, '_dte_blog_places', 'all' === $mode ? array() : $places );
		update_post_meta( $post_id, '_dte_blog_national', $national ? '1' : '0' );
		update_post_meta( $post_id, '_dte_blog_canonical_mode', 'self' );
		update_post_meta( $post_id, '_dte_blog_image', $row['image'] );
		update_post_meta( $post_id, '_dte_blog_original', md5( ( $row['title'] !== '' ? $row['title'] : $slug ) . "\n" . $row['body'] ) );
		dte_blog_wp_sync_terms( $post_id );
		++$counts['created'];
		if ( 'cli' === php_sapi_name() && 0 === $counts['created'] % 25 ) {
			echo 'created=' . $counts['created'] . PHP_EOL;
		}
	}

	remove_filter( 'wp_revisions_to_keep', '__return_zero', 100 );
	kses_init_filters();
	wp_defer_term_counting( false );
	wp_suspend_cache_addition( false );
	$GLOBALS['dte_blog_wp_importing'] = false;
	update_option( 'dte_blog_wp_imported', 1, false );

	return $counts;
}

/**
 * Post that already represents this public article slug.
 *
 * @param string $slug Article slug.
 * @return int
 */
function dte_blog_wp_find( $slug ) {
	$found = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'numberposts'    => 1,
			'fields'         => 'ids',
			'meta_key'       => '_dte_blog_slug',
			'meta_value'     => $slug,
			'suppress_filters' => true,
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Best stored story for one article.
 *
 * @param string $slug Article slug.
 * @return array<string, mixed>|null
 */
function dte_blog_wp_source_row( $slug ) {
	$shared = dte_blog_posts_get( $slug, '' );
	if ( $shared && $shared['body'] !== '' && $shared['source_slug'] !== 'national' ) {
		return $shared;
	}

	foreach ( array( 'phoenix', 'austin', 'mesa', 'boston' ) as $place ) {
		$row = dte_blog_posts_get( $slug, $place );
		if ( $row && $row['body'] !== '' ) {
			return $row;
		}
	}

	global $wpdb;
	$table = dte_blog_posts_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s AND body <> '' ORDER BY (location_slug = '') ASC, id ASC LIMIT 1", $slug ), ARRAY_A );
	if ( is_array( $row ) && function_exists( 'dte_blog_posts_shape' ) ) {
		return dte_blog_posts_shape( $row );
	}

	return $shared && $shared['body'] !== '' ? $shared : null;
}

/**
 * True when the live main blog lists this article.
 *
 * @param string $slug Article slug.
 * @return bool
 */
function dte_blog_wp_on_national( $slug ) {
	global $wpdb;

	$table = dte_blog_posts_table();
	$found = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND source_slug = %s", $slug, 'national' ) );
	if ( $found > 0 ) {
		return true;
	}

	$file = get_template_directory() . '/site/cache/blog/national/' . $slug . '.html';

	return is_file( $file );
}

/**
 * Add one city, or the main blog, to a post without changing its story.
 *
 * @param int    $post_id Post id.
 * @param string $place   City slug, or national.
 */
function dte_blog_wp_assign_place( $post_id, $place ) {
	$place = $place === 'national' ? 'national' : sanitize_title( $place );
	if ( $place === '' || get_post_meta( $post_id, '_dte_managed_blog', true ) !== '1' ) {
		return;
	}

	if ( 'national' === $place ) {
		update_post_meta( $post_id, '_dte_blog_national', '1' );
	} else {
		$mode   = (string) get_post_meta( $post_id, '_dte_blog_assign', true );
		$picked = get_post_meta( $post_id, '_dte_blog_places', true );
		$picked = is_array( $picked ) ? $picked : array();
		if ( 'except' === $mode ) {
			$picked = array_values( array_diff( $picked, array( $place ) ) );
			update_post_meta( $post_id, '_dte_blog_places', $picked );
		} elseif ( 'all' !== $mode && ! in_array( $place, $picked, true ) ) {
			$picked[] = $place;
			update_post_meta( $post_id, '_dte_blog_assign', 'only' );
			update_post_meta( $post_id, '_dte_blog_places', $picked );
		}
	}

	dte_blog_wp_ensure_terms();
	wp_set_object_terms( $post_id, $place, DTE_BLOG_PLACE, true );
}

/**
 * Take a city off a post. The public page file is left in place.
 *
 * @param int    $post_id Post id.
 * @param string $place   City slug.
 */
function dte_blog_wp_unassign_place( $post_id, $place ) {
	$place = sanitize_title( $place );
	if ( $place === '' ) {
		return;
	}

	$mode   = (string) get_post_meta( $post_id, '_dte_blog_assign', true );
	$picked = get_post_meta( $post_id, '_dte_blog_places', true );
	$picked = is_array( $picked ) ? $picked : array();
	if ( 'all' === $mode ) {
		update_post_meta( $post_id, '_dte_blog_assign', 'except' );
		update_post_meta( $post_id, '_dte_blog_places', array( $place ) );
	} elseif ( 'except' === $mode ) {
		if ( ! in_array( $place, $picked, true ) ) {
			$picked[] = $place;
			update_post_meta( $post_id, '_dte_blog_places', $picked );
		}
	} else {
		update_post_meta( $post_id, '_dte_blog_places', array_values( array_diff( $picked, array( $place ) ) ) );
	}

	wp_remove_object_terms( $post_id, $place, DTE_BLOG_PLACE );
}

/**
 * Create the WordPress post for an article that was not imported yet.
 *
 * @param string               $slug   Article slug.
 * @param array<string, mixed> $fields Extracted title, body, excerpt, date, and image.
 * @return int
 */
function dte_blog_wp_insert_article( $slug, $fields ) {
	$slug = sanitize_title( $slug );
	$found = dte_blog_wp_find( $slug );
	if ( $found ) {
		return $found;
	}
	$occupied = get_page_by_path( $slug, OBJECT, 'post' );
	if ( $occupied instanceof WP_Post || $slug === '' ) {
		return 0;
	}

	$title = isset( $fields['title'] ) && $fields['title'] !== '' ? (string) $fields['title'] : $slug;
	$body  = isset( $fields['body'] ) ? (string) $fields['body'] : '';
	$stamp = isset( $fields['date'] ) ? strtotime( (string) $fields['date'] ) : false;
	$date  = $stamp ? date( 'Y-m-d H:i:s', $stamp ) : current_time( 'mysql' );

	$GLOBALS['dte_blog_wp_importing'] = true;
	kses_remove_filters();
	$post_id = wp_insert_post(
		array(
			'post_title'    => $title,
			'post_name'     => $slug,
			'post_content'  => $body,
			'post_excerpt'  => isset( $fields['excerpt'] ) ? (string) $fields['excerpt'] : '',
			'post_status'   => 'publish',
			'post_type'     => 'post',
			'post_author'   => 1,
			'post_date'     => $date,
			'post_date_gmt' => get_gmt_from_date( $date ),
		),
		true
	);
	kses_init_filters();
	$GLOBALS['dte_blog_wp_importing'] = false;
	if ( is_wp_error( $post_id ) || ! $post_id ) {
		return 0;
	}

	update_post_meta( $post_id, '_dte_managed_blog', '1' );
	update_post_meta( $post_id, '_dte_blog_slug', $slug );
	update_post_meta( $post_id, '_dte_blog_assign', 'only' );
	update_post_meta( $post_id, '_dte_blog_places', array() );
	update_post_meta( $post_id, '_dte_blog_national', '0' );
	update_post_meta( $post_id, '_dte_blog_canonical_mode', 'self' );
	update_post_meta( $post_id, '_dte_blog_image', isset( $fields['image'] ) ? (string) $fields['image'] : '' );
	update_post_meta( $post_id, '_dte_blog_original', md5( $title . "\n" . $body ) );

	return (int) $post_id;
}
