# Deploy System — Reusable Prompt

اس فائل کا مقصد: کسی بھی نئے project (GitHub repo + DirectAdmin/cPanel shared hosting + PHP admin) پر یہی deploy system بنوانا ہو تو اس prompt کو کسی بھی AI agent/assistant کو دیں۔

---

## Prompt (یہاں سے copy کریں)

```text
تم ایک senior full-stack developer ہو۔ اس project کے لیے GitHub → DirectAdmin/cPanel
shared-hosting deploy system بناؤ، بالکل اسی structure کے ساتھ جو AA Associate
(aaspacedesign.com) پر چل رہا ہے۔ پہلے موجودہ repo کو مکمل پڑھو، پھر نیچے کے rules پر
عمل کرو۔ کوئی secret (password، webhook UUID، token) کبھی GitHub پر commit نہ کرنا۔

=== HOSTING / PATHS (ان placeholders کو اصل values سے بدلو) ===
- Domain: <DOMAIN>
- Hosting: DirectAdmin، server: <SERVER_HOST> (مثلاً server36.hndservers.net)
- GitHub repo: <GITHUB_URL> (مثلاً https://github.com/<OWNER>/<REPO>)
- Deploy branch: <BRANCH> (مثلاً main-g247)
- Live document root: /home/<CPANEL_USER>/domains/<DOMAIN>/public_html
- Bare repo path: /home/<CPANEL_USER>/domains/<DOMAIN>/<REPO>.git
- Private env file: /home/<CPANEL_USER>/cred/.env  (public_html سے باہر)
- Webhook: https://<SERVER_HOST>:2083/api/git/user/<CPANEL_USER>/uuid/<WEBHOOK_UUID>/webhook
- Server پر PHP سے shell_exec / proc_open disabled ہے — اس لیے server خود git pull
  نہیں کرے گا۔ اصل deployment DirectAdmin webhook + .cpanel.yml tasks سے ہوگی۔

=== BUILD SYSTEM ===
1. package.json میں build script اسی انداز میں بناؤ:
   - پہلے Vite (یا جو framework ہے) سے build کرو
   - پھر custom post-build steps: ضروری static files dist/ میں copy کرو،
     temporary build artifacts صاف کرو
   - آخر میں ایک node script (scripts/build-index-2.mjs جیسا) چلاؤ جو:
     a) temp folder میں دوبارہ build کرے
     b) generated JS/CSS bundle ڈھونڈے (ایک ایک ہونا لازمی، ورنہ error)
     c) دونوں کا SHA-256 hash سے 12-char cache key بنائے
     d) bundle کو assets/index-2.js اور assets/index-2.css میں رکھے
     e) index.html / projects.html (جو بھی entry files ہوں) میں ?v=<cacheKey> لگا کر
        bundle references update کرے تاکہ browser پرانا cache نہ چلائے
   - dist/index.html، dist/projects.html وغیرہ dist/ میں copy کرو
2. Node >= 20 فرض کرو۔ lockfile (pnpm-lock.yaml) commit کرو تاکہ server پر
   --frozen-lockfile سے exact install ہو۔
3. Build کے بعد git status چیک کرو: generated files (assets/index-2.js,
   assets/index-2.css, index.html, projects.html) tracked ہیں اور commit ہوں گی؛
   dist/ ہمیشہ ignored رہے گا۔

=== SERVER DEPLOYMENT (.cpanel.yml) ===
repo root میں .cpanel.yml بناؤ:
- DEPLOYPATH = live document root
- پہلا task: (set -e; pnpm install --frozen-lockfile && pnpm run build،
  ورنہ npm fallback) — سارا output $HOME/build-deploy.log میں redirect کرو
- اگر کوئی media/static source folder ہے تو اسے live پر copy کرو (mkdir -p، cp -R،
  chmod 755 folder، chmod 644 files)
- پھر dist/ کی ساری contents DEPLOYPATH پر copy کرو
- ضروری extra HTML/CSS files اگر dist/ سے باہر ہیں تو الگ copy کرو
- آخر میں PHP folders (api/ admin/ config/ وغیرہ) اور کوئی status script
  (prj-deploy.php جیسی) copy کرو
قاعدہ: set -e لازمی ہے تاکہ کوئی step fail ہو تو آدھا deploy live نہ ہو۔

=== ADMIN DEPLOY TAB (admin/index.php میں، ?tab=deploy) ===
ایک ہی PHP فائل میں admin dashboard ہے؛ Deploy tab اسی میں شامل کرو۔

Config (env سے، config/database.php کے app_env() / env_value() helpers استعمال کرو):
- DEPLOY_PASSWORD      — deploy console کا الگ password (admin login سے مختلف)
- DEPLOY_BRANCH        — default <BRANCH>
- DEPLOY_REPO_PATH     — bare repo path (default اوپر والا)
- DEPLOY_WORK_TREE     — live public_html path (default اوپر والا)
- DEPLOY_GITHUB_URL    — GitHub repo URL (default اوپر والا)
- DEPLOY_WEBHOOK_URL   — DirectAdmin webhook URL (default اوپر والا؛ اصل UUID صرف
                         server کی .env میں، code میں default کے طور پر صرف تب رکھو
                         جب user خود کہے — ورنہ خالی چھوڑو)

Security (لازمی):
- Admin login: username + password_verify(hash) یا hash_equals؛ login پر
  session_regenerate_id(true)
- Deploy tab الگ سے unlock: DEPLOY_PASSWORD، session flag deploy_authenticated
- ہر POST پر CSRF token: $_SESSION['admin_csrf_token']، hash_equals سے compare
- Session cookie: httponly + secure (HTTPS) + samesite=Lax
- Terminal output ہمیشہ htmlspecialchars سے escape کر کے دکھاؤ
- اصل .env کبھی commit نہ کرو؛ صرف .env.example (placeholders کے ساتھ) commit کرو

Helper functions بناؤ:
- deploy_http_request(url, method='GET', body=null): [status, body] (cURL wrapper)
- deploy_github_latest_commit(githubUrl, branch): GitHub API
  GET https://api.github.com/repos/<owner>/<repo>/commits/<branch> سے
  sha, short(7), title(پہلی line), body(باقی message), author, timestamp, url
- deploy_github_status(...): اسی data کی text summary
- deploy_trigger_webhook(webhookUrl, githubUrl, branch): POST payload
  {"ref":"refs/heads/<branch>","after":"manual","repository":{"full_name":"<owner>/<repo>"}}
- deploy_format_pkt(ts): Asia/Karachi میں "d M Y · h:i A PKT"
- deploy_age_text(from, now): "1 minute ago" جیسی relative age
- deploy_read_last_deploy() / deploy_write_last_deploy(record):
  <DEPLOY_WORK_TREE>/.deploy-last.json (JSON، LOCK_EX)؛ record fields:
  sha, short, title, body, author, commit_at, deployed_at, branch, url
- admin_terminal_html(output): escape + keyword highlight (error/success/info)

POST actions (سب کے لیے login + unlock + CSRF شرط):
- deploy_unlock / deploy_lock — session flag set/unset
- deploy_status (button: Check Status) — GitHub latest commit اور
  .deploy-last.json compare کرو؛ Terminal History میں لکھو site up-to-date ہے یا
  نیا commit deploy ہونا باقی ہے
- deploy_pull (button: Deploy from GitHub) — GitHub latest commit پڑھو، webhook
  trigger کرو؛ response میں "accepted" ہو تو .deploy-last.json میں record لکھو
- deploy_force_pull (button: Force Deploy) — deploy_pull جیسا، confirm dialog کے ساتھ
- deploy_undo (button: Undo Local) — shell-free mode میں unavailable؛ صرف message
  لکھو کہ DirectAdmin Deploy استعمال کریں
Push to GitHub والا button مت بناؤ — server سے GitHub push ناممکن ہے (PHP Git
disabled) اور یہ button ہمیشہ confusion دیتا ہے۔ اصل push development computer سے ہوتا ہے۔

UI (Deploy tab) — تین blocks:
1. Git Deployment panel:
   - Header + Lock console button
   - Meta grid: Target branch | Repository path + Working tree |
     GitHub repository (link) + Deploy webhook (DirectAdmin)
   - Buttons: Check Status (secondary) | Deploy from GitHub (primary) |
     Force Deploy (warning, confirm) | Undo Local (danger, confirm)
   - .deploy-commit-info box (ایک ہی box، الگ panel نہیں):
     * "Latest deploy status" — ہلکی lines (.deploy-status-line class، muted رنگ):
       - Latest commit on GitHub: صرف <code>short SHA</code> + Committed <time PKT> (<age>)
       - Last applied to this live site: صرف <code>short SHA</code> + Applied <time PKT> (<age>)
         (record نہ ہو تو: "No deploy record yet. Click Deploy from GitHub.")
       اہم: ان lines میں commit title repeat مت کرو — title صرف نیچے آئے گا۔
     * "Commit title" — read-only info text (input نہیں)، ساتھ چھوٹا سا "?" tooltip
       جو سمجھائے: یہ latest GitHub commit کی پہلی line ہے، read-only ہے، یہاں کچھ
       لکھنے سے commit نہیں بنتا؛ اصل commits development computer سے git commit +
       push ہوتے ہیں، پھر یہاں Deploy سے apply ہوتے ہیں۔
     * "Extended description" — read-only info text، باقی commit message
2. Terminal History panel:
   - اسی action کا log (admin_terminal_html سے escaped)
   - Default text (کوئی action نہ ہو تو): "Shell-free deployment mode is active.
     Use Check Status for GitHub state or Deploy from GitHub to apply the latest commit."
   - یہ مستقل record نہیں ہے؛ refresh پر default پر واپس آ جاتا ہے۔ مستقل record
     صرف .deploy-last.json ہے۔
3. Notice bar: ہر action کے بعد اوپر success/error message، مثلاً
   "Applied commit <short> — <title> at <time PKT>. Full details in Terminal History below."

=== .gitignore ===
ضرور شامل کرو: node_modules/, dist/, .env, .env.*, *.log, .deploy-last.json
اور project کے cache folders۔ .env.example commit ہوگا، اصل .env نہیں۔

=== VERIFICATION (commit سے پہلے) ===
1. pnpm build چلاؤ — error-free ہونا چاہیے؛ dist/ میں تمام referenced files موجود
   ہوں (خاص طور پر media/video files جو JS مانگتا ہے)
2. php -l admin/index.php — syntax error نہ ہو
3. git diff --check صاف ہو
4. Grep سے confirm کرو: secrets (password/UUID) repo میں نہیں ہیں؛
   "Push to GitHub" کا کوئی button/handler نہیں ہے؛ Deploy tab میں صرف ایک
   Git Deployment section ہے (duplicate markup نہیں)
5. Headless browser میں homepage چیک کرو (desktop + mobile width) — کوئی layout
   break نہ ہو

=== COMMIT / PUSH ===
- ہر تبدیلی کے لیے concise commit title + extended body:
  What changed / Why / Tested (build، php -l، diff --check، browser check)
- Branch: <BRANCH> پر push کرو
- User کو بتاؤ: live پر دکھنے کے لیے DirectAdmin میں Fetch → Deploy کرنا ہوگا؛
  بغیر اس کے live site پر تبدیلی نہیں آئے گی۔ پہلا deploy DirectAdmin سے ہی کرو
  تاکہ webhook/.cpanel.yml کا راستہ verify ہو جائے۔

=== عام غلطیاں جن سے بچنا ہے ===
- Server پر git pull چلانے کی کوشش (shell disabled ہے) — ہمیشہ webhook/DirectAdmin
- Disabled Push button بنانا — confusion ہوتا ہے، نہ بناؤ
- Commit title کو status lines میں repeat کرنا — title ایک ہی جگہ (Commit title)
- Terminal History کو مستقل سمجھنا — یہ صرف اسی request کا log ہے
- .env یا webhook UUID commit کرنا — سنگین security مسئلہ ہے
- public/ اور source media folder کو sync نہ رکھنا — JS جو فائل مانگے وہ public/
  میں ہونی چاہیے ورنہ dist deploy پر 404 آئے گا
- prefers-reduced-motion / saveData پر hero video یا marquee بند کر دینا —
  visitor کے browser settings پر انحصار نہ کرو؛ video autoPlay+muted+playsInline
  رکھو، MP4 (H.264) پہلے source میں رکھو
```

---

## اس prompt کو کیسے استعمال کریں

1. اوپر والا prompt copy کریں۔
2. `<...>` والی جگہیں نئے project کی اصل values سے بدل دیں:
   `<DOMAIN>`، `<SERVER_HOST>`، `<GITHUB_URL>`، `<BRANCH>`، `<CPANEL_USER>`، `<WEBHOOK_UUID>`۔
3. نئے project کے repo میں AI assistant/agent کو یہ prompt دیں اور کہیں: *"اس prompt کے مطابق deploy system بناؤ، پہلے repo پڑھو، پھر implement کرو، build + php -l + diff --check سے verify کرو، آخر میں commit/push کرو۔"*
4. پہلا deploy ہمیشہ DirectAdmin **Fetch → Deploy** سے کریں، پھر Admin Deploy tab کا `Deploy from GitHub` button test کریں۔

> موجودہ project کا مکمل structure `DEPLOY-SYSTEM-STRUCTURE.md` میں ہے — اگر prompt میں کوئی بات واضح نہ ہو تو وہ دستاویز reference کے طور پر ساتھ دے دیں۔
