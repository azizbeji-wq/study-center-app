export interface TeacherScheduleSlot {
  id?: number;
  day?: string;
  time?: string;
  subject?: string;
  group_name?: string;
  room?: string;
  level?: string;
}

const FRENCH_DAYS: Record<number, string> = {
  0: 'Dimanche',
  1: 'Lundi',
  2: 'Mardi',
  3: 'Mercredi',
  4: 'Jeudi',
  5: 'Vendredi',
  6: 'Samedi',
};

/**
 * Convertit un créneau horaire (ex. "08:00 - 10:00", "14h30 à 16h30")
 * en minutes depuis minuit. Retourne null si le format est invalide.
 */
export function parseScheduleTimeRange(
  timeStr?: string
): { start: number; end: number } | null {
  if (!timeStr || !timeStr.trim()) return null;
  const parts = timeStr.split(/[-–àa]/).map((p) => p.trim()).filter(Boolean);
  if (parts.length === 0) return null;

  const toMinutes = (raw: string): number | null => {
    const match = raw.match(/(\d{1,2})[h:]?(\d{2})?/i);
    if (!match) return null;
    const hours = parseInt(match[1], 10);
    const minutes = match[2] ? parseInt(match[2], 10) : 0;
    if (hours < 0 || hours > 23 || minutes < 0 || minutes > 59) return null;
    return hours * 60 + minutes;
  };

  const start = toMinutes(parts[0]);
  if (start === null) return null;

  const end = parts[1] ? toMinutes(parts[1]) : start + 120;
  if (end === null || end <= start) return { start, end: start + 120 };

  return { start, end };
}

/**
 * Retourne la séance en cours, sinon la prochaine séance débutant
 * dans les `windowMinutes` minutes à venir (30 min par défaut).
 */
export function findCurrentOrUpcomingSession(
  schedule: TeacherScheduleSlot[],
  now: Date = new Date(),
  windowMinutes = 30
): TeacherScheduleSlot | null {
  if (!Array.isArray(schedule) || schedule.length === 0) return null;

  const todayName = FRENCH_DAYS[now.getDay()]?.toLowerCase();
  if (!todayName) return null;

  const todaySlots = schedule.filter(
    (slot) => (slot.day || '').trim().toLowerCase() === todayName
  );
  if (todaySlots.length === 0) return null;

  const currentMinutes = now.getHours() * 60 + now.getMinutes();

  // 1. Priorité absolue : séance en cours
  for (const slot of todaySlots) {
    const range = parseScheduleTimeRange(slot.time);
    if (!range) continue;
    if (currentMinutes >= range.start && currentMinutes <= range.end) {
      return slot;
    }
  }

  // 2. Sinon : séance à venir la plus proche dans la fenêtre de 30 minutes
  let bestSlot: TeacherScheduleSlot | null = null;
  let bestDelta = Infinity;

  for (const slot of todaySlots) {
    const range = parseScheduleTimeRange(slot.time);
    if (!range) continue;
    const delta = range.start - currentMinutes;
    if (delta > 0 && delta <= windowMinutes && delta < bestDelta) {
      bestDelta = delta;
      bestSlot = slot;
    }
  }

  return bestSlot;
}

/**
 * Formate une date locale au format YYYY-MM-DD (sans décalage UTC).
 */
export function formatLocalDateISO(date: Date = new Date()): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}
