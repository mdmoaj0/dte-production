<?php
/**
 * Management → Settings: national (non-location) Vendasta embeds.
 *
 * Location pages keep studio-level chat/form snippets. These options apply
 * only on national pages (home, about, training, get-started, etc.).
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register Settings under Management.
 */
function dte_settings_admin_menu() {
	add_submenu_page(
		'dte-locations',
		__( 'Settings', 'dogtrainingelite' ),
		__( 'Settings', 'dogtrainingelite' ),
		'manage_options',
		'dte-settings',
		'dte_settings_admin_page'
	);
}

/**
 * Assets for the Settings screen.
 *
 * @param string $hook Current admin hook.
 */
function dte_settings_admin_assets( $hook ) {
	if ( 'management_page_dte-settings' !== $hook ) {
		return;
	}

	$fonts = 'assets/fonts/fonts.css';
	$css   = 'assets/css/admin-locations.css';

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
}

/**
 * Whether national web chat is enabled.
 *
 * @return bool
 */
function dte_national_webchat_enabled() {
	return get_option( 'dte_national_webchat_enabled', '1' ) === '1';
}

/**
 * Whether national lead form is enabled.
 *
 * @return bool
 */
function dte_national_lead_form_enabled() {
	return get_option( 'dte_national_lead_form_enabled', '1' ) === '1';
}

/**
 * Saved national web chat snippet.
 *
 * @return string
 */
function dte_national_webchat_snippet() {
	return (string) get_option( 'dte_national_webchat_snippet', '' );
}

/**
 * Saved national lead form snippet.
 *
 * @return string
 */
function dte_national_lead_form_snippet() {
	return (string) get_option( 'dte_national_lead_form_snippet', '' );
}

/**
 * Location-shaped row for national widget helpers.
 * Keeps snippets and uses enabled flags so disable still strips baked-in embeds.
 *
 * @return array<string, mixed>
 */
function dte_national_widgets_context() {
	return array(
		'webchat_snippet'   => dte_national_webchat_snippet(),
		'lead_form_snippet' => dte_national_lead_form_snippet(),
		'webchat_enabled'   => dte_national_webchat_enabled() ? 1 : 0,
		'lead_form_enabled' => dte_national_lead_form_enabled() ? 1 : 0,
	);
}

/**
 * Whether the current request is under a studio location URL.
 *
 * @return bool
 */
function dte_is_location_request() {
	if ( ! function_exists( 'dte_match_location_prefix' ) || ! function_exists( 'dte_request_path' ) ) {
		return false;
	}

	return (bool) dte_match_location_prefix( dte_request_path() );
}

/**
 * Inject national Vendasta chat/form on non-location pages only.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_apply_national_widgets( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( dte_is_location_request() ) {
		return $html;
	}
	if ( ! function_exists( 'dte_apply_location_widgets' ) ) {
		return $html;
	}

	return dte_apply_location_widgets( $html, dte_national_widgets_context() );
}

/**
 * Persist national embed settings from the Settings form.
 */
function dte_settings_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( empty( $_POST['dte_settings_save'] ) ) {
		return;
	}
	check_admin_referer( 'dte_settings_save', 'dte_settings_nonce' );

	$chat_enabled = ! empty( $_POST['dte_national_webchat_enabled'] ) ? '1' : '0';
	$form_enabled = ! empty( $_POST['dte_national_lead_form_enabled'] ) ? '1' : '0';

	$chat_raw = isset( $_POST['dte_national_webchat'] ) ? wp_unslash( (string) $_POST['dte_national_webchat'] ) : '';
	$form_raw = isset( $_POST['dte_national_lead_form'] ) ? wp_unslash( (string) $_POST['dte_national_lead_form'] ) : '';

	$chat = '';
	$form = '';
	$errors = array();

	$chat_raw = trim( $chat_raw );
	$form_raw = trim( $form_raw );

	if ( $chat_raw !== '' ) {
		if ( function_exists( 'dte_location_normalize_webchat_snippet' ) ) {
			$normalized = dte_location_normalize_webchat_snippet( $chat_raw );
			if ( is_wp_error( $normalized ) ) {
				$errors[] = $normalized->get_error_message();
			} else {
				$chat = $normalized;
			}
		} else {
			$chat = $chat_raw;
		}
	}

	if ( $form_raw !== '' ) {
		if ( function_exists( 'dte_location_normalize_lead_form_snippet' ) ) {
			$normalized = dte_location_normalize_lead_form_snippet( $form_raw );
			if ( is_wp_error( $normalized ) ) {
				$errors[] = $normalized->get_error_message();
			} else {
				$form = $normalized;
			}
		} else {
			$form = $form_raw;
		}
	}

	if ( $errors ) {
		set_transient(
			'dte_settings_notice',
			array(
				'type'    => 'error',
				'message' => implode( ' ', $errors ),
			),
			30
		);
		return;
	}

	update_option( 'dte_national_webchat_enabled', $chat_enabled, false );
	update_option( 'dte_national_lead_form_enabled', $form_enabled, false );
	update_option( 'dte_national_webchat_snippet', $chat, false );
	update_option( 'dte_national_lead_form_snippet', $form, false );

	set_transient(
		'dte_settings_notice',
		array(
			'type'    => 'success',
			'message' => __( 'National embed settings saved.', 'dogtrainingelite' ),
		),
		30
	);
}

/**
 * Settings management screen.
 */
function dte_settings_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	dte_settings_handle_save();

	$notice = get_transient( 'dte_settings_notice' );
	if ( is_array( $notice ) ) {
		delete_transient( 'dte_settings_notice' );
	}

	$chat         = dte_national_webchat_snippet();
	$form         = dte_national_lead_form_snippet();
	$chat_enabled = dte_national_webchat_enabled();
	$form_enabled = dte_national_lead_form_enabled();
	?>
	<div class="dte-app" id="dte-settings-app">
		<header class="dte-top">
			<div>
				<p class="dte-kicker"><?php esc_html_e( 'Management', 'dogtrainingelite' ); ?></p>
				<h1><?php esc_html_e( 'Settings', 'dogtrainingelite' ); ?></h1>
				<p class="dte-lead"><?php esc_html_e( 'National-page embeds only. Location studios keep their own chat and form snippets under Management → Location.', 'dogtrainingelite' ); ?></p>
			</div>
		</header>

		<?php if ( is_array( $notice ) && ! empty( $notice['message'] ) ) : ?>
			<div class="dte-panel" style="margin-bottom:16px;border-color:<?php echo ( isset( $notice['type'] ) && $notice['type'] === 'error' ) ? '#f5c2c7' : '#b6e2c5'; ?>;">
				<p style="margin:0;font-weight:600;"><?php echo esc_html( (string) $notice['message'] ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" class="dte-panel">
			<?php wp_nonce_field( 'dte_settings_save', 'dte_settings_nonce' ); ?>
			<input type="hidden" name="dte_settings_save" value="1">

			<div class="dte-widget-block">
				<p class="dte-widget-kicker"><?php esc_html_e( 'National Vendasta / AscendPro widgets', 'dogtrainingelite' ); ?></p>
				<p class="dte-widget-help"><?php esc_html_e( 'These snippets load on national pages only (home, about, training, get-started, blog, and similar). They do not affect /gilbert, /phoenix, or any other location path. Disable a widget to turn it off without deleting the snippet.', 'dogtrainingelite' ); ?></p>

				<label class="dte-toggle-row">
					<input type="checkbox" name="dte_national_webchat_enabled" value="1" <?php checked( $chat_enabled ); ?>>
					<span><?php esc_html_e( 'Enable web chat on national pages', 'dogtrainingelite' ); ?></span>
				</label>
				<label>
					<span><?php esc_html_e( 'Web chat snippet', 'dogtrainingelite' ); ?></span>
					<textarea name="dte_national_webchat" class="dte-snippet" rows="6" placeholder='&lt;script src="https://cdn.apigateway.co/webchat-client..prod/sdk.js" data-widget-id="…" data-widget-type="group" defer&gt;&lt;/script&gt;'><?php echo esc_textarea( $chat ); ?></textarea>
					<small><?php esc_html_e( 'Paste the national web chat script. Keep the snippet saved even if chat is disabled.', 'dogtrainingelite' ); ?></small>
				</label>

				<label class="dte-toggle-row">
					<input type="checkbox" name="dte_national_lead_form_enabled" value="1" <?php checked( $form_enabled ); ?>>
					<span><?php esc_html_e( 'Enable lead form on national pages', 'dogtrainingelite' ); ?></span>
				</label>
				<label>
					<span><?php esc_html_e( 'Lead form snippet', 'dogtrainingelite' ); ?></span>
					<textarea name="dte_national_lead_form" class="dte-snippet" rows="6" placeholder='&lt;script async data-crm-form-widget src="https://www.cdnstyles.com/static/custom_form_widget/v1/custom_form.widget.js" data="…"&gt;&lt;/script&gt;'><?php echo esc_textarea( $form ); ?></textarea>
					<small><?php esc_html_e( 'Paste the national Vendasta lead form embed. It replaces assessment forms on national pages when enabled.', 'dogtrainingelite' ); ?></small>
				</label>
			</div>

			<footer style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px;">
				<button type="submit" class="dte-btn dte-btn-primary"><?php esc_html_e( 'Save settings', 'dogtrainingelite' ); ?></button>
			</footer>
		</form>
	</div>
	<?php
}

add_action( 'admin_menu', 'dte_settings_admin_menu', 60 );
add_action( 'admin_enqueue_scripts', 'dte_settings_admin_assets' );
