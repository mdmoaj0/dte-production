<?php
/**
 * Shared Management screen used by the list editors.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the shared list screen assets.
 *
 * @param string               $hook Current admin hook.
 * @param string               $slug Screen slug.
 * @param array<string, mixed> $config Script config, including the current rows.
 */
function dte_records_enqueue( $hook, $slug, $config ) {
	if ( 'management_page_' . $slug !== $hook ) {
		return;
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';
	$js    = 'assets/js/admin-records.js';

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
	wp_enqueue_media();
	wp_enqueue_script(
		'dte-admin-records',
		get_template_directory_uri() . '/' . $js,
		array( 'jquery', 'media-editor' ),
		(string) filemtime( get_template_directory() . '/' . $js ),
		true
	);
	wp_localize_script( 'dte-admin-records', 'dteRecords', $config );
}

/**
 * Print the Management list screen.
 *
 * @param array<string, mixed> $args Screen copy and fields.
 */
function dte_records_screen( $args ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$fields  = isset( $args['fields'] ) && is_array( $args['fields'] ) ? $args['fields'] : array();
	$columns = isset( $args['columns'] ) && is_array( $args['columns'] ) ? $args['columns'] : array();
	$lock        = ! empty( $args['lock'] );
	$hide_delete = ! empty( $args['hide_delete'] );
	?>
	<div class="dte-app" id="dte-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php echo esc_html( $args['title'] ); ?></h1>
				<p class="dte-lead"><?php echo esc_html( $args['lead'] ); ?></p>
			</div>
			<div class="dte-top-actions">
				<button type="button" class="dte-btn dte-btn-ghost" id="dte-export"><?php esc_html_e( 'Export CSV', 'dogtrainingelite' ); ?></button>
				<?php if ( ! $lock ) : ?>
					<button type="button" class="dte-btn dte-btn-primary" id="dte-add"><?php echo esc_html( $args['add'] ); ?></button>
				<?php endif; ?>
			</div>
		</header>

		<section class="dte-drop" id="dte-drop">
			<input type="file" id="dte-csv" accept=".csv,text/csv" hidden>
			<div>
				<strong><?php esc_html_e( 'Upload a CSV', 'dogtrainingelite' ); ?></strong>
				<p><?php echo esc_html( $args['csv_help'] ); ?></p>
			</div>
			<button type="button" class="dte-btn dte-btn-ghost" id="dte-browse"><?php esc_html_e( 'Choose file', 'dogtrainingelite' ); ?></button>
		</section>

		<section class="dte-panel">
			<div class="dte-toolbar">
				<?php if ( ! $hide_delete ) : ?>
				<label class="dte-check-all">
					<input type="checkbox" id="dte-check-all" aria-label="<?php echo esc_attr( $args['select_all'] ); ?>">
				</label>
				<?php endif; ?>
				<label class="dte-search">
					<span class="screen-reader-text"><?php echo esc_html( $args['search_label'] ); ?></span>
					<input type="search" id="dte-search" placeholder="<?php echo esc_attr( $args['search'] ); ?>">
				</label>
				<?php if ( ! $hide_delete ) : ?>
				<div class="dte-bulk">
					<button type="button" class="dte-btn dte-btn-ghost" id="dte-delete-selected" disabled><?php esc_html_e( 'Delete selected', 'dogtrainingelite' ); ?></button>
					<button type="button" class="dte-btn dte-btn-danger" id="dte-delete-all"><?php esc_html_e( 'Delete all', 'dogtrainingelite' ); ?></button>
				</div>
				<?php endif; ?>
				<p class="dte-count" id="dte-count"></p>
			</div>
			<div class="dte-table-wrap">
				<table class="dte-table">
					<thead>
						<tr>
							<?php if ( ! $hide_delete ) : ?>
							<th class="dte-check-col"></th>
							<?php endif; ?>
							<?php foreach ( $columns as $column ) : ?>
								<th><?php echo esc_html( $column['label'] ); ?></th>
							<?php endforeach; ?>
							<th></th>
						</tr>
					</thead>
					<tbody id="dte-rows"></tbody>
				</table>
			</div>
			<p class="dte-empty" id="dte-empty" hidden><?php echo esc_html( $args['empty'] ); ?></p>
		</section>

		<div class="dte-modal" id="dte-modal" hidden>
			<div class="dte-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-modal-title">
				<header>
					<h2 id="dte-modal-title"><?php echo esc_html( $args['add'] ); ?></h2>
					<button type="button" class="dte-icon" id="dte-close" aria-label="<?php esc_attr_e( 'Close', 'dogtrainingelite' ); ?>">&times;</button>
				</header>
				<form id="dte-form">
					<input type="hidden" id="dte-id" value="">
					<?php foreach ( $fields as $field ) : ?>
						<?php if ( 'image' === $field['type'] ) : ?>
							<div class="dte-images">
								<div class="dte-image">
									<span><?php echo esc_html( $field['label'] ); ?></span>
									<button type="button" class="dte-image-btn" data-input="dte-field-<?php echo esc_attr( $field['key'] ); ?>"><?php esc_html_e( 'Choose image', 'dogtrainingelite' ); ?></button>
									<img class="dte-thumb" id="dte-preview-<?php echo esc_attr( $field['key'] ); ?>" alt="" hidden>
									<input type="hidden" id="dte-field-<?php echo esc_attr( $field['key'] ); ?>" value="">
								</div>
							</div>
						<?php elseif ( 'select' === $field['type'] ) : ?>
							<label>
								<span><?php echo esc_html( $field['label'] ); ?></span>
								<select id="dte-field-<?php echo esc_attr( $field['key'] ); ?>">
									<?php foreach ( $field['options'] as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						<?php elseif ( 'textarea' === $field['type'] ) : ?>
							<label>
								<span><?php echo esc_html( $field['label'] ); ?></span>
								<textarea id="dte-field-<?php echo esc_attr( $field['key'] ); ?>" <?php echo empty( $field['required'] ) ? '' : 'required'; ?>></textarea>
							</label>
						<?php else : ?>
							<label>
								<span><?php echo esc_html( $field['label'] ); ?></span>
								<input type="<?php echo 'url' === $field['type'] ? 'url' : 'text'; ?>" id="dte-field-<?php echo esc_attr( $field['key'] ); ?>" <?php echo empty( $field['required'] ) ? '' : 'required'; ?>>
							</label>
						<?php endif; ?>
					<?php endforeach; ?>
					<p class="dte-form-error" id="dte-form-error" hidden></p>
					<footer>
						<button type="button" class="dte-btn dte-btn-ghost" id="dte-cancel"><?php esc_html_e( 'Cancel', 'dogtrainingelite' ); ?></button>
						<button type="submit" class="dte-btn dte-btn-primary" id="dte-save"><?php esc_html_e( 'Save', 'dogtrainingelite' ); ?></button>
					</footer>
				</form>
			</div>
		</div>

		<div class="dte-toast" id="dte-toast" hidden></div>

		<div class="dte-modal" id="dte-progress" hidden>
			<div class="dte-dialog dte-progress-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-progress-title">
				<p class="dte-kicker"><?php esc_html_e( 'Import', 'dogtrainingelite' ); ?></p>
				<h2 id="dte-progress-title"><?php esc_html_e( 'Adding records', 'dogtrainingelite' ); ?></h2>
				<p class="dte-progress-num" id="dte-progress-done">0</p>
				<p class="dte-progress-label" id="dte-progress-label"></p>
				<div class="dte-progress-track" aria-hidden="true"><span id="dte-progress-bar"></span></div>
				<p class="dte-progress-meta" id="dte-progress-meta"></p>
				<button type="button" class="dte-btn dte-btn-primary" id="dte-progress-close" hidden><?php esc_html_e( 'Done', 'dogtrainingelite' ); ?></button>
			</div>
		</div>

		<div class="dte-modal" id="dte-confirm" hidden>
			<div class="dte-dialog dte-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="dte-confirm-title">
				<h2 id="dte-confirm-title"><?php esc_html_e( 'Delete records', 'dogtrainingelite' ); ?></h2>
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
 * Shared ajax actions for a list editor.
 *
 * @param string   $nonce Nonce action.
 * @param callable $list Returns the current rows.
 * @param callable $save Saves one row.
 * @param callable $delete_ids Deletes ids, or every row when the second argument is true.
 * @param callable $import Imports CSV rows.
 */
function dte_records_ajax( $nonce, $list, $save, $delete_ids, $import ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You cannot change these records.', 'dogtrainingelite' ) ), 403 );
	}

	check_ajax_referer( $nonce, 'nonce' );

	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';

	if ( 'save' === $op ) {
		$raw    = isset( $_POST['item'] ) ? json_decode( wp_unslash( $_POST['item'] ), true ) : null;
		$result = call_user_func( $save, is_array( $raw ) ? $raw : array() );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'items'   => call_user_func( $list ),
				'message' => __( 'Saved.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete' === $op ) {
		call_user_func( $delete_ids, array( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 ), false );
		wp_send_json_success(
			array(
				'items'   => call_user_func( $list ),
				'message' => __( 'Removed.', 'dogtrainingelite' ),
			)
		);
	}

	if ( 'delete_selected' === $op || 'delete_all' === $op ) {
		$ids = array();
		if ( 'delete_selected' === $op ) {
			$ids = isset( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : array();
			$ids = is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ) ) ) : array();
			if ( ! $ids ) {
				wp_send_json_error( array( 'message' => __( 'Select at least one row.', 'dogtrainingelite' ) ), 400 );
			}
		}
		$removed = (int) call_user_func( $delete_ids, $ids, 'delete_all' === $op );
		wp_send_json_success(
			array(
				'items'   => call_user_func( $list ),
				'message' => sprintf(
					/* translators: %d: number removed */
					_n( '%d row removed.', '%d rows removed.', $removed, 'dogtrainingelite' ),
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
		$result = call_user_func( $import, $rows );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$payload = array(
			'added'   => (int) $result['added'],
			'updated' => (int) $result['updated'],
		);
		if ( ! empty( $_POST['finish'] ) ) {
			$payload['items'] = call_user_func( $list );
		}
		wp_send_json_success( $payload );
	}

	wp_send_json_error( array( 'message' => __( 'Unknown request.', 'dogtrainingelite' ) ), 400 );
}

/**
 * Read a header row CSV into associative rows.
 *
 * @param string $path File path.
 * @return array<int, array<string, string>>
 */
function dte_records_read_csv( $path ) {
	if ( ! is_readable( $path ) ) {
		return array();
	}

	$handle = fopen( $path, 'rb' );
	if ( ! $handle ) {
		return array();
	}

	$header = fgetcsv( $handle );
	if ( ! is_array( $header ) ) {
		fclose( $handle );
		return array();
	}

	$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
	$keys      = array();
	foreach ( $header as $index => $column ) {
		$keys[ $index ] = strtolower( trim( (string) $column ) );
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

	return $rows;
}
