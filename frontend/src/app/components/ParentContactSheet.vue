<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="parent-contact-title"
    @click.self="emit('close')"
  >
    <div
      class="w-full sm:max-w-lg bg-[#F4F5F1] rounded-t-2xl sm:rounded-2xl border border-[#1F3A33]/15 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]"
    >
      <div class="px-5 py-4 bg-[#1F3A33] text-[#F4F1E8] flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <span class="w-9 h-9 rounded-lg bg-[#F2C94C] text-[#1F3A33] flex items-center justify-center shrink-0">
            <MessageCircle class="w-5 h-5" aria-hidden="true" />
          </span>
          <div class="min-w-0">
            <h2 id="parent-contact-title" class="text-base font-bold leading-tight truncate">
              Prévenir un parent
            </h2>
            <p class="text-xs text-[#F4F1E8]/80 mt-0.5">
              Absences et retards de la dernière séance{{ sessionDate ? ` (${sessionDate})` : '' }}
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
          Aucun message n'est envoyé automatiquement : vous appuyez vous-même sur « Envoyer » dans WhatsApp.
        </p>

        <div v-if="loading" class="py-10 text-center text-xs font-semibold text-[#1F3A33]/70">
          Chargement des absences...
        </div>

        <div
          v-else-if="errorMessage"
          role="alert"
          class="rounded-xl bg-red-50 border border-red-300 px-3.5 py-2.5 text-xs font-semibold text-red-900"
        >
          {{ errorMessage }}
        </div>

        <div
          v-else-if="absences.length === 0"
          class="py-8 text-center rounded-xl bg-[#F4F1E8] border border-[#1F3A33]/12 px-4 space-y-1"
        >
          <p class="text-sm font-bold text-[#1F3A33]">Aucun absent ni retard</p>
          <p class="text-xs text-[#1F3A33]/70">
            Tous les élèves étaient présents lors de votre dernière séance enregistrée.
          </p>
        </div>

        <ul v-else class="space-y-2.5">
          <li
            v-for="item in absences"
            :key="`${item.student_id}-${item.session_date}-${item.group_name}`"
            class="rounded-xl bg-[#F4F1E8] border border-[#1F3A33]/15 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-bold text-[#1F3A33]">{{ item.first_name }}</span>
                <span
                  :class="[
                    'text-[11px] font-bold px-2 py-0.5 rounded-full',
                    item.status === 'absent'
                      ? 'bg-red-100 text-red-900 border border-red-200'
                      : 'bg-[#F2C94C] text-[#1F3A33]'
                  ]"
                >
                  {{ item.status === 'absent' ? 'Absent' : 'En retard' }}
                </span>
              </div>
              <p class="text-xs text-[#1F3A33]/75 mt-0.5">
                {{ item.group_name }} • {{ item.subject_name }}
              </p>
            </div>

            <a
              v-if="whatsappUrlFor(item)"
              :href="whatsappUrlFor(item)!"
              target="_blank"
              rel="noopener noreferrer"
              class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1F3A33] hover:bg-[#182f29] text-[#F4F1E8] text-xs font-bold inline-flex items-center justify-center gap-2 shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F1E8]"
            >
              <MessageCircle class="w-4 h-4" aria-hidden="true" />
              <span>Écrire au parent</span>
            </a>

            <button
              v-else
              type="button"
              disabled
              class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#1F3A33]/10 text-[#1F3A33]/65 text-xs font-semibold inline-flex items-center justify-center shrink-0 cursor-not-allowed"
            >
              Numéro du parent manquant
            </button>
          </li>
        </ul>

        <div class="flex justify-end pt-2 border-t border-[#1F3A33]/10">
          <button
            type="button"
            @click="emit('close')"
            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1F3A33]/20 bg-[#F4F1E8] text-[#1F3A33] text-sm font-semibold hover:bg-white cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33]"
          >
            Fermer
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { MessageCircle, X } from 'lucide-vue-next';
import api from '../utils/api';
import { buildParentAbsenceWhatsAppUrl } from '../utils/tunisianPhone';

interface AbsenceItem {
  student_id: number;
  first_name: string;
  group_name: string;
  subject_name: string;
  session_date: string;
  status: 'absent' | 'late';
  parent_phone?: string | null;
}

const props = defineProps<{
  isOpen: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const loading = ref(false);
const errorMessage = ref('');
const sessionDate = ref<string | null>(null);
const absences = ref<AbsenceItem[]>([]);

function whatsappUrlFor(item: AbsenceItem): string | null {
  return buildParentAbsenceWhatsAppUrl({
    firstName: item.first_name,
    subjectName: item.subject_name,
    sessionDate: item.session_date,
    parentPhone: item.parent_phone,
  });
}

async function fetchAbsences() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get('/api/teacher/last-session-absences');
    sessionDate.value = res.data?.session_date || null;
    absences.value = res.data?.absences || [];
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger les absences.';
  } finally {
    loading.value = false;
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      fetchAbsences();
    }
  }
);
</script>
