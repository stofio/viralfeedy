# Viralfeedy project map

## Profile explorer

The root shows real account references and editorial classifications. The release is a read-only snapshot. No request is made to Instagram until a visitor follows an external link. Profile images, thumbnails and live post performance are unavailable. The main catalog and the personal link feed are independent.

| Path | Responsibility |
| --- | --- |
| dist/index.html | Italian page shell, menu, search, attribution and dialogs |
| dist/css/ | Branding, responsive grid, list, filters and panels |
| dist/js/catalog.js | Load the public snapshot and optionally open the testing supplement in the browser |
| dist/js/model.js | Prepare search fields and lookup maps, filter, sort, validate links, manage collections |
| dist/js/store.js | Versioned local workspaces, links, saved items, folders and notes |
| dist/js/views.js | Escaped profile and link cards, filters, collections and dialogs |
| dist/js/app.js | Navigation, paging and actions |
| dist/js/icons.js | Inline SVG icons |
| dist/assets/ | Branding, Inter, license notices and compiled data |
| tools/catalog.py | Explicit offline snapshot import |
| tools/package.mjs | Assemble the atomic PHP release |
| tests/ | Catalog, browser model and release checks |

There are no demo assets or pre-populated saves. The UI renders 24 results at a time. The handle is the key for each profile in this snapshot. Manually supplied Instagram links use the post shortcode, prefixed with ig. Use platform IDs and handle history in any future ingestion system. Existing data are not connected to the production MariaDB instance. No data definition or database administration rights are required for this release.

## Access and persistence

The checked-in public data include handles, names, taxonomy, available country and language hints, account type and dated public follower snapshots. An encrypted supplement adds records needing further source review and a balanced test selection. Public JSON bytes authenticate the supplement as additional data in AES-256-GCM. In a tab opened with the full link, the module removes its fragment from the address bar and saves the key in session storage after successful decryption. Use Settings to return to the public catalog. Anyone with a copy of the original link has read access, including to the corresponding encrypted snapshot kept in Git history. It does not grant write access. Do not use this mechanism for sensitive records or as a replacement for per-user authentication.

Saved links and notes are local to each browser, separate between the two catalogs, and are not encrypted by this feature. Do not use a shared browser for private notes. Use a reviewed authentication and retention model before adding project sync.

## Next stages

Keep the static release working through each stage. Add the following files when the corresponding features are commissioned. None of these services are active in this version.

1. **Deployment and identity.** Stage a separate release directory with read-only static assets and a single PHP entry point. Keep private source outside the public directory. Add server/bootstrap.php, server/Http/Router.php, server/Auth/Session.php and server/Policies/ProjectAccess.php. Add per-user projects and membership with explicit ownership checks. Introduce private per-project routes only after authentication.
2. **Catalog and discovery.** Add database/migrations for projects, accounts, project_sources, niches, posts and snapshots. Use the existing MariaDB deployment. Keep platform identifiers unique. Index project membership, publication time and sort keys. Store a nullable metric for unavailable observations. Add server/Repositories/Posts.php and server/Services/Feed.php, with stable cursor pagination by sort key and post ID. Add dist/js/catalog.js as the browser adapter. Keep the feed usable with missing metrics and never interpret missing views as zero.
3. **Sources.** Add a project source picker and a manual post editor with URL, cover, views and likes. Derive taxonomy from the selected source, validate on the server and expose corrections after save. Add server/Integrations/Instagram.php only after confirming permitted access and media use. Run background refresh from bin/refresh-sources.php with per-source retry, deduplication, expiry and deletion handling. Serve reads from stored snapshots. No provider calls from a visitor's page load.
4. **Organization.** Add migrations for collections, unique project saves, collection_items, notes and tags. Introduce server/Services/Library.php and dist/js/library.js. Offer explicit import of local data, matched on stable post identifiers. Keep earlier demo saves separate. Support offline retry and rollback of failed optimistic changes.
5. **Signals and subscriptions.** Add server/Services/Signals.php, bin/recompute-signals.php and tests/fixtures only when reliable baselines exist. Compute comparable metrics by account, time and format. Add server/Billing with verified, idempotent events and project entitlements when pricing is decided. Add admin tools separately.
6. **Operations.** Add automated checks for project isolation, interrupted refresh, backfills, data export and erasure, mobile browser interactions, keyboard use and a performance budget. Monitor asset errors and feed latency. Test backups and rollback on staging before changing the production layout.

Future user-generated data and external links require escaping, URL and host validation, request authorization and a retention policy. Never commit secrets or ship provider credentials to the browser.
