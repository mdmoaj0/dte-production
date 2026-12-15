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
 * SMS Terms URL (Privacy Policy anchor; location-aware).
 *
 * @return string
 */
function dte_a2p_sms_terms_url() {
	return dte_a2p_privacy_url() . '#text-messaging-terms';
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
		. ' <p> If you are experiencing issues with the messaging program, you can reply with the keyword <strong>HELP</strong> for more assistance, or contact us through our <a href="' . esc_url( home_url( '/contact' ) ) . '">Contact</a> page. </p>'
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

	return is_string( $html ) ? $html : '';
}

/**
 * Add an SMS Terms footer link beside Privacy Policy (sitewide).
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_apply_footer_sms_link( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	// Normalize separator when the SMS Terms link already exists (Privacy Policy | SMS Terms).
	if ( strpos( $html, 'dte-a2p-sms-terms-link' ) !== false ) {
		$normalized = preg_replace(
			'#(</a>)(\s*\|?\s*)(<a\b[^>]*class=(["\'])[^"\']*dte-a2p-sms-terms-link[^"\']*\4[^>]*>\s*SMS Terms\s*</a>)#i',
			'$1 | $3',
			$html,
			1
		);
		return is_string( $normalized ) ? $normalized : $html;
	}

	$sms  = dte_a2p_sms_terms_url();
	$link = ' | <a class="dte-a2p-sms-terms-link" href="' . esc_url( $sms ) . '">SMS Terms</a>';

	// Insert after every Privacy Policy anchor that points at privacy-policy
	// (national + location footers). Skip when the next sibling is already SMS Terms.
	$updated = preg_replace_callback(
		'#(<a\b[^>]*href=(["\'])([^"\']*privacy-policy[^"\']*)\2[^>]*>\s*Privacy Policy\s*</a>)(\s*)(?!<a\b[^>]*class=(["\'])[^"\']*dte-a2p-sms-terms-link)#i',
		static function ( $m ) use ( $link ) {
			return $m[1] . $link . ( isset( $m[4] ) ? $m[4] : '' );
		},
		$html,
		-1,
		$count
	);

	if ( is_string( $updated ) && $count > 0 ) {
		return $updated;
	}

	// Fallback: first plain ">Privacy Policy</a>" near a privacy-policy href.
	$needle = '>Privacy Policy</a>';
	$offset = 0;
	$len    = strlen( $html );
	while ( $offset < $len ) {
		$pos = stripos( $html, $needle, $offset );
		if ( $pos === false ) {
			break;
		}
		$start = max( 0, $pos - 180 );
		$chunk = substr( $html, $start, ( $pos - $start ) + strlen( $needle ) );
		if ( stripos( $chunk, 'privacy-policy' ) !== false ) {
			$at = $pos + strlen( $needle );
			return substr( $html, 0, $at ) . $link . substr( $html, $at );
		}
		$offset = $pos + strlen( $needle );
	}

	return $html;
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
			'legacy'  => dte_a2p_legacy_sms_consent_strings(),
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
		. 'var prev=existing.previousSibling;'
		. 'if(!prev||prev.nodeType!==3||!/\\|/.test(prev.nodeValue||"")){existing.insertAdjacentText("beforebegin"," | ");}'
		. 'return;}'
		. 'var links=document.querySelectorAll(\'a[href*="privacy-policy"]\');'
		. 'for(var i=0;i<links.length;i++){'
		. 'var a=links[i]; if(norm(a.textContent)!=="Privacy Policy")continue;'
		. 'var sms=document.createElement("a"); sms.className="dte-a2p-sms-terms-link"; sms.href=CFG.sms; sms.textContent="SMS Terms";'
		. 'if(a.parentNode){a.insertAdjacentElement("afterend",sms); a.insertAdjacentText("afterend"," | ");}'
		. 'break;}}'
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
 * Apply all A2P compliance rewrites for the public HTML pipeline.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_a2p_apply( $html ) {
	$html = dte_a2p_apply_sms_consent( $html );
	$html = dte_a2p_apply_privacy_policy( $html );
	$html = dte_a2p_apply_footer_sms_link( $html );
	// Inject fixer last so consent rewrites cannot corrupt its CFG/legacy strings.
	$html = dte_a2p_inject_form_consent_script( $html );
	return $html;
}
