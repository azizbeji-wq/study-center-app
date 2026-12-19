import { describe, expect, it, vi } from 'vitest';
import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DeveloperDashboard from '../app/components/DeveloperDashboard.vue';
import MaintenanceBanner from '../app/components/MaintenanceBanner.vue';

vi.mock('../app/utils/api', () => ({
  default: {
    get: vi.fn().mockResolvedValue({ data: {} }),
    post: vi.fn().mockResolvedValue({ data: {} }),
    put: vi.fn().mockResolvedValue({ data: {} }),
  },
}));

describe('DeveloperDashboard', () => {
  it('affiche les 4 onglets Support technique (Santé, Intégrité, Journal, Maintenance)', async () => {
    const html = await renderToString(
      createSSRApp(DeveloperDashboard, { userName: 'Support Test' })
    );

    expect(html).toContain('Support technique');
    expect(html).toContain('Santé');
    expect(html).toContain('Intégrité');
    expect(html).toContain('Journal');
    expect(html).toContain('Maintenance');
    expect(html).toContain('Tester Gemini');
  });

  it('ne contient aucun secret ni donnée personnelle codée en dur', async () => {
    const html = await renderToString(
      createSSRApp(DeveloperDashboard, { userName: 'Support Test' })
    );

    expect(html).not.toMatch(/GEMINI_API_KEY|DB_PASSWORD|password123|studycenter\.com/i);
  });
});

describe('MaintenanceBanner', () => {
  it('affiche le message quand visible est true', async () => {
    const html = await renderToString(
      createSSRApp(MaintenanceBanner, {
        visible: true,
        message: 'Intervention technique prévue à 18h.',
      })
    );

    expect(html).toContain('Intervention technique prévue à 18h.');
    expect(html).toContain('role="status"');
  });

  it('reste masqué quand visible est false', async () => {
    const html = await renderToString(
      createSSRApp(MaintenanceBanner, {
        visible: false,
        message: 'Intervention technique prévue à 18h.',
      })
    );

    expect(html).not.toContain('Intervention technique prévue à 18h.');
  });
});
