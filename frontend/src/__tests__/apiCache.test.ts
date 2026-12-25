import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import {
  buildCacheKey,
  clearApiCache,
  fetchWithCache,
  getApiCacheSize,
} from '../app/utils/apiCache';

describe('apiCache', () => {
  beforeEach(() => {
    clearApiCache();
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-25T10:00:00Z'));
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('returns cached data without refetching while fresh', async () => {
    const fetcher = vi.fn().mockResolvedValue({ total: 42 });
    const key = buildCacheKey('/api/stats', { period: '12months' }, '1:director:1');

    const first = await fetchWithCache(key, fetcher, { freshMs: 30_000, staleMs: 120_000 });
    expect(first).toEqual({ data: { total: 42 }, fromCache: false });
    expect(fetcher).toHaveBeenCalledTimes(1);

    vi.advanceTimersByTime(10_000);

    const second = await fetchWithCache(key, fetcher, { freshMs: 30_000, staleMs: 120_000 });
    expect(second).toEqual({ data: { total: 42 }, fromCache: true });
    expect(fetcher).toHaveBeenCalledTimes(1);
  });

  it('serves stale data immediately and refreshes in background (SWR)', async () => {
    const fetcher = vi.fn()
      .mockResolvedValueOnce({ total: 1 })
      .mockResolvedValueOnce({ total: 2 });
    const onUpdate = vi.fn();
    const key = buildCacheKey('/api/payment-dues', undefined, '1:director:1');

    await fetchWithCache(key, fetcher, { freshMs: 30_000, staleMs: 120_000 });
    vi.advanceTimersByTime(45_000);

    const staleRes = await fetchWithCache(key, fetcher, {
      freshMs: 30_000,
      staleMs: 120_000,
      onUpdate,
    });

    expect(staleRes).toEqual({ data: { total: 1 }, fromCache: true });
    expect(fetcher).toHaveBeenCalledTimes(2);

    await vi.waitFor(() => {
      expect(onUpdate).toHaveBeenCalledWith({ total: 2 });
    });
  });

  it('deduplicates concurrent in-flight requests and clears cache on demand', async () => {
    let resolveFn!: (v: number[]) => void;
    const fetcher = vi.fn(() => new Promise<number[]>((resolve) => {
      resolveFn = resolve;
    }));
    const key = buildCacheKey('/api/students', undefined, '1:director:1');

    const p1 = fetchWithCache(key, fetcher);
    const p2 = fetchWithCache(key, fetcher);
    resolveFn([1, 2, 3]);

    const [r1, r2] = await Promise.all([p1, p2]);
    expect(fetcher).toHaveBeenCalledTimes(1);
    expect(r1.data).toEqual([1, 2, 3]);
    expect(r2.data).toEqual([1, 2, 3]);
    expect(getApiCacheSize()).toBe(1);

    clearApiCache();
    expect(getApiCacheSize()).toBe(0);
  });
});
