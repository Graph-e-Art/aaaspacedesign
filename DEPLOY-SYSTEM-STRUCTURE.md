# Deploy System — Structure

یہ دستاویز AA Associate / Interior Hub (`aaspacedesign.com`) کے موجودہ deploy system کا مکمل structure ہے۔ مقصد: اسی نظام کو سمجھنا اور کسی اور project میں دوبارہ بنانا آسان ہو۔

---

## 1. ایک نظر میں flow

```text
Development computer
  └─ git commit  ──►  git push
                         │
                         ▼
                    GitHub repository (branch: main-g247)
                         │
              ┌──────────┴──────────┐
              │                     │
   Admin Deploy tab            DirectAdmin Git Manager
   "Deploy from GitHub"        Fetch → Deploy (manual)
              │                     │
              └──────────┬──────────┘
                         ▼
              DirectAdmin webhook / Git deployment
                         │
                         ▼
              .cpanel.yml tasks run on server
                         │
                         ▼
              public_html (live site)
```

دو باتیں بنیادی ہیں:

1. **Server پر PHP سے `shell_exec` / `proc_open` disabled ہے** — اس لیے server خود `git pull` نہیں کر سکتا۔ اصل کام DirectAdmin کرتا ہے۔
2. **Admin Deploy tab صرف trigger + record ہے** — وہ webhook بھیجتا ہے، GitHub سے latest commit پڑھتا ہے، اور `.deploy-last.json` میں record لکھتا ہے۔ فائلیں copy کرنے کا اصل کام `.cpanel.yml` کرتا ہے۔

---

## 2. Server پر paths اور hosting

| چیز | موجودہ value |
|---|---|
| Domain | `aaspacedesign.com` |
| Hosting panel | DirectAdmin (server: `server36.hndservers.net`) |
| Live document root (`DEPLOY_WORK_TREE`) | `/home/aaspaced/domains/aaspacedesign.com/public_html` |
| Bare repo (`DEPLOY_REPO_PATH`) | `/home/aaspaced/domains/aaspacedesign.com/aaaspacedesign.git` |
| Private env file | `/home/aaspaced/cred/.env` (public_html سے باہر) |
| Deploy branch | `main-g247` |
| GitHub repo | `https://github.com/Graph-e-Art/aaaspacedesign` |
| Webhook | `https://server36.hndservers.net:2083/api/git/user/aaspaced/uuid/<UUID>/webhook` |

> کسی نئے project میں صرف یہ values بدلنی ہیں۔ کوئی password یا webhook UUID کبھی GitHub پر commit نہ کریں۔

---

## 3. Repository structure (deploy کے حوالے سے)

```text
repo/
├── .cpanel.yml                  # Server deployment tasks (build + copy)
├── .env.example                 # تمام env variables کی مثال (secret کے بغیر)
├── .gitignore                   # dist/, .env, .deploy-last.json ignore
├── package.json                 # build script: vite build + custom steps
├── vite.config.js               # Vite config (React plugin, src/index.source.html input)
├── scripts/
│   └── build-index-2.mjs        # اصل app bundle بنانا + cache-busting
├── src/
│   ├── main.jsx                 # Homepage React app
│   ├── styles.css               # Frontend CSS
│   └── index.source.html        # Vite entry HTML
├── public/                      # Vite اسے dist/ میں copy کرتا ہے
│   ├── media/hero-weekday/      # Hero videos (public URLs: /media/hero-weekday/...)
│   └── assets/...               # Logo, images, static files
├── media/hero-weekday/          # Videos کا source of truth (.cpanel.yml یہیں سے copy کرتا ہے)
├── assets/                      # Generated: index-2.js, index-2.css (tracked)
├── index.html                   # Generated entry (cache key ?v=...)
├── projects.html                # Generated archive entry
├── api/                         # PHP APIs (server پر copy ہوتے ہیں)
├── admin/
│   └── index.php                # Admin dashboard + Deploy tab (اصل deploy logic یہیں ہے)
├── config/
│   └── database.php             # app_env() + env_value() helpers، .env loader
└── prj-deploy.php               # چھوٹا deployment-status page (copy ہوتا ہے)
```

**Generated / tracked files:** `assets/index-2.js`, `assets/index-2.css`, `index.html`, `projects.html` — یہ build سے بنتے ہیں لیکن Git میں commit ہوتے ہیں تاکہ server پر بغیر build کے بھی پرانا bundle چل سکے۔ `dist/` ہمیشہ ignored ہے۔

---

## 4. Build system

### 4.1 `package.json` → `build` script

```text
vite build
  && cp assets/aa-space-design-logo.svg dist/assets/aa-space-design-logo.svg
  && cp assets/info-pages.css dist/assets/info-pages.css
  && rm -rf dist/src
  && rm -f dist/assets/index.source-*.js dist/assets/index-[A-Za-z]*.css
  && node scripts/build-index-2.mjs
  && cp index.html dist/index.html
  && cp projects.html dist/projects.html
  && cp assets/index-2.js dist/assets/index-2.js
  && cp assets/index-2.css dist/assets/index-2.css
```

### 4.2 `scripts/build-index-2.mjs` کیا کرتا ہے

1. Vite سے temp folder میں build کرتا ہے۔
2. `index.source-*.js` اور `index-*.css` ڈھونڈتا ہے (دونوں میں سے ایک ایک ہونا لازمی ہے، ورنہ error)۔
3. دونوں کا SHA-256 hash نکال کر 12-char **cache key** بناتا ہے۔
4. Bundle کو `assets/index-2.js` اور `assets/index-2.css` میں copy کرتا ہے۔
5. `index.html` اور `projects.html` میں `?v=<cacheKey>` لگا کر bundle references update کرتا ہے — اس سے browser نیا version فوراً لیتا ہے، پرانا cache نہیں چلتا۔

### 4.3 مقامی (local) build command

```bash
pnpm build
```

Node `>=20` چاہیے۔ `pnpm-lock.yaml` سے exact versions آتے ہیں (`--frozen-lockfile`)۔

---

## 5. Server deployment — `.cpanel.yml`

یہ فائل server پر DirectAdmin/cPanel Git deployment کے وقت چلتی ہے۔ ترتیب:

```yaml
deployment:
  tasks:
    - export DEPLOYPATH=$HOME/domains/aaspacedesign.com/public_html/
    # 1) Server پر fresh build (pnpm یا npm)، log: $HOME/build-deploy.log
    - (set -e; if command -v pnpm ...; then pnpm install --frozen-lockfile && pnpm run build; elif npm ...; fi) > $HOME/build-deploy.log 2>&1
    # 2) Hero videos copy (media/ -> public_html/media/hero-weekday/)
    - /bin/mkdir -p "$DEPLOYPATH/media/hero-weekday"
    - /bin/cp -R media/hero-weekday/. "$DEPLOYPATH/media/hero-weekday/"
    - /bin/chmod 755 "$DEPLOYPATH/media/hero-weekday"
    - /bin/chmod 644 "$DEPLOYPATH/media/hero-weekday"/*
    # 3) Build output live پر copy
    - /bin/cp -R dist/. $DEPLOYPATH
    - /bin/cp dist/about.html dist/faq.html dist/privacy-policy.html $DEPLOYPATH
    - /bin/cp dist/info-pages.css $DEPLOYPATH/info-pages.css
    - /bin/cp index-3.html $DEPLOYPATH
    - /bin/cp -R assets/. $DEPLOYPATH/assets/
    # 4) PHP code copy
    - /bin/cp -R api admin config $DEPLOYPATH
    - /bin/cp prj-deploy.php $DEPLOYPATH
```

اہم اصول:

- `set -e` — کوئی step fail ہو تو deployment رک جائے گی، آدھا update live نہیں ہوگا۔
- Build log ہمیشہ `$HOME/build-deploy.log` میں جاتا ہے — مسئلہ ہو تو پہلے یہیں دیکھیں۔
- نئے project میں صرف یہ بدلنا ہے: `DEPLOYPATH`، copy ہونے والے folders/files کی فہرست، اور build command۔

---

## 6. Admin Deploy tab — `admin/index.php`

Deploy tab اسی ایک PHP فائل میں ہے۔ تین حصے ہیں: (1) config/env، (2) helper functions، (3) POST handlers + UI۔

### 6.1 Config — env سے آتا ہے (`/home/aaspaced/cred/.env`)

| Variable | کام |
|---|---|
| `DEPLOY_PASSWORD` | Deploy console unlock کا الگ password (admin login سے الگ) |
| `DEPLOY_BRANCH` | Target branch (default: `main-g247`) |
| `DEPLOY_REPO_PATH` | Bare repo کا server path |
| `DEPLOY_WORK_TREE` | Live `public_html` کا path |
| `DEPLOY_GITHUB_URL` | GitHub repo URL |
| `DEPLOY_WEBHOOK_URL` | DirectAdmin webhook URL (UUID سمیت) |

Loading: `config/database.php` میں `app_env()` فائل پڑھتا ہے، `env_value()` value نکالتا ہے۔ Defaults code میں ہیں تاکہ env نہ ہو تو بھی panel crash نہ ہو۔

> **Security rule:** اصل `.env` کبھی GitHub پر نہیں جاتا۔ صرف `.env.example` commit ہوتا ہے جس میں placeholder values ہیں۔

### 6.2 Helper functions

| Function | کام |
|---|---|
| `deploy_http_request(url, method, body)` | cURL wrapper — GitHub API اور webhook دونوں کے لیے، `[status, body]` واپس کرتا ہے |
| `deploy_github_status(url, branch)` | GitHub API سے latest commit کی سادہ text summary |
| `deploy_github_latest_commit(url, branch)` | GitHub API سے structured data: `sha`, `short` (7 chars)، `title`، `body`، `author`، `timestamp`، `url` |
| `deploy_trigger_webhook(webhookUrl, githubUrl, branch)` | DirectAdmin کو POST بھیجتا ہے: `{ref: "refs/heads/<branch>", after: "manual", repository: {full_name: "owner/repo"}}` |
| `deploy_format_pkt(timestamp)` | Timestamp کو `Asia/Karachi` میں `d M Y · h:i A PKT` بنا دیتا ہے |
| `deploy_age_text(from, now)` | "1 minute ago" / "2 hours ago" جیسی relative age |
| `deploy_last_deploy_file()` | `.deploy-last.json` کا path (`DEPLOY_WORK_TREE` کے اندر) |
| `deploy_read_last_deploy()` / `deploy_write_last_deploy(record)` | Record پڑھنا/لکھنا (JSON، `LOCK_EX` کے ساتھ) |
| `admin_terminal_html(output)` | Terminal output کو escape کر کے keyword highlight کرتا ہے |

GitHub API endpoint: `GET https://api.github.com/repos/<owner>/<repo>/commits/<branch>` — بغیر token کے public repo کے لیے کافی ہے۔

### 6.3 POST actions

تمام actions کے لیے تین شرائط: (1) admin login، (2) deploy unlock (`DEPLOY_PASSWORD`)، (3) CSRF token match (`hash_equals`)۔

| Action | Button | کیا کرتا ہے |
|---|---|---|
| `deploy_unlock` / `deploy_lock` | Unlock / Lock console | Session flag `deploy_authenticated` set/unset |
| `deploy_status` | **Check Status** | GitHub latest commit + آخری deploy record compare کر کے Terminal History میں لکھتا ہے: site up-to-date ہے یا نیا commit deploy ہونا باقی ہے |
| `deploy_pull` | **Deploy from GitHub** | GitHub latest commit پڑھتا ہے → webhook trigger کرتا ہے → کامیاب ہو تو `.deploy-last.json` میں record لکھتا ہے |
| `deploy_force_pull` | **Force Deploy** | `deploy_pull` جیسا ہی، confirm dialog کے ساتھ |
| `deploy_undo` | **Undo Local** | Shell-free mode میں unavailable — صرف message لکھتا ہے کہ DirectAdmin Deploy استعمال کریں |

**Disabled / ہٹایا گیا:** `Push to GitHub (server disabled)` — server → GitHub direction۔ PHP Git چلا نہیں سکتا اس لیے یہ button ہمیشہ سے ناکام تھا۔ اسے UI اور handler دونوں سے مکمل ہٹا دیا گیا ہے تاکہ confusion نہ ہو۔ اصل push development computer سے ہوتا ہے۔

### 6.4 UI — Deploy tab کے تین blocks

1. **Git Deployment panel**
   - Meta: Target branch، Repository path + Working tree، GitHub repository link، Deploy webhook (`DirectAdmin`)
   - Buttons: Check Status، Deploy from GitHub، Force Deploy، Undo Local، Lock console
   - `.deploy-commit-info` box:
     - **Latest deploy status** (ہلکی lines): GitHub کا latest commit — صرف short SHA + committed time/age؛ Live site پر last applied commit — صرف short SHA + applied time/age۔ Title یہاں repeat نہیں ہوتا۔
     - **Commit title** (read-only info text + `?` tooltip): GitHub latest commit کی پہلی line
     - **Extended description** (read-only): باقی commit message

2. **Terminal History panel** — اسی request/action کا log۔ Page refresh پر واپس default message پر چلا جاتا ہے ("Shell-free deployment mode is active...")۔ یہ مستقل record نہیں ہے؛ مستقل record `.deploy-last.json` ہے۔

3. **Notice bar** — ہر action کے بعد اوپر success/error message۔

### 6.5 `.deploy-last.json` — deploy record

Webhook کامیاب ہونے پر یہ فائل live working tree میں بنتی ہے:

```json
{
  "sha": "full-sha",
  "short": "f2d23a9",
  "title": "Remove disabled Push to GitHub button from Deploy tab",
  "body": "extended description...",
  "author": "Name",
  "commit_at": 1766483700,
  "deployed_at": 1766483760,
  "branch": "main-g247",
  "url": "https://github.com/.../commit/..."
}
```

- `.gitignore` میں ہے — کبھی commit نہیں ہوتی۔
- اسی سے "Last applied to this live site" بنتا ہے، چاہے page refresh ہو جائے۔

---

## 7. روزمرہ کا deploy عمل (manual steps)

```text
1. Development computer پر کام کریں
2. git add + git commit (message: پہلی line = title، باقی = extended description)
3. git push origin main-g247
4. طریقہ A (تجویز کردہ): Admin → Deploy tab → Unlock → Deploy from GitHub
   طریقہ B: DirectAdmin → Git Manager → Fetch → Deploy
5. چند منٹ رکیں، پھر live site کو Ctrl+Shift+R سے hard refresh کر کے چیک کریں
6. مسئلہ ہو تو: Terminal History دیکھیں، پھر DirectAdmin Git Manager Logs، پھر $HOME/build-deploy.log
```

پہلا deploy ہمیشہ طریقہ B (DirectAdmin) سے کریں تاکہ webhook/`.cpanel.yml` کا راستہ ایک بار verify ہو جائے۔

---

## 8. Security checklist

- [ ] اصل secrets صرف `/home/<user>/cred/.env` میں — GitHub پر کبھی نہیں
- [ ] `.env.example` میں صرف placeholders
- [ ] `DEPLOY_PASSWORD` admin password سے الگ اور لمبا unique
- [ ] ہر POST پر CSRF token (`hash_equals`) + deploy unlock session
- [ ] Session cookies: `httponly`, `secure` (HTTPS پر)، `samesite=Lax`
- [ ] Terminal output ہمیشہ `htmlspecialchars` سے escape
- [ ] `.deploy-last.json` اور `.env` دونوں `.gitignore` میں
- [ ] Webhook UUID rotate کریں اگر کبھی leak ہونے کا شبہ ہو

---

## 9. Troubleshooting

| علامت | وجہ / حل |
|---|---|
| Deploy tab کہے "DEPLOY_PASSWORD is not configured" | `/home/<user>/cred/.env` میں `DEPLOY_PASSWORD` غائب ہے |
| "Deployment session has expired" | CSRF/unlock session ختم — دوبارہ unlock کریں |
| Webhook failed (HTTP …) | Webhook URL/UUID غلط ہے، یا DirectAdmin Git Manager میں repo سیٹ نہیں — Logs دیکھیں |
| Deploy کے بعد site پرانی دکھے | Browser cache — Ctrl+Shift+R؛ پھر بھی پرانا ہو تو DirectAdmin Logs + `build-deploy.log` |
| Build log میں `pnpm` not found | Server پر Node/pnpm install کریں، یا `.cpanel.yml` میں npm fallback یقینی بنائیں |
| `Latest commit` خالی آئے | GitHub API fail — repo public ہے؟ branch نام درست ہے؟ |
| Hero video 404 (Tuesday/Friday) | `public/media/hero-weekday/` اور `media/hero-weekday/` sync ہیں؟ JS جو فائل مانگتا ہے وہ `public/` میں ہونی چاہیے |

---

## 10. کسی نئے project میں یہ نظام لگانے کے لیے تبدیلیاں

صرف یہ مقامات بدلنے ہیں، منطق وہی رہتی ہے:

1. `.env.example` + server `.env`: `DEPLOY_BRANCH`, `DEPLOY_REPO_PATH`, `DEPLOY_WORK_TREE`, `DEPLOY_GITHUB_URL`, `DEPLOY_WEBHOOK_URL`, `DEPLOY_PASSWORD`
2. `.cpanel.yml`: `DEPLOYPATH`، build command، copy ہونے والی فہرست
3. `package.json` build script: نئے project کی build/copy steps
4. `admin/index.php`: defaults میں branch/path/repo URL (env نہ ہو تب کے لیے)
5. `.gitignore`: `.deploy-last.json`، `.env`، `dist/` ضرور شامل کریں

مکمل reusable prompt کے لیے `DEPLOY-SYSTEM-PROMPT.md` دیکھیں۔
