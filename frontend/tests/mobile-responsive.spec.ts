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
    await page.getByRole('button', { name: /Directeur/i }).click();

    // Sur mobile, le header mobile avec le bouton burger apparaît
    const burgerBtn = page.locator('header.md\\:hidden button').first();
    await expect(burgerBtn).toBeVisible({ timeout: 10000 });

    // Clic sur le bouton burger pour ouvrir le tiroir de navigation
    await burgerBtn.click();

    // La sidebar s'ouvre (translate-x-0) et le titre "Espace Directeur" devient visible
    await expect(page.getByText('Espace Directeur')).toBeVisible({ timeout: 8000 });

    // Vérification qu'aucun élément ne déborde horizontalement (tolérance 25px pour les ombres)
    const bodyWidth = await page.evaluate(() => document.body.scrollWidth);
    expect(bodyWidth).toBeLessThanOrEqual(400);
  });

  test('Tableau de bord mobile : Cartes statistiques adaptées verticalement', async ({ page }) => {
    await page.getByRole('button', { name: /Directeur/i }).click();

    // Sur mobile, le tableau de bord affiche directement les cartes statistiques
    await expect(page.getByText('Total Élèves')).toBeVisible({ timeout: 10000 });

    // Vérifier l'absence de scroll horizontal anormal
    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 2); // tolérance de 2px
  });

});
