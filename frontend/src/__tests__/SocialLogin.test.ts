import { describe, expect, it, vi } from 'vitest';
import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SocialLoginButtons from '../app/components/SocialLoginButtons.vue';
import LoginPage from '../app/components/LoginPage.vue';

vi.mock('../app/utils/api', () => ({
  default: {
    get: vi.fn().mockResolvedValue({
      data: {
        google: { enabled: false, client_id: null },
        facebook: { enabled: false, app_id: null },
      },
    }),
    post: vi.fn(),
  },
}));

describe('SocialLoginButtons', () => {
  it('masque les boutons et le séparateur quand aucun fournisseur n\'est activé', async () => {
    const html = await renderToString(
      createSSRApp(SocialLoginButtons, {
        providers: {
          google: { enabled: false, client_id: null },
          facebook: { enabled: false, app_id: null },
        },
      })
    );

    expect(html).not.toContain('Continuer avec Google');
    expect(html).not.toContain('Continuer avec Facebook');
    expect(html).not.toContain('>ou<');
  });

  it('affiche les boutons et le séparateur quand Google et Facebook sont activés', async () => {
    const html = await renderToString(
      createSSRApp(SocialLoginButtons, {
        providers: {
          google: { enabled: true, client_id: 'google-client-id' },
          facebook: { enabled: true, app_id: 'fb-app-id' },
        },
      })
    );

    expect(html).toContain('Continuer avec Google');
    expect(html).toContain('Continuer avec Facebook');
    expect(html).toContain('min-h-[44px]');
    expect(html).toContain('ou');
  });

  it('affiche un message d\'erreur (ex. 403 ou échec SDK) sans bloquer le rendu', async () => {
    const html = await renderToString(
      createSSRApp(SocialLoginButtons, {
        providers: {
          google: { enabled: true, client_id: 'google-client-id' },
          facebook: { enabled: false, app_id: null },
        },
        error: 'Aucun compte autorisé pour cette adresse. Contactez la direction du centre.',
      })
    );

    expect(html).toContain('role="alert"');
    expect(html).toContain('Aucun compte autorisé pour cette adresse.');
  });
});

describe('LoginPage (politique sans inscription libre)', () => {
  it('affiche la mention direction et aucune mention Sign up / Créer un compte', async () => {
    const html = await renderToString(createSSRApp(LoginPage));

    expect(html).toContain('Pas de compte ? Demandez un accès à la direction du centre.');
    expect(html).not.toMatch(/sign\s*up/i);
    expect(html).not.toMatch(/créer un compte/i);
    // Formulaire email/mot de passe toujours présent
    expect(html).toMatch(/<input[^>]*type="email"/);
    expect(html).toMatch(/<input[^>]*type="password"/);
  });
});
