import { parseScheduleTimeRange, type TeacherScheduleSlot } from './teacherQuickAttendance';

const FRENCH_DAYS: Record<number, string> = {
  0: 'Dimanche',
  1: 'Lundi',
  2: 'Mardi',
  3: 'Mercredi',
  4: 'Jeudi',
  5: 'Vendredi',
  6: 'Samedi',
};

const MAX_PROMPT_LENGTH = 1000;

export interface SessionPrepInput {
  subject?: string | null;
  groupName?: string | null;
  level?: string | null;
}

/**
 * Trouve la prochaine séance de l'enseignant sur les 7 prochains jours.
 * Aujourd'hui : séance en cours ou la plus proche à venir.
 * Jours suivants : première séance de la journée.
 */
export function findNextTeacherSession(
  schedule: TeacherScheduleSlot[],
  now: Date = new Date()
): TeacherScheduleSlot | null {
  if (!Array.isArray(schedule) || schedule.length === 0) return null;

  const currentMinutes = now.getHours() * 60 + now.getMinutes();

  for (let offset = 0; offset < 7; offset++) {
    const dayDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() + offset);
    const dayName = FRENCH_DAYS[dayDate.getDay()]?.toLowerCase();
    if (!dayName) continue;

    const slotsForDay = schedule
      .filter((slot) => (slot.day || '').trim().toLowerCase() === dayName)
      .map((slot) => ({ slot, range: parseScheduleTimeRange(slot.time) }))
      .sort((a, b) => (a.range?.start ?? 9999) - (b.range?.start ?? 9999));

    if (offset === 0) {
      const candidate = slotsForDay.find(({ range }) => {
        if (!range) return true;
        return range.end >= currentMinutes;
      });
      if (candidate) return candidate.slot;
    } else if (slotsForDay.length > 0) {
      return slotsForDay[0].slot;
    }
  }

  return schedule[0] ?? null;
}

/**
 * Construit une demande pédagogique préremplie pour l'assistant IA.
 * Ne transmet JAMAIS de noms d'élèves ni de numéros de téléphone.
 */
export function buildSessionPrepPrompt(input: SessionPrepInput): string {
  const subject = (input.subject || 'la matière').trim();
  const groupName = (input.groupName || 'principal').trim();
  const level = (input.level || 'général').trim();

  const prompt = `Prépare un déroulé de séance de ${subject} pour le groupe ${groupName} (niveau ${level}) : objectifs, 3 exercices progressifs avec corrigés, et un court devoir.`;

  return prompt.slice(0, MAX_PROMPT_LENGTH);
}
