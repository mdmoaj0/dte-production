<?php
/**
 * Review records and the Management → Reviews screen.
 *
 * Stores the same columns as extracted_reviews.csv. Public pages are unchanged.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

const DTE_REVIEWS_DB = '4';

add_action( 'init', 'dte_reviews_install' );
add_action( 'admin_menu', 'dte_reviews_admin_menu' );
add_action( 'admin_enqueue_scripts', 'dte_reviews_admin_assets' );
add_action( 'wp_ajax_dte_reviews', 'dte_reviews_ajax' );

/**
 * Table name.
 *
 * @return string
 */
function dte_reviews_table() {
	global $wpdb;

	return $wpdb->prefix . 'dte_reviews';
}

/**
 * Create the table and load the per-location Oak review CSV.
 */
function dte_reviews_install() {
	$prev = get_option( 'dte_reviews_db_version' );
	if ( $prev === DTE_REVIEWS_DB && get_option( 'dte_reviews_seeded' ) ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = dte_reviews_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		author varchar(191) NOT NULL DEFAULT '',
		rating tinyint(3) unsigned NOT NULL DEFAULT 5,
		reviewed_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		body longtext NOT NULL,
		seen_on_page varchar(191) NOT NULL DEFAULT '/',
		menu_order int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY reviewed_at (reviewed_at),
		KEY seen_on_page (seen_on_page)
	) {$charset};";

	dbDelta( $sql );

	$file = get_template_directory() . '/review/all data/all_locations_reviews.csv';
	if ( ! is_readable( $file ) ) {
		$file = get_template_directory() . '/extracted_reviews.csv';
	}

	$reload = $prev !== DTE_REVIEWS_DB || ! get_option( 'dte_reviews_seeded' );
	if ( $reload ) {
		update_option( 'dte_reviews_needs_import', '1', false );
		update_option( 'dte_reviews_db_version', DTE_REVIEWS_DB );
	}

	if ( ! is_admin() || ! is_readable( $file ) || ! get_option( 'dte_reviews_needs_import' ) ) {
		return;
	}

	if ( get_transient( 'dte_reviews_import_lock' ) ) {
		return;
	}
	set_transient( 'dte_reviews_import_lock', 1, 10 * MINUTE_IN_SECONDS );

	$wpdb->query( "DELETE FROM {$table}" );
	$result = dte_reviews_import_file( $file );
	delete_transient( 'dte_reviews_import_lock' );
	if ( is_wp_error( $result ) ) {
		return;
	}

	delete_option( 'dte_reviews_needs_import' );
	update_option( 'dte_reviews_seeded', 1 );
}

/**
 * Reviews item under the existing Management menu.
 */
function dte_reviews_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'Reviews', 'dogtrainingelite' ),
		__( 'Reviews', 'dogtrainingelite' ),
		'manage_options',
		'dte-reviews',
		'dte_reviews_admin_page'
	);
}

/**
 * Styles and script for the Reviews screen only.
 *
 * @param string $hook Current admin page hook.
 */
function dte_reviews_admin_assets( $hook ) {
	if ( 'management_page_dte-reviews' !== $hook ) {
		return;
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';
	$js    = 'assets/js/admin-reviews.js';

	wp_enqueue_style(
		'dte-fonts',
		get_template_directory_uri() . '/' . $fonts,
		array(),
		(string) filemtime( get_template_directory() . '/' . $fonts )
	);

	wp_enqueue_style(
		'dte-admin-locations',
		get_template_directory_uri() . '/' . $css,
		array( 'dte-fonts' ),
		(string) filemtime( get_template_directory() . '/' . $css )
	);

	wp_enqueue_script(
		'dte-admin-reviews',
		get_template_directory_uri() . '/' . $js,
		array(),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);

	wp_localize_script(
		'dte-admin-reviews',
		'dteReviews',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'dte_reviews' ),
			'items'   => dte_get_reviews(),
		)
	);
}

/**
 * Reviews management screen.
 */
function dte_reviews_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="dte-app" id="dte-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php esc_html_e( 'Reviews', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php esc_html_e( 'Customer reviews for the public pages. Each row keeps the author, star rating, date, review text, and the page it was seen on.', 'dogtrainingelite' ); ?></p>
			</div>
			<div class="dte-top-actions">
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-export"><?php esc_html_e( 'Export CSV', 'dogtrainingelite' ); ?></button>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-add"><?php esc_html_e( 'Add review', 'dogtrainingelite' ); ?></button>
			</div>
		</header>

		<section class="dte-drop" id="dte-drop">
			<input type="file" id="dte-csv" accept=".csv,text/csv" hidden>
			<div>
				<strong><?php esc_html_e( 'Upload a CSV', 'dogtrainingelite' ); ?></strong>
				<p><?php esc_html_e( 'Columns: author, rating, date, body, seen_on_page. Date looks like 2026-06-17 20:14:43. A matching author, date, and page updates that review.', 'dogtrainingelite' ); ?></p>
			</div>
			<button type="button" class="dte-btn dte-btn-ghost" id="dte-browse"><?php esc_html_e( 'Choose file', 'dogtrainingelite' ); ?></button>
		</section>

		<section class="dte-panel">
			<div class="dte-toolbar">
				<label class="dte-check-all">
					<input type="checkbox" id="dte-check-all" aria-label="<?php esc_attr_e( 'Select all reviews', 'dogtrainingelite' ); ?>">
				</label>
				<label class="dte-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search reviews', 'dogtrainingelite' ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php esc_attr_e( 'Search by author, page, or review', 'dogtrainingelite' ); ?>">
				</label>
				<div class="dte-bulk">
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-delete-selected" disabled><?php esc_html_e( 'Delete selected', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-danger" id="dte-delete-all"><?php esc_html_e( 'Delete all', 'dogtrainingelite' ); ?></button>
				</div>
				<p class="dte-count" id="dte-count"></p>
			</div>
			<div class="dte-table-wrap">
				<table class="dte-table">
					<thead>
						<tr>
							<th class="dte-check-col"></th>
							<th><?php esc_html_e( 'Author', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Rating', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Date', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Page', 'dogtrainingelite' ); ?></th>
							<th><?php esc_html_e( 'Review', 'dogtrainingelite' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php esc_html_e( 'No reviews yet. Add one, or drop in a CSV.', 'dogtrainingelite' ); ?></p>
		</section>

		<div class="dte-modal" id="dte-modal" hidden>
			<div class="dte-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-modal-title">
				<header>
					<h2 id="dte-modal-title"><?php esc_html_e( 'Add review', 'dogtrainingelite' ); ?></h2>
					<button type="button" class="dte-icon" id="dte-close" aria-label="<?php esc_attr_e( 'Close', 'dogtrainingelite' ); ?>">&times;</button>
				</header>
				<form id="dte-form">
					<input type="hidden" id="dte-id" value="">
					<label>
						<span><?php esc_html_e( 'Author', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-author" required>
					</label>
					<div class="dte-split dte-split-even">
						<label>
							<span><?php esc_html_e( 'Rating', 'dogtrainingelite' ); ?></span>
							<input type="number" id="dte-rating" min="1" max="5" step="1" required>
						</label>
						<label>
							<span><?php esc_html_e( 'Date', 'dogtrainingelite' ); ?></span>
							<input type="text" id="dte-date" placeholder="2026-06-17 20:14:43" required>
						</label>
					</div>
					<label>
						<span><?php esc_html_e( 'Seen on page', 'dogtrainingelite' ); ?></span>
						<input type="text" id="dte-page" placeholder="/orlando" required>
					</label>
					<label>
						<span><?php esc_html_e( 'Review', 'dogtrainingelite' ); ?></span>
						<textarea id="dte-body" required></textarea>
					</label>
					<p class="dte-form-error" id="dte-form-error" hidden></p>
					<footer>
						<button type="button" class="dte-btn dte-btn-ghost" id="dte-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
						<button type="submit" class="dte-btn dte-btn-primary" id="dte-save"><?php esc_html_e( 'Save review', 'dogtrainingelite' ); ?></button>
					</footer>
				</form>
			</div>
		</div>

		<div class="dte-toast" id="dte-toast" hidden></div>

		<div class="dte-modal" id="dte-progress" hidden>
			<div class="dte-dialog dte-progress-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-progress-title">
				<p class="dte-kicker"><?php esc_html_e( 'Import', 'dogtrainingelite' ); ?></p>
				<h2 id="dte-progress-title"><?php esc_html_e( 'Adding reviews', 'dogtrainingelite' ); ?></h2>
				<p class="dte-progress-num" id="dte-progress-done">0</p>
				<p class="dte-progress-label" id="dte-progress-label"><?php esc_html_e( 'reviews added', 'dogtrainingelite' ); ?></p>
				<div class="dte-progress-track" aria-hidden="true"><span id="dte-progress-bar"></span></div>
				<p class="dte-progress-meta" id="dte-progress-meta"></p>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-progress-close" hidden><?php esc_html_e( 'Done', 'dogtrainingelite' ); ?></button>
			</div>
		</div>

		<div class="dte-modal" id="dte-confirm" hidden>
			<div class="dte-dialog dte-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-confirm-title">
				<h2 id="dte-confirm-title"><?php esc_html_e( 'Delete reviews', 'dogtrainingelite' ); ?></h2>
				<p class="dte-confirm-copy" id="dte-confirm-copy"></p>
				<footer>
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-confirm-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-danger" id="dte-confirm-yes"><?php esc_html_e( 'Delete', 'dogtrainingelite' ); ?></button>
				</footer>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Ajax handler for list changes. The screen never reloads.
 */
function dte_reviews_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot manage reviews.', 'dogtrainingelite' ) ), 403 );
	}

	check_ajax_referer( 'dte_reviews', 'nonce' );

	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';

	if ( 'save' === $op ) {
		$raw    = isset( $_POST['item'] ) ? json_decode( wp_unslash( $_POST['item'] ), true ) : null;
		$result = dte_reviews_save( is_array( $raw ) ? $raw : array() );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'reviews' => dte_get_reviews(),
				'message' => __( 'Review saved.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete' === $op ) {
		dte_reviews_delete( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		wp_send_json_success(
			array(
				'reviews' => dte_get_reviews(),
				'message' => __( 'Review removed.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete_selected' === $op ) {
		$ids = isset( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : array();
		$ids = is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ) ) ) : array();
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Select at least one review.', 'dogtrainingelite' ) ), 400 );
		}
		$removed = dte_reviews_delete_ids( $ids );
		wp_send_json_success(
			array(
				'reviews' => dte_get_reviews(),
				'message' => sprintf(
					/* translators: %d: number removed */
					_n( '%d review removed.', '%d reviews removed.', $removed, 'dogtrainingelite' ),
					$removed
				),
			)
		);
	}

	if ( 'delete_all' === $op ) {
		$removed = dte_reviews_delete_ids( array(), true );
		wp_send_json_success(
			array(
				'reviews' => dte_get_reviews(),
				'message' => sprintf(
					/* translators: %d: number removed */
					_n( '%d review removed.', '%d reviews removed.', $removed, 'dogtrainingelite' ),
					$removed
				),
			)
		);
	}

	if ( 'import_batch' === $op ) {
		$rows = isset( $_POST['rows'] ) ? json_decode( wp_unslash( $_POST['rows'] ), true ) : null;
		if ( ! is_array( $rows ) ) {
			wp_send_json_error( array( 'message' => __( 'The CSV rows could not be read.', 'dogtrainingelite' ) ), 400 );
		}

		$result = dte_reviews_import_rows( $rows );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$payload = array(
			'added'   => (int) $result['added'],
			'updated' => (int) $result['updated'],
		);
		if ( ! empty( $_POST['finish'] ) ) {
			$payload['reviews'] = dte_get_reviews();
		}
		wp_send_json_success( $payload );
	}

	wp_send_json_error( array( 'message' => __( 'Unknown request.', 'dogtrainingelite' ) ), 400 );
}

/**
 * Replace static testimonial cards with reviews stored for this page.
 *
 * The reviews page lists every stored review. A page with its own reviews
 * uses those. Every other testimonial section uses the homepage reviews.
 *
 * @param string $html Page HTML.
 * @param string $path Request path.
 * @return string
 */
/**
 * Remove the policy-violation review from rendered HTML.
 *
 * The visible cards come from wp_dte_reviews. Mirrored pages and theme
 * footers also embed that same entry in schema markup.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_strip_review_text( $html, $marker ) {
	if ( ! is_string( $html ) || $marker === '' || false === stripos( $html, $marker ) ) {
		return $html;
	}

	$guard = 0;
	while ( false !== ( $at = stripos( $html, $marker ) ) && $guard < 12 ) {
		++$guard;
		$removed = false;
		$slice   = substr( $html, 0, $at );
		$type_at = strrpos( $slice, '"@type": "Review"' );
		if ( false === $type_at ) {
			$type_at = strrpos( $slice, '"@type":"Review"' );
		}
		$start = false === $type_at ? false : strrpos( substr( $slice, 0, $type_at ), '{' );
		if ( false !== $start ) {
			$script_end = function_exists( 'dte_script_close_at' ) ? dte_script_close_at( $html, $start ) : false;
			$end        = dte_json_object_end( $html, $start, false === $script_end ? null : $script_end );
			if ( false !== $end && $end > $at && ( $end - $start ) < 4000 ) {
				$from = $start;
				$to   = $end;
				$tail = substr( $html, $to );
				if ( preg_match( '/^\s*,/', $tail, $comma ) ) {
					$to += strlen( $comma[0] );
				} else {
					$head = rtrim( substr( $html, 0, $from ) );
					if ( '' !== $head && ',' === substr( $head, -1 ) ) {
						$from = strlen( $head ) - 1;
					}
				}
				$html    = substr( $html, 0, $from ) . substr( $html, $to );
				$removed = true;
			}
		}

		if ( ! $removed ) {
			$li     = strrpos( $slice, '<li' );
			$li_end = false === $li ? false : stripos( $html, '</li>', $at );
			if ( false !== $li && false !== $li_end && ( $li_end - $li ) < 20000 ) {
				$html = substr( $html, 0, $li ) . substr( $html, $li_end + 5 );
			} else {
				$html = substr( $html, 0, $at ) . substr( $html, $at + strlen( $marker ) );
			}
		}
	}

	return $html;
}

function dte_strip_policy_spam_review( $html ) {
	return dte_strip_review_text( $html, 'Urgent: You can no longer access this page' );
}

/**
 * End offset of the JSON object that starts at $start.
 *
 * @param string $html Document.
 * @param int    $start Opening brace offset.
 * @return int|false
 */
function dte_json_object_end( $html, $start, $limit = null ) {
	$length = strlen( $html );
	if ( null !== $limit && $limit < $length ) {
		$length = max( (int) $start, (int) $limit );
	}
	$depth = 0;
	$quote = '';
	for ( $i = $start; $i < $length; $i++ ) {
		$char = $html[ $i ];
		if ( '' !== $quote ) {
			if ( '\\' === $char ) {
				++$i;
				continue;
			}
			if ( $char === $quote ) {
				$quote = '';
			}
			continue;
		}
		// JSON-LD uses double quotes only. Do not treat HTML/JS apostrophes
		// after </script> as string delimiters (that walked into Bootstrap).
		if ( '"' === $char ) {
			$quote = $char;
			continue;
		}
		if ( '{' === $char ) {
			++$depth;
		} elseif ( '}' === $char ) {
			--$depth;
			if ( 0 === $depth ) {
				return $i + 1;
			}
		}
	}

	return false;
}

/**
 * End offset of the current <script>…</script> block that contains $at.
 *
 * @param string $html Document.
 * @param int    $at   Offset inside the script.
 * @return int|false Offset of '</script>' or false.
 */
function dte_script_close_at( $html, $at ) {
	$close = stripos( $html, '</script>', max( 0, (int) $at ) );
	return false === $close ? false : $close;
}

function dte_html_is_national_review_dump( $html ) {
	return is_string( $html )
		&& false !== strpos( $html, 'Jason Goodson' )
		&& false !== strpos( $html, 'Lydia Edwards' );
}

function dte_hide_review_slider_sections( $html ) {
	$guard = 0;
	while ( $guard < 8 && false !== ( $at = strpos( $html, 'cl-reviews-slider-2 px-0' ) ) ) {
		++$guard;
		$start = strrpos( substr( $html, 0, $at ), '<section' );
		$end   = stripos( $html, '</section>', $at );
		if ( false === $start || false === $end ) {
			break;
		}
		$html = substr( $html, 0, $start ) . substr( $html, $end + 10 );
	}

	$needle = '<div class="reviews-list">';
	$at     = strpos( $html, $needle );
	if ( false !== $at && function_exists( 'dte_html_div_span' ) ) {
		$span = dte_html_div_span( $html, $at );
		if ( $span ) {
			$html = substr( $html, 0, $span[0] ) . substr( $html, $span[1] );
		}
	}

	return $html;
}

/**
 * Drop every JSON-LD "@type":"Review" object (bounded). Mirrored pages keep a
 * national dump with 4★ / wrong-studio reviews even after HTML cards are fixed.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_reviews_strip_jsonld_reviews( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( false === strpos( $html, '"Review"' ) && false === strpos( $html, '"review"' ) && false === strpos( $html, 'X-Review' ) ) {
		return $html;
	}

	$markers = array(
		'"@type": "Review"',
		'"@type":"Review"',
		'"@type": "X-Review"',
		'"@type":"X-Review"',
	);

	$guard = 0;
	while ( $guard < 200 ) {
		++$guard;
		$type_at = false;
		$marker  = '';
		foreach ( $markers as $try ) {
			$at = strpos( $html, $try );
			if ( false !== $at && ( false === $type_at || $at < $type_at ) ) {
				$type_at = $at;
				$marker  = $try;
			}
		}
		if ( false === $type_at || $marker === '' ) {
			break;
		}

		$start = strrpos( substr( $html, 0, $type_at ), '{' );
		if ( false === $start ) {
			break;
		}

		// Never walk past the closing </script> of this JSON-LD block into Bootstrap/JS.
		$script_end = function_exists( 'dte_script_close_at' ) ? dte_script_close_at( $html, $type_at ) : false;
		$end        = dte_json_object_end( $html, $start, false === $script_end ? null : $script_end );
		if ( false === $end || $end <= $type_at || ( $end - $start ) > 8000 ) {
			// Cannot safely remove — drop the whole JSON-LD script content later via repair.
			$html = substr( $html, 0, $type_at ) . '"@type":"X-Review-Drop"' . substr( $html, $type_at + strlen( $marker ) );
			continue;
		}

		$from = $start;
		$to   = $end;
		$tail = substr( $html, $to );
		if ( preg_match( '/^\s*,/', $tail, $comma ) ) {
			$to += strlen( $comma[0] );
		} else {
			$head = rtrim( substr( $html, 0, $from ) );
			if ( '' !== $head && ',' === substr( $head, -1 ) ) {
				$from = strlen( $head ) - 1;
			}
		}
		$html = substr( $html, 0, $from ) . substr( $html, $to );
	}

	return $html;
}

/**
 * Re-encode a decoded JSON-LD graph without empty junk / dropped reviews.
 *
 * @param mixed $data Decoded JSON.
 * @return string
 */
function dte_ld_json_cleanup_and_encode( $data ) {
	$data = dte_ld_json_cleanup_node( $data );
	$json = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	return is_string( $json ) ? ( "\n    " . $json . "\n    " ) : '[]';
}

/**
 * @param mixed $node Decoded node.
 * @return mixed
 */
function dte_ld_json_cleanup_node( $node ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}

	$is_list = array_keys( $node ) === range( 0, count( $node ) - 1 );
	if ( $is_list ) {
		$out = array();
		foreach ( $node as $item ) {
			$item = dte_ld_json_cleanup_node( $item );
			if ( ! is_array( $item ) ) {
				$out[] = $item;
				continue;
			}
			// Drop hollow objects left by Nitro/oak (only @context).
			$keys = array_keys( $item );
			if ( $keys === array( '@context' ) || $keys === array() ) {
				continue;
			}
			$type = isset( $item['@type'] ) ? (string) $item['@type'] : '';
			if ( $type === 'X-Review' || $type === 'X-Review-Drop' || $type === 'Review' ) {
				continue;
			}
			$out[] = $item;
		}
		return $out;
	}

	if ( isset( $node['review'] ) ) {
		unset( $node['review'] );
	}
	if ( isset( $node['@type'] ) ) {
		$type = (string) $node['@type'];
		if ( $type === 'X-Review' || $type === 'X-Review-Drop' || $type === 'Review' ) {
			return null;
		}
	}
	foreach ( $node as $key => $value ) {
		if ( is_array( $value ) ) {
			$node[ $key ] = dte_ld_json_cleanup_node( $value );
		}
	}
	return $node;
}

/**
 * Close open { [ so truncated LocalBusiness JSON can parse after cutting reviews.
 *
 * @param string $json Prefix of a JSON document.
 * @return string
 */
function dte_ld_json_close_open( $json ) {
	$json  = rtrim( (string) $json );
	$json  = rtrim( $json, ", \t\n\r" );
	$stack = array();
	$quote = '';
	$len   = strlen( $json );
	for ( $i = 0; $i < $len; $i++ ) {
		$char = $json[ $i ];
		if ( '' !== $quote ) {
			if ( '\\' === $char ) {
				++$i;
				continue;
			}
			if ( $char === $quote ) {
				$quote = '';
			}
			continue;
		}
		if ( '"' === $char ) {
			$quote = '"';
			continue;
		}
		if ( '{' === $char || '[' === $char ) {
			$stack[] = $char;
		} elseif ( '}' === $char || ']' === $char ) {
			array_pop( $stack );
		}
	}
	while ( ! empty( $stack ) ) {
		$open = array_pop( $stack );
		$json .= ( '{' === $open ) ? '}' : ']';
	}
	return $json;
}

/**
 * Fix unparsable application/ld+json blocks (GSC: Missing '}' or object member name).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_repair_ld_json_scripts( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'application/ld+json' ) ) {
		return $html;
	}

	$offset = 0;
	$guard  = 0;
	while ( $guard < 20 && false !== ( $type_at = stripos( $html, 'application/ld+json', $offset ) ) ) {
		++$guard;
		$search_from = max( 0, $type_at - 80 );
		$open_rel    = stripos( substr( $html, $search_from, $type_at - $search_from + 1 ), '<script' );
		if ( false === $open_rel ) {
			$offset = $type_at + 10;
			continue;
		}
		$script_open = $search_from + $open_rel;
		$gt          = strpos( $html, '>', $type_at );
		$close       = false === $gt ? false : stripos( $html, '</script>', $gt );
		if ( false === $gt || false === $close || ( $close - $gt ) > 500000 ) {
			break;
		}

		$inner = substr( $html, $gt + 1, $close - $gt - 1 );
		$fixed = dte_repair_ld_json_inner( $inner );
		$html  = substr( $html, 0, $gt + 1 ) . $fixed . substr( $html, $close );
		$offset = $gt + 1 + strlen( $fixed ) + 9;
	}

	return $html;
}

/**
 * @param string $inner JSON-LD script inner HTML.
 * @return string
 */
function dte_repair_ld_json_inner( $inner ) {
	$trim = trim( (string) $inner );
	if ( $trim === '' ) {
		return '[]';
	}

	$data = json_decode( $trim, true );
	if ( JSON_ERROR_NONE === json_last_error() && null !== $data ) {
		return dte_ld_json_cleanup_and_encode( $data );
	}

	// Truncated review dump: cut at "review" and close open braces/brackets.
	if ( preg_match( '/,\s*"review"\s*:/i', $inner, $match, PREG_OFFSET_CAPTURE ) ) {
		$before = substr( $inner, 0, $match[0][1] );
		$closed = dte_ld_json_close_open( $before );
		$data   = json_decode( $closed, true );
		if ( JSON_ERROR_NONE === json_last_error() && null !== $data ) {
			return dte_ld_json_cleanup_and_encode( $data );
		}
	}

	// Drop hollow leading object + salvage from first BreadcrumbList / LocalBusiness.
	if ( preg_match( '/"@type"\s*:\s*"(BreadcrumbList|LocalBusiness)"/i', $inner, $m, PREG_OFFSET_CAPTURE ) ) {
		$start = strrpos( substr( $inner, 0, $m[0][1] ), '{' );
		if ( false !== $start ) {
			$slice  = substr( $inner, $start );
			$closed = dte_ld_json_close_open( $slice );
			// Prefer wrapping as array when the original started with [.
			$try = ( false !== strpos( ltrim( $inner ), '[' ) ) ? ( '[' . rtrim( $closed, ", \t\n\r" ) . ']' ) : $closed;
			if ( preg_match( '/,\s*"review"\s*:/i', $try, $rm, PREG_OFFSET_CAPTURE ) ) {
				$try = dte_ld_json_close_open( substr( $try, 0, $rm[0][1] ) );
			}
			$data = json_decode( $try, true );
			if ( JSON_ERROR_NONE === json_last_error() && null !== $data ) {
				return dte_ld_json_cleanup_and_encode( $data );
			}
		}
	}

	// Last resort: empty graph clears GSC unparsable error.
	return '[]';
}

/**
 * True when review copy clearly names another DTE studio.
 *
 * @param string $body Review text.
 * @param string $path Request / lookup path.
 * @return bool
 */
function dte_review_body_is_foreign_studio( $body, $path ) {
	$body = (string) $body;
	if ( $body === '' ) {
		return false;
	}

	$path = strtolower( trim( (string) $path, '/' ) );
	$rules = array(
		'west houston'     => array( 'west-houston', 'katy', 'the-woodlands' ),
		'dte west houston' => array( 'west-houston', 'katy', 'the-woodlands' ),
		'western chicago'  => array( 'naperville', 'western-chicago' ),
		'dte western chicago' => array( 'naperville', 'western-chicago' ),
	);

	foreach ( $rules as $needle => $allowed ) {
		if ( false === stripos( $body, $needle ) ) {
			continue;
		}
		foreach ( $allowed as $slug ) {
			if ( $path === $slug || strpos( $path, $slug . '/' ) === 0 || substr( $path, -strlen( $slug ) ) === $slug ) {
				return false;
			}
		}
		return true;
	}

	return false;
}

function dte_apply_page_reviews( $html, $path ) {
	$html = dte_strip_policy_spam_review( $html );
	$html = dte_strip_review_text( $html, 'K9 Lifeline' );
	$html = dte_strip_review_text( $html, 'Walker K9' );
	if ( function_exists( 'dte_apply_leave_review_gate' ) ) {
		$html = dte_apply_leave_review_gate( $html, $path );
	}
	if ( function_exists( 'dte_ensure_leave_review_cta' ) ) {
		$html = dte_ensure_leave_review_cta( $html, $path );
	}
	if ( function_exists( 'dte_path_is_leave_review' ) && dte_path_is_leave_review( $path ) ) {
		return $html;
	}
	if ( false === strpos( $html, 'cl-reviews-slider-2' ) && false === strpos( $html, '<div class="reviews-list">' ) ) {
		return $html;
	}

	$lookup  = dte_reviews_request_path( $path );
	$reviews = dte_reviews_for_path( $lookup );
	$is_loc  = function_exists( 'dte_match_location_prefix' ) && dte_match_location_prefix( $path );

	if ( $is_loc && array() === $reviews ) {
		$html = dte_hide_review_slider_sections( $html );
		$html = dte_reviews_strip_jsonld_reviews( $html );
		if ( function_exists( 'dte_repair_ld_json_scripts' ) ) {
			$html = dte_repair_ld_json_scripts( $html );
		}
		return $html;
	}


	$slider = '';
	$full   = '';
	foreach ( $reviews as $review ) {
		$author = isset( $review['author'] ) ? (string) $review['author'] : '';
		$body   = isset( $review['body'] ) ? (string) $review['body'] : '';
		if ( false !== strpos( $author, 'Urgent: You can no longer access this page' ) || false !== strpos( $body, 'violates our policies' ) ) {
			continue;
		}
		if ( false !== stripos( $body, 'K9 Lifeline' ) ) {
			continue;
		}
		if ( false !== stripos( $body, 'Walker K9' ) || false !== stripos( $author, 'Alesha Rodriguez' ) ) {
			continue;
		}
		$slider .= dte_review_slider_card( $review );
		$full   .= dte_review_full_card( $review );
	}

	// Prefer the HTML widget open tag so CSS rules named the same are skipped.
	$offset = 0;
	while ( false !== ( $at = strpos( $html, '<div class="col-12 cl-reviews-slider-2', $offset ) ) ) {
		$ul = stripos( $html, '<ul', $at );
		if ( false === $ul ) {
			break;
		}
		$open_end = strpos( $html, '>', $ul );
		$close    = false === $open_end ? false : stripos( $html, '</ul>', $open_end );
		if ( false === $open_end || false === $close || $close - $ul > 500000 ) {
			break;
		}
		$html   = substr( $html, 0, $open_end + 1 ) . $slider . substr( $html, $close );
		$offset = $open_end + 1 + strlen( $slider );
	}

	$needle = '<div class="reviews-list">';
	$offset = 0;
	while ( false !== ( $at = strpos( $html, $needle, $offset ) ) ) {
		$span = function_exists( 'dte_html_div_span' ) ? dte_html_div_span( $html, $at ) : null;
		if ( ! $span ) {
			break;
		}
		$html   = substr( $html, 0, $span[0] ) . $full . substr( $html, $span[1] );
		$offset = $span[0] + strlen( $full );
	}

	// Few cards: drop mirrored "load more" expand so the same review cannot
	// appear stacked under a truncated / expanded clone.
	if ( $full !== '' ) {
		$html = str_replace( 'needs-expanding', 'dte-reviews-expanded', $html );
		$stripped = preg_replace( '#<a class="expand-btn[^<]*</a>#', '', $html );
		if ( is_string( $stripped ) ) {
			$html = $stripped;
		}
	}

	// Real Google totals from imported CSV meta — rewrite existing AggregateRating only.
	$html = dte_reviews_apply_aggregate_rating( $html, $lookup );

	// Location pages: never leave the mirrored national Review dump in schema.
	if ( $is_loc ) {
		$html = dte_reviews_strip_jsonld_reviews( $html );
	}

	if ( function_exists( 'dte_repair_ld_json_scripts' ) ) {
		$html = dte_repair_ld_json_scripts( $html );
	}

	return $html;
}

/**
 * Option key for per-path Google Place meta (rating + total review count).
 *
 * @return string
 */
function dte_reviews_place_meta_option() {
	return 'dte_reviews_place_meta';
}

/**
 * Place meta for one public path (from last import). Never calls Google.
 *
 * @param string $path Request / seen_on_page path.
 * @return array{place_id?:string,place_title?:string,place_rating?:string,place_rating_count?:string}
 */
function dte_reviews_get_place_meta( $path ) {
	static $all = null;
	$path = dte_reviews_page_path( (string) $path );
	if ( null === $all ) {
		$all = get_option( dte_reviews_place_meta_option(), array() );
		if ( ! is_array( $all ) ) {
			$all = array();
		}
	}
	if ( ! isset( $all[ $path ] ) || ! is_array( $all[ $path ] ) ) {
		return array();
	}
	return $all[ $path ];
}

/**
 * Merge Place meta from import rows into the option map.
 *
 * @param array<int, array<string, mixed>> $rows Import rows (may include place_* columns).
 * @return void
 */
function dte_reviews_merge_place_meta_from_rows( $rows ) {
	$all = get_option( dte_reviews_place_meta_option(), array() );
	if ( ! is_array( $all ) ) {
		$all = array();
	}

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$page = dte_reviews_page_path( isset( $row['seen_on_page'] ) ? (string) $row['seen_on_page'] : '' );
		$pid  = isset( $row['place_id'] ) ? trim( (string) $row['place_id'] ) : '';
		if ( '' === $page || '' === $pid ) {
			continue;
		}
		$count = isset( $row['place_rating_count'] ) ? trim( (string) $row['place_rating_count'] ) : '';
		$rating = isset( $row['place_rating'] ) ? trim( (string) $row['place_rating'] ) : '';
		$title  = isset( $row['place_title'] ) ? trim( (string) $row['place_title'] ) : '';
		if ( '' === $count && '' === $rating ) {
			continue;
		}
		$all[ $page ] = array(
			'place_id'           => $pid,
			'place_title'        => $title,
			'place_rating'       => $rating,
			'place_rating_count' => $count,
		);
	}

	update_option( dte_reviews_place_meta_option(), $all, false );
}

/**
 * Rewrite existing AggregateRating ratingValue / ratingCount from stored Place meta.
 * No design changes — only JSON-LD fields that already exist in mirrored HTML.
 *
 * @param string $html Page HTML.
 * @param string $path Lookup path used for reviews.
 * @return string
 */
function dte_reviews_apply_aggregate_rating( $html, $path ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$meta = dte_reviews_get_place_meta( $path );
	if ( ! $meta ) {
		return $html;
	}
	$count  = isset( $meta['place_rating_count'] ) ? trim( (string) $meta['place_rating_count'] ) : '';
	$rating = isset( $meta['place_rating'] ) ? trim( (string) $meta['place_rating'] ) : '';
	if ( '' === $count && '' === $rating ) {
		return $html;
	}
	if ( '' !== $count && ! preg_match( '/^\d+$/', $count ) ) {
		$count = '';
	}
	if ( '' !== $rating && ! preg_match( '/^\d+(\.\d+)?$/', $rating ) ) {
		$rating = '';
	}
	if ( '' === $count && '' === $rating ) {
		return $html;
	}

	$needle = '"@type": "AggregateRating"';
	$at     = strpos( $html, $needle );
	if ( false === $at ) {
		$needle = '"@type":"AggregateRating"';
		$at     = strpos( $html, $needle );
	}
	if ( false === $at ) {
		return $html;
	}

	// Bound to the AggregateRating object only (avoid scanning the whole document).
	$start = strrpos( substr( $html, 0, $at ), '{' );
	if ( false === $start ) {
		return $html;
	}
	$script_end = function_exists( 'dte_script_close_at' ) ? dte_script_close_at( $html, $start ) : false;
	$end        = function_exists( 'dte_json_object_end' )
		? dte_json_object_end( $html, $start, false === $script_end ? null : $script_end )
		: false;
	if ( false === $end || $end <= $start || ( $end - $start ) > 800 ) {
		// Do not rewrite from mid-marker — that previously corrupted JSON-LD.
		return $html;
	}

	$block = substr( $html, $start, $end - $start );
	$orig  = $block;

	if ( '' !== $rating ) {
		$block = preg_replace(
			'/"ratingValue"\s*:\s*"?[\d.]+"?/',
			'"ratingValue": ' . $rating,
			$block,
			1
		);
	}
	if ( '' !== $count ) {
		$block = preg_replace(
			'/"ratingCount"\s*:\s*"?\d+"?/',
			'"ratingCount": "' . $count . '"',
			$block,
			1
		);
	}

	if ( ! is_string( $block ) || $block === $orig ) {
		return $html;
	}

	return substr( $html, 0, $start ) . $block . substr( $html, $end );
}

/**
 * Reviews that belong on one public page.
 *
 * TODO(later): shared-metro reviews are not split. ?location= picks the
 * member form, but reviews still fall back to the hub path (/cleveland)
 * or the national / dump. Tag Greater Cleveland vs Northeast Ohio (and
 * the other hubs) in Management → Reviews, then this lookup will use
 * /greater-cleveland and /northeast-ohio. Wayback 2026-08-11 /cleveland
 * is Greater Cleveland (Josh/Kevin/North Olmsted). No archive exists
 * for /northeast-ohio.
 *
 * @param string $path Request path.
 * @return array<int, array<string, mixed>>
 */
function dte_reviews_request_path( $path ) {
	$path = '' === $path ? '/' : $path;
	global $wpdb;
	$table = dte_reviews_table();

	foreach ( dte_reviews_lookup_pages( $path ) as $candidate ) {
		$found = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE seen_on_page = %s LIMIT 1",
				$candidate
			)
		);
		if ( $found ) {
			return $candidate;
		}
	}

	if ( function_exists( 'dte_match_location_prefix' ) && dte_match_location_prefix( $path ) ) {
		return '';
	}

	return $path;
}

/**
 * Extra CSV page slugs when the public URL does not match Oak's folder name.
 *
 * @return array<string, string>
 */
function dte_reviews_csv_aliases() {
	return array(
		'greater-cleveland' => 'cleveland',
		'north-boston'      => 'boston',
		'westchester'       => 'westchester-county',
		'rhode-island'      => 'providence',
		'colorado'          => 'denver',
	);
}

/**
 * Review seen_on_page values to try for this request, most specific first.
 *
 * @param string $path Request path.
 * @return string[]
 */
function dte_reviews_lookup_pages( $path ) {
	$pages = array();
	$add   = static function ( $slug ) use ( &$pages ) {
		$slug = trim( (string) $slug, '/' );
		if ( $slug === '' ) {
			return;
		}
		$page = '/' . $slug;
		if ( ! in_array( $page, $pages, true ) ) {
			$pages[] = $page;
		}
	};

	$match = function_exists( 'dte_match_location_prefix' ) ? dte_match_location_prefix( $path ) : null;
	if ( $match && ! empty( $match['location'] ) ) {
		$stored = function_exists( 'dte_location_slug' ) ? dte_location_slug( $match['location']['path'] ) : '';
		$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $match['location'] ) : $stored;
		$member = '';
		if ( $public !== '' && function_exists( 'dte_requested_hub_member' ) ) {
			$member = dte_requested_hub_member( $public );
		}
		$hub = '';
		if ( $stored !== '' && function_exists( 'dte_shared_hub_for_member' ) ) {
			$hub = dte_shared_hub_for_member( $stored );
		}

		$slugs = array( $member, $stored, $public, $hub );
		$extra = dte_reviews_csv_aliases();
		foreach ( array( $member, $stored, $public ) as $slug ) {
			if ( $slug !== '' && isset( $extra[ $slug ] ) ) {
				$slugs[] = $extra[ $slug ];
			}
		}
		if ( function_exists( 'dte_location_slug_keys' ) ) {
			foreach ( array( $member, $stored, $public, $hub ) as $slug ) {
				if ( $slug === '' ) {
					continue;
				}
				foreach ( dte_location_slug_keys( $slug ) as $key ) {
					$slugs[] = $key;
				}
			}
		}
		foreach ( $slugs as $slug ) {
			$add( $slug );
		}
	}

	$add( $path );

	return $pages;
}

function dte_reviews_for_path( $path ) {
	if ( '' === $path ) {
		return array();
	}

	global $wpdb;
	$table = dte_reviews_table();

	if ( '/about/reviews' === $path ) {
		$rows = $wpdb->get_results(
			"SELECT * FROM {$table} WHERE rating = 5 ORDER BY reviewed_at DESC, id DESC LIMIT 40",
			ARRAY_A
		);
		return dte_reviews_public_subset( dte_reviews_shape_rows( $rows ) );
	}

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$table} WHERE seen_on_page = %s AND rating = 5 ORDER BY reviewed_at DESC, id DESC LIMIT 40",
			$path
		),
		ARRAY_A
	);
	if ( is_array( $rows ) && $rows ) {
		return dte_reviews_public_subset( dte_reviews_shape_rows( $rows ) );
	}

	if ( function_exists( 'dte_match_location_prefix' ) && dte_match_location_prefix( $path ) ) {
		return array();
	}

	$rows = $wpdb->get_results(
		"SELECT * FROM {$table} WHERE seen_on_page = '/' AND rating = 5 ORDER BY reviewed_at DESC, id DESC LIMIT 40",
		ARRAY_A
	);

	return dte_reviews_public_subset( dte_reviews_shape_rows( $rows ) );
}

/**
 * Public pages: 5-star only, newest first, at most five.
 *
 * @param array<int, array<string, mixed>> $reviews Review rows.
 * @return array<int, array<string, mixed>>
 */
function dte_reviews_public_subset( $reviews ) {
	$picked = array();
	$seen   = array();
	foreach ( $reviews as $review ) {
		if ( (int) $review['rating'] !== 5 ) {
			continue;
		}
		$author = strtolower( trim( (string) ( $review['author'] ?? '' ) ) );
		$body   = strtolower( trim( (string) ( $review['body'] ?? '' ) ) );
		$body   = preg_replace( '/\s+/', ' ', $body );
		// Dedupe on author+body prefix so the same Google review cannot render twice.
		$key = md5( $author . '|' . substr( (string) $body, 0, 160 ) );
		if ( $body === '' || isset( $seen[ $key ] ) ) {
			continue;
		}
		if ( $author !== '' ) {
			if ( isset( $seen[ 'a:' . $author ] ) ) {
				continue;
			}
			$seen[ 'a:' . $author ] = true;
		}
		$seen[ $key ] = true;
		$picked[]     = $review;
	}

	usort(
		$picked,
		static function ( $a, $b ) {
			$da = isset( $a['date'] ) ? (string) $a['date'] : '';
			$db = isset( $b['date'] ) ? (string) $b['date'] : '';
			if ( $da === $db ) {
				return (int) $b['id'] - (int) $a['id'];
			}
			return strcmp( $db, $da );
		}
	);

	return array_slice( $picked, 0, 5 );
}

/**
 * One card for the Hear From Our Customers slider.
 *
 * @param array<string, mixed> $review Review row.
 * @return string
 */
function dte_review_slider_card( $review ) {
	$name = esc_html( dte_reviews_display_text( $review['author'] ) );
	$date = esc_html( dte_reviews_display_date( $review['date'] ) );
	$body = esc_html( dte_reviews_display_text( $review['body'] ) );

	return '<li> <div class="review-box"> <div class="row"> <div class="col-auto pe-0 mb-1"> <div class="review-type-icon-wrapper"> <div class="review-type-icon fa-google fab"></div> </div> </div> <div class="col-auto"> <div class="mb-0 name">' . $name . '</div> <div class="date">' . $date . '</div> </div> <div class="col-12"> <div class="review-stars text-left mb-2" style="font-size:.875rem"> ' . dte_reviews_stars( 'fas fa-star review-star', (int) $review['rating'] ) . ' </div> </div> </div> <div class="review"> ' . $body . ' </div> </div> </li> ';
}

/**
 * One card for the full reviews page.
 *
 * @param array<string, mixed> $review Review row.
 * @return string
 */
function dte_review_full_card( $review ) {
	$name = esc_html( dte_reviews_display_text( $review['author'] ) );
	$date = esc_html( dte_reviews_display_date( $review['date'] ) );
	$body = esc_html( dte_reviews_display_text( $review['body'] ) );

	return '<div class="review"> <div class="source-info"> <div class="source"> <i class="fa-google fab"></i> </div> <div class="info"> <div class="name"> ' . $name . ' </div> <div class="date-source"> ' . $date . ' - <span class="text-capitalize">google</span> </div> </div> </div> <div class="stars"> ' . dte_reviews_stars( 'fa-solid fa-sharp fa-star review-star', (int) $review['rating'] ) . ' </div> <div class="review-wrapper"> <div class="review-content"> ' . $body . ' </div> </div> </div> ';
}

/**
 * Filled stars for a 1 to 5 rating.
 *
 * @param string $class Icon classes.
 * @param int    $rating Rating.
 * @return string
 */
function dte_reviews_stars( $class, $rating ) {
	$rating = max( 0, min( 5, $rating ) );
	$star   = '<span class="' . esc_attr( $class ) . '"></span>';
	$html   = '';
	for ( $i = 0; $i < $rating; $i++ ) {
		$html .= ( $i ? ' ' : '' ) . $star;
	}

	return $html;
}

/**
 * Review text with CSV unicode escapes turned into characters.
 *
 * @param string $text Stored text.
 * @return string
 */
function dte_reviews_display_text( $text ) {
	$text = (string) $text;
	if ( false !== strpos( $text, '\\u' ) ) {
		$json = preg_replace( '/\\\\(?!u[0-9a-fA-F]{4})/', '\\\\\\\\', $text );
		$json = str_replace( array( '"', "\r", "\n" ), array( '\\"', '\\r', '\\n' ), (string) $json );
		$decoded = json_decode( '"' . $json . '"' );
		if ( is_string( $decoded ) ) {
			$text = $decoded;
		}
	}
	$text = str_replace( array( "\r\n", "\r", "\n" ), ' ', $text );

	return trim( $text );
}

/**
 * Public date, matching the existing cards: Jul. 5, 2026.
 *
 * @param string $value Stored datetime.
 * @return string
 */
function dte_reviews_display_date( $value ) {
	$date = DateTime::createFromFormat( 'Y-m-d H:i:s', (string) $value );
	if ( ! $date ) {
		return '';
	}

	return $date->format( 'M. j, Y' );
}

/**
 * Reviews for the management screen, newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function dte_reviews_shape_rows( $rows ) {
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'id'           => (int) $row['id'],
			'author'       => (string) $row['author'],
			'rating'       => (int) $row['rating'],
			'date'         => (string) $row['reviewed_at'],
			'body'         => (string) $row['body'],
			'seen_on_page' => (string) $row['seen_on_page'],
		);
	}

	return $items;
}

function dte_get_reviews() {
	global $wpdb;

	$table = dte_reviews_table();
	$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY reviewed_at DESC, id DESC", ARRAY_A );

	return dte_reviews_shape_rows( $rows );
}

/**
 * Insert or update one review.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return int|WP_Error Row id.
 */
function dte_reviews_save( $raw ) {
	$clean = dte_reviews_sanitize( $raw );
	if ( is_wp_error( $clean ) ) {
		return $clean;
	}

	global $wpdb;

	$table = dte_reviews_table();
	$id    = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	$data  = array(
		'author'       => $clean['author'],
		'rating'       => $clean['rating'],
		'reviewed_at'  => $clean['date'],
		'body'         => $clean['body'],
		'seen_on_page' => $clean['seen_on_page'],
	);
	$format = array( '%s', '%d', '%s', '%s', '%s' );

	if ( $id > 0 ) {
		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $id ) );
		if ( ! $exists ) {
			return new WP_Error( 'dte_review_missing', __( 'That review no longer exists.', 'dogtrainingelite' ) );
		}
		$wpdb->update( $table, $data, array( 'id' => $id ), $format, array( '%d' ) );
		return $id;
	}

	$match = dte_reviews_find_match( $clean['author'], $clean['date'], $clean['seen_on_page'] );
	if ( $match ) {
		$wpdb->update( $table, $data, array( 'id' => $match ), $format, array( '%d' ) );
		return $match;
	}

	$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
	$wpdb->insert( $table, $data, array( '%s', '%d', '%s', '%s', '%s', '%d' ) );

	return (int) $wpdb->insert_id;
}

/**
 * Validate one review.
 *
 * @param array<string, mixed> $raw Submitted fields.
 * @return array<string, mixed>|WP_Error
 */
function dte_reviews_sanitize( $raw ) {
	$author = isset( $raw['author'] ) ? sanitize_text_field( (string) $raw['author'] ) : '';
	if ( '' === $author ) {
		return new WP_Error( 'dte_review_author', __( 'Enter the author’s name.', 'dogtrainingelite' ) );
	}

	$rating = isset( $raw['rating'] ) ? (int) $raw['rating'] : 0;
	if ( $rating < 1 || $rating > 5 ) {
		return new WP_Error( 'dte_review_rating', __( 'Rating must be a whole number from 1 to 5.', 'dogtrainingelite' ) );
	}

	$date = dte_reviews_parse_date( isset( $raw['date'] ) ? (string) $raw['date'] : '' );
	if ( '' === $date ) {
		return new WP_Error( 'dte_review_date', __( 'Date must look like 2026-06-17 20:14:43.', 'dogtrainingelite' ) );
	}

	$body = isset( $raw['body'] ) ? sanitize_textarea_field( (string) $raw['body'] ) : '';
	if ( '' === trim( $body ) ) {
		return new WP_Error( 'dte_review_body', __( 'Enter the review text.', 'dogtrainingelite' ) );
	}
	if ( false !== stripos( $body, 'K9 Lifeline' ) ) {
		return new WP_Error( 'dte_review_body', __( 'This review names another business and cannot be published.', 'dogtrainingelite' ) );
	}

	return array(
		'author'       => $author,
		'rating'       => $rating,
		'date'         => $date,
		'body'         => $body,
		'seen_on_page' => dte_reviews_page_path( isset( $raw['seen_on_page'] ) ? (string) $raw['seen_on_page'] : '' ),
	);
}

/**
 * Normalize a CSV or form date.
 *
 * @param string $value Raw date.
 * @return string Empty when the value is not a date.
 */
function dte_reviews_parse_date( $value ) {
	$value = trim( $value );
	$date  = DateTime::createFromFormat( 'Y-m-d H:i:s', $value );
	if ( $date && $date->format( 'Y-m-d H:i:s' ) === $value ) {
		return $value;
	}

	$day = DateTime::createFromFormat( 'Y-m-d', $value );
	if ( $day && $day->format( 'Y-m-d' ) === $value ) {
		return $value . ' 00:00:00';
	}

	return '';
}

/**
 * Page path stored with the review. The homepage is /.
 *
 * @param string $value Raw path or URL.
 * @return string
 */
function dte_reviews_page_path( $value ) {
	$value = trim( $value );
	if ( preg_match( '#^https?://#i', $value ) ) {
		$path  = wp_parse_url( $value, PHP_URL_PATH );
		$value = is_string( $path ) ? $path : '/';
	}

	$value = '/' . trim( $value, '/' );
	$value = preg_replace( '#/+#', '/', $value );
	if ( ! is_string( $value ) || '/' === $value ) {
		return '/';
	}

	return untrailingslashit( $value );
}

/**
 * Existing row with the same author, date, and page.
 *
 * @param string $author Author.
 * @param string $date Review date.
 * @param string $page Page path.
 * @return int
 */
function dte_reviews_find_match( $author, $date, $page ) {
	global $wpdb;

	$table = dte_reviews_table();
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM {$table} WHERE author = %s AND reviewed_at = %s AND seen_on_page = %s LIMIT 1",
			$author,
			$date,
			$page
		)
	);
}

/**
 * Remove one review.
 *
 * @param int $id Row id.
 */
function dte_reviews_delete( $id ) {
	if ( $id < 1 ) {
		return;
	}

	global $wpdb;
	$wpdb->delete( dte_reviews_table(), array( 'id' => $id ), array( '%d' ) );
}

/**
 * Remove selected reviews, or every review.
 *
 * @param array<int, int> $ids Row ids.
 * @param bool            $all Delete every row.
 * @return int
 */
function dte_reviews_delete_ids( $ids, $all = false ) {
	global $wpdb;

	$table = dte_reviews_table();
	if ( $all ) {
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$wpdb->query( "DELETE FROM {$table}" );
		return $count;
	}

	$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return 0;
	}

	$in = implode( ',', $ids );
	return (int) $wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" );
}

/**
 * Import a CSV file that uses the extracted_reviews.csv columns.
 *
 * @param string $path File path.
 * @return array{added:int,updated:int}|WP_Error
 */
function dte_reviews_import_file( $path ) {
	$handle = fopen( $path, 'rb' );
	if ( ! $handle ) {
		return new WP_Error( 'dte_review_csv', __( 'The CSV could not be read.', 'dogtrainingelite' ) );
	}

	$header = fgetcsv( $handle );
	if ( ! is_array( $header ) ) {
		fclose( $handle );
		return new WP_Error( 'dte_review_csv', __( 'The CSV is empty.', 'dogtrainingelite' ) );
	}

	$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
	$keys      = array();
	foreach ( $header as $index => $column ) {
		$keys[ $index ] = strtolower( trim( (string) $column ) );
	}

	$needed = array( 'author', 'rating', 'date', 'body', 'seen_on_page' );
	foreach ( $needed as $column ) {
		if ( ! in_array( $column, $keys, true ) ) {
			fclose( $handle );
			return new WP_Error( 'dte_review_csv', __( 'The CSV must include author, rating, date, body, and seen_on_page.', 'dogtrainingelite' ) );
		}
	}

	$rows = array();
	while ( ( $line = fgetcsv( $handle ) ) !== false ) {
		if ( ! is_array( $line ) || ! array_filter( $line, 'strlen' ) ) {
			continue;
		}
		$item = array();
		foreach ( $keys as $index => $column ) {
			if ( '' !== $column ) {
				$item[ $column ] = isset( $line[ $index ] ) ? (string) $line[ $index ] : '';
			}
		}
		$rows[] = $item;
	}
	fclose( $handle );

	return dte_reviews_import_rows( $rows );
}

/**
 * Insert or update CSV rows. A matching author, date, and page updates the review.
 *
 * @param array<int, array<string, mixed>> $rows CSV rows.
 * @return array{added:int,updated:int}|WP_Error
 */
function dte_reviews_import_rows( $rows ) {
	global $wpdb;

	$added   = 0;
	$updated = 0;
	$table   = dte_reviews_table();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$filled = false;
		foreach ( $row as $value ) {
			if ( '' !== trim( (string) $value ) ) {
				$filled = true;
				break;
			}
		}
		if ( ! $filled ) {
			continue;
		}

		$clean = dte_reviews_sanitize( $row );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		$match = dte_reviews_find_match( $clean['author'], $clean['date'], $clean['seen_on_page'] );
		$data  = array(
			'author'       => $clean['author'],
			'rating'       => $clean['rating'],
			'reviewed_at'  => $clean['date'],
			'body'         => $clean['body'],
			'seen_on_page' => $clean['seen_on_page'],
		);
		$format = array( '%s', '%d', '%s', '%s', '%s' );

		if ( $match ) {
			$wpdb->update( $table, $data, array( 'id' => $match ), $format, array( '%d' ) );
			++$updated;
			continue;
		}

		$data['menu_order'] = (int) $wpdb->get_var( "SELECT MAX(menu_order) FROM {$table}" ) + 1;
		$wpdb->insert( $table, $data, array( '%s', '%d', '%s', '%s', '%s', '%d' ) );
		++$added;
	}

	// Cache Google Place totals per path (from CSV place_* columns). No live API.
	if ( function_exists( 'dte_reviews_merge_place_meta_from_rows' ) ) {
		dte_reviews_merge_place_meta_from_rows( $rows );
	}

	return array(
		'added'   => $added,
		'updated' => $updated,
	);
}
