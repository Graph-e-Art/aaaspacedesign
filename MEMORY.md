# MEMORY.md — AA Space Design Living Project Memory

> Persistent project context for continuous work across sessions and AI model switches.
> **Rule:** Never store credentials, passwords, DB DSNs, API tokens, or webhook UUIDs in this file.
> **Companion file:** `AGENTS.md` (always-on rules & handoff protocol).

- **Last studied:** 2026-12-30 (UTC)
- **Repository:** `https://github.com/Graph-e-Art/aaaspacedesign`
- **Branch:** `main-g247` (default & deployment branch)
- **Baseline HEAD at study time:** `d92b3d9` (`Document deploy system structure and reusable prompt`)
- **Working tree at study time:** clean (prior to creating `AGENTS.md` and `MEMORY.md`)
- **Live website:** `https://aaspacedesign.com`

---

## 1. Business, Brand & Routes

- **Brand:** AA Associate / AA Space Design — interior design, custom furniture, sofas, and turnkey project execution in Karachi, Pakistan.
- **Voice:** Professional, practical, confident, approachable. Never invent client, project, location, or completion claims.
- **Visual tokens (`brand-spec.md`, `ideas.md`, `README.md`):**
  - Warm white paper: `#FAF8F5` / `#FBFAF7`
  - Soft card surface: `#F1EEE8`, sand: `#E8DED4`, image backing: `#E7DFD5`
  - Charcoal ink: `#1C1C1C` / `#242321`
  - Walnut / warm clay accent: `#8A5A44`
  - Muted olive accent: `#66735B`
  - Brand red: `#BB0305`
  - Typography: Inter (400–700) body/nav, Orbitron loader/brand wordmark, Georgia / Times New Roman serif display headings in editorial/service elements.
- **Identity assets:**
  - Logo: `/assets/aa-associate-logo-new-j.png` (also `/assets/aa-space-design-logo.png`, `/assets/aa-space-design-logo.svg`)
  - Favicon: `/assets/aa-favicon.ico` (plus `/favicon.svg`, `/favicon.ico`, `/apple-touch-icon.png`, `/icon-192.png`, `/icon-512.png`)
  - Loader image: `/assets/aa-associate-loader.webp`
  - Hero poster: `/assets/media/aa-associate-hero-poster.jpg`
- **Public & admin routes (`src/routes.js`, `public/manus-routes.json`, `README.md`):**
  - `/` — Homepage (React app mounted from `index.html`)
  - `/projects.html` — Published project archive with filters (year, month, client, work tag) and pagination (`PAGE_SIZE = 24`)
  - `/about.html`, `/faq.html`, `/privacy-policy.html` — Static info pages (also opened in iframe lightbox from homepage via `INFO_PAGES`)
  - `/admin/` — Protected dashboard (`?tab=messages`, `?tab=projects`, `?tab=deploy`)
  - `/api/projects.php`, `/api/clients.php`, `/api/project-filters.php`, `/api/submit-enquiry.php`, `/api/admin-project.php`
  - `/prj-deploy.php` — Simple static deployment status page
- **Contact & social links (`src/main.jsx`, `src/routes.js`):**
  - Phone/WhatsApp: `+92 306 2614528` (`https://wa.me/923062614528`)
  - Email: `info@aaspacedesign.com`
  - Showroom map: `https://maps.app.goo.gl/wGLAmmhDsQhLDGoV8`
  - Social: Facebook (`AA.Space.Design`), Instagram (`aa.space.design`), TikTok (`@aaspacedesign092`)

---

## 2. Architecture & File Map

```text
src/
  main.jsx                 (351 lines) Homepage App, weekday hero manifest, client marquee, modals, footer tooltip
  ProjectsArchivePage.jsx  (376 lines) Full project archive page (/projects.html)
  ServiceSection.jsx       (160 lines) Furniture-first service section + carousel + modal dialog
  service-section.css      (709 lines) Styles for ServiceSection
  ProjectThumbnail.jsx     (151 lines) Thumbnail/slide rendering component
  projectThumbnailData.js  (80 lines)  Slide selection & Drive URL normalization helpers
  projectThumbnailData.test.js (84 lines) Node unit tests for projectThumbnailData.js
  ShareActions.jsx         (45 lines)  Open-in-new-tab & copy-link actions for modals
  routes.js                (21 lines)  SITE_ROUTES, SOCIAL_LINKS, INFO_PAGES
  styles.css               (2179 lines) Main stylesheet (responsive, marquee, hero, modals, footer)
  index.source.html        (44 lines)  Vite rollup input
  FigmaReference.jsx       (263 lines) Legacy/reference component

admin/
  index.php                (1120 lines) Auth + CSRF + 3 tabs: messages, projects, deploy
  project-media-preview.js (238 lines)  Drive ID/thumbnail/video preview + dynamic media rows
  project-media-preview.test.js (44 lines) Node unit tests for media preview helpers
  client-tag-picker.js     (44 lines)   Custom client dropdown + edit modal + required validation
  logout.php               (6 lines)

api/
  projects.php             (79 lines)  GET published projects (filters: year, month, client_id, work_tag_id, project_id, featured=1, limit, offset)
  clients.php              (26 lines)  GET clients with published project_count
  project-filters.php      (38 lines)  GET distinct active clients and work_tags with published projects
  submit-enquiry.php       (91 lines)  POST JSON enquiry -> honeypot check -> DB insert -> SMTP emails (owner + customer)
  admin-project.php        (36 lines)  POST authenticated JSON/form project insert (single client + featured slot check)

config/
  load-env.php             (39 lines)  Loads /home/aaspaced/cred/.env via app_env(), env_value()
  database.php             (31 lines)  PDO MySQL singleton via database()
  smtp.php                 (78 lines)  Raw socket SMTP client (STARTTLS + AUTH LOGIN)

database/
  schema.sql               (142 lines) Fresh-install schema + 24 seeded clients + 23 seeded work tags
  migrations/
    20261023_client_tags.sql
    20261024_featured_projects.sql
    20261026_project_tags.sql

scripts/
  build-index-2.mjs        (53 lines)  Builds to temp dir, hashes JS+CSS (SHA-256 12-char), copies assets/index-2.{js,css}, updates ?v= in index.html & projects.html

media/hero-weekday/        14 files (7 MP4 + 7 WebM) — AUTHORITATIVE live source copied by .cpanel.yml
public/media/hero-weekday/ 14 files (same names; see discrepancy note below)
assets/index-2.{js,css}    Tracked production bundles referenced by root index.html & projects.html
index.html, projects.html  Tracked entry HTML files with ?v=<cacheKey>
index-3.html               Preserved previous homepage backup
.cpanel.yml                DirectAdmin/cPanel build + copy hook
prj-deploy.php             Static deployment status page
skills/aa-weekday-hero/SKILL.md  Repo-scoped weekday hero maintenance skill
```

---

## 3. Build & Bundle Pipeline

- **Package manager:** `pnpm@10.12.1`, **Node:** `>=20`, **Vite config:** `vite.config.js` (input `src/index.source.html`).
- **`pnpm run build` steps (`package.json`):**
  1. `vite build`
  2. Copies `assets/aa-space-design-logo.svg` and `assets/info-pages.css` into `dist/assets/`
  3. Deletes `dist/src` and hashed `dist/assets/index.source-*.js`, `dist/assets/index-[A-Za-z]*.css`
  4. Runs `node scripts/build-index-2.mjs` → builds in temp dir, writes `assets/index-2.js` and `assets/index-2.css`, updates `?v=<12-char-sha256>` in root `index.html` and `projects.html` (current cache key at `d92b3d9`: `a8916f36f8e6`)
  5. Copies `index.html`, `projects.html`, `assets/index-2.js`, and `assets/index-2.css` into `dist/`
- **Important:** `dist/index.html`, `dist/about.html`, `dist/faq.html`, `dist/privacy-policy.html`, `dist/info-pages.css`, `dist/manus-routes.json`, and `dist/assets/` are tracked in Git. Always check `git status` after running `pnpm run build`.

---

## 4. Database, Admin Dashboard & API Details

### MySQL tables (`database/schema.sql`)
- `contact_enquiries` (`status`: `'New' | 'Contacted' | 'Closed'`, `project_type`: `'Residential' | 'Commercial' | 'Renovation'`)
- `clients` (24 seeded rows, unique `slug`)
- `projects` (`status`: `'Published' | 'Archived' | 'Draft'`, `featured_order` nullable unique `1–5`, legacy `image_url`, `embed_url`, `client_id`)
- `project_media` (`media_type`: `'image' | 'drive'`, `url`, `label`, `sort_order`)
- `project_clients` (M:N link table; `api/projects.php` joins multiple client names with `, `)
- `work_tags` (23 seeded tags across 3 categories: `it-infrastructure`, `mep-services`, `interior-fit-out`)
- `project_work_tags` (M:N link table)

**One-time migration order for existing DBs:**
1. Back up MySQL
2. `20261023_client_tags.sql`
3. `20261024_featured_projects.sql`
4. `20261026_project_tags.sql`
Never run any of these twice.

### Admin dashboard (`admin/index.php`)
- **Tabs:** `messages` (default), `projects`, `deploy`
- **CSRF:** `$_SESSION['admin_csrf_token']`
- **Project/client POST actions:** `save_featured_slots`, `project_action=archive|remove`, `create_client`, `update_client`, `create_project`, `update_project`, `update` (message status/notes)
- **Deploy POST actions** (require admin login + `DEPLOY_PASSWORD` unlock + CSRF): `deploy_unlock`, `deploy_lock`, `deploy_status`, `deploy_pull`, `deploy_force_pull`, `deploy_undo` (unavailable in shell-free mode)
- **Server deploy record:** `.deploy-last.json` in `DEPLOY_WORK_TREE` (gitignored, written with `LOCK_EX` after successful webhook trigger)
- **Removed:** `Push to GitHub` button was intentionally removed in `f2d23a9`.

### Environment variables (`.env.example`, stored at `/home/aaspaced/cred/.env`)
- App: `APP_ENV`, `APP_TIMEZONE` (`Asia/Karachi`)
- DB: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` (fallback keys `DB_PASSWORD`, `MYSQL_PASSWORD`)
- Mail: `MAIL_TO`, plus SMTP vars read by `config/smtp.php`: `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME` (or `SMTP_USER`), `SMTP_PASS`, `SMTP_ENCRYPTION`, `MAIL_FROM`, `MAIL_FROM_NAME`
- Admin: `ADMIN_USERNAME`, `ADMIN_PASSWORD`, `ADMIN_PASSWORD_HASH` (preferred in prod)
- Deploy: `DEPLOY_PASSWORD`, `DEPLOY_BRANCH` (`main-g247`), `DEPLOY_REPO_PATH`, `DEPLOY_WORK_TREE`, `DEPLOY_GITHUB_URL`, `DEPLOY_WEBHOOK_URL`

---

## 5. Approved Weekday Hero Video Schedule (`src/main.jsx` & `ROADMAP.md`)

Indexed by `Date.getDay()` (Sunday = `0`). Prefix `HERO_VIDEO_MEDIA = '/media/'`. Refreshed every 60s if local weekday changes.

| Index | Day | Clip | MP4 / WebM path under `/media/` |
|---:|---|---|---|
| 0 | Sunday | Green Chair | `hero-weekday/sunday-green-chair.{mp4,webm}` |
| 1 | Monday | Bedroom Furniture | `hero-weekday/monday-bedroom.{mp4,webm}` |
| 2 | Tuesday | AA Hero House | `hero-weekday/tuesday-aa-hero-house.{mp4,webm}` |
| 3 | Wednesday | Drawing Room | `hero-weekday/wednesday-drawing-room.{mp4,webm}` |
| 4 | Thursday | Charcoal House | `hero-weekday/thursday-charcoal-house.{mp4,webm}` |
| 5 | Friday | AA Hero Sofa Blue | `hero-weekday/friday-aa-hero-sofa-blue.{mp4,webm}` |
| 6 | Saturday | Office Table | `hero-weekday/saturday-office-table.{mp4,webm}` |

*(Taro Bistro on Tuesday and TV Trolley on Friday were replaced and removed.)*

---

## 6. Verified Doc-vs-Code Discrepancies & Gotchas

Future models MUST know these so they don't act on outdated docs:

1. **Hero video & client marquee under `prefers-reduced-motion`:**
   - `README.md` / `ROADMAP.md` / `SKILL.md` still say to show only the static poster for `prefers-reduced-motion` and `Save-Data`.
   - **Actual HEAD (`bcbf05f`, `src/main.jsx:15-17`, `src/styles.css:435,438,487,915`):** Intentionally plays hero video and keeps client marquee animating in *all* browsers without gating on `prefers-reduced-motion` or `saveData`. Do not revert this unless explicitly requested.
   - Note: `src/main.jsx:129` (hero text slide rotation), `src/main.jsx:146` (dynamic project modal slideshow), and `src/ServiceSection.jsx` still respect `prefers-reduced-motion`.
2. **`dist/` ignore vs tracked:**
   - `DEPLOY-SYSTEM-STRUCTURE.md` says `dist/` is always ignored.
   - **Actual Git state:** `.gitignore` ignores `dist/`, **but** dozens of `dist/` files (e.g., `dist/index.html`, `dist/about.html`, `dist/faq.html`, `dist/privacy-policy.html`, `dist/info-pages.css`, `dist/manus-routes.json`, `dist/assets/*`) are already tracked in Git and updated by build commits.
3. **`media/hero-weekday/` vs `public/media/hero-weekday/`:**
   - Both folders contain all 14 matching filenames. Tuesday & Friday match byte-for-byte; the other 5 days have slightly different encoded file sizes between `media/` and `public/media/`.
   - `.cpanel.yml` copies `media/hero-weekday/` **after** `dist/.`, so `media/hero-weekday/` wins in production.
4. **Enquiry email transport:**
   - `CPANEL-DEPLOYMENT.md` mentions PHP `mail()`, whereas `api/submit-enquiry.php` actually uses `smtp_send()` from `config/smtp.php` (raw socket SMTP with STARTTLS).
5. **Hosting panel & deployment:**
   - Docs still say "cPanel" in many places, while actual production (`DEPLOY-SYSTEM-STRUCTURE.md` & `admin/index.php`) runs on **DirectAdmin** (`server36.hndservers.net:2083`) using `.cpanel.yml` and a shell-free webhook because `proc_open`/`shell_exec` are disabled in PHP.
6. **Hardcoded fallbacks / security hygiene note (do NOT copy values):**
   - `admin/index.php` line 74 currently contains a hardcoded fallback `DEPLOY_WEBHOOK_URL` with a UUID, and line 9 / `.env.example` contain a weak default `ADMIN_PASSWORD` fallback. If asked to harden security later, move/require those strictly via `/home/aaspaced/cred/.env` and rotate live credentials.
7. **HTTP 403 from sandboxes:**
   - An agent sandbox getting HTTP 403 on `aaspacedesign.com` may be hosting/IP ingress protection, not a broken deploy. Verify via GitHub commit, deploy logs (`$HOME/build-deploy.log`), or user browser.
8. **Environment tool availability (this VM):**
   - `node`, `npm`, `pnpm`, and `php` (`/usr/bin/php`) are all installed.
   - `node_modules/` is **not** preinstalled on fresh clone — run `pnpm install --frozen-lockfile` before `pnpm run build`.
   - `node --test` and `php -l` work immediately without installing dependencies.

---

## 7. Baseline Verification Results (at `d92b3d9`)

- `node --test admin/project-media-preview.test.js src/projectThumbnailData.test.js` → **12/12 passed, 0 failed**
- `node --check admin/project-media-preview.js && node --check admin/client-tag-picker.js` → **OK**
- `php -l admin/index.php api/*.php config/*.php prj-deploy.php` → **No syntax errors detected** (all 10 PHP files)
- `git diff --check` → **OK**
- `pnpm run build` → not run during study (`node_modules/` absent, no source files edited)

---

## 8. Recent Commit History (newest first)

- `d92b3d9` — Document deploy system structure and reusable prompt (`DEPLOY-SYSTEM-STRUCTURE.md`, `DEPLOY-SYSTEM-PROMPT.md`)
- `bcbf05f` — Play hero video and animate client marquee in all browsers
- `957cb7f` — Sync public hero weekday videos with JS weekday map
- `50bafe8` — Lighten Latest deploy status lines, drop repeated commit title
- `f2d23a9` — Remove disabled Push to GitHub button from Deploy tab
- `335ce83` — Merge Latest deploy status into deploy-commit-info box
- `c8e1db7` — Move footer deployment timestamp into NoorGee WebMaster tooltip
- `b122d6c` — Remove duplicate info and footer note from Deploy tab
- `b9ad030` — Convert commit fields to info text with tooltip
- `1eb69a4` — Show applied commit details and times in Deploy tab
- `ead3a04` — Fix trust strip collapsing into narrow column on wide screens
- `9de8723` — Fix post-hero section collapsing into narrow column on wide screens
- `372bb64` — Update footer deployment timestamp
- `4463448` — Fix shell-free deploy console syntax
- `7d730bb` — Use shell-free deployment webhook flow

---

## 9. Live Handoff Log

Append newest entries at the top so the next model immediately sees what happened last.

### 2027-01-02 — Weekday hero selector planetary symbols
- **Base/code commit:** `7dbd3e5` on `main-g247` (`Replace weekday hero labels with planetary symbols`)
- **Changes made:** Replaced the weekday abbreviations in the hero-video selector with classical astronomical symbols: Sunday `☉`, Monday `☾`, Tuesday `♂`, Wednesday `☿`, Thursday `♃`, Friday `♀`, Saturday `♄`. Kept the full English day in each button's native `title` tooltip and accessible `aria-label`; video schedule and selection behavior are unchanged. Added a symbol-font sizing rule and regenerated tracked production outputs (`assets/index-2.js`, `assets/index-2.css`, `index.html`, `projects.html`, `dist/index.html`; cache key `83db356dc843`).
- **Verification run:** `pnpm install --frozen-lockfile` and `pnpm run build` succeeded; `node --test admin/project-media-preview.test.js src/projectThumbnailData.test.js` → **12/12 passed**; both existing JS syntax checks passed; built-output checks found all seven symbols and all day names plus the selector style; `git diff --check` passed.
- **Push/Deploy status:** Code commit `7dbd3e5` pushed to `origin/main-g247`; DirectAdmin/cPanel deployment has not been triggered or confirmed.
- **Next steps:** In cPanel Git Version Control, update/pull `main-g247` and deploy HEAD `7dbd3e5`; verify the seven symbol buttons and weekday hover tooltips on the live homepage.

### 2026-12-30 — Contact modal redesign (Option A: Editorial Studio Brief)
- **Base commit:** `d92b3d9` on `main-g247`
- **Changes made:**
  - Created `src/ContactModal.jsx` and `src/contact-modal.css` implementing Option A ("Editorial Studio Brief") using brand tokens (`#FBFAF7`, `#F1EEE8`, `#E8DED4`, `#242321`, `#8A5A44`, `#66735B`, `#BB0305`, Georgia serif + Inter).
  - Features: left sand rail with real custom sofa photo vignette (`/assets/drive-gallery/selected/custom-sofa-feature.jpeg`), heritage line, Call/WhatsApp/Email rows, showroom map link; right panel with interactive **Project Type** radio cards (`Residential`, `Commercial`, `Renovation`), quick **PKR Budget** preset chips, **Preferred Call** strip, readable textarea, refined success card with direct WhatsApp shortcut + reset button, and mobile quick-contact bar (Call/WhatsApp/Email + full-width Showroom Map link) with `16px` inputs and `>=44px` tap targets. Replaced old `"first-draft form"` copy.
  - Preserved exact `/api/submit-enquiry.php` JSON payload contract (`name`, `email`, `phone_whatsapp`, `city`, `project_type`, `budget_range`, `preferred_call_date`, `preferred_call_time`, `message`, honeypot `website`).
  - Wired `ContactModal` into `src/main.jsx` (replacing legacy inline modal markup).
  - Rebuilt tracked outputs with `pnpm run build` (cache key `b78e258b3b10`): updated `assets/index-2.js`, `assets/index-2.css`, `index.html`, `projects.html`, `dist/index.html`.
- **Verification run:**
  - `node --test admin/project-media-preview.test.js src/projectThumbnailData.test.js` → **12/12 passed**
  - `node --check admin/project-media-preview.js && node --check admin/client-tag-picker.js` → **OK**
  - `php -l admin/index.php api/*.php config/*.php prj-deploy.php` → **No syntax errors**
  - `pnpm run build` → **Succeeded** (cache key `b78e258b3b10`)
  - Browser verification (`1280×712` desktop & `390×844` mobile): modal (`1060×684px`) fits desktop viewport with CTA visible, left rail balanced (`18.5px` gap), custom sofa image loads cleanly, radio cards & budget chip toggle/clear verified, mobile quick-contact bar + full-width showroom map link visible with zero horizontal overflow and `>=16px` inputs.
- **Note:** Existing unrelated homepage background carousel images (`carpentry-detail.jpg`, `custom-chair-feature.jpeg`) returned 403 in local preview because they live under `assets/` (copied by `.cpanel.yml` on live deploy) rather than `public/assets/`.
- **Push/Deploy status:** Committed & pushed to `origin/main-g247` (live DirectAdmin deployment not yet triggered/confirmed).
- **Next steps:**
  - Trigger deployment via Admin Deploy tab (**Deploy from GitHub**) or DirectAdmin Git Manager (**Fetch → Deploy**), then verify the live contact modal on `https://aaspacedesign.com`.

### 2026-12-30 — Initial project study & persistent memory setup
- **Base commit:** `d92b3d9` on `main-g247`
- **Changes made:** Created `AGENTS.md` (always-on rules + handoff protocol) and `MEMORY.md` (living project state, architecture, gotchas, baseline checks). No application code was modified.
- **Verification run:** 12/12 `node --test` passed; 2 JS files passed `node --check`; 10 PHP files passed `php -l`.
- **Push/Deploy status:** Committed & pushed to `origin/main-g247` with the contact modal handoff push.
- **Next steps / optional follow-ups:**
  - Potential future cleanup (only if requested by user): align stale notes in `README.md` / `ROADMAP.md` / `CPANEL-DEPLOYMENT.md`, sync byte sizes of the 5 differing videos between `media/hero-weekday/` and `public/media/hero-weekday/`, and remove hardcoded fallback webhook URL / default password fallback in `admin/index.php` (after confirming live `/home/aaspaced/cred/.env` has them).
