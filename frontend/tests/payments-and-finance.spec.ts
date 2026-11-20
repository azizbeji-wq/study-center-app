import { test, expect } from '@playwright/test';

/**
 * Suite E2E : Paiements & Comptabilité
 * Règles strictes @e2e-playwright :
 * 1. Locators robustes : page.getByRole, page.getByPlaceholder, page.getByText
 * 2. Parcours critiques : Soldes à régler, Historique encaissements, Module Comptabilité
 * 3. Zéro waitForTimeout : assertions auto-retrying
 */

test.describe('Paiements & Module Comptabilité (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    await page.goto('/');
    // Connexion Directeur
    await page.getByRole('button', { name: /Directeur/i }).click();
    await expect(page.getByText(/Espace Directeur/i)).toBeVisible();
  });

  test('Navigation vers Paiements : Affichage des soldes à régler et statistiques', async ({ page }) => {
    await page.getByRole('button', { name: /^Paiements$/i }).click();

    // Vérification de la présence des onglets de gestion financière
    await expect(page.getByRole('button', { name: /Soldes à régler|Impayés/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /Historique des paiements|Historique/i })).toBeVisible();
  });

  test('Bascule entre les soldes et l\'historique des encaissements', async ({ page }) => {
    await page.getByRole('button', { name: /^Paiements$/i }).click();

    const historyTab = page.getByRole('button', { name: /Historique des paiements|Historique/i });
    await historyTab.click();

    // Vérification du champ de recherche de l'historique
    await expect(page.getByPlaceholder(/Rechercher par élève|Rechercher un paiement/i)).toBeVisible();
  });

  test('Navigation vers le module Comptabilité réservé au Directeur', async ({ page }) => {
    await page.getByRole('button', { name: /Comptabilité/i }).click();

    // Vérification des indicateurs financiers (Dépenses, Recettes, Clôtures)
    await expect(page.getByRole('button', { name: /Ajouter une dépense|Nouvelle dépense/i })).toBeVisible();
    await expect(page.getByText(/Bilan financier|Vue d'ensemble|Total dépenses/i)).toBeVisible();
  });

});
