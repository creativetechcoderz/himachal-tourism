# Himachal Tourism: project handoff

Owner's site: https://himachal-tourism.com/ (WordPress on Hostinger, LiteSpeed Cache). This file carries over the context of an earlier Claude chat, last updated 24 December 2026.

## How the owner likes to work
- One step at a time, with a checkpoint before the next. Hinglish is fine in casual chat.
- Verify before presenting options. Keep replies short. Give copy-paste-ready blocks.

## Folders
- `himachal-tourism/`: classic WordPress theme, version 9.2.0. The upload ZIP must contain this folder at its top level.
- `content-source/`: text of the page updates (`a1.txt` to `a6.txt`) and `build.py`, which writes `himachal-tourism/content-updates/*.html` and `manifest.php`. Run `pip install markdown`, then `python build.py`. Edit the text files, not the built HTML. The exceptions are `bilaspur`, `kasol`, `camping` and `safety`, which are hand-written HTML.

## Theme map
- `functions.php`: version constant (also bump `style.css` and `README.txt`), district helpers, redirects.
- `inc/content.php`: FAQs, summaries, related places. `inc/fields.php`: Page extras box. `inc/options.php`: Customizer settings. `inc/seo.php`: AIOSEO filters and schema. `inc/layout.php`: guide layout. `inc/content-updates.php`: the Tools > Himachal content updates screen.
- Update modes: replace, insert, create, patch. Backups are in post meta `_ht_content_backup` and `_ht_patch_backup`; Undo restores them.
- Post types `district`, `destination`, `activity`, `travel_guide`, `himachal_news` come from the separate Himachal Tourism Core plugin. Never delete that plugin.

## Status
- 24 Dec 2026: 9.2.0 is live and Apply all ran. All 11 new destination pages load, with photos, FAQs and schema.
- 9.2.3 is LIVE (24 Dec 2026): uploaded, the 18 photo updates applied and checked on all 18 pages. It includes 9.2.1 and 9.2.2. 9.2.1 rebuilds the search page (`search.php`, `inc/search.php`: title matches first, then districts, then destinations; filters; pagination) and shows `/destination/`, `/district/` and `/travel-guide/` links in page text with the live plural paths, with no database change. The source text now uses the plural paths too.
- 9.2.2 design: homepage counts are real (`himachal_site_counts()`), the menu marks the current section, the phone menu is a full panel with search, the footer has a Districts column and Back to top, the district hero is easier to read (`assets/css/district.css`), and the destination hero shows height, time and nearest town.
- 9.2.3 photos: 18 pages that shared a photo with another page get their own Wikimedia photo through a new update mode `photo` (backup `_ht_photo_backup`, Undo restores the old photo and credit). Listed under "New main photos" in Tools > Himachal content updates.
- 9.3.0 LIVE (uploaded and applied 24 Dec 2026) (ZIP `D:\himachal-project-vscode\himachal-tourism-9.3.0.zip`, 154 files). Adds: 23 fact-check corrections on 19 live pages (new update mode `fix`, backup `_ht_fix_backup`, exact wording swaps in text, excerpt and ht_fact_* fields; listed first as "Fact-check corrections"); 3 trust pages (editorial-policy, about-the-team for Sumeet, corrections; linked in the footer once they exist); 9 planning guides (a7, a8); 20 new destinations (a9, a10). Create mode now works for page and travel_guide types. Tested locally: all 43 created pages 200 with FAQ schema, sources and photos, no PHP notices, no sideways scroll at 390 px; Undo for `fix` restores text and facts.
- 9.3.1 (free photos only): 33 `photo` updates (keys z-*) replace every main photo that had no known source: 20 destinations, 12 districts (Una shares the Chintpurni photo), and the Home page photo used as the homepage hero. The homepage now shows only Commons photos (`himachal_free_image_id()`, `himachal_page_photo()` in functions.php; old hard-wired attachment IDs removed), with a credit on the hero. FAQ answers now get the plural link fix. Bilaspur gets a shorter description (`f-bilaspur-desc`, fix mode now supports `desc`). Photo picks live in content-source/photos-r1..r3.json.
- 9.3.1 applied live on 27 Dec 2026 (all photos free; share image fixed).
- 9.3.2 (search titles): new `seo` update mode (backup `_ht_seo_backup`, group "Search titles and descriptions"). It sets both the page's own `seo_title`/`seo_description` fields (district pages read these first, see inc/seo.php filters) and AIOSEO. That is why `f-bilaspur-desc` (AIOSEO only) did not change the live Bilaspur description. Items s-bilaspur, s-hamirpur, s-balak-nath, s-rohtang, s-jibhi keep titles at 60 characters or less and descriptions at 155 or less.
- 9.3.3: Bilaspur district and Naina Devi were missing from the AIOSEO sitemap because the theme passed the `district_region` terms to `aioseo_sitemap_exclude_terms`, and AIOSEO also drops posts tagged with excluded terms (only these two carry the "bilaspur" region term). The filter is removed; region pages still 301 to district guides.
- The Blog page (ID 193, the posts page) still holds old October images in its saved text, but WordPress does not show that text on /blog/.
- 9.3.4: About the team uses the full name "Sumeet Kaura" and gains a short paragraph (update `f-team-name`, fix mode; a11.txt matches). No credentials or travel history were claimed; add them only if the owner supplies them.
- Daily news (27 Dec 2026): `.github/workflows/news.yml` runs `news-bot/news_bot.py` at 08:00 IST when repo variable NEWS_ENABLED=true. It reads Google News RSS for Himachal, keeps only outlets in TRUSTED, groups headlines into Weather and snow / Roads and traffic / Tourism and events with a fixed tip each, skips links used in the last 7 days, and publishes one `himachal_news` post a day via the REST API (repo variable WP_USER, secret WP_APP_PASSWORD, an application password named news-bot). No AI: GitHub Models answered "OK" to every call and the old Azure endpoint is gone; the owner wants it free. Manual runs default to a dry run. 9.3.5 styles the links.
- 9.3.6: district "extra place" cards (`ht_extra_places`) with an uncredited photo that is not a Commons import now show the district's free main photo and its credit (Bilaspur's Gobind Sagar card still pointed at the old October photo). The stray theme copy at the FTP server root was deleted on 27 Dec 2026 with `ftp-cleanup.yml` (checks first; logs yes/no only).
- 9.3.7: Baba Balak Nath gets a free photo (`z-balaknath`, photos-r4.json, "Baba Balak Nath temple.jpg" by Rajthakurdxb, CC BY-SA 4.0; only 960 px wide, the only free photo of the temple on Commons). On 27 Dec 2026 the 41 old October photos were deleted from the Media Library after a full-site scan showed none in use; copies are in D:\himachal-project-vscode\media-backup-oct2026 (with list.json). The Blog page (ID 193, the posts page) had its hidden saved text cleared; a copy is in the same folder.
- 9.3.8: Kangra relaxed the winter trekking order: SP Kangra prior approval for Triund, Kareri and Adi Himani Chamunda was withdrawn; now a licensed guide, sunrise to sunset only, a trekker form and signed affidavit at the local police station before setting out, report on return; 2,500 m and above still banned; suspended during weather alerts (The Tribune, "Winter tourism push: Kangra admn relaxes trekking ban on 3 key routes"). New update mode `rule` (backup `_ht_rule_backup`, table "Rule changes", undo it first). Swaps live in content-source/rules-kangra-trek.json; `apply_rules.py` applies them to the a*.txt sources page by page; build.py adds `k-*` updates. Camping and Safety pages have no source here (live_only).
- Old October 2026 uploads (45 images, no known source) stay in the Media Library unused; the owner may delete them after 9.3.1 is applied.
- GitHub: https://github.com/creativetechcoderz/himachal-tourism. `.github/workflows/deploy-theme.yml` uploads `himachal-tourism/` by FTP with curl (plain ftp; host refuses FTPS) to `wp-content/themes/himachal-tourism/` relative to the FTP login folder, on pushes to main that touch the theme (or a manual run), when repo variable DEPLOY_ENABLED=true (it is). 9.3.1 went live this way on 24 Dec 2026. Do not use lftp or FTP-Deploy-Action: lftp starts at the server root (wrong copy) and the action's data connection was reset. A stray copy of the theme is at the FTP server root `/wp-content/` from those tries; the owner may delete it. Secrets FTP_SERVER/FTP_USERNAME/FTP_PASSWORD are set by the owner. `ftp-check.yml` is a manual login and path check. Never print secret details in Action logs (public repo). In Git Bash use MSYS_NO_PATHCONV=1 when passing /paths to gh.
- Content pipeline since 9.3.0: new batches are `aN.txt` plus `sources-aN.json` / `photos-aN.json` (build.py reads any a1..a29). Fact fixes: `python apply_facts.py findings.json` edits the sources and writes `facts.json`, which build.py turns into `fix` updates and the Corrections page log (`@@CORRECTIONS@@` in a11.txt). Run build.py with PYTHONUTF8=1.
- Consistency choices: Kaza about 3,800 m; Manimahesh Lake about 4,080 m; Kufri about 2,500 to 2,700 m; foreigners need a "protected area permit" (not "inner line permit").
- Baba Balak Nath page has no photo: Commons has no Deotsidh photo. Owner may add one.
- Unconfirmed, hedged in text: e-Aagman fee/requirement, Lahaul SADA fee, HRTC journey times and fares. Checked 27 Dec 2026: outside-car entry tax about ₹100 (hike to ₹170 rolled back, 31 Mar 2026); Kangra winter ban at 2,500 m from 20 Dec 2026 (The Tribune and UNI).
- Commons search often answers "too busy". Category browsing (list=categorymembers) still works.
- Screenshots: `img{content-visibility:auto}` makes full-page screenshots leave lazy images blank. Capture the element to check.
- Tested locally on XAMPP PHP 8.2 with MariaDB 10.4 (scratch WordPress, stand-in post types): no PHP notices, results ranked correctly, no sideways scroll at 390 px.
- Headless Chrome screenshots below 512 px are cropped, not real overflow. Use puppeteer with a mobile viewport.

## Next steps
1. The homepage welcome text in the Customizer repeats its heading as its first sentence. Suggest the owner edits it.
2. Plugins: get a screenshot of the Plugins page, recommend removals, and get a clear yes naming each plugin before deleting.
3. After the owner uploads 9.3.0 and runs Apply all: check the 32 new pages and a few corrected pages live (one at a time).

## Cautions
- Do not run "11 District Population" or "Kangra Content Population"; they may overwrite the new text.
- The host returns database errors under many parallel requests. Fetch live pages one at a time.
- Do not put passwords in this file or in chat.
- Rules that change: Kangra winter trekking order (from 20 Dec 2026), adventure sports ban 15 Jul to 15 Sep, Rohtang permit days, Kheerganga camping ban.
