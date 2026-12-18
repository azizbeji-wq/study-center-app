// @vitest-environment jsdom
import { describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import LoginPage from '../app/components/LoginPage.vue';

vi.mock('../app/utils/api', () => ({
  default: {
    post: vi.fn(),
  },
}));

describe('LoginPage (production readiness)', () => {
  it('ne contient aucun bouton de connexion rapide démo ni mot de passe prérempli', () => {
    const wrapper = mount(LoginPage);
    const html = wrapper.html();
    const text = wrapper.text();

    // Aucun texte ni bouton de connexion démo
    expect(text).not.toMatch(/démo/i);
    expect(text).not.toMatch(/Connexion Démo Rapide/i);
    expect(html).not.toMatch(/director123|secretary123|teacher123/i);
    expect(html).not.toMatch(/studycenter\.com/i);

    // Uniquement le bouton de soumission et le bouton afficher/masquer le mot de passe
    const buttons = wrapper.findAll('button');
    expect(buttons).toHaveLength(2);
    expect(wrapper.find('button[type="submit"]').text()).toContain('Se connecter');

    // Champs email et mot de passe vides par défaut
    const emailInput = wrapper.find('input[type="email"]');
    const passwordInput = wrapper.find('input[type="password"]');
    expect(emailInput.exists()).toBe(true);
    expect(passwordInput.exists()).toBe(true);
    expect((emailInput.element as HTMLInputElement).value).toBe('');
    expect((passwordInput.element as HTMLInputElement).value).toBe('');
  });
});
