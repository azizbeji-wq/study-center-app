// frontend/src/app/utils/socialAuth.ts

export interface SocialProvidersConfig {
  google: {
    enabled: boolean;
    client_id: string | null;
  };
  facebook: {
    enabled: boolean;
    app_id: string | null;
  };
}

export const DEFAULT_SOCIAL_PROVIDERS: SocialProvidersConfig = {
  google: { enabled: false, client_id: null },
  facebook: { enabled: false, app_id: null },
};

let googleScriptPromise: Promise<void> | null = null;
let facebookScriptPromise: Promise<void> | null = null;

function loadExternalScript(src: string, id: string): Promise<void> {
  return new Promise((resolve, reject) => {
    if (typeof document === 'undefined') {
      reject(new Error('Navigateur indisponible.'));
      return;
    }

    const existing = document.getElementById(id) as HTMLScriptElement | null;
    if (existing) {
      if (existing.dataset.loaded === 'true') {
        resolve();
        return;
      }
      existing.addEventListener('load', () => resolve(), { once: true });
      existing.addEventListener('error', () => reject(new Error('Échec de chargement du SDK.')), { once: true });
      return;
    }

    const script = document.createElement('script');
    script.id = id;
    script.src = src;
    script.async = true;
    script.defer = true;
    script.addEventListener('load', () => {
      script.dataset.loaded = 'true';
      resolve();
    }, { once: true });
    script.addEventListener('error', () => {
      script.remove();
      reject(new Error('Échec de chargement du SDK.'));
    }, { once: true });

    document.head.appendChild(script);
  });
}

export function loadGoogleScript(): Promise<void> {
  if (!googleScriptPromise) {
    googleScriptPromise = loadExternalScript(
      'https://accounts.google.com/gsi/client',
      'google-gsi-sdk'
    ).catch((err) => {
      googleScriptPromise = null;
      throw err;
    });
  }
  return googleScriptPromise;
}

export function loadFacebookScript(appId: string): Promise<void> {
  if (!facebookScriptPromise) {
    facebookScriptPromise = loadExternalScript(
      'https://connect.facebook.net/fr_FR/sdk.js',
      'facebook-js-sdk'
    )
      .then(() => {
        const fb = (window as any).FB;
        if (!fb || typeof fb.init !== 'function') {
          throw new Error('SDK Facebook indisponible.');
        }
        fb.init({
          appId,
          cookie: false,
          xfbml: false,
          version: 'v20.0',
        });
      })
      .catch((err) => {
        facebookScriptPromise = null;
        throw err;
      });
  }
  return facebookScriptPromise;
}

export async function renderGoogleButton(
  container: HTMLElement,
  clientId: string,
  onCredential: (credential: string) => void,
  onError?: (err: Error) => void
): Promise<boolean> {
  try {
    await loadGoogleScript();
  } catch (err: any) {
    console.error('[Google GSI] Failed to load script:', err);
    onError?.(err instanceof Error ? err : new Error('Échec de chargement du SDK Google.'));
    return false;
  }

  const google = (window as any).google;
  if (!google?.accounts?.id || typeof google.accounts.id.renderButton !== 'function') {
    console.error('[Google GSI] google.accounts.id.renderButton unavailable.');
    onError?.(new Error('Service Google indisponible. Utilisez la connexion par e-mail.'));
    return false;
  }

  try {
    google.accounts.id.initialize({
      client_id: clientId,
      callback: (response: { credential?: string }) => {
        if (response?.credential) {
          onCredential(response.credential);
        } else {
          console.error('[Google GSI] Callback invoked without credential:', response);
          onError?.(new Error('Aucun jeton Google reçu.'));
        }
      },
      ux_mode: 'popup',
      auto_select: false,
      cancel_on_tap_outside: true,
    });

    container.innerHTML = '';
    const width = Math.min(360, Math.max(240, container.clientWidth || 320));
    google.accounts.id.renderButton(container, {
      theme: 'outline',
      size: 'large',
      type: 'standard',
      shape: 'rectangular',
      text: 'continue_with',
      logo_alignment: 'left',
      width,
    });
    return true;
  } catch (err: any) {
    console.error('[Google GSI] renderButton error:', err);
    onError?.(err instanceof Error ? err : new Error('Impossible d\'afficher le bouton Google.'));
    return false;
  }
}

export async function requestGoogleCredential(clientId: string): Promise<string> {
  await loadGoogleScript();
  const google = (window as any).google;
  if (!google?.accounts?.id) {
    console.error('[Google GSI] google.accounts.id unavailable.');
    throw new Error('Service Google indisponible. Utilisez la connexion par e-mail.');
  }

  return new Promise((resolve, reject) => {
    let settled = false;
    const timeout = window.setTimeout(() => {
      if (!settled) {
        settled = true;
        console.error('[Google GSI] Credential request timed out.');
        reject(new Error('Délai dépassé pour la connexion Google. Réessayez ou utilisez l\'e-mail.'));
      }
    }, 60_000);

    google.accounts.id.initialize({
      client_id: clientId,
      callback: (response: { credential?: string }) => {
        if (settled) return;
        settled = true;
        window.clearTimeout(timeout);
        if (response?.credential) {
          resolve(response.credential);
        } else {
          console.error('[Google GSI] Callback invoked without credential:', response);
          reject(new Error('Aucun jeton Google reçu.'));
        }
      },
    });

    google.accounts.id.prompt((notification: any) => {
      if (settled) return;
      if (notification?.isNotDisplayed?.() || notification?.isSkippedMoment?.()) {
        settled = true;
        window.clearTimeout(timeout);
        console.error('[Google GSI] One Tap prompt blocked:', {
          notDisplayed: notification?.isNotDisplayed?.(),
          notDisplayedReason: notification?.getNotDisplayedReason?.(),
          skipped: notification?.isSkippedMoment?.(),
          skippedReason: notification?.getSkippedReason?.(),
        });
        reject(new Error('La fenêtre Google n\'a pas pu s\'afficher. Autorisez les pop-ups ou utilisez la connexion par e-mail.'));
      }
    });
  });
}

export async function requestFacebookAccessToken(appId: string): Promise<string> {
  await loadFacebookScript(appId);
  const fb = (window as any).FB;
  if (!fb || typeof fb.login !== 'function') {
    throw new Error('Service Facebook indisponible. Utilisez la connexion par e-mail.');
  }

  return new Promise((resolve, reject) => {
    fb.login(
      (response: { authResponse?: { accessToken?: string } }) => {
        const token = response?.authResponse?.accessToken;
        if (token) {
          resolve(token);
        } else {
          reject(new Error('Connexion Facebook annulée.'));
        }
      },
      { scope: 'public_profile' }
    );
  });
}
