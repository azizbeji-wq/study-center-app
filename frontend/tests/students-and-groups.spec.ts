import { test, expect } from '@playwright/test';

/**
 * Suite E2E : Gestion des Élèves, Présences & Groupes
 * Règles strictes @e2e-playwright :
 * 1. Locators robustes : page.getByRole, page.getByPlaceholder, page.getByText
 * 2. Parcours critiques : Élèves, Présences & Groupes, Garderie
 * 3. Zéro waitForTimeout : assertions auto-retrying
 */

test.describe('Gestion des Élèves et Présences (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    await page.goto('/');
    // Connexion Directeur
    await page.getByRole('button', { name: /Directeur/i }).click();
    await expect(page.getByText(/Espace Directeur/i)).toBeVisible();
  });

  test('Navigation vers le module Élèves et affichage des contrôles', async ({ page }) => {
    await page.getByRole('button', { name: /^Élèves$/i }).click();

    // Vérification des contrôles principaux
    await expect(page.getByPlaceholder(/Rechercher un élève/i)).toBeVisible();
    await expect(page.getByRole('button', { name: /Inscrire|Ajouter un élève/i })).toBeVisible();
  });

  test('Recherche interactive d\'un élève dans la liste', async ({ page }) => {
    await page.getByRole('button', { name: /^Élèves$/i }).click();

    const searchInput = page.getByPlaceholder(/Rechercher un élève/i);
    await expect(searchInput).toBeVisible();

    await searchInput.fill('Ahmed');
    await expect(searchInput).toHaveValue('Ahmed');
  });

  test('Navigation vers Présences & Groupes et vérification du tableau', async ({ page }) => {
    await page.getByRole('button', { name: /Présences & Groupes/i }).click();

    // Vérification de l'interface de présence
    await expect(page.getByRole('button', { name: /Appel rapide|Fiche d'appel|Marquer présence/i })).toBeVisible();
  });

  test('Navigation vers Élèves de garde (Crèche / Garderie)', async ({ page }) => {
    await page.getByRole('button', { name: /Élèves de garde/i }).click();

    // Vérification du module garderie
    await expect(page.getByRole('button', { name: /Ajouter un enfant|Inscrire un enfant/i })).toBeVisible();
  });

});
