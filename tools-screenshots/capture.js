const puppeteer = require('puppeteer-core');
const path = require('path');
const fs = require('fs');

const BASE = 'http://localhost/Kokurikulum';
const OUT = path.join(__dirname, '..', 'docs', 'screenshots');
const CHROME = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const pages = {
  public: [
    { file: '01-login.png', url: '/index.php', title: 'Sign In' },
    { file: '02-user-manual.png', url: '/user_manual.php', title: 'User Manual' },
  ],
  admin: [
    { file: '03-admin-dashboard.png', url: '/dashboard_admin.php', title: 'Admin Dashboard' },
    { file: '04-admin-create-report.png', url: '/create_report.php', title: 'Create Report' },
    { file: '05-admin-reports-list.png', url: '/reports_list.php', title: 'View Reports' },
    { file: '06-admin-manage-class.png', url: '/manage_class.php', title: 'Manage Class' },
    { file: '07-admin-manage-students.png', url: '/manage_student.php', title: 'Manage Students' },
    { file: '08-admin-manage-kokurikulum.png', url: '/manage_kokurikulum.php', title: 'Manage Kokurikulum' },
    { file: '09-admin-manage-users.png', url: '/manage_users.php', title: 'Manage Users' },
    { file: '10-admin-profile.png', url: '/admin_profile.php', title: 'Admin Profile' },
  ],
  principal: [
    { file: '11-principal-dashboard.png', url: '/dashboard_principal.php', title: 'Principal Dashboard' },
    { file: '12-principal-view.png', url: '/principal_view.php', title: 'Principal View Reports' },
    { file: '13-principal-management.png', url: '/principal_management.php', title: 'Principal Management' },
    { file: '14-principal-profile.png', url: '/principal_profile.php', title: 'Principal Profile' },
  ],
  teacher: [
    { file: '15-teacher-dashboard.png', url: '/dashboard_user.php', title: 'Teacher Dashboard' },
    { file: '16-teacher-create-report.png', url: '/create_report_teacher.php', title: 'Create Report (Teacher)' },
    { file: '17-teacher-reports-list.png', url: '/reports_list.php', title: 'Teacher Reports List' },
    { file: '18-teacher-profile.png', url: '/profile.php', title: 'Teacher Profile' },
  ],
};

async function login(page, username, password) {
  await page.goto(`${BASE}/logout.php`, { waitUntil: 'networkidle2', timeout: 30000 }).catch(() => {});
  await page.goto(`${BASE}/index.php`, { waitUntil: 'networkidle2', timeout: 60000 });
  await page.waitForSelector('input[name="username"], #username, input[type="text"]', { timeout: 15000 });
  const userSel = await page.$('input[name="username"]') ? 'input[name="username"]' : 'input[type="text"]';
  const passSel = await page.$('input[name="password"]') ? 'input[name="password"]' : 'input[type="password"]';
  await page.click(userSel, { clickCount: 3 });
  await page.type(userSel, username, { delay: 20 });
  await page.click(passSel, { clickCount: 3 });
  await page.type(passSel, password, { delay: 20 });
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }),
    page.click('button[type="submit"], input[type="submit"], .auth-submit, form button'),
  ]);
}

async function shot(page, item) {
  const outPath = path.join(OUT, item.file);
  await page.goto(`${BASE}${item.url}`, { waitUntil: 'networkidle2', timeout: 60000 });
  await new Promise((r) => setTimeout(r, 800));
  await page.screenshot({ path: outPath, fullPage: true });
  console.log('OK', item.file, '-', item.title);
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: true,
    defaultViewport: { width: 1440, height: 900 },
    args: ['--no-sandbox', '--disable-dev-shm-usage'],
  });
  const page = await browser.newPage();

  for (const item of pages.public) {
    await shot(page, item);
  }

  await login(page, 'admin', 'admin123');
  for (const item of pages.admin) {
    await shot(page, item);
  }

  await login(page, 'principal', 'principal123');
  for (const item of pages.principal) {
    await shot(page, item);
  }

  await login(page, 'teacher', 'teacher123');
  for (const item of pages.teacher) {
    await shot(page, item);
  }

  await browser.close();
  console.log('Done. Screenshots in', OUT);
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
