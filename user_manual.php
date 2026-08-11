<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Manual — Kokuri.</title>
    <script>
    (function(){try{var t=localStorage.getItem('kokurikulum-theme');if(t!=='light'&&t!=='dark'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');}})();
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <style>
        .manual-page {
            max-width: 920px;
            margin: 0 auto;
            padding: 2.5rem 1.5rem 4rem;
        }
        .manual-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .manual-brand {
            font-family: var(--font-display);
            font-size: 1.75rem;
            font-weight: 500;
            color: var(--text);
            text-decoration: none;
        }
        .manual-brand span { opacity: 0.4; }
        .manual-actions {
            display: flex;
            gap: 0.55rem;
            flex-wrap: wrap;
        }
        .manual-hero {
            border: 1px solid var(--border);
            background: var(--bg-elevated);
            padding: clamp(1.75rem, 4vw, 2.75rem);
            margin-bottom: 1.75rem;
            position: relative;
            overflow: hidden;
        }
        .manual-hero::after {
            content: "";
            position: absolute;
            left: 0; bottom: 0; width: 100%; height: 2px;
            background: var(--text);
        }
        .manual-hero h1 {
            font-family: var(--font-display);
            font-size: clamp(2.4rem, 5vw, 3.6rem);
            font-weight: 500;
            margin: 0 0 0.65rem;
            line-height: 1;
            letter-spacing: -0.03em;
        }
        .manual-hero p {
            margin: 0;
            color: var(--text-secondary);
            max-width: 48ch;
            line-height: 1.55;
        }
        .manual-toc {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.65rem;
            margin-bottom: 2rem;
        }
        .manual-toc a {
            border: 1px solid var(--border);
            background: var(--bg-elevated);
            color: var(--text);
            text-decoration: none;
            padding: 0.85rem 1rem;
            font-size: 0.86rem;
            font-weight: 600;
            transition: transform 0.2s ease, border-color 0.2s ease, background 0.2s ease;
        }
        .manual-toc a:hover {
            transform: translateY(-2px);
            border-color: var(--border-strong);
            background: var(--bg-muted);
        }
        .manual-section {
            border: 1px solid var(--border);
            background: var(--bg-elevated);
            padding: 1.5rem 1.4rem 1.6rem;
            margin-bottom: 1rem;
        }
        .manual-section h2 {
            font-family: var(--font-display);
            font-size: 1.85rem;
            font-weight: 500;
            margin: 0 0 0.85rem;
            letter-spacing: -0.02em;
        }
        .manual-section h3 {
            font-family: var(--font-body);
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--text-muted);
            margin: 1.25rem 0 0.55rem;
        }
        .manual-section p,
        .manual-section li {
            color: var(--text-secondary);
            line-height: 1.6;
            font-size: 0.95rem;
        }
        .manual-section ul {
            margin: 0.35rem 0 0;
            padding-left: 1.15rem;
        }
        .manual-section li + li { margin-top: 0.35rem; }
        .cred-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.65rem;
            margin-top: 0.85rem;
        }
        .cred-card {
            border: 1px solid var(--border);
            background: var(--bg-muted);
            padding: 0.95rem 1rem;
        }
        .cred-card strong {
            display: block;
            color: var(--text);
            font-size: 0.95rem;
            margin-bottom: 0.35rem;
        }
        .cred-card code {
            font-family: ui-monospace, Consolas, monospace;
            font-size: 0.82rem;
            color: var(--text);
        }
        .manual-note {
            margin-top: 1rem;
            padding: 0.85rem 1rem;
            border-left: 2px solid var(--text);
            background: var(--bg-muted);
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        @media print {
            .theme-toggle, .manual-actions { display: none !important; }
            .manual-page { padding: 0; max-width: none; }
            .manual-section, .manual-hero, .manual-toc a, .cred-card {
                break-inside: avoid;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <main class="manual-page">
        <div class="manual-topbar">
            <a class="manual-brand" href="index.php">Kokuri<span>.</span></a>
            <div class="manual-actions">
                <button type="button" class="theme-toggle theme-toggle--inline in-header" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode"></button>
                <a class="btn btn-secondary" href="index.php"><i class="fas fa-arrow-left"></i> Back to sign in</a>
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>

        <header class="manual-hero fade-in">
            <h1>User Manual</h1>
            <p>A short guide to signing in, working by role, creating reports, and approving aktiviti kokurikulum records.</p>
        </header>

        <nav class="manual-toc fade-in" aria-label="Manual sections">
            <a href="#getting-started">1. Getting started</a>
            <a href="#roles">2. Roles</a>
            <a href="#admin">3. Admin</a>
            <a href="#principal">4. Principal</a>
            <a href="#teacher">5. Teacher</a>
            <a href="#reports">6. Reports</a>
            <a href="#tips">7. Tips</a>
        </nav>

        <section id="getting-started" class="manual-section fade-in">
            <h2>1. Getting started</h2>
            <p>Open the sign-in page and enter your username and password. You can also use <strong>Quick fill by role</strong> to load demo accounts instantly.</p>
            <h3>Demo accounts</h3>
            <div class="cred-grid">
                <div class="cred-card">
                    <strong>Admin</strong>
                    <code>admin / admin123</code>
                </div>
                <div class="cred-card">
                    <strong>Principal</strong>
                    <code>principal / principal123</code>
                </div>
                <div class="cred-card">
                    <strong>Teacher</strong>
                    <code>teacher / teacher123</code>
                </div>
            </div>
            <div class="manual-note">
                Sessions expire after <strong>5 minutes</strong> of inactivity for security. Sign in again if you are redirected to the login page.
            </div>
        </section>

        <section id="roles" class="manual-section">
            <h2>2. Roles at a glance</h2>
            <ul>
                <li><strong>Admin</strong> — full management: users, classes, students, kokurikulum activities, create/view reports, approve or reject pending reports.</li>
                <li><strong>Principal</strong> — review and approve/reject pending reports, view all reports, manage users, update profile.</li>
                <li><strong>Teacher</strong> — create activity reports, view own reports, update profile.</li>
            </ul>
        </section>

        <section id="admin" class="manual-section">
            <h2>3. Admin guide</h2>
            <h3>Dashboard</h3>
            <p>See pending, approved, and rejected counts. Approve or reject pending reports directly from the table.</p>
            <h3>Management</h3>
            <ul>
                <li><strong>Manage Class</strong> — add and edit school classes.</li>
                <li><strong>Manage Students</strong> — maintain student records and class assignments.</li>
                <li><strong>Manage Kokurikulum</strong> — maintain co-curricular activities and teacher assignments.</li>
                <li><strong>Manage Users</strong> — create admin, principal, or teacher accounts.</li>
            </ul>
            <h3>Reports</h3>
            <ul>
                <li>Use <strong>Create Report</strong> for multi-step activity reporting.</li>
                <li>Use <strong>View Reports</strong> to browse and open full report details.</li>
            </ul>
        </section>

        <section id="principal" class="manual-section">
            <h2>4. Principal guide</h2>
            <ul>
                <li>Open the principal dashboard to process pending approvals.</li>
                <li>Click <strong>View</strong> to read a report before deciding.</li>
                <li>Click <strong>Approve</strong> to accept, or <strong>Reject</strong> and enter a clear reason.</li>
                <li>Use <strong>View Reports</strong> for the full history and <strong>Manage Users</strong> when needed.</li>
            </ul>
        </section>

        <section id="teacher" class="manual-section">
            <h2>5. Teacher guide</h2>
            <ul>
                <li>From the teacher dashboard, open <strong>Create Activity Report</strong>.</li>
                <li>Complete each step: event details, demographics/students, objectives, and activities.</li>
                <li>Submit the report — status starts as <strong>pending</strong> until admin/principal review.</li>
                <li>Track your submissions under <strong>My Reports</strong>.</li>
            </ul>
        </section>

        <section id="reports" class="manual-section">
            <h2>6. Working with reports</h2>
            <h3>Status meanings</h3>
            <ul>
                <li><strong>Pending</strong> — waiting for approval.</li>
                <li><strong>Approved</strong> — accepted by admin or principal.</li>
                <li><strong>Rejected</strong> — returned with a rejection reason; revise and resubmit if required by school process.</li>
            </ul>
            <h3>Good reporting habits</h3>
            <ul>
                <li>Use a clear activity title and correct event dates.</li>
                <li>Fill participant demographics carefully.</li>
                <li>Write objectives and outcomes in plain language.</li>
                <li>Double-check location, level, and organizing body before submit.</li>
            </ul>
        </section>

        <section id="tips" class="manual-section">
            <h2>7. Tips &amp; appearance</h2>
            <ul>
                <li>Use the <strong>sun/moon</strong> button to switch light and dark mode. Your choice is remembered.</li>
                <li>On smaller screens, open the sidebar with the menu button if available.</li>
                <li>Forgot a password? Contact your system administrator — self-reset is not available.</li>
                <li>Need this guide later? Bookmark <code>user_manual.php</code> or print this page.</li>
            </ul>
            <div class="manual-note">
                Brand: <strong>Kokuri.</strong> Product: Aktiviti Kokurikulum management portal for school co-curricular reporting.
            </div>
        </section>
    </main>

    <script src="assets/js/theme.js"></script>
</body>
</html>
