# Localhost check of the 1,316 missing city URLs

Checked every URL in `tools/prod-staging-absent-urls.txt` on `http://localhost`. These are the city URLs that exist on https://dogtrainingelite.com and return 404 on the staging host.

**Result: all 1,316 now behave like the live site. None return 404.**

| Result | Count | What it means |
| --- | ---: | --- |
| City page | 1,297 | Localhost serves the live city page: title, “Services in {City}” heading, trainers, programs, reviews, gallery, and process. |
| Same redirect as live | 19 | The live site does not keep a page at that URL. Localhost redirects to the same place. |
| Broken | 0 | No 404s, no studio-homepage stand-ins, no unstyled pages left in this list. |

The line-by-line result is in `tools/local-absent-check.jsonl`.

## What was wrong, and what changed

Two kinds of URLs were not a copy of live.

1. **Live redirects.** Eleven Atlanta neighborhood URLs send people to `/atlanta`. Cedar Park, Lake View, Bedford, Port O’Connor, Highlands, Winter Park, Chester County, and Pasco County send people to that studio’s Cities We Serve index. Localhost had been showing the studio homepage at the original URL, and the layout was unstyled. Those URLs now redirect to the same path the live site uses.

2. **One city page that fell back to an old saved copy.** `/kentuckiana/cities-we-serve/saint-francis-ky` briefly served an old optimized file, so the design broke. It now serves the live Saint Francis page. Checked in the browser: navy header, hero “Services in Saint Francis, KY”, and the same sections as production.

The city pages use the live page source with the normal Oak stylesheets (version 3.302), so the layout matches the other city pages such as Killeen and Boulder.

## Redirects that match live

| Local URL | Redirects to |
| --- | --- |
| `/atlanta/cities-we-serve/dog-training-kennesaw` | `/atlanta` |
| `/atlanta/cities-we-serve/dog-training-marietta` | `/atlanta` |
| `/atlanta/cities-we-serve/dog-training-milton` | `/atlanta` |
| `/atlanta/cities-we-serve/dog-training-north-atlanta` | `/atlanta` |
| `/atlanta/cities-we-serve/dog-training-powder-springs` | `/atlanta` |
| `/atlanta/cities-we-serve/dog-training-roswell` | `/atlanta` |
| `/atlanta/cities-we-serve/dog-training-smyrna` | `/atlanta` |
| `/atlanta/cities-we-serve/lithia-springs` | `/atlanta` |
| `/atlanta/cities-we-serve/mableton` | `/atlanta` |
| `/atlanta/cities-we-serve/temple` | `/atlanta` |
| `/atlanta/cities-we-serve/winston` | `/atlanta` |
| `/austin/cities-we-serve/cedar-park-dog-trainer` | `/austin/cities-we-serve` |
| `/chicago/cities-we-serve/lake-view` | `/chicago/cities-we-serve` |
| `/cleveland/cities-we-serve/dog-training-bedford` | `/cleveland/cities-we-serve` |
| `/corpus-christi/cities-we-serve/port-o'connor` | `/corpus-christi/cities-we-serve` |
| `/houston/cities-we-serve/dog-trainer-highlands` | `/houston/cities-we-serve` |
| `/orlando/cities-we-serve/dog-training-winter-park` | `/orlando/cities-we-serve` |
| `/philadelphia/cities-we-serve/dog-training-chester-county` | `/philadelphia/cities-we-serve` |
| `/tampa/cities-we-serve/dog-training-pasco-county` | `/tampa/cities-we-serve` |

Each of these was compared with the live `Location` header.

## Pages by studio

All 67 studios in the list respond. The number is how many of that studio’s missing city URLs were checked.

| Studio | URLs | Studio | URLs |
| --- | ---: | --- | ---: |
| annapolis | 8 | los-angeles | 31 |
| asheville | 10 | louisville | 16 |
| atlanta | 18 | madison | 29 |
| augusta | 2 | manchester | 4 |
| austin | 77 | mesa | 3 |
| baltimore | 7 | metro-detroit | 8 |
| boston | 58 | mid-oregon | 29 |
| charleston | 41 | milwaukee | 27 |
| charlotte | 17 | minneapolis | 32 |
| chattanooga | 4 | montgomery-county | 4 |
| chicago | 65 | naperville | 12 |
| cincinnati | 15 | oklahoma-city | 5 |
| cleveland | 101 | orlando | 20 |
| columbia-sc | 14 | palm-beach-county | 28 |
| columbus | 34 | panama-city | 15 |
| connecticut | 33 | park-city | 2 |
| corpus-christi | 18 | philadelphia | 3 |
| dallas | 13 | phoenix | 14 |
| davis-weber-county | 17 | port-st-lucie | 3 |
| des-moines | 5 | providence | 15 |
| durham | 2 | raleigh | 4 |
| fort-lauderdale | 4 | richmond | 5 |
| fort-worth | 18 | salt-lake-city | 4 |
| frisco | 10 | san-antonio | 6 |
| gilbert | 5 | sarasota | 31 |
| grand-rapids | 10 | savannah | 19 |
| greenville | 26 | scottsdale | 3 |
| houston | 44 | st-george | 9 |
| howard-county | 13 | st-louis | 30 |
| indianapolis | 2 | tampa | 33 |
| jacksonville | 5 | utah-county | 6 |
| kansas-city | 45 | westchester-county | 6 |
| kenosha | 16 | kentuckiana | 91 |
| knoxville | 12 | | |

Open any of them on localhost with the same path as live, for example `http://localhost/austin/cities-we-serve/killeen-dog-trainer`.
