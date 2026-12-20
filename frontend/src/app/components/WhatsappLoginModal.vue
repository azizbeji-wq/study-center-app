<template>
  <div
    v-if="isOpen"
    role="dialog"
    aria-modal="true"
    aria-label="Connexion avec WhatsApp"
    @click.self="handleClose"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
  >
    <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-md overflow-hidden">
      <!-- En-tête -->
      <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-emerald-50/70">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
            <MessageCircle class="w-5 h-5" />
          </div>
          <div>
            <h3 class="text-sm font-bold text-gray-900">Connexion avec WhatsApp</h3>
            <p class="text-[11px] text-emerald-700 font-medium">Vérification rapide &amp; sécurisée</p>
          </div>
        </div>
        <button
          type="button"
          @click="handleClose"
          aria-label="Fermer"
          class="p-1.5 text-gray-400 hover:text-gray-700 rounded-lg hover:bg-white/70 cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div class="p-5 space-y-4">
        <!-- Message d'erreur -->
        <div
          v-if="errorMessage"
          role="alert"
          class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-xs font-semibold flex items-start gap-2"
        >
          <AlertCircle class="w-4 h-4 shrink-0 mt-0.5" />
          <span>{{ errorMessage }}</span>
        </div>

        <!-- ÉTAT 1 : Saisie du numéro -->
        <form v-if="step === 'phone'" @submit.prevent="submitPhone" class="space-y-4">
          <p class="text-xs text-gray-600 leading-relaxed">
            Entrez votre numéro de téléphone tunisien associé à votre compte (ou pour demander un accès).
          </p>
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1.5">Numéro WhatsApp</label>
            <input
              v-model="phone"
              type="tel"
              required
              placeholder="+216 XX XXX XXX"
              class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium text-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-600"
            />
          </div>
          <button
            type="submit"
            :disabled="loading"
            class="w-full min-h-[44px] py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer"
          >
            <span v-if="loading" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span>{{ loading ? 'Vérification...' : 'Continuer' }}</span>
          </button>
        </form>

        <!-- ÉTAT 2 : Vérification via WhatsApp (numéro connu) -->
        <div v-else-if="step === 'verify'" class="space-y-4 text-center">
          <p class="text-xs text-gray-600">
            Envoyez ce code depuis votre WhatsApp pour confirmer votre identité :
          </p>

          <div class="p-4 rounded-2xl bg-emerald-50 border-2 border-dashed border-emerald-300 space-y-1.5">
            <div class="text-2xl sm:text-3xl font-black font-mono tracking-widest text-emerald-900 select-all">
              {{ verificationCode }}
            </div>
            <div class="inline-flex items-center gap-1.5 text-xs font-bold" :class="remainingSeconds <= 30 ? 'text-red-600' : 'text-emerald-700'">
              <Clock class="w-3.5 h-3.5" />
              <span class="font-mono">{{ formattedCountdown }}</span>
            </div>
          </div>

          <a
            :href="waLink"
            target="_blank"
            rel="noopener noreferrer"
            class="w-full min-h-[44px] py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl transition-colors flex items-center justify-center gap-2"
          >
            <MessageCircle class="w-4 h-4" />
            <span>Ouvrir WhatsApp et envoyer le code</span>
          </a>

          <div class="flex items-center justify-center gap-2 text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3">
            <span class="w-3.5 h-3.5 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin shrink-0"></span>
            <span>En attente de confirmation WhatsApp…</span>
          </div>

          <div class="flex items-center justify-between pt-1">
            <button
              type="button"
              @click="resetToPhone"
              class="text-xs font-semibold text-gray-600 hover:text-gray-900 inline-flex items-center gap-1 cursor-pointer"
            >
              <ArrowLeft class="w-3.5 h-3.5" />
              <span>Changer de numéro</span>
            </button>
            <button
              type="button"
              :disabled="loading"
              @click="submitPhone"
              class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer disabled:opacity-50"
            >
              Nouveau code
            </button>
          </div>
        </div>

        <!-- ÉTAT 3 : Demande d'accès (numéro inconnu) -->
        <form v-else-if="step === 'request'" @submit.prevent="submitAccessRequest" class="space-y-3.5">
          <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs">
            Ce numéro (<strong>{{ normalizedPhone }}</strong>) n'est pas encore associé à un compte. Envoyez une demande d'accès à votre directeur.
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Nom complet *</label>
            <input
              v-model="requestForm.full_name"
              type="text"
              required
              placeholder="Ex : Sarra Ben Youssef"
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-600"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Centre souhaité *</label>
            <select
              v-model="requestForm.center_id"
              required
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-600"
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
              v-model="requestForm.requested_role"
              required
              class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-600"
            >
              <option value="teacher">Enseignant</option>
              <option value="secretary">Secrétaire</option>
            </select>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2">
            <button
              type="button"
              @click="resetToPhone"
              class="px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
            >
              Retour
            </button>
            <button
              type="submit"
              :disabled="loading"
              class="flex-1 min-h-[42px] py-2 px-4 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer"
            >
              {{ loading ? 'Envoi...' : 'Envoyer la demande' }}
            </button>
          </div>
        </form>

        <!-- ÉTAT 4 : En attente de validation -->
        <div v-else-if="step === 'pending_approval'" class="space-y-4 text-center py-2">
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold">
            <Clock class="w-3.5 h-3.5" />
            <span>Demande en attente de validation</span>
          </div>
          <p class="text-xs text-gray-600 leading-relaxed">
            Votre demande d'accès pour le numéro <strong>{{ normalizedPhone }}</strong> a bien été transmise.
            Le directeur du centre doit approuver votre accès avant que vous ne puissiez vous connecter.
          </p>
          <button
            type="button"
            @click="handleClose"
            class="w-full min-h-[42px] py-2 px-4 bg-[#4F3F7A] hover:bg-[#403264] text-white text-xs font-bold rounded-xl cursor-pointer"
          >
            Fermer
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue';
import { AlertCircle, ArrowLeft, Clock, MessageCircle, X } from 'lucide-vue-next';
import api from '../utils/api';

interface CenterOption {
  id: number;
  name: string;
  city?: string | null;
}

const props = defineProps<{
  isOpen: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'authenticated', payload: any): void;
}>();

type Step = 'phone' | 'verify' | 'request' | 'pending_approval';

const step = ref<Step>('phone');
const phone = ref('');
const normalizedPhone = ref('');
const loading = ref(false);
const errorMessage = ref('');

const verificationCode = ref('');
const waLink = ref('');
const challengeId = ref('');
const remainingSeconds = ref(180);

const centers = ref<CenterOption[]>([]);
const requestForm = ref({
  full_name: '',
  center_id: '' as string | number,
  requested_role: 'teacher' as 'teacher' | 'secretary',
});

let pollTimer: ReturnType<typeof setInterval> | null = null;
let countdownTimer: ReturnType<typeof setInterval> | null = null;

const formattedCountdown = computed(() => {
  const s = Math.max(0, remainingSeconds.value);
  const mm = String(Math.floor(s / 60)).padStart(2, '0');
  const ss = String(s % 60).padStart(2, '0');
  return `${mm}:${ss}`;
});

function clearTimers() {
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
  if (countdownTimer) {
    clearInterval(countdownTimer);
    countdownTimer = null;
  }
}

function resetAll() {
  clearTimers();
  step.value = 'phone';
  errorMessage.value = '';
  verificationCode.value = '';
  waLink.value = '';
  challengeId.value = '';
  remainingSeconds.value = 180;
}

function resetToPhone() {
  clearTimers();
  errorMessage.value = '';
  step.value = 'phone';
}

function handleClose() {
  clearTimers();
  emit('close');
}

watch(() => props.isOpen, (open) => {
  if (!open) {
    clearTimers();
  } else {
    resetAll();
  }
});

async function submitPhone() {
  errorMessage.value = '';
  loading.value = true;
  clearTimers();

  try {
    const res = await api.post('/api/auth/whatsapp/initiate', { phone: phone.value });
    const data = res.data;

    if (data.status === 'pending_verification') {
      verificationCode.value = data.code;
      waLink.value = data.wa_link;
      challengeId.value = data.challenge_id;
      remainingSeconds.value = Number(data.expires_in) || 180;
      step.value = 'verify';
      startCountdownAndPolling();
    } else if (data.status === 'unknown_phone') {
      normalizedPhone.value = data.phone || phone.value;
      centers.value = Array.isArray(data.centers) ? data.centers : [];
      if (data.has_pending_request) {
        step.value = 'pending_approval';
      } else {
        requestForm.value = {
          full_name: '',
          center_id: centers.value[0]?.id ?? '',
          requested_role: 'teacher',
        };
        step.value = 'request';
      }
    }
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible d\'initier la connexion WhatsApp.';
  } finally {
    loading.value = false;
  }
}

function startCountdownAndPolling() {
  countdownTimer = setInterval(() => {
    if (remainingSeconds.value > 0) {
      remainingSeconds.value -= 1;
    } else {
      clearTimers();
      errorMessage.value = 'Le code a expiré. Cliquez sur "Nouveau code" pour réessayer.';
    }
  }, 1000);

  pollTimer = setInterval(async () => {
    if (!challengeId.value) return;
    try {
      const res = await api.get(`/api/auth/whatsapp/status/${challengeId.value}`);
      if (res.data?.status === 'verified' && res.data?.token && res.data?.user) {
        clearTimers();
        emit('authenticated', res.data);
      } else if (res.data?.status === 'expired') {
        clearTimers();
        errorMessage.value = res.data?.message || 'Le code a expiré. Veuillez demander un nouveau code.';
      }
    } catch (err: any) {
      if (err.response?.status === 403) {
        clearTimers();
        errorMessage.value = err.response?.data?.message || 'Accès refusé.';
      }
    }
  }, 2000);
}

async function submitAccessRequest() {
  errorMessage.value = '';
  loading.value = true;

  try {
    await api.post('/api/auth/whatsapp/request-access', {
      phone: normalizedPhone.value || phone.value,
      full_name: requestForm.value.full_name,
      center_id: Number(requestForm.value.center_id),
      requested_role: requestForm.value.requested_role,
    });
    step.value = 'pending_approval';
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible d\'envoyer la demande d\'accès.';
  } finally {
    loading.value = false;
  }
}

onUnmounted(() => {
  clearTimers();
});
</script>
