# Supabase media download status

Updated: 2026-10-15T15:45:29Z
Destination: `site/media/`

Public pages now load these files from the theme instead of Supabase, when the local file exists.

| Status | Count | Meaning |
|---|---|---|
| done | 2582 | Downloaded (or jpeg/jpg alias) and saved under `site/media/` |
| skipped | 485 | Guessed webp/png/jpeg sibling; not on Supabase |
| failed | 94 | Referenced in HTML but Supabase returned 400/404 |
| pending | 0 | Not attempted |
| **total** | **3161** | |

Row-level log: `_download-record.csv`

## Failed (not on Supabase)

- `oak/files/__instagram_assets__/central-kentucky/17878751297716305_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-kentucky/17914104668585588_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-kentucky/17938338332342296_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-kentucky/17942356724435877_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-kentucky/17993894710595289_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-ma/17964242897399071_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-ma/17993634736936799_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-ma/18018220627580297_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-ma/18227900041237788_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-maryland/17964918785220838_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-maryland/17966980766133160_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/central-maryland/17980760531102001_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/columbus-oh/17985350443900763_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/dfw/17887448135806175_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/dfw/17979533912116951_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/dfw/17997069937964679_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-nashville/17852507186806355_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-nashville/17982862747621236_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-nashville/17985762149017099_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-nh/17957650037540931_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-nh/18008559940732937_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-pittsburgh/17842675104011688_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-pittsburgh/17960611553398343_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-pittsburgh/17970224351426787_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-pittsburgh/17979937262091270_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-pittsburgh/18038041309492641_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/greater-pittsburgh/18250109827167307_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/indianapolis-in/17973803738398772_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/indianapolis-in/18000052837849408_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/indianapolis-in/18053899828426326_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/lancaster-pa/17997737695800145_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/lancaster-pa/18012057481710590_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/louisville-ky/17928448556555379_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/louisville-ky/17932604099553743_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/louisville-ky/17991580588552630_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/louisville-ky/18000535417531088_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/louisville-ky/18008314204512190_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/louisville-ky/18205131403213941_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/michiana/17988448385158694_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/midlands-sc/17978930897362239_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/midlands-sc/18001532149786062_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/midlands-sc/18009687796778868_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/milwaukee-wi/17901290342744843_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/milwaukee-wi/18042982825476360_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/milwaukee-wi/18371419573033112_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/northern-michigan/18045061360437419_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/northern-michigan/18345889084064885_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/northern-utah/17872685378940956_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/northern-utah/17985598412195519_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/northern-utah/17986142876492305_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/17882615792672466_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/17890226009627006_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/17911140335379634_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/17928085646454208_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/17932869356311203_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/17975114359672043_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/omaha-ne/18325253017011029_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/palmbeach/17865101672940359_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/park-city-ut/17993643992021621_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/17857639904971239_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/17882197763779071_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/17960644160361736_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/17984720335757172_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/17989368370905499_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/18257571076157020_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/stgeorgeut/18270864547112645_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/17859789536934817_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/17892575492777207_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/17902727120736669_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/17960478920400828_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/18000114235763237_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/18013676602630604_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/18284934430184237_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/upstatesc/18373210768029044_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/utahcounty/17846795285996542_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/utahcounty/17859884549973331_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/utahcounty/17984702924036493_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/17865767454169358_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/17895006042010827_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/17899204025938622_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/18019634846174297_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/18068889307554748_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/18130308970342477_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/18327732775122923_image.jpg` — HTTP 400
- `oak/files/__instagram_assets__/wilmington-nc/18415175788070065_image.jpg` — HTTP 400
- `oak/files/blog/desensitizing-your-service-dog-4.jpeg` — HTTP 400
- `oak/files/blog/desensitizing-your-service-dog-4.jpg` — HTTP 400
- `oak/files/images/team/locations/denver/denise.jpeg` — HTTP 400
- `oak/files/images/team/locations/denver/denise.jpg` — HTTP 400
- `oak/files/images/team/locations/denver/gray-denver.jpeg` — HTTP 400
- `oak/files/images/team/locations/denver/gray-denver.jpg` — HTTP 400
- `oak/files/logos/insignia-white.svg` — HTTP 400
- `oak/files/review-badges/review-us-on-facebook.jpg` — HTTP 400
- `oak/files/review-badges/review-us-on-google.jpg` — HTTP 400
