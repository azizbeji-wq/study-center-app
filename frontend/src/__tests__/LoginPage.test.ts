import { describe, expect, it, vi } from 'vitest';
import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import LoginPage from '../app/components/LoginPage.vue';

vi.mock('../app/utils/api', () => ({
  default: {
    post: vi.fn(),
  },
}));

describe('LoginPage (production readiness)', () => {
  it('ne contient aucun bouton de connexion rapide démo ni mot de passe prérempli', async () => {
    const html = await renderToString(createSSRApp(LoginPage));

    // Aucun texte ni bouton de connexion démo
    expect(html).not.toMatch(/démo/i);
    expect(html).not.toMatch(/Connexion Démo Rapide/i);
    expect(html).not.toMatch(/director123|secretary123|teacher123/i);
    expect(html).not.toMatch(/studycenter\.com/i);

    // Bouton de soumission, bouton afficher/masquer le mot de passe et bouton WhatsApp
    const buttonMatches = html.match(/<button\b/g) ?? [];
    expect(buttonMatches).toHaveLength(3);
    expect(html).toContain('Se connecter');
    expect(html).toContain('Se connecter avec WhatsApp');

    // Champs email et mot de passe présents et vides par défaut
    expect(html).toMatch(/<input[^>]*type="email"/);
    expect(html).toMatch(/<input[^>]*type="password"/);
    expect(html).not.toMatch(/<input[^>]*type="(?:email|password)"[^>]*\bvalue="[^"]+"/);
  });
});
