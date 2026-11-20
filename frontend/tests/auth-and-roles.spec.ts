import { test, expect } from '@playwright/test';
import { setupMockApi } from './mockApi';

/**
 * Suite E2E : Authentification & Contrôle d'accès par Rôle
 * Règles strictes @e2e-playwright :
 * 1. Locators robustes : page.getByRole, page.getByPlaceholder, page.getByText
 * 2. Parcours critiques : Login, Logout, Rôles (Directeur, Secrétaire, Enseignant), Mauvais mdp
 * 3. Zéro waitForTimeout : assertions auto-retrying uniquement
 */

test.describe('Authentification & Gestion des Rôles (@e2e-playwright)', () => {

  test.beforeEach(async ({ page }) => {
    await setupMockApi(page);
    await page.goto('/');
  });

  test('Affichage initial de la page de connexion avec logo et formulaire', async ({ page }) => {
    // Vérification de l'en-tête et des champs requis
    await expect(page.getByRole('heading', { name: /Centre d.Études/i })).toBeVisible();
    await expect(page.getByPlaceholder('nom@exemple.com')).toBeVisible();
    await expect(page.getByRole('button', { name: /se connecter/i })).toBeVisible();

    // Vérification des boutons 1-clic de démonstration
    await expect(page.getByRole('button', { name: 'Directeur' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Secrétaire' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Enseignant' })).toBeVisible();
  });

  test('Tentative de connexion avec identifiants erronés affiche un message d\'erreur', async ({ page }) => {
    await page.getByPlaceholder('nom@exemple.com').fill('inconnu@exemple.com');
    // Use the password placeholder (•••••••• encoded as the actual unicode char)
    const pwdInput = page.locator('input[type="password"]');
    await pwdInput.fill('mauvaismotdepasse');
    await page.getByRole('button', { name: /se connecter/i }).click();

    // Réponse de l'API mock (401) → message d'erreur visible
    await expect(page.getByText(/incorrect|invalide|introuvable/i)).toBeVisible({ timeout: 8000 });
  });

  test('Connexion Directeur via formulaire classique puis Déconnexion', async ({ page }) => {
    await page.getByPlaceholder('nom@exemple.com').fill('director@studycenter.com');
    await page.locator('input[type="password"]').fill('director123');
    await page.getByRole('button', { name: /se connecter/i }).click();

    // Vérification de l'accès au tableau de bord Directeur
    await expect(page.getByText('Espace Directeur')).toBeVisible({ timeout: 10000 });
    // 'Tableau de bord' exact pour éviter le strict mode violation avec 'Actualiser les données du tableau de bord'
    await expect(page.getByRole('button', { name: 'Tableau de bord', exact: true })).toBeVisible({ timeout: 8000 });

    // Déconnexion propre
    const logoutBtn = page.getByRole('button', { name: /Déconnexion/i });
    await expect(logoutBtn).toBeVisible();
    await logoutBtn.click();

    // Retour sur l'écran d'authentification
    await expect(page.getByRole('heading', { name: /Centre d.Études/i })).toBeVisible();
    await expect(page.getByPlaceholder('nom@exemple.com')).toBeVisible();
  });

  test('Connexion rapide 1-clic pour le rôle Secrétaire', async ({ page }) => {
    await page.getByRole('button', { name: 'Secrétaire' }).click();

    // La sidebar secrétaire affiche "Espace Personnel" (pas "Espace Secrétariat")
    await expect(page.getByText('Espace Personnel')).toBeVisible({ timeout: 10000 });
    // Exact: true pour éviter la confusion avec "Élèves de garde"
    await expect(page.getByRole('button', { name: 'Élèves', exact: true })).toBeVisible({ timeout: 8000 });
  });

  test('Connexion rapide 1-clic pour le rôle Enseignant', async ({ page }) => {
    await page.getByRole('button', { name: 'Enseignant' }).click();

    // La sidebar enseignant affiche "Espace Enseignant" (texte unique dans TeacherDashboard.vue)
    await expect(page.getByText('Espace Enseignant').first()).toBeVisible({ timeout: 10000 });
  });

});
