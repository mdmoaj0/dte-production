<?php
/**
 * A2P / SMS marketing compliance: Privacy Policy, SMS Terms, form opt-in.
 *
 * Implements JJS / Uma A2P brief (2 Dec 2026) for AscendPro registration.
 * Scope is intentional and global for Privacy + footer; form label rewrites
 * only replace known legacy SMS consent copy (do not invent new form fields).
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
 * Override sentence so general affiliate/ads sharing cannot swallow the mobile clause.
 *
 * @return string
 */
function dte_a2p_mobile_sharing_override() {
	return 'This mobile information and SMS opt-in restriction controls over any other sharing descriptions in this Policy, including language about affiliates, advertising, or marketing vendors.';
}

/**
 * Plain-text SMS opt-in label (forms / title attributes).
 *
 * @return string
 */
function dte_a2p_sms_consent_plain() {
	return 'I agree to receive SMS messages regarding my inquiry. Reply STOP to cancel, HELP for help. Msg & data rates may apply. See our Privacy Policy and SMS Terms.';
}

/**
 * Non-marketing consent plain text (Uma Dec 2 brief).
 *
 * @return string
 */
function dte_a2p_sms_consent_non_marketing_plain() {
	return 'By checking this box, I agree to receive non-marketing SMS messages from Dog Training Elite regarding my inquiries, appointments, services, and customer experience feedback. Message frequency varies. Message and data rates may apply. Reply STOP to opt out or HELP for assistance. Consent is not a condition of purchase. Please review our Privacy Policy and SMS Terms and Conditions.';
}

/**
 * Marketing consent plain text (Uma Dec 2 brief).
 *
 * @return string
 */
function dte_a2p_sms_consent_marketing_plain() {
	return 'By checking this box, I agree to receive promotional and marketing SMS messages from Dog Training Elite, including special offers, promotions, and service announcements. Message frequency varies. Message and data rates may apply. Reply STOP to opt out or HELP for assistance. Consent is not a condition of purchase. Please review our Privacy Policy and SMS Terms and Conditions.';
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
 * Location public base path for the current request (e.g. /chattanooga).
 *
 * @return string Empty for national.
 */
function dte_a2p_location_base() {
	$path = function_exists( 'dte_request_path' ) ? dte_request_path() : '/';
	if ( function_exists( 'dte_match_location_prefix' ) ) {
		$match = dte_match_location_prefix( $path );
		if ( $match && ! empty( $match['location']['path'] ) ) {
			$base = untrailingslashit( (string) $match['location']['path'] );
			if ( $base !== '' && $base !== '/' ) {
				return $base;
			}
		}
		if ( $match ) {
			$segments = array_values( array_filter( explode( '/', (string) $path ), 'strlen' ) );
			if ( ! empty( $segments[0] ) ) {
				return '/' . sanitize_title( $segments[0] );
			}
		}
	}

	return '';
}

/**
 * Absolute https URL for a location-relative path (A2P reviewers want full URLs).
 *
 * @param string $path Path beginning with /.
 * @return string
 */
function dte_a2p_absolute_url( $path ) {
	$path = '/' . ltrim( (string) $path, '/' );
	if ( function_exists( 'home_url' ) ) {
		return untrailingslashit( home_url( $path ) );
	}

	return 'https://www.dogtrainingelite.com' . $path;
}

/**
 * SMS Terms URL — dedicated page (Uma A2P audit Dec 15 2026).
 *
 * @return string
 */
function dte_a2p_sms_terms_url() {
	$base = dte_a2p_location_base();
	return ( $base !== '' ? $base : '' ) . '/sms-terms';
}

/**
 * Terms & Conditions URL — dedicated page (Uma A2P audit Dec 15 2026).
 *
 * @return string
 */
function dte_a2p_terms_url() {
	$base = dte_a2p_location_base();
	return ( $base !== '' ? $base : '' ) . '/terms';
}

/**
 * Current location row for A2P copy (name, phone, address).
 *
 * @return array<string, mixed>|null
 */
function dte_a2p_current_location() {
	if ( ! function_exists( 'dte_match_location_prefix' ) || ! function_exists( 'dte_request_path' ) ) {
		return null;
	}
	$match = dte_match_location_prefix( dte_request_path() );
	if ( ! $match || empty( $match['location'] ) || ! is_array( $match['location'] ) ) {
		return null;
	}

	return $match['location'];
}

/**
 * Display brand name for A2P legal copy.
 *
 * @param array<string, mixed>|null $location Location row.
 * @return string
 */
function dte_a2p_brand_name( $location = null ) {
	if ( ! is_array( $location ) ) {
		$location = dte_a2p_current_location();
	}
	if ( is_array( $location ) && ! empty( $location['name'] ) ) {
		return trim( (string) $location['name'] );
	}

	return 'Dog Training Elite';
}

/**
 * Public phone for A2P HELP / contact lines.
 *
 * @param array<string, mixed>|null $location Location row.
 * @return string
 */
function dte_a2p_brand_phone( $location = null ) {
	if ( ! is_array( $location ) ) {
		$location = dte_a2p_current_location();
	}
	if ( is_array( $location ) && ! empty( $location['phone'] ) ) {
		return trim( (string) $location['phone'] );
	}

	return '';
}

/**
 * Mailing / street line for Privacy contact (from Locations admin).
 *
 * @param array<string, mixed>|null $location Location row.
 * @return string
 */
function dte_a2p_brand_address( $location = null ) {
	if ( ! is_array( $location ) ) {
		$location = dte_a2p_current_location();
	}
	if ( ! is_array( $location ) ) {
		return '';
	}
	$address = trim( (string) ( isset( $location['address'] ) ? $location['address'] : '' ) );
	return preg_replace( '/\s+/', ' ', $address );
}

/**
 * Linked SMS opt-in label HTML for theme/Oak form checkboxes.
 *
 * @return string
 */
function dte_a2p_sms_consent_label_html() {
	$privacy = dte_a2p_privacy_url();
	$sms     = dte_a2p_sms_terms_url();

	return 'I agree to receive SMS messages regarding my inquiry. Reply STOP to cancel, HELP for help. Msg & data rates may apply. See our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a> and <a href="' . esc_url( $sms ) . '">SMS Terms</a>.';
}

/**
 * Linked non-marketing label (when dual Vendasta-style copy is already present).
 *
 * @return string
 */
function dte_a2p_sms_consent_non_marketing_label_html() {
	$privacy = dte_a2p_privacy_url();
	$sms     = dte_a2p_sms_terms_url();

	return 'By checking this box, I agree to receive non-marketing SMS messages from Dog Training Elite regarding my inquiries, appointments, services, and customer experience feedback. Message frequency varies. Message and data rates may apply. Reply STOP to opt out or HELP for assistance. Consent is not a condition of purchase. Please review our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a> and <a href="' . esc_url( $sms ) . '">SMS Terms and Conditions</a>.';
}

/**
 * Linked marketing label (when dual Vendasta-style copy is already present).
 *
 * @return string
 */
function dte_a2p_sms_consent_marketing_label_html() {
	$privacy = dte_a2p_privacy_url();
	$sms     = dte_a2p_sms_terms_url();

	return 'By checking this box, I agree to receive promotional and marketing SMS messages from Dog Training Elite, including special offers, promotions, and service announcements. Message frequency varies. Message and data rates may apply. Reply STOP to opt out or HELP for assistance. Consent is not a condition of purchase. Please review our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a> and <a href="' . esc_url( $sms ) . '">SMS Terms and Conditions</a>.';
}

/**
 * Replacement Text Messaging / SMS Terms body (Uma Dec 2 brief).
 *
 * @return string
 */
function dte_a2p_sms_terms_section_html() {
	$clause = esc_html( dte_a2p_mobile_sharing_clause() );

	$help_contact = ( dte_a2p_location_base() === '/green-bay' ) ? '/green-bay/contact' : '/contact';

	return '<h3 id="text-messaging-terms"> Text Messaging (SMS) </h3>'
		. ' <p> Dog Training Elite may send SMS messages to individuals who have explicitly opted in to receive text communications. These messages may include appointment confirmations and reminders, service updates, responses to inquiries, review requests, and, where separate marketing consent has been obtained, promotional communications. </p>'
		. ' <p> Consent to receive SMS messages is voluntary and is not a condition of purchase. Providing a mobile phone number alone does not constitute consent to receive SMS messages. </p>'
		. ' <p> Message frequency varies. Message and data rates may apply. </p>'
		. ' <p> You may opt out of receiving SMS messages at any time by replying <strong>STOP</strong>. For assistance, reply <strong>HELP</strong> or contact Dog Training Elite directly. </p>'
		. ' <p> <strong>' . $clause . '</strong> </p>'
		. ' <p> SMS opt-in data and consent will not be sold, shared, or transferred to third parties for their own purposes. </p>'
		. ' <h4> Program Description </h4>'
		. ' <p> If you opt in, Dog Training Elite may send SMS messages related to your inquiry or services, including appointment reminders, scheduling updates, training follow-ups, customer care messages, review requests, and related service communications. Where separate marketing consent has been obtained, messages may also include special offers and promotional announcements. </p>'
		. ' <h4> Message Frequency </h4>'
		. ' <p> Message frequency varies. You may receive recurring messages based on your inquiry, scheduled services, and account activity. The number of messages you receive will depend on your interactions with us. </p>'
		. ' <h4> Opt-Out Instructions </h4>'
		. ' <p> You can cancel the SMS service at any time. Just text <strong>STOP</strong> to the number from which you are receiving messages. After you send the SMS message <strong>STOP</strong> to us, we will send you an SMS message to confirm that you have been unsubscribed. After this, you will no longer receive SMS messages from us. If you want to join again, sign up as you did the first time and we will start sending SMS messages to you again. </p>'
		. ' <h4> Help Instructions </h4>'
		. ' <p> If you are experiencing issues with the messaging program, you can reply with the keyword <strong>HELP</strong> for more assistance, or contact us through our <a href="' . esc_url( home_url( $help_contact ) ) . '">Contact</a> page. </p>'
		. ' <h4> Message and Data Rates </h4>'
		. ' <p> Message and data rates may apply. Carriers are not liable for delayed or undelivered messages. </p>'
		. ' <p> Any such communications you receive from us will be administered in accordance with your preferences and this Policy. </p>'
		. ' <hr /> ';
}

/**
 * Legacy single-checkbox SMS consent strings still present in Oak HTML / field defaults.
 *
 * @return array<int, string>
 */
function dte_a2p_legacy_sms_consent_strings() {
	return array(
		'By checking this box, you give consent for Dog Training Elite to send SMS messages. Message rates may apply. You can reply STOP to any text messages to opt-out. ',
		'By checking this box, you give consent for Dog Training Elite to send SMS messages. Message rates may apply. You can reply STOP to any text messages to opt-out.',
		'By checking this box, you give consent for Dog Training Elite to send SMS messages. Message rates may apply. You can reply STOP to any text messages to opt-out',
	);
}

/**
 * Rewrite lead-form SMS opt-in labels to required A2P language.
 *
 * Does not add new checkbox fields (backend wiring varies). Replaces known
 * legacy copy only. Vendasta widgets are handled by a small DOM fixer script.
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

	// title="" attributes — keep plain text (HTML inside attributes breaks markup).
	$html = preg_replace(
		'#\btitle="By checking this box, you give consent for Dog Training Elite to send SMS messages\.[^"]*"#i',
		'title="' . esc_attr( $plain ) . '"',
		$html
	);
	$html = preg_replace(
		"#\btitle='By checking this box, you give consent for Dog Training Elite to send SMS messages\.[^']*'#i",
		"title='" . esc_attr( $plain ) . "'",
		$html
	);

	$parts = preg_split( '#(<[^>]*>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( is_array( $parts ) ) {
		$skip = false;
		foreach ( $parts as $i => $part ) {
			if ( $part !== '' && $part[0] === '<' ) {
				if ( preg_match( '#^<(script|style|noscript)\b#i', $part ) ) {
					$skip = true;
				} elseif ( preg_match( '#^</(script|style|noscript)>#i', $part ) ) {
					$skip = false;
				}
				continue;
			}
			// Never rewrite inside our A2P fixer script (or other script/style bodies).
			if ( $skip || $part === '' ) {
				continue;
			}
			foreach ( dte_a2p_legacy_sms_consent_strings() as $legacy ) {
				$part = str_replace( $legacy, $label_html, $part );
			}
			// Partial / truncated legacy labels.
			$part = preg_replace(
				'#By checking this box, you give consent for Dog Training Elite to send SMS messages\.[^\.<]{0,160}#i',
				$label_html,
				$part
			);
			$parts[ $i ] = $part;
		}
		$html = implode( '', $parts );
	}

	// Ensure theme opt-in checkboxes stay unchecked (A2P requirement).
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

	return is_string( $html ) ? $html : '';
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

	$path       = function_exists( 'dte_request_path' ) ? dte_request_path() : '';
	$is_privacy = ( $path === '/privacy-policy' );
	if ( ! $is_privacy && function_exists( 'dte_match_location_prefix' ) ) {
		$match      = dte_match_location_prefix( $path );
		$is_privacy = (bool) ( $match && ( $match['rest'] === 'privacy-policy' ) );
	}
	if ( ! $is_privacy && strpos( $html, 'class="privacy-policy"' ) === false ) {
		return $html;
	}

	$clause  = dte_a2p_mobile_sharing_clause();
	$section = dte_a2p_sms_terms_section_html();

	// Replace existing Text Messaging / SMS Terms block (any prior A2P version).
	$replaced = preg_replace(
		'#<h3(?:\s[^>]*)?>\s*Text Messaging(?:\s*\(SMS\)|\s*/\s*SMS Terms)?\s*</h3>.*?<hr\s*/?>#is',
		$section,
		$html,
		1,
		$count
	);
	if ( is_string( $replaced ) && $count > 0 ) {
		$html = $replaced;
	} elseif ( strpos( $html, 'id="text-messaging-terms"' ) === false ) {
		// Fallback: insert before California rights / end of main policy body.
		$anchor = '<h3> Your California Rights </h3>';
		$pos    = strpos( $html, $anchor );
		if ( $pos !== false ) {
			$html = substr( $html, 0, $pos ) . $section . substr( $html, $pos );
		}
	}

	$override = dte_a2p_mobile_sharing_override();
	$share_block = '<h3> How We Share Your Information </h3>'
		. ' <p> <strong>' . esc_html( $clause ) . '</strong> </p>'
		. ' <p> <strong>' . esc_html( $override ) . '</strong> </p>';

	// Normalize How We Share opener so clause + override sit first.
	if ( strpos( $html, $share_block ) === false ) {
		$html = preg_replace(
			'#<h3>\s*How We Share Your Information\s*</h3>(?:\s*<p>\s*<strong>' . preg_quote( $clause, '#' ) . '</strong>\s*</p>)?(?:\s*<p>\s*<strong>' . preg_quote( $override, '#' ) . '</strong>\s*</p>)?#i',
			$share_block,
			$html,
			1,
			$share_count
		);
		if ( ! is_string( $html ) || ! $share_count ) {
			$share_anchor = '<h3> How We Share Your Information </h3>';
			$pos          = strpos( $html, $share_anchor );
			if ( $pos !== false ) {
				$insert_at = $pos + strlen( $share_anchor );
				$html      = substr( $html, 0, $insert_at )
					. ' <p> <strong>' . esc_html( $clause ) . '</strong> </p>'
					. ' <p> <strong>' . esc_html( $override ) . '</strong> </p>'
					. substr( $html, $insert_at );
			}
		}
	}

	// Issue 2 — blank "available at: /" template leftover.
	$loc_base = dte_a2p_location_base();
	$site_url = dte_a2p_absolute_url( $loc_base !== '' ? $loc_base : '/' );
	$html     = preg_replace(
		'#available at:\s*(?:<a\b[^>]*>\s*/\s*</a>|/)#i',
		'available at: <a href="' . esc_url( $loc_base !== '' ? $loc_base : '/' ) . '">' . esc_html( $site_url ) . '</a>',
		$html,
		1
	);
	$html = is_string( $html ) ? $html : '';

	// Issue 8 — Last Revised date under the policy heading.
	if ( false === stripos( $html, 'Last Revised:' ) && false === stripos( $html, 'Last Revised</' ) ) {
		$revised = ' <p><strong>Last Revised:</strong> December 15, 2026</p> ';
		$html    = preg_replace(
			'#(Website Privacy Policy\s*</h2>\s*<hr[^>]*>\s*</div>)#i',
			'$1' . $revised,
			$html,
			1
		);
		$html = is_string( $html ) ? $html : '';
	}

	// Issue 3 — How to Contact Us must list reachable details (re-apply late; street strip can clear an earlier pass).
	$location = dte_a2p_current_location();
	$brand    = dte_a2p_brand_name( $location );
	$phone    = dte_a2p_brand_phone( $location );
	$address  = dte_a2p_brand_address( $location );
	$contact  = ( $loc_base !== '' ? $loc_base : '' ) . '/contact';
	$contact_p = '<p> We value your opinions and welcome your feedback. To contact us about this Policy or your Personal Information, '
		. ( $phone !== ''
			? 'call ' . esc_html( $brand ) . ' at <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>, or use our <a href="' . esc_url( $contact ) . '">Contact page</a>.'
			: 'use our <a href="' . esc_url( $contact ) . '">Contact page</a>.' )
		. ( $address !== '' ? ' Mailing address: <span class="dte-a2p-mailing-address">' . esc_html( $address ) . '</span>.' : '' )
		. ' </p>';
	$html = preg_replace(
		'#(<h3>\s*How to Contact Us\s*</h3>\s*)<p>\s*We value your opinions and welcome your feedback\.\s*To contact us about this Policy or your Personal Information,[\s\S]*?</p>#i',
		'$1' . $contact_p,
		$html,
		1
	);

	return is_string( $html ) ? $html : '';
}

/**
 * Add SMS Terms + Terms & Conditions footer links beside Privacy Policy.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_apply_footer_sms_link( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$sms   = dte_a2p_sms_terms_url();
	$terms = dte_a2p_terms_url();
	$sms_link   = ' | <a class="dte-a2p-sms-terms-link" href="' . esc_url( $sms ) . '">SMS Terms</a>';
	$terms_link = ' | <a class="dte-a2p-terms-link" href="' . esc_url( $terms ) . '">Terms &amp; Conditions</a>';

	// Refresh href on existing SMS Terms links (anchor → dedicated page).
	$html = preg_replace(
		'#(<a\b[^>]*class=(["\'])[^"\']*dte-a2p-sms-terms-link[^"\']*\2[^>]*\bhref=(["\']))[^"\']*(\3)#i',
		'$1' . esc_url( $sms ) . '$4',
		$html
	);
	$html = is_string( $html ) ? $html : '';

	if ( strpos( $html, 'dte-a2p-sms-terms-link' ) === false ) {
		$updated = preg_replace_callback(
			'#(<a\b[^>]*href=(["\'])([^"\']*privacy-policy[^"\']*)\2[^>]*>\s*Privacy Policy\s*</a>)(\s*)(?!<a\b[^>]*class=(["\'])[^"\']*dte-a2p-sms-terms-link)#i',
			static function ( $m ) use ( $sms_link ) {
				return $m[1] . $sms_link . ( isset( $m[4] ) ? $m[4] : '' );
			},
			$html,
			-1,
			$count
		);
		if ( is_string( $updated ) && $count > 0 ) {
			$html = $updated;
		} else {
			$needle = '>Privacy Policy</a>';
			$pos    = stripos( $html, $needle );
			if ( false !== $pos ) {
				$start = max( 0, $pos - 180 );
				$chunk = substr( $html, $start, ( $pos - $start ) + strlen( $needle ) );
				if ( stripos( $chunk, 'privacy-policy' ) !== false ) {
					$at   = $pos + strlen( $needle );
					$html = substr( $html, 0, $at ) . $sms_link . substr( $html, $at );
				}
			}
		}
	}

	// Terms & Conditions after SMS Terms (Issue 6).
	if ( strpos( $html, 'dte-a2p-terms-link' ) === false ) {
		$updated = preg_replace(
			'#(<a\b[^>]*class=(["\'])[^"\']*dte-a2p-sms-terms-link[^"\']*\2[^>]*>\s*SMS Terms\s*</a>)#i',
			'$1' . $terms_link,
			$html,
			-1,
			$count
		);
		if ( is_string( $updated ) && $count > 0 ) {
			$html = $updated;
		}
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Client-side fixer for Vendasta/CRM widgets that inject legacy SMS consent after paint.
 * Text-only replace of known legacy strings; does not change field names or add checkboxes.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_inject_form_consent_script( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( strpos( $html, 'id="dte-a2p-form-consent-fix"' ) !== false ) {
		return $html;
	}

	$privacy = dte_a2p_privacy_url();
	$sms     = dte_a2p_sms_terms_url();
	$plain   = dte_a2p_sms_consent_plain();
	// Prefer linked HTML when replacing inside a label element.
	$label   = dte_a2p_sms_consent_label_html();

	$payload = wp_json_encode(
		array(
			'plain'   => $plain,
			'html'    => $label,
			'privacy' => $privacy,
			'sms'     => $sms,
			'terms'   => dte_a2p_terms_url(),
			'legacy'  => dte_a2p_legacy_sms_consent_strings(),
			'purchase'=> 'Consent is not a condition of purchase.',
		)
	);
	if ( ! is_string( $payload ) || $payload === '' ) {
		return $html;
	}

	$script = '<script id="dte-a2p-form-consent-fix" nitro-exclude>(function(){'
		. 'var CFG=' . $payload . ',timer=null;'
		. 'function norm(s){return String(s||"").replace(/\\s+/g," ").trim();}'
		. 'function isLegacy(s){s=norm(s);if(!s)return false;return /give consent for Dog Training Elite to send SMS messages/i.test(s);}'
		. 'function ensureFooter(){'
		. 'var existing=document.querySelector("a.dte-a2p-sms-terms-link");'
		. 'if(existing){'
		. 'existing.href=CFG.sms;'
		. 'var prev=existing.previousSibling;'
		. 'if(!prev||prev.nodeType!==3||!/\\|/.test(prev.nodeValue||"")){existing.insertAdjacentText("beforebegin"," | ");}'
		. '}else{'
		. 'var links=document.querySelectorAll(\'a[href*="privacy-policy"]\');'
		. 'for(var i=0;i<links.length;i++){'
		. 'var a=links[i]; if(norm(a.textContent)!=="Privacy Policy")continue;'
		. 'var sms=document.createElement("a"); sms.className="dte-a2p-sms-terms-link"; sms.href=CFG.sms; sms.textContent="SMS Terms";'
		. 'if(a.parentNode){a.insertAdjacentElement("afterend",sms); a.insertAdjacentText("afterend"," | ");}'
		. 'break;}}'
		. 'existing=document.querySelector("a.dte-a2p-sms-terms-link");}'
		. 'if(existing&&!document.querySelector("a.dte-a2p-terms-link")){'
		. 'var t=document.createElement("a"); t.className="dte-a2p-terms-link"; t.href=CFG.terms; t.textContent="Terms & Conditions";'
		. 'existing.insertAdjacentElement("afterend",t); existing.insertAdjacentText("afterend"," | ");'
		. '}'
		. 'var smsAnchors=document.querySelectorAll(\'a[href*="#text-messaging-terms"],a[href*="sms-terms"]\');'
		. 'for(var s=0;s<smsAnchors.length;s++){if(/text messaging terms|sms terms/i.test(norm(smsAnchors[s].textContent))){smsAnchors[s].href=CFG.sms;}}'
		. '}'
		. 'function ensurePurchaseClause(root){'
		. 'if(!root||!root.querySelectorAll)return;'
		. 'var nodes=root.querySelectorAll("label,span,div,p,small");'
		. 'for(var i=0;i<nodes.length;i++){'
		. 'var el=nodes[i],t=norm(el.textContent);'
		. 'if(t.length<40||t.length>600)continue;'
		. 'if(!/(appointment reminders|service updates|quotes|non-marketing|transactional)/i.test(t))continue;'
		. 'if(/promotional|marketing SMS|special offers/i.test(t)&&!/appointment reminders/i.test(t))continue;'
		. 'if(/consent is not a condition of purchase/i.test(t))continue;'
		. 'if(!/by checking this box/i.test(t))continue;'
		. 'el.appendChild(document.createTextNode(" "+CFG.purchase));'
		. '}}'
		. 'function makePhoneOptional(root){'
		. 'if(!root||!root.querySelectorAll)return;'
		. 'var inputs=root.querySelectorAll("input");'
		. 'for(var i=0;i<inputs.length;i++){'
		. 'var inp=inputs[i],nm=(inp.getAttribute("name")||"")+" "+(inp.id||"")+" "+(inp.getAttribute("autocomplete")||"");'
		. 'if(!/phone|tel/i.test(nm)&&String(inp.type||"").toLowerCase()!=="tel")continue;'
		. 'inp.required=false; inp.removeAttribute("required"); inp.removeAttribute("aria-required");'
		. 'var lab=inp.id&&root.querySelector?root.querySelector(\'label[for="\'+inp.id+\'"]\'):null;'
		. 'if(!lab&&inp.closest)lab=inp.closest("label");'
		. 'if(lab){lab.innerHTML=String(lab.innerHTML||"").replace(/Phone\\s*\\*/gi,"Phone");}'
		. '}'
		. 'var labels=root.querySelectorAll("label");'
		. 'for(var j=0;j<labels.length;j++){if(/^Phone\\s*\\*$/i.test(norm(labels[j].textContent))){labels[j].textContent="Phone";}}'
		. '}'
		. 'function replaceTextNodes(node){'
		. 'if(!node)return false; var changed=false;'
		. 'for(var i=0;i<node.childNodes.length;i++){'
		. 'var c=node.childNodes[i];'
		// Vendasta sometimes inserts odd whitespace (e.g. "to  send"); replace the whole text node.
		. 'if(c.nodeType===3){if(isLegacy(c.nodeValue)){c.nodeValue=" "+CFG.plain; changed=true;}}'
		. 'else if(c.nodeType===1){changed=replaceTextNodes(c)||changed;}'
		. '}'
		. 'return changed;}'
		. 'function rewriteConsentEl(node){'
		. 'if(!node||node.nodeType!==1)return;'
		. 'if(node.closest&&node.closest("script,style,noscript"))return;'
		. 'var t=norm(node.textContent);'
		. 'if(!isLegacy(t)||t.length>420)return;'
		. 'if(replaceTextNodes(node))return;'
		. 'if(node.matches&&node.matches("label")){'
		. 'var keep=[];'
		. 'for(var i=0;i<node.childNodes.length;i++){var c=node.childNodes[i]; if(c.nodeType===1&&/^(INPUT|SPAN|SVG|I|IMG)$/i.test(c.tagName)){keep.push(c.cloneNode(true));}}'
		. 'node.innerHTML="";'
		. 'for(var k=0;k<keep.length;k++){node.appendChild(keep[k]);}'
		. 'var tip=document.createElement("span"); tip.innerHTML=" "+CFG.html; node.appendChild(tip);'
		. '}}'
		. 'var seenShadow=typeof WeakSet!=="undefined"?new WeakSet():null;'
		. 'function observeShadow(root){'
		. 'if(!root||!window.MutationObserver)return;'
		. 'if(seenShadow){if(seenShadow.has(root))return;seenShadow.add(root);}'
		. 'try{var smo=new MutationObserver(schedule);smo.observe(root,{childList:true,subtree:true,characterData:true});}catch(e){}'
		. '}'
		. 'function walk(root, depth){'
		. 'if(!root||depth>10)return;'
		. 'observeShadow(root);'
		// Prefer labels; also scan common wrappers for title/aria leftovers.
		. 'var nodes=[]; try{ if(root.querySelectorAll) nodes=root.querySelectorAll("label,span,div,p,small,[title],[aria-label]"); }catch(e){}'
		. 'for(var i=0;i<nodes.length;i++){'
		. 'var el=nodes[i];'
		. 'try{'
		. 'var title=el.getAttribute&&el.getAttribute("title"); if(title&&isLegacy(title)){el.setAttribute("title",CFG.plain);}'
		. 'var aria=el.getAttribute&&el.getAttribute("aria-label"); if(aria&&isLegacy(aria)){el.setAttribute("aria-label",CFG.plain);}'
		. 'rewriteConsentEl(el);'
		. '}catch(e){}'
		. '}'
		// Vendasta CRM forms mount inside open shadow roots; light-DOM query alone misses them.
		. 'var all=[]; try{ if(root.querySelectorAll) all=root.querySelectorAll("*"); }catch(e){}'
		. 'for(var j=0;j<all.length;j++){ if(all[j].shadowRoot){ observeShadow(all[j].shadowRoot); walk(all[j].shadowRoot, depth+1); } }'
		. 'try{'
		. 'var boxes=[]; try{ boxes=root.querySelectorAll(\'input[type="checkbox"][name*="text_opt"],input[type="checkbox"][name*="sms"],input[type="checkbox"][name*="opt_in"]\'); }catch(e){}'
		. 'for(var b=0;b<boxes.length;b++){if(boxes[b].checked){boxes[b].checked=false;boxes[b].removeAttribute("checked");}}'
		. '}catch(e){}'
		. 'try{ensurePurchaseClause(root);makePhoneOptional(root);}catch(e){}'
		. '}'
		. 'function run(){try{ensureFooter();walk(document,0);}catch(e){}}'
		. 'function schedule(){if(timer)return;timer=setTimeout(function(){timer=null;run();},200);}'
		. 'run();'
		. 'document.addEventListener("DOMContentLoaded",run);'
		. 'setTimeout(run,800);setTimeout(run,2000);setTimeout(run,5000);setTimeout(run,9000);setTimeout(run,15000);'
		// Keep polling briefly; shadow mounts often miss the body MutationObserver.
		. 'var ticks=0; var iv=setInterval(function(){run(); ticks++; if(ticks>=40)clearInterval(iv);},1000);'
		. 'if(window.MutationObserver){'
		. 'var mo=new MutationObserver(schedule);'
		. 'var start=function(){if(document.body){mo.observe(document.body,{childList:true,subtree:true});}};'
		. 'if(document.body)start();else document.addEventListener("DOMContentLoaded",start);'
		. '}'
		. '})();</script>';

	if ( stripos( $html, '</body>' ) !== false ) {
		$updated = preg_replace( '#</body>#i', $script . '</body>', $html, 1 );
		return is_string( $updated ) ? $updated : $html . $script;
	}

	return $html . $script;
}

/**
 * Whether this location rest path is an A2P legal document we synthesize.
 *
 * @param string $rest Path rest under the studio.
 * @return string Empty, or 'terms' / 'sms-terms'.
 */
function dte_a2p_legal_rest_kind( $rest ) {
	$rest = strtolower( trim( (string) $rest, '/' ) );
	if ( in_array( $rest, array( 'terms', 'terms-and-conditions', 'tos', 'terms-of-service' ), true ) ) {
		return 'terms';
	}
	if ( in_array( $rest, array( 'sms-terms', 'sms-policy', 'text-terms', 'text-messaging-terms' ), true ) ) {
		return 'sms-terms';
	}

	return '';
}

/**
 * Body HTML for Terms & Conditions (includes SMS section from audit).
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_a2p_terms_body_html( $location ) {
	$brand   = dte_a2p_brand_name( $location );
	$phone   = dte_a2p_brand_phone( $location );
	$privacy = dte_a2p_privacy_url();
	$help    = $phone !== '' ? ' or call ' . esc_html( $phone ) : '';

	return '<hr class="my-8" />'
		. '<p> These Terms &amp; Conditions govern your use of the ' . esc_html( $brand ) . ' website and related online services. By using this website, you agree to these terms. </p>'
		. '<h3> Website Use </h3>'
		. '<p> Content on this site is provided for general information about dog training services offered by ' . esc_html( $brand ) . '. You may not misuse the site, attempt unauthorized access, or use our content for unlawful purposes. </p>'
		. '<h3> Services </h3>'
		. '<p> Training packages, schedules, and availability are described on the site for convenience and may change. A free assessment or consultation does not create a service contract until confirmed by ' . esc_html( $brand ) . '. </p>'
		. '<h3 id="text-messaging-program"> Text Messaging (SMS) Program </h3>'
		. '<p> By checking an SMS consent box on our website, you agree to receive text messages from ' . esc_html( $brand ) . ' at the number you provide. Transactional messages may include appointment reminders, quotes and service updates. Promotional messages are sent only if you check the separate marketing box. </p>'
		. '<p> Consent is not a condition of purchase. Message frequency varies. Message and data rates may apply. </p>'
		. '<p> Reply <strong>STOP</strong> at any time to opt out. Reply <strong>HELP</strong> for help' . $help . '. </p>'
		. '<p> Carriers are not liable for delayed or undelivered messages. </p>'
		. '<p> Your mobile information and SMS opt-in data will not be shared with third parties or affiliates for marketing or promotional purposes. See our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a>. </p>'
		. '<h3> Limitation of Liability </h3>'
		. '<p> To the fullest extent permitted by law, ' . esc_html( $brand ) . ' is not liable for indirect or consequential damages arising from use of this website. </p>'
		. '<h3> Changes </h3>'
		. '<p> We may update these Terms &amp; Conditions from time to time. The revised terms will be posted on this page. </p>';
}

/**
 * Body HTML for standalone SMS Terms page.
 *
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_a2p_sms_terms_body_html( $location ) {
	$brand   = dte_a2p_brand_name( $location );
	$phone   = dte_a2p_brand_phone( $location );
	$privacy = dte_a2p_privacy_url();
	$terms   = dte_a2p_terms_url();
	$help    = $phone !== '' ? ' or call us at ' . esc_html( $phone ) : '';

	return '<hr class="my-8" />'
		. '<p> ' . esc_html( $brand ) . ' offers a text messaging program to people who opt in through the forms on our website. Messages may include appointment confirmations and reminders, scheduling updates, quotes, training follow ups, customer care messages and review requests. If you also opt in to marketing messages, you may receive special offers and promotional announcements. </p>'
		. '<p> Consent to receive text messages is not a condition of purchase. Providing your phone number alone does not opt you in. </p>'
		. '<p> Message frequency varies based on your inquiry and scheduled services. Message and data rates may apply. </p>'
		. '<p> To stop receiving messages, reply <strong>STOP</strong> to any message. You will receive one confirmation message and no further messages after that. To rejoin, opt in again through our website. </p>'
		. '<p> For help, reply <strong>HELP</strong>' . $help . '. </p>'
		. '<p> Carriers are not liable for delayed or undelivered messages. </p>'
		. '<p> No mobile information will be shared with third parties or affiliates for marketing or promotional purposes. Text messaging originator opt-in data and consent will not be shared with any third parties. </p>'
		. '<p> See our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a> and our <a href="' . esc_url( $terms ) . '">Terms &amp; Conditions</a> for more information. </p>';
}

/**
 * Build a legal page from the location Privacy Policy shell.
 *
 * @param array{location:array<string,mixed>,rest:string} $match Location match.
 * @return string HTML or empty.
 */
function dte_a2p_legal_document_html( $match ) {
	if ( ! is_array( $match ) || empty( $match['location'] ) || ! is_array( $match['location'] ) ) {
		return '';
	}
	$kind = dte_a2p_legal_rest_kind( isset( $match['rest'] ) ? $match['rest'] : '' );
	if ( $kind === '' ) {
		return '';
	}

	$location = $match['location'];
	$base     = '';
	if ( function_exists( 'dte_location_public_slug' ) ) {
		$slug = dte_location_public_slug( $location );
		if ( $slug !== '' ) {
			$base = '/' . $slug;
		}
	}
	if ( $base === '' && ! empty( $location['path'] ) ) {
		$base = untrailingslashit( (string) $location['path'] );
	}
	if ( $base === '' || $base === '/' ) {
		return '';
	}

	$privacy_path = $base . '/privacy-policy';
	$shell        = '';
	if ( function_exists( 'dte_location_page_html' ) ) {
		$shell = (string) dte_location_page_html( $privacy_path );
	}
	if ( $shell === '' && function_exists( 'dte_mirror_fetch_html' ) && function_exists( 'dte_page_object_key' ) ) {
		$fetched = dte_mirror_fetch_html( dte_page_object_key( $privacy_path ) );
		if ( is_string( $fetched ) ) {
			$shell = $fetched;
		}
	}
	if ( $shell === '' && function_exists( 'dte_restore_location_html' ) ) {
		$shell = (string) dte_restore_location_html( $privacy_path );
	}
	if ( $shell === '' ) {
		return '';
	}

	$title = ( $kind === 'sms-terms' ) ? 'Text Messaging (SMS) Terms' : 'Terms & Conditions';
	$body  = ( $kind === 'sms-terms' ) ? dte_a2p_sms_terms_body_html( $location ) : dte_a2p_terms_body_html( $location );
	$brand = dte_a2p_brand_name( $location );

	$shell = preg_replace( '#<title>[^<]*</title>#i', '<title>' . esc_html( $title . ' | ' . $brand ) . '</title>', $shell, 1 );
	$shell = is_string( $shell ) ? $shell : '';
	$shell = preg_replace( '#(<h1\b[^>]*>)(.*?)(</h1>)#is', '$1 ' . esc_html( $title ) . ' $3', $shell, 1 );
	$shell = is_string( $shell ) ? $shell : '';

	// Swap the privacy article (through end of How to Contact Us section) for legal body.
	$replaced = preg_replace(
		'#<h2[^>]*>\s*Website Privacy Policy\s*</h2>[\s\S]*?please contact us\.\s*</p>\s*</div>\s*</section>#i',
		$body . ' </div> </section>',
		$shell,
		1,
		$count
	);
	if ( ! is_string( $replaced ) || ! $count ) {
		$replaced = preg_replace(
			'#<h2[^>]*>\s*Website Privacy Policy\s*</h2>[\s\S]*?</section>#i',
			$body . ' </section>',
			$shell,
			1,
			$count
		);
	}
	if ( is_string( $replaced ) && $count > 0 ) {
		$shell = $replaced;
	} else {
		return '';
	}

	// Drop leftover privacy-only package clutter when possible is fine to leave; reviewers care about legal body.
	return $shell;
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
	$html = dte_a2p_apply_footer_sms_link( $html );
	// Point form / footer Text Messaging Terms anchors at the dedicated SMS Terms page.
	$sms = dte_a2p_sms_terms_url();
	$html = preg_replace(
		'~href=(["\'])([^"\']*privacy-policy#text-messaging-terms)\1~i',
		'href=$1' . esc_url( $sms ) . '$1',
		$html
	);
	$html = is_string( $html ) ? $html : '';
	// Inject fixer last so consent rewrites cannot corrupt its CFG/legacy strings.
	$html = dte_a2p_inject_form_consent_script( $html );
	return $html;
}
