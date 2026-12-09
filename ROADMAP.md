# Weekday hero video rotation roadmap

**Project:** AA Space Design / AA Associate  
**Status:** Proposed  
**Scope:** Small hero-section enhancement. Preserve current layout, copy, controls, visual treatment, and reduced-motion behavior.

## Current state

The homepage already renders one background video in `.hero-background-media` with WebM and MP4 sources. Playback uses `autoPlay`, `muted`, `loop`, and `playsInline`. Video is disabled for `prefers-reduced-motion` and `Save-Data`. The current hero poster is `media/aa-associate-hero-poster.jpg`.

The change should extend this existing layer from one video to seven weekday videos. It should not redesign the hero or alter the current hero copy rotation.

## Product idea

Use seven short background videos, one for each weekday. On page load, read the visitor's local weekday and start with that day's video. Continue through the remaining days in weekly order, then loop back to the first video.

Example: a visitor arriving on Thursday starts with Thursday's clip, then sees Friday, Saturday, Sunday, Monday, Tuesday, and Wednesday before the cycle repeats.

The experience should feel like a small daily change. Visitors do not need to select a day or see a day label.

## Weekday-to-video map

| Day | Key | Suggested file | Direction |
|---|---|---|---|
| Monday | `monday` | `media/hero-monday.mp4` / `.webm` | Materials, planning, fresh start |
| Tuesday | `tuesday` | `media/hero-tuesday.mp4` / `.webm` | Joinery and craft detail |
| Wednesday | `wednesday` | `media/hero-wednesday.mp4` / `.webm` | Workshop process and making |
| Thursday | `thursday` | `media/hero-thursday.mp4` / `.webm` | Interior installation and transformation |
| Friday | `friday` | `media/hero-friday.mp4` / `.webm` | Finished room and design detail |
| Saturday | `saturday` | `media/hero-saturday.mp4` / `.webm` | Lifestyle, comfort, and lived spaces |
| Sunday | `sunday` | `media/hero-sunday.mp4` / `.webm` | Calm detail, texture, and reflection |

Final themes and filenames can change after the media team selects footage. Keep stable weekday keys so media can be replaced without changing rotation logic.

## Implementation phases

### Phase 1 — Media preparation

1. Select seven licensed AA Space Design clips.
2. Trim each clip to a short loop with a clean opening and closing frame.
3. Export WebM and MP4 versions with muted audio and consistent framing.
4. Create one poster image for each clip.
5. Keep file size low enough for mobile networks. Provide smaller mobile files if needed.
6. Decide whether files belong in `public/media/` or an approved CDN. The current repository has no tracked `public/media` hero files, so deployment path must be confirmed before coding.

Recommended starting target: 8–15 seconds per clip, 1920×1080 desktop source, compressed mobile variant when performance testing requires it.

### Phase 2 — Hero media data

1. Replace single `aa-associate-hero` source constants with a seven-item weekday media manifest.
2. Store each item with `key`, `dayIndex`, `mp4`, `webm`, and `poster` paths.
3. Keep `heroSlides` copy data separate. Weekday video rotation must not change existing hero text rotation.
4. Keep existing `HERO_VIDEO_ENABLED` checks for reduced motion and Save-Data.

### Phase 3 — Local weekday ordering

1. Use `new Date().getDay()` to read the visitor's local weekday.
2. Keep media data in Sunday-first order because browser day index uses Sunday as `0`.
3. Rotate the media list so today's item becomes first.
4. Render today's video first and use its poster during loading.
5. When the active clip ends, move to the next weekday item.
6. Reset after Sunday and continue from Monday.
7. Keep only one video playing at a time.
8. Keep a safe fallback if autoplay is blocked or a file fails to load.

Use the video's `ended` event for rotation. Do not use a fixed timer because clips may have different durations.

### Phase 4 — Performance and accessibility

1. Load today's video first.
2. Preload only metadata initially.
3. Preload the next clip after today's video starts.
4. Lazy-load later clips as rotation approaches them.
5. Keep `muted`, `playsInline`, and `aria-hidden` behavior.
6. Continue showing the poster for reduced-motion visitors and Save-Data users.
7. Preserve current overlay contrast across all seven clips.
8. Keep all important meaning in the existing HTML text, not inside video frames.

### Phase 5 — Testing and deployment

1. Test all seven simulated local weekdays.
2. Test autoplay allowed, autoplay blocked, slow network, and failed media requests.
3. Test Chrome, Safari, Firefox, Android, and iOS browsers.
4. Test desktop, tablet, and narrow mobile layouts.
5. Test `prefers-reduced-motion: reduce` and `navigator.connection.saveData`.
6. Test at least two complete weekly cycles.
7. Check initial page weight and hero first-paint timing.
8. Build the Vite app and deploy through the connected GitHub-to-cPanel workflow.

## Acceptance criteria

- Seven weekday videos exist in the approved media location.
- Visitor's local weekday selects the first video.
- Rotation follows weekday order and repeats continuously.
- Current hero copy rotation remains unchanged.
- Current hero overlay, typography, controls, and layout remain unchanged.
- One video plays at a time.
- Videos remain muted and inline.
- Poster fallback works before playback and after media failure.
- Reduced-motion and Save-Data users receive a static poster experience.
- No console errors occur during load or multiple rotation cycles.
- Build passes before deployment.

## Open decisions

- Final seven clips and poster images.
- Exact storage path: `public/media/` or CDN.
- Maximum clip duration and total media budget.
- Whether day selection uses visitor local time or Pakistan Standard Time. Default: visitor local time.
- Whether the first video must restart at each new calendar day for an open tab. Default: no; choose on page load only.
- Whether to show a day label. Default: no, to keep the change subtle.

## Suggested implementation order

1. Approve seven clips, posters, and file budget.
2. Add media manifest and files.
3. Refactor hero video markup with a ref or controlled active index.
4. Add local weekday ordering and `ended` event rotation.
5. Add preload, fallback, reduced-motion, and Save-Data handling.
6. Run build and browser test matrix.
7. Deploy through GitHub-to-cPanel.
8. Monitor load time, playback failures, and mobile behavior.
