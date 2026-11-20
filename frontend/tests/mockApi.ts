import type { Page } from '@playwright/test';

/**
 * Mock API interceptors — intercepts all /api/* routes so tests run
 * without a live backend. Each route handler returns a realistic response.
 */
export async function setupMockApi(page: Page) {
  // ── Login ────────────────────────────────────────────────────────────────
  await page.route('**/api/login', async (route) => {
    const body = JSON.parse(route.request().postData() || '{}');
    const { email, password } = body;

    const users: Record<string, { role: string; name: string; permissions: string[] }> = {
      'director@studycenter.com': {
        role: 'director',
        name: 'Directeur Ahmed',
        permissions: ['dashboard', 'students', 'attendance', 'daycare', 'teachers', 'schedule', 'payments', 'reports', 'schoolcalendar'],
      },
      'secretary@studycenter.com': {
        role: 'secretary',
        name: 'Secrétaire Fatma',
        permissions: ['dashboard', 'students', 'attendance', 'daycare', 'teachers', 'schedule', 'payments', 'schoolcalendar'],
      },
      'teacher@studycenter.com': {
        role: 'teacher',
        name: 'Professeur Mohamed',
        permissions: ['dashboard'],
      },
    };

    const passwordMap: Record<string, string> = {
      'director@studycenter.com': 'director123',
      'secretary@studycenter.com': 'secretary123',
      'teacher@studycenter.com': 'teacher123',
    };

    const user = users[email];
    if (user && passwordMap[email] === password) {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          token: 'mock-token-' + user.role,
          login_time: new Date().toISOString(),
          user: { ...user, email, id: 1 },
        }),
      });
    } else {
      await route.fulfill({
        status: 401,
        contentType: 'application/json',
        body: JSON.stringify({ message: 'Adresse email ou mot de passe incorrect.' }),
      });
    }
  });

  // ── Logout ───────────────────────────────────────────────────────────────
  await page.route('**/api/logout', async (route) => {
    await route.fulfill({ status: 200, contentType: 'application/json', body: '{}' });
  });

  // ── Stats ────────────────────────────────────────────────────────────────
  await page.route('**/api/stats', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        total_students: 42,
        active_students: 38,
        students_count: 42,
        total_teachers: 8,
        total_revenue: 15400,
        weekly_lessons: 24,
        daycare_count: 12,
        unpaid_count: 5,
        totalStudents: 42,
        activeStudents: 38,
        totalTeachers: 8,
        totalRevenue: 15400,
        weeklyLessons: 24,
      }),
    });
  });

  // ── Students ─────────────────────────────────────────────────────────────
  await page.route('**/api/students', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          { id: 1, name: 'Ahmed Ben Ali', level: '3ème', active: true },
          { id: 2, name: 'Sara Trabelsi', level: '5ème', active: true },
        ],
      }),
    });
  });

  // ── Teachers ─────────────────────────────────────────────────────────────
  await page.route('**/api/teachers', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          { id: 1, name: 'Professeur Mohamed', subject: 'Mathématiques', active: true },
        ],
      }),
    });
  });

  // ── Payments ─────────────────────────────────────────────────────────────
  await page.route('**/api/payments**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [] }),
    });
  });

  // ── Payment dues ─────────────────────────────────────────────────────────
  await page.route('**/api/payment-dues**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ students: [], daycare: [] }),
    });
  });

  // ── Daycare ───────────────────────────────────────────────────────────────
  await page.route('**/api/daycare**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [] }),
    });
  });

  // ── Groups / Attendance ───────────────────────────────────────────────────
  await page.route('**/api/groups**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [] }),
    });
  });

  await page.route('**/api/attendances**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [] }),
    });
  });

  // ── Accounting ────────────────────────────────────────────────────────────
  await page.route('**/api/accounting**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [] }),
    });
  });

  await page.route('**/api/expenses**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [],
        kpis: { totalRevenue: 15400, totalExpenses: 3200, totalTeacherPayouts: 6000, totalUnpaid: 1800 },
      }),
    });
  });

  // ── Guide ─────────────────────────────────────────────────────────────────
  await page.route('**/api/guide**', async (route) => {
    await route.fulfill({ status: 200, contentType: 'application/json', body: '{}' });
  });

  // ── Health / misc ─────────────────────────────────────────────────────────
  await page.route('**/api/health**', async (route) => {
    await route.fulfill({ status: 200, contentType: 'application/json', body: '{"status":"ok"}' });
  });

  // Catch-all for any other API route
  await page.route('**/api/**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [] }),
    });
  });
}
