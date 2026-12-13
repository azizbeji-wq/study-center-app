import { describe, expect, it } from 'vitest';
import {
  buildParentAbsenceWhatsAppUrl,
  normalizeTunisianPhone,
} from '../app/utils/tunisianPhone';

describe('normalizeTunisianPhone', () => {
  it('normalise un numéro local à 8 chiffres avec espaces', () => {
    expect(normalizeTunisianPhone('22 333 444')).toBe('21622333444');
  });

  it('retire le 0 initial et ajoute 216', () => {
    expect(normalizeTunisianPhone('022 333 444')).toBe('21622333444');
  });

  it('conserve le préfixe 216 et retire le + ou 00', () => {
    expect(normalizeTunisianPhone('+216 22 333 444')).toBe('21622333444');
    expect(normalizeTunisianPhone('0021622333444')).toBe('21622333444');
  });

  it('retourne null pour un numéro absent ou invalide', () => {
    expect(normalizeTunisianPhone('')).toBeNull();
    expect(normalizeTunisianPhone(null)).toBeNull();
    expect(normalizeTunisianPhone('12345')).toBeNull();
    expect(normalizeTunisianPhone('abc')).toBeNull();
  });
});

describe('buildParentAbsenceWhatsAppUrl', () => {
  it('génère une URL wa.me avec uniquement le prénom encodé', () => {
    const url = buildParentAbsenceWhatsAppUrl({
      firstName: 'Youssef Ben Ali',
      subjectName: 'Mathématiques',
      sessionDate: '2026-12-12',
      parentPhone: '022 333 444',
    });

    expect(url).not.toBeNull();
    expect(url?.startsWith('https://wa.me/21622333444?text=')).toBe(true);
    const decoded = decodeURIComponent(url!.split('?text=')[1]);
    expect(decoded).toBe(
      'Bonjour Madame, Monsieur, Youssef était absent(e) à la séance de Mathématiques du 2026-12-12. Pouvez-vous nous indiquer le motif ? Cordialement.'
    );
    expect(decoded).not.toContain('Ben Ali');
  });

  it('retourne null si le numéro du parent est invalide', () => {
    expect(
      buildParentAbsenceWhatsAppUrl({
        firstName: 'Youssef',
        subjectName: 'Mathématiques',
        sessionDate: '2026-12-12',
        parentPhone: '',
      })
    ).toBeNull();
  });
});
