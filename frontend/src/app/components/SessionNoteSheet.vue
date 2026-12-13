<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="session-note-title"
    @click.self="close"
  >
    <div
      class="w-full sm:max-w-lg bg-[#F4F5F1] rounded-t-2xl sm:rounded-2xl border border-[#1F3A33]/15 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]"
    >
      <!-- En-tête -->
      <div class="px-5 py-4 bg-[#1F3A33] text-[#F4F1E8] flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-9 h-9 rounded-lg bg-[#F2C94C] text-[#1F3A33] flex items-center justify-center shrink-0">
            <NotebookPen class="w-5 h-5" aria-hidden="true" />
          </span>
          <div class="min-w-0">
            <h2 id="session-note-title" class="text-base font-bold leading-tight truncate">
              Noter la séance
            </h2>
            <p class="text-xs text-[#F4F1E8]/80 mt-0.5">
              Compte rendu rapide pour vos groupes
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="close"
          class="min-h-[44px] min-w-[44px] -mr-2 rounded-xl flex items-center justify-center text-[#F4F1E8]/80 hover:text-[#F4F1E8] hover:bg-white/10 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F2C94C]"
          aria-label="Fermer"
        >
          <X class="w-5 h-5" aria-hidden="true" />
        </button>
      </div>

      <!-- Corps -->
      <form @submit.prevent="saveNote" class="p-5 space-y-4 overflow-y-auto">
        <!-- Message de confirmation -->
        <div
          v-if="successMessage"
          role="status"
          class="rounded-xl bg-[#F4F1E8] border border-[#1F3A33]/25 px-3.5 py-2.5 text-xs font-semibold text-[#1F3A33] flex items-center gap-2"
        >
          <CheckCircle2 class="w-4 h-4 shrink-0 text-[#1F3A33]" aria-hidden="true" />
          <span>{{ successMessage }}</span>
        </div>

        <!-- Message d'erreur -->
        <div
          v-if="errorMessage"
          role="alert"
          class="rounded-xl bg-red-50 border border-red-300 px-3.5 py-2.5 text-xs font-semibold text-red-900 flex items-center gap-2"
        >
          <AlertCircle class="w-4 h-4 shrink-0 text-red-700" aria-hidden="true" />
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Groupe et date -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="session-note-group" class="block text-xs font-bold text-[#1F3A33] mb-1.5">
              Groupe
            </label>
            <select
              id="session-note-group"
              v-model="selectedGroupId"
              required
              @change="loadNote"
              class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
            >
              <option v-if="groupsWithId.length === 0" value="" disabled>
                Aucun groupe disponible
              </option>
              <option
                v-for="g in groupsWithId"
                :key="g.id"
                :value="g.id"
              >
                {{ g.group_name || g.name }}
              </option>
            </select>
          </div>

          <div>
            <label for="session-note-date" class="block text-xs font-bold text-[#1F3A33] mb-1.5">
              Date de la séance
            </label>
            <input
              id="session-note-date"
              v-model="sessionDate"
              type="date"
              required
              @change="loadNote"
              class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
            />
          </div>
        </div>

        <!-- Champ 1 : Ce qui a été fait -->
        <div>
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="session-note-summary" class="text-xs font-bold text-[#1F3A33]">
              Ce qui a été fait <span class="text-red-600">*</span>
            </label>
            <span
              class="text-[11px] font-medium tabular-nums"
              :class="summary.length > SUMMARY_MAX ? 'text-red-700 font-bold' : 'text-[#1F3A33]/65'"
            >
              {{ summary.length }} / {{ SUMMARY_MAX }}
            </span>
          </div>
          <textarea
            id="session-note-summary"
            v-model="summary"
            required
            rows="4"
            :maxlength="SUMMARY_MAX"
            placeholder="Notions abordées, exercices corrigés..."
            class="w-full px-3.5 py-2.5 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] placeholder:text-[#1F3A33]/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] resize-none"
          ></textarea>
        </div>

        <!-- Champ 2 : Devoirs ou suite -->
        <div>
          <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="session-note-homework" class="text-xs font-bold text-[#1F3A33]">
              Devoirs ou suite
            </label>
            <span
              class="text-[11px] font-medium tabular-nums"
              :class="homework.length > HOMEWORK_MAX ? 'text-red-700 font-bold' : 'text-[#1F3A33]/65'"
            >
              {{ homework.length }} / {{ HOMEWORK_MAX }}
            </span>
          </div>
          <textarea
            id="session-note-homework"
            v-model="homework"
            rows="2"
            :maxlength="HOMEWORK_MAX"
            placeholder="Exercices à faire, rappel pour la prochaine séance..."
            class="w-full px-3.5 py-2.5 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] placeholder:text-[#1F3A33]/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] resize-none"
          ></textarea>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-[#1F3A33]/10">
          <button
            type="button"
            @click="close"
            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1F3A33]/20 bg-[#F4F1E8] text-[#1F3A33] text-sm font-semibold hover:bg-white cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
          >
            Fermer
          </button>
          <button
            type="submit"
            :disabled="saving || loading || !selectedGroupId"
            class="min-h-[44px] px-5 py-2 rounded-xl bg-[#1F3A33] hover:bg-[#182f29] disabled:opacity-50 text-[#F4F1E8] text-sm font-bold flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F5F1]"
          >
            <Loader2 v-if="saving" class="w-4 h-4 animate-spin" aria-hidden="true" />
            <Save v-else class="w-4 h-4" aria-hidden="true" />
            <span>{{ saving ? 'Enregistrement...' : 'Enregistrer' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { AlertCircle, CheckCircle2, Loader2, NotebookPen, Save, X } from 'lucide-vue-next';
import api from '../utils/api';
import { formatLocalDateISO } from '../utils/teacherQuickAttendance';

const SUMMARY_MAX = 1000;
const HOMEWORK_MAX = 500;
const HTML_TAG_PATTERN = /<[^>]*>/;

interface GroupOption {
  id?: number;
  name?: string;
  group_name?: string;
}

const props = defineProps<{
  isOpen: boolean;
  groups: GroupOption[];
  initialGroupId?: number | null;
  initialDate?: string;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'saved', note: any): void;
}>();

const groupsWithId = computed(() =>
  props.groups.filter((g): g is GroupOption & { id: number } => typeof g.id === 'number' && g.id > 0)
);

const selectedGroupId = ref<number | ''>('');
const sessionDate = ref(props.initialDate || formatLocalDateISO());
const summary = ref('');
const homework = ref('');
const loading = ref(false);
const saving = ref(false);
const successMessage = ref('');
const errorMessage = ref('');

function close() {
  emit('close');
}

async function loadNote() {
  if (!selectedGroupId.value || !sessionDate.value) return;

  loading.value = true;
  errorMessage.value = '';
  successMessage.value = '';

  try {
    const res = await api.get('/api/session-notes', {
      params: {
        group_id: selectedGroupId.value,
        date: sessionDate.value,
      },
    });
    const note = res.data?.note;
    summary.value = note?.summary ?? '';
    homework.value = note?.homework ?? '';
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger le compte rendu.';
  } finally {
    loading.value = false;
  }
}

async function saveNote() {
  errorMessage.value = '';
  successMessage.value = '';

  const trimmedSummary = summary.value.trim();
  const trimmedHomework = homework.value.trim();

  if (!trimmedSummary) {
    errorMessage.value = 'Veuillez indiquer ce qui a été fait.';
    return;
  }
  if (trimmedSummary.length > SUMMARY_MAX || trimmedHomework.length > HOMEWORK_MAX) {
    errorMessage.value = 'La limite de caractères est dépassée.';
    return;
  }
  if (HTML_TAG_PATTERN.test(trimmedSummary) || HTML_TAG_PATTERN.test(trimmedHomework)) {
    errorMessage.value = 'Les balises HTML ne sont pas autorisées.';
    return;
  }

  saving.value = true;
  try {
    const res = await api.put('/api/session-notes', {
      group_id: selectedGroupId.value,
      session_date: sessionDate.value,
      summary: trimmedSummary,
      homework: trimmedHomework || null,
    });
    summary.value = res.data?.note?.summary ?? trimmedSummary;
    homework.value = res.data?.note?.homework ?? '';
    successMessage.value = res.data?.message || 'Compte rendu de séance enregistré.';
    emit('saved', res.data?.note);
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Erreur lors de l\'enregistrement.';
  } finally {
    saving.value = false;
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (!open) return;
    successMessage.value = '';
    errorMessage.value = '';
    sessionDate.value = props.initialDate || formatLocalDateISO();

    const preferredId =
      props.initialGroupId && groupsWithId.value.some((g) => g.id === props.initialGroupId)
        ? props.initialGroupId
        : groupsWithId.value[0]?.id ?? '';

    selectedGroupId.value = preferredId;
    if (preferredId) {
      loadNote();
    } else {
      summary.value = '';
      homework.value = '';
    }
  }
);
</script>
