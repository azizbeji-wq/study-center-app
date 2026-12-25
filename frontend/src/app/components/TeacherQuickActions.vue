<template>
  <section
    v-if="visibleActions.length > 0"
    aria-labelledby="teacher-quick-actions-heading"
    class="rounded-2xl bg-[#F4F5F1] border border-[#1F3A33]/12 p-4 sm:p-5"
  >
    <div class="flex items-center justify-between gap-2 mb-3.5">
      <h3
        id="teacher-quick-actions-heading"
        class="text-sm font-bold text-[#1F3A33] tracking-tight"
      >
        Actions rapides
      </h3>
      <span class="text-xs font-medium text-[#1F3A33]/65">
        {{ visibleActions.length }} raccourci{{ visibleActions.length > 1 ? 's' : '' }}
      </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
      <button
        v-for="action in visibleActions"
        :key="action.id"
        type="button"
        :disabled="action.disabled"
        :aria-describedby="action.disabled && action.disabledReason ? `qa-reason-${action.id}` : undefined"
        @click="handleAction(action)"
        :class="[
          'group min-h-[44px] h-full w-full text-left rounded-xl p-3.5 sm:p-4 border transition-all duration-150 flex flex-col items-start gap-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F5F1]',
          action.disabled
            ? 'bg-[#F4F1E8]/70 border-[#1F3A33]/15 text-[#1F3A33]/60 opacity-75 cursor-not-allowed'
            : action.tone === 'primary'
              ? 'bg-[#1F3A33] border-[#1F3A33] text-[#F4F1E8] hover:bg-[#182f29] cursor-pointer'
              : 'bg-[#F4F1E8] border-[#1F3A33]/15 text-[#1F3A33] hover:bg-white hover:border-[#1F3A33]/40 cursor-pointer'
        ]"
      >
        <span
          :class="[
            'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 transition-colors',
            action.disabled
              ? 'bg-[#1F3A33]/10 text-[#1F3A33]/50'
              : action.tone === 'primary'
                ? 'bg-[#F2C94C] text-[#1F3A33]'
                : 'bg-[#1F3A33]/10 text-[#1F3A33] group-hover:bg-[#F2C94C] group-hover:text-[#1F3A33]'
          ]"
        >
          <component
            :is="action.icon"
            class="w-5 h-5"
            aria-hidden="true"
          />
        </span>

        <span class="flex flex-col gap-0.5 min-w-0">
          <span
            :class="[
              'text-sm font-bold leading-snug',
              !action.disabled && action.tone === 'primary' ? 'text-[#F4F1E8]' : 'text-[#1F3A33]'
            ]"
          >
            {{ action.title }}
          </span>
          <span
            :class="[
              'text-xs leading-relaxed',
              !action.disabled && action.tone === 'primary' ? 'text-[#F4F1E8]/80' : 'text-[#1F3A33]/75'
            ]"
          >
            {{ action.description }}
          </span>
          <span
            v-if="action.disabled && action.disabledReason"
            :id="`qa-reason-${action.id}`"
            class="text-xs font-semibold text-[#1F3A33] bg-[#F2C94C]/40 rounded-md px-2 py-1 mt-1"
          >
            {{ action.disabledReason }}
          </span>
        </span>
      </button>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, type Component } from 'vue';
import { Calendar, Search, UserCheck, Users } from 'lucide-vue-next';

export interface TeacherQuickAction {
  /** Identifiant unique de l'action */
  id: string;
  /** Libellé court avec un verbe d'action */
  title: string;
  /** Courte phrase explicative */
  description: string;
  /** Composant icône SVG (rendu avec aria-hidden="true") */
  icon: Component;
  /** Route ou ancre optionnelle (ex. '#attendance' ou '/teacher/...') */
  route?: string;
  /** Événement optionnel émis vers le parent */
  event?: string;
  /** Permission requise côté utilisateur (ex. 'attendance', 'schedule', 'teacher_portal') */
  permission?: string;
  /** Mise en avant sobre (une seule action primaire recommandée) */
  tone?: 'primary' | 'default';
  /** Désactive l'action si non applicable */
  disabled?: boolean;
  /** Explication affichée lorsque l'action est désactivée */
  disabledReason?: string;
}

const DEFAULT_ACTIONS: TeacherQuickAction[] = [
  {
    id: 'take-attendance',
    title: "Faire l'appel maintenant",
    description: 'Ouvrir la feuille de présence de votre séance.',
    icon: UserCheck,
    event: 'quick-attendance',
    permission: 'attendance',
    tone: 'primary',
  },
  {
    id: 'view-schedule',
    title: 'Consulter le planning',
    description: 'Voir et organiser vos créneaux de la semaine.',
    icon: Calendar,
    event: 'open-schedule',
    permission: 'schedule',
  },
  {
    id: 'manage-groups',
    title: 'Gérer mes groupes',
    description: 'Accéder à vos classes et effectifs.',
    icon: Users,
    event: 'open-groups',
    permission: 'teacher_portal',
  },
  {
    id: 'search-student',
    title: 'Rechercher un élève',
    description: 'Trouver rapidement un élève (touche /).',
    icon: Search,
    event: 'open-search',
    permission: 'teacher_portal',
  },
];

const props = withDefaults(
  defineProps<{
    actions?: TeacherQuickAction[];
    /** Liste des permissions effectives de l'utilisateur connecté */
    permissions?: string[];
    /** Si vrai, toutes les actions sont visibles (ex. directeur) */
    isDirector?: boolean;
  }>(),
  {
    actions: undefined,
    permissions: undefined,
    isDirector: false,
  }
);

const emit = defineEmits<{
  (e: 'action', action: TeacherQuickAction): void;
  (e: 'navigate', route: string): void;
}>();

const visibleActions = computed(() => {
  const source = props.actions ?? DEFAULT_ACTIONS;
  return source.filter((action) => {
    if (!action.permission) return true;
    if (props.isDirector) return true;
    if (!props.permissions) return true;
    return props.permissions.includes(action.permission);
  });
});

function handleAction(action: TeacherQuickAction) {
  if (action.disabled) return;
  emit('action', action);

  if (action.route) {
    emit('navigate', action.route);
    if (action.route.startsWith('#')) {
      window.location.hash = action.route;
    }
  }
}
</script>
