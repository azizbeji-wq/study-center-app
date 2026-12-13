import { describe, expect, it } from 'vitest';
import {
  formatDateFr,
  formatMoney,
  formatRelativeTimeFr,
  isUnpaidDue,
} from '../app/utils/formatMoney';

describe('formatMoney', () => {
  it('formate selon la convention 1 234,000 TND', () => {
    expect(formatMoney(1234)).toBe('1 234,000 TND');
    expect(formatMoney(0)).toBe('0,000 TND');
    expect(formatMoney(820.5)).toBe('820,500 TND');
    expect(formatMoney(null)).toBe('0,000 TND');
  });
});

describe('isUnpaidDue', () => {
  it('retourne false pour un solde à 0 TND même si le statut est overdue', () => {
    expect(isUnpaidDue({ amountDue: 0, status: 'overdue', feeSource: 'set' })).toBe(false);
    expect(isUnpaidDue({ amountDue: 0, status: 'pending', feeSource: 'set' })).toBe(false);
  });

  it('retourne false pour un tarif de garderie à définir', () => {
    expect(isUnpaidDue({ amountDue: 150, status: 'fee_unset', feeSource: 'unset' })).toBe(false);
    expect(isUnpaidDue({ amountDue: 0, status: 'fee_unset', feeSource: 'unset' })).toBe(false);
  });

  it('retourne true pour un réel impayé positif', () => {
    expect(isUnpaidDue({ amountDue: 120, status: 'overdue', feeSource: 'set' })).toBe(true);
    expect(isUnpaidDue({ amountDue: 60, status: 'pending', feeSource: 'set' })).toBe(true);
  });
});

describe('formatDateFr & formatRelativeTimeFr', () => {
  it('formate une date en jj/mm/aaaa', () => {
    expect(formatDateFr('2026-12-05')).toBe('05/12/2026');
  });

  it('formate une durée relative en français sans ago', () => {
    const fiveMinAgo = Date.now() - 5 * 60 * 1000;
    expect(formatRelativeTimeFr(fiveMinAgo)).toBe('il y a 5 minutes');
    expect(formatRelativeTimeFr(Date.now())).toBe("à l'instant");
    expect(formatRelativeTimeFr(fiveMinAgo)).not.toContain('ago');
  });
});
