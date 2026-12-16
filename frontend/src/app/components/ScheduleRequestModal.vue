<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="schedule-request-title"
    @click.self="emit('close')"
  >
    <div
      class="w-full sm:max-w-lg bg-[#F4F5F1] rounded-t-2xl sm:rounded-2xl border border-[#1F3A33]/15 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]"
    >
      <div class="px-5 py-4 bg-[#1F3A33] text-[#F4F1E8] flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-9 h-9 rounded-lg bg-[#F2C94C] text-[#1F3A33] flex items-center justify-center shrink-0">
            <CalendarOff class="w-5 h-5" aria-hidden="true" />
          </span>
          <div class="min-w-0">
            <h2 id="schedule-request-title" class="text-base font-bold leading-tight truncate">
              Signaler un empêchement
            </h2>
            <p class="text-xs text-[#F4F1E8]/80 mt-0.5">
              Demande transmise à la direction
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="emit('close')"
          class="min-h-[44px] min-w-[44px] -mr-2 rounded-xl flex items-center justify-center text-[#F4F1E8]/80 hover:text-[#F4F1E8] hover:bg-white/10 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F2C94C]"
          aria-label="Fermer"
        >
          <X class="w-5 h-5" aria-hidden="true" />
        </button>
      </div>

      <form @submit.prevent="submitRequest" class="p-5 space-y-4 overflow-y-auto">
        <div
          v-if="successMessage"
          role="status"
          class="rounded-xl bg-[#F4F1E8] border border-[#1F3A33]/25 px-3.5 py-2.5 text-xs font-semibold text-[#1F3A33] flex items-center gap-2"
        >
          <CheckCircle2 class="w-4 h-4 shrink-0 text-[#1F3A33]" aria-hidden="true" />
          <span>{{ successMessage }}</span>
        </div>

        <div
          v-if="errorMessage"
          role="alert"
          class="rounded-xl bg-red-50 border border-red-300 px-3.5 py-2.5 text-xs font-semibold text-red-900 flex items-center gap-2"
        >
          <AlertCircle class="w-4 h-4 shrink-0 text-red-700" aria-hidden="true" />
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Choix d'une prochaine séance -->
        <div v-if="upcomingOptions.length > 0">
          <label for="sr-session" class="block text-xs font-bold text-[#1F3A33] mb-1.5">
            Prochaine séance concernée
          </label>
          <select
            id="sr-session"
            v-model="selectedOptionKey"
            required
            class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
          >
            <option
              v-for="opt in upcomingOptions"
              :key="opt.key"
              :value="opt.key"
            >
              {{ opt.label }}
            </option>
          </select>
        </div>

        <!-- Repli si aucun créneau à venir n'est planifié -->
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="sr-group" class="block text-xs font-bold text-[#1F3A33] mb-1.5">
              Groupe
            </label>
            <select
              id="sr-group"
              v-model="fallbackGroupId"
              required
              class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
            >
              <option v-for="g in groupsWithId" :key="g.id" :value="g.id">
                {{ g.group_name || g.name }}
              </option>
            </select>
          </div>
          <div>
            <label for="sr-date" class="block text-xs font-bold text-[#1F3A33] mb-1.5">
              Date
            </label>
            <input
              id="sr-date"
              v-model="fallbackDate"
              type="date"
              required
              class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
            />
          </div>
        </div>

        <!-- Type de demande -->
        <div>
          <label for="sr-type" class="block text-xs font-bold text-[#1F3A33] mb-1.5">
            Type de demande
          </label>
          <select
            id="sr-type"
            v-model="type"
            required
            class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
          >
            <option value="annulation">Annulation</option>
            <option value="report">Report</option>
            <option value="remplacement">Remplacement</option>
          </select>
        </div>

        <!-- Motif court -->
        <div>
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="sr-reason" class="text-xs font-bold text-[#1F3A33]">
              Motif <span class="text-red-600">*</span>
            </label>
            <span class="text-[11px] font-medium tabular-nums text-[#1F3A33]/65">
              {{ reason.length }} / {{ REASON_MAX }}
            </span>
          </div>
          <textarea
            id="sr-reason"
            v-model="reason"
            required
            rows="3"
            :maxlength="REASON_MAX"
            placeholder="Expliquez brièvement la raison..."
            class="w-full px-3.5 py-2.5 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] placeholder:text-[#1F3A33]/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] resize-none"
          ></textarea>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-[#1F3A33]/10">
          <button
            type="button"
            @click="emit('close')"
            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1F3A33]/20 bg-[#F4F1E8] text-[#1F3A33] text-sm font-semibold hover:bg-white cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
          >
            Fermer
          </button>
          <button
            type="submit"
            :disabled="submitting || !canSubmit"
            class="min-h-[44px] px-5 py-2 rounded-xl bg-[#1F3A33] hover:bg-[#182f29] disabled:opacity-50 text-[#F4F1E8] text-sm font-bold flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F5F1]"
          >
            <Loader2 v-if="submitting" class="w-4 h-4 animate-spin" aria-hidden="true" />
            <Send v-else class="w-4 h-4" aria-hidden="true" />
            <span>{{ submitting ? 'Envoi...' : 'Envoyer la demande' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { AlertCircle, CalendarOff, CheckCircle2, Loader2, Send, X } from 'lucide-vue-next';
import api from '../utils/api';
import { formatLocalDateISO, type TeacherScheduleSlot } from '../utils/teacherQuickAttendance';

const REASON_MAX = 300;
const HTML_TAG_PATTERN = /<[^>]*>/;

const FRENCH_DAYS: Record<number, string> = {
  0: 'Dimanche',
  1: 'Lundi',
  2: 'Mardi',
  3: 'Mercredi',
  4: 'Jeudi',
  5: 'Vendredi',
  6: 'Samedi',
};

interface GroupOption {
  id?: number;
  name?: string;
  group_name?: string;
}

interface UpcomingOption {
  key: string;
  groupId: number;
  sessionDate: string;
  label: string;
}

const props = defineProps<{
  isOpen: boolean;
  groups: GroupOption[];
  schedule: TeacherScheduleSlot[];
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'created', request: any): void;
}>();

const groupsWithId = computed(() =>
  props.groups.filter((g): g is GroupOption & { id: number } => typeof g.id === 'number' && g.id > 0)
);

const upcomingOptions = computed<UpcomingOption[]>(() => {
  const options: UpcomingOption[] = [];
  const today = new Date();

  for (let offset = 0; offset < 14; offset++) {
    const d = new Date(today.getFullYear(), today.getMonth(), today.getDate() + offset);
    const dayName = FRENCH_DAYS[d.getDay()]?.toLowerCase();
    const iso = formatLocalDateISO(d);
    const dateLabel = d.toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });

    for (const slot of props.schedule) {
      if ((slot.day || '').trim().toLowerCase() !== dayName) continue;
      if (!slot.group_name) continue;
      const match = groupsWithId.value.find(
        (g) => (g.group_name || g.name) === slot.group_name
      );
      if (!match) continue;
      const key = `${match.id}-${iso}-${slot.time || ''}`;
      options.push({
        key,
        groupId: match.id,
        sessionDate: iso,
        label: `${dateLabel} • ${slot.time || ''} — ${slot.group_name}${slot.subject ? ` (${slot.subject})` : ''}`,
      });
    }
  }

  return options;
});

const selectedOptionKey = ref('');
const fallbackGroupId = ref<number | ''>('');
const fallbackDate = ref(formatLocalDateISO());
const type = ref<'annulation' | 'report' | 'remplacement'>('report');
const reason = ref('');
const submitting = ref(false);
const successMessage = ref('');
const errorMessage = ref('');

const canSubmit = computed(() => {
  if (upcomingOptions.value.length > 0) {
    return Boolean(selectedOptionKey.value);
  }
  return Boolean(fallbackGroupId.value && fallbackDate.value);
});

async function submitRequest() {
  errorMessage.value = '';
  successMessage.value = '';

  const trimmedReason = reason.value.trim();
  if (!trimmedReason) {
    errorMessage.value = 'Veuillez saisir un motif.';
    return;
  }
  if (trimmedReason.length > REASON_MAX || HTML_TAG_PATTERN.test(trimmedReason)) {
    errorMessage.value = 'Motif trop long ou contenant des balises HTML.';
    return;
  }

  let groupId: number | '' = fallbackGroupId.value;
  let sessionDate = fallbackDate.value;

  if (upcomingOptions.value.length > 0) {
    const selected = upcomingOptions.value.find((o) => o.key === selectedOptionKey.value);
    if (!selected) return;
    groupId = selected.groupId;
    sessionDate = selected.sessionDate;
  }

  submitting.value = true;
  try {
    const res = await api.post('/api/schedule-requests', {
      group_id: groupId,
      session_date: sessionDate,
      type: type.value,
      reason: trimmedReason,
    });
    successMessage.value = res.data?.message || 'Demande envoyée.';
    reason.value = '';
    emit('created', res.data?.request);
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || "Impossible d'envoyer la demande.";
  } finally {
    submitting.value = false;
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (!open) return;
    successMessage.value = '';
    errorMessage.value = '';
    type.value = 'report';
    reason.value = '';
    fallbackDate.value = formatLocalDateISO();
    selectedOptionKey.value = upcomingOptions.value[0]?.key || '';
    fallbackGroupId.value = groupsWithId.value[0]?.id ?? '';
  }
);
</script>
