import axios, { type AxiosRequestConfig, type AxiosResponse } from 'axios';
import { checkSessionValidity, clearSession, getStoredToken, getStoredUser } from './session';
import { buildCacheKey, clearApiCache, fetchWithCache, type FetchWithCacheOptions } from './apiCache';

const rawBaseUrl = ((import.meta as any).env?.VITE_API_URL || '').trim();
// Strip trailing slash and trailing '/api' since all components already use '/api/...'
const normalizedBaseUrl = rawBaseUrl.replace(/\/+$/, '').replace(/\/api$/, '');

const api = axios.create({
  baseURL: normalizedBaseUrl,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
});

// Interceptor to inject bearer token and verify session lifetime
api.interceptors.request.use((config) => {
  const isAuthRequest =
    config.url?.includes('/login') ||
    config.url?.includes('/health') ||
    config.url?.includes('/system/status');

  if (!isAuthRequest) {
    const status = checkSessionValidity();
    if (!status.isValid && (status.reason === 'EXPIRED_2H_OPEN' || status.reason === 'EXPIRED_1H_CLOSED')) {
      const msg = status.message || 'Votre session a expiré. Veuillez vous reconnecter.';
      clearSession(msg);
      window.location.reload();
      return Promise.reject(new Error(msg));
    }
  }

  const token = getStoredToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
}, (error) => {
  return Promise.reject(error);
});

const NON_INVALIDATING_PATHS = ['/login', '/logout', '/guide/progress', '/ai/'];

// Interceptor to handle cache invalidation, unauthorized and maintenance responses
api.interceptors.response.use((response) => {
  const method = (response.config?.method || 'get').toLowerCase();
  const url = response.config?.url || '';
  if (
    ['post', 'put', 'patch', 'delete'].includes(method) &&
    !NON_INVALIDATING_PATHS.some((p) => url.includes(p))
  ) {
    clearApiCache();
  }
  return response;
}, (error) => {
  if (error.response && error.response.status === 401 && !error.config?.url?.includes('/login')) {
    clearSession('Votre session a expiré sur le serveur. Veuillez vous reconnecter.');
    window.location.reload();
  }
  if (error.response && error.response.status === 503 && error.response.data?.maintenance === true) {
    window.dispatchEvent(new CustomEvent('app:maintenance', {
      detail: {
        message: error.response.data?.message || 'Maintenance en cours. Merci de réessayer dans quelques instants.',
      },
    }));
  }
  return Promise.reject(error);
});

function currentCacheScope(): string {
  const user = getStoredUser();
  if (!user) return 'anon';
  return `${user.id ?? user.email ?? 'u'}:${user.role ?? 'r'}:${user.center_id ?? user.center?.id ?? 'c'}`;
}

/**
 * Requête GET avec cache en mémoire par utilisateur/centre et rafraîchissement en arrière-plan (SWR).
 * Toute mutation (POST/PUT/PATCH/DELETE) invalide automatiquement ce cache.
 */
export async function cachedGet<T = any>(
  url: string,
  config?: AxiosRequestConfig,
  options?: FetchWithCacheOptions<T>
): Promise<{ data: T; fromCache: boolean }> {
  const key = buildCacheKey(url, config?.params as Record<string, any> | undefined, currentCacheScope());
  return fetchWithCache<T>(
    key,
    async () => {
      const res: AxiosResponse<T> = await api.get<T>(url, config);
      return res.data;
    },
    options
  );
}

export { clearApiCache };

export default api;
