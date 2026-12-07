<?php
/**
 * Franchise Facebook / Instagram URLs from the Master Franchise Directory.
 * Empty string means that network was not found — hide the icon, do not
 * fall back to HQ or another city.
 *
 * @package DogTrainingElite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Directory keyed by public slug, stored path slug, and Oak aliases.
 *
 * @return array<string, array{facebook: string, instagram: string}>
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
		),
		'huntsville-al' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehuntsville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehuntsville/',
		),
		'little-rock' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteLittleRock',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelittlerock/',
		),
		'little-rock-ar' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteLittleRock',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelittlerock/',
		),
		'gilbert' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegilbert',
			'instagram' => '',
		),
		'gilbertaz' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegilbert',
			'instagram' => '',
		),
		'mesa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemesa',
			'instagram' => '',
		),
		'mesaaz' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemesa',
			'instagram' => '',
		),
		'phoenix' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitephoenix',
			'instagram' => 'https://www.instagram.com/dte.arizona/',
		),
		'phoenixaz' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitephoenix',
			'instagram' => 'https://www.instagram.com/dte.arizona/',
		),
		'scottsdale' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitescottsdale',
			'instagram' => '',
		),
		'scottsdale-az' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitescottsdale',
			'instagram' => '',
		),
		'los-angeles' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'west-la' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'san-francisco' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanfrancisco',
			'instagram' => 'https://www.instagram.com/dogtraintingelitesanfrancisco/',
		),
		'sanfrancisco' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanfrancisco',
			'instagram' => 'https://www.instagram.com/dogtraintingelitesanfrancisco/',
		),
		'denver' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedenver',
			'instagram' => '',
		),
		'denver-co' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedenver',
			'instagram' => '',
		),
		'colorado' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedenver',
			'instagram' => '',
		),
		'connecticut' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
		),
		'southern-connecticut' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
		),
		'southern-ct' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
		),
		'new-haven' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenewhaven/',
			'instagram' => '',
		),
		'fort-lauderdale' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebroward',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebroward/',
		),
		'broward' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebroward',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebroward/',
		),
		'broward-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebroward',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebroward/',
		),
		'panama-city' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingElitePanamaCity',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteemeraldcoast/',
		),
		'emerald-coast' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingElitePanamaCity',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteemeraldcoast/',
		),
		'emeraldcoast' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingElitePanamaCity',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteemeraldcoast/',
		),
		'jacksonville' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefirstcoast/',
		),
		'first-coast' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefirstcoast/',
		),
		'tampa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
		),
		'greater-tampa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
		),
		'greater-tampa-south-hillsborough' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
		),
		'south-hillsborough' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
		),
		'west-tampa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatertampa',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreatertampa/',
		),
		'north-orlando' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthorlando',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthorlando/',
		),
		'orlando' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteorlando/',
		),
		'orlando-fl' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteorlando/',
		),
		'palm-beach-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepalmbeach/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepalmbeach/',
		),
		'west-palm-beach' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepalmbeach/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepalmbeach/',
		),
		'palmbeach' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepalmbeach/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepalmbeach/',
		),
		'sarasota' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
		),
		'southwest-florida' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
		),
		'swfl' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
		),
		'venice' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
		),
		'sarasota-venice' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestflorida',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswflorida/',
		),
		'st-petersburg' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitestpetersburg/',
		),
		'st-petersburg-fl' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitestpetersburg/',
		),
		'suncoast' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesuncoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesuncoast/',
		),
		'port-st-lucie' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetreasurecoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetreasurecoast/',
		),
		'treasure-coast' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetreasurecoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetreasurecoast/',
		),
		'treasurecoast' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetreasurecoast',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetreasurecoast/',
		),
		'augusta' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteAugusta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteaugusta/',
		),
		'augusta-ga' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteAugusta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteaugusta/',
		),
		'atlanta' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
		),
		'northeast-atlanta' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
		),
		'cobb-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
		),
		'cobbcounty' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastatlanta',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneatlanta/',
		),
		'savannah' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesavannah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesavannah/',
		),
		'savannah-ga' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesavannah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesavannah/',
		),
		'des-moines' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'des-moines-ia' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'chicago' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteChicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechicago/',
		),
		'chitown' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteChicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechicago/',
		),
		'chi-town' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteChicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechicago/',
		),
		'chicagoland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechicagoland',
			'instagram' => '',
		),
		'chicagoland-north' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechicagoland',
			'instagram' => '',
		),
		'naperville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesternchicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewesternchicago/',
		),
		'naperville-il' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesternchicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewesternchicago/',
		),
		'western-chicago' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesternchicago',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewesternchicago/',
		),
		'carmel-fishers' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'carmel' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'fishers' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'carmel-fishers-in' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'indianapolis' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteindianapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteindianapolis/',
		),
		'indianapolis-in' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteindianapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteindianapolis/',
		),
		'south-bend' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemichiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemichiana/',
		),
		'michiana' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemichiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemichiana/',
		),
		'fort-wayne' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortwayne',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneindiana/',
		),
		'fort-wayne-in' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortwayne',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneindiana/',
		),
		'northeast-indiana' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortwayne',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteneindiana/',
		),
		'kentuckiana' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKentuckiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekentuckiana/',
		),
		'kentuckiana-ky' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKentuckiana',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekentuckiana/',
		),
		'lexington' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelexington',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelexington/',
		),
		'central-kentucky' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelexington',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelexington/',
		),
		'louisville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelouisville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelouisville/',
		),
		'louisville-ky' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelouisville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelouisville/',
		),
		'bristol-plymouth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebristolplymouth',
			'instagram' => 'https://www.instagram.com/dte_bristolplymouth/',
		),
		'annapolis' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteannapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteannapolis/',
		),
		'annapolis-md' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteannapolis',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteannapolis/',
		),
		'baltimore' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebaltimore',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebaltimore/',
		),
		'baltimore-md' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitebaltimore',
			'instagram' => 'https://www.instagram.com/dogtrainingelitebaltimore/',
		),
		'central-maryland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralmaryland',
			'instagram' => '',
		),
		'howard-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralmaryland',
			'instagram' => '',
		),
		'howard-and-anne-arundel-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralmaryland',
			'instagram' => '',
		),
		'montgomery-county' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'montgomery' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'traverse-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthmichigan/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthmichigan/',
		),
		'northern-michigan' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthmichigan/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthmichigan/',
		),
		'metro-detroit' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesoutheastmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesoutheastmi/',
		),
		'southeast-michigan' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesoutheastmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesoutheastmi/',
		),
		'grand-rapids' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestmichigan/',
		),
		'west-michigan' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestmichigan',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestmichigan/',
		),
		'minneapolis' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetwincities',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetwincities/',
		),
		'twin-cities' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitetwincities',
			'instagram' => 'https://www.instagram.com/dogtrainingelitetwincities/',
		),
		'kansas-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekansascitysouth',
			'instagram' => 'https://www.instagram.com/dog_training_elite_kansas_city/',
		),
		'kansas-city-south' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekansascitysouth',
			'instagram' => 'https://www.instagram.com/dog_training_elite_kansas_city/',
		),
		'springfield' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'springfield-mo' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'st-louis' => array(
			'facebook'  => 'https://www.facebook.com/dte.STL',
			'instagram' => 'https://www.instagram.com/dte.stl/',
		),
		'stlouis' => array(
			'facebook'  => 'https://www.facebook.com/dte.STL',
			'instagram' => 'https://www.instagram.com/dte.stl/',
		),
		'asheville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteasheville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteasheville/',
		),
		'asheville-nc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteasheville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteasheville/',
		),
		'charlotte' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecharlotte',
			'instagram' => 'https://www.instagram.com/dte_charlotte/',
		),
		'charlotte-nc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecharlotte',
			'instagram' => 'https://www.instagram.com/dte_charlotte/',
		),
		'durham' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedurham',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedurham/',
		),
		'nc-triangle' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedurham',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedurham/',
		),
		'raleigh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteraleigh',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteraleigh/',
		),
		'raleigh-nc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteraleigh',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteraleigh/',
		),
		'wilmington' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteWilmington',
			'instagram' => 'https://www.instagram.com/dtewilmington/',
		),
		'wilmington-nc' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteWilmington',
			'instagram' => 'https://www.instagram.com/dtewilmington/',
		),
		'omaha' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteomaha/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteomaha/',
		),
		'omaha-ne' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteomaha/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteomaha/',
		),
		'manchester' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
		),
		'greater-new-hampshire' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
		),
		'greater-nh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
		),
		'new-hampshire' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaternewhampshire',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewhampshire/',
		),
		'bridgewater' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'northern-central-nj' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'northern-central-new-jersey' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'albuquerque' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
		),
		'nm' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
		),
		'albuquerque-santa-fe' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
		),
		'santa-fe' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteNewMexico',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenewmexico/',
		),
		'henderson' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehenderson',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehenderson/',
		),
		'henderson-nv' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehenderson',
			'instagram' => 'https://www.instagram.com/dogtrainingelitehenderson/',
		),
		'reno' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitereno',
			'instagram' => 'https://www.instagram.com/dogtrainingelitereno/',
		),
		'reno-nv' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitereno',
			'instagram' => 'https://www.instagram.com/dogtrainingelitereno/',
		),
		'las-vegas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestlasvegas',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswlasvegas/',
		),
		'southwest-las-vegas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestlasvegas',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswlasvegas/',
		),
		'sw-las-vegas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthwestlasvegas',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteswlasvegas/',
		),
		'westchester-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestchester',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestchester/',
		),
		'westchester' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestchester',
			'instagram' => 'https://www.instagram.com/dogtrainingelitewestchester/',
		),
		'columbus' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecolumbus',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecolumbus/',
		),
		'columbus-oh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecolumbus',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecolumbus/',
		),
		'cincinnati' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatercincinnati',
			'instagram' => '',
		),
		'greater-cincinnati' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatercincinnati',
			'instagram' => '',
		),
		'greater-cleveland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreatercleveland',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegcleveland/',
		),
		'cleveland' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastohio/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenortheastohio/',
		),
		'northeast-ohio' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheastohio/',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenortheastohio/',
		),
		'oklahoma-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteoklahomacity/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteoklahomacity/',
		),
		'okc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteoklahomacity/',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteoklahomacity/',
		),
		'tulsa' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'oklahoma' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'mid-oregon' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteMidOregon',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidoregon/',
		),
		'midoregon' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteMidOregon',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidoregon/',
		),
		'philadelphia' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaterphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitephiladelphia/',
		),
		'greater-philadelphia' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitegreaterphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitephiladelphia/',
		),
		'lancaster' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelancaster',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelancaster/',
		),
		'lancaster-pa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelancaster',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelancaster/',
		),
		'west-philadelphia' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemainline/',
		),
		'main-line' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewestphiladelphia',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemainline/',
		),
		'pittsburgh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepittsburgh',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepittsburgh/',
		),
		'pittsburgh-pa' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepittsburgh',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepittsburgh/',
		),
		'greater-pittsburgh' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitepittsburgh',
			'instagram' => 'https://www.instagram.com/dogtrainingelitepittsburgh/',
		),
		'rhode-island' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterhodeisland',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterhodeisland/',
		),
		'providence' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterhodeisland',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterhodeisland/',
		),
		'charleston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelowcountry',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelowcountry/',
		),
		'lowcountry' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitelowcountry',
			'instagram' => 'https://www.instagram.com/dogtrainingelitelowcountry/',
		),
		'columbia-sc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemidlandssc',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidlands_sc/',
		),
		'midlands' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemidlandssc',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidlands_sc/',
		),
		'midlands-sc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemidlandssc',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemidlands_sc/',
		),
		'greenville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteupstatesc',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteupstatesc/',
		),
		'upstate-sc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteupstatesc',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteupstatesc/',
		),
		'upstatesc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteupstatesc',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteupstatesc/',
		),
		'nashville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralnashville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecnashville/',
		),
		'central-nashville' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecentralnashville',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecnashville/',
		),
		'chattanooga' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechattanooga',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechattanooga/',
		),
		'chattanooga-tn' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitechattanooga',
			'instagram' => 'https://www.instagram.com/dogtrainingelitechattanooga/',
		),
		'clarksville' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteClarksville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteclarksville/',
		),
		'clarksville-tn' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteClarksville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteclarksville/',
		),
		'hendersonville' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegnashville/',
		),
		'murfreesboro' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemurfreesboro/',
		),
		'murfreesboro-tn' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemurfreesboro/',
		),
		'knoxville' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKnoxville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteknoxville/',
		),
		'knoxville-tn' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteKnoxville',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteknoxville/',
		),
		'austin' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteaustin',
			'instagram' => 'https://www.instagram.com/dte_austin/',
		),
		'austintx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteaustin',
			'instagram' => 'https://www.instagram.com/dte_austin/',
		),
		'corpus-christi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecoastalbend',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecoastalbend/',
		),
		'corpus-christi-tx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecoastalbend',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecoastalbend/',
		),
		'coastal-bend' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitecoastalbend',
			'instagram' => 'https://www.instagram.com/dogtrainingelitecoastalbend/',
		),
		'dallas' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
		),
		'dallas-fort-worth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
		),
		'dallas-fort-worth-tx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
		),
		'dallasfortworth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
		),
		'dfw' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitedallas',
			'instagram' => 'https://www.instagram.com/dogtrainingelitedallas/',
		),
		'fort-worth' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefortworth',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefortworth/',
		),
		'frisco' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitefrisco',
			'instagram' => 'https://www.instagram.com/dogtrainingelitefrisco/',
		),
		'hillcountry' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehillcountry',
			'instagram' => 'https://www.instagram.com/dte_hillcountry/',
		),
		'hill-country' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitehillcountry',
			'instagram' => 'https://www.instagram.com/dte_hillcountry/',
		),
		'katy' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'katy-tx' => array(
			'facebook'  => '',
			'instagram' => '',
		),
		'north-east-houston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenortheasthouston',
			'instagram' => 'https://www.instagram.com/dte_northeast_houston/',
		),
		'san-antonio' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanantonio',
			'instagram' => 'https://www.instagram.com/dog_training_elite_satx/',
		),
		'sanantonio' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesanantonio',
			'instagram' => 'https://www.instagram.com/dog_training_elite_satx/',
		),
		'south-houston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitesouthhouston',
			'instagram' => 'https://www.instagram.com/dogtrainingelitesouthhouston/',
		),
		'the-woodlands' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitethewoodlands',
			'instagram' => 'https://www.instagram.com/dogtrainingelitethewoodlands/',
		),
		'the-woodlands-tx' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitethewoodlands',
			'instagram' => 'https://www.instagram.com/dogtrainingelitethewoodlands/',
		),
		'woodlands' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitethewoodlands',
			'instagram' => 'https://www.instagram.com/dogtrainingelitethewoodlands/',
		),
		'west-houston' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitewesthouston',
			'instagram' => 'https://www.instagram.com/dte_west_houston/',
		),
		'davis-weber-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthernutah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthernutah/',
		),
		'northern-utah' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitenorthernutah',
			'instagram' => 'https://www.instagram.com/dogtrainingelitenorthernutah/',
		),
		'park-city' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteparkcity/',
		),
		'park-city-ut' => array(
			'facebook'  => '',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteparkcity/',
		),
		'salt-lake-city' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
		),
		'slc' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
		),
		'tooele-valley' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
		),
		'tooelevalley' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteut',
			'instagram' => 'https://www.instagram.com/dtesaltlake/',
		),
		'st-george' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitestgeorge',
			'instagram' => 'https://www.instagram.com/dog_training_elite_stgeorge/',
		),
		'stgeorgeut' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitestgeorge',
			'instagram' => 'https://www.instagram.com/dog_training_elite_stgeorge/',
		),
		'utah-county' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteutahcounty',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteutahcounty/',
		),
		'utahcounty' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliteutahcounty',
			'instagram' => 'https://www.instagram.com/dogtrainingeliteutahcounty/',
		),
		'richmond' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterichmond',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterichmond/',
		),
		'richmond-va' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingeliterichmond',
			'instagram' => 'https://www.instagram.com/dogtrainingeliterichmond/',
		),
		'kenosha' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekenosha',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekenosha/',
		),
		'kenosha-wi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekenosha',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekenosha/',
		),
		'kenosha-and-racine' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitekenosha',
			'instagram' => 'https://www.instagram.com/dogtrainingelitekenosha/',
		),
		'madison' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemadison',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemadison/',
		),
		'madison-wi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemadison',
			'instagram' => 'https://www.instagram.com/dogtrainingelitemadison/',
		),
		'milwaukee' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemilwaukee',
			'instagram' => 'https://www.instagram.com/dog_training_elite_milwaukee/',
		),
		'milwaukee-wi' => array(
			'facebook'  => 'https://www.facebook.com/dogtrainingelitemilwaukee',
			'instagram' => 'https://www.instagram.com/dog_training_elite_milwaukee/',
		),
		'green-bay' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteGreenBayAppleton',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreenbay/',
		),
		'northeast-wisconsin' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteGreenBayAppleton',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreenbay/',
		),
		'gb-appleton' => array(
			'facebook'  => 'https://www.facebook.com/DogTrainingEliteGreenBayAppleton',
			'instagram' => 'https://www.instagram.com/dogtrainingelitegreenbay/',
		),
	);

	return $map;
}

/**
 * Social profiles for this studio from the directory.
 *
 * @param array<string, mixed> $location Location row.
 * @return array{facebook: string, instagram: string}|null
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
			return $map[ $slug ];
		}
	}

	if ( function_exists( 'dte_shared_hubs' ) ) {
		$hubs = dte_shared_hubs();
		if ( isset( $hubs[ $public ] ) ) {
			$pick = $member !== '' ? $member : $hubs[ $public ][0];
			if ( isset( $map[ $pick ] ) ) {
				return $map[ $pick ];
			}
		}
	}

	$public = sanitize_title( (string) $public );
	if ( $public !== '' && isset( $map[ $public ] ) ) {
		return $map[ $public ];
	}

	return null;
}

/**
 * Point header/footer social icons at this franchise. Hide an icon when
 * the directory has no URL for that network.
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

	$html = dte_location_rewrite_network_anchors( $html, 'instagram', $social['instagram'] );
	$html = dte_location_rewrite_network_anchors( $html, 'facebook', $social['facebook'] );
	$html = dte_location_rewrite_instagram_cta( $html, $social['instagram'] );

	return is_string( $html ) ? $html : '';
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
