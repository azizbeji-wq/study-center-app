import { describe, expect, it } from 'vitest';
import {
  findCurrentOrUpcomingSession,
  formatLocalDateISO,
  parseScheduleTimeRange,
  type TeacherScheduleSlot,
} from '../app/utils/teacherQuickAttendance';

describe('parseScheduleTimeRange', () => {
  it('parse un créneau standard HH:MM - HH:MM', () => {
    expect(parseScheduleTimeRange('08:00 - 10:00')).toEqual({ start: 480, end: 600 });
  });

  it('parse un créneau au format français 14h30 à 16h30', () => {
    expect(parseScheduleTimeRange('14h30 à 16h30')).toEqual({ start: 870, end: 990 });
  });

  it('retourne null pour une chaîne vide ou invalide', () => {
    expect(parseScheduleTimeRange('')).toBeNull();
    expect(parseScheduleTimeRange('invalide')).toBeNull();
  });
});

describe('findCurrentOrUpcomingSession', () => {
  // Lundi 2026-12-14
  const monday = (h: number, m: number) => new Date(2026, 11, 14, h, m, 0);

  const schedule: TeacherScheduleSlot[] = [
    { id: 1, day: 'Lundi', time: '08:00 - 10:00', subject: 'Mathématiques', group_name: 'Bac Math A' },
    { id: 2, day: 'Lundi', time: '14:00 - 16:00', subject: 'Physique', group_name: 'Bac Sc B' },
    { id: 3, day: 'Lundi', time: '14:20 - 16:20', subject: 'Chimie', group_name: 'Bac Sc C' },
    { id: 4, day: 'Mardi', time: '10:00 - 12:00', subject: 'SVT', group_name: '3ème Sc' },
  ];

  it('retourne la séance en cours en priorité', () => {
    const slot = findCurrentOrUpcomingSession(schedule, monday(9, 15));
    expect(slot?.id).toBe(1);
    expect(slot?.group_name).toBe('Bac Math A');
  });

  it('retourne la séance à venir la plus proche dans les 30 minutes', () => {
    const slot = findCurrentOrUpcomingSession(schedule, monday(13, 35));
    expect(slot?.id).toBe(2);
    expect(slot?.group_name).toBe('Bac Sc B');
  });

  it('retourne null si la prochaine séance est à plus de 30 minutes', () => {
    expect(findCurrentOrUpcomingSession(schedule, monday(13, 29))).toBeNull();
  });

  it('retourne null après la fin de la dernière séance du jour', () => {
    expect(findCurrentOrUpcomingSession(schedule, monday(18, 0))).toBeNull();
  });

  it('ignore les séances des autres jours', () => {
    // Mercredi 2026-12-16
    expect(findCurrentOrUpcomingSession(schedule, new Date(2026, 11, 16, 10, 0))).toBeNull();
  });
});

describe('formatLocalDateISO', () => {
  it('formate la date locale en YYYY-MM-DD', () => {
    expect(formatLocalDateISO(new Date(2026, 0, 5, 23, 59))).toBe('2026-01-05');
  });
});
