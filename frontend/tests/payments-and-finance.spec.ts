import { test, expect } from '@playwright/test';
import { setupMockApi } from './mockApi';

/**
 * Suite E2E : Paiements & Comptabilité
 * Règles strictes @e2e-playwright :
 * 1. Locators robustes : page.getByRole, page.getByPlaceholder, page.getByText
 * 2. Parcours critiques : Soldes à régler, Historique encaissements, Module Comptabilité
 * 3. Zéro waitForTimeout : assertions auto-retrying uniquement
 */

test.describe('Paiements & Module Comptabilité (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    await setupMockApi(page);
    await page.goto('/');
    // Connexion rapide Directeur
    await page.getByRole('button', { name: /Directeur/i }).click();
    await expect(page.getByText('Espace Directeur')).toBeVisible({ timeout: 10000 });
  });

  test('Navigation vers Paiements : Affichage des onglets de gestion financière', async ({ page }) => {
    await page.getByRole('button', { name: 'Paiements', exact: true }).click();

    // Onglets exacts issus de PaymentsManagement.vue lignes 73 & 95
    await expect(page.getByRole('button', { name: /Soldes à régler \(Impayés\)/i })).toBeVisible({ timeout: 8000 });
    await expect(page.getByRole('button', { name: /Historique des paiements encaissés/i })).toBeVisible({ timeout: 8000 });
  });

  test('Bascule entre les soldes et l\'historique des encaissements', async ({ page }) => {
    await page.getByRole('button', { name: 'Paiements', exact: true }).click();

    // Clic sur l'onglet historique
    await page.getByRole('button', { name: /Historique des paiements encaissés/i }).click();

    // Champ de recherche global — placeholder exact de PaymentsManagement.vue ligne 48
    await expect(
      page.getByPlaceholder('Rechercher un élève, un enseignant ou un enfant de garde...')
    ).toBeVisible({ timeout: 8000 });
  });

  test('Navigation vers le module Comptabilité réservé au Directeur', async ({ page }) => {
    await page.getByRole('button', { name: 'Comptabilité', exact: true }).click();

    // Dans FinancialHeader.vue : heading "Comptabilité" et bouton d'action "Dépense"
    await expect(page.getByRole('heading', { name: /Comptabilité & Pilotage Financier/i })).toBeVisible({ timeout: 10000 });
    await expect(page.getByRole('button', { name: 'Dépense', exact: true })).toBeVisible({ timeout: 8000 });
    // KPI dans FinancialOverviewTab.vue
    await expect(page.getByText(/Recettes Totales/i)).toBeVisible({ timeout: 8000 });
  });

});
