import { test, expect } from '@playwright/test';

/**
 * Suite E2E : Authentification & Contrôle d'accès par Rôle
 * Règles strictes @e2e-playwright :
 * 1. Locators robustes : page.getByRole, page.getByPlaceholder, page.getByText
 * 2. Parcours critiques : Login, Logout, Rôles (Directeur, Secrétaire, Enseignant), Mauvais mdp
 * 3. Zéro waitForTimeout : assertions auto-retrying
 */

test.describe('Authentification & Gestion des Rôles (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    // Navigation vers la page d'accueil / login
    await page.goto('/');
  });

  test('Affichage initial de la page de connexion avec logo et formulaire', async ({ page }) => {
    // Vérification de l'en-tête et du logo
    await expect(page.getByRole('heading', { name: /Centre d'Études/i })).toBeVisible();
    await expect(page.getByText(/Direction Financière, Pédagogie & Administration/i)).toBeVisible();

    // Vérification des champs requis via placeholders officiels
    await expect(page.getByPlaceholder('nom@exemple.com')).toBeVisible();
    await expect(page.getByPlaceholder('••••••••')).toBeVisible();
    await expect(page.getByRole('button', { name: /se connecter/i })).toBeVisible();

    // Vérification des boutons 1-clic de démonstration
    await expect(page.getByRole('button', { name: /Directeur/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /Secrétaire/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /Enseignant/i })).toBeVisible();
  });

  test('Tentative de connexion avec identifiants erronés affiche un message d\'erreur', async ({ page }) => {
    await page.getByPlaceholder('nom@exemple.com').fill('inconnu@exemple.com');
    await page.getByPlaceholder('••••••••').fill('mauvaismotdepasse');
    await page.getByRole('button', { name: /se connecter/i }).click();

    // Assertion réactive sans timeout arbitraire
    await expect(page.getByText(/introuvable|invalide|incorrect/i)).toBeVisible();
  });

  test('Connexion Directeur via formulaire classique puis Déconnexion', async ({ page }) => {
    await page.getByPlaceholder('nom@exemple.com').fill('director@studycenter.com');
    await page.getByPlaceholder('••••••••').fill('director123');
    await page.getByRole('button', { name: /se connecter/i }).click();

    // Vérification de l'accès au tableau de bord Directeur
    await expect(page.getByText(/Espace Directeur/i)).toBeVisible();
    await expect(page.getByRole('button', { name: /Tableau de bord/i })).toBeVisible();

    // Déconnexion propre
    const logoutBtn = page.getByRole('button', { name: /Déconnexion/i });
    await expect(logoutBtn).toBeVisible();
    await logoutBtn.click();

    // Retour sur l'écran d'authentification
    await expect(page.getByRole('heading', { name: /Centre d'Études/i })).toBeVisible();
    await expect(page.getByPlaceholder('nom@exemple.com')).toBeVisible();
  });

  test('Connexion rapide 1-clic pour le rôle Secrétaire', async ({ page }) => {
    await page.getByRole('button', { name: /Secrétaire/i }).click();

    // Vérification de l'interface Secrétaire et des onglets autorisés
    await expect(page.getByText(/Espace Secrétariat|Secrétaire/i)).toBeVisible();
    await expect(page.getByRole('button', { name: /Élèves/i })).toBeVisible();
  });

  test('Connexion rapide 1-clic pour le rôle Enseignant', async ({ page }) => {
    await page.getByRole('button', { name: /Enseignant/i }).click();

    // Vérification de l'accès au portail Enseignant
    await expect(page.getByText(/Espace Enseignant|Mes cours|Professeur/i)).toBeVisible();
  });

});
