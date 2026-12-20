<template>
  <div
    v-if="isOpen"
    role="dialog"
    aria-modal="true"
    aria-label="Finaliser la demande d'accès Facebook"
    @click.self="$emit('close')"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
  >
    <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-md overflow-hidden">
      <!-- En-tête -->
      <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-[#EEF4FF]">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-[#1877F2] text-white flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.026 4.388 11.02 10.125 11.927v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.235 2.686.235v2.97h-1.514c-1.49 0-1.955.93-1.955 1.886v2.268h3.328l-.532 3.49h-2.796V24C19.612 23.093 24 18.099 24 12.073z" />
            </svg>
          </div>
          <div>
            <h3 class="text-sm font-bold text-gray-900">Demande d'accès Facebook</h3>
            <p class="text-[11px] text-[#1877F2] font-medium">Complétez votre inscription</p>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          aria-label="Fermer"
          class="p-1.5 text-gray-400 hover:text-gray-700 rounded-lg hover:bg-white/70 cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div class="p-5 space-y-4">
        <div
          v-if="errorMessage"
          role="alert"
          class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-xs font-semibold flex items-start gap-2"
        >
          <AlertCircle class="w-4 h-4 shrink-0 mt-0.5" />
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Formulaire -->
        <form v-if="!submitted && !hasPendingRequest" @submit.prevent="submitRequest" class="space-y-3.5">
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Nom complet *</label>
            <input
              v-model="fullName"
              type="text"
              required
              placeholder="Votre nom complet"
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1877F2]"
            />
          </div>

          <div v-if="profileEmail">
            <label class="block text-xs font-bold text-gray-700 mb-1">Adresse e-mail Facebook</label>
            <input
              :value="profileEmail"
              type="email"
              disabled
              class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-xl text-sm text-gray-600 cursor-not-allowed"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Centre souhaité *</label>
            <select
              v-model="centerId"
              required
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1877F2]"
            >
              <option value="" disabled>Sélectionnez un centre</option>
              <option v-for="center in centers" :key="center.id" :value="center.id">
                {{ center.name }}{{ center.city ? ` (${center.city})` : '' }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Rôle demandé *</label>
            <select
              v-model="requestedRole"
              required
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1877F2]"
            >
              <option value="teacher">Enseignant</option>
              <option value="secretary">Secrétaire</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Téléphone (optionnel)</label>
            <input
              v-model="phone"
              type="tel"
              placeholder="+216 XX XXX XXX"
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1877F2]"
            />
          </div>

          <div class="flex items-center justify-end gap-2 pt-2">
            <button
              type="button"
              @click="$emit('close')"
              class="px-3.5 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
            >
              Annuler
            </button>
            <button
              type="submit"
              :disabled="loading"
              class="px-4 py-2 min-h-[40px] rounded-xl bg-[#1877F2] hover:bg-[#166FE5] disabled:opacity-50 text-white text-xs font-bold transition-colors cursor-pointer"
            >
              {{ loading ? 'Envoi...' : 'Envoyer la demande' }}
            </button>
          </div>
        </form>

        <!-- Écran d'attente de validation -->
        <div v-else class="space-y-4 text-center py-2">
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold">
            <Clock class="w-3.5 h-3.5" />
            <span>Demande en attente de validation</span>
          </div>
          <p class="text-xs text-gray-600 leading-relaxed">
            Votre demande d'accès via Facebook a bien été envoyée. Le directeur du centre doit approuver votre compte avant que vous ne puissiez vous connecter.
          </p>
          <button
            type="button"
            @click="$emit('close')"
            class="w-full min-h-[40px] py-2 px-4 bg-[#4F3F7A] hover:bg-[#403264] text-white text-xs font-bold rounded-xl cursor-pointer"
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
import { AlertCircle, Clock, X } from 'lucide-vue-next';
import api from '../utils/api';

interface CenterOption {
  id: number;
  name: string;
  city?: string | null;
}

const props = defineProps<{
  isOpen: boolean;
  signupToken: string;
  profileName?: string;
  profileEmail?: string | null;
  centers: CenterOption[];
  hasPendingRequest?: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const fullName = ref('');
const centerId = ref<string | number>('');
const requestedRole = ref<'teacher' | 'secretary'>('teacher');
const phone = ref('');
const loading = ref(false);
const errorMessage = ref('');
const submitted = ref(false);

watch(() => props.isOpen, (open) => {
  if (open) {
    fullName.value = props.profileName || '';
    centerId.value = props.centers[0]?.id ?? '';
    requestedRole.value = 'teacher';
    phone.value = '';
    errorMessage.value = '';
    submitted.value = false;
  }
});

async function submitRequest() {
  loading.value = true;
  errorMessage.value = '';
  try {
    await api.post('/api/auth/social/request-access', {
      signup_token: props.signupToken,
      center_id: Number(centerId.value),
      requested_role: requestedRole.value,
      full_name: fullName.value,
      phone: phone.value || null,
    });
    submitted.value = true;
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible d\'envoyer la demande d\'accès.';
  } finally {
    loading.value = false;
  }
}
</script>
