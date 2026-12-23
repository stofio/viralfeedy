# Viralfeedy frontend

The Italian explorer contains 9,911 public accounts and 25 niches. A restricted preview adds 20,845 accounts for 30,756 total and includes the original 500-account selection. Data are a snapshot dated 23 December 2026. The 9,750 follower observations have individual dates. Country and language are hints, and a handle can change or be unavailable. The catalog has no media, captions or Instagram credentials.

## Develop and publish

Use Node 22.14+ or 24. Serve the source from localhost for development. The Inter subset uses the license in dist/assets/fonts/OFL.txt.

```sh
python3 -m http.server 8080 --directory dist --bind 127.0.0.1
```

Rebuild and test before committing. Include both the sources and public/index.php. The receiver runs its own PHP lint before an atomic swap.

```sh
node tools/package.mjs
node --test tests/*.test.mjs
php -n -l public/index.php
```

The deployment workflow only publishes public/index.php. Nginx hands the root to PHP. The entry point serves content-addressed local assets using a fixed allowlist. The public JSON has gzip negotiation. Only a preview session requests the encrypted extension. The script, fonts, icons and data have no third-party runtime dependencies. Reverting the release commit and deploying the preceding version restores the previous site.

## Refresh the snapshot

Skip this during ordinary frontend work. For a new source release, review the data, usage and sources first. The offline builder requires Python 3.10+ and cryptography. Both paths must be outside the repository. A new preview link is created on each import. Store it securely, never in a commit or workflow log. Update the pinned test counts, date copy, direct references and attribution if the snapshot changes.

```sh
python3 tools/catalog.py /private/Viralfeedy-Accounts.csv /private/new-link.txt
node tools/package.mjs
VF_LINK_FILE=/private/new-link.txt node --test tests/*.test.mjs
```

## Sources and adjustments

- [FastSocial Top Charts](https://fastsocial.co/most-followed-instagram-accounts) by FastSocial, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). [Snapshot](https://github.com/FastSocialCo/instagram-top-accounts/blob/2570d27875a7c993a644349627a2e3c40f8b3857/data/latest.csv). Selected, deduplicated, normalized and reclassified. Measurements span 29 September to 22 December 2026.
- [Open History Map](https://www.openhistorymap.org/creators/), [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Selected and reclassified one historical profile.
- [InfluenceHub](https://github.com/siddheshpanditt/InfluenceHub) by Siddhesh Pandit, Wikidata-linked identifiers. See [MIT notice](../dist/assets/catalog/InfluenceHub-LICENSE.txt). No modeled engagement or fee data used.
- Four individual editorial matches cover family and real estate. See [Gianluca Torre](https://mobile.x.com/gianlucatorre/with_replies), [Ida Di Filippo](https://tg24.sky.it/spettacolo/2026/09/07/matrimonio-ida-di-filippo-casa-a-prima-vista), [TheDadLab](https://www.firstclassfatherhood.com/videos/sergei-urban-of-the-dad-lad-on-first-class-fatherhood/) and [The Holderness Family](https://shows.acast.com/holdermess-the-holderness-family-podcast/episodes/listener-questions).
- The supplement retains other public profile pointers for internal evaluation. Keep the source review files, directory rows and access link out of the public working tree. Never publish the raw CSV. See [architecture](architecture.md) for scope and limitations.

## Manual verification

On a fresh browser, verify that Esplora starts with a clean collection. Try @khaby00, Italia and the Cucina filter. Open a card and verify its dated measurement, Instagram and Reel links. Save an account and return to it through Collezione. Try a real post or reel URL in Il mio feed and reload. Test navigation, keyboard, mobile filters, dark mode and paging. In the full catalog, verify 974 Italy associations and 500 selection results.
