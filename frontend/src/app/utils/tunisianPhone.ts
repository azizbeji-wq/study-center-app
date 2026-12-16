/**
 * Normalise un numéro tunisien vers le format international sans "+" ni espaces (ex. 21622333444).
 * Retourne null si le numéro est absent ou invalide.
 */
export function normalizeTunisianPhone(raw?: string | null): string | null {
  if (!raw) return null;

  // Retire espaces, tirets, points, parenthèses et préfixe "+"
  let digits = raw.replace(/[\s\-().+]/g, '');
  if (!/^\d+$/.test(digits)) return null;

  // Retire le préfixe international 00
  if (digits.startsWith('00')) {
    digits = digits.slice(2);
  }

  // Déjà au format 216XXXXXXXX
  if (digits.startsWith('216') && digits.length === 11) {
    return digits;
  }

  // Format avec 0 initial (0XXXXXXXX)
  if (digits.startsWith('0') && digits.length === 9) {
    return `216${digits.slice(1)}`;
  }

  // Format local à 8 chiffres (XXXXXXXX)
  if (digits.length === 8) {
    return `216${digits}`;
  }

  return null;
}

export interface ParentAbsenceMessageParams {
  firstName: string;
  subjectName: string;
  sessionDate: string;
  parentPhone?: string | null;
}

/**
 * Construit le lien WhatsApp wa.me avec le message préécrit.
 * Ne contient que le prénom de l'élève.
 */
export function buildParentAbsenceWhatsAppUrl(
  params: ParentAbsenceMessageParams
): string | null {
  const normalized = normalizeTunisianPhone(params.parentPhone);
  if (!normalized) return null;

  const firstName = (params.firstName || '').trim().split(/\s+/)[0] || 'votre enfant';
  const subject = (params.subjectName || 'cours').trim();
  const date = (params.sessionDate || '').trim();

  const message = `Bonjour Madame, Monsieur, ${firstName} était absent(e) à la séance de ${subject} du ${date}. Pouvez-vous nous indiquer le motif ? Cordialement.`;

  return `https://wa.me/${normalized}?text=${encodeURIComponent(message)}`;
}
