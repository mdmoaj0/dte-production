<?php
/**
 * A2P / SMS marketing compliance: Privacy Policy clause, SMS Terms, form opt-in.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exact Privacy Policy clause required for A2P registration.
 *
 * @return string
 */
function dte_a2p_mobile_sharing_clause() {
	return 'No mobile information will be shared with third parties/affiliates for marketing/promotional purposes. All the above categories exclude text messaging originator opt-in data and consent; this information will not be shared with any third parties.';
}

/**
 * Plain-text SMS opt-in label required under phone fields.
 *
 * @return string
 */
function dte_a2p_sms_consent_plain() {
	return 'I agree to receive SMS messages regarding my inquiry. Reply STOP to cancel, HELP for help. Msg & data rates may apply. See our Privacy Policy and SMS Terms.';
}

/**
 * Privacy Policy URL for the current request (location-aware).
 *
 * @return string
 */
function dte_a2p_privacy_url() {
	$path = function_exists( 'dte_request_path' ) ? dte_request_path() : '/';
	if ( function_exists( 'dte_match_location_prefix' ) ) {
		$match = dte_match_location_prefix( $path );
		if ( $match && ! empty( $match['location']['path'] ) ) {
			$base = untrailingslashit( (string) $match['location']['path'] );
			if ( $base !== '' && $base !== '/' ) {
				return $base . '/privacy-policy';
			}
		}
		if ( $match ) {
			$segments = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
			if ( ! empty( $segments[0] ) ) {
				return '/' . sanitize_title( $segments[0] ) . '/privacy-policy';
			}
		}
	}

	return '/privacy-policy';
}

/**
 * Linked SMS opt-in label HTML for form checkboxes.
 *
 * @return string
 */
function dte_a2p_sms_consent_label_html() {
	$privacy = dte_a2p_privacy_url();
	$sms     = $privacy . '#text-messaging-terms';

	return 'I agree to receive SMS messages regarding my inquiry. Reply STOP to cancel, HELP for help. Msg & data rates may apply. See our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a> and <a href="' . esc_url( $sms ) . '">SMS Terms</a>.';
}

/**
 * Replacement SMS Terms body (inside the Text Messaging heading block).
 *
 * @return string
 */
function dte_a2p_sms_terms_section_html() {
	$clause = esc_html( dte_a2p_mobile_sharing_clause() );

	return '<h3 id="text-messaging-terms"> Text Messaging / SMS Terms </h3>'
		. ' <p> You may have the opportunity to receive SMS or &quot;text&quot; messages, pre-recorded voice messages or auto-dialed phone calls from the Company, its affiliates and related entities as well as third parties. Such messaging may be used to authenticate your identity or mobile device, as well as provide you informational updates about services or products you may have requested. In providing your mobile device number or cell phone number to the Company, you knowingly consent to such communications from the Company or for the Company to use your cell phone number or mobile device number in accordance with the Company&rsquo;s Terms of Use. In providing your number, you represent that you have the authority to agree to receive text messages at the telephone number that you provide to the Company, or from which you sent the text message request to us. You further acknowledge that no purchase is required to opt into this service, and you may opt out at any time by following the instructions provided in our communications to you. </p>'
		. ' <p> <strong>' . $clause . '</strong> </p>'
		. ' <h4> Program Description </h4>'
		. ' <p> If you opt in, Dog Training Elite may send SMS messages related to your inquiry or services, including appointment reminders, scheduling updates, training follow-ups, customer care messages, and related service communications. </p>'
		. ' <h4> Message Frequency </h4>'
		. ' <p> Message frequency varies. You may receive recurring messages based on your inquiry, scheduled services, and account activity. The number of messages you receive will depend on your interactions with us. </p>'
		. ' <h4> Opt-Out Instructions </h4>'
		. ' <p> You can cancel the SMS service at any time. Just text <strong>STOP</strong> to the number from which you are receiving messages. After you send the SMS message <strong>STOP</strong> to us, we will send you an SMS message to confirm that you have been unsubscribed. After this, you will no longer receive SMS messages from us. If you want to join again, sign up as you did the first time and we will start sending SMS messages to you again. </p>'
		. ' <h4> Help Instructions </h4>'
		. ' <p> If you are experiencing issues with the messaging program, you can reply with the keyword <strong>HELP</strong> for more assistance, or contact us through our <a href="' . esc_url( home_url( '/contact' ) ) . '">Contact</a> page. </p>'
		. ' <h4> Message and Data Rates </h4>'
		. ' <p> Message and data rates may apply. Carriers are not liable for delayed or undelivered messages. </p>'
		. ' <p> Any such communications you receive from us will be administered in accordance with your preferences and this Policy. </p>'
		. ' <hr /> ';
}

/**
 * Old SMS consent strings that appear in templates and mirrored HTML.
 *
 * @return array<int, string>
 */
function dte_a2p_legacy_sms_consent_strings() {
	return array(
		'By checking this box, you give consent for Dog Training Elite to send SMS messages. Message rates may apply. You can reply STOP to any text messages to opt-out. ',
		'By checking this box, you give consent for Dog Training Elite to send SMS messages. Message rates may apply. You can reply STOP to any text messages to opt-out.',
	);
}

/**
 * Rewrite lead-form SMS opt-in labels to the required A2P language.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_apply_sms_consent( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$label_html = dte_a2p_sms_consent_label_html();
	$plain      = dte_a2p_sms_consent_plain();

	// The same sentence is stored in title="" (often with a newline before the
	// closing quote). Rewrite those to plain text before any HTML is inserted.
	// Linked markup inside the attribute closes the quote early and leaks the
	// rest of the checkbox tag onto the page.
	$html = preg_replace(
		'#\btitle="By checking this box, you give consent for Dog Training Elite to send SMS messages\.[^"]*"#i',
		'title="' . esc_attr( $plain ) . '"',
		$html
	);

	$parts = preg_split( '#(<[^>]*>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( is_array( $parts ) ) {
		foreach ( $parts as $i => $part ) {
			if ( $part === '' || $part[0] === '<' ) {
				continue;
			}
			foreach ( dte_a2p_legacy_sms_consent_strings() as $legacy ) {
				$part = str_replace( $legacy, $label_html, $part );
			}
			$parts[ $i ] = $part;
		}
		$html = implode( '', $parts );
	}

	// Ensure opt-in checkboxes stay unchecked (A2P requirement).
	$html = preg_replace_callback(
		'#<input([^>]*\bname="text_opt_in(?:\[\])?"[^>]*)>#i',
		static function ( $m ) {
			$tag = $m[0];
			if ( preg_match( '#\schecked(=|\s|>|/|$)#i', $tag ) ) {
				$tag = preg_replace( '#\schecked(=("[^"]*"|\'[^\']*\'|[^\s>]+))?#i', '', $tag );
			}
			return $tag;
		},
		$html
	);

	return $html;
}

/**
 * Ensure Privacy Policy pages carry the A2P mobile clause and SMS Terms section.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_apply_privacy_policy( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$path = function_exists( 'dte_request_path' ) ? dte_request_path() : '';
	$is_privacy = ( $path === '/privacy-policy' );
	if ( ! $is_privacy && function_exists( 'dte_match_location_prefix' ) ) {
		$match = dte_match_location_prefix( $path );
		$is_privacy = (bool) ( $match && ( $match['rest'] === 'privacy-policy' ) );
	}
	if ( ! $is_privacy && strpos( $html, 'class="privacy-policy"' ) === false ) {
		return $html;
	}

	$clause = dte_a2p_mobile_sharing_clause();
	$section = dte_a2p_sms_terms_section_html();

	// Replace the existing Text Messaging block (with or without prior A2P edits).
	$replaced = preg_replace(
		'#<h3(?:\s[^>]*)?>\s*Text Messaging(?:\s*/\s*SMS Terms)?\s*</h3>.*?<hr\s*/?>#is',
		$section,
		$html,
		1,
		$count
	);
	if ( is_string( $replaced ) && $count > 0 ) {
		$html = $replaced;
	}

	$share_with_clause = '<h3> How We Share Your Information </h3> <p> <strong>' . esc_html( $clause ) . '</strong> </p>';
	if ( strpos( $html, $share_with_clause ) === false ) {
		$share_anchor = '<h3> How We Share Your Information </h3>';
		$pos          = strpos( $html, $share_anchor );
		if ( $pos !== false ) {
			$insert_at = $pos + strlen( $share_anchor );
			$html      = substr( $html, 0, $insert_at )
				. ' <p> <strong>' . esc_html( $clause ) . '</strong> </p>'
				. substr( $html, $insert_at );
		}
	}

	return $html;
}

/**
 * Apply all A2P compliance rewrites for the public HTML pipeline.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_apply( $html ) {
	$html = dte_a2p_apply_sms_consent( $html );
	$html = dte_a2p_apply_privacy_policy( $html );
	return $html;
}
