import { test, expect } from '@playwright/test';
import { setupMockApi } from './mockApi';

/**
 * Suite E2E : Gestion des Élèves, Présences & Groupes
 * Règles strictes @e2e-playwright :
 * 1. Locators robustes : page.getByRole, page.getByPlaceholder, page.getByText
 * 2. Parcours critiques : Élèves, Présences & Groupes, Garderie
 * 3. Zéro waitForTimeout : assertions auto-retrying uniquement
 */

test.describe('Gestion des Élèves et Présences (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    await setupMockApi(page);
    await page.goto('/');
    // Connexion rapide Directeur (a tous les onglets)
    await page.getByRole('button', { name: 'Directeur' }).click();
    // Attendre la sidebar Directeur — texte unique dans DirectorDashboard.vue
    await expect(page.getByText('Espace Directeur')).toBeVisible({ timeout: 10000 });
  });

  test('Navigation vers le module Élèves et affichage des contrôles', async ({ page }) => {
    // Exact: true pour éviter "Élèves de garde" (strict mode)
    await page.getByRole('button', { name: 'Élèves', exact: true }).click();

    // Placeholder exact issu de StudentsManagement.vue ligne 36
    await expect(page.getByPlaceholder('Rechercher par nom ou niveau...')).toBeVisible({ timeout: 8000 });
    // Bouton ajout élève — texte exact issu de StudentsManagement.vue ligne 26
    await expect(page.getByRole('button', { name: 'Ajouter un élève' })).toBeVisible({ timeout: 8000 });
  });

  test('Recherche interactive d\'un élève dans la liste', async ({ page }) => {
    await page.getByRole('button', { name: 'Élèves', exact: true }).click();

    const searchInput = page.getByPlaceholder('Rechercher par nom ou niveau...');
    await expect(searchInput).toBeVisible({ timeout: 8000 });

    await searchInput.fill('Ahmed');
    await expect(searchInput).toHaveValue('Ahmed');
  });

  test('Navigation vers Présences & Groupes et vérification du bouton appel', async ({ page }) => {
    await page.getByRole('button', { name: 'Présences & Groupes', exact: true }).click();

    // Texte exact du bouton issu de AttendanceManagement.vue ligne 19
    await expect(page.getByRole('button', { name: /Faire l.appel de groupe/i })).toBeVisible({ timeout: 8000 });
  });

  test('Navigation vers Élèves de garde (Crèche / Garderie)', async ({ page }) => {
    await page.getByRole('button', { name: 'Élèves de garde', exact: true }).click();

    // Texte exact du bouton issu de DaycareManagement.vue ligne 14
    await expect(page.getByRole('button', { name: 'Ajouter un enfant' })).toBeVisible({ timeout: 8000 });
  });

});
