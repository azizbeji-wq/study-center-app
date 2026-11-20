import type { Page } from '@playwright/test';

/**
 * Mock API interceptors — uses a single regex router (/\/api\//) to deterministically
 * intercept all API calls without LIFO precedence bugs.
 */
export async function setupMockApi(page: Page) {
  await page.route(/\/api\//, async (route) => {
    const req = route.request();
    const url = new URL(req.url());
    const path = url.pathname;
    const method = req.method();

    // ── 1. Auth : /api/login ────────────────────────────────────────────────
    if (path.endsWith('/login') && method === 'POST') {
      let body: any = {};
      try {
        const raw = req.postData();
        if (raw) body = JSON.parse(raw);
      } catch (err) {
        console.error('Failed to parse login body:', err);
      }
      const email = (body.email || '').trim();
      const password = body.password || '';

      const users: Record<string, { role: 'director' | 'secretary' | 'teacher'; name: string; permissions: string[] }> = {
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
        return route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            token: 'mock-token-' + user.role,
            login_time: new Date().toISOString(),
            user: { ...user, email, id: 1 },
          }),
        });
      }

      return route.fulfill({
        status: 401,
        contentType: 'application/json',
        body: JSON.stringify({ message: 'Adresse email ou mot de passe incorrect.' }),
      });
    }

    // ── 2. Auth : /api/logout ───────────────────────────────────────────────
    if (path.endsWith('/logout')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ message: 'Déconnecté avec succès' }),
      });
    }

    // ── 3. Dashboard stats : /api/stats ─────────────────────────────────────
    if (path.endsWith('/stats')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          stats: {
            totalStudents: 42,
            activeStudents: 38,
            totalTeachers: 8,
            totalRevenue: 15400,
            weeklyLessons: 24,
            unpaidDues: 1800,
            daycareStudents: 12,
          },
          topTeachers: [
            { id: 1, name: 'Professeur Mohamed', subject: 'Mathématiques', studentsCount: 25 },
          ],
          recentActivity: [],
        }),
      });
    }

    // ── 4. Soldes & impayés : /api/payment-dues ─────────────────────────────
    if (path.includes('/payment-dues')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          thresholds: { studentPendingFrom: 4, studentOverdueAfter: 7, daycarePendingFrom: 1, daycareOverdueAfter: 2 },
          pricing: { sessionsPerMonth: 4, defaultSessionPrice: 15, defaultDaycareMonthlyFee: 0 },
          totals: { pendingCount: 3, overdueCount: 2, pending: 500, overdue: 1300 },
          students: [
            { id: 1, name: 'Ahmed Ben Ali', due_amount: 120, status: 'pending' },
          ],
          daycare: [],
        }),
      });
    }

    // ── 5. Élèves : /api/students ───────────────────────────────────────────
    if (path.includes('/students')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify([
          { id: 1, name: 'Ahmed Ben Ali', level: '3ème', active: true, group_name: 'Groupe 1' },
          { id: 2, name: 'Sara Trabelsi', level: '5ème', active: true, group_name: 'Groupe 2' },
        ]),
      });
    }

    // ── 6. Enseignants : /api/teachers ──────────────────────────────────────
    if (path.includes('/teachers')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify([
          { id: 1, name: 'Professeur Mohamed', subject: 'Mathématiques', active: true },
        ]),
      });
    }

    // ── 7. Garderie : /api/daycare ──────────────────────────────────────────
    if (path.includes('/daycare')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify([
          { id: 1, name: 'Enfant Test', parent_name: 'Parent Test', status: 'present', grade: 'CE1' },
        ]),
      });
    }

    // ── 8. Paiements : /api/payments ────────────────────────────────────────
    if (path.includes('/payments')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify([
          { id: 1, student_name: 'Ahmed Ben Ali', amount: 150, date: '2026-11-15', status: 'paid', month: '2026-11' },
        ]),
      });
    }

    // ── 9. Synthèse comptable : /api/accounting/summary ─────────────────────
    if (path.includes('/accounting/summary')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          kpis: {
            totalRevenue: 15400,
            totalExpenses: 3200,
            totalTeacherPayouts: 6000,
            totalUnpaid: 1800,
            netMargin: 6200,
            marginRate: 40.2,
          },
          byTeacher: [],
          byCategory: [],
          monthlyTrends: [],
        }),
      });
    }

    // ── 10. Dépenses comptabilité : /api/accounting/expenses ────────────────
    if (path.includes('/accounting/expenses')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: [
            { id: 1, title: 'Loyer local', amount: 800, category: 'Loyer', date: '2026-11-01', payment_method: 'Virement', is_recurring: true },
          ],
        }),
      });
    }

    // ── 11. Groupes / Matières / Emplois du temps / Présences ───────────────
    if (path.includes('/groups') || path.includes('/subjects') || path.includes('/schedules') || path.includes('/attendances')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify([]),
      });
    }

    // ── Fallback générique pour tout autre endpoint ─────────────────────────
    return route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [], success: true }),
    });
  });
}
