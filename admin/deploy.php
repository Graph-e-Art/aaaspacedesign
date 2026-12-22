<?php
declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']),
    'samesite' => 'Lax',
]);
session_start();
require_once __DIR__ . '/../config/load-env.php';

if (empty($_SESSION['admin_authenticated'])) {
    header('Location: /admin/');
    exit;
}

$env = app_env();
$deployPassword = (string) env_value($env, 'DEPLOY_PASSWORD', '');
$targetBranch = (string) env_value($env, 'DEPLOY_BRANCH', 'main-g247');
$repoPath = rtrim((string) env_value($env, 'DEPLOY_REPO_PATH', dirname(__DIR__)), '/');
$githubUrl = (string) env_value($env, 'DEPLOY_GITHUB_URL', 'https://github.com/Graph-e-Art/aaaspacedesign');
$csrfToken = (string) ($_SESSION['deploy_csrf_token'] ??= bin2hex(random_bytes(32)));
$deployAuthenticated = !empty($_SESSION['deploy_authenticated']);
$message = '';
$messageType = 'info';
$terminalOutput = '';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function run_git(string $repoPath, array $arguments): string
{
    $command = 'git -C ' . escapeshellarg($repoPath);
    foreach ($arguments as $argument) {
        $command .= ' ' . escapeshellarg($argument);
    }
    return (string) shell_exec($command . ' 2>&1');
}

function terminal_html(string $output): string
{
    $safe = h($output);
    $safe = preg_replace('/\b(error|fatal|failed|failure|abort(?:ing)?)\b/i', '<span class="terminal-error">$1</span>', $safe) ?? $safe;
    $safe = preg_replace('/\b(success|successful|completed|up-to-date)\b/i', '<span class="terminal-success">$1</span>', $safe) ?? $safe;
    $safe = preg_replace('/(Already up to date|Everything up-to-date)/i', '<span class="terminal-info">$1</span>', $safe) ?? $safe;
    return nl2br($safe, false);
}

function is_valid_csrf(string $token): bool
{
    return isset($_SESSION['deploy_csrf_token']) && hash_equals((string) $_SESSION['deploy_csrf_token'], $token);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'unlock') {
        $password = (string) ($_POST['password'] ?? '');
        if ($deployPassword !== '' && hash_equals($deployPassword, $password)) {
            $_SESSION['deploy_authenticated'] = true;
            $deployAuthenticated = true;
            $message = 'Deployment controls unlocked for this session.';
            $messageType = 'success';
        } else {
            $message = 'Invalid deployment password.';
            $messageType = 'error';
        }
    } elseif ($action === 'lock') {
        unset($_SESSION['deploy_authenticated']);
        $deployAuthenticated = false;
        $message = 'Deployment controls locked.';
        $messageType = 'success';
    } elseif ($deployAuthenticated && is_valid_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        if (!is_dir($repoPath) || !is_dir($repoPath . '/.git')) {
            $message = 'Repository path is not a Git checkout. Set DEPLOY_REPO_PATH in /home/aaspaced/cred/.env.';
            $messageType = 'error';
        } elseif ($deployPassword === '') {
            $message = 'DEPLOY_PASSWORD is missing from the private .env file.';
            $messageType = 'error';
        } else {
            $title = trim((string) ($_POST['commit_title'] ?? ''));
            $body = trim((string) ($_POST['commit_body'] ?? ''));
            $actionOutput = '';

            switch ($action) {
                case 'status':
                    $actionOutput = run_git($repoPath, ['status', '--short', '--branch']);
                    break;
                case 'pull':
                    $actionOutput = run_git($repoPath, ['fetch', 'origin', $targetBranch]);
                    $actionOutput .= run_git($repoPath, ['checkout', $targetBranch]);
                    $actionOutput .= run_git($repoPath, ['pull', '--ff-only', 'origin', $targetBranch]);
                    break;
                case 'force_pull':
                    $actionOutput = run_git($repoPath, ['fetch', 'origin', $targetBranch]);
                    $actionOutput .= run_git($repoPath, ['checkout', $targetBranch]);
                    $actionOutput .= run_git($repoPath, ['reset', '--hard', 'origin/' . $targetBranch]);
                    $actionOutput .= run_git($repoPath, ['clean', '-fd']);
                    break;
                case 'undo':
                    $actionOutput = run_git($repoPath, ['reset', '--hard', 'HEAD']);
                    break;
                case 'push':
                    if ($title === '') {
                        $message = 'Commit title is required before pushing.';
                        $messageType = 'error';
                        break;
                    }
                    $actionOutput = run_git($repoPath, ['add', '-A']);
                    $actionOutput .= run_git($repoPath, ['commit', '-m', $title, '-m', $body]);
                    $actionOutput .= run_git($repoPath, ['push', 'origin', $targetBranch]);
                    break;
                default:
                    $message = 'Unknown deployment action.';
                    $messageType = 'error';
            }

            if ($actionOutput !== '') {
                $terminalOutput = $actionOutput;
                if ($message === '') {
                    $message = 'Git command completed. Review Terminal History for the result.';
                    $messageType = 'success';
                }
            }
        }
    } else {
        $message = 'Your deployment session has expired. Unlock the controls again.';
        $messageType = 'error';
    }
}

$lastTitle = '';
$lastBody = '';
if ($deployAuthenticated && is_dir($repoPath . '/.git')) {
    $lastCommit = run_git($repoPath, ['log', '-1', '--pretty=%s%n%n%b']);
    $parts = preg_split("/\R\R/", trim($lastCommit), 2);
    $lastTitle = trim((string) ($parts[0] ?? ''));
    $lastBody = trim((string) ($parts[1] ?? ''));
    if ($terminalOutput === '' && $lastCommit !== '') {
        $terminalOutput = "Current branch and last commit:\n" . run_git($repoPath, ['status', '--short', '--branch']) . "\n" . $lastCommit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Deploy | AA Space Design</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@500;600&display=swap" rel="stylesheet">
<style>
:root{color-scheme:dark;--bg:#08111f;--panel:rgba(15,29,50,.78);--line:rgba(148,163,184,.22);--text:#e5eefb;--muted:#9fb0c8;--accent:#60a5fa;--green:#6ee7b7;--red:#fca5a5;--blue:#93c5fd}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(circle at 10% 0,#173b66 0,transparent 36%),linear-gradient(135deg,#07101d,#0b1628 55%,#101c31);color:var(--text);font:14px Inter,Arial,sans-serif}.wrap{width:min(1050px,calc(100% - 30px));margin:0 auto;padding:34px 0 60px}.top{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:24px}.eyebrow{margin:0 0 8px;color:#93c5fd;text-transform:uppercase;letter-spacing:.16em;font-size:11px}.top h1{margin:0;font:600 clamp(25px,4vw,39px) Orbitron,Inter,sans-serif}.top p{color:var(--muted);margin:10px 0 0}.top a{color:#bfdbfe;text-decoration:none;font-weight:600}.panel{background:var(--panel);border:1px solid var(--line);border-radius:18px;box-shadow:0 22px 80px rgba(0,0,0,.25);backdrop-filter:blur(18px);padding:24px;margin-bottom:18px}.panel h2{margin:0 0 8px;font-size:18px}.muted{color:var(--muted);line-height:1.6}.notice{padding:12px 14px;border-radius:10px;margin:0 0 16px;border:1px solid var(--line)}.notice.success{color:var(--green);border-color:#1f8063;background:#0b2a25}.notice.error{color:var(--red);border-color:#8b3030;background:#32151a}.field{display:grid;gap:7px;margin:14px 0;color:#cbd8ea;font-weight:600}.field input,.field textarea{width:100%;border:1px solid var(--line);border-radius:10px;background:#071525;color:var(--text);padding:12px;font:inherit}.field textarea{min-height:105px;resize:vertical}.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}.button{border:1px solid transparent;border-radius:10px;padding:11px 15px;background:#2563eb;color:#fff;font:600 13px Inter;cursor:pointer}.button:hover{filter:brightness(1.12)}.button.secondary{background:#18304f;border-color:#31537c}.button.danger{background:#7f1d1d}.button.warning{background:#9a3412}.button.muted-button{background:#26364d}.meta-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:18px 0}.meta{padding:12px;border:1px solid var(--line);border-radius:10px;background:#09182a}.meta small{display:block;color:var(--muted);margin-bottom:5px}.meta code{color:#bfdbfe;word-break:break-all}.terminal{min-height:180px;max-height:430px;overflow:auto;padding:16px;border-radius:12px;background:#020712;border:1px solid #23344d;color:#c9d7e9;font:12px/1.65 ui-monospace,SFMono-Regular,Menlo,monospace;white-space:normal}.terminal-error{color:var(--red);font-weight:700}.terminal-success{color:var(--green);font-weight:700}.terminal-info{color:var(--blue);font-weight:700}.unlock{max-width:510px;margin:20px auto}.back{display:inline-block;margin-bottom:18px;color:#bfdbfe;text-decoration:none}.help{font-size:12px;color:var(--muted);line-height:1.6}@media(max-width:700px){.top{flex-direction:column}.meta-grid{grid-template-columns:1fr}.actions{flex-direction:column}.button{width:100%}}
</style>
</head>
<body><main class="wrap">
<header class="top"><div><p class="eyebrow">AA Associate · AA Space Design</p><h1>Git Deployment Console</h1><p>Protected deployment controls for branch <strong><?= h($targetBranch) ?></strong>.</p></div><div><a href="/admin/">← Admin dashboard</a></div></header>
<?php if ($message !== ''): ?><p class="notice <?= h($messageType) ?>"><?= h($message) ?></p><?php endif; ?>
<?php if (!$deployAuthenticated): ?>
<section class="panel unlock"><h2>Unlock deployment controls</h2><p class="muted">Your admin login is valid. Enter the separate deployment password from the private environment file to access Git operations.</p><?php if ($deployPassword === ''): ?><p class="notice error">DEPLOY_PASSWORD is not configured in /home/aaspaced/cred/.env.</p><?php endif; ?><form method="post"><input type="hidden" name="action" value="unlock"><label class="field">Deployment password<input type="password" name="password" autocomplete="current-password" required></label><button class="button" type="submit">Unlock console</button></form></section>
<?php else: ?>
<section class="panel"><div style="display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap"><div><h2>Repository controls</h2><p class="muted">Review the command output after every action. Force Pull and Undo Local permanently discard local changes.</p></div><form method="post"><input type="hidden" name="action" value="lock"><button class="button muted-button" type="submit">Lock console</button></form></div><div class="meta-grid"><div class="meta"><small>Target branch</small><code><?= h($targetBranch) ?></code></div><div class="meta"><small>Repository path</small><code><?= h($repoPath) ?></code></div><div class="meta"><small>GitHub repository</small><a href="<?= h($githubUrl) ?>" target="_blank" rel="noopener noreferrer">Open repository</a></div></div><form method="post"><input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>"><div class="actions"><button class="button secondary" name="action" value="status" type="submit">Check Status</button><button class="button" name="action" value="pull" type="submit">Standard Pull</button><button class="button warning" name="action" value="force_pull" type="submit" onclick="return confirm('Force Pull will discard local changes and untracked files. Continue?')">Force Pull</button><button class="button danger" name="action" value="undo" type="submit" onclick="return confirm('Undo Local will reset this checkout to HEAD and discard local changes. Continue?')">Undo Local</button></div><label class="field">Commit title<input name="commit_title" value="<?= h($lastTitle) ?>" maxlength="180" required></label><label class="field">Extended description<textarea name="commit_body" maxlength="5000"><?= h($lastBody) ?></textarea></label><div class="actions"><button class="button" name="action" value="push" type="submit" onclick="return confirm('Push all local changes to origin/<?= h($targetBranch) ?>?')">Push to GitHub</button></div></form></section>
<?php endif; ?>
<section class="panel"><h2>Terminal History</h2><p class="muted">Output is escaped before display. Git keywords are highlighted for quick review.</p><div class="terminal"><?= $terminalOutput !== '' ? terminal_html($terminalOutput) : 'No Git command output yet.' ?></div></section>
<p class="help">Keep DEPLOY_PASSWORD and DEPLOY_REPO_PATH in <code>/home/aaspaced/cred/.env</code>. Never commit the private environment file to GitHub.</p>
</main></body></html>
