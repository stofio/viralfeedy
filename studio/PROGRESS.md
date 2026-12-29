# Video Studio development record

29 December 2026 · Phase 3 local prototype · production pending

## Scope and decision

Inspected the parent repository, PHP deployment workflow, bootstrap Nginx configuration, restricted receiver, backup script and database notes. Published changes only on a separate development branch. The public homepage was reachable. The hosting connector confirmed a running, resource-constrained droplet. No live shell was available. Live Nginx, session settings, free RAM, free disk, service health, admin login and collection jobs remain unverified. Monitoring queries returned no matching values. No production files, credentials, routing, backups or infrastructure were changed.

Keep rendering on a separate machine. Even a one-second Full HD test sampled up to 401 MiB for the render process tree alone. Use a local workstation first. See OPS.md for deployment gates and rollback. No spending or automatic updates.

## Engine scope

Reviewed [upstream](https://github.com/doorlessai/stickman-video-director/tree/a51dfdf12ddbdf48eae3a9bed0aaaccbf0b2bb88), its public demonstration site, instructions, installation, engine boundaries, selected Autopilot, caption, audio, asset preparation, portrait, rendering and QA sources. Inspected and installed a subset into an isolated workspace. See vendor/NOTICE. This is a controlled code integration. The complete upstream CLI, generated-image baselines, Autopilot delivery checks, paid services, and video-model path were not installed or certified. The chosen code paths work offline after dependency installation.

* B1 uses the upstream pop keyframes and interpolation, original character poses and props.
* B9 uses the serial pen, stroke rasterizer and schedule checker. Each scene passed the single-pen schedule check. Original paths and native landscape and portrait layouts. Captions use a general font to retain Italian accents.
* B2 uses the upstream figure, paper grain, keyframes and drawn elements. This is a procedural color study. No generated watercolor plates or paid image API.
* Narration for the comparison was made separately in Sound with one authorized private Italian voice. The first take had pronunciation issues. The corrected take was trimmed, split into six recordings and aligned by listening and measuring pauses. The web app does not have Sound credentials. Its optional local meSpeak voice is for scratch work and sounds different.
* Upstream lists CC0 and CC BY sound assets. None were fetched or used. Review item-level evidence and commercial-use attribution before adding any audio. No music or effects in this test.
* No separate API purchases. The offline renderer and draft TTS use zero paid requests per minute. Account usage for Sound was not priced here. Electricity, hosting, setup and editorial work are excluded.

## Measurements

Linux sandbox, FFmpeg 7.1.6, Node 24.24, Python 3.12, 24 fps, H.264 yuv420p and mono AAC 48 kHz. Cold renders with pre-recorded narration. CPU is cumulative process time, RSS sums sampled resident memory of the render process and children and can double-count shared pages. Some jobs shared a busy test host. These are not production throughput estimates.

| Test | Output | Wall seconds | CPU seconds | Peak MiB | MP4 bytes |
|---|---|---:|---:|---:|---:|
| B1 | 1280 × 720 | 26.97 | 51.04 | 284.1 | 857577 |
| B1 | 720 × 1280 | 36.67 | 66.30 | 315.6 | 806350 |
| B9 | 1280 × 720 | 23.00 | 42.60 | 198.1 | 916429 |
| B9 | 720 × 1280 | 13.26 | 27.18 | 200.7 | 831722 |
| B2 | 1280 × 720 | 32.00 | 55.49 | 300.6 | 1091150 |
| B2 | 720 × 1280 | 34.32 | 62.31 | 327.7 | 957411 |
| Mixed · 42 scenes | 960 × 540 | 140.75 | 242.84 | 247.8 | 5859041 |

Six 29.125 s exports each decoded to 699 frames with identical decoded audio. The 203.875 s stability test rotated styles and numbered seven passes of the short script. It decoded to 4,893 frames with 105 caption cues. All MP4s passed full stream decode, frame count, equal audio and video duration, sampled frame brightness and contrast on every frame, peak below full scale and speech energy in every subtitle interval. Reviewed selected decoded frames in all six formats. Listened through the final short encode. Cuts are direct. The repeated framing and limited gestures would need more variety in longer stories. The stress test measures sustained encoding, not long-form creative quality.

## Application verification

* SQLite WAL and numbered migration, independent scrypt password, expiring cookie, Origin and CSRF checks, typed scene schema, allowlisted uploads, authenticated media and byte-range downloads. Worker runs separately, single concurrency, snapshots, persistent status, disk checks and a sampled memory watchdog.
* HTTP integration passed with temporary state. Tested wrong password and origin, unauthorized reads, upload validation, CSRF, channel creation, revision conflicts, project reopen, media deduplication, WAV and PNG, Italian scratch synthesis, captions, individual and mixed rendering, cancellation, deliberate missing-media failure and successful retry. Changed one scene and reused both unaffected clips. The worker completed a job with its HTTP client closed. One-second 1920 × 1080 and 1080 × 1920 files decoded successfully.
* Imported the separate six-scene example and recreated the 720p B1 video and SRT byte for byte in this test environment. The controller test exercises navigation, initial splitting, duplication, ordering, save, reopen and escaping with stub targets. No local browser binary was available and the cloud browser could not reach loopback. Browser interaction, layout, download controls, playback, refresh and tab-close behavior still need visual testing.
* Untested or limited areas include fresh installation on a clean system, optional voice downloader network access, crash cleanup, multi-hour load, real server pressure and production restoration. Dependencies were supplied by the test environment or installed from checksum-verified file contents. Direct runtime versions are pinned. Freeze transitive dependencies before release.

## Next milestones

1. Test the editor in a desktop browser, including light and dark themes, portrait layout, uploads, stale draft recovery and tab-close rendering. Test restoring a backup. Confirm an approved machine and authorized administration path before any live change.
2. Add more original scene templates, more varied layouts, caption timing controls and audio alignment. Current script import is deterministic. The prototype provides six preset drawings and image replacement. It has no semantic illustration generator, layer editor, multitrack timeline or automatic word alignment.
3. Before production harden OS isolation, log rotation, transitive dependency locks, quotas and temporary-file cleanup after forced cancellation. Keep live operations private. External providers, automated publishing, paid rendering, research integrations and later-phase UI are disabled or absent.
