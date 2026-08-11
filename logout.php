<?php
session_start();
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    session_destroy();
    header("Location: index.php?logout=success");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Out — Aktiviti Kokurikulum</title>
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

            <h1 class="auth-heading">Leaving so soon?</h1>
            <p class="auth-sub">Confirm sign out to end your session securely.</p>

            <div class="logout-actions">
                <a class="auth-btn" href="logout.php?confirm=yes">Yes, sign me out</a>
                <a class="auth-btn auth-btn-outline" href="javascript:history.back()">Cancel &amp; go back</a>
            </div>
        </section>

        <aside class="auth-visual" aria-hidden="true">
            <div class="auth-visual-bg"></div>
            <div class="auth-visual-grain"></div>
            <div class="auth-orb"></div>
            <div class="auth-distort"></div>
            <div class="auth-visual-copy">
                <div class="auth-visual-top">
                    <div>
                        <div class="auth-eyebrow">Session</div>
                        <h2 class="auth-visual-title">Until next time</h2>
                    </div>
                    <p class="auth-visual-meta">Logout.</p>
                </div>
                <div class="auth-visual-bottom">
                    <p class="auth-visual-note">Your work stays. Your session ends cleanly.</p>
                    <div class="auth-eyebrow">Secure exit</div>
                </div>
            </div>
        </aside>
    </div>

    <script src="assets/js/theme.js"></script>
</body>
</html>
