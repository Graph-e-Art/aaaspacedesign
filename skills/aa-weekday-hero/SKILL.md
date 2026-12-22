---
name: aa-weekday-hero
description: Maintain AA Space Design's weekday hero video schedule, media files, GitHub release, and cPanel hosting. Use when changing, replacing, hosting, testing, or deploying the seven weekday hero clips.
---

# AA Weekday Hero

Use this project-scoped skill for AA Space Design's weekday hero videos. Treat `ROADMAP.md` as the authoritative schedule and segment-time reference.

## Required workflow

1. Read `README.md`, `ROADMAP.md`, `CPANEL-DEPLOYMENT.md`, `.cpanel.yml`, and the current video manifest in `src/main.jsx` before editing.
2. Check `git status --short --branch` and recent history. Preserve the deployment branch `main-g247` and never force-push.
3. Keep one five-second clip assigned to each weekday. Use Sunday-first order because `Date.getDay()` returns Sunday as `0`. The assigned clip loops for that day; do not rotate through the rest of the week.
4. Use only the schedule and source ranges approved in `ROADMAP.md`. For a new replacement without an approved range, inspect the source, select a clear continuous five-second segment, and record its source time in the roadmap.
5. Use supplied originals only as temporary sources. Do not publish Drive URLs. Put the optimized website assets in `media/hero-weekday/` with matching `.mp4` and `.webm` names.
6. Encode muted 30 fps H.264 MP4 and VP9 WebM clips, preserve aspect ratio, avoid upscaling above 1280 pixels wide, and use fast-start MP4 output. Verify duration, codecs, dimensions, and file integrity with `ffprobe`.
7. Keep `HERO_VIDEO_MEDIA='/media/'`. Each manifest path must be relative to this prefix, for example `hero-weekday/sunday-green-chair.mp4`; never prefix that path with another `media/`.
8. Update `.cpanel.yml` so the repository media folder is copied to `$DEPLOYPATH/media/hero-weekday/` and files are publicly readable. Update `ROADMAP.md`, `CPANEL-DEPLOYMENT.md`, and `README.md` whenever the schedule, asset path, or release procedure changes.
9. Preserve the existing hero design, text rotation, shared poster, `muted`, `playsInline`, `loop`, reduced-motion fallback, and Save-Data fallback unless the user explicitly requests a change.
10. Run the project tests, `pnpm run build`, URL/asset manifest checks, and `git diff --check`. Review the diff and ensure no source originals, credentials, or unrelated files were added.
11. Commit and push the complete source, media, and documentation change to `origin/main-g247` before deploying. Provide a concise commit message and an extended description of changes and tests.
12. After the push, update from remote in cPanel, deploy the exact pushed HEAD, and verify each public MP4/WebM URL and the live homepage. Do not claim deployment or public availability until verified. If cPanel requires sign-in, ask the user to take over the already-open browser and enter credentials themselves.

## Project source of truth

- Schedule, source timestamps, public paths, and acceptance criteria: `ROADMAP.md`.
- React weekday manifest: `src/main.jsx`.
- Public media source: `media/hero-weekday/`.
- cPanel copy behavior: `.cpanel.yml` and `CPANEL-DEPLOYMENT.md`.
