# AA Space Design

AA Space Design is the public website and project archive for **AA Associate**, an interior design and turnkey project execution business in Pakistan.

- **Live website:** https://aaspacedesign.com
- **GitHub repository:** https://github.com/Graph-e-Art/aaaspacedesign
- **Deployment branch:** `main-g247`
- **Repository default branch:** `main-g247`
- **Business/brand:** AA Associate / AA Space Design
- **Primary location:** Karachi, Pakistan

## Project purpose

The website presents AA Space Design's interior and infrastructure services, project portfolio, client galleries, contact/enquiry form, and protected administration dashboard.

Core services include:

- Commercial interiors and office fit-outs
- Space planning and office partitioning
- Carpentry, custom furniture, sofas, and joinery
- Glass installation and finishing
- Civil and structural work
- Electrical, plumbing, and HVAC coordination
- IT infrastructure, voice/data cabling, and power/data management
- Turnkey project execution and handover

The public brand voice is professional, practical, confident, and approachable. Do not invent client, project, location, completion, or service claims. Use supplied project media accurately.

## Current visual direction

Keep the existing warm editorial interior-design style:

- Warm white paper background: `#FAF8F5` / `#FBFAF7`
- Sand surface: `#E8DED4`
- Charcoal ink: `#1C1C1C` / `#242321`
- Walnut accent: `#8A5A44`
- Brand red: `#BB0305`
- Restrained spacing, thin rules, square-edged buttons, real project imagery
- Inter or the existing sans-serif stack for body/navigation
- Georgia/Times New Roman serif stack where the existing design uses editorial display headings

Preserve the existing navigation, logo, enquiry flow, section order, responsive behavior, and accessibility states when adding features.

## Technology and architecture

- **Frontend:** React, React DOM, Vite
- **Language:** JavaScript/JSX and CSS
- **Backend/admin:** PHP
- **Database:** MySQL through PDO
- **Deployment:** cPanel Git Version Control with `.cpanel.yml`
- **Package manager:** pnpm `10.12.1`
- **Node requirement:** Node `>=20`
- **Production output:** `dist/`
- **Public PHP folders:** `api/`, `admin/`, `config/`

The public React application is built from `src/` and served from generated files. The PHP admin and API are copied directly to the public document root by the cPanel deployment hook.

## Important files and folders

```text
src/
  main.jsx                 Main React application and public page structure
  styles.css               Main public-site stylesheet and responsive rules
  ProjectThumbnail.jsx     Project image/thumbnail rendering
  ProjectsArchivePage.jsx  Full project archive UI
  ServiceSection.jsx       Service presentation UI
  projectThumbnailData.js  Project thumbnail data and helpers

admin/
  index.php                Protected admin dashboard, project form, client tags
  project-media-preview.js Project media previews and dynamic media rows
  project-media-preview.test.js Focused Drive/media helper tests
  client-tag-picker.js     Client tag picker interactions

api/
  submit-enquiry.php       Public enquiry endpoint
  projects.php             Project archive API
  project-filters.php      Project filtering API
  clients.php              Client gallery API
  admin-project.php        Admin project API support

config/
  database.php             PDO/MySQL connection loading
  load-env.php             Private environment loading
  smtp.php                 Mail configuration

database/
  schema.sql               Fresh-install schema
  migrations/              One-time migrations for existing databases

public/
  Static public assets, manifest, icons, and route manifest

media/
  hero-weekday/            Seven approved MP4 clips and WebM fallbacks

skills/
  aa-weekday-hero/SKILL.md Project workflow for weekday hero updates

dist/
  Generated production output used by cPanel deployment

scripts/
  build-index-2.mjs        Secondary homepage/archive build step

.cpanel.yml                cPanel deployment tasks
CPANEL-DEPLOYMENT.md       Detailed deployment and migration notes
ROADMAP.md                 Approved weekday hero mapping and release criteria
skills/aa-weekday-hero/    Repository-scoped weekday video workflow
brand-spec.md              Brand and asset rules
ideas.md                   Design direction and content ground truth
```

The weekday hero manifest is in `src/main.jsx`; the approved seven-day map, clip ranges, and public URLs are in `ROADMAP.md`. Keep the actual video files in the repository's `media/hero-weekday/` directory so cPanel serves them from the website domain, not from Google Drive.

## Public pages and routes

- `/` — approved public homepage
- `/projects.html` — published project archive with date filters and pagination
- `/about.html` — About page
- `/faq.html` — FAQ page
- `/privacy-policy.html` — privacy policy
- `/admin/` — protected dashboard
- `/admin/?tab=messages` — User Messages
- `/admin/?tab=projects` — Projects Submit
- `/api/submit-enquiry.php` — enquiry submission endpoint
- `/manus-routes.json` — public route manifest

## Admin dashboard rules

The admin dashboard stores project content in MySQL. Project content changes do **not** create Git commits. GitHub tracks application code, database schema, migrations, and deployment configuration only.

Before creating a project entry:

1. Open `/admin/?tab=projects`.
2. Search the Published project entries list for an existing matching project.
3. Edit an existing project instead of creating a duplicate.
4. Confirm client, title, description, status, month/year, work tags, and media.
5. Use **Save changes** for edits and verify the resulting project list.

The project form currently uses this layout:

- Date, month, and portfolio position on the left
- Work-type tags on the right
- Title and description below
- Project media rows below the description
- Status inside `project-form-actions`, before **Save changes**, when editing

Work tags are grouped into:

- IT Infrastructure & Structured Cabling
- MEP Services: Electrical, Plumbing & HVAC
- Interior Fit-out, Carpentry & Furniture Works

The five Portfolio positions are unique. Do not assign a slot without checking for an existing conflict.

## Project media rules

Use the Project media rows for images and Google Drive videos.

- Image rows use `media_type=image`.
- Google Drive video rows use `media_type=drive`.
- Google Drive files must be shared as **Anyone with the link · Viewer**.
- Add a clear label such as `Table`, `Sitting area`, `Sofa`, or `Video overview`.
- Empty extra media rows are allowed; the first required row must not be broken.
- Do not add malformed or incomplete Drive IDs.
- When editing legacy projects, preserve valid existing media unless the user explicitly requests removal.

A previous submission bug was fixed in `admin/project-media-preview.js`: dynamically cloned empty media rows now remove the `required` attribute, so browser validation does not block the request before PHP/API/database processing.

## Database and secrets

Never commit real credentials, passwords, database DSNs, or private environment files.

Production credentials are stored outside the public document root at:

```text
/home/aaspaced/cred/.env
```

Expected private values include:

```text
DB_HOST=...
DB_NAME=...
DB_USER=...
DB_PASS=...
ADMIN_USERNAME=...
ADMIN_PASSWORD=...
ADMIN_PASSWORD_HASH=...
MAIL_TO=...
```

The initial agreed admin credentials were `admin` / `1234`; change them after deployment and do not write live credentials into this README or source code.

Back up MySQL before running any migration. One-time migrations must not be run twice. For existing installations, apply migrations in the documented order in `CPANEL-DEPLOYMENT.md` before deploying code that depends on their columns/tables.

## Local development and checks

From the repository root:

```bash
pnpm install --frozen-lockfile
pnpm run dev
```

Run focused media tests and build checks:

```bash
node --test admin/project-media-preview.test.js
node --check admin/project-media-preview.js
pnpm run build
git diff --check
```

`pnpm run build` regenerates tracked production outputs, including homepage/archive bundle references. Review generated changes and commit the intended generated files with the source change. The sandbox may not have PHP CLI installed; if `php -l` is unavailable, report that limitation and validate PHP through cPanel/live deployment logs or an environment with PHP installed.

## Git and delivery workflow for future AI agents

Follow this sequence before changing code:

1. Read this README, `CPANEL-DEPLOYMENT.md`, `brand-spec.md`, and `ideas.md` when relevant.
2. Run `git status --short --branch` and `git log -5 --oneline --decorate`.
3. Fetch the current remote branch before editing:

   ```bash
   git fetch origin main-g247
   ```

4. Inspect the existing implementation. Reuse current patterns and avoid duplicate CSS, routes, database columns, or project records.
5. Make the smallest focused change.
6. Run relevant tests, syntax checks, production build, and `git diff --check`.
7. Review generated build files before committing.
8. Commit with a clear conventional commit message.
9. Push only to `origin/main-g247` unless the project owner explicitly changes the workflow.
10. Never force-push, rewrite history, or commit secrets.
11. After pushing, deploy through cPanel Git Version Control and verify the live result.

Current recent implementation commits include:

- `8778180` — fixed empty extra project media row validation
- `a549659` — compacted Work-type tag picker
- `8250817` — aligned project form controls and moved Status into actions
- `bb75f2b` — separated mobile logo, site name, menu, and WhatsApp controls

## cPanel deployment

The repository is connected to cPanel Git Version Control. The deployment branch must remain `main-g247`.

Recommended deployment steps:

1. cPanel **Git Version Control**: run **Update from Remote** / Pull or Fetch.
2. Confirm the checked-out HEAD is the intended GitHub commit.
3. Run **Deploy HEAD Commit**.
4. Confirm the deployment log shows dependency installation, `pnpm run build` or `npm run build`, and the copy tasks.
5. Clear browser cache or use a private window.
6. Verify the public homepage, `/projects.html`, `/admin/?tab=projects`, media previews, and enquiry submission.

`.cpanel.yml` currently:

- Builds the Vite project with pnpm, with npm fallback.
- Copies `dist/.` to `$HOME/domains/aaspacedesign.com/public_html/` for the current main domain.
- Copies `index-3.html` and root `assets/`.
- Copies `media/hero-weekday/` into the domain's public `/media/hero-weekday/` path and sets video files to public-readable permissions.
- Copies `api/`, `admin/`, `config/`, and `prj-deploy.php`.

For the approved day-to-video mapping and live URLs, see `ROADMAP.md`; for the update, push, and deployment procedure, see `skills/aa-weekday-hero/SKILL.md` and `CPANEL-DEPLOYMENT.md`.

If the domain is an addon domain, update `DEPLOYPATH` to the actual addon document root. Do not assume `$HOME/public_html/` is correct for every cPanel domain.

## Deployment troubleshooting

If the public site shows a blank page:

- Confirm the document root matches `DEPLOYPATH`.
- Confirm deployed `index.html` exists.
- Confirm deployed `/assets/index-*.js` exists.
- Check browser console for missing `/assets/...` files.
- Read the cPanel build log.
- Confirm the deployment copied `dist/.` after a successful build.

If the live site returns HTTP 403 from an agent sandbox, do not assume the code failed. The response may be cPanel/IP ingress protection. Check GitHub commit status and cPanel deployment logs, then verify from an allowed browser/device.

## AI handoff requirements

Any AI working on this repository must:

- Read this README before editing.
- Check the current branch and recent commits.
- Preserve `main-g247` and the cPanel workflow.
- Inspect existing code before adding new code.
- Keep public copy accurate and avoid unsupported claims.
- Never expose or request secrets in repository files.
- Check for duplicate project records before creating live content.
- Treat MySQL content updates separately from Git code changes.
- Run relevant checks before committing.
- Explain exactly which commit was created and whether cPanel deployment was confirmed.
