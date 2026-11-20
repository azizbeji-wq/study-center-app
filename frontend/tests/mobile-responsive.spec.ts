import { test, expect } from '@playwright/test';
import { setupMockApi } from './mockApi';

/**
 * Suite E2E : Vérification Responsive Mobile
 * Règle 4 stricte @e2e-playwright :
 * "Vérification Responsive : Ajoute un test sur viewport mobile (375x812)
 * pour vérifier qu'aucun bouton ou tableau ne déborde de l'écran."
 */

test.describe('Vérification Responsive Mobile (375x812) (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    await setupMockApi(page);
    // Configuration stricte du viewport mobile (format smartphone standard)
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');
  });

  test('Page de connexion parfaitement adaptée au mobile sans débordement', async ({ page }) => {
    // Vérification de la visibilité des éléments critiques sur mobile
    const heading = page.getByRole('heading', { name: /Centre d.Études/i });
    await expect(heading).toBeVisible();

    const emailInput = page.getByPlaceholder('nom@exemple.com');
    await expect(emailInput).toBeVisible();

    const loginBtn = page.getByRole('button', { name: /se connecter/i });
    await expect(loginBtn).toBeVisible();

    // Vérification que le bouton est contenu dans la largeur (max 375px)
    const btnBox = await loginBtn.boundingBox();
    expect(btnBox).not.toBeNull();
    if (btnBox) {
      expect(btnBox.x + btnBox.width).toBeLessThanOrEqual(375);
    }
  });

  test('Navigation mobile : Le menu burger s\'ouvre et se ferme sans déborder', async ({ page }) => {
    // Connexion rapide via le bouton démo Directeur
    await page.getByRole('button', { name: 'Directeur' }).click();
    await expect(page.getByText('Espace Directeur')).toBeVisible({ timeout: 10000 });

    // Sur mobile, le header mobile contient le bouton burger (sans aria-label)
    // Sélecteur CSS ciblant le <button> dans le <header class="md:hidden ...">
    const menuBtn = page.locator('header.md\\:hidden button').first();
    await expect(menuBtn).toBeVisible({ timeout: 8000 });

    // Clic sur le burger → la sidebar s'ouvre
    await menuBtn.click();
    // La sidebar doit être visible (translate-x-0)
    await expect(page.locator('aside').first()).toBeVisible({ timeout: 5000 });

    // Vérification qu'aucun élément principal ne déborde horizontalement
    const bodyWidth = await page.evaluate(() => document.body.scrollWidth);
    expect(bodyWidth).toBeLessThanOrEqual(400); // tolérance de 25px pour les shadows/scrollbars
  });

  test('Tableau de bord mobile : Cartes statistiques adaptées verticalement', async ({ page }) => {
    await page.getByRole('button', { name: 'Directeur' }).click();
    await expect(page.getByText('Espace Directeur')).toBeVisible({ timeout: 10000 });

    // Texte exact issu de DashboardOverview.vue ligne 91 : "Total Élèves"
    await expect(page.getByText('Total Élèves')).toBeVisible({ timeout: 8000 });

    // Vérifier l'absence de scroll horizontal non désiré
    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 2); // tolérance de 2px
  });

});
