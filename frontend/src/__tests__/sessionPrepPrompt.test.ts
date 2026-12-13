import { describe, expect, it } from 'vitest';
import {
  buildSessionPrepPrompt,
  findNextTeacherSession,
} from '../app/utils/sessionPrepPrompt';
import type { TeacherScheduleSlot } from '../app/utils/teacherQuickAttendance';

describe('buildSessionPrepPrompt', () => {
  it('génère exactement le texte pédagogique demandé', () => {
    const prompt = buildSessionPrepPrompt({
      subject: 'Mathématiques',
      groupName: 'Bac Math A',
      level: '4ème Année Bac',
    });

    expect(prompt).toBe(
      'Prépare un déroulé de séance de Mathématiques pour le groupe Bac Math A (niveau 4ème Année Bac) : objectifs, 3 exercices progressifs avec corrigés, et un court devoir.'
    );
  });

  it('ne contient jamais de données personnelles même si des champs supplémentaires sont fournis', () => {
    const unsafePayload = {
      subject: 'Physique',
      groupName: 'Groupe 3ème',
      level: '3ème Année',
      studentName: 'Youssef Ben Ali',
      students: ['Amira Trabelsi', 'Sami Gharbi'],
      phone: '22 333 444',
      parent_phone: '99 888 777',
    } as any;

    const prompt = buildSessionPrepPrompt(unsafePayload);

    expect(prompt).not.toContain('Youssef');
    expect(prompt).not.toContain('Ben Ali');
    expect(prompt).not.toContain('Amira');
    expect(prompt).not.toContain('Sami');
    expect(prompt).not.toContain('22 333 444');
    expect(prompt).not.toContain('99 888 777');
    expect(prompt.length).toBeLessThanOrEqual(1000);
  });
});

describe('findNextTeacherSession', () => {
  const schedule: TeacherScheduleSlot[] = [
    { id: 1, day: 'Lundi', time: '08:00 - 10:00', subject: 'Mathématiques', group_name: 'Bac A', level: 'Bac' },
    { id: 2, day: 'Lundi', time: '16:00 - 18:00', subject: 'Physique', group_name: 'Bac B', level: 'Bac' },
    { id: 3, day: 'Mercredi', time: '10:00 - 12:00', subject: 'SVT', group_name: '3ème A', level: '3ème' },
  ];

  it('trouve la prochaine séance du même jour', () => {
    // Lundi 2026-12-14 à 11:00
    const slot = findNextTeacherSession(schedule, new Date(2026, 11, 14, 11, 0));
    expect(slot?.id).toBe(2);
  });

  it('trouve la séance du jour suivant si la journée est terminée', () => {
    // Lundi 2026-12-14 à 20:00
    const slot = findNextTeacherSession(schedule, new Date(2026, 11, 14, 20, 0));
    expect(slot?.id).toBe(3);
  });
});
