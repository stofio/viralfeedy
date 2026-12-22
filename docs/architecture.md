# Viralfeedy project map

## Frontend now

Use Italian as the interface language. The main route shows Instagram research results. Each post has a permalink field, cover, publication time, format, public counters and an account. Niche and subniche belong to the account. All counters, handles and covers in the first release are illustrative. There is no session, remote ingestion, analytics script or server persistence.

| Path | Responsibility |
| --- | --- |
| dist/index.html | Page landmarks, navigation, feed controls, native dialog hosts |
| dist/css/ | Tokens, layout, post grid and secondary views with responsive rules |
| dist/js/app.js | Navigation, events and transitions between views |
| dist/js/model.js | Pure filtering, sorting, display helpers, collection rules |
| dist/js/demo.js | Example accounts and posts, replaceable as a unit |
| dist/js/store.js | Versioned browser preferences, saves, folders and notes |
| dist/js/views.js | Renderers for cards, collection views, filters and dialogs |
| dist/js/icons.js | Shared inline SVG icons |
| dist/assets/ | Local fonts and licenses, wordmark and optimized demo photography |
| tools/ | Production packager for the current single-file deployment |
| tests/ | Offline checks on behavior, data, assets and deployment output |

## Next stages

Keep the static release working through each stage. Add the following files when the corresponding features are commissioned. None of these services are active in this version.

1. **Deployment and identity.** Stage a separate release directory with read-only static assets and a single PHP entry point. Keep private source outside the public directory. Add server/bootstrap.php, server/Http/Router.php, server/Auth/Session.php and server/Policies/ProjectAccess.php. Add per-user projects and membership with explicit ownership checks. Introduce private per-project routes only after authentication.
2. **Catalog and discovery.** Add database/migrations for projects, accounts, project_sources, niches, posts and snapshots. Use the existing MariaDB deployment. Keep platform identifiers unique. Index project membership, publication time and sort keys. Store a nullable metric for unavailable observations. Add server/Repositories/Posts.php and server/Services/Feed.php, with stable cursor pagination by sort key and post ID. Add dist/js/catalog.js as the browser adapter. Keep the feed usable with missing metrics and never interpret missing views as zero.
3. **Sources.** Add a project source picker and a manual post editor with URL, cover, views and likes. Derive taxonomy from the selected source, validate on the server and expose corrections after save. Add server/Integrations/Instagram.php only after confirming permitted access and media use. Run background refresh from bin/refresh-sources.php with per-source retry, deduplication, expiry and deletion handling. Serve reads from stored snapshots. No provider calls from a visitor's page load.
4. **Organization.** Add migrations for collections, unique project saves, collection_items, notes and tags. Introduce server/Services/Library.php and dist/js/library.js. Offer explicit import of local data, matched on stable post identifiers. Keep demo saves separate. Support offline retry and rollback of failed optimistic changes.
5. **Signals and subscriptions.** Add server/Services/Signals.php, bin/recompute-signals.php and tests/fixtures only when reliable baselines exist. Compute comparable metrics by account, time and format. Add server/Billing with verified, idempotent events and project entitlements when pricing is decided. Add admin tools separately.
6. **Operations.** Add automated checks for project isolation, interrupted refresh, backfills, data export and erasure, mobile browser interactions, keyboard use and a performance budget. Monitor asset errors and feed latency. Test backups and rollback on staging before changing the production layout.

Future user-generated data and external links require escaping, URL and host validation, request authorization and a retention policy. Never commit secrets or ship provider credentials to the browser.
