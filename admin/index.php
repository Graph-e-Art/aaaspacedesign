<?php
declare(strict_types=1);
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/../config/database.php';

$env = app_env();
$adminUser = env_value($env, 'ADMIN_USERNAME', 'admin');
$adminPassword = env_value($env, 'ADMIN_PASSWORD', '1234');
$adminHash = env_value($env, 'ADMIN_PASSWORD_HASH', '');

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: /admin/');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $validPassword = $adminHash !== ''
        ? password_verify($password, $adminHash)
        : hash_equals($adminPassword, $password);

    if (hash_equals($adminUser, $username) && $validPassword) {
        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        header('Location: /admin/');
        exit;
    }
    $loginError = 'Invalid username or password.';
}

$isAuthenticated = !empty($_SESSION['admin_authenticated']);
if (!$isAuthenticated): ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="AA Dashboard login for AA Space Design project and enquiry management."><meta name="robots" content="noindex,nofollow"><title>AA Dashboard Login | AA Space Design</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f2eb;color:#3d3a35;font:15px Arial,sans-serif}.card{width:min(390px,calc(100% - 40px));background:#fff;padding:32px;border:1px solid #e6dfd3;box-shadow:0 18px 50px #3d3a3512}h1{margin:0 0 8px;font-size:28px}p{color:#736c63;line-height:1.6}.field{display:grid;gap:8px;margin:18px 0;font-weight:700;font-size:13px}input{padding:13px;border:1px solid #d8cec5;font:inherit}button{width:100%;padding:14px;border:0;background:#3d3a35;color:#fff;font-weight:700;cursor:pointer}.error{color:#a21d1d;font-size:13px}
</style></head><body><main class="card"><p>AA Associate</p><h1>Admin login</h1><p>View and manage customer enquiries.</p><?php if (!empty($loginError)): ?><p class="error"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?><form method="post"><input type="hidden" name="action" value="login"><label class="field">Username<input name="username" required autocomplete="username"></label><label class="field">Password<input name="password" type="password" required autocomplete="current-password"></label><button type="submit">Sign in</button></form></main></body></html>
<?php exit; endif;

$databaseError = '';
try {
    $pdo = database();
} catch (Throwable $error) {
    error_log('Admin database connection failed: ' . $error->getMessage());
    $databaseError = 'Admin database connection failed. Check cPanel database credentials, privileges, and the private .env path.';
    $pdo = null;
}
if ($databaseError !== ''): ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="AA Dashboard configuration check."><meta name="robots" content="noindex,nofollow"><title>AA Dashboard | AA Space Design</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f2eb;color:#3d3a35;font:15px Arial,sans-serif}.card{width:min(560px,calc(100% - 40px));background:#fff;padding:32px;border:1px solid #e6dfd3;box-shadow:0 18px 50px #3d3a3512}h1{margin:0 0 12px;font-size:26px}p{color:#736c63;line-height:1.6}a{color:#665849;font-weight:700}</style></head><body><main class="card"><h1>Admin setup needs one check</h1><p><?= h($databaseError) ?></p><p>Confirm that <code>/home/aaspaced/cred/.env</code> contains <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code>, and <code>DB_PASS</code>, then confirm the MySQL user has access to the database.</p><p><a href="/admin/">Return to login</a></p></main></body></html>
<?php exit; endif;

$requestedTab = (string)($_GET['tab'] ?? $_POST['tab'] ?? 'messages');
$activeTab = in_array($requestedTab, ['messages', 'projects', 'deploy'], true) ? $requestedTab : 'messages';
$projectMessage = '';
$projectError = '';
$clientMessage = '';
$clientError = '';
$featuredAssignmentMessage = '';
$featuredAssignmentError = '';
if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['admin_csrf_token'];
$deployPassword = (string) env_value($env, 'DEPLOY_PASSWORD', '');
$deployBranch = (string) env_value($env, 'DEPLOY_BRANCH', 'main-g247');
$deployRepoPath = rtrim((string) env_value($env, 'DEPLOY_REPO_PATH', '/home/aaspaced/domains/aaspacedesign.com/aaaspacedesign.git'), '/');
$deployWorkTree = rtrim((string) env_value($env, 'DEPLOY_WORK_TREE', '/home/aaspaced/domains/aaspacedesign.com/public_html'), '/');
$deployGithubUrl = (string) env_value($env, 'DEPLOY_GITHUB_URL', 'https://github.com/Graph-e-Art/aaaspacedesign');
$deployWebhookUrl = (string) env_value($env, 'DEPLOY_WEBHOOK_URL', 'https://server36.hndservers.net:2083/api/git/user/aaspaced/uuid/477ee9ded92fecb2dd2757f5464949b9/webhook');
$deployUnlocked = !empty($_SESSION['deploy_authenticated']);
$deployMessage = '';
$deployMessageType = 'info';
$deployTerminalOutput = '';
$deployLastCommit = [];
$deployLastRecord = [];
$deployNow = time();
$GLOBALS['deployWorkTreePath'] = $deployWorkTree;
function admin_git(string $repoPath, array $arguments, string $workTree = ''): string {
    $isBareRepository = is_file($repoPath . '/HEAD') && is_dir($repoPath . '/objects') && !is_dir($repoPath . '/.git');
    $command = $isBareRepository
        ? 'git --git-dir=' . escapeshellarg($repoPath) . ' --work-tree=' . escapeshellarg($workTree)
        : 'git -C ' . escapeshellarg($repoPath);
    foreach ($arguments as $argument) { $command .= ' ' . escapeshellarg($argument); }
    if (!function_exists('proc_open')) {
        return 'Git command runner is unavailable: proc_open is disabled on this server.';
    }
    $pipes = [];
    try {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            return 'Git command runner could not start the process.';
        }
        $output = (string) stream_get_contents($pipes[1]);
        $output .= (string) stream_get_contents($pipes[2]);
        foreach ($pipes as $pipe) { fclose($pipe); }
        proc_close($process);
        return $output;
    } catch (Throwable $exception) {
        return 'Git command runner error: ' . $exception->getMessage();
    }
}
function deploy_http_request(string $url, string $method = 'GET', string $payload = ''): array {
    $headers = ['Accept: application/json', 'User-Agent: AA-Space-Design-Deploy/1.0'];
    if ($payload !== '') { $headers[] = 'Content-Type: application/json'; }
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $body = (string) curl_exec($curl);
        $error = (string) curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        return [$status, $error !== '' ? 'HTTP client error: ' . $error : $body];
    }
    if (!filter_var((string)ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return [0, 'HTTP client is unavailable: enable the PHP cURL extension or allow_url_fopen.'];
    }
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => $payload,
        'ignore_errors' => true,
        'timeout' => 20,
    ]]);
    $body = @file_get_contents($url, false, $context);
    $status = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
        $status = (int)$match[1];
    }
    return [$status, $body === false ? 'HTTP request failed.' : (string)$body];
}
function deploy_github_status(string $githubUrl, string $branch): string {
    $path = trim((string)parse_url($githubUrl, PHP_URL_PATH), '/');
    $path = preg_replace('/\.git$/', '', $path) ?? $path;
    if ($path === '' || substr_count($path, '/') !== 1) { return 'Invalid GitHub repository URL.'; }
    [$status, $body] = deploy_http_request('https://api.github.com/repos/' . $path . '/commits/' . rawurlencode($branch));
    $data = json_decode($body, true);
    if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['sha'])) {
        return 'GitHub status request failed (' . $status . '): ' . $body;
    }
    $message = trim((string)($data['commit']['message'] ?? ''));
    $date = (string)($data['commit']['author']['date'] ?? '');
    return "GitHub branch: {$branch}\nLatest commit: " . substr((string)$data['sha'], 0, 7) . "\nCommit message: {$message}\nCommit date: {$date}\n\nThe server uses DirectAdmin Fetch → Deploy because PHP Git execution is disabled.";
}
// --- Deploy commit details: time formatting, age text, GitHub latest commit ---
// Server timezone is set explicitly so every displayed time is PKT (Asia/Karachi).
function deploy_pkt_timezone(): DateTimeZone { return new DateTimeZone('Asia/Karachi'); }
function deploy_format_pkt(int $timestamp): string {
    return (new DateTimeImmutable('@' . $timestamp))->setTimezone(deploy_pkt_timezone())->format('d M Y · h:i A') . ' PKT';
}
function deploy_age_text(int $fromTimestamp, int $nowTimestamp): string {
    $seconds = max(0, $nowTimestamp - $fromTimestamp);
    if ($seconds < 60) { return $seconds === 1 ? '1 second ago' : $seconds . ' seconds ago'; }
    $minutes = intdiv($seconds, 60);
    if ($minutes < 60) { return $minutes === 1 ? '1 minute ago' : $minutes . ' minutes ago'; }
    $hours = intdiv($minutes, 60);
    if ($hours < 24) { return $hours === 1 ? '1 hour ago' : $hours . ' hours ago'; }
    $days = intdiv($hours, 24);
    if ($days < 30) { return $days === 1 ? '1 day ago' : $days . ' days ago'; }
    $months = intdiv($days, 30);
    if ($months < 12) { return $months === 1 ? '1 month ago' : $months . ' months ago'; }
    $years = intdiv($months, 12);
    return $years === 1 ? '1 year ago' : $years . ' years ago';
}
function deploy_github_latest_commit(string $githubUrl, string $branch): array {
    $path = trim((string)parse_url($githubUrl, PHP_URL_PATH), '/');
    $path = preg_replace('/\.git$/', '', $path) ?? $path;
    if ($path === '' || substr_count($path, '/') !== 1) { return []; }
    [$status, $body] = deploy_http_request('https://api.github.com/repos/' . $path . '/commits/' . rawurlencode($branch));
    $data = json_decode($body, true);
    if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['sha'])) { return []; }
    $message = trim((string)($data['commit']['message'] ?? ''));
    $messageLines = preg_split('/\r\n|\r|\n/', $message) ?: [];
    $title = trim((string)($messageLines[0] ?? ''));
    $bodyText = trim(implode("\n", array_slice($messageLines, 1)));
    $dateText = (string)($data['commit']['committer']['date'] ?? $data['commit']['author']['date'] ?? '');
    $timestamp = $dateText !== '' ? strtotime($dateText) : false;
    return [
        'sha' => (string)$data['sha'],
        'short' => substr((string)$data['sha'], 0, 7),
        'title' => $title,
        'body' => $bodyText,
        'author' => trim((string)($data['commit']['author']['name'] ?? '')),
        'timestamp' => $timestamp === false ? 0 : (int)$timestamp,
        'url' => (string)($data['html_url'] ?? ''),
    ];
}
function deploy_last_deploy_file(): string {
    $workTree = (string)($GLOBALS['deployWorkTreePath'] ?? '');
    return $workTree !== '' ? $workTree . '/.deploy-last.json' : __DIR__ . '/.deploy-last.json';
}
function deploy_read_last_deploy(): array {
    $file = deploy_last_deploy_file();
    if (!is_file($file)) { return []; }
    $raw = @file_get_contents($file);
    $data = $raw === false ? null : json_decode($raw, true);
    return is_array($data) ? $data : [];
}
function deploy_write_last_deploy(array $record): void {
    $file = deploy_last_deploy_file();
    $dir = dirname($file);
    if (!is_dir($dir) || !is_writable($dir)) { return; }
    @file_put_contents($file, json_encode($record, JSON_UNESCAPED_SLASHES), LOCK_EX);
}
function deploy_trigger_webhook(string $webhookUrl, string $githubUrl, string $branch): string {
    $path = trim((string)parse_url($githubUrl, PHP_URL_PATH), '/');
    $payload = json_encode(['ref' => 'refs/heads/' . $branch, 'after' => 'manual', 'repository' => ['full_name' => $path]], JSON_UNESCAPED_SLASHES);
    [$status, $body] = deploy_http_request($webhookUrl, 'POST', $payload ?: '{}');
    if ($status < 200 || $status >= 300) { return 'DirectAdmin deployment webhook failed (' . $status . '): ' . $body; }
    return "DirectAdmin deployment webhook accepted (HTTP {$status}).\n" . trim($body);
}
function admin_terminal_html(string $output): string {
    $safe = htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
    $safe = preg_replace('/\b(error|fatal|failed|failure|abort(?:ing)?)\b/i', '<span class="deploy-error">$1</span>', $safe) ?? $safe;
    $safe = preg_replace('/\b(success|successful|completed|up-to-date)\b/i', '<span class="deploy-success">$1</span>', $safe) ?? $safe;
    $safe = preg_replace('/(Already up to date|Everything up-to-date)/i', '<span class="deploy-info">$1</span>', $safe) ?? $safe;
    return nl2br($safe, false);
}
function find_featured_slot_conflict(PDO $pdo, int $featuredOrder, ?int $exceptProjectId = null): ?array {
    $sql = 'SELECT id, title FROM projects WHERE featured_order = :featured_order';
    $params = [':featured_order' => $featuredOrder];
    if ($exceptProjectId !== null) { $sql .= ' AND id <> :except_id'; $params[':except_id'] = $exceptProjectId; }
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetch() ?: null;
}
function featured_slot_conflict_message(int $slot, array $project): string {
    return 'Portfolio ' . $slot . ' is already assigned to “' . (string)$project['title'] . '”. Edit that project and set it to Not featured first.';
}
function posted_tag_ids($value): ?array {
    if (!is_array($value)) { return null; }
    $ids = [];
    foreach ($value as $rawId) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { return null; }
        $ids[$id] = $id;
    }
    return array_values($ids);
}
function tag_ids_exist(PDO $pdo, string $table, array $ids): bool {
    if (!$ids) { return true; }
    if (!in_array($table, ['clients', 'work_tags'], true)) { return false; }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = $pdo->prepare('SELECT id FROM ' . $table . ' WHERE id IN (' . $placeholders . ')');
    $statement->execute($ids);
    return count($statement->fetchAll(PDO::FETCH_COLUMN)) === count($ids);
}
function sync_project_tags(PDO $pdo, int $projectId, array $clientIds, array $workTagIds): void {
    $deleteClients = $pdo->prepare('DELETE FROM project_clients WHERE project_id = :project_id');
    $deleteClients->execute([':project_id' => $projectId]);
    $insertClient = $pdo->prepare('INSERT INTO project_clients (project_id, client_id) VALUES (:project_id, :client_id)');
    foreach ($clientIds as $clientId) { $insertClient->execute([':project_id' => $projectId, ':client_id' => $clientId]); }
    $deleteWorkTags = $pdo->prepare('DELETE FROM project_work_tags WHERE project_id = :project_id');
    $deleteWorkTags->execute([':project_id' => $projectId]);
    $insertWorkTag = $pdo->prepare('INSERT INTO project_work_tags (project_id, work_tag_id) VALUES (:project_id, :work_tag_id)');
    foreach ($workTagIds as $workTagId) { $insertWorkTag->execute([':project_id' => $projectId, ':work_tag_id' => $workTagId]); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string)($_POST['action'] ?? ''), 'deploy_')) {
    $deployAction = (string)($_POST['action'] ?? '');
    if ($deployAction === 'deploy_unlock') {
        if ($deployPassword !== '' && hash_equals($deployPassword, (string)($_POST['password'] ?? ''))) {
            $_SESSION['deploy_authenticated'] = true;
            $deployUnlocked = true;
            $deployMessage = 'Deployment controls unlocked for this session.';
            $deployMessageType = 'success';
        } else {
            $deployMessage = 'Invalid deployment password.';
            $deployMessageType = 'error';
        }
    } elseif ($deployAction === 'deploy_lock') {
        unset($_SESSION['deploy_authenticated']);
        $deployUnlocked = false;
        $deployMessage = 'Deployment controls locked.';
        $deployMessageType = 'success';
    } elseif ($deployUnlocked && hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $deployTitle = trim((string)($_POST['commit_title'] ?? ''));
        $deployBody = trim((string)($_POST['commit_body'] ?? ''));
        $deployNow = time();
        $actionLabel = 'Deploy from GitHub';
        if ($deployAction === 'deploy_force_pull') { $actionLabel = 'Force Deploy'; }
        switch ($deployAction) {
            case 'deploy_status':
                $deployLastCommit = deploy_github_latest_commit($deployGithubUrl, $deployBranch);
                $deployLastRecord = deploy_read_last_deploy();
                if ($deployLastCommit === []) {
                    $deployTerminalOutput = "Action: Check Status\nTime: " . deploy_format_pkt($deployNow) . " (" . deploy_age_text($deployNow, $deployNow) . ")\n\n" . deploy_github_status($deployGithubUrl, $deployBranch);
                    $deployMessage = 'GitHub status request failed. See Terminal History.';
                    $deployMessageType = 'error';
                } else {
                    $commitWhen = !empty($deployLastCommit['timestamp']) ? deploy_format_pkt((int)$deployLastCommit['timestamp']) : 'Unknown';
                    $commitAge = !empty($deployLastCommit['timestamp']) ? deploy_age_text((int)$deployLastCommit['timestamp'], $deployNow) : 'unknown age';
                    $deployTerminalOutput = "Action: Check Status\nTime: " . deploy_format_pkt($deployNow) . "\nGitHub branch: {$deployBranch}\nLatest commit: {$deployLastCommit['short']} ({$deployLastCommit['sha']})\nCommit title: {$deployLastCommit['title']}\nCommit date/time (PKT): {$commitWhen} ({$commitAge})\n";
                    if ($deployLastCommit['body'] !== '') { $deployTerminalOutput .= "Commit details:\n{$deployLastCommit['body']}\n"; }
                    if (!empty($deployLastRecord['deployed_at'])) {
                        $deployedTs = (int)$deployLastRecord['deployed_at'];
                        $deployTerminalOutput .= "\nLast applied to this site:\nApplied commit: " . (string)($deployLastRecord['short'] ?? '') . " — " . (string)($deployLastRecord['title'] ?? '') . "\nApplied at: " . deploy_format_pkt($deployedTs) . " (" . deploy_age_text($deployedTs, $deployNow) . ")\n";
                        $same = ((string)($deployLastRecord['sha'] ?? '') === (string)$deployLastCommit['sha']);
                        $deployTerminalOutput .= $same ? "Site status: up to date — latest GitHub commit is live.\n" : "Site status: a newer commit exists on GitHub. Run Deploy from GitHub to apply it.\n";
                    } else {
                        $deployTerminalOutput .= "\nSite status: no deploy record yet on this server. Run Deploy from GitHub.\n";
                    }
                    $deployTerminalOutput .= "\nThe server uses DirectAdmin Fetch → Deploy because PHP Git execution is disabled.";
                }
                break;
            case 'deploy_pull':
            case 'deploy_force_pull':
                $deployLastCommit = deploy_github_latest_commit($deployGithubUrl, $deployBranch);
                $webhookOutput = deploy_trigger_webhook($deployWebhookUrl, $deployGithubUrl, $deployBranch);
                $webhookOk = strpos($webhookOutput, 'accepted') !== false;
                $deployTerminalOutput = "Action: {$actionLabel}\nRequested at: " . deploy_format_pkt($deployNow) . "\nWebhook response:\n{$webhookOutput}\n";
                if ($deployLastCommit !== []) {
                    $commitWhen = !empty($deployLastCommit['timestamp']) ? deploy_format_pkt((int)$deployLastCommit['timestamp']) : 'Unknown';
                    $commitAge = !empty($deployLastCommit['timestamp']) ? deploy_age_text((int)$deployLastCommit['timestamp'], $deployNow) : 'unknown age';
                    $deployTerminalOutput .= "\nCommit being applied:\nCommit: {$deployLastCommit['short']} ({$deployLastCommit['sha']})\nTitle: {$deployLastCommit['title']}\nCommitted: {$commitWhen} ({$commitAge})\n";
                    if ($webhookOk) {
                        deploy_write_last_deploy([
                            'sha' => $deployLastCommit['sha'],
                            'short' => $deployLastCommit['short'],
                            'title' => $deployLastCommit['title'],
                            'body' => $deployLastCommit['body'],
                            'author' => $deployLastCommit['author'],
                            'commit_at' => (int)$deployLastCommit['timestamp'],
                            'deployed_at' => $deployNow,
                            'branch' => $deployBranch,
                            'url' => $deployLastCommit['url'],
                        ]);
                        $deployTerminalOutput .= "Applied to live site at: " . deploy_format_pkt($deployNow) . " (just now)\nNote: DirectAdmin applies the commit in the background. If the live site still shows the old version after a few minutes, check DirectAdmin Git Manager Logs.\n";
                    }
                } else {
                    $deployTerminalOutput .= "\nGitHub latest commit could not be read, so no deploy record was saved. Use Check Status to see the GitHub error.\n";
                }
                $deployLastRecord = deploy_read_last_deploy();
                break;
            case 'deploy_undo':
                $deployLastCommit = deploy_github_latest_commit($deployGithubUrl, $deployBranch);
                $deployLastRecord = deploy_read_last_deploy();
                $deployTerminalOutput = "Action: Undo Local\nTime: " . deploy_format_pkt($deployNow) . "\nUndo Local is unavailable in shell-free mode. Use DirectAdmin Deploy to restore the selected branch.";
                if ($deployLastCommit !== []) {
                    $deployTerminalOutput .= "\nLatest GitHub commit: {$deployLastCommit['short']} — {$deployLastCommit['title']}";
                }
                break;
            case 'deploy_push':
                $deployTerminalOutput = "Action: Push to GitHub\nTime: " . deploy_format_pkt($deployNow) . "\nPush to GitHub is unavailable from this server because PHP Git execution is disabled. Push from the approved development repository, then use Deploy.";
                break;
            default:
                $deployMessage = 'Unknown deployment action.';
                $deployMessageType = 'error';
        }
        if ($deployMessage === '' && in_array($deployAction, ['deploy_pull', 'deploy_force_pull'], true)) {
            if ($deployLastCommit !== []) {
                $deployMessage = 'Applied commit ' . $deployLastCommit['short'] . ' — ' . $deployLastCommit['title'] . ' at ' . deploy_format_pkt($deployNow) . '. Full details in Terminal History below.';
            } else {
                $deployMessage = 'Deployment requested at ' . deploy_format_pkt($deployNow) . '. GitHub commit details could not be read — see Terminal History.';
            }
            $deployMessageType = 'success';
        } elseif ($deployTerminalOutput !== '' && $deployMessage === '') {
            $deployMessage = 'Completed at ' . deploy_format_pkt($deployNow) . '. Review Terminal History below for details.';
            $deployMessageType = 'success';
        }
    }
    else {
        $deployMessage = 'Your deployment session has expired. Unlock the controls again.';
        $deployMessageType = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_featured_slots') {
    $rawAssignments = is_array($_POST['featured_project_ids'] ?? null) ? $_POST['featured_project_ids'] : [];
    $assignments = [];
    $assignedProjectIds = [];
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $featuredAssignmentError = 'This form expired. Reload the page and try again.';
    } else {
        for ($slot = 1; $slot <= 5; $slot++) {
            $rawProjectId = trim((string)($rawAssignments[$slot] ?? ''));
            if ($rawProjectId === '') { continue; }
            $projectId = filter_var($rawProjectId, FILTER_VALIDATE_INT);
            if ($projectId === false || $projectId < 1 || in_array($projectId, $assignedProjectIds, true)) {
                $featuredAssignmentError = 'Select each published project only once across five Portfolio slots.';
                break;
            }
            $assignments[$slot] = (int)$projectId;
            $assignedProjectIds[] = (int)$projectId;
        }
    }
    if ($featuredAssignmentError === '') {
        try {
            if ($assignedProjectIds) {
                $placeholders = implode(',', array_fill(0, count($assignedProjectIds), '?'));
                $check = $pdo->prepare("SELECT id FROM projects WHERE status = 'Published' AND id IN ($placeholders)");
                $check->execute($assignedProjectIds);
                if (count($check->fetchAll(PDO::FETCH_COLUMN)) !== count($assignedProjectIds)) {
                    throw new RuntimeException('One or more selected projects are not published.');
                }
            }
            $pdo->beginTransaction();
            $pdo->exec("UPDATE projects SET featured_order = NULL WHERE featured_order BETWEEN 1 AND 5");
            $assign = $pdo->prepare("UPDATE projects SET featured_order = :featured_order WHERE id = :id AND status = 'Published'");
            foreach ($assignments as $slot => $projectId) {
                $assign->execute([':featured_order' => $slot, ':id' => $projectId]);
            }
            $pdo->commit();
            $featuredAssignmentMessage = 'Portfolio feature slots updated successfully.';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Admin featured slot update failed: ' . $error->getMessage());
            $featuredAssignmentError = 'Feature slots could not be updated. Try again.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['project_action'] ?? '') === 'archive') {
    $projectId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $projectError = 'This form expired. Reload the page and try again.';
    } elseif (!$projectId) {
        $projectError = 'Project could not be found.';
    } else {
        try {
            $archive = $pdo->prepare("UPDATE projects SET status = 'Archived', featured_order = NULL WHERE id = :id");
            $archive->execute([':id' => $projectId]);
            header('Location: /admin/?tab=projects&project_saved=archived');
            exit;
        } catch (Throwable $error) {
            error_log('Admin project archive failed: ' . $error->getMessage());
            $projectError = 'Project could not be archived.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['project_action'] ?? '') === 'remove') {
    $projectId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $projectError = 'This form expired. Reload the page and try again.';
    } elseif (!$projectId) {
        $projectError = 'Project could not be found.';
    } else {
        try {
            $pdo->beginTransaction();
            foreach (['project_media', 'project_work_tags', 'project_clients'] as $table) {
                $delete = $pdo->prepare("DELETE FROM {$table} WHERE project_id = :project_id");
                $delete->execute([':project_id' => $projectId]);
            }
            $deleteProject = $pdo->prepare('DELETE FROM projects WHERE id = :id');
            $deleteProject->execute([':id' => $projectId]);
            $pdo->commit();
            header('Location: /admin/?tab=projects&project_saved=removed');
            exit;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Admin project removal failed: ' . $error->getMessage());
            $projectError = 'Project could not be removed.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_client') {
    $clientName = trim((string)($_POST['client_name'] ?? ''));
    $clientSlug = trim((string)preg_replace('/[^a-z0-9]+/i', '-', strtolower($clientName)), '-');
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $clientError = 'This form expired. Reload the page and try again.';
    } elseif ($clientName === '' || strlen($clientName) > 180 || $clientSlug === '') {
        $clientError = 'Enter a client name up to 180 characters.';
    } else {
        try {
            $clientInsert = $pdo->prepare('INSERT INTO clients (name, slug) VALUES (:name, :slug)');
            $clientInsert->execute([':name' => $clientName, ':slug' => substr($clientSlug, 0, 200)]);
            $clientMessage = 'Client tag added.';
        } catch (Throwable $error) {
            $clientError = 'That client tag already exists, or could not be saved.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_client') {
    $clientId = filter_var($_POST['client_id'] ?? null, FILTER_VALIDATE_INT);
    $clientName = trim((string)($_POST['client_name'] ?? ''));
    $clientSlug = trim((string)preg_replace('/[^a-z0-9]+/i', '-', strtolower($clientName)), '-');
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $clientError = 'This form expired. Reload the page and try again.';
    } elseif (!$clientId || $clientName === '' || strlen($clientName) > 180 || $clientSlug === '') {
        $clientError = 'Enter a valid client name up to 180 characters.';
    } else {
        try {
            $clientUpdate = $pdo->prepare('UPDATE clients SET name = :name, slug = :slug WHERE id = :id');
            $clientUpdate->execute([':name' => $clientName, ':slug' => substr($clientSlug, 0, 200), ':id' => $clientId]);
            $clientMessage = 'Client tag spelling updated.';
        } catch (Throwable $error) {
            $clientError = 'Client tag could not be updated. The spelling may already exist.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_project') {
    $clientIdInput = trim((string)($_POST['client_id'] ?? ''));
    $clientId = $clientIdInput === '' ? null : filter_var($clientIdInput, FILTER_VALIDATE_INT);
    $clientIds = is_int($clientId) && $clientId > 0 ? [$clientId] : [];
    $workTagIds = posted_tag_ids($_POST['work_tag_ids'] ?? []);
    $title = trim((string)($_POST['title'] ?? ''));
    $year = filter_var($_POST['year'] ?? null, FILTER_VALIDATE_INT);
    $month = filter_var($_POST['month'] ?? null, FILTER_VALIDATE_INT);
    $description = trim((string)($_POST['description'] ?? ''));
    $imageUrl = trim((string)($_POST['image_url'] ?? ''));
    $embedUrl = trim((string)($_POST['embed_url'] ?? ''));
    $featuredOrderRaw = trim((string)($_POST['featured_order'] ?? ''));
    $featuredOrder = $featuredOrderRaw === '' ? null : filter_var($featuredOrderRaw, FILTER_VALIDATE_INT);
    $status = ($_POST['save_mode'] ?? '') === 'draft' ? 'Draft' : 'Published';
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $projectError = 'This form expired. Reload the page and try again.';
    } elseif ($clientId === false || !$clientIds || $workTagIds === null || $title === '' || !$year || !$month || $month < 1 || $month > 12 || $description === '') {
        $projectError = 'Choose one valid client, then enter a title, year, month, and description.';
    } elseif ($featuredOrderRaw !== '' && ($featuredOrder === false || $featuredOrder < 1 || $featuredOrder > 5)) {
        $projectError = 'Choose Not featured or a Portfolio 1–5 slot.';
    } elseif ($featuredOrder !== null && $status !== 'Published') {
        $projectError = 'Only published projects can use a Portfolio slot.';
    } elseif (($imageUrl !== '' && !filter_var($imageUrl, FILTER_VALIDATE_URL)) || ($embedUrl !== '' && !filter_var($embedUrl, FILTER_VALIDATE_URL))) {
        $projectError = 'Image URL and Video URL must be valid URLs.';
    } else {
        try {
            if (!tag_ids_exist($pdo, 'clients', $clientIds) || !tag_ids_exist($pdo, 'work_tags', $workTagIds)) {
                throw new RuntimeException('Invalid client or work tag.');
            }
            $pdo->beginTransaction();
            $portfolioConflict = $featuredOrder !== null ? find_featured_slot_conflict($pdo, (int)$featuredOrder) : null;
            if ($portfolioConflict) {
                $pdo->rollBack();
                $projectError = featured_slot_conflict_message((int)$featuredOrder, $portfolioConflict);
            } else {
            $statement = $pdo->prepare('INSERT INTO projects (client_id, title, year, month, description, image_url, embed_url, status, featured_order) VALUES (:client_id, :title, :year, :month, :description, :image_url, :embed_url, :status, :featured_order)');
            $mediaTypes = $_POST['media_type'] ?? [];
            $mediaUrls = $_POST['media_url'] ?? [];
            $mediaLabels = $_POST['media_label'] ?? [];
            $firstImage = $imageUrl;
            $firstDrive = $embedUrl;
            foreach ($mediaUrls as $index => $mediaUrl) {
                $mediaUrl = trim((string)$mediaUrl);
                $mediaType = (($mediaTypes[$index] ?? 'image') === 'drive') ? 'drive' : 'image';
                $mediaLabel = trim((string)($mediaLabels[$index] ?? ''));
                if ($mediaUrl === '' || !filter_var($mediaUrl, FILTER_VALIDATE_URL)) { continue; }
                if ($mediaType === 'image' && $firstImage === '') { $firstImage = $mediaUrl; }
                if ($mediaType === 'drive' && $firstDrive === '') { $firstDrive = $mediaUrl; }
            }
            $statement->execute([':client_id' => $clientId, ':title' => $title, ':year' => $year, ':month' => $month, ':description' => $description, ':image_url' => $firstImage ?: null, ':embed_url' => $firstDrive ?: null, ':status' => $status, ':featured_order' => $featuredOrder]);
            $projectId = (int)$pdo->lastInsertId();
            sync_project_tags($pdo, $projectId, $clientIds, $workTagIds);
            $mediaStatement = $pdo->prepare('INSERT INTO project_media (project_id, media_type, url, label, sort_order) VALUES (:project_id, :media_type, :url, :label, :sort_order)');
            foreach ($mediaUrls as $index => $mediaUrl) {
                $mediaUrl = trim((string)$mediaUrl);
                $mediaType = (($mediaTypes[$index] ?? 'image') === 'drive') ? 'drive' : 'image';
                if ($mediaUrl !== '' && filter_var($mediaUrl, FILTER_VALIDATE_URL)) {
                    $mediaStatement->execute([':project_id' => $projectId, ':media_type' => $mediaType, ':url' => $mediaUrl, ':label' => trim((string)($mediaLabels[$index] ?? '')) ?: null, ':sort_order' => $index]);
                }
            }
            $pdo->commit();
            $projectMessage = $status === 'Draft' ? 'Project saved as draft.' : 'Project published successfully.';
            }
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Admin project insert failed: ' . $error->getMessage());
            $projectError = 'Project could not be saved. Confirm client tags and project schema are installed.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_project' && empty($_POST['project_action'])) {
    $projectId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $clientIdInput = trim((string)($_POST['client_id'] ?? ''));
    $clientId = $clientIdInput === '' ? null : filter_var($clientIdInput, FILTER_VALIDATE_INT);
    $clientIds = is_int($clientId) && $clientId > 0 ? [$clientId] : [];
    $workTagIds = posted_tag_ids($_POST['work_tag_ids'] ?? []);
    $title = trim((string)($_POST['title'] ?? ''));
    $year = filter_var($_POST['year'] ?? null, FILTER_VALIDATE_INT);
    $month = filter_var($_POST['month'] ?? null, FILTER_VALIDATE_INT);
    $description = trim((string)($_POST['description'] ?? ''));
    $imageUrl = trim((string)($_POST['image_url'] ?? ''));
    $embedUrl = trim((string)($_POST['embed_url'] ?? ''));
    $featuredOrderRaw = trim((string)($_POST['featured_order'] ?? ''));
    $featuredOrder = $featuredOrderRaw === '' ? null : filter_var($featuredOrderRaw, FILTER_VALIDATE_INT);
    $status = (string)($_POST['status'] ?? 'Published');
    if (($_POST['save_mode'] ?? '') === 'draft') { $status = 'Draft'; }
    if (($_POST['save_mode'] ?? '') === 'publish') { $status = 'Published'; }
    $mediaTypes = is_array($_POST['media_type'] ?? null) ? $_POST['media_type'] : [];
    $mediaUrls = is_array($_POST['media_url'] ?? null) ? $_POST['media_url'] : [];
    $mediaLabels = is_array($_POST['media_label'] ?? null) ? $_POST['media_label'] : [];

    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $projectError = 'This form expired. Reload the page and try again.';
    } elseif (!$projectId || $clientId === false || ($clientId !== null && $clientId < 1) || $workTagIds === null || $title === '' || strlen($title) > 180 || !$year || $year < 2000 || $year > 2200 || !$month || $month < 1 || $month > 12 || $description === '' || strlen($description) > 2000) {
        $projectError = 'Choose valid tags, then enter a title, year, month, and description.';
    } elseif (!in_array($status, ['Published', 'Archived', 'Draft'], true)) {
        $projectError = 'Choose a valid project status.';
    } elseif ($featuredOrderRaw !== '' && ($featuredOrder === false || $featuredOrder < 1 || $featuredOrder > 5)) {
        $projectError = 'Choose Not featured or a Portfolio 1–5 slot.';
    } elseif ($featuredOrder !== null && $status !== 'Published') {
        $projectError = 'Only published projects can use a Portfolio slot.';
    } elseif (($imageUrl !== '' && (!filter_var($imageUrl, FILTER_VALIDATE_URL) || strlen($imageUrl) > 1000)) || ($embedUrl !== '' && (!filter_var($embedUrl, FILTER_VALIDATE_URL) || strlen($embedUrl) > 1000))) {
        $projectError = 'Image URL and Video URL must be valid URLs under 1,000 characters.';
    } else {
        $mediaItems = [];
        foreach ($mediaUrls as $index => $mediaUrl) {
            $mediaUrl = trim((string)$mediaUrl);
            if ($mediaUrl === '') { continue; }
            if (!filter_var($mediaUrl, FILTER_VALIDATE_URL) || strlen($mediaUrl) > 1000) {
                $projectError = 'Each project media URL must be valid and under 1,000 characters.';
                break;
            }
            $mediaLabel = trim((string)($mediaLabels[$index] ?? ''));
            if (strlen($mediaLabel) > 180) {
                $projectError = 'Media labels must be 180 characters or fewer.';
                break;
            }
            $mediaType = (($mediaTypes[$index] ?? 'image') === 'drive') ? 'drive' : 'image';
            $mediaItems[] = ['type' => $mediaType, 'url' => $mediaUrl, 'label' => $mediaLabel ?: null];
        }

        if ($projectError === '') {
            try {
                if (!tag_ids_exist($pdo, 'clients', $clientIds) || !tag_ids_exist($pdo, 'work_tags', $workTagIds)) {
                    throw new RuntimeException('Invalid client or work tag.');
                }

                $projectCheck = $pdo->prepare('SELECT id, image_url, embed_url FROM projects WHERE id = :id');
                $projectCheck->execute([':id' => $projectId]);
                $existingProject = $projectCheck->fetch();
                if (!$existingProject) { throw new RuntimeException('Project not found.'); }

                $firstImage = $imageUrl;
                $firstDrive = $embedUrl;
                foreach ($mediaItems as $media) {
                    if ($media['type'] === 'image' && $firstImage === '') { $firstImage = $media['url']; }
                    if ($media['type'] === 'drive' && $firstDrive === '') { $firstDrive = $media['url']; }
                }
                if ($firstImage === '') { $firstImage = (string)($existingProject['image_url'] ?? ''); }
                if ($firstDrive === '') { $firstDrive = (string)($existingProject['embed_url'] ?? ''); }

                $pdo->beginTransaction();
                $portfolioConflict = $featuredOrder !== null ? find_featured_slot_conflict($pdo, (int)$featuredOrder, (int)$projectId) : null;
                if ($portfolioConflict) {
                    $pdo->rollBack();
                    $projectError = featured_slot_conflict_message((int)$featuredOrder, $portfolioConflict);
                } else {
                    $update = $pdo->prepare('UPDATE projects SET client_id = :client_id, title = :title, year = :year, month = :month, description = :description, image_url = :image_url, embed_url = :embed_url, status = :status, featured_order = :featured_order WHERE id = :id');
                    $update->execute([':client_id' => $clientId, ':title' => $title, ':year' => $year, ':month' => $month, ':description' => $description, ':image_url' => $firstImage ?: null, ':embed_url' => $firstDrive ?: null, ':status' => $status, ':featured_order' => $featuredOrder, ':id' => $projectId]);
                    sync_project_tags($pdo, (int)$projectId, $clientIds, $workTagIds);
                    $deleteMedia = $pdo->prepare('DELETE FROM project_media WHERE project_id = :project_id');
                    $deleteMedia->execute([':project_id' => $projectId]);
                    $insertMedia = $pdo->prepare('INSERT INTO project_media (project_id, media_type, url, label, sort_order) VALUES (:project_id, :media_type, :url, :label, :sort_order)');
                    foreach ($mediaItems as $index => $media) {
                        $insertMedia->execute([':project_id' => $projectId, ':media_type' => $media['type'], ':url' => $media['url'], ':label' => $media['label'], ':sort_order' => $index]);
                    }
                    $pdo->commit();
                    header('Location: /admin/?tab=projects&project_saved=updated');
                    exit;
                }
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('Admin project update failed: ' . $error->getMessage());
                $projectError = 'Project could not be updated. Confirm client tags and project schema are installed.';
            }
        }
    }
}
$clientRows = [];
$workTagGroups = [];
$selectedWorkTagIds = ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create_project', 'update_project'], true)) ? (posted_tag_ids($_POST['work_tag_ids'] ?? []) ?? []) : [];
try {
    $clientRows = $pdo->query('SELECT id, name FROM clients ORDER BY name ASC')->fetchAll();
} catch (Throwable $error) {
    error_log('Admin client query failed: ' . $error->getMessage());
    $clientError = 'Client tags are unavailable. Run the project-tag migration first.';
}
try {
    $workTagRows = $pdo->query('SELECT id, category_key, category_label, name FROM work_tags ORDER BY sort_order ASC, id ASC')->fetchAll();
    foreach ($workTagRows as $workTag) { $workTagGroups[$workTag['category_key']]['label'] = $workTag['category_label']; $workTagGroups[$workTag['category_key']]['tags'][] = $workTag; }
} catch (Throwable $error) {
    error_log('Admin work-tag query failed: ' . $error->getMessage());
    $projectError = 'Work tags are unavailable. Run database/migrations/20261026_project_tags.sql first.';
}
$projectRows = [];
$projectListError = '';
try {
    $projectRows = $pdo->query("SELECT p.*, c.name AS client_name, COALESCE((SELECT pm.url FROM project_media pm WHERE pm.project_id = p.id AND pm.media_type = 'image' ORDER BY pm.sort_order ASC, pm.id ASC LIMIT 1), NULLIF(p.image_url, '')) AS thumbnail_url FROM projects p LEFT JOIN clients c ON c.id = p.client_id ORDER BY p.year DESC, p.month DESC, p.id DESC")->fetchAll();
    if ($projectRows) {
        $projectIds = array_map(static fn(array $project): int => (int)$project['id'], $projectRows);
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        try {
            $clientNames = $pdo->prepare("SELECT pc.project_id, GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') AS client_names FROM project_clients pc JOIN clients c ON c.id = pc.client_id WHERE pc.project_id IN ($placeholders) GROUP BY pc.project_id");
            $clientNames->execute($projectIds);
            $clientNamesByProject = [];
            foreach ($clientNames->fetchAll() as $row) { $clientNamesByProject[(int)$row['project_id']] = $row['client_names']; }
            foreach ($projectRows as &$project) { $project['client_names'] = $clientNamesByProject[(int)$project['id']] ?? ''; }
            unset($project);
        } catch (Throwable $error) {
            error_log('Admin client-tag list query failed: ' . $error->getMessage());
        }
        try {
            $workTags = $pdo->prepare("SELECT pwt.project_id, GROUP_CONCAT(wt.name ORDER BY wt.sort_order SEPARATOR ' · ') AS work_tag_names FROM project_work_tags pwt JOIN work_tags wt ON wt.id = pwt.work_tag_id WHERE pwt.project_id IN ($placeholders) GROUP BY pwt.project_id");
            $workTags->execute($projectIds);
            $workTagsByProject = [];
            foreach ($workTags->fetchAll() as $row) { $workTagsByProject[(int)$row['project_id']] = $row['work_tag_names']; }
            foreach ($projectRows as &$project) { $project['work_tag_names'] = $workTagsByProject[(int)$project['id']] ?? ''; }
            unset($project);
        } catch (Throwable $error) {
            error_log('Admin work-tag list query failed: ' . $error->getMessage());
        }
    }
} catch (Throwable $error) {
    error_log('Admin project query failed: ' . $error->getMessage());
    try {
        $projectRows = $pdo->query("SELECT p.*, c.name AS client_name, NULLIF(p.image_url, '') AS thumbnail_url FROM projects p LEFT JOIN clients c ON c.id = p.client_id ORDER BY p.year DESC, p.month DESC, p.id DESC")->fetchAll();
    } catch (Throwable $fallbackError) {
        error_log('Admin legacy project query failed: ' . $fallbackError->getMessage());
        $projectListError = 'Project entries could not be loaded. Check the projects database schema and server error log.';
    }
}
$publishedProjectOptions = array_values(array_filter($projectRows, static fn(array $project): bool => ($project['status'] ?? '') === 'Published'));
$featuredProjectsBySlot = [];
foreach ($publishedProjectOptions as $project) {
    $slot = (int)($project['featured_order'] ?? 0);
    if ($slot >= 1 && $slot <= 5) { $featuredProjectsBySlot[$slot] = (int)$project['id']; }
}
$editProjectInput = $_GET['edit_project'] ?? ((($_POST['action'] ?? '') === 'update_project') ? ($_POST['id'] ?? null) : null);
$editingProjectId = filter_var($editProjectInput, FILTER_VALIDATE_INT);
$editingProject = null;
$editingMediaRows = [];
if ($editingProjectId) {
    try {
        $editStatement = $pdo->prepare('SELECT * FROM projects WHERE id = :id');
        $editStatement->execute([':id' => $editingProjectId]);
        $editingProject = $editStatement->fetch() ?: null;
        if ($editingProject) {
            if (!($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_project' && $projectError !== '')) {
                $workTagStatement = $pdo->prepare('SELECT work_tag_id FROM project_work_tags WHERE project_id = :project_id ORDER BY work_tag_id ASC');
                $workTagStatement->execute([':project_id' => $editingProjectId]);
                $selectedWorkTagIds = array_map('intval', $workTagStatement->fetchAll(PDO::FETCH_COLUMN));
            }
            $editMediaStatement = $pdo->prepare('SELECT media_type, url, label FROM project_media WHERE project_id = :project_id ORDER BY sort_order ASC, id ASC');
            $editMediaStatement->execute([':project_id' => $editingProjectId]);
            $editingMediaRows = $editMediaStatement->fetchAll();
            $hasLegacyVideo = false;
            foreach ($editingMediaRows as $existingMediaRow) {
                if (($existingMediaRow['media_type'] ?? '') === 'drive' && ($existingMediaRow['url'] ?? '') === (string)($editingProject['embed_url'] ?? '')) { $hasLegacyVideo = true; }
            }
            if (!empty($editingProject['embed_url']) && !$hasLegacyVideo) {
                $editingMediaRows[] = ['media_type' => 'drive', 'url' => $editingProject['embed_url'], 'label' => 'Legacy video'];
            }
        } elseif (isset($_GET['edit_project'])) {
            $projectError = 'Project entry not found.';
        }
    } catch (Throwable $error) {
        error_log('Admin project edit load failed: ' . $error->getMessage());
        $projectError = 'Project entry could not be loaded.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_project' && $projectError !== '') {
    $editingProject = array_merge($editingProject ?? ['id' => (int)$editingProjectId], [
        'client_id' => (int)($clientId ?: 0),
        'title' => (string)($_POST['title'] ?? ''),
        'year' => (int)($_POST['year'] ?? date('Y')),
        'month' => (int)($_POST['month'] ?? date('n')),
        'description' => (string)($_POST['description'] ?? ''),
        'image_url' => (string)($_POST['image_url'] ?? ''),
        'embed_url' => (string)($_POST['embed_url'] ?? ''),
        'status' => (string)($_POST['status'] ?? 'Published'),
        'featured_order' => (string)($_POST['featured_order'] ?? ''),
    ]);
    $editingMediaRows = [];
    foreach ((is_array($_POST['media_url'] ?? null) ? $_POST['media_url'] : []) as $index => $mediaUrl) {
        $editingMediaRows[] = [
            'media_type' => (($mediaTypes[$index] ?? 'image') === 'drive') ? 'drive' : 'image',
            'url' => (string)$mediaUrl,
            'label' => (string)($mediaLabels[$index] ?? ''),
        ];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create_project', 'update_project'], true)) {
    $selectedClientId = is_int($clientId ?? null) && $clientId > 0 ? $clientId : null;
} else {
    $selectedClientId = !empty($editingProject['client_id']) ? (int)$editingProject['client_id'] : null;
}
if (($_GET['project_saved'] ?? '') === 'updated') { $projectMessage = 'Project updated successfully.'; }
if (($_GET['project_saved'] ?? '') === 'archived') { $projectMessage = 'Project archived successfully.'; }
if (($_GET['project_saved'] ?? '') === 'removed') { $projectMessage = 'Project removed successfully.'; }
$rows = [];
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string)($_POST['status'] ?? 'New');
        $notes = trim((string)($_POST['admin_notes'] ?? ''));
        if ($id && in_array($status, ['New', 'Contacted', 'Closed'], true)) {
            $statement = $pdo->prepare('UPDATE contact_enquiries SET status = :status, admin_notes = :notes WHERE id = :id');
            $statement->execute([':status' => $status, ':notes' => $notes, ':id' => $id]);
        }
    }

    $rows = $pdo->query('SELECT * FROM contact_enquiries ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $error) {
    error_log('Admin enquiry query failed: ' . $error->getMessage());
    $databaseError = 'The admin database connection works, but the contact_enquiries table or its columns do not match the required schema.';
}
if ($databaseError !== ''): ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="AA Dashboard database setup check."><meta name="robots" content="noindex,nofollow"><title>AA Dashboard | AA Space Design</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f2eb;color:#3d3a35;font:15px Arial,sans-serif}.card{width:min(560px,calc(100% - 40px));background:#fff;padding:32px;border:1px solid #e6dfd3;box-shadow:0 18px 50px #3d3a3512}h1{margin:0 0 12px;font-size:26px}p{color:#736c63;line-height:1.6}a{color:#665849;font-weight:700}</style></head><body><main class="card"><h1>Admin table needs one check</h1><p><?= htmlspecialchars($databaseError, ENT_QUOTES, 'UTF-8') ?></p><p>In phpMyAdmin, confirm that table <code>contact_enquiries</code> includes <code>email</code>, <code>preferred_call_date</code>, <code>preferred_call_time</code>, <code>admin_notes</code>, <code>status</code>, and <code>created_at</code>.</p><p><a href="/admin/?logout=1">Return to login</a></p></main></body></html>
<?php exit; endif;
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function admin_project_thumbnail_url(string $url): string {
    $url = trim($url);
    $parts = parse_url($url);
    if (!$parts || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)) { return ''; }
    $host = strtolower((string)($parts['host'] ?? ''));
    if (!preg_match('/(?:^|\.)drive\.google\.com$/', $host)) { return $url; }
    $fileId = '';
    if (preg_match('~/file/d/([^/]+)~', (string)($parts['path'] ?? ''), $matches)) { $fileId = $matches[1]; }
    parse_str((string)($parts['query'] ?? ''), $query);
    $fileId = $fileId ?: (string)($query['id'] ?? '');
    return $fileId !== '' ? 'https://drive.google.com/thumbnail?id=' . rawurlencode($fileId) . '&sz=w640' : $url;
}
function whatsapp_url(string $phone, string $name): string {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    $message = rawurlencode("Hello {$name}, thank you for contacting AA Associate. We received your enquiry and will contact you shortly.");
    return 'https://wa.me/' . $digits . '?text=' . $message;
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="AA Dashboard for managing AA Space Design enquiries and project portfolio entries."><meta name="robots" content="noindex,nofollow"><title>AA Dashboard | AA Space Design</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>body{margin:0;background:#f5f2eb;color:#3d3a35;font:14px Arial,sans-serif}.wrap{width:min(1180px,calc(100% - 32px));margin:0 auto;padding:28px 0 60px}.top{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:25px}h1{margin:0;font-size:30px}.muted{color:#736c63}.field small.muted{font-size:11px;line-height:1.4;font-weight:400}.logout{color:#665849;text-decoration:none;font-weight:700}.list{display:grid;gap:18px}.item{background:#fff;border:1px solid #e6dfd3;padding:22px;box-shadow:0 10px 28px #3d3a350b}.meta{display:flex;flex-wrap:wrap;gap:8px 18px;margin:10px 0;color:#736c63;font-size:13px}.meta strong{color:#3d3a35}.message{white-space:pre-wrap;line-height:1.6;margin:16px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.field{display:grid;gap:7px;color:#665849;font-weight:700;font-size:12px}.field input,.field select,.field textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #e6dfd3;background:#fff;font:inherit;color:#3d3a35}.field textarea{min-height:80px;resize:vertical}.actions{display:flex;align-items:end;gap:10px;margin-top:14px}.actions button{padding:11px 16px;border:0;background:#3d3a35;color:#fff;font-weight:700;cursor:pointer}.whatsapp{display:inline-block;padding:11px 16px;background:#665849;color:#fff;text-decoration:none;font-weight:700}.empty{background:#fff;padding:32px;border:1px solid #e6dfd3}.dashboard-tabs{display:flex;gap:8px;margin-bottom:18px;border-bottom:1px solid #e6dfd3}.dashboard-tabs a{padding:12px 16px;color:#736c63;text-decoration:none;font-weight:700;border-bottom:3px solid transparent}.dashboard-tabs a.active{color:#3d3a35;border-color:#665849}.media-builder{display:grid;gap:12px;padding:16px;background:#f8f5f0;border:1px solid #e6dfd3}.media-builder-head{display:flex;justify-content:space-between;align-items:center;gap:12px}.add-media,.remove-media{padding:9px 12px;border:1px solid #d8cec5;background:#fff;color:#665849;font-weight:700;cursor:pointer}.media-rows{display:grid;gap:8px}.media-row{display:grid;grid-template-columns:140px 1fr 1fr auto;gap:8px;align-items:center}.media-row input,.media-row select{min-width:0;padding:10px;border:1px solid #e6dfd3;background:#fff;font:inherit;color:#3d3a35}@media(max-width:650px){.media-row{grid-template-columns:1fr}.media-row .remove-media{width:max-content}}.client-tag-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:end;margin:18px 0;padding:16px;background:#f8f5f0;border:1px solid #e6dfd3}.client-tag-form button{padding:11px 16px;border:0;background:#665849;color:#fff;font-weight:700;cursor:pointer}.project-manager,.project-list{background:#fff;border:1px solid #e6dfd3;padding:24px;margin-bottom:18px}.project-manager h2,.project-list h2{margin:0 0 8px;font-size:22px}.project-form{display:grid;gap:14px;margin-top:22px}.project-form button{padding:12px 18px;border:0;background:#3d3a35;color:#fff;font-weight:700;cursor:pointer}.success-message{color:#2f6b45;font-weight:700}.project-list-items{display:grid;gap:12px}.project-list-items article{padding:15px 0;border-top:1px solid #e6dfd3}.project-list-items article div{display:flex;justify-content:space-between;gap:18px}.project-list-items article span{color:#736c63;font-size:12px}.project-list-items article p{margin:8px 0 0;color:#736c63;line-height:1.5;font-size:13px}@media(max-width:650px){.top{align-items:flex-start;flex-direction:column}.client-tag-form{grid-template-columns:1fr}.grid{grid-template-columns:1fr}.actions{align-items:stretch;flex-direction:column}.actions button,.whatsapp{width:100%;box-sizing:border-box;text-align:center}}.project-list-items article .project-row-head{display:grid;grid-template-columns:88px minmax(0,1fr) auto;align-items:center;gap:14px}.project-list-items article .project-row-copy{display:grid;gap:6px;min-width:0}.project-list-items article .project-row-copy>span{color:#736c63;font-size:12px}.project-list-items article .project-thumbnail-frame{position:relative;display:grid;place-items:center;width:88px;height:66px;overflow:hidden;border:1px solid #e6dfd3;background:#f1eee8}.project-list-items article .project-list-thumb{display:block;width:100%;height:100%;object-fit:cover}.project-list-items article .project-thumbnail-fallback{display:grid;place-items:center;padding:6px;color:#736c63;font-size:10px;text-align:center}.project-list-items article .project-list-thumb[hidden],.project-list-items article .project-thumbnail-fallback[hidden]{display:none}.project-list-items article .project-thumb-empty{display:grid;place-items:center;width:88px;height:66px;border:1px solid #e6dfd3;background:#f1eee8;color:#736c63;font-size:10px;text-align:center}.edit-project{display:inline-flex;align-items:center;justify-content:center;padding:9px 14px;border:1px solid #d8cec5;background:#fff;color:#665849;font-weight:700;text-decoration:none;white-space:nowrap}.edit-project:hover,.edit-project:focus-visible{border-color:#665849;background:#f8f5f0}.project-form-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.project-form-actions .secondary-action{background:#f8f5f0;color:#665849;border:1px solid #d8cec5}.project-form-actions .secondary-action:hover,.project-form-actions .secondary-action:focus-visible{background:#fff;border-color:#665849}.project-form .edit-cancel{display:inline-flex;align-items:center;min-height:42px;color:#665849;font-weight:700;text-decoration:underline;text-underline-offset:3px}@media(max-width:650px){.project-list-items article .project-row-head{align-items:flex-start;flex-direction:column}.project-form-actions{align-items:stretch}.project-list-items article .project-row-head{display:grid;grid-template-columns:72px minmax(0,1fr) auto;align-items:center;gap:14px}.project-list-thumb,.project-thumb-empty{width:72px;height:60px;object-fit:cover;border:1px solid #e6dfd3;background:#f1eee8}.project-list-items article .project-thumb-empty{display:grid;place-items:center;color:#736c63;font-size:10px}.project-list-items article .project-row-copy{display:grid;gap:6px;min-width:0}.project-list-items article .project-row-copy>span{color:#736c63;font-size:12px}.project-list-items article .project-row-title{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.project-list-items article .portfolio-slot-tag{padding:5px 8px;border:1px solid #e6dfd3;background:#f8f5f0;color:#665849;font-size:11px;font-weight:700;white-space:nowrap}.featured-position-field{padding:14px;background:#f8f5f0;border:1px solid #e6dfd3}.featured-position-field .muted{line-height:1.5}@media(max-width:650px){.project-list-items article .project-row-head{grid-template-columns:58px minmax(0,1fr);gap:10px}.project-list-items article .project-thumbnail-frame{width:58px;height:54px}.project-list-thumb,.project-thumb-empty{width:58px;height:54px}.project-list-items article .project-row-head .edit-project{grid-column:2;justify-self:start}.project-list-items article .project-row-title{align-items:flex-start;flex-direction:column;gap:6px}}}
.project-date-featured-grid{display:grid;grid-template-columns:120px 170px 240px;gap:12px;align-items:end}.featured-position-field{min-width:0;padding:0;border:0;background:transparent}.featured-position-field select{min-width:0}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.media-builder-head>div{display:grid;gap:4px}.media-builder-hint{font-size:11px;font-weight:400}.media-row{grid-template-columns:140px minmax(0,2fr) minmax(0,1fr) auto;align-items:start}.media-url-control{display:grid;grid-template-columns:minmax(0,1fr) 128px;gap:8px;align-items:start;min-width:0}.media-url-control input{width:100%;min-width:0;box-sizing:border-box}.media-preview{position:relative;display:grid;place-items:center;width:128px;aspect-ratio:16/10;overflow:hidden;border:1px solid #e6dfd3;background:#f1eee8;color:#736c63;font-size:10px;font-weight:400;text-align:center}.media-preview img,.media-preview iframe{display:block;width:100%;height:100%;border:0;object-fit:cover}.media-preview iframe{position:absolute;inset:0}.media-preview .media-preview-poster{position:absolute;inset:0;z-index:0}.media-preview .media-preview-player{position:absolute;inset:0;z-index:1}.media-preview-placeholder{padding:6px}.media-preview--poster .media-preview-player{display:none}@media(max-width:900px){.media-row{grid-template-columns:120px minmax(0,1fr) auto}.media-url-control{grid-column:2;grid-row:1 / span 2;grid-template-columns:minmax(0,1fr) 120px}.media-url-control .media-preview{width:120px}.media-row input[name="media_label[]"]{grid-column:2;grid-row:3}.media-row .remove-media{grid-column:3;grid-row:1;align-self:start}}@media(max-width:650px){.project-manager,.project-list{padding:16px}.project-date-featured-grid{grid-template-columns:minmax(72px,.72fr) minmax(92px,.92fr) minmax(112px,1fr);gap:8px}.project-date-featured-grid .field{font-size:11px}.project-date-featured-grid .field input,.project-date-featured-grid .field select{padding:8px;font-size:12px}.media-builder-head{align-items:flex-start;flex-direction:column}.media-row{grid-template-columns:minmax(0,1fr)}.media-row .media-url-control{grid-column:auto;grid-row:auto;grid-template-columns:minmax(0,1fr) 112px}.media-url-control .media-preview{width:112px}.media-row input[name="media_label[]"]{grid-column:auto;grid-row:auto}.media-row .remove-media{grid-column:auto;grid-row:auto;width:max-content}}@media(max-width:360px){.project-date-featured-grid{grid-template-columns:56px minmax(0,.9fr) minmax(0,1.3fr);gap:6px}.project-date-featured-grid .field{font-size:10px;white-space:nowrap}.project-date-featured-grid .field input,.project-date-featured-grid .field select{padding:7px 5px;font-size:11px}}
.tag-picker{min-width:0;margin:0;padding:16px;border:1px solid #e6dfd3;background:#fff}.tag-picker legend{padding:0 7px;color:#3d3a35;font-size:14px;font-weight:700}.tag-picker-help{margin:0 0 12px;font-size:12px;line-height:1.5}.tag-choice-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:8px}.tag-choice{display:flex;align-items:flex-start;gap:10px;min-height:42px;padding:10px 12px;border:1px solid #e6dfd3;background:#fff;color:#3d3a35;font-size:13px;font-weight:400;line-height:1.4;cursor:pointer}.tag-choice:hover{border-color:#b8aa99;background:#fcfaf7}.tag-choice:has(input:checked){border-color:#8b7762;background:#f8f5f0}.tag-choice input{flex:0 0 17px;width:17px;height:17px;margin:1px 0 0;accent-color:#665849}.tag-choice input:focus-visible{outline:2px solid #8b7762;outline-offset:3px}.work-tag-picker{display:grid;gap:12px}.work-tag-dropdown{border:1px solid #d8cec5;background:#fff}.work-tag-dropdown>summary{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:44px;padding:10px 14px;color:#3d3a35;font-size:13px;cursor:pointer;list-style:none}.work-tag-dropdown>summary::-webkit-details-marker{display:none}.work-tag-dropdown>summary:focus-visible,.work-tag-group>summary:focus-visible{outline:2px solid #8b7762;outline-offset:2px}.work-tag-dropdown>summary::after{content:"";flex:0 0 8px;width:8px;height:8px;border-right:2px solid #665849;border-bottom:2px solid #665849;transform:rotate(45deg);transition:transform .16s ease}.work-tag-dropdown[open]>summary{border-bottom:1px solid #e6dfd3}.work-tag-dropdown[open]>summary::after{transform:rotate(225deg)}.work-tag-count{margin-left:auto;padding:4px 8px;border:1px solid #e6dfd3;background:#f8f5f0;color:#665849;font-size:11px;font-weight:700;white-space:nowrap}.work-tag-dropdown-panel{display:grid;gap:8px;max-height:380px;padding:10px;overflow:auto;overscroll-behavior:contain}.work-tag-group{border:1px solid #e6dfd3;background:#f8f5f0}.work-tag-group>summary{min-height:44px;padding:12px 14px;color:#665849;font-size:12px;font-weight:700;cursor:pointer;list-style:none}.work-tag-group>summary::-webkit-details-marker{display:none}.work-tag-group[open]>summary{border-bottom:1px solid #e6dfd3}.work-tag-dropdown-panel .tag-choice-grid{grid-template-columns:1fr;padding:10px}.project-tag-list{padding:8px 10px;border-left:2px solid #b8aa99;background:#f8f5f0}
.dashboard-tabs{gap:10px;margin:0 0 20px;border:0;align-items:center;flex-wrap:wrap}
.dashboard-tabs a{display:inline-flex;align-items:center;gap:10px;min-height:46px;padding:10px 16px;border:1px solid #ddd5ca;border-radius:4px;background:#fff;color:#665849;box-shadow:0 2px 7px #3d3a350c;transition:background .18s ease,color .18s ease,border-color .18s ease,box-shadow .18s ease,transform .18s ease}
.dashboard-tabs a::before{content:"";width:9px;height:9px;border:1.5px solid #9d8c79;border-radius:2px;transform:rotate(45deg);transition:background .18s ease,border-color .18s ease}
.dashboard-tabs a:hover{background:#f4f0ea;border-color:#b9aa98;transform:translateY(-1px)}
.dashboard-tabs a.active{border-color:#3d3a35;background:#3d3a35;color:#fff;box-shadow:0 5px 14px #3d3a3528}
.dashboard-tabs a.active::before{border-color:#dfc2a6;background:#dfc2a6;box-shadow:0 0 0 3px #ffffff18}
.dashboard-tabs a:focus-visible{outline:2px solid #8a5a44;outline-offset:3px}
.client-tag-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(220px,.85fr);align-items:end;gap:14px;margin:18px 0}
.client-tag-row .client-tag-form{height:100%;box-sizing:border-box;margin:0}
.client-tag-row>.field{align-self:stretch;align-content:end;padding:16px;background:#fff;border:1px solid #e6dfd3}
.work-tag-picker{width:50%;max-width:600px;box-sizing:border-box;gap:5px;padding:10px}
.tag-picker-help{margin:0 0 4px;line-height:1.25}
.work-tag-dropdown>summary{min-height:32px;padding:7px 10px}
.work-tag-dropdown-panel{gap:3px;padding:5px}
.work-tag-group>summary{min-height:28px;padding:6px 9px}
.work-tag-dropdown-panel .tag-choice-grid{gap:3px;padding:4px}
.work-tag-picker .tag-choice{min-height:26px;gap:7px;padding:4px 7px;line-height:1.2}
.work-tag-picker .tag-choice input{flex-basis:15px;width:15px;height:15px;margin-top:0}
.project-form-top-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:start}
.project-form-top-grid>.project-form-intro,.project-form-top-grid>.client-tag-row{grid-column:1/-1}
.project-form-top-grid>.client-tag-row{margin:0}
.project-form-top-grid .project-date-featured-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.project-form-top-grid .work-tag-picker{width:auto;max-width:none}
.project-form-actions .project-status-field{min-width:180px;max-width:240px;margin:0}
@media(max-width:650px){.project-form-top-grid{grid-template-columns:1fr}.work-tag-picker{width:100%;max-width:none}.dashboard-tabs a{flex:1;justify-content:center}.client-tag-row{grid-template-columns:1fr;gap:10px}.client-tag-row .client-tag-form{grid-template-columns:minmax(0,1fr) auto}.client-tag-row>.field{padding:14px}.client-tag-row .client-tag-form button{width:auto}}
</style><style>
.admin-brand{margin:0 0 5px;color:#817e79;font-family:'Orbitron',sans-serif;font-size:13px;font-weight:500;letter-spacing:.08em}
.dashboard-tabs a.return-home{color:#665849;background:#f4f0ea}
.dashboard-tabs a.return-home::before{content:'↖';display:grid;width:16px;height:16px;place-items:center;border:0;transform:none;font-size:14px;line-height:1}
.client-tag-row>.client-picker-field{position:relative;align-self:end;align-content:start;gap:7px;padding:0;border:0;background:transparent}
.client-picker{position:relative;width:100%;font-weight:400}
.client-picker>summary{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:42px;padding:9px 12px;border:1px solid #e6dfd3;background:#fff;color:#3d3a35;font-size:13px;font-weight:400;cursor:pointer;list-style:none}
.client-picker>summary::-webkit-details-marker{display:none}
.client-picker>summary::after{content:'';flex:0 0 8px;width:8px;height:8px;border-right:2px solid #665849;border-bottom:2px solid #665849;transform:rotate(45deg);transition:transform .16s ease}
.client-picker[open]>summary{border-color:#8a5a44}
.client-picker[open]>summary::after{transform:rotate(225deg)}
.client-picker>summary:focus-visible,.client-picker-option button:focus-visible{outline:2px solid #8a5a44;outline-offset:2px}
.client-picker-panel{position:absolute;top:calc(100% + 5px);left:0;right:0;z-index:30;max-height:260px;overflow:auto;border:1px solid #ded8d2;background:#fff;box-shadow:0 12px 28px #24232124}
.client-picker-option{display:flex;align-items:center;gap:4px;padding:4px;border-bottom:1px solid #f0ece6}
.client-picker-option:last-child{border-bottom:0}
.client-picker-option button{min-height:34px;border:0;background:transparent;color:#3d3a35;cursor:pointer}
.client-picker-option .client-picker-select{flex:1;min-width:0;padding:7px 9px;text-align:left;font:inherit;font-size:13px}
.client-picker-option .client-picker-select:hover{background:#f8f5f0;color:#8a5a44}
.client-picker-option .client-picker-edit{display:grid;flex:0 0 34px;width:34px;height:34px;place-items:center;border:1px solid transparent;color:#766d64}
.client-picker-option .client-picker-edit:hover{border-color:#e6dfd3;background:#f1eee8;color:#3d3a35}
.client-picker-edit svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.8}
.client-picker-empty{margin:0;padding:9px;color:#736c63;font-size:11px;font-weight:400}
.client-picker-required{margin:0;padding:3px 0 0;color:#9b2727;font-size:11px;font-weight:400}
.client-picker-required[hidden]{display:none}
.client-edit-dialog{width:min(400px,calc(100% - 36px));max-width:none;padding:0;border:1px solid #ded8d2;background:#fff;color:#3d3a35;box-shadow:0 20px 60px #2423213d}
.client-edit-dialog::backdrop{background:#24232180;backdrop-filter:blur(2px)}
.client-edit-form{display:grid;gap:18px;padding:24px}
.client-edit-heading .muted{margin:0 0 5px;font-size:11px}
.client-edit-heading h2{margin:0;font-size:21px}
.client-edit-actions{display:flex;justify-content:flex-end;gap:9px}
.client-edit-actions button{min-height:40px;padding:9px 14px;border:1px solid #3d3a35;background:#3d3a35;color:#fff;font-weight:700;cursor:pointer}
.client-edit-actions .client-edit-cancel{border-color:#ded8d2;background:#fff;color:#665849}
.client-edit-actions button:focus-visible{outline:2px solid #8a5a44;outline-offset:3px}
@media(max-width:650px){.client-tag-row>.client-picker-field{padding:0}.client-picker-panel{max-height:210px}.client-edit-form{padding:20px}}
.project-entry-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:24px}.project-entry-heading h2{margin:0;font-size:20px}.project-entry-toggle{padding:9px 14px;border:1px solid #d8cec5;background:#fff;color:#665849;font-weight:700;cursor:pointer}.project-entry-toggle:hover{border-color:#665849;background:#f8f5f0}.project-form.is-collapsed{display:none}.project-status-text{display:inline-flex;align-items:center;min-height:42px;padding:0 4px;color:#665849;font-size:12px}.project-status-text strong{margin-left:5px;color:#3d3a35}.project-form-actions .danger-action{background:#9b2727}.project-form-actions .danger-action:hover,.project-form-actions .danger-action:focus-visible{background:#7d1e1e}
.featured-slot-manager{margin:18px 0 22px;padding:18px;background:#f8f5f0;border:1px solid #e6dfd3}.featured-slot-manager h3{margin:0 0 6px;font-size:18px}.featured-slot-manager p{margin:0 0 14px;color:#736c63;line-height:1.5;font-size:12px}.featured-slot-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}.featured-slot-field{display:grid;gap:7px;color:#665849;font-size:12px;font-weight:700}.featured-slot-field select{width:100%;min-width:0;padding:10px;border:1px solid #e6dfd3;background:#fff;color:#3d3a35;font:inherit}.featured-slot-actions{display:flex;align-items:center;gap:12px;margin-top:14px}.featured-slot-actions button{padding:11px 16px;border:0;background:#3d3a35;color:#fff;font-weight:700;cursor:pointer}.featured-slot-actions button:hover{background:#665849}.featured-slot-manager .success-message,.featured-slot-manager .error{margin:0 0 12px}@media(max-width:900px){.featured-slot-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.featured-slot-grid{grid-template-columns:1fr}.featured-slot-actions{align-items:stretch;flex-direction:column}.featured-slot-actions button{width:100%}}
.deploy-console{display:grid;gap:18px}.deploy-panel{background:#fff;border:1px solid #e6dfd3;padding:24px;box-shadow:0 10px 28px #3d3a350b}.deploy-panel h2{margin:0 0 8px;font-size:22px}.deploy-muted{color:#736c63;line-height:1.6}.deploy-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:18px 0}.deploy-meta div{padding:12px;background:#f8f5f0;border:1px solid #e6dfd3}.deploy-meta small{display:block;color:#736c63;margin-bottom:5px}.deploy-meta code{word-break:break-all;color:#3d3a35}.deploy-form-field{display:grid;gap:7px;margin:14px 0;color:#665849;font-weight:700;font-size:12px}.deploy-form-field input,.deploy-form-field textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #e6dfd3;background:#fff;font:inherit;color:#3d3a35}.deploy-form-field textarea{min-height:100px;resize:vertical}.deploy-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}.deploy-actions button{padding:11px 16px;border:0;background:#3d3a35;color:#fff;font-weight:700;cursor:pointer}.deploy-actions .secondary{background:#665849}.deploy-actions .warning{background:#9b5b1d}.deploy-actions .danger{background:#9b2727}.deploy-notice{padding:12px 14px;margin:0 0 16px;border:1px solid #e6dfd3;background:#f8f5f0}.deploy-notice.success{color:#2f6b45;border-color:#bddac5;background:#eff8f1}.deploy-notice.error{color:#9b2727;border-color:#e8bcbc;background:#fff1f1}.deploy-terminal{min-height:150px;max-height:420px;overflow:auto;padding:16px;background:#20211f;color:#f5f2eb;font:12px/1.65 ui-monospace,SFMono-Regular,Menlo,monospace;white-space:normal}.deploy-error{color:#ff9b9b;font-weight:700}.deploy-success{color:#8fe0aa;font-weight:700}.deploy-info{color:#9fc9ff;font-weight:700}.deploy-tooltip{position:relative;display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;margin-left:6px;border:1px solid #c9bda9;border-radius:50%;background:#f8f5f0;color:#665849;font-size:11px;font-weight:700;cursor:help;vertical-align:middle}.deploy-tooltip .deploy-tooltip-box{position:absolute;left:50%;bottom:calc(100% + 8px);transform:translateX(-50%);width:min(340px,78vw);padding:10px 12px;background:#242321;color:#f5f2eb;font-size:12px;font-weight:400;line-height:1.55;text-align:left;box-shadow:0 12px 28px rgba(36,35,33,.22);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .15s ease,visibility .15s ease;z-index:40}.deploy-tooltip:hover .deploy-tooltip-box,.deploy-tooltip:focus .deploy-tooltip-box,.deploy-tooltip:focus-within .deploy-tooltip-box{opacity:1;visibility:visible}.deploy-commit-info{margin-top:16px;padding:12px;background:#f8f5f0;border:1px solid #e6dfd3}.deploy-commit-info small{display:block;color:#8a5a44;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin-bottom:4px}.deploy-commit-info p{margin:0 0 12px;color:#3d3a35;font-size:13px;line-height:1.6;white-space:pre-line;word-break:break-word}.deploy-commit-info p:last-child{margin-bottom:0}.deploy-commit-empty{color:#736c63!important;font-style:italic}@media(max-width:650px){.deploy-meta{grid-template-columns:1fr}.deploy-actions{flex-direction:column}.deploy-actions button{width:100%}}</style></head><body><main class="wrap"><header class="top"><div><p class="admin-brand">AA Associate</p><h1>AA Dashboard</h1></div><a class="logout" href="?logout=1">Log out</a></header><nav class="dashboard-tabs" aria-label="Dashboard sections"><a class="return-home" href="/">Return to Home</a><a class="<?= $activeTab === 'messages' ? 'active' : '' ?>" href="?tab=messages">User Messages</a><a class="<?= $activeTab === 'projects' ? 'active' : '' ?>" href="?tab=projects">Projects Submit</a><a class="<?= $activeTab === 'deploy' ? 'active' : '' ?>" href="?tab=deploy">Deploy</a></nav><?php if ($activeTab === 'projects'): ?>
<?php $isEditingProject = !empty($editingProject); ?>
<section class="project-manager">
  <section class="featured-slot-manager" aria-labelledby="featured-slot-title">
    <h3 id="featured-slot-title">Homepage feature slots</h3>
    <p>Assign published projects to all five Portfolio slots here. Empty slot stays Not featured.</p>
    <?php if ($featuredAssignmentMessage): ?><p class="success-message" role="status"><?= h($featuredAssignmentMessage) ?></p><?php endif; ?>
    <?php if ($featuredAssignmentError): ?><p class="error" role="alert"><?= h($featuredAssignmentError) ?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="tab" value="projects">
      <input type="hidden" name="action" value="save_featured_slots">
      <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
      <div class="featured-slot-grid">
        <?php for ($slot = 1; $slot <= 5; $slot++): ?>
          <label class="featured-slot-field">Portfolio <?= $slot ?>
            <select name="featured_project_ids[<?= $slot ?>]">
              <option value="">Not featured</option>
              <?php foreach ($publishedProjectOptions as $project): ?>
                <option value="<?= (int)$project['id'] ?>" <?= (($featuredProjectsBySlot[$slot] ?? 0) === (int)$project['id']) ? 'selected' : '' ?>><?= h((string)$project['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endfor; ?>
      </div>
      <div class="featured-slot-actions"><button type="submit">Save feature slots</button></div>
    </form>
  </section>
  <?php if ($clientMessage): ?><p class="success-message"><?= h($clientMessage) ?></p><?php endif; ?>
  <?php if ($clientError): ?><p class="error"><?= h($clientError) ?></p><?php endif; ?>
  <dialog class="client-edit-dialog" id="client-edit-dialog" aria-labelledby="client-edit-title">
    <form method="post" class="client-edit-form">
      <input type="hidden" name="tab" value="projects">
      <input type="hidden" name="action" value="update_client">
      <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
      <input type="hidden" name="client_id" value="">
      <div class="client-edit-heading"><p class="muted">Client tag</p><h2 id="client-edit-title">Edit spelling</h2></div>
      <label class="field" for="client-edit-name">Client name<input id="client-edit-name" name="client_name" required maxlength="180" autocomplete="off"></label>
      <div class="client-edit-actions"><button type="submit" class="client-edit-cancel" formmethod="dialog">Cancel</button><button type="submit">Save name</button></div>
    </form>
  </dialog>
  <?php if ($projectMessage): ?><p class="success-message" role="status"><?= h($projectMessage) ?></p><?php endif; ?>
  <?php if ($projectError): ?><p class="error" role="alert"><?= h($projectError) ?></p><?php endif; ?>
  <form method="post" id="client-tag-create-form" hidden>
    <input type="hidden" name="tab" value="projects">
    <input type="hidden" name="action" value="create_client">
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
  </form>
  <div class="project-entry-heading"><h2>Project Entry</h2><button type="button" class="project-entry-toggle" data-project-entry-toggle aria-expanded="true">Hide</button></div>
  <form method="post" class="project-form" id="project-entry-form">
    <input type="hidden" name="action" value="<?= $isEditingProject ? 'update_project' : 'create_project' ?>">
    <input type="hidden" name="tab" value="projects">
    <?php if ($isEditingProject): ?>
      <input type="hidden" name="id" value="<?= (int)$editingProject['id'] ?>">
    <?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
    <?php $featuredOrderValue = $isEditingProject ? (string)($editingProject['featured_order'] ?? '') : (string)($_POST['featured_order'] ?? ''); ?>
    <div class="project-form-top-grid">
      <div class="project-form-intro">
        <p class="muted">Project archive</p>
        <h2><?= $isEditingProject ? 'Edit project entry' : 'Publish a new project' ?></h2>
        <p class="muted">Content saves to MySQL. No Git commit is created for content-only updates.</p>
      </div>
      <div class="client-tag-row">
        <div class="client-tag-form">
          <label class="field">Add new client tag<input name="client_name" form="client-tag-create-form" required maxlength="180" placeholder="Enter a new client name"></label>
          <button type="submit" form="client-tag-create-form">Add client</button>
        </div>
    <?php
          $selectedClientName = '';
          foreach ($clientRows as $client) {
              if ($selectedClientId === (int)$client['id']) { $selectedClientName = (string)$client['name']; break; }
          }
          ?>
          <label class="field client-picker-field">Client tag
            <input type="hidden" id="client-id-value" name="client_id" form="project-entry-form" data-require-client="<?= $isEditingProject ? 'false' : 'true' ?>" value="<?= $selectedClientId === null ? '' : (int)$selectedClientId ?>">
            <details class="client-picker" data-client-picker>
              <summary><span data-client-picker-label><?= $selectedClientName !== '' ? h($selectedClientName) : ($isEditingProject ? 'Unassigned' : 'Select a client') ?></span></summary>
              <div class="client-picker-panel" role="group" aria-label="Select or edit a client tag">
                <?php if ($isEditingProject): ?><div class="client-picker-option"><button type="button" class="client-picker-select" data-client-select data-client-id="" data-client-name="Unassigned">Unassigned</button></div><?php endif; ?>
                <?php foreach ($clientRows as $client): ?>
                  <div class="client-picker-option">
                    <button type="button" class="client-picker-select" data-client-select data-client-id="<?= (int)$client['id'] ?>" data-client-name="<?= h((string)$client['name']) ?>"><?= h((string)$client['name']) ?></button>
                    <button type="button" class="client-picker-edit" data-client-edit data-client-id="<?= (int)$client['id'] ?>" data-client-name="<?= h((string)$client['name']) ?>" aria-label="Edit spelling for <?= h((string)$client['name']) ?>">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>
                    </button>
                  </div>
                <?php endforeach; ?>
                <?php if (!$clientRows): ?><p class="client-picker-empty">Add a client tag first.</p><?php endif; ?>
              </div>
            </details>
            <span class="client-picker-required" data-client-picker-error hidden>Select a client tag before saving this project.</span>
          </label>
      </div>
    <div class="project-date-featured-grid">
      <label class="field">Year<input name="year" type="number" min="2000" max="2200" value="<?= h((string)($editingProject['year'] ?? date('Y'))) ?>" required></label>
      <label class="field">Month
        <select name="month" required>
          <?php for ($month = 1; $month <= 12; $month++): ?>
            <option value="<?= $month ?>" <?= (int)($editingProject['month'] ?? date('n')) === $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $month, 1)) ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <label class="field featured-position-field">Portfolio position
        <select name="featured_order" aria-describedby="featured-position-help">
          <option value="" <?= $featuredOrderValue === '' ? 'selected' : '' ?>>Not featured</option>
          <?php for ($featuredSlot = 1; $featuredSlot <= 5; $featuredSlot++): ?>
            <option value="<?= $featuredSlot ?>" <?= $featuredOrderValue === (string)$featuredSlot ? 'selected' : '' ?>>Portfolio <?= $featuredSlot ?></option>
          <?php endfor; ?>
        </select>
        <span id="featured-position-help" class="sr-only">Choose one of five homepage slots. Each slot can hold one published project.</span>
      </label>
    </div>
    <fieldset class="tag-picker work-tag-picker" aria-describedby="work-tags-help">
      <legend>Work-type tags</legend>
      <p id="work-tags-help" class="muted tag-picker-help">Choose any services that apply. Multiple selections are allowed.</p>
      <details class="work-tag-dropdown" data-work-tag-dropdown>
        <summary><span>Select service tags</span><span class="work-tag-count" data-work-tag-count><?= count($selectedWorkTagIds) ?> selected</span></summary>
        <div class="work-tag-dropdown-panel">
          <?php foreach ($workTagGroups as $group): ?>
            <details class="work-tag-group">
              <summary><?= h((string)$group['label']) ?></summary>
              <div class="tag-choice-grid">
                <?php foreach ($group['tags'] as $workTag): ?>
                  <label class="tag-choice"><input type="checkbox" name="work_tag_ids[]" value="<?= (int)$workTag['id'] ?>" <?= in_array((int)$workTag['id'], $selectedWorkTagIds, true) ? 'checked' : '' ?>><span><?= h((string)$workTag['name']) ?></span></label>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      </details>
    </fieldset>
    </div>
    <label class="field">Title<input name="title" required maxlength="180" placeholder="Example: Karachi office fit-out" value="<?= h((string)($editingProject['title'] ?? '')) ?>"></label>
    <label class="field">Description<textarea name="description" required maxlength="2000" placeholder="Short project summary for the public archive"><?= h((string)($editingProject['description'] ?? '')) ?></textarea></label>
    <div class="media-builder">
      <div class="media-builder-head"><div><strong>Project media</strong><span class="muted media-builder-hint">Preview appears beside each link.</span></div><button type="button" class="add-media" data-action="add-media">+ Add image URL or Video URL</button></div>
      <div id="media-rows">
        <?php $formMediaRows = $editingMediaRows ?: [['media_type' => 'image', 'url' => '', 'label' => '']]; ?>
        <?php foreach ($formMediaRows as $mediaRow): ?>
          <div class="media-row">
            <select name="media_type[]" aria-label="Media type">
              <option value="image" <?= ($mediaRow['media_type'] ?? 'image') === 'image' ? 'selected' : '' ?>>Image URL</option>
              <option value="drive" <?= ($mediaRow['media_type'] ?? '') === 'drive' ? 'selected' : '' ?>>Video URL</option>
            </select>
            <div class="media-url-control">
              <input name="media_url[]" type="url" placeholder="https://..." <?= $isEditingProject ? '' : 'required' ?> aria-label="Media URL" value="<?= h((string)($mediaRow['url'] ?? '')) ?>">
              <div class="media-preview" data-media-preview role="status" aria-live="polite" aria-label="Media preview">Paste a link to preview</div>
            </div>
            <input name="media_label[]" placeholder="Label (optional)" aria-label="Media label" value="<?= h((string)($mediaRow['label'] ?? '')) ?>">
            <button type="button" class="remove-media" data-action="remove-media" aria-label="Remove media">Remove</button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="project-form-actions">
      <div class="project-status-text">Status: <strong><?= h($isEditingProject ? (string)($editingProject['status'] ?? 'Published') : 'New project') ?></strong></div>
      <button type="submit" name="save_mode" value="publish">Publish project</button>
      <button type="submit" name="save_mode" value="draft" class="secondary-action">Save Draft</button>
      <?php if ($isEditingProject): ?>
        <button type="submit" name="project_action" value="archive" class="secondary-action">Archive</button>
        <button type="submit" name="project_action" value="remove" class="danger-action" data-confirm-remove>Delete</button>
      <?php endif; ?>
      <a href="?tab=projects" class="edit-cancel">Cancel</a>
    </div>
  </form>
</section>
<section class="project-list">
  <h2>Published project entries</h2>
  <?php if ($projectListError !== ''): ?>
    <p class="empty" role="alert"><?= h($projectListError) ?></p>
  <?php elseif (!$projectRows): ?>
    <p class="empty">No projects yet.</p>
  <?php else: ?>
    <div class="project-list-items">
      <?php foreach ($projectRows as $project): ?>
        <article>
          <div class="project-row-head">
            <?php if (!empty($project['thumbnail_url'])): ?>
              <div class="project-thumbnail-frame">
                <img class="project-list-thumb" src="<?= h(admin_project_thumbnail_url((string)$project['thumbnail_url'])) ?>" data-project-thumbnail="<?= h((string)$project['thumbnail_url']) ?>" alt="First image for <?= h((string)$project['title']) ?>" loading="lazy">
                <span class="project-thumbnail-fallback" data-project-thumbnail-fallback hidden>Preview unavailable</span>
              </div>
            <?php else: ?>
              <div class="project-thumb-empty" aria-hidden="true">No cover</div>
            <?php endif; ?>
            <div class="project-row-copy">
              <div class="project-row-title"><strong><?= h((string)$project['title']) ?></strong><span class="portfolio-slot-tag"><?= !empty($project['featured_order']) ? 'Portfolio ' . (int)$project['featured_order'] : 'Not featured' ?></span></div>
              <span><?= h((string)($project['client_names'] ?: ($project['client_name'] ?? 'Unassigned'))) ?> · <?= h((string)$project['month']) ?>/<?= h((string)$project['year']) ?> · <?= h((string)$project['status']) ?></span>
            </div>
            <a class="edit-project" href="?tab=projects&amp;edit_project=<?= (int)$project['id'] ?>" aria-label="Edit <?= h((string)$project['title']) ?>">Edit</a>
          </div>
          <?php if (!empty($project['work_tag_names'])): ?><p class="project-tag-list"><strong>Work tags:</strong> <?= h((string)$project['work_tag_names']) ?></p><?php endif; ?>
          <p><?= h((string)$project['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($activeTab === 'deploy'): ?>
<?php
$deployNow = time();
if ($deployLastCommit === [] && $deployUnlocked) {
    $deployLastCommit = deploy_github_latest_commit($deployGithubUrl, $deployBranch);
}
if ($deployLastRecord === [] && $deployUnlocked) {
    $deployLastRecord = deploy_read_last_deploy();
}
$deployLastTitle = (string)($deployLastCommit['title'] ?? '');
$deployLastBody = (string)($deployLastCommit['body'] ?? '');
if ($deployUnlocked && $deployTerminalOutput === '') {
    $deployTerminalOutput = "Shell-free deployment mode is active.\nUse Check Status for GitHub state or Deploy from GitHub to apply the latest commit.";
}
?>
<section class="deploy-console">
<?php if ($deployMessage !== ''): ?><p class="deploy-notice <?= h($deployMessageType) ?>"><?= h($deployMessage) ?></p><?php endif; ?>
<?php if (!$deployUnlocked): ?>
<section class="deploy-panel"><h2>Unlock deployment controls</h2><p class="deploy-muted">Your admin login is valid. Enter the separate deployment password from the private environment file.</p><?php if ($deployPassword === ''): ?><p class="deploy-notice error">DEPLOY_PASSWORD is not configured in /home/aaspaced/cred/.env.</p><?php endif; ?><form method="post"><input type="hidden" name="tab" value="deploy"><input type="hidden" name="action" value="deploy_unlock"><label class="deploy-form-field">Deployment password<input type="password" name="password" autocomplete="current-password" required></label><div class="deploy-actions"><button type="submit">Unlock console</button></div></form></section>
<?php else: ?>
<section class="deploy-panel"><div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap"><div><h2>Git Deployment</h2></div><form method="post"><input type="hidden" name="tab" value="deploy"><input type="hidden" name="action" value="deploy_lock"><button type="submit" class="secondary">Lock console</button></form></div><div class="deploy-meta"><div><small>Target branch</small><code><?= h($deployBranch) ?></code></div><div><small>Repository path</small><code><?= h($deployRepoPath) ?></code><small>Working tree</small><code><?= h($deployWorkTree) ?></code></div><div><small>GitHub repository</small><a href="<?= h($deployGithubUrl) ?>" target="_blank" rel="noopener">Open repository</a><small>Deploy webhook</small><code>DirectAdmin</code></div></div><form method="post"><input type="hidden" name="tab" value="deploy"><input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>"><div class="deploy-actions"><button type="submit" name="action" value="deploy_status" class="secondary">Check Status</button><button type="submit" name="action" value="deploy_pull">Deploy from GitHub</button><button type="submit" name="action" value="deploy_force_pull" class="warning" onclick="return confirm('Request a DirectAdmin deployment of the current branch? Continue?')">Force Deploy</button><button type="submit" name="action" value="deploy_undo" class="danger" onclick="return confirm('Undo Local is not available in shell-free mode. Continue?')">Undo Local</button></div><div class="deploy-commit-info"><small>Commit title <span class="deploy-tooltip" tabindex="0" aria-label="What are these fields?">?<span class="deploy-tooltip-box">These two lines show the latest GitHub commit message (title = first line, extended description = the rest). Read-only information for you. Typing here does not create a commit and does not change GitHub. In shell-free mode Push is disabled, so nothing is sent. Real commits are made from the development computer with git commit, pushed to GitHub, then applied here with Deploy from GitHub.</span></span></small><p><?= $deployLastTitle !== '' ? h($deployLastTitle) : '<span class="deploy-commit-empty">No commit title available.</span>' ?></p><small>Extended description</small><p><?= $deployLastBody !== '' ? h($deployLastBody) : '<span class="deploy-commit-empty">No extended description.</span>' ?></p></div><div class="deploy-actions"><button type="submit" name="action" value="deploy_push" onclick="return confirm('Push all local changes to origin/<?= h($deployBranch) ?>?')">Push to GitHub (server disabled)</button></div></form></section>
<section class="deploy-panel"><div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap"><div><h2>Git Deployment</h2></div><form method="post"><input type="hidden" name="tab" value="deploy"><input type="hidden" name="action" value="deploy_lock"><button type="submit" class="secondary">Lock console</button></form></div><div class="deploy-meta"><div><small>Target branch</small><code><?= h($deployBranch) ?></code></div><div><small>Repository path</small><code><?= h($deployRepoPath) ?></code><small>Working tree</small><code><?= h($deployWorkTree) ?></code></div><div><small>GitHub repository</small><a href="<?= h($deployGithubUrl) ?>" target="_blank" rel="noopener">Open repository</a><small>Deploy webhook</small><code>DirectAdmin</code></div></div><form method="post"><input type="hidden" name="tab" value="deploy"><input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>"><div class="deploy-actions"><button type="submit" name="action" value="deploy_status" class="secondary">Check Status</button><button type="submit" name="action" value="deploy_pull">Deploy from GitHub</button><button type="submit" name="action" value="deploy_force_pull" class="warning" onclick="return confirm('Request a DirectAdmin deployment of the current branch? Continue?')">Force Deploy</button><button type="submit" name="action" value="deploy_undo" class="danger" onclick="return confirm('Undo Local is not available in shell-free mode. Continue?')">Undo Local</button></div><div class="deploy-commit-info"><small>Latest deploy status</small><?php if ($deployLastCommit !== []): ?><p><strong>Latest commit on GitHub:</strong> <code><?= h($deployLastCommit['short']) ?></code> — <?= h($deployLastCommit['title']) ?><?php if (!empty($deployLastCommit['timestamp'])): ?><br>Committed <?= h(deploy_format_pkt((int)$deployLastCommit['timestamp'])) ?> (<?= h(deploy_age_text((int)$deployLastCommit['timestamp'], $deployNow)) ?>)<?php endif; ?></p><?php endif; ?><?php if (!empty($deployLastRecord['deployed_at'])): ?><p><strong>Last applied to this live site:</strong> <code><?= h((string)($deployLastRecord['short'] ?? '')) ?></code> — <?= h((string)($deployLastRecord['title'] ?? '')) ?><br>Applied <?= h(deploy_format_pkt((int)$deployLastRecord['deployed_at'])) ?> (<?= h(deploy_age_text((int)$deployLastRecord['deployed_at'], $deployNow)) ?>)</p><?php elseif ($deployLastCommit !== []): ?><p><strong>Last applied to this live site:</strong> <span class="deploy-commit-empty">No deploy record yet. Click Deploy from GitHub.</span></p><?php endif; ?><small>Commit title <span class="deploy-tooltip" tabindex="0" aria-label="What are these fields?">?<span class="deploy-tooltip-box">These two lines show the latest GitHub commit message (title = first line, extended description = the rest). Read-only information for you. Typing here does not create a commit and does not change GitHub. In shell-free mode Push is disabled, so nothing is sent. Real commits are made from the development computer with git commit, pushed to GitHub, then applied here with Deploy from GitHub.</span></span></small><p><?= $deployLastTitle !== '' ? h($deployLastTitle) : '<span class="deploy-commit-empty">No commit title available.</span>' ?></p><small>Extended description</small><p><?= $deployLastBody !== '' ? h($deployLastBody) : '<span class="deploy-commit-empty">No extended description.</span>' ?></p><div class="deploy-actions"><button type="submit" name="action" value="deploy_push" onclick="return confirm('Push all local changes to origin/<?= h($deployBranch) ?>?')">Push to GitHub (server disabled)</button></div></div></form></section>
<?php endif; ?>
<section class="deploy-panel"><h2>Terminal History</h2><p class="deploy-muted">Git output is escaped before display and common keywords are highlighted.</p><div class="deploy-terminal"><?= $deployTerminalOutput !== '' ? admin_terminal_html($deployTerminalOutput) : 'No Git command output yet.' ?></div></section>
</section>
<?php endif; ?>
<?php if ($activeTab === 'messages'): ?><section class="list">
<?php if (!$rows): ?><p class="empty">No enquiries yet.</p><?php endif; ?>
<?php foreach ($rows as $row): ?><article class="item"><h2><?= h((string)$row['name']) ?></h2><div class="meta"><span><strong>Email:</strong> <?= h((string)$row['email']) ?></span><span><strong>Phone:</strong> <?= h((string)$row['phone_whatsapp']) ?></span><span><strong>Project:</strong> <?= h((string)$row['project_type']) ?></span><span><strong>City:</strong> <?= h((string)$row['city']) ?></span><span><strong>Submitted:</strong> <?= h((string)$row['created_at']) ?></span></div><div class="meta"><span><strong>Budget:</strong> <?= h((string)($row['budget_range'] ?: 'Not provided')) ?></span><span><strong>Preferred call:</strong> <?= h(trim((string)($row['preferred_call_date'] ?: 'Not provided') . ' ' . (string)($row['preferred_call_time'] ?: ''))) ?></span></div><p class="message"><?= h((string)$row['message']) ?></p><form method="post"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><div class="grid"><label class="field">Status<select name="status"><?php foreach (['New','Contacted','Closed'] as $status): ?><option <?= $row['status'] === $status ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select></label><label class="field">Your notes<textarea name="admin_notes" placeholder="Internal note about this customer"><?= h((string)($row['admin_notes'] ?? '')) ?></textarea></label></div><div class="actions"><button type="submit">Save update</button><a class="whatsapp" href="<?= h(whatsapp_url((string)$row['phone_whatsapp'], (string)$row['name'])) ?>" target="_blank" rel="noopener">Open WhatsApp</a></div></form></article><?php endforeach; ?></section><?php endif; ?></main><script type="module" src="/admin/client-tag-picker.js"></script><script type="module" src="/admin/project-media-preview.js"></script></body></html>
