<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="session-prep-title"
    @click.self="emit('close')"
  >
    <div
      class="w-full sm:max-w-2xl bg-[#F4F5F1] rounded-t-2xl sm:rounded-2xl border border-[#1F3A33]/15 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]"
    >
      <div class="px-5 py-4 bg-[#1F3A33] text-[#F4F1E8] flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-9 h-9 rounded-lg bg-[#F2C94C] text-[#1F3A33] flex items-center justify-center shrink-0">
            <Sparkles class="w-5 h-5" aria-hidden="true" />
          </span>
          <div class="min-w-0">
            <h2 id="session-prep-title" class="text-base font-bold leading-tight truncate">
              Préparer ma prochaine séance
            </h2>
            <p class="text-xs text-[#F4F1E8]/80 mt-0.5 truncate">
              {{ subtitleText }}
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

      <div class="p-5 space-y-4 overflow-y-auto">
        <p class="text-xs text-[#1F3A33]/80 bg-[#F4F1E8] border border-[#1F3A33]/15 rounded-xl px-3.5 py-2.5">
          Modifiez la demande si besoin avant l'envoi. Aucun nom d'élève ni numéro de téléphone n'est transmis.
        </p>

        <form @submit.prevent="askAssistant" class="space-y-3">
          <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <label for="session-prep-prompt" class="text-xs font-bold text-[#1F3A33]">
                Demande à l'assistant
              </label>
              <span class="text-[11px] font-medium tabular-nums text-[#1F3A33]/65">
                {{ promptText.length }} / {{ MAX_LEN }}
              </span>
            </div>
            <textarea
              id="session-prep-prompt"
              v-model="promptText"
              required
              rows="4"
              :maxlength="MAX_LEN"
              class="w-full px-3.5 py-2.5 text-sm bg-white border border-[#1F3A33]/20 rounded-xl text-[#1F3A33] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] resize-none"
            ></textarea>
          </div>

          <div class="flex items-center justify-end gap-2.5">
            <button
              type="button"
              @click="emit('close')"
              class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1F3A33]/20 bg-[#F4F1E8] text-[#1F3A33] text-sm font-semibold hover:bg-white cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
            >
              Fermer
            </button>
            <button
              type="submit"
              :disabled="loading || !promptText.trim()"
              class="min-h-[44px] px-5 py-2 rounded-xl bg-[#1F3A33] hover:bg-[#182f29] disabled:opacity-50 text-[#F4F1E8] text-sm font-bold inline-flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F5F1]"
            >
              <Loader2 v-if="loading" class="w-4 h-4 animate-spin" aria-hidden="true" />
              <Send v-else class="w-4 h-4" aria-hidden="true" />
              <span>{{ loading ? 'Génération...' : "Envoyer à l'assistant" }}</span>
            </button>
          </div>
        </form>

        <!-- État indisponible (non bloquant) -->
        <div
          v-if="unavailable"
          role="alert"
          class="rounded-xl bg-[#F4F1E8] border border-[#F2C94C] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <p class="text-sm font-semibold text-[#1F3A33]">
            L'assistant est indisponible pour le moment.
          </p>
          <button
            type="button"
            @click="askAssistant"
            class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1F3A33] hover:bg-[#182f29] text-[#F4F1E8] text-xs font-bold shrink-0 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
          >
            Réessayer
          </button>
        </div>

        <!-- Réponse de l'assistant -->
        <div
          v-if="reply"
          class="rounded-xl bg-white border border-[#1F3A33]/15 p-4 space-y-3"
        >
          <div class="text-sm text-[#1F3A33] whitespace-pre-wrap leading-relaxed">{{ reply }}</div>

          <div class="flex items-center justify-end pt-2 border-t border-[#1F3A33]/10">
            <button
              type="button"
              @click="copyReply"
              class="min-h-[44px] px-4 py-2 rounded-xl bg-[#F4F1E8] hover:bg-[#F2C94C]/40 border border-[#1F3A33]/20 text-[#1F3A33] text-xs font-bold inline-flex items-center gap-2 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
            >
              <Check v-if="copied" class="w-4 h-4" aria-hidden="true" />
              <Copy v-else class="w-4 h-4" aria-hidden="true" />
              <span>{{ copied ? 'Copié' : 'Copier' }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Check, Copy, Loader2, Send, Sparkles, X } from 'lucide-vue-next';
import api from '../utils/api';
import { buildSessionPrepPrompt } from '../utils/sessionPrepPrompt';
import type { TeacherScheduleSlot } from '../utils/teacherQuickAttendance';

const MAX_LEN = 1000;

const props = defineProps<{
  isOpen: boolean;
  session: TeacherScheduleSlot | null;
  fallbackGroup?: { group_name?: string; name?: string; level?: string; subjects?: string[] } | null;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const promptText = ref('');
const loading = ref(false);
const unavailable = ref(false);
const reply = ref('');
const copied = ref(false);

const resolvedMeta = computed(() => ({
  subject: props.session?.subject || props.fallbackGroup?.subjects?.[0] || 'la matière',
  groupName: props.session?.group_name || props.fallbackGroup?.group_name || props.fallbackGroup?.name || 'principal',
  level: props.session?.level || props.fallbackGroup?.level || 'général',
}));

const subtitleText = computed(() => {
  const { subject, groupName, level } = resolvedMeta.value;
  return `${subject} • ${groupName} (${level})`;
});

async function askAssistant() {
  const trimmed = promptText.value.trim();
  if (!trimmed) return;

  loading.value = true;
  unavailable.value = false;
  copied.value = false;

  try {
    const res = await api.post('/api/ai/ask', {
      message: trimmed,
      context: {
        subject: resolvedMeta.value.subject,
        level: resolvedMeta.value.level,
      },
    });
    const text = res.data?.reply || res.data?.message || res.data?.response || '';
    if (!text) {
      unavailable.value = true;
      return;
    }
    reply.value = String(text);
  } catch {
    unavailable.value = true;
  } finally {
    loading.value = false;
  }
}

async function copyReply() {
  if (!reply.value) return;
  try {
    await navigator.clipboard.writeText(reply.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    // Silencieux si le presse-papier n'est pas disponible
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (!open) return;
    unavailable.value = false;
    reply.value = '';
    copied.value = false;
    promptText.value = buildSessionPrepPrompt(resolvedMeta.value);
  }
);
</script>
