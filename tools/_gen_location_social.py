# One-shot generator. Source: Master Franchise Directory spreadsheet.
from pathlib import Path

# Each row: extra slug keys, facebook, instagram (empty = hide that icon).
ROWS = [
    (["huntsville", "huntsville-al"], "https://www.facebook.com/dogtrainingelitehuntsville", "https://www.instagram.com/dogtrainingelitehuntsville/"),
    (["little-rock", "little-rock-ar"], "https://www.facebook.com/DogTrainingEliteLittleRock", "https://www.instagram.com/dogtrainingelitelittlerock/"),
    (["gilbert", "gilbertaz"], "https://www.facebook.com/dogtrainingelitegilbert", ""),
    (["mesa", "mesaaz"], "https://www.facebook.com/dogtrainingelitemesa", ""),
    (["phoenix", "phoenixaz"], "https://www.facebook.com/dogtrainingelitephoenix", "https://www.instagram.com/dte.arizona/"),
    (["scottsdale", "scottsdale-az"], "https://www.facebook.com/dogtrainingelitescottsdale", ""),
    (["los-angeles", "west-la"], "", ""),
    (["san-francisco", "sanfrancisco"], "https://www.facebook.com/dogtrainingelitesanfrancisco", "https://www.instagram.com/dogtraintingelitesanfrancisco/"),
    (["denver", "denver-co", "colorado"], "https://www.facebook.com/dogtrainingelitedenver", ""),
    (["connecticut", "southern-connecticut", "southern-ct", "new-haven"], "https://www.facebook.com/dogtrainingelitenewhaven/", ""),
    (["fort-lauderdale", "broward", "broward-county"], "https://www.facebook.com/dogtrainingelitebroward", "https://www.instagram.com/dogtrainingelitebroward/"),
    (["panama-city", "emerald-coast", "emeraldcoast"], "https://www.facebook.com/DogTrainingElitePanamaCity", "https://www.instagram.com/dogtrainingeliteemeraldcoast/"),
    (["jacksonville", "first-coast"], "", "https://www.instagram.com/dogtrainingelitefirstcoast/"),
    (["tampa", "greater-tampa", "greater-tampa-south-hillsborough", "south-hillsborough", "west-tampa"], "https://www.facebook.com/dogtrainingelitegreatertampa", "https://www.instagram.com/dogtrainingelitegreatertampa/"),
    (["north-orlando"], "https://www.facebook.com/dogtrainingelitenorthorlando", "https://www.instagram.com/dogtrainingelitenorthorlando/"),
    (["orlando", "orlando-fl"], "", "https://www.instagram.com/dogtrainingeliteorlando/"),
    (["palm-beach-county", "west-palm-beach", "palmbeach"], "https://www.facebook.com/dogtrainingelitepalmbeach/", "https://www.instagram.com/dogtrainingelitepalmbeach/"),
    (["sarasota", "southwest-florida", "swfl", "venice", "sarasota-venice"], "https://www.facebook.com/dogtrainingelitesouthwestflorida", "https://www.instagram.com/dogtrainingeliteswflorida/"),
    (["st-petersburg", "st-petersburg-fl"], "", "https://www.instagram.com/dogtrainingelitestpetersburg/"),
    (["suncoast"], "https://www.facebook.com/dogtrainingelitesuncoast", "https://www.instagram.com/dogtrainingelitesuncoast/"),
    (["port-st-lucie", "treasure-coast", "treasurecoast"], "https://www.facebook.com/dogtrainingelitetreasurecoast", "https://www.instagram.com/dogtrainingelitetreasurecoast/"),
    (["augusta", "augusta-ga"], "https://www.facebook.com/DogTrainingEliteAugusta", "https://www.instagram.com/dogtrainingeliteaugusta/"),
    (["atlanta", "northeast-atlanta", "cobb-county", "cobbcounty"], "https://www.facebook.com/dogtrainingelitenortheastatlanta", "https://www.instagram.com/dogtrainingeliteneatlanta/"),
    (["savannah", "savannah-ga"], "https://www.facebook.com/dogtrainingelitesavannah", "https://www.instagram.com/dogtrainingelitesavannah/"),
    (["des-moines", "des-moines-ia"], "", ""),
    (["chicago", "chitown", "chi-town"], "https://www.facebook.com/DogTrainingEliteChicago", "https://www.instagram.com/dogtrainingelitechicago/"),
    (["chicagoland", "chicagoland-north"], "https://www.facebook.com/dogtrainingelitechicagoland", ""),
    (["naperville", "naperville-il", "western-chicago"], "https://www.facebook.com/dogtrainingelitewesternchicago", "https://www.instagram.com/dogtrainingelitewesternchicago/"),
    (["carmel-fishers", "carmel", "fishers", "carmel-fishers-in"], "", ""),
    (["indianapolis", "indianapolis-in"], "https://www.facebook.com/dogtrainingeliteindianapolis", "https://www.instagram.com/dogtrainingeliteindianapolis/"),
    (["south-bend", "michiana"], "https://www.facebook.com/dogtrainingelitemichiana", "https://www.instagram.com/dogtrainingelitemichiana/"),
    (["fort-wayne", "fort-wayne-in", "northeast-indiana"], "https://www.facebook.com/dogtrainingelitefortwayne", "https://www.instagram.com/dogtrainingeliteneindiana/"),
    (["kentuckiana", "kentuckiana-ky"], "https://www.facebook.com/DogTrainingEliteKentuckiana", "https://www.instagram.com/dogtrainingelitekentuckiana/"),
    (["lexington", "central-kentucky"], "https://www.facebook.com/dogtrainingelitelexington", "https://www.instagram.com/dogtrainingelitelexington/"),
    (["louisville", "louisville-ky"], "https://www.facebook.com/dogtrainingelitelouisville", "https://www.instagram.com/dogtrainingelitelouisville/"),
    # /boston hub + South Boston (southie) share Bristol–Plymouth profiles.
    (["bristol-plymouth", "boston", "southie", "south-boston"], "https://www.facebook.com/dogtrainingelitebristolplymouth", "https://www.instagram.com/dte_bristolplymouth/"),
    (["annapolis", "annapolis-md"], "https://www.facebook.com/dogtrainingeliteannapolis", "https://www.instagram.com/dogtrainingeliteannapolis/"),
    (["baltimore", "baltimore-md"], "https://www.facebook.com/dogtrainingelitebaltimore", "https://www.instagram.com/dogtrainingelitebaltimore/"),
    (["central-maryland", "howard-county", "howard-and-anne-arundel-county"], "https://www.facebook.com/dogtrainingelitecentralmaryland", ""),
    (["montgomery-county", "montgomery"], "", ""),
    (["traverse-city", "northern-michigan"], "https://www.facebook.com/dogtrainingelitenorthmichigan/", "https://www.instagram.com/dogtrainingelitenorthmichigan/"),
    (["metro-detroit", "southeast-michigan"], "https://www.facebook.com/dogtrainingelitesoutheastmichigan", "https://www.instagram.com/dogtrainingelitesoutheastmi/"),
    (["grand-rapids", "west-michigan"], "https://www.facebook.com/dogtrainingelitewestmichigan", "https://www.instagram.com/dogtrainingelitewestmichigan/"),
    (["minneapolis", "twin-cities"], "https://www.facebook.com/dogtrainingelitetwincities", "https://www.instagram.com/dogtrainingelitetwincities/"),
    (["kansas-city", "kansas-city-south"], "https://www.facebook.com/dogtrainingelitekansascitysouth", "https://www.instagram.com/dog_training_elite_kansas_city/"),
    (["springfield", "springfield-mo"], "", ""),
    (["st-louis", "stlouis"], "https://www.facebook.com/dte.STL", "https://www.instagram.com/dte.stl/"),
    (["asheville", "asheville-nc"], "https://www.facebook.com/dogtrainingeliteasheville", "https://www.instagram.com/dogtrainingeliteasheville/"),
    (["charlotte", "charlotte-nc"], "https://www.facebook.com/dogtrainingelitecharlotte", "https://www.instagram.com/dte_charlotte/"),
    (["durham", "nc-triangle"], "https://www.facebook.com/dogtrainingelitedurham", "https://www.instagram.com/dogtrainingelitedurham/"),
    (["raleigh", "raleigh-nc"], "https://www.facebook.com/dogtrainingeliteraleigh", "https://www.instagram.com/dogtrainingeliteraleigh/"),
    (["wilmington", "wilmington-nc"], "https://www.facebook.com/DogTrainingEliteWilmington", "https://www.instagram.com/dtewilmington/"),
    (["omaha", "omaha-ne"], "https://www.facebook.com/dogtrainingeliteomaha/", "https://www.instagram.com/dogtrainingeliteomaha/"),
    (["manchester", "greater-new-hampshire", "greater-nh", "new-hampshire"], "https://www.facebook.com/dogtrainingelitegreaternewhampshire", "https://www.instagram.com/dogtrainingelitenewhampshire/"),
    (["bridgewater", "northern-central-nj", "northern-central-new-jersey"], "", ""),
    (["albuquerque", "nm", "albuquerque-santa-fe", "santa-fe"], "https://www.facebook.com/DogTrainingEliteNewMexico", "https://www.instagram.com/dogtrainingelitenewmexico/"),
    (["henderson", "henderson-nv"], "https://www.facebook.com/dogtrainingelitehenderson", "https://www.instagram.com/dogtrainingelitehenderson/"),
    (["reno", "reno-nv"], "https://www.facebook.com/dogtrainingelitereno", "https://www.instagram.com/dogtrainingelitereno/"),
    (["las-vegas", "southwest-las-vegas", "sw-las-vegas"], "https://www.facebook.com/dogtrainingelitesouthwestlasvegas", "https://www.instagram.com/dogtrainingeliteswlasvegas/"),
    (["westchester-county", "westchester"], "https://www.facebook.com/dogtrainingelitewestchester", "https://www.instagram.com/dogtrainingelitewestchester/"),
    (["columbus", "columbus-oh"], "https://www.facebook.com/dogtrainingelitecolumbus", "https://www.instagram.com/dogtrainingelitecolumbus/"),
    (["cincinnati", "greater-cincinnati"], "https://www.facebook.com/dogtrainingelitegreatercincinnati", ""),
    (["greater-cleveland"], "https://www.facebook.com/dogtrainingelitegreatercleveland", "https://www.instagram.com/dogtrainingelitegcleveland/"),
    (["cleveland", "northeast-ohio"], "https://www.facebook.com/dogtrainingelitenortheastohio/", "https://www.instagram.com/dogtrainingelitenortheastohio/"),
    (["oklahoma-city", "okc"], "https://www.facebook.com/dogtrainingeliteoklahomacity/", "https://www.instagram.com/dogtrainingeliteoklahomacity/"),
    (["tulsa", "oklahoma"], "", ""),
    (["mid-oregon", "midoregon"], "https://www.facebook.com/dogtrainingeliteMidOregon", "https://www.instagram.com/dogtrainingelitemidoregon/"),
    (["philadelphia", "greater-philadelphia"], "https://www.facebook.com/dogtrainingelitegreaterphiladelphia", "https://www.instagram.com/dogtrainingelitephiladelphia/"),
    (["lancaster", "lancaster-pa"], "https://www.facebook.com/dogtrainingelitelancaster", "https://www.instagram.com/dogtrainingelitelancaster/"),
    (["west-philadelphia", "main-line"], "https://www.facebook.com/dogtrainingelitewestphiladelphia", "https://www.instagram.com/dogtrainingelitemainline/"),
    (["pittsburgh", "pittsburgh-pa", "greater-pittsburgh"], "https://www.facebook.com/dogtrainingelitepittsburgh", "https://www.instagram.com/dogtrainingelitepittsburgh/"),
    (["rhode-island", "providence"], "https://www.facebook.com/dogtrainingeliterhodeisland", "https://www.instagram.com/dogtrainingeliterhodeisland/"),
    (["charleston", "lowcountry"], "https://www.facebook.com/dogtrainingelitelowcountry", "https://www.instagram.com/dogtrainingelitelowcountry/"),
    (["columbia-sc", "midlands", "midlands-sc"], "https://www.facebook.com/dogtrainingelitemidlandssc", "https://www.instagram.com/dogtrainingelitemidlands_sc/"),
    (["greenville", "upstate-sc", "upstatesc"], "https://www.facebook.com/dogtrainingeliteupstatesc", "https://www.instagram.com/dogtrainingeliteupstatesc/"),
    (["nashville", "central-nashville"], "https://www.facebook.com/dogtrainingelitecentralnashville", "https://www.instagram.com/dogtrainingelitecnashville/"),
    (["chattanooga", "chattanooga-tn"], "https://www.facebook.com/dogtrainingelitechattanooga", "https://www.instagram.com/dogtrainingelitechattanooga/"),
    (["clarksville", "clarksville-tn"], "https://www.facebook.com/DogTrainingEliteClarksville", "https://www.instagram.com/dogtrainingeliteclarksville/"),
    (["hendersonville"], "", "https://www.instagram.com/dogtrainingelitegnashville/"),
    (["murfreesboro", "murfreesboro-tn"], "", "https://www.instagram.com/dogtrainingelitemurfreesboro/"),
    (["knoxville", "knoxville-tn"], "https://www.facebook.com/DogTrainingEliteKnoxville", "https://www.instagram.com/dogtrainingeliteknoxville/"),
    (["austin", "austintx"], "https://www.facebook.com/dogtrainingeliteaustin", "https://www.instagram.com/dte_austin/"),
    (["corpus-christi", "corpus-christi-tx", "coastal-bend"], "https://www.facebook.com/dogtrainingelitecoastalbend", "https://www.instagram.com/dogtrainingelitecoastalbend/"),
    (["dallas", "dallas-fort-worth", "dallas-fort-worth-tx", "dallasfortworth", "dfw"], "https://www.facebook.com/dogtrainingelitedallas", "https://www.instagram.com/dogtrainingelitedallas/"),
    (["fort-worth"], "https://www.facebook.com/dogtrainingelitefortworth", "https://www.instagram.com/dogtrainingelitefortworth/"),
    (["frisco"], "https://www.facebook.com/dogtrainingelitefrisco", "https://www.instagram.com/dogtrainingelitefrisco/"),
    (["hillcountry", "hill-country"], "https://www.facebook.com/dogtrainingelitehillcountry", "https://www.instagram.com/dte_hillcountry/"),
    (["katy", "katy-tx"], "", ""),
    (["north-east-houston"], "https://www.facebook.com/dogtrainingelitenortheasthouston", "https://www.instagram.com/dte_northeast_houston/"),
    (["san-antonio", "sanantonio"], "https://www.facebook.com/dogtrainingelitesanantonio", "https://www.instagram.com/dog_training_elite_satx/"),
    (["south-houston"], "https://www.facebook.com/dogtrainingelitesouthhouston", "https://www.instagram.com/dogtrainingelitesouthhouston/"),
    (["the-woodlands", "the-woodlands-tx", "woodlands"], "https://www.facebook.com/dogtrainingelitethewoodlands", "https://www.instagram.com/dogtrainingelitethewoodlands/"),
    (["west-houston"], "https://www.facebook.com/dogtrainingelitewesthouston", "https://www.instagram.com/dte_west_houston/"),
    (["davis-weber-county", "northern-utah"], "https://www.facebook.com/dogtrainingelitenorthernutah", "https://www.instagram.com/dogtrainingelitenorthernutah/"),
    (["park-city", "park-city-ut"], "", "https://www.instagram.com/dogtrainingeliteparkcity/"),
    (["salt-lake-city", "slc", "tooele-valley", "tooelevalley"], "https://www.facebook.com/dogtrainingeliteut", "https://www.instagram.com/dtesaltlake/"),
    (["st-george", "stgeorgeut"], "https://www.facebook.com/dogtrainingelitestgeorge", "https://www.instagram.com/dog_training_elite_stgeorge/"),
    (["utah-county", "utahcounty"], "https://www.facebook.com/dogtrainingeliteutahcounty", "https://www.instagram.com/dogtrainingeliteutahcounty/"),
    (["richmond", "richmond-va"], "https://www.facebook.com/dogtrainingeliterichmond", "https://www.instagram.com/dogtrainingeliterichmond/"),
    (["kenosha", "kenosha-wi", "kenosha-and-racine"], "https://www.facebook.com/dogtrainingelitekenosha", "https://www.instagram.com/dogtrainingelitekenosha/"),
    (["madison", "madison-wi"], "https://www.facebook.com/dogtrainingelitemadison", "https://www.instagram.com/dogtrainingelitemadison/"),
    (["milwaukee", "milwaukee-wi"], "https://www.facebook.com/dogtrainingelitemilwaukee", "https://www.instagram.com/dog_training_elite_milwaukee/"),
    (["green-bay", "northeast-wisconsin", "gb-appleton"], "https://www.facebook.com/DogTrainingEliteGreenBayAppleton", "https://www.instagram.com/dogtrainingelitegreenbay/"),
]

seen = {}
dups = []
for keys, fb, ig in ROWS:
    for k in keys:
        if k in seen:
            dups.append((k, seen[k], keys[0]))
        seen[k] = keys[0]
if dups:
    raise SystemExit("duplicate keys: " + repr(dups))

lines = []
for keys, fb, ig in ROWS:
    php_fb = fb.replace("\\", "\\\\").replace("'", "\\'")
    php_ig = ig.replace("\\", "\\\\").replace("'", "\\'")
    for k in keys:
        lines.append(f"\t\t'{k}' => array(\n\t\t\t'facebook'  => '{php_fb}',\n\t\t\t'instagram' => '{php_ig}',\n\t\t),")

body = "\n".join(lines)

php = r'''<?php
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
''' + body + r'''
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
		? '#/(?:tr|sharer|share\\.php|dialog|plugins|events)(?:/|$|\\?)#'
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
'''

root = Path(r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite")
for dest in (root / "inc" / "location-social.php", root / "clean_theme" / "inc" / "location-social.php"):
    dest.write_text(php, encoding="utf-8", newline="\n")
    print("wrote", dest, "bytes", dest.stat().st_size)
print("franchises", len(ROWS), "keys", len(seen))
