# AGENTS.md — AA Space Design Project Instructions

Always follow these instructions when working in this repository. They keep work continuous and consistent even when switching AI models or starting a new session.

## 1. Start-of-session protocol (Model Handoff)

Before editing any file:
1. Read `MEMORY.md` in the repository root for current verified state, doc-vs-code gotchas, and the latest handoff log.
2. Run:
   - `git status --short --branch`
   - `git log -n 5 --oneline --decorate`
   - `git fetch origin main-g247` (when syncing with remote)
3. Check relevant source-of-truth docs for the area you are touching:
   - General & admin rules: `README.md`
   - Visual/brand rules: `brand-spec.md`, `ideas.md`
   - Deployment flow: `DEPLOY-SYSTEM-STRUCTURE.md`, `CPANEL-DEPLOYMENT.md`, `.cpanel.yml`
   - Weekday hero videos: `ROADMAP.md`, `skills/aa-weekday-hero/SKILL.md`

## 2. Project snapshot

- **Brand:** AA Associate / AA Space Design (Karachi, Pakistan)
- **Live site:** https://aaspacedesign.com
- **Repo:** `Graph-e-Art/aaaspacedesign`
- **Default & deploy branch:** `main-g247` (never switch or force-push)
- **Stack:** React + Vite (JSX/CSS, `pnpm@10.12.1`, Node `>=20`) + PHP (PDO/MySQL) + DirectAdmin/cPanel Git webhook deployment
- **Core separation:** App code, schema, migrations, and deploy config live in Git. Project entries, clients, enquiries, and tags live in **MySQL** (admin changes do NOT create Git commits).

## 3. Build, test, and lint commands

Run from repo root:

```bash
# Always available without node_modules:
node --test admin/project-media-preview.test.js src/projectThumbnailData.test.js
node --check admin/project-media-preview.js
node --check admin/client-tag-picker.js
php -l admin/index.php api/*.php config/*.php prj-deploy.php
git diff --check

# Needed before Vite build if node_modules/ is missing:
pnpm install --frozen-lockfile
pnpm run build
```

Note: `pnpm run build` runs Vite, cleans stray source bundles in `dist/`, runs `scripts/build-index-2.mjs` (updates `assets/index-2.js`, `assets/index-2.css`, and cache-bust `?v=<sha256-12>` in `index.html` and `projects.html`), and copies outputs into `dist/`. Review and commit the intended generated files with your source change.

## 4. Non-negotiable rules & verified gotchas

- **Follow actual HEAD code over older docs** (see `MEMORY.md` §6 for the full discrepancy list):
  - **Hero video & client marquee (`bcbf05f`):** Do NOT re-add `prefers-reduced-motion` or `saveData` guards that hide/disable the hero video or freeze the client marquee — they are intentionally enabled in all browsers.
  - **Hero media source of truth:** `.cpanel.yml` copies `media/hero-weekday/` directly into `$DEPLOYPATH/media/hero-weekday/` *after* `dist/`. Update `media/hero-weekday/` (and keep `public/media/hero-weekday/` filenames in sync). Keep `HERO_VIDEO_MEDIA='/media/'` with relative manifest paths `hero-weekday/<file>`.
  - **Tracked generated files:** `assets/index-2.js`, `assets/index-2.css`, `index.html`, `projects.html`, AND parts of `dist/` (such as `dist/index.html`, `dist/about.html`, `dist/faq.html`, `dist/privacy-policy.html`, `dist/info-pages.css`, `dist/assets/`) are already tracked in Git even though `dist/` is listed in `.gitignore`. Check `git status` and commit updated tracked build outputs with source changes.
  - **Shell-free deployment:** PHP cannot run `shell_exec`/`proc_open` on the live DirectAdmin server. The Admin Deploy tab triggers a webhook and records `.deploy-last.json`; `.cpanel.yml` performs the actual build and copy (log: `$HOME/build-deploy.log`). Do not re-add a server-side "Push to GitHub" button.
  - **Footer timestamp:** Lives inside the `NoorGee WebMaster` link tooltip (`title` / `data-stamp`) in `src/main.jsx`.
- **Secrets & security:**
  - Never commit `.env`, `.deploy-last.json`, real credentials, passwords, DSNs, or webhook UUIDs. Real secrets belong only in `/home/aaspaced/cred/.env`.
  - Never copy the hardcoded fallback webhook URL or default password from legacy files into new docs/code.
- **Content & brand integrity:**
  - Preserve the warm editorial palette (`#FAF8F5`/`#FBFAF7` paper, `#E8DED4` sand, `#1C1C1C`/`#242321` charcoal, `#8A5A44` walnut, `#BB0305` brand red), typography (Inter body, Georgia/Times serif display headings), navigation, enquiry flow, and section order.
  - Do not invent client, project, location, or completion claims. Match images accurately (do not label a chair/workshop image as a sofa).
  - Admin content: search existing Published projects before creating a new entry; Portfolio slots `1–5` are unique.
- **Database safety:** Back up MySQL before migrations. One-time migrations (`20261023`, `20261024`, `20261026`) must never be run twice.
- **Git safety:** Make minimal, focused changes. Commit with a clear message (first line = title shown in Deploy tab; body = extended description). Push only to `origin/main-g247` when asked/appropriate. Never force-push or rewrite history. Do not claim live deployment succeeded unless confirmed.

## 5. End-of-session protocol (Save Memory Before Stopping)

Whenever you finish a meaningful task — or before stopping because of limits — update the **Live Handoff Log** section in `MEMORY.md` with:
- Date, branch, and HEAD commit hash
- What you changed (and files touched)
- Tests/checks/build run and their results
- Whether changes are pushed and/or deployed on DirectAdmin/cPanel
- Exact next pending steps or open issues

Never put secrets, tokens, or passwords in `MEMORY.md` or `AGENTS.md`.
