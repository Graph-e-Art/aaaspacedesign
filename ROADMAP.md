# Weekday Hero Video Hosting Roadmap

**Project:** AA Space Design / AA Associate
**Status:** Approved implementation; publish the GitHub update before live cPanel deployment.
**Scope:** Keep the existing hero layout, copy, controls, visual treatment, and accessibility behavior. Host every scheduled clip on the website itself.

## Objective

Serve one approved, five-second interior/furniture clip for each weekday from AA Space Design's own hosting. On page load, use the visitor's local weekday to select that day's video. Loop that same clip for the day; do not cycle through the other six videos. If the local weekday changes while the page remains open, refresh the selection on the existing minute check.

## Approved weekday schedule

The browser uses Sunday-first indexing (`Date.getDay()`: Sunday = 0). The source ranges are five seconds each.

| Day | Scheduled video | Source segment | Public MP4 | Public WebM |
|---|---|---:|---|---|
| Sunday | Green Chair | 00:14–00:19 | `/media/hero-weekday/sunday-green-chair.mp4` | `/media/hero-weekday/sunday-green-chair.webm` |
| Monday | Bedroom Furniture | 00:04–00:09 | `/media/hero-weekday/monday-bedroom.mp4` | `/media/hero-weekday/monday-bedroom.webm` |
| Tuesday | AA Hero House | 00:03–00:08 | `/media/hero-weekday/tuesday-aa-hero-house.mp4` | `/media/hero-weekday/tuesday-aa-hero-house.webm` |
| Wednesday | Drawing Room | 00:02–00:07 | `/media/hero-weekday/wednesday-drawing-room.mp4` | `/media/hero-weekday/wednesday-drawing-room.webm` |
| Thursday | Charcoal House | 00:00–00:12 | `/media/hero-weekday/thursday-charcoal-house.mp4` | `/media/hero-weekday/thursday-charcoal-house.webm` |
| Friday | AA Hero Sofa Blue | 00:02–00:07 | `/media/hero-weekday/friday-aa-hero-sofa-blue.mp4` | `/media/hero-weekday/friday-aa-hero-sofa-blue.webm` |
| Saturday | Office Table | 00:16–00:21 | `/media/hero-weekday/saturday-office-table.mp4` | `/media/hero-weekday/saturday-office-table.webm` |

AA Hero House replaces Taro Bistro on Tuesday. AA Hero Sofa Blue replaces TV Trolley on Friday. Taro Bistro and TV Trolley are no longer part of the approved weekday rotation.

## Storage and URL rules

- Keep the 14 web-ready assets (seven MP4s and seven WebM fallbacks) in the repository at `media/hero-weekday/`.
- The cPanel document root serves this repository folder publicly as `/media/hero-weekday/`.
- In `src/main.jsx`, keep `HERO_VIDEO_MEDIA` equal to `/media/` and store each manifest path relative to it, such as `hero-weekday/sunday-green-chair.mp4`.
- Do not put `media/` at the start of a manifest path; doing so duplicates the prefix and requests the wrong URL.
- Do not use Drive URLs as production video sources. Drive may be used only as the temporary source for transferring user-supplied originals into the repository and website hosting.

## Media preparation

- Export five-second clips without audio at 30 fps, preserving the source aspect ratio and never upscaling beyond 1280 pixels wide.
- Provide H.264 MP4 (`yuv420p`, fast-start) and VP9 WebM versions because the hero markup requests WebM first and MP4 as its fallback.
- Keep the existing shared hero poster at `assets/media/aa-associate-hero-poster.jpg`; do not add per-day poster requests unless separately approved.
- Maintain the existing muted, inline, looping video behavior and preserve the static poster for `prefers-reduced-motion` and Save-Data users.

## Implementation and release sequence

1. Confirm the approved schedule above and use only the selected source clips.
2. Add the MP4/WebM assets to `media/hero-weekday/` and update the manifest in `src/main.jsx`.
3. Keep `.cpanel.yml` responsible for copying `media/hero-weekday/` into the domain document root with public-readable file permissions.
4. Update this roadmap, the project skill, and deployment documentation in the same change.
5. Run media checks, project tests, the Vite production build, and `git diff --check`.
6. Commit and push to `origin/main-g247` first. Do not deploy a different or unpushed commit.
7. In cPanel, pull the pushed branch and deploy that exact HEAD commit.
8. Verify all 14 site URLs, file sizes, response content types, and the live homepage. If an agent sandbox receives HTTP 403, verify from an allowed browser or cPanel rather than treating 403 as proof that the file is absent.

## Acceptance criteria

- The seven weekdays map to the videos in the approved schedule above.
- Tuesday is AA Hero House; Friday is AA Hero Sofa Blue.
- All seven MP4s and seven WebM files exist in repository and live hosting.
- The generated URLs resolve beneath `https://aaspacedesign.com/media/hero-weekday/` without a duplicated `media/media` segment.
- The local weekday selects the correct clip and that clip loops; the hero does not rotate through other days.
- Current hero copy rotation, layout, overlay, and controls remain unchanged.
- Videos are muted and inline; reduced-motion and Save-Data users receive the static poster.
- Build and relevant tests pass before GitHub push; live files and homepage are verified after cPanel deployment.
