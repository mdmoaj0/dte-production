<?php
/**
 * Franchise Facebook / Instagram / Google Business Profile URLs from the Master Franchise Directory.
 * Empty string means that network was not found — hide the icon, do not
 * fall back to HQ or another city.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Directory keyed by public slug, stored path slug, and Oak aliases.
 *
 * @return array<string, array{facebook: string, instagram: string, google: string}>
 */
function dte_franchise_social_directory() {
	static $map = null;
	if ( is_array( $map ) ) {
		return $map;
	}

	$map = array(
		'huntsville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehuntsville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehuntsville/',
			'google'    => 'https://share.google/2ru3fjQw5wq3mRIfQ',
		),
		'huntsville-al' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehuntsville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehuntsville/',
			'google'    => 'https://share.google/2ru3fjQw5wq3mRIfQ',
		),
		'little-rock' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteLittleRock',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelittlerock/',
			'google'    => 'https://maps.app.goo.gl/FNEfiz5gLgMXPEZz7',
		),
		'little-rock-ar' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteLittleRock',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelittlerock/',
			'google'    => 'https://maps.app.goo.gl/FNEfiz5gLgMXPEZz7',
		),
		'gilbert' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegilbert',
			'instagram' => '',
			'google'    => 'https://share.google/OgUKVVtl6ytTjym2O',
		),
		'gilbertaz' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegilbert',
			'instagram' => '',
			'google'    => 'https://share.google/OgUKVVtl6ytTjym2O',
		),
		'mesa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemesa',
			'instagram' => '',
			'google'    => 'https://share.google/sEWvqFvU2iY70LDaC',
		),
		'mesaaz' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemesa',
			'instagram' => '',
			'google'    => 'https://share.google/sEWvqFvU2iY70LDaC',
		),
		'phoenix' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitephoenix',
			'instagram' => 'https://www.instagram.com/dte.arizona/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+arizona',
		),
		'phoenixaz' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitephoenix',
			'instagram' => 'https://www.instagram.com/dte.arizona/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+arizona',
		),
		'scottsdale' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitescottsdale',
			'instagram' => '',
			'google'    => '',
		),
		'scottsdale-az' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitescottsdale',
			'instagram' => '',
			'google'    => '',
		),
		'los-angeles' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'west-la' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'san-francisco' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanfrancisco',
			'instagram' => 'https://www.instagram.com/dogtraintingelitesanfrancisco/',
			'google'    => 'https://maps.app.goo.gl/FcBbhRKbbrNqTVi19',
		),
		'sanfrancisco' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanfrancisco',
			'instagram' => 'https://www.instagram.com/dogtraintingelitesanfrancisco/',
			'google'    => 'https://maps.app.goo.gl/FcBbhRKbbrNqTVi19',
		),
		'denver' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedenver',
			'instagram' => '',
			'google'    => 'https://share.google/vwV9Tl88A5jSIOCvU',
		),
		'denver-co' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedenver',
			'instagram' => '',
			'google'    => 'https://share.google/vwV9Tl88A5jSIOCvU',
		),
		'colorado' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedenver',
			'instagram' => '',
			'google'    => 'https://share.google/vwV9Tl88A5jSIOCvU',
		),
		'connecticut' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'southern-connecticut' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'southern-ct' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'new-haven' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'fort-lauderdale' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebroward',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebroward/',
			'google'    => '',
		),
		'broward' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebroward',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebroward/',
			'google'    => '',
		),
		'broward-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebroward',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebroward/',
			'google'    => '',
		),
		'panama-city' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingElitePanamaCity',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteemeraldcoast/',
			'google'    => 'https://share.google/FOxMmhhaUs0C3W2EH',
		),
		'emerald-coast' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingElitePanamaCity',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteemeraldcoast/',
			'google'    => 'https://share.google/FOxMmhhaUs0C3W2EH',
		),
		'emeraldcoast' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingElitePanamaCity',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteemeraldcoast/',
			'google'    => 'https://share.google/FOxMmhhaUs0C3W2EH',
		),
		'jacksonville' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefirstcoast/',
			'google'    => 'https://share.google/XXzwgtBpqOr0Ik9pU',
		),
		'first-coast' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefirstcoast/',
			'google'    => 'https://share.google/XXzwgtBpqOr0Ik9pU',
		),
		'tampa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
			'google'    => '',
		),
		'greater-tampa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
			'google'    => '',
		),
		'greater-tampa-south-hillsborough' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
			'google'    => '',
		),
		'south-hillsborough' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
			'google'    => '',
		),
		'west-tampa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
			'google'    => '',
		),
		'north-orlando' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthorlando',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthorlando/',
			'google'    => 'https://share.google/NvUvUUsCeqdlrQ6y9',
		),
		'orlando' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteorlando/',
			'google'    => 'https://share.google/w1NiRocREQtmr9Ziy',
		),
		'orlando-fl' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteorlando/',
			'google'    => 'https://share.google/w1NiRocREQtmr9Ziy',
		),
		'palm-beach-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepalmbeach/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepalmbeach/',
			'google'    => 'https://share.google/tdRTKzcaqD8Hbv2Xx',
		),
		'west-palm-beach' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepalmbeach/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepalmbeach/',
			'google'    => 'https://share.google/tdRTKzcaqD8Hbv2Xx',
		),
		'palmbeach' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepalmbeach/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepalmbeach/',
			'google'    => 'https://share.google/tdRTKzcaqD8Hbv2Xx',
		),
		'sarasota' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
			'google'    => 'https://maps.app.goo.gl/Ahuba64WubVkFr849',
		),
		'southwest-florida' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
			'google'    => 'https://maps.app.goo.gl/Ahuba64WubVkFr849',
		),
		'swfl' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
			'google'    => 'https://maps.app.goo.gl/Ahuba64WubVkFr849',
		),
		'venice' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
			'google'    => 'https://maps.app.goo.gl/Ahuba64WubVkFr849',
		),
		'sarasota-venice' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
			'google'    => 'https://maps.app.goo.gl/Ahuba64WubVkFr849',
		),
		'st-petersburg' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitestpetersburg/',
			'google'    => 'https://maps.app.goo.gl/rMFrLAVLZifMdxGg6',
		),
		'st-petersburg-fl' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitestpetersburg/',
			'google'    => 'https://maps.app.goo.gl/rMFrLAVLZifMdxGg6',
		),
		'suncoast' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesuncoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesuncoast/',
			'google'    => 'https://maps.app.goo.gl/iMb4vjiXoohYrLqB8',
		),
		'port-st-lucie' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetreasurecoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetreasurecoast/',
			'google'    => 'https://maps.app.goo.gl/Po3hcGLiY8FivZj46',
		),
		'treasure-coast' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetreasurecoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetreasurecoast/',
			'google'    => 'https://maps.app.goo.gl/Po3hcGLiY8FivZj46',
		),
		'treasurecoast' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetreasurecoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetreasurecoast/',
			'google'    => 'https://maps.app.goo.gl/Po3hcGLiY8FivZj46',
		),
		'augusta' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteAugusta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteaugusta/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+augusta',
		),
		'augusta-ga' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteAugusta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteaugusta/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+augusta',
		),
		'atlanta' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
			'google'    => 'https://share.google/nEayPrkNdTB7JizFc',
		),
		'northeast-atlanta' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
			'google'    => 'https://share.google/nEayPrkNdTB7JizFc',
		),
		'cobb-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
			'google'    => 'https://share.google/nEayPrkNdTB7JizFc',
		),
		'cobbcounty' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
			'google'    => 'https://share.google/nEayPrkNdTB7JizFc',
		),
		'savannah' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesavannah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesavannah/',
			'google'    => 'https://maps.app.goo.gl/DLsmuWLVq3KpNPSa9',
		),
		'savannah-ga' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesavannah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesavannah/',
			'google'    => 'https://maps.app.goo.gl/DLsmuWLVq3KpNPSa9',
		),
		'des-moines' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'des-moines-ia' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'chicago' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteChicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechicago/',
			'google'    => 'https://share.google/ocPd7PcL7zloaAqPR',
		),
		'chitown' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteChicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechicago/',
			'google'    => 'https://share.google/ocPd7PcL7zloaAqPR',
		),
		'chi-town' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteChicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechicago/',
			'google'    => 'https://share.google/ocPd7PcL7zloaAqPR',
		),
		'chicagoland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechicagoland',
			'instagram' => '',
			'google'    => 'https://share.google/DEJe2i8hzaROSNFuZ',
		),
		'chicagoland-north' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechicagoland',
			'instagram' => '',
			'google'    => 'https://share.google/DEJe2i8hzaROSNFuZ',
		),
		'naperville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesternchicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewesternchicago/',
			'google'    => 'https://maps.app.goo.gl/H1R8E1riiudsfrD96',
		),
		'naperville-il' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesternchicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewesternchicago/',
			'google'    => 'https://maps.app.goo.gl/H1R8E1riiudsfrD96',
		),
		'western-chicago' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesternchicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewesternchicago/',
			'google'    => 'https://maps.app.goo.gl/H1R8E1riiudsfrD96',
		),
		'carmel-fishers' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'carmel' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'fishers' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'carmel-fishers-in' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'indianapolis' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteindianapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteindianapolis/',
			'google'    => 'https://share.google/bwr9Fohz9s9heo9Mf',
		),
		'indianapolis-in' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteindianapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteindianapolis/',
			'google'    => 'https://share.google/bwr9Fohz9s9heo9Mf',
		),
		'south-bend' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemichiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemichiana/',
			'google'    => 'https://share.google/9bDrUyYY9BNPaXoAq',
		),
		'michiana' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemichiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemichiana/',
			'google'    => 'https://share.google/9bDrUyYY9BNPaXoAq',
		),
		'fort-wayne' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortwayne',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneindiana/',
			'google'    => 'https://share.google/i2rGkQphIUkKgDkFC',
		),
		'fort-wayne-in' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortwayne',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneindiana/',
			'google'    => 'https://share.google/i2rGkQphIUkKgDkFC',
		),
		'northeast-indiana' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortwayne',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneindiana/',
			'google'    => 'https://share.google/i2rGkQphIUkKgDkFC',
		),
		'kentuckiana' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKentuckiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekentuckiana/',
			'google'    => 'https://maps.app.goo.gl/ydbzxN3BC7C7dFDo7',
		),
		'kentuckiana-ky' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKentuckiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekentuckiana/',
			'google'    => 'https://maps.app.goo.gl/ydbzxN3BC7C7dFDo7',
		),
		'lexington' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelexington',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelexington/',
			'google'    => 'https://maps.app.goo.gl/zV5JqVoXH2iotiKw5',
		),
		'central-kentucky' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelexington',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelexington/',
			'google'    => 'https://maps.app.goo.gl/zV5JqVoXH2iotiKw5',
		),
		'louisville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelouisville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelouisville/',
			'google'    => 'https://maps.app.goo.gl/qMSgvVmdAZ4CkW2P7',
		),
		'louisville-ky' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelouisville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelouisville/',
			'google'    => 'https://maps.app.goo.gl/qMSgvVmdAZ4CkW2P7',
		),
		'bristol-plymouth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebristolplymouth',
			'instagram' => 'https://www.instagram.com/dte_bristolplymouth/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+bristol+plymouth',
		),
		// /boston hub + South Boston member share Bristol–Plymouth profiles.
		'boston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebristolplymouth',
			'instagram' => 'https://www.instagram.com/dte_bristolplymouth/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+bristol+plymouth',
		),
		'southie' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebristolplymouth',
			'instagram' => 'https://www.instagram.com/dte_bristolplymouth/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+bristol+plymouth',
		),
		'south-boston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebristolplymouth',
			'instagram' => 'https://www.instagram.com/dte_bristolplymouth/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+bristol+plymouth',
		),
		'annapolis' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteannapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteannapolis/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+annapolis',
		),
		'annapolis-md' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteannapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteannapolis/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+annapolis',
		),
		'baltimore' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebaltimore',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebaltimore/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+baltimore',
		),
		'baltimore-md' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebaltimore',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebaltimore/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+baltimore',
		),
		'central-maryland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralmaryland',
			'instagram' => '',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+central+maryand',
		),
		'howard-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralmaryland',
			'instagram' => '',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+central+maryand',
		),
		'howard-and-anne-arundel-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralmaryland',
			'instagram' => '',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+central+maryand',
		),
		'montgomery-county' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'montgomery' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'traverse-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthmichigan/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthmichigan/',
			'google'    => 'https://share.google/tOepPDffvOKP95qFj',
		),
		'northern-michigan' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthmichigan/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthmichigan/',
			'google'    => 'https://share.google/tOepPDffvOKP95qFj',
		),
		'metro-detroit' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesoutheastmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesoutheastmi/',
			'google'    => 'https://maps.app.goo.gl/Wm5waZUjC5o6ngFJ7',
		),
		'southeast-michigan' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesoutheastmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesoutheastmi/',
			'google'    => 'https://maps.app.goo.gl/Wm5waZUjC5o6ngFJ7',
		),
		'grand-rapids' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestmichigan/',
			'google'    => 'https://maps.app.goo.gl/HsqkDtx3r9wYK3fr6',
		),
		'west-michigan' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestmichigan/',
			'google'    => 'https://maps.app.goo.gl/HsqkDtx3r9wYK3fr6',
		),
		'minneapolis' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetwincities',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetwincities/',
			'google'    => 'https://maps.app.goo.gl/cNyYjXoXMkBu9onY8',
		),
		'twin-cities' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetwincities',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetwincities/',
			'google'    => 'https://maps.app.goo.gl/cNyYjXoXMkBu9onY8',
		),
		'kansas-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekansascitysouth',
			'instagram' => 'https://www.instagram.com/dog_training_elite_kansas_city/',
			'google'    => '',
		),
		'kansas-city-south' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekansascitysouth',
			'instagram' => 'https://www.instagram.com/dog_training_elite_kansas_city/',
			'google'    => '',
		),
		'springfield' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'springfield-mo' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'st-louis' => array(
			'facebook'  => 'https://www.facebook.com/dte.STL',
			'instagram' => 'https://www.instagram.com/dte.stl/',
			'google'    => 'https://maps.app.goo.gl/DAtkF9S5bSRg7Ds6A',
		),
		'stlouis' => array(
			'facebook'  => 'https://www.facebook.com/dte.STL',
			'instagram' => 'https://www.instagram.com/dte.stl/',
			'google'    => 'https://maps.app.goo.gl/DAtkF9S5bSRg7Ds6A',
		),
		'asheville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteasheville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteasheville/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+asheville',
		),
		'asheville-nc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteasheville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteasheville/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+asheville',
		),
		'charlotte' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecharlotte',
			'instagram' => 'https://www.instagram.com/dte_charlotte/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+charlotte',
		),
		'charlotte-nc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecharlotte',
			'instagram' => 'https://www.instagram.com/dte_charlotte/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+charlotte',
		),
		'durham' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedurham',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedurham/',
			'google'    => 'https://share.google/Q9lP955OmnDRZmTYI',
		),
		'nc-triangle' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedurham',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedurham/',
			'google'    => 'https://share.google/Q9lP955OmnDRZmTYI',
		),
		'raleigh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteraleigh',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteraleigh/',
			'google'    => 'https://maps.app.goo.gl/PfNbBRfwMZL2gczv8',
		),
		'raleigh-nc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteraleigh',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteraleigh/',
			'google'    => 'https://maps.app.goo.gl/PfNbBRfwMZL2gczv8',
		),
		'wilmington' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteWilmington',
			'instagram' => 'https://www.instagram.com/dtewilmington/',
			'google'    => 'https://maps.app.goo.gl/zGfxAM5qDAgEYDTN8',
		),
		'wilmington-nc' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteWilmington',
			'instagram' => 'https://www.instagram.com/dtewilmington/',
			'google'    => 'https://maps.app.goo.gl/zGfxAM5qDAgEYDTN8',
		),
		'omaha' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteomaha/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteomaha/',
			'google'    => 'https://share.google/AozZKDzkV2cYp2bMW',
		),
		'omaha-ne' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteomaha/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteomaha/',
			'google'    => 'https://share.google/AozZKDzkV2cYp2bMW',
		),
		'manchester' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
			'google'    => 'https://share.google/eZHjkHC4WNi6VgNZn',
		),
		'greater-new-hampshire' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
			'google'    => 'https://share.google/eZHjkHC4WNi6VgNZn',
		),
		'greater-nh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
			'google'    => 'https://share.google/eZHjkHC4WNi6VgNZn',
		),
		'new-hampshire' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
			'google'    => 'https://share.google/eZHjkHC4WNi6VgNZn',
		),
		'bridgewater' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'northern-central-nj' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'northern-central-new-jersey' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'albuquerque' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
			'google'    => 'https://share.google/a3R36ngIDV4ASVMRO',
		),
		'nm' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
			'google'    => 'https://share.google/a3R36ngIDV4ASVMRO',
		),
		'albuquerque-santa-fe' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
			'google'    => 'https://share.google/a3R36ngIDV4ASVMRO',
		),
		'santa-fe' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
			'google'    => 'https://share.google/a3R36ngIDV4ASVMRO',
		),
		'henderson' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehenderson',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehenderson/',
			'google'    => 'https://share.google/z9DGLPORce2yQ5uqH',
		),
		'henderson-nv' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehenderson',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehenderson/',
			'google'    => 'https://share.google/z9DGLPORce2yQ5uqH',
		),
		'reno' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitereno',
			'instagram' => 'https://www.instagram.com/dogtrainingelitereno/',
			'google'    => 'https://maps.app.goo.gl/NeP5kTVj4Aos27AW8',
		),
		'reno-nv' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitereno',
			'instagram' => 'https://www.instagram.com/dogtrainingelitereno/',
			'google'    => 'https://maps.app.goo.gl/NeP5kTVj4Aos27AW8',
		),
		'las-vegas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestlasvegas',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswlasvegas/',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'southwest-las-vegas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestlasvegas',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswlasvegas/',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'sw-las-vegas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestlasvegas',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswlasvegas/',
			'google'    => 'https://maps.app.goo.gl/JYxf8V1jp6cYm9Aw5',
		),
		'westchester-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestchester',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestchester/',
			'google'    => 'https://maps.app.goo.gl/Z4HeNrdsQH6tUEGW6',
		),
		'westchester' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestchester',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestchester/',
			'google'    => 'https://maps.app.goo.gl/Z4HeNrdsQH6tUEGW6',
		),
		'columbus' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecolumbus',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecolumbus/',
			'google'    => 'https://share.google/qh1YfiT5qdP7WccfY',
		),
		'columbus-oh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecolumbus',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecolumbus/',
			'google'    => 'https://share.google/qh1YfiT5qdP7WccfY',
		),
		'cincinnati' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatercincinnati',
			'instagram' => '',
			'google'    => '',
		),
		'greater-cincinnati' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatercincinnati',
			'instagram' => '',
			'google'    => '',
		),
		'greater-cleveland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatercleveland',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegcleveland/',
			'google'    => 'https://share.google/0VN19eHJeXV8WSkhm',
		),
		'cleveland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastohio/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenortheastohio/',
			'google'    => 'https://share.google/GeU8xctlkF10C2aY8',
		),
		'northeast-ohio' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastohio/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenortheastohio/',
			'google'    => 'https://share.google/GeU8xctlkF10C2aY8',
		),
		'oklahoma-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteoklahomacity/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteoklahomacity/',
			'google'    => 'https://share.google/3PcyQBp8Nprthnlzy',
		),
		'okc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteoklahomacity/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteoklahomacity/',
			'google'    => 'https://share.google/3PcyQBp8Nprthnlzy',
		),
		'tulsa' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'oklahoma' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'mid-oregon' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteMidOregon',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidoregon/',
			'google'    => 'https://share.google/UTAF0S9r9cHqIIZ4X',
		),
		'midoregon' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteMidOregon',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidoregon/',
			'google'    => 'https://share.google/UTAF0S9r9cHqIIZ4X',
		),
		'philadelphia' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaterphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitephiladelphia/',
			'google'    => 'https://share.google/XfnCcYXb351VSbII9',
		),
		'greater-philadelphia' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaterphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitephiladelphia/',
			'google'    => 'https://share.google/XfnCcYXb351VSbII9',
		),
		'lancaster' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelancaster',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelancaster/',
			'google'    => 'https://share.google/3okCYm1vLavhhaC3G',
		),
		'lancaster-pa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelancaster',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelancaster/',
			'google'    => 'https://share.google/3okCYm1vLavhhaC3G',
		),
		'west-philadelphia' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemainline/',
			'google'    => 'https://maps.app.goo.gl/dh1CmRmGuUAdiuRd7',
		),
		'main-line' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemainline/',
			'google'    => 'https://maps.app.goo.gl/dh1CmRmGuUAdiuRd7',
		),
		'pittsburgh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepittsburgh',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepittsburgh/',
			'google'    => '',
		),
		'pittsburgh-pa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepittsburgh',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepittsburgh/',
			'google'    => '',
		),
		'greater-pittsburgh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepittsburgh',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepittsburgh/',
			'google'    => '',
		),
		'rhode-island' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterhodeisland',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterhodeisland/',
			'google'    => 'https://maps.app.goo.gl/KCYXTquh42jzfAXB6',
		),
		'providence' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterhodeisland',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterhodeisland/',
			'google'    => 'https://maps.app.goo.gl/KCYXTquh42jzfAXB6',
		),
		'charleston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelowcountry',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelowcountry/',
			'google'    => 'https://maps.app.goo.gl/z7CcUeiTpe9psvj87',
		),
		'lowcountry' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelowcountry',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelowcountry/',
			'google'    => 'https://maps.app.goo.gl/z7CcUeiTpe9psvj87',
		),
		'columbia-sc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemidlandssc',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidlands_sc/',
			'google'    => 'https://share.google/TKQj5BmoDrRugG7rk',
		),
		'midlands' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemidlandssc',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidlands_sc/',
			'google'    => 'https://share.google/TKQj5BmoDrRugG7rk',
		),
		'midlands-sc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemidlandssc',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidlands_sc/',
			'google'    => 'https://share.google/TKQj5BmoDrRugG7rk',
		),
		'greenville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteupstatesc',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteupstatesc/',
			'google'    => 'https://maps.app.goo.gl/V29W7cLZrdscoqLS8',
		),
		'upstate-sc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteupstatesc',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteupstatesc/',
			'google'    => 'https://maps.app.goo.gl/V29W7cLZrdscoqLS8',
		),
		'upstatesc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteupstatesc',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteupstatesc/',
			'google'    => 'https://maps.app.goo.gl/V29W7cLZrdscoqLS8',
		),
		'nashville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralnashville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecnashville/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+central+nashville',
		),
		'central-nashville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralnashville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecnashville/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+central+nashville',
		),
		'chattanooga' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechattanooga',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechattanooga/',
			'google'    => 'https://share.google/I96jUhxWHbaMXqz9g',
		),
		'chattanooga-tn' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechattanooga',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechattanooga/',
			'google'    => 'https://share.google/I96jUhxWHbaMXqz9g',
		),
		'clarksville' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteClarksville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteclarksville/',
			'google'    => 'https://share.google/VdFccX9Ve16hEebji',
		),
		'clarksville-tn' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteClarksville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteclarksville/',
			'google'    => 'https://share.google/VdFccX9Ve16hEebji',
		),
		'hendersonville' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegnashville/',
			'google'    => 'https://maps.app.goo.gl/7PT9mQziQo3hTDVcA',
		),
		'murfreesboro' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemurfreesboro/',
			'google'    => '',
		),
		'murfreesboro-tn' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemurfreesboro/',
			'google'    => '',
		),
		'knoxville' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKnoxville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteknoxville/',
			'google'    => '',
		),
		'knoxville-tn' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKnoxville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteknoxville/',
			'google'    => '',
		),
		'austin' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteaustin',
			'instagram' => 'https://www.instagram.com/dte_austin/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+austin',
		),
		'austintx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteaustin',
			'instagram' => 'https://www.instagram.com/dte_austin/',
			'google'    => 'https://www.google.com/search?q=dog+training+elite+austin',
		),
		'corpus-christi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecoastalbend',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecoastalbend/',
			'google'    => 'https://share.google/e0K4vvvDVAx1NOxeh',
		),
		'corpus-christi-tx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecoastalbend',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecoastalbend/',
			'google'    => 'https://share.google/e0K4vvvDVAx1NOxeh',
		),
		'coastal-bend' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecoastalbend',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecoastalbend/',
			'google'    => 'https://share.google/e0K4vvvDVAx1NOxeh',
		),
		'dallas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
			'google'    => 'https://share.google/dNz4zZsqmkruaHWz7',
		),
		'dallas-fort-worth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
			'google'    => 'https://share.google/dNz4zZsqmkruaHWz7',
		),
		'dallas-fort-worth-tx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
			'google'    => 'https://share.google/dNz4zZsqmkruaHWz7',
		),
		'dallasfortworth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
			'google'    => 'https://share.google/dNz4zZsqmkruaHWz7',
		),
		'dfw' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
			'google'    => 'https://share.google/dNz4zZsqmkruaHWz7',
		),
		'fort-worth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortworth',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefortworth/',
			'google'    => 'https://share.google/179b6aR2VSZt1V9aE',
		),
		'frisco' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefrisco',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefrisco/',
			'google'    => 'https://share.google/2uxQArPtRu4tm0vhF',
		),
		'hillcountry' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehillcountry',
			'instagram' => 'https://www.instagram.com/dte_hillcountry/',
			'google'    => 'https://share.google/MhOXBIgr03KKcEcqD',
		),
		'hill-country' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehillcountry',
			'instagram' => 'https://www.instagram.com/dte_hillcountry/',
			'google'    => 'https://share.google/MhOXBIgr03KKcEcqD',
		),
		'katy' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'katy-tx' => array(
			'facebook'  => '',
			'instagram' => '',
			'google'    => '',
		),
		'north-east-houston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheasthouston',
			'instagram' => 'https://www.instagram.com/dte_northeast_houston/',
			'google'    => 'https://share.google/60g5SWteZuSXbrCHc',
		),
		'san-antonio' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanantonio',
			'instagram' => 'https://www.instagram.com/dog_training_elite_satx/',
			'google'    => 'https://maps.app.goo.gl/vwS4ZVSeaZSLbA8K8',
		),
		'sanantonio' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanantonio',
			'instagram' => 'https://www.instagram.com/dog_training_elite_satx/',
			'google'    => 'https://maps.app.goo.gl/vwS4ZVSeaZSLbA8K8',
		),
		'south-houston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthhouston',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesouthhouston/',
			'google'    => '',
		),
		'the-woodlands' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitethewoodlands',
			'instagram' => 'https://www.instagram.com/dogtrainingelitethewoodlands/',
			'google'    => 'https://maps.app.goo.gl/WwoNz25VbbQVJG8YA',
		),
		'the-woodlands-tx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitethewoodlands',
			'instagram' => 'https://www.instagram.com/dogtrainingelitethewoodlands/',
			'google'    => 'https://maps.app.goo.gl/WwoNz25VbbQVJG8YA',
		),
		'woodlands' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitethewoodlands',
			'instagram' => 'https://www.instagram.com/dogtrainingelitethewoodlands/',
			'google'    => 'https://maps.app.goo.gl/WwoNz25VbbQVJG8YA',
		),
		'west-houston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesthouston',
			'instagram' => 'https://www.instagram.com/dte_west_houston/',
			'google'    => 'https://maps.app.goo.gl/6Vg9K8tqs845SBh47',
		),
		'davis-weber-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthernutah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthernutah/',
			'google'    => 'https://share.google/7qkIqXE37xyZwPnVy',
		),
		'northern-utah' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthernutah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthernutah/',
			'google'    => 'https://share.google/7qkIqXE37xyZwPnVy',
		),
		'park-city' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteparkcity/',
			'google'    => 'https://share.google/1xrn52ImZqeMNxLwh',
		),
		'park-city-ut' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteparkcity/',
			'google'    => 'https://share.google/1xrn52ImZqeMNxLwh',
		),
		'salt-lake-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
			'google'    => '',
		),
		'slc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
			'google'    => '',
		),
		'tooele-valley' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
			'google'    => '',
		),
		'tooelevalley' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
			'google'    => '',
		),
		'st-george' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitestgeorge',
			'instagram' => 'https://www.instagram.com/dog_training_elite_stgeorge/',
			'google'    => 'https://maps.app.goo.gl/wr2JenGbxgqjHYZu9',
		),
		'stgeorgeut' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitestgeorge',
			'instagram' => 'https://www.instagram.com/dog_training_elite_stgeorge/',
			'google'    => 'https://maps.app.goo.gl/wr2JenGbxgqjHYZu9',
		),
		'utah-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteutahcounty',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteutahcounty/',
			'google'    => 'https://maps.app.goo.gl/sQo6AgGqb1LaP8jh8',
		),
		'utahcounty' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteutahcounty',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteutahcounty/',
			'google'    => 'https://maps.app.goo.gl/sQo6AgGqb1LaP8jh8',
		),
		'richmond' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterichmond',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterichmond/',
			'google'    => 'https://maps.app.goo.gl/2yjbCUntdU97UE8Z6',
		),
		'richmond-va' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterichmond',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterichmond/',
			'google'    => 'https://maps.app.goo.gl/2yjbCUntdU97UE8Z6',
		),
		'kenosha' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekenosha',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekenosha/',
			'google'    => 'https://share.google/1rZ7zcvG0e6MqJRVN',
		),
		'kenosha-wi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekenosha',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekenosha/',
			'google'    => 'https://share.google/1rZ7zcvG0e6MqJRVN',
		),
		'kenosha-and-racine' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekenosha',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekenosha/',
			'google'    => 'https://share.google/1rZ7zcvG0e6MqJRVN',
		),
		'madison' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemadison',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemadison/',
			'google'    => 'https://maps.app.goo.gl/MKoQmtbmLAErf5BY8',
		),
		'madison-wi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemadison',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemadison/',
			'google'    => 'https://maps.app.goo.gl/MKoQmtbmLAErf5BY8',
		),
		'milwaukee' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemilwaukee',
			'instagram' => 'https://www.instagram.com/dog_training_elite_milwaukee/',
			'google'    => 'https://share.google/xxQF1XpNrP2CzF4ZR',
		),
		'milwaukee-wi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemilwaukee',
			'instagram' => 'https://www.instagram.com/dog_training_elite_milwaukee/',
			'google'    => 'https://share.google/xxQF1XpNrP2CzF4ZR',
		),
		'green-bay' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteGreenBayAppleton',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreenbay/',
			'google'    => 'https://share.google/pq3HKdfxwUyMEYaz7',
		),
		'northeast-wisconsin' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteGreenBayAppleton',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreenbay/',
			'google'    => 'https://share.google/pq3HKdfxwUyMEYaz7',
		),
		'gb-appleton' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteGreenBayAppleton',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreenbay/',
			'google'    => 'https://share.google/pq3HKdfxwUyMEYaz7',
		),
	);

	return $map;
}

/**
 * Social profiles for this studio from the directory.
 *
 * @param array<string, mixed> $location Location row.
 * @return array{facebook: string, instagram: string, google: string}|null
 */
function dte_location_directory_social( $location ) {
	if ( ! is_array( $location ) ) {
		return null;
	}

	$map  = dte_franchise_social_directory();
	$path = function_exists( 'dte_location_slug' ) ? dte_location_slug( isset( $location['path'] ) ? $location['path'] : '' ) : '';
	$public = function_exists( 'dte_location_public_slug' ) ? dte_location_public_slug( $location ) : $path;
	$member = '';
	if ( function_exists( 'dte_requested_hub_member' ) ) {
		$member = dte_requested_hub_member( $public );
		if ( $member === '' && $path !== $public ) {
			$member = dte_requested_hub_member( $path );
		}
	}

	foreach ( array( $member, $path ) as $slug ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug !== '' && isset( $map[ $slug ] ) ) {
			return dte_location_normalize_social_row( $map[ $slug ] );
		}
	}

	$public = sanitize_title( (string) $public );

	// Hub public slug itself (e.g. /boston → Bristol–Plymouth profiles).
	if ( $public !== '' && isset( $map[ $public ] ) ) {
		$public_row = dte_location_normalize_social_row( $map[ $public ] );
		if ( $public_row['facebook'] !== '' || $public_row['instagram'] !== '' || $public_row['google'] !== '' ) {
			return $public_row;
		}
	}

	if ( function_exists( 'dte_shared_hubs' ) ) {
		$hubs = dte_shared_hubs();
		if ( isset( $hubs[ $public ] ) ) {
			$pick = $member !== '' ? $member : '';
			if ( $pick === '' ) {
				// Prefer a hub member that has its own Instagram (never borrow another city's).
				foreach ( $hubs[ $public ] as $candidate ) {
					if ( ! isset( $map[ $candidate ] ) ) {
						continue;
					}
					$row = dte_location_normalize_social_row( $map[ $candidate ] );
					if ( $row['instagram'] !== '' ) {
						$pick = $candidate;
						break;
					}
					if ( $pick === '' && ( $row['facebook'] !== '' || $row['google'] !== '' ) ) {
						$pick = $candidate;
					}
				}
				if ( $pick === '' ) {
					$pick = $hubs[ $public ][0];
				}
			}
			if ( isset( $map[ $pick ] ) ) {
				return dte_location_normalize_social_row( $map[ $pick ] );
			}
		}
	}

	if ( $public !== '' && isset( $map[ $public ] ) ) {
		return dte_location_normalize_social_row( $map[ $public ] );
	}

	return null;
}

/**
 * Guarantee facebook/instagram/google keys on a directory row.
 *
 * @param array<string, mixed> $row Raw map row.
 * @return array{facebook: string, instagram: string, google: string}
 */
function dte_location_normalize_social_row( $row ) {
	return array(
		'facebook'  => isset( $row['facebook'] ) ? trim( (string) $row['facebook'] ) : '',
		'instagram' => isset( $row['instagram'] ) ? trim( (string) $row['instagram'] ) : '',
		'google'    => isset( $row['google'] ) ? trim( (string) $row['google'] ) : '',
	);
}

/**
 * Point header/footer social icons at this franchise. Hide an icon when
 * the directory has no URL for that network. Inject icons when the mirrored
 * shell left social containers empty so each studio still gets its own links.
 *
 * @param string               $html     Page HTML.
 * @param array<string, mixed> $location Location row.
 * @return string
 */
function dte_location_apply_directory_social( $html, $location ) {
	$social = dte_location_directory_social( $location );
	if ( ! is_array( $social ) || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$html = dte_location_fill_empty_social_containers( $html, $social );
	$html = dte_location_ensure_google_icon( $html, $social['google'] );
	$html = dte_location_rewrite_network_anchors( $html, 'instagram', $social['instagram'] );
	$html = dte_location_rewrite_network_anchors( $html, 'facebook', $social['facebook'] );
	$html = dte_location_rewrite_google_anchors( $html, $social['google'] );
	$html = dte_location_rewrite_instagram_cta( $html, $social['instagram'] );
	$html = dte_location_rewrite_schema_instagram( $html, $social['instagram'] );

	return is_string( $html ) ? $html : '';
}

/**
 * Build FB/IG/Google icon anchors for this franchise.
 *
 * @param array{facebook: string, instagram: string, google: string} $social Directory URLs.
 * @return string
 */
function dte_location_social_icons_markup( $social ) {
	$parts = array();
	$fb    = isset( $social['facebook'] ) ? trim( (string) $social['facebook'] ) : '';
	$ig    = isset( $social['instagram'] ) ? trim( (string) $social['instagram'] ) : '';
	$google = isset( $social['google'] ) ? trim( (string) $social['google'] ) : '';

	if ( $fb !== '' ) {
		$safe = esc_url( $fb );
		if ( $safe !== '' ) {
			$parts[] = '<a class="item " href="' . $safe . '" rel="nofollow" target="_blank" aria-label="Facebook Icon"> <i class="fa-brands fa-square-facebook"></i> </a>';
		}
	}
	if ( $ig !== '' ) {
		$safe = esc_url( $ig );
		if ( $safe !== '' ) {
			$parts[] = '<a class="item " href="' . $safe . '" rel="nofollow" target="_blank" aria-label="Instagram Icon"> <i class="fa-brands fa-square-instagram"></i> </a>';
		}
	}
	if ( $google !== '' ) {
		$safe = esc_url( $google );
		if ( $safe !== '' ) {
			$parts[] = '<a class="item " href="' . $safe . '" rel="nofollow" target="_blank" aria-label="Google Icon"> <i class="fab fa-google"></i> </a>';
		}
	}

	if ( ! $parts ) {
		return '';
	}

	return '<div class="wi-social-small-1"> ' . implode( ' ', $parts ) . ' </div>';
}

/**
 * Fill empty header/footer social containers with this franchise's icons.
 * Uses string search only — never scans the full document with a dot-all regex.
 *
 * @param string                                                     $html   Page HTML.
 * @param array{facebook: string, instagram: string, google: string} $social Directory URLs.
 * @return string
 */
function dte_location_fill_empty_social_containers( $html, $social ) {
	$icons = dte_location_social_icons_markup( $social );
	if ( $icons === '' || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	foreach ( array( 'social-light', 'social-secondary' ) as $class ) {
		$open   = '<div class="' . $class . '">';
		$offset = 0;
		while ( false !== ( $at = strpos( $html, $open, $offset ) ) ) {
			$content_at = $at + strlen( $open );
			$cursor     = $content_at;
			$len        = strlen( $html );
			while ( $cursor < $len && ctype_space( $html[ $cursor ] ) ) {
				++$cursor;
			}

			// Case A: completely empty <div class="social-light"> </div>
			if ( $cursor + 6 <= $len && substr( $html, $cursor, 6 ) === '</div>' ) {
				$replacement = ' ' . $icons . ' ';
				$html        = substr( $html, 0, $content_at ) . $replacement . substr( $html, $cursor );
				$offset      = $content_at + strlen( $replacement );
				continue;
			}

			// Case B: nested <div class="wi-social-small-1"> … </div>
			$inner_open = '<div class="wi-social-small-1">';
			if ( $cursor + strlen( $inner_open ) <= $len && substr( $html, $cursor, strlen( $inner_open ) ) === $inner_open ) {
				$inner_content = $cursor + strlen( $inner_open );
				$inner_close   = strpos( $html, '</div>', $inner_content );
				if ( false === $inner_close ) {
					break;
				}
				$inner_html = substr( $html, $inner_content, $inner_close - $inner_content );
				$has_dir_social = ( false !== stripos( $inner_html, 'instagram.com' )
					|| false !== stripos( $inner_html, 'facebook.com' )
					|| false !== stripos( $inner_html, 'fa-square-facebook' )
					|| false !== stripos( $inner_html, 'fa-square-instagram' )
					|| false !== stripos( $inner_html, 'aria-label="Google Icon"' )
					|| false !== stripos( $inner_html, 'fa-google' ) );
				if ( ! $has_dir_social ) {
					if ( false !== stripos( $inner_html, '<a' ) ) {
						// Keep unrelated anchors; prepend this franchise's icons.
						$anchors = trim( preg_replace( '#^<div class="wi-social-small-1">\s*|\s*</div>$#', '', $icons ) );
						if ( $anchors === '' ) {
							$offset = $inner_close + 6;
							continue;
						}
						$replacement = ' ' . $anchors . ' ' . trim( $inner_html ) . ' ';
						$html        = substr( $html, 0, $inner_content ) . $replacement . substr( $html, $inner_close );
						$offset      = $inner_content + strlen( $replacement );
					} else {
						$after_inner = $inner_close + 6;
						while ( $after_inner < $len && ctype_space( $html[ $after_inner ] ) ) {
							++$after_inner;
						}
						$replacement = ' ' . $icons . ' ';
						$html        = substr( $html, 0, $content_at ) . $replacement . substr( $html, $after_inner );
						$offset      = $content_at + strlen( $replacement );
					}
					continue;
				}
			}

			$offset = $content_at + 1;
		}
	}

	return $html;
}

/**
 * If the directory has a Google Business Profile URL but the social row has no
 * Google icon yet, append one inside each wi-social-small-1 block.
 *
 * @param string $html Page HTML.
 * @param string $url  Directory Google URL.
 * @return string
 */
function dte_location_ensure_google_icon( $html, $url ) {
	$url = trim( (string) $url );
	if ( $url === '' || ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( false !== stripos( $html, 'aria-label="Google Icon"' ) ) {
		return $html;
	}

	$safe = esc_url( $url );
	if ( $safe === '' ) {
		return $html;
	}
	$anchor = '<a class="item " href="' . $safe . '" rel="nofollow" target="_blank" aria-label="Google Icon"> <i class="fab fa-google"></i> </a>';

	$open   = '<div class="wi-social-small-1">';
	$offset = 0;
	while ( false !== ( $at = strpos( $html, $open, $offset ) ) ) {
		$content_at = $at + strlen( $open );
		$close_at   = strpos( $html, '</div>', $content_at );
		if ( false === $close_at ) {
			break;
		}
		$inner = substr( $html, $content_at, $close_at - $content_at );
		// Only touch social icon rows (FB/IG present), not unrelated widgets.
		if ( false === stripos( $inner, 'fa-square-facebook' )
			&& false === stripos( $inner, 'fa-square-instagram' )
			&& false === stripos( $inner, 'facebook.com' )
			&& false === stripos( $inner, 'instagram.com' ) ) {
			$offset = $close_at + 6;
			continue;
		}
		$replacement = rtrim( $inner ) . ' ' . $anchor . ' ';
		$html        = substr( $html, 0, $content_at ) . $replacement . substr( $html, $close_at );
		$offset      = $content_at + strlen( $replacement );
	}

	return $html;
}

/**
 * Point Google icon anchors at this franchise's Business Profile URL.
 *
 * @param string $html Page HTML.
 * @param string $url  Directory Google Business Profile URL, or empty to hide.
 * @return string
 */
function dte_location_rewrite_google_anchors( $html, $url ) {
	$url = trim( (string) $url );
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// Prefer anchors that look like the social Google icon (aria-label).
	$pattern = '#<a\\b[^>]*aria-label=(["\\\'])Google Icon\\1[^>]*>.*?</a>#is';
	$updated = preg_replace_callback(
		$pattern,
		static function ( $match ) use ( $url ) {
			if ( $url === '' ) {
				return '';
			}
			$safe = esc_url( $url );
			if ( $safe === '' ) {
				return '';
			}
			$out = preg_replace( '#href=(["\\\'])[^"\\\']*\\1#i', 'href="' . $safe . '"', $match[0], 1 );
			return is_string( $out ) ? $out : $match[0];
		},
		$html
	);

	if ( ! is_string( $updated ) ) {
		return $html;
	}

	// Also catch Google icons that use fab fa-google without aria-label.
	$pattern2 = '#<a\\b[^>]*href=(["\\\'])(https?://(?:(?:www\\.)?(?:google\\.com|maps\\.google\\.com|share\\.google)|(?:maps\\.app\\.goo\\.gl|g\\.page))/[^"\\\']*)\\1[^>]*>\\s*<i\\b[^>]*\\bfa(?:b)?\\s+fa-google[^<]*></i>\\s*</a>#is';
	$updated2 = preg_replace_callback(
		$pattern2,
		static function ( $match ) use ( $url ) {
			if ( $url === '' ) {
				return '';
			}
			$safe = esc_url( $url );
			if ( $safe === '' ) {
				return '';
			}
			$out = preg_replace( '#href=(["\\\'])[^"\\\']*\\1#i', 'href="' . $safe . '"', $match[0], 1 );
			return is_string( $out ) ? $out : $match[0];
		},
		$updated
	);

	return is_string( $updated2 ) ? $updated2 : $updated;
}

/**
 * Keep LocalBusiness sameAs Instagram on this franchise (not a sibling city).
 *
 * @param string $html Page HTML.
 * @param string $url  Instagram profile URL, or empty to leave schema alone.
 * @return string
 */
function dte_location_rewrite_schema_instagram( $html, $url ) {
	$url = trim( (string) $url );
	if ( $url === '' || ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	$safe = esc_url( $url );
	if ( $safe === '' ) {
		return $html;
	}
	$safe_trim = untrailingslashit( $safe );
	$safe_slash = trailingslashit( $safe_trim );

	$updated = preg_replace_callback(
		'#https://(?:www\.)?instagram\.com/([A-Za-z0-9._]+)/?#',
		static function ( $match ) use ( $safe_slash, $safe_trim ) {
			$handle = strtolower( $match[1] );
			if ( in_array( $handle, array( 'p', 'reel', 'reels', 'tv', 'stories', 'explore', 'accounts' ), true ) ) {
				return $match[0];
			}
			// Preserve trailing-slash style used in the match.
			return substr( $match[0], -1 ) === '/' ? $safe_slash : $safe_trim;
		},
		$html
	);

	return is_string( $updated ) ? $updated : $html;
}

/**
 * Rewrite or remove profile <a> tags for one network.
 *
 * @param string $html    Page HTML.
 * @param string $network facebook or instagram.
 * @param string $url     Directory URL, or empty to hide.
 * @return string
 */
function dte_location_rewrite_network_anchors( $html, $network, $url ) {
	$network = strtolower( $network );
	$host    = $network === 'facebook' ? 'facebook\\.com' : 'instagram\\.com';
	$skip    = $network === 'facebook'
		? '#/(?:tr|sharer|share\\.php|dialog|plugins|events)(?:/|$|\?)#'
		: '#/(?:p|reel|reels|tv|stories)/#';

	$pattern = '#<a\\b[^>]*href=(["\\\'])(https?://(?:www\\.)?' . $host . '/[^"\\\']*)\\1[^>]*>.*?</a>#is';
	$updated = preg_replace_callback(
		$pattern,
		function ( $match ) use ( $url, $skip ) {
			$href = html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' );
			$path = (string) wp_parse_url( $href, PHP_URL_PATH );
			if ( $path !== '' && preg_match( $skip, $path ) ) {
				return $match[0];
			}
			if ( $url === '' ) {
				return '';
			}
			$safe = esc_url( $url );
			if ( $safe === '' ) {
				return '';
			}
			$out = preg_replace( '#href=(["\\\'])[^"\\\']*\\1#i', 'href="' . $safe . '"', $match[0], 1 );
			return is_string( $out ) ? $out : $match[0];
		},
		$html
	);

	return is_string( $updated ) ? $updated : $html;
}

/**
 * Point the gallery “See More on Instagram” button at this studio, or hide it.
 *
 * @param string $html Page HTML.
 * @param string $url  Instagram profile URL.
 * @return string
 */
function dte_location_rewrite_instagram_cta( $html, $url ) {
	$pattern = '#<a\\b[^>]*(?:title="[^"]*Instagram[^"]*"|class="btn btn-primary")[^>]*>\\s*See More on Instagram\\s*</a>#is';
	if ( $url === '' ) {
		$updated = preg_replace( $pattern, '', $html );
		return is_string( $updated ) ? $updated : $html;
	}

	$safe = esc_url( $url );
	$updated = preg_replace_callback(
		$pattern,
		function ( $match ) use ( $safe ) {
			if ( $safe === '' ) {
				return '';
			}
			if ( preg_match( '#href=#i', $match[0] ) ) {
				$out = preg_replace( '#href=(["\\\'])[^"\\\']*\\1#i', 'href="' . $safe . '"', $match[0], 1 );
				return is_string( $out ) ? $out : $match[0];
			}
			return preg_replace( '#<a\\b#i', '<a href="' . $safe . '"', $match[0], 1 );
		},
		$html
	);

	return is_string( $updated ) ? $updated : $html;
}
