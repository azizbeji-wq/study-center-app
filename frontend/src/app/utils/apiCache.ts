export interface CacheEntry<T = unknown> {
  data: T;
  timestamp: number;
}

export interface FetchWithCacheOptions<T = unknown> {
  /** Durée (ms) pendant laquelle la réponse en cache est considérée fraîche (aucune requête réseau). */
  freshMs?: number;
  /** Durée (ms) pendant laquelle une réponse périmée peut être affichée immédiatement avec rafraîchissement en arrière-plan. */
  staleMs?: number;
  /** Force un appel réseau même si le cache est frais. */
  force?: boolean;
  /** Callback invoqué quand le rafraîchissement en arrière-plan termine avec de nouvelles données. */
  onUpdate?: (data: T) => void;
}

export const DEFAULT_FRESH_MS = 30_000;
export const DEFAULT_STALE_MS = 120_000;

const memoryCache = new Map<string, CacheEntry>();
const inFlightRequests = new Map<string, Promise<unknown>>();

export function buildCacheKey(url: string, params?: Record<string, any>, scope = 'anon'): string {
  if (!params) return `${scope}::${url}`;

  const sortedEntries = Object.keys(params)
    .filter((k) => params[k] !== undefined && params[k] !== null && params[k] !== '')
    .sort()
    .map((k) => `${encodeURIComponent(k)}=${encodeURIComponent(String(params[k]))}`);

  const query = sortedEntries.length > 0 ? `?${sortedEntries.join('&')}` : '';
  return `${scope}::${url}${query}`;
}

export function clearApiCache(urlSubstring?: string): void {
  if (!urlSubstring) {
    memoryCache.clear();
    return;
  }

  for (const key of memoryCache.keys()) {
    if (key.includes(urlSubstring)) {
      memoryCache.delete(key);
    }
  }
}

export function getApiCacheSize(): number {
  return memoryCache.size;
}

export async function fetchWithCache<T>(
  key: string,
  fetcher: () => Promise<T>,
  options: FetchWithCacheOptions<T> = {}
): Promise<{ data: T; fromCache: boolean }> {
  const freshMs = options.freshMs ?? DEFAULT_FRESH_MS;
  const staleMs = options.staleMs ?? DEFAULT_STALE_MS;
  const now = Date.now();
  const cached = memoryCache.get(key) as CacheEntry<T> | undefined;

  if (!options.force && cached) {
    const age = now - cached.timestamp;

    if (age < freshMs) {
      return { data: cached.data, fromCache: true };
    }

    if (age < staleMs) {
      // Retourne la valeur immédiatement et rafraîchit en arrière-plan (SWR)
      void runDeduplicated(key, fetcher).then((freshData) => {
        if (options.onUpdate) {
          options.onUpdate(freshData);
        }
      }).catch(() => {
        // Silencieux en arrière-plan : la donnée déjà affichée reste valide
      });

      return { data: cached.data, fromCache: true };
    }
  }

  const data = await runDeduplicated(key, fetcher);
  return { data, fromCache: false };
}

function runDeduplicated<T>(key: string, fetcher: () => Promise<T>): Promise<T> {
  const existing = inFlightRequests.get(key) as Promise<T> | undefined;
  if (existing) {
    return existing;
  }

  const promise = fetcher()
    .then((data) => {
      memoryCache.set(key, { data, timestamp: Date.now() });
      return data;
    })
    .finally(() => {
      inFlightRequests.delete(key);
    });

  inFlightRequests.set(key, promise);
  return promise;
}
