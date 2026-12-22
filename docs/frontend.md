# Viralfeedy frontend

Viralfeedy is a browser-local Italian demo. The feed has 21 illustrative posts, including older examples under longer time ranges. The images are generated covers and portraits. No external profile, Instagram, video playback, user authentication, database, API or analytics service is needed. Test accounts, metrics and captions are fictional. The Inter font subset is distributed under dist/assets/fonts/OFL.txt.

## Run the frontend

Serve dist/ as a static document root. For example, run `python3 -m http.server 8080 --directory dist --bind 127.0.0.1` from the repository. ES modules need HTTP. No npm install is required.

## Release

Use Node 22.14+ or 24. Edit source files in dist/ and regenerate the single-file entry before committing.

```sh
node tools/package.mjs
node --test tests/*.test.mjs
php -n -l public/index.php
```

The PHP syntax check also runs on the receiver before the atomic swap. The GitHub workflow publishes the checked-in public/index.php from main. Include source changes and regenerated output in the same commit. Reverting the release commit and running the same workflow restores the preceding version.

The production receiver accepts just one file and Nginx routes only the root to PHP. The packager combines the fixed set of local CSS and JavaScript sources. Each web asset has a content fingerprint and is served by the same entry point from a fixed lookup table. A normal HTML request does not transfer all the embedded files. Compressed text assets support gzip with a decoded fallback. Visual assets are WebP, SVG and WOFF2.

## Manual verification

- On a fresh browser profile, Feed shows 12 reels for the past week sorted by views. Post shows six items. The default collection has three saves.
- Check the 320, 390, 800 and 1366 pixel layouts. Toggle filters, grid, list and dark mode. Test both keyboard and touch controls.
- Choose Viaggi and apply. Expect three default results. Search for Braies and open its preview. Check the next and previous buttons, caption, account and note editor.
- Save a post into two collections, refresh and verify both. Removing a saved item also removes its folder assignments. Deleting a folder keeps the posts in Collezione.
- Use / to focus search, Escape to dismiss a dialog and left or right to switch posts. Check that the browser loads the CSS, script, font and covers on the production host.

See [the project map](architecture.md) for ownership of each file and staged backend work.
