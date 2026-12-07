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

function dte_location_google_listing_url( $location ) {
	if ( ! is_array( $location ) ) {
		return '';
	}

	$map    = dte_google_listing_directory();
	$path   = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : $path;
	$member = function_exists( 'dte_requested_hub_member' ) ? dte_requested_hub_member( $public ) : '';

	foreach ( array( $member, $path, $public ) as $slug ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug !== '' && ! empty( $map[ $slug ] ) ) {
			return (string) $map[ $slug ];
		}
	}

	if ( function_exists( 'dte_shared_hubs' ) ) {
		$hubs = dte_shared_hubs();
		if ( isset( $hubs[ $public ] ) ) {
			$pick = $member !== '' ? $member : $hubs[ $public ][0];
			if ( ! empty( $map[ $pick ] ) ) {
				return (string) $map[ $pick ];
			}
		}
	}

	return '';
}

function dte_google_write_review_url( $listing ) {
	$listing = trim( (string) $listing );
	if ( $listing === '' ) {
		return '';
	}
	if ( preg_match( '#https?://(?:www\.)?g\.page/([^/?#]+)#i', $listing, $match ) ) {
		if ( strcasecmp( $match[1], 'r' ) === 0 ) {
			return rtrim( $listing, '/' );
		}
		return 'https://g.page/' . $match[1] . '/review';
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

function dte_leave_review_targets( $location ) {
	$google   = '';
	$facebook = '';
	if ( is_array( $location ) ) {
		$google = dte_google_write_review_url( dte_location_google_listing_url( $location ) );
		if ( function_exists( 'dte_location_directory_social' ) ) {
			$social = dte_location_directory_social( $location );
			if ( is_array( $social ) ) {
				$facebook = dte_facebook_reviews_url( $social['facebook'] );
			}
		}
	} else {
		$google   = 'https://www.google.com/search?q=Dog+Training+Elite+reviews';
		$facebook = 'https://www.facebook.com/dogtrainingelite/reviews';
	}

	return array(
		'google'   => $google,
		'facebook' => $facebook,
	);
}

function dte_leave_review_thumbs_html( $location ) {
	$place = 'Dog Training Elite';
	if ( is_array( $location ) ) {
		if ( ! empty( $location['name'] ) ) {
			$place = (string) $location['name'];
		} elseif ( function_exists( 'dte_location_public_place' ) ) {
			$here = dte_location_public_place( $location );
			if ( $here !== '' ) {
				$place = 'Dog Training Elite ' . $here;
			}
		}
	}

	$targets  = dte_leave_review_targets( $location );
	$google   = $targets['google'];
	$facebook = $targets['facebook'];
	$badges   = '';
	if ( $google !== '' ) {
		$badges .= '<div class="col-md-4 col-sm-5 col-6"><a class="review-option dte-leave-review-google" href="' . esc_url( $google ) . '" rel="nofollow" target="_blank">Review us on Google</a></div>';
	}
	if ( $facebook !== '' ) {
		$badges .= '<div class="col-md-4 col-sm-5 col-6"><a class="review-option dte-leave-review-facebook" href="' . esc_url( $facebook ) . '" rel="nofollow" target="_blank">Review us on Facebook</a></div>';
	}
	if ( $badges === '' ) {
		$badges = '<div class="col-12"><p class="text-center">Thank you. A team member can help you leave a review.</p></div>';
	}

	$form = '';
	if ( is_array( $location ) && function_exists( 'dte_location_lead_form_markup' ) ) {
		$form = dte_location_lead_form_markup( $location );
	}
	if ( $form === '' ) {
		$contact = '/contact';
		if ( is_array( $location ) && function_exists( 'dte_location_public_slug' ) ) {
			$slug = dte_location_public_slug( $location );
			if ( $slug !== '' ) {
				$contact = '/' . $slug . '/contact';
			}
		}
		$form = '<p class="text-center"><a class="btn btn-primary" href="' . esc_url( $contact ) . '">Contact this location</a></p>';
	}

	$css = '<style>.wi-leave-a-review-thumbs{margin:1.5rem 0}.wi-leave-a-review-thumbs .thumbs-wrapper{display:flex;gap:2rem;justify-content:center;margin:1.5rem 0}.wi-leave-a-review-thumbs .thumbs-circle{width:5.5rem;height:5.5rem;border-radius:50%;border:2px solid var(--primary,#c8102e);display:flex;align-items:center;justify-content:center;font-size:2rem;cursor:pointer;margin:0 auto}.wi-leave-a-review-thumbs .thumbs-circle:hover{background:var(--primary,#c8102e);color:#fff}.wi-leave-a-review-thumbs .review-option{display:block;text-align:center;font-weight:700;padding:1rem;border:1px solid var(--primary,#c8102e);border-radius:.5rem;margin:.5rem 0}.wi-leave-a-review-thumbs .main-heading{text-align:center}</style>';
	$js  = '<script>(function(){document.addEventListener("click",function(e){var root=e.target.closest&&e.target.closest(".wi-leave-a-review-thumbs");if(!root)return;var up=e.target.closest(".thumb-up");var down=e.target.closest(".thumb-down");var showUp=root.querySelector(".thumbs-up-display");var showDown=root.querySelector(".thumbs-down-display");if(up){if(showUp)showUp.style.display="";if(showDown)showDown.style.display="none";}if(down){if(showDown)showDown.style.display="";if(showUp)showUp.style.display="none";}});})();</script>';

	return $css
		. '<div class="row wi-leave-a-review-thumbs"><div class="col-12">'
		. '<h2 class="main-heading heading">Would you recommend ' . esc_html( $place ) . ' to friends?</h2>'
		. '<div class="thumbs-wrapper"><div class="thumb-wrapper"><div class="thumbs-circle thumb-up" role="button" tabindex="0" aria-label="Yes"><i class="fa-light fa-thumbs-up"></i></div><h3 class="sub text-center">Yes</h3></div>'
		. '<div class="thumb-wrapper"><div class="thumbs-circle thumb-down" role="button" tabindex="0" aria-label="No"><i class="fa-light fa-thumbs-down"></i></div><h3 class="sub text-center">No</h3></div></div>'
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

	$widget = dte_leave_review_thumbs_html( $location );
	if ( function_exists( 'dte_html_div_span' ) && false !== ( $at = strpos( $html, '<div class="reviews-list">' ) ) ) {
		$span = dte_html_div_span( $html, $at );
		if ( $span ) {
			$html = substr( $html, 0, $span[0] ) . $widget . substr( $html, $span[1] );
			$html = preg_replace( '#Hear From Our Customers#', 'Leave a Review', $html, 1 );
			$updated = preg_replace( '#<a class="expand-btn[^<]*</a>#', '', $html );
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

function dte_ensure_leave_review_cta( $html, $path ) {
	if ( ! dte_path_is_reviews_index( $path ) || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$href = dte_leave_review_href_for_path( $path );
	$btn  = '<a class="btn btn-primary dte-leave-review-cta" href="' . esc_attr( $href ) . '">Leave a Review</a>';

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
