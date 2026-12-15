<?php
/**
 * Leave-a-review gate: thumbs up opens this studio's Google/Facebook
 * review page; thumbs down shows a contact form.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

function dte_path_is_reviews_index( $path ) {
	return (bool) preg_match( '#(?:^|/)about/reviews/?$#', (string) $path );
}

function dte_path_is_leave_review( $path ) {
	return (bool) preg_match( '#(?:^|/)about/reviews/leave-a-review/?$#', (string) $path );
}

function dte_leave_review_href_for_path( $path ) {
	$prefix = '';
	if ( function_exists( 'dte_match_location_prefix' ) ) {
		$match = dte_match_location_prefix( $path );
		if ( $match && function_exists( 'dte_location_public_slug' ) ) {
			$slug = dte_location_public_slug( $match['location'] );
			if ( $slug !== '' ) {
				$prefix = '/' . $slug;
			}
		}
	}
	$href = $prefix . '/about/reviews/leave-a-review';
	if ( function_exists( 'dte_requested_hub_member' ) && $prefix !== '' ) {
		$member = dte_requested_hub_member( ltrim( $prefix, '/' ) );
		if ( $member !== '' ) {
			$href .= '?location=' . rawurlencode( $member );
		}
	}

	return $href;
}

function dte_google_listing_directory() {
	static $map = null;
	if ( is_array( $map ) ) {
		return $map;
	}
	$file = get_template_directory() . '/inc/google-listings.php';
	$map  = is_readable( $file ) ? require $file : array();
	if ( ! is_array( $map ) ) {
		$map = array();
	}

	return $map;
}

/**
 * Slug => Place ID map (fresh Places sync).
 *
 * @return array<string,string>
 */
function dte_google_place_ids_directory() {
	static $map = null;
	if ( is_array( $map ) ) {
		return $map;
	}
	$file = get_template_directory() . '/inc/google-place-ids.php';
	$map  = is_readable( $file ) ? require $file : array();
	if ( ! is_array( $map ) ) {
		$map = array();
	}

	return $map;
}

/**
 * Google Maps URL for a Place ID (always opens the business on Maps).
 *
 * @param string $place_id Places ID.
 * @return string
 */
function dte_google_maps_place_url( $place_id ) {
	$place_id = trim( (string) $place_id );
	if ( $place_id === '' || ! preg_match( '/^ChIJ[A-Za-z0-9_-]+$/', $place_id ) ) {
		return '';
	}

	// query= is required — query_place_id alone opens a blank map at the user's location.
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( 'Dog Training Elite' ) . '&query_place_id=' . rawurlencode( $place_id );
}

/**
 * Candidate slugs for a location row (member / path / public / hub).
 *
 * @param array<string,mixed> $location Location row.
 * @return array<int,string>
 */
function dte_location_google_slug_candidates( $location ) {
	if ( ! is_array( $location ) ) {
		return array();
	}

	$path   = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : $path;
	$member = function_exists( 'dte_requested_hub_member' ) ? dte_requested_hub_member( $public ) : '';
	$slugs  = array( $member, $path, $public );

	if ( function_exists( 'dte_shared_hubs' ) ) {
		$hubs = dte_shared_hubs();
		if ( isset( $hubs[ $public ] ) && is_array( $hubs[ $public ] ) ) {
			$slugs[] = $member !== '' ? $member : $hubs[ $public ][0];
			foreach ( $hubs[ $public ] as $hub_slug ) {
				$slugs[] = $hub_slug;
			}
		}
	}

	$out = array();
	foreach ( $slugs as $slug ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug !== '' && ! in_array( $slug, $out, true ) ) {
			$out[] = $slug;
		}
	}

	return $out;
}

/**
 * Resolve Place ID for a studio (place-ids file, then imported reviews meta).
 *
 * @param array<string,mixed>|null $location Location row.
 * @return string
 */
function dte_location_google_place_id( $location ) {
	if ( ! is_array( $location ) ) {
		return '';
	}

	$ids = dte_google_place_ids_directory();
	foreach ( dte_location_google_slug_candidates( $location ) as $slug ) {
		if ( ! empty( $ids[ $slug ] ) ) {
			return (string) $ids[ $slug ];
		}
	}

	if ( function_exists( 'dte_reviews_get_place_meta' ) ) {
		foreach ( dte_location_google_slug_candidates( $location ) as $slug ) {
			foreach ( array( '/' . $slug, '/' . $slug . '/about/reviews' ) as $path ) {
				$meta = dte_reviews_get_place_meta( $path );
				if ( ! empty( $meta['place_id'] ) ) {
					return (string) $meta['place_id'];
				}
			}
		}
	}

	$listing = dte_location_google_listing_url( $location );
	if ( preg_match( '/place_id[:=](ChIJ[A-Za-z0-9_-]+)/', (string) $listing, $match ) ) {
		return $match[1];
	}

	return '';
}

function dte_location_google_listing_url( $location ) {
	if ( ! is_array( $location ) ) {
		return '';
	}

	$map = dte_google_listing_directory();
	foreach ( dte_location_google_slug_candidates( $location ) as $slug ) {
		if ( ! empty( $map[ $slug ] ) ) {
			return (string) $map[ $slug ];
		}
	}

	return '';
}

/**
 * Normalize a stored listing URL into a Maps (or write-review) destination.
 *
 * @param string $listing Stored listing URL.
 * @return string
 */
function dte_google_write_review_url( $listing ) {
	$listing = trim( (string) $listing );
	if ( $listing === '' ) {
		return '';
	}

	// Prefer Place ID → Maps whenever we can extract one.
	if ( preg_match( '/place_id[:=](ChIJ[A-Za-z0-9_-]+)/', $listing, $match ) ) {
		$maps = dte_google_maps_place_url( $match[1] );
		if ( $maps !== '' ) {
			return $maps;
		}
	}

	if ( preg_match( '#https?://(?:www\.)?g\.page/([^/?#]+)#i', $listing, $match ) ) {
		if ( strcasecmp( $match[1], 'r' ) === 0 ) {
			return rtrim( $listing, '/' );
		}
		return 'https://g.page/' . $match[1] . '/review';
	}

	// Already a Maps short link / place URL — keep it.
	if ( preg_match( '#https?://(?:maps\.app\.goo\.gl/|www\.google\.com/maps/)#i', $listing ) ) {
		return $listing;
	}

	// Search URLs are not Maps — treat as missing so callers can use place_id / fallback.
	if ( preg_match( '#https?://(?:www\.)?google\.com/search\?#i', $listing ) ) {
		return '';
	}

	return $listing;
}

function dte_facebook_reviews_url( $facebook ) {
	$facebook = trim( (string) $facebook );
	if ( $facebook === '' ) {
		return '';
	}
	$facebook = untrailingslashit( $facebook );
	if ( preg_match( '#/reviews$#i', $facebook ) ) {
		return $facebook;
	}

	return $facebook . '/reviews';
}

/**
 * Human place label for leave-a-review copy and Google fallback search.
 *
 * @param array<string,mixed>|null $location Location row.
 * @return string
 */
function dte_leave_review_place_name( $location ) {
	$place = 'Dog Training Elite';
	if ( ! is_array( $location ) ) {
		return $place;
	}
	if ( ! empty( $location['name'] ) ) {
		return (string) $location['name'];
	}
	if ( function_exists( 'dte_location_public_place' ) ) {
		$here = dte_location_public_place( $location );
		if ( $here !== '' ) {
			return 'Dog Training Elite ' . $here;
		}
	}

	return $place;
}

/**
 * Last-resort Google search when no Business Profile URL is stored.
 *
 * @param array<string,mixed>|null $location Location row.
 * @return string
 */
function dte_leave_review_google_fallback( $location ) {
	$place = dte_leave_review_place_name( $location );
	$query = trim( $place . ' reviews' );
	if ( $query === 'reviews' ) {
		$query = 'Dog Training Elite reviews';
	}

	return 'https://www.google.com/search?q=' . rawurlencode( $query );
}

function dte_leave_review_targets( $location ) {
	$google   = '';
	$facebook = '';
	if ( is_array( $location ) ) {
		// Always prefer Place ID → Google Maps so "Review us on Google" is consistent.
		$google = dte_google_maps_place_url( dte_location_google_place_id( $location ) );
		if ( $google === '' ) {
			$google = dte_google_write_review_url( dte_location_google_listing_url( $location ) );
		}
		if ( function_exists( 'dte_location_directory_social' ) ) {
			$social = dte_location_directory_social( $location );
			if ( is_array( $social ) && ! empty( $social['facebook'] ) ) {
				$facebook = dte_facebook_reviews_url( $social['facebook'] );
			}
		}
	} else {
		$google   = 'https://www.google.com/search?q=Dog+Training+Elite+reviews';
		$facebook = 'https://www.facebook.com/dogtrainingelite/reviews';
	}

	// Always keep a Google path so Yes is never a dead end.
	if ( $google === '' ) {
		$google = dte_leave_review_google_fallback( $location );
	}

	return array(
		'google'   => $google,
		'facebook' => $facebook,
	);
}

/**
 * Strip Vendasta/Nitro chat embeds so the floating prompt cannot cover Yes/No.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_leave_review_strip_chat( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( function_exists( 'dte_location_strip_vendor_widgets' ) ) {
		$html = dte_location_strip_vendor_widgets( $html );
	}

	return $html;
}

/**
 * First matching HTML element including its opening and closing tags.
 * Bounded string scan — not a full-document regex.
 *
 * @param string $html Page HTML.
 * @param string $tag  Tag name (e.g. header).
 * @return string
 */
function dte_leave_review_extract_tag( $html, $tag ) {
	$tag = strtolower( trim( (string) $tag ) );
	if ( $tag === '' || ! is_string( $html ) || $html === '' ) {
		return '';
	}

	$open_pat = '<' . $tag . '\b';
	$at       = stripos( $html, $open_pat );
	if ( false === $at ) {
		return '';
	}

	$gt = strpos( $html, '>', $at );
	if ( false === $gt ) {
		return '';
	}

	$close     = '</' . $tag . '>';
	$depth     = 1;
	$pos       = $gt + 1;
	$len       = strlen( $html );
	$guard     = 0;
	$max_scan  = min( $len, $at + 250000 );

	while ( $pos < $max_scan && $depth > 0 && $guard < 5000 ) {
		++$guard;
		$next_open  = stripos( $html, $open_pat, $pos );
		$next_close = stripos( $html, $close, $pos );
		if ( false === $next_close || $next_close >= $max_scan ) {
			return '';
		}
		if ( false !== $next_open && $next_open < $next_close && $next_open < $max_scan ) {
			++$depth;
			$pos = $next_open + strlen( $open_pat );
			continue;
		}
		--$depth;
		if ( 0 === $depth ) {
			return substr( $html, $at, $next_close + strlen( $close ) - $at );
		}
		$pos = $next_close + strlen( $close );
	}

	return '';
}

/**
 * Swap national leave-a-review chrome for this studio's home header + title.
 *
 * @param string                    $html     Page HTML.
 * @param array<string,mixed>|null  $location Location row.
 * @return string
 */
function dte_leave_review_adopt_location_chrome( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' || ! is_array( $location ) ) {
		return $html;
	}

	$home = '';
	if ( function_exists( 'dte_location_home_shell' ) ) {
		$home = dte_location_home_shell( $location );
	}
	if ( is_string( $home ) && $home !== '' ) {
		$home_header = dte_leave_review_extract_tag( $home, 'header' );
		$page_header = dte_leave_review_extract_tag( $html, 'header' );
		if ( $home_header !== '' && $page_header !== '' && $home_header !== $page_header ) {
			$at = stripos( $html, '<header' );
			if ( false !== $at ) {
				$html = substr( $html, 0, $at ) . $home_header . substr( $html, $at + strlen( $page_header ) );
			}
		}
	}

	$place = '';
	if ( function_exists( 'dte_location_public_place' ) ) {
		$place = trim( (string) dte_location_public_place( $location ) );
	}
	if ( $place === '' && ! empty( $location['city'] ) ) {
		$place = trim( (string) $location['city'] );
	}
	if ( $place !== '' && function_exists( 'dte_location_retitle_document' ) ) {
		$html = dte_location_retitle_document( $html, 'Leave a Review | Dog Training in ' . $place );
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Thumbs-down form markup: studio lead form, else contact CTA.
 *
 * @param array<string,mixed>|null $location Location row.
 * @return string
 */
function dte_leave_review_form_markup( $location ) {
	$form = '';
	if ( is_array( $location ) && function_exists( 'dte_location_lead_form_markup' ) ) {
		$form = trim( (string) dte_location_lead_form_markup( $location ) );
	}
	// Leave-a-review feedback still needs a form when the widget flag is off
	// but a snippet exists on the location row.
	if ( $form === '' && is_array( $location ) && ! empty( $location['lead_form_snippet'] ) && function_exists( 'dte_location_normalize_lead_form_snippet' ) ) {
		$normalized = dte_location_normalize_lead_form_snippet( $location['lead_form_snippet'] );
		if ( ! is_wp_error( $normalized ) ) {
			$form = trim( (string) $normalized );
		}
	}
	if ( $form !== '' ) {
		return '<div class="dte-vendasta-form dte-leave-review-vendasta">' . $form . '</div>';
	}

	$contact = '/contact';
	$phone   = '';
	if ( is_array( $location ) ) {
		if ( function_exists( 'dte_location_public_slug' ) ) {
			$slug = dte_location_public_slug( $location );
			if ( $slug !== '' ) {
				$contact = '/' . $slug . '/contact';
			}
		}
		$phone = preg_replace( '/\D+/', '', (string) ( $location['phone'] ?? '' ) );
	}

	$bits = '<p class="text-center"><a class="btn btn-primary" href="' . esc_url( $contact ) . '">Contact this location</a></p>';
	if ( is_string( $phone ) && strlen( $phone ) >= 10 ) {
		$bits .= '<p class="text-center mb-0"><a href="' . esc_url( 'tel:' . $phone ) . '">Call ' . esc_html( $phone ) . '</a></p>';
	}

	return $bits;
}

/**
 * Refill an emptied thumbs-down form slot (second strip pass used to clear it).
 *
 * @param string                   $html     Page HTML.
 * @param array<string,mixed>|null $location Location row.
 * @return string
 */
function dte_leave_review_ensure_form( $html, $location ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$needle = 'dte-leave-review-form';
	$at     = strpos( $html, $needle );
	if ( false === $at || ! function_exists( 'dte_html_div_span' ) ) {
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

	$inner = trim( substr( $html, $span[0], $span[1] - $span[0] ) );
	if ( $inner !== '' && false !== strpos( $inner, 'data-crm-form-widget' ) ) {
		return $html;
	}
	if ( $inner !== '' && false !== strpos( $inner, 'Contact this location' ) ) {
		return $html;
	}

	$form = dte_leave_review_form_markup( $location );
	return substr( $html, 0, $span[0] ) . $form . substr( $html, $span[1] );
}

function dte_leave_review_thumbs_html( $location ) {
	$place    = dte_leave_review_place_name( $location );
	$targets  = dte_leave_review_targets( $location );
	$google   = $targets['google'];
	$facebook = $targets['facebook'];
	$badges   = '';
	if ( $google !== '' ) {
		$badges .= '<div class="col-md-4 col-sm-5 col-6"><a class="review-option dte-leave-review-google" href="' . esc_url( $google ) . '" rel="nofollow noopener" target="_blank">Review us on Google</a></div>';
	}
	if ( $facebook !== '' ) {
		$badges .= '<div class="col-md-4 col-sm-5 col-6"><a class="review-option dte-leave-review-facebook" href="' . esc_url( $facebook ) . '" rel="nofollow noopener" target="_blank">Review us on Facebook</a></div>';
	}
	if ( $badges === '' ) {
		$badges = '<div class="col-12"><p class="text-center">Thank you. A team member can help you leave a review.</p></div>';
	}

	$form = dte_leave_review_form_markup( $location );

	$css = '<style id="dte-leave-review-css">'
		. '.wi-leave-a-review-thumbs{margin:1.5rem 0;position:relative;z-index:30;pointer-events:auto}'
		. '.wi-leave-a-review-thumbs .thumbs-wrapper{display:flex;gap:2rem;justify-content:center;margin:1.5rem 0}'
		. '.wi-leave-a-review-thumbs .thumbs-circle{width:5.5rem;height:5.5rem;border-radius:50%;border:2px solid var(--primary,#c8102e);display:flex;align-items:center;justify-content:center;font-size:2rem;cursor:pointer;margin:0 auto;position:relative;z-index:31;background:#fff;appearance:none;-webkit-appearance:none;padding:0;color:inherit;pointer-events:auto}'
		. '.wi-leave-a-review-thumbs .thumbs-circle:hover,.wi-leave-a-review-thumbs .thumbs-circle:focus{background:var(--primary,#c8102e);color:#fff;outline:0}'
		. '.wi-leave-a-review-thumbs .review-option{display:block;text-align:center;font-weight:700;padding:1rem;border:1px solid var(--primary,#c8102e);border-radius:.5rem;margin:.5rem 0}'
		. '.wi-leave-a-review-thumbs .main-heading{text-align:center}'
		. '.wi-leave-a-review-thumbs .thumbs-up-display.is-open,.wi-leave-a-review-thumbs .thumbs-down-display.is-open{display:flex!important;flex-wrap:wrap}'
		/* Mirrored reviews column uses needs-expanding + fade overlay — that traps Yes/No clicks. */
		. 'html.dte-leave-review-page .needs-expanding{max-height:none!important;overflow:visible!important;pointer-events:auto!important}'
		. 'html.dte-leave-review-page .needs-expanding .fade-overlay,'
		. 'html.dte-leave-review-page .cl-reviews-full-3 .fade-overlay,'
		. 'html.dte-leave-review-page .expand-btn{display:none!important;pointer-events:none!important;visibility:hidden!important}'
		. 'html.dte-leave-review-page .reviews-list,'
		. 'html.dte-leave-review-page .wi-leave-a-review-thumbs,'
		. 'html.dte-leave-review-page .wi-leave-a-review-thumbs *{pointer-events:auto!important}'
		/* Chat prompt covers Yes/No on many studios — hide every known floating shell on this page only. */
		. 'html.dte-leave-review-page iframe[id^="webchat-floating"],'
		. 'html.dte-leave-review-page iframe[title="Live chat support"],'
		. 'html.dte-leave-review-page [id^="webchat-floating"],'
		. 'html.dte-leave-review-page [class*="webchat-floating"]{display:none!important;pointer-events:none!important;visibility:hidden!important;opacity:0!important;width:0!important;height:0!important}'
		. '</style>';

	$js = '<script id="dte-leave-review-js">(function(){'
		. 'document.documentElement.classList.add("dte-leave-review-page");'
		. 'function unlockExpand(){try{var nodes=document.querySelectorAll(".needs-expanding");for(var i=0;i<nodes.length;i++){var el=nodes[i];el.classList.remove("needs-expanding");el.style.maxHeight="none";el.style.overflow="visible";el.style.pointerEvents="auto";}var fades=document.querySelectorAll(".cl-reviews-full-3 .fade-overlay,.reviews-list .fade-overlay,a.expand-btn");for(var j=0;j<fades.length;j++){fades[j].style.setProperty("display","none","important");fades[j].style.setProperty("pointer-events","none","important");}}catch(e){}}'
		. 'function killChat(){try{var nodes=document.querySelectorAll(\'iframe[id^="webchat-floating"],iframe[title="Live chat support"],[id^="webchat-floating"],[class*="webchat-floating"]\');for(var i=0;i<nodes.length;i++){var n=nodes[i];n.style.setProperty("display","none","important");n.style.setProperty("pointer-events","none","important");n.style.setProperty("visibility","hidden","important");n.setAttribute("aria-hidden","true");}}catch(e){}}'
		. 'function showPanel(root,which){var up=root.querySelector(".thumbs-up-display");var down=root.querySelector(".thumbs-down-display");if(up){up.classList.toggle("is-open",which==="up");up.style.display=which==="up"?"":"none";}if(down){down.classList.toggle("is-open",which==="down");down.style.display=which==="down"?"":"none";}}'
		. 'function onPick(e){var t=e.target;if(!t||!t.closest)return;var root=t.closest(".wi-leave-a-review-thumbs");if(!root)return;var up=t.closest(".thumb-up");var down=t.closest(".thumb-down");if(!up&&!down)return;e.preventDefault();e.stopPropagation();showPanel(root,up?"up":"down");}'
		. 'document.addEventListener("click",onPick,true);'
		. 'document.addEventListener("keydown",function(e){if(e.key!=="Enter"&&e.key!==" ")return;var t=e.target;if(!t||!t.closest)return;if(!t.closest(".thumb-up")&&!t.closest(".thumb-down"))return;onPick(e);},true);'
		. 'unlockExpand();killChat();'
		. 'if(window.MutationObserver){var mo=new MutationObserver(function(){unlockExpand();killChat();});mo.observe(document.documentElement,{childList:true,subtree:true});setTimeout(function(){try{mo.disconnect();}catch(e){}},15000);}'
		. 'setTimeout(function(){unlockExpand();killChat();},0);setTimeout(function(){unlockExpand();killChat();},500);setTimeout(function(){unlockExpand();killChat();},1500);'
		. '})();</script>';

	return $css
		. '<div class="row wi-leave-a-review-thumbs" data-dte-leave-review="1"><div class="col-12">'
		. '<h2 class="main-heading heading">Would you recommend ' . esc_html( $place ) . ' to friends?</h2>'
		. '<div class="thumbs-wrapper">'
		. '<div class="thumb-wrapper"><button type="button" class="thumbs-circle thumb-up" aria-label="Yes"><i class="fa-light fa-thumbs-up" aria-hidden="true"></i></button><h3 class="sub text-center">Yes</h3></div>'
		. '<div class="thumb-wrapper"><button type="button" class="thumbs-circle thumb-down" aria-label="No"><i class="fa-light fa-thumbs-down" aria-hidden="true"></i></button><h3 class="sub text-center">No</h3></div>'
		. '</div>'
		. '<div class="row thumbs-down-display" style="display:none"><div class="col-12"><h3 class="sub text-primary mb-1 text-center">Need to talk to a member of our team?</h3><h4 class="text-center mb-8">We Want to Hear From You</h4><div class="dte-leave-review-form">' . $form . '</div></div></div>'
		. '<div class="row thumbs-up-display" style="display:none"><div class="col-12"><h3 class="thumbs-up-heading sub text-primary text-center">Please choose where you would like to leave your review.</h3></div>' . $badges . '</div>'
		. '<p class="text-center" style="font-weight:700">Thank you for your time, and thank you for being a valued ' . esc_html( $place ) . ' customer!</p>'
		. '</div></div>'
		. $js;
}

function dte_apply_leave_review_gate( $html, $path ) {
	if ( ! dte_path_is_leave_review( $path ) || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$location = null;
	if ( function_exists( 'dte_match_location_prefix' ) ) {
		$match = dte_match_location_prefix( $path );
		if ( $match && ! empty( $match['location'] ) ) {
			$location = $match['location'];
		}
	}

	if ( is_array( $location ) ) {
		$html = dte_leave_review_adopt_location_chrome( $html, $location );
	}

	// Idempotent repair path: location-pages + reviews both call this.
	// Do not strip again here — a second strip emptied the thumbs-down form.
	if ( strpos( $html, 'data-dte-leave-review=' ) !== false || strpos( $html, 'wi-leave-a-review-thumbs' ) !== false ) {
		return dte_leave_review_ensure_form( $html, $location );
	}

	$html = dte_leave_review_strip_chat( $html );

	$widget = dte_leave_review_thumbs_html( $location );

	// Prefer replacing the whole needs-expanding column (open tag → close) so the
	// mirrored max-height / fade overlay cannot sit on top of Yes/No.
	if ( function_exists( 'dte_html_div_span' ) && preg_match( '#<div class="col-12 needs-expanding"[^>]*>#', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$at   = (int) $m[0][1];
		$span = dte_html_div_span( $html, $at );
		if ( $span ) {
			$close_end = $span[1] + 6; // past </div>
			$html      = substr( $html, 0, $at ) . '<div class="col-12">' . $widget . '</div>' . substr( $html, $close_end );
			$html      = preg_replace( '#Hear From Our Customers#', 'Leave a Review', $html, 1 );
			$updated   = preg_replace( '#<a class="expand-btn[^<]*</a>#', '', $html );
			return is_string( $updated ) ? $updated : $html;
		}
	}

	if ( function_exists( 'dte_html_div_span' ) && false !== ( $at = strpos( $html, '<div class="reviews-list">' ) ) ) {
		$span = dte_html_div_span( $html, $at );
		if ( $span ) {
			// dte_html_div_span returns inner bounds — replace whole reviews-list element.
			$close_end = $span[1] + 6;
			$html      = substr( $html, 0, $at ) . $widget . substr( $html, $close_end );
			$html      = preg_replace( '#Hear From Our Customers#', 'Leave a Review', $html, 1 );
			$updated   = preg_replace( '#<a class="expand-btn[^<]*</a>#', '', $html );
			return is_string( $updated ) ? $updated : $html;
		}
	}

	if ( preg_match( '#</main>#i', $html ) ) {
		$html = preg_replace( '#</main>#i', $widget . '</main>', $html, 1 );
	} else {
		$html .= $widget;
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Drop mirrored "Leave a Review!" /reviews CTAs that collide with ours.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_leave_review_strip_legacy_ctas( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// Anchors whose label is leave-a-review (optional !) — keep our marked CTA.
	$updated = preg_replace(
		'#<a\b(?![^>]*\bdte-leave-review-cta\b)[^>]*>\s*Leave a Review!?\s*</a>#i',
		'',
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	// Orphaned /{slug}/reviews buttons (old Vendasta leave-review target; not /about/reviews).
	$updated = preg_replace(
		'#<a\b(?![^>]*\bdte-leave-review-cta\b)[^>]*href=(["\'])(?![^"\']*about/reviews)[^"\']*/reviews/?\1[^>]*>[^<]*</a>#i',
		'',
		$html
	);
	if ( is_string( $updated ) ) {
		$html = $updated;
	}

	return $html;
}

function dte_ensure_leave_review_cta( $html, $path ) {
	if ( ! dte_path_is_reviews_index( $path ) || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$html = dte_leave_review_strip_legacy_ctas( $html );

	$href = dte_leave_review_href_for_path( $path );
	$btn  = '<a class="btn btn-secondary dte-leave-review-cta" href="' . esc_attr( $href ) . '">Leave a Review</a>';

	if ( strpos( $html, 'dte-leave-review-cta' ) !== false ) {
		return $html;
	}

	if ( strpos( $html, '/about/reviews/leave-a-review' ) !== false ) {
		$updated = preg_replace(
			'#href=(["\'])[^"\']*leave-a-review[^"\']*\1#i',
			'href="' . esc_attr( $href ) . '"',
			$html
		);
		return is_string( $updated ) ? $updated : $html;
	}

	if ( preg_match( '#<div class="btns-col[^>]*>#', $html ) ) {
		$updated = preg_replace( '#(<div class="btns-col[^>]*>)#', '$1' . $btn, $html, 1 );
		if ( is_string( $updated ) ) {
			return $updated;
		}
	}

	if ( false !== strpos( $html, '<div class="reviews-list">' ) ) {
		return str_replace(
			'<div class="reviews-list">',
			'<p class="text-center mb-6">' . $btn . '</p><div class="reviews-list">',
			$html
		);
	}

	return $html;
}
