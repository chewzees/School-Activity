<?php
// Ensure demo accounts exist so role autofill always works (insert only if missing)
require_once __DIR__ . '/db_connect.php';
$demo_accounts = [
    ['admin', 'admin123', 'admin', 'Administrator'],
    ['principal', 'principal123', 'principal', 'Principal'],
    ['teacher', 'teacher123', 'teacher', 'Teacher Demo'],
];
foreach ($demo_accounts as $account) {
    [$username, $password, $role, $full_name] = $account;
    $check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $check->bind_param("s", $username);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;
    $check->close();
    if (!$exists) {
        $ins = $conn->prepare("INSERT INTO users (username, password, role, full_name, status) VALUES (?, ?, ?, ?, 'active')");
        $ins->bind_param("ssss", $username, $password, $role, $full_name);
        $ins->execute();
        $ins->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Aktiviti Kokurikulum</title>
    <script>
    (function(){try{var t=localStorage.getItem('kokurikulum-theme');if(t!=='light'&&t!=='dark'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');}})();
    </script>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <section class="auth-form-panel">
            <div class="auth-brand">
                <div class="auth-mark" aria-hidden="true"></div>
                <div class="auth-brand-name">Kokuri<span>.</span></div>
                <button type="button" class="theme-toggle theme-toggle--inline" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode"></button>
            </div>

            <h1 class="auth-heading">Welcome back</h1>
            <p class="auth-sub">The faster you sign in, the faster you manage aktiviti kokurikulum.</p>

            <?php if (isset($_GET['timeout'])): ?>
            <div class="auth-alert">
                You have been logged out due to 5 minutes of inactivity. Please sign in again.
            </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
            <div class="auth-alert">
                Invalid username or password. Please try again.
            </div>
            <?php endif; ?>
            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
            <div class="auth-alert success">
                You have signed out successfully.
            </div>
            <?php endif; ?>

            <div class="role-autofill" aria-label="Quick fill demo accounts">
                <span class="role-autofill-label">Quick fill by role</span>
                <div class="role-autofill-grid">
                    <button type="button" class="role-chip" data-username="admin" data-password="admin123">
                        Admin
                        <small>admin / admin123</small>
                    </button>
                    <button type="button" class="role-chip" data-username="principal" data-password="principal123">
                        Principal
                        <small>principal / principal123</small>
                    </button>
                    <button type="button" class="role-chip" data-username="teacher" data-password="teacher123">
                        Teacher
                        <small>teacher / teacher123</small>
                    </button>
                </div>
            </div>

            <form class="auth-form" action="login_process.php" method="POST" id="loginForm">
                <div class="auth-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter your username" autocomplete="username">
                </div>
                <div class="auth-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                </div>
                <div class="auth-row">
                    <label class="auth-check">
                        <input type="checkbox" name="remember" value="1">
                        Remember me
                    </label>
                    <a class="auth-link" href="user_manual.php">Need help?</a>
                </div>
                <button type="submit" class="auth-btn">Sign In</button>
            </form>

            <p class="auth-footer">
                First time here? Ask your administrator for an account.
            </p>
            <a class="auth-manual-link" href="user_manual.php">
                <i class="fas fa-book-open" aria-hidden="true"></i>
                Open user manual
            </a>
        </section>

        <aside class="auth-visual" aria-hidden="true">
            <div class="auth-visual-bg"></div>
            <div class="auth-visual-grain"></div>
            <div class="auth-orb"></div>
            <div class="auth-distort"></div>
            <div class="auth-visual-copy">
                <div class="auth-visual-top">
                    <div>
                        <div class="auth-eyebrow">System</div>
                        <h2 class="auth-visual-title">Aktiviti Kokurikulum</h2>
                    </div>
                    <p class="auth-visual-meta">School.</p>
                </div>
                <div class="auth-visual-bottom">
                    <p class="auth-visual-note">Reports, approvals, and co-curricular records — composed for clarity.</p>
                    <div class="auth-eyebrow">Est. portal</div>
                </div>
            </div>
        </aside>
    </div>

    <script src="assets/js/theme.js"></script>
    <script>
    (function () {
        var userInput = document.getElementById('username');
        var passInput = document.getElementById('password');
        var chips = document.querySelectorAll('.role-chip');

        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                chips.forEach(function (c) { c.classList.remove('is-active'); });
                chip.classList.add('is-active');
                userInput.value = chip.getAttribute('data-username') || '';
                passInput.value = chip.getAttribute('data-password') || '';
                passInput.focus();
            });
        });
    })();
    </script>
</body>
</html>
