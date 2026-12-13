/**
 * Formate un montant selon la convention locale tunisienne en TND (ex. "1 234,000 TND").
 * Remplace toute utilisation incohérente de "TND".
 */
export function formatMoney(
  value: number | string | null | undefined,
  decimals = 3
): string {
  const num = Number(value ?? 0);
  const safe = Number.isFinite(num) ? num : 0;

  const formatted = new Intl.NumberFormat('fr-FR', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  })
    .format(safe)
    .replace(/\u202f|\u00a0/g, ' ');

  return `${formatted} TND`;
}

/**
 * Indique si une ligne d'échéance constitue un réel impayé
 * (jamais 0 TND, et jamais un tarif de garderie « à définir »).
 */
export function isUnpaidDue(row: {
  amountDue?: number | null;
  status?: string | null;
  feeSource?: string | null;
}): boolean {
  if (row.feeSource === 'unset' || row.status === 'fee_unset') return false;
  const amount = Number(row.amountDue ?? 0);
  if (!Number.isFinite(amount) || amount <= 0) return false;
  return row.status === 'pending' || row.status === 'overdue';
}

/**
 * Formate une date au format français jj/mm/aaaa.
 */
export function formatDateFr(value?: string | Date | null): string {
  if (!value) return '—';
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return String(value);

  const day = String(date.getDate()).padStart(2, '0');
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const year = date.getFullYear();
  return `${day}/${month}/${year}`;
}

/**
 * Calcule une durée relative en français (« à l'instant », « il y a 5 minutes »).
 */
export function formatRelativeTimeFr(input?: string | number | Date | null): string {
  if (!input) return '—';

  let timestampMs: number;
  if (typeof input === 'number') {
    timestampMs = input < 1e12 ? input * 1000 : input;
  } else {
    const parsed = input instanceof Date ? input : new Date(input);
    if (Number.isNaN(parsed.getTime())) return String(input);
    timestampMs = parsed.getTime();
  }

  const diffSeconds = Math.max(0, Math.floor((Date.now() - timestampMs) / 1000));
  if (diffSeconds < 60) return "à l'instant";

  const diffMinutes = Math.floor(diffSeconds / 60);
  if (diffMinutes < 60) {
    return `il y a ${diffMinutes} minute${diffMinutes > 1 ? 's' : ''}`;
  }

  const diffHours = Math.floor(diffMinutes / 60);
  if (diffHours < 24) {
    return `il y a ${diffHours} heure${diffHours > 1 ? 's' : ''}`;
  }

  const diffDays = Math.floor(diffHours / 24);
  if (diffDays < 30) {
    return `il y a ${diffDays} jour${diffDays > 1 ? 's' : ''}`;
  }

  return formatDateFr(new Date(timestampMs));
}

export const DEFAULT_FINANCIAL_PERIOD = '12months' as const;
