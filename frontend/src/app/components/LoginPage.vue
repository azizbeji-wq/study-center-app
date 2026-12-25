<template>
  <div class="size-full min-h-screen flex items-center justify-center bg-[#F8FAFA] p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-gray-100 p-8 space-y-6 animate-in fade-in zoom-in-95">
      <!-- En-tête avec Logo -->
      <div class="flex flex-col items-center text-center">
        <div class="w-16 h-16 bg-white rounded-2xl p-2.5 flex items-center justify-center mb-3 shadow-md border border-gray-100">
          <img src="/logo.png" alt="Logo Centre d'Études" class="w-full h-full object-contain" />
        </div>
        <h1 class="text-2xl font-black text-gray-900 tracking-tight">Centre d'Études</h1>
        <p class="text-xs text-gray-500 mt-0.5">Direction Financière, Pédagogie & Administration</p>
      </div>

      <!-- Message d'information de session expirée -->
      <div
        v-if="activeNotice"
        class="p-3.5 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl text-xs font-semibold flex items-center gap-2.5 animate-in fade-in"
      >
        <Clock class="w-4 h-4 shrink-0 text-amber-600" />
        <span class="leading-relaxed">{{ activeNotice }}</span>
      </div>

      <!-- Message d'information (envoi / renvoi code) -->
      <div
        v-if="infoMessage"
        class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in"
      >
        <MailCheck class="w-4 h-4 shrink-0 text-emerald-600" />
        <span>{{ infoMessage }}</span>
      </div>

      <!-- Message d'erreur -->
      <div
        v-if="errorMessage"
        class="p-3.5 bg-red-50 border border-red-200 text-red-700 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in"
      >
        <AlertCircle class="w-4 h-4 shrink-0 text-red-600" />
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Étape 1 : Boutons sociaux (si activés) + Formulaire de Connexion (Email + Mot de passe) -->
      <div v-if="step === 'credentials'" class="space-y-4">
        <SocialLoginButtons
          :providers="socialProviders"
          :loading-provider="socialLoading"
          :error="socialError"
          :disabled="loading"
          @google="handleGoogleLogin"
          @google-credential="handleGoogleCredential"
          @google-error="(msg) => { socialError = msg; }"
          @facebook="handleFacebookLogin"
        />

      <form @submit.prevent="handleLoginSubmit" class="space-y-4">
        <div>
          <label class="block text-xs font-bold text-gray-700 mb-1.5">
            Adresse Email
          </label>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
              <Mail class="w-4 h-4" />
            </div>
            <input
              v-model="email"
              type="email"
              required
              placeholder="nom@exemple.com"
              class="w-full pl-10 pr-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-base text-gray-900 focus:bg-white focus:ring-2 focus:ring-[#0F766E] focus:border-[#0D9488]/25 transition-all font-medium"
            />
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="block text-xs font-bold text-gray-700">
              Mot de passe
            </label>
          </div>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
              <Lock class="w-4 h-4" />
            </div>
            <input
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              required
              placeholder="••••••••"
              class="w-full pl-10 pr-10 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-base text-gray-900 focus:bg-white focus:ring-2 focus:ring-[#0F766E] focus:border-[#0D9488]/25 transition-all font-medium"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              class="absolute inset-y-0 right-0 min-h-[40px] min-w-[40px] flex items-center justify-center text-gray-500 hover:text-gray-700 cursor-pointer"
              :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
              title="Afficher/masquer le mot de passe"
            >
              <Eye v-if="!showPassword" class="w-4 h-4" />
              <EyeOff v-else class="w-4 h-4" />
            </button>
          </div>
        </div>

        <!-- Bouton Se Connecter -->
        <button
          type="submit"
          :disabled="loading"
          class="w-full min-h-[44px] py-3 px-4 bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white font-bold rounded-xl transition-all shadow-md shadow-[#0F766E]/20 flex items-center justify-center gap-2 cursor-pointer focus:ring-2 focus:ring-[#0F766E] focus:outline-none"
        >
          <span v-if="loading" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
          <LogIn v-else class="w-4 h-4" />
          <span>{{ loading ? 'Vérification...' : 'Se connecter' }}</span>
        </button>
      </form>
      </div>

      <!-- Étape 2 : Code de vérification à 6 chiffres envoyé par e-mail -->
      <form v-else @submit.prevent="handleVerifySubmit" class="space-y-4">
        <div class="p-3.5 bg-[#F0FDFA]/70 border border-[#0F766E]/20 rounded-xl text-xs text-[#0F766E] space-y-1">
          <p class="font-bold flex items-center gap-1.5">
            <MailCheck class="w-4 h-4 shrink-0" />
            <span>Vérification par e-mail</span>
          </p>
          <p class="text-[#0F766E]/90">
            Saisissez le code à 6 chiffres envoyé à <strong>{{ maskedEmail }}</strong> (valable 10 minutes).
          </p>
        </div>

        <div>
          <label class="block text-xs font-bold text-gray-700 mb-1.5">
            Code de vérification (6 chiffres)
          </label>
          <input
            v-model="verificationCode"
            @input="onCodeInput"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            maxlength="6"
            required
            placeholder="000000"
            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-center text-2xl tracking-[0.5em] font-mono font-bold text-gray-900 focus:bg-white focus:ring-2 focus:ring-[#0F766E] focus:border-[#0D9488]/25 transition-all"
          />
        </div>

        <button
          type="submit"
          :disabled="loading || verificationCode.length !== 6"
          class="w-full min-h-[44px] py-3 px-4 bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white font-bold rounded-xl transition-all shadow-md shadow-[#0F766E]/20 flex items-center justify-center gap-2 cursor-pointer focus:ring-2 focus:ring-[#0F766E] focus:outline-none"
        >
          <span v-if="loading" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
          <ShieldCheck v-else class="w-4 h-4" />
          <span>{{ loading ? 'Vérification du code...' : 'Vérifier et se connecter' }}</span>
        </button>

        <div class="flex items-center justify-between gap-2 pt-1">
          <button
            type="button"
            @click="resetToCredentials"
            :disabled="loading || resending"
            class="min-h-[40px] px-3 py-1.5 text-xs font-semibold text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors flex items-center gap-1 cursor-pointer disabled:opacity-50"
          >
            <ArrowLeft class="w-3.5 h-3.5" />
            <span>Retour</span>
          </button>

          <button
            type="button"
            @click="handleResendCode"
            :disabled="loading || resending || resendCooldown > 0"
            class="min-h-[40px] px-3 py-1.5 text-xs font-bold text-[#0F766E] hover:bg-[#CCFBF1] rounded-lg transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
          >
            <RotateCw :class="['w-3.5 h-3.5', resending ? 'animate-spin' : '']" />
            <span>
              {{ resendCooldown > 0 ? `Renvoyer (${resendCooldown}s)` : 'Renvoyer le code' }}
            </span>
          </button>
        </div>
      </form>

      <!-- Badge de Sécurité & Lien Guide d'Utilisation -->
      <SocialSignupModal
        :is-open="showSocialSignupModal"
        :provider="socialSignupData.provider"
        :signup-token="socialSignupData.signupToken"
        :profile-name="socialSignupData.profileName"
        :profile-email="socialSignupData.profileEmail"
        :centers="socialSignupData.centers"
        :has-pending-request="socialSignupData.hasPendingRequest"
        @close="showSocialSignupModal = false"
      />

      <div class="space-y-2 pt-1 text-center">
        <p class="text-[11px] text-gray-500">
          Pas de compte ? Demandez un accès à la direction du centre.
        </p>
        <div>
          <a
            href="/guide_utilisation.html"
            target="_blank"
            class="inline-flex items-center gap-1.5 min-h-[40px] px-2 text-xs font-semibold text-[#0F766E] hover:text-[#115E59] transition-colors hover:underline"
          >
            <BookOpen class="w-3.5 h-3.5" />
            <span>Consulter le Guide d'Utilisation Officiel</span>
          </a>
        </div>
        <div class="text-[11px] text-gray-500 flex items-center justify-center gap-1.5">
          <ShieldCheck class="w-3.5 h-3.5 text-emerald-600" />
          <span>Authentification sécurisée Laravel Sanctum</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted } from 'vue';
import {
  Mail, Lock, Eye, EyeOff, LogIn, AlertCircle, ShieldCheck,
  Clock, BookOpen, MailCheck, ArrowLeft, RotateCw
} from 'lucide-vue-next';
import api from '../utils/api';
import { setSession, consumeNotice } from '../utils/session';
import SocialLoginButtons from './SocialLoginButtons.vue';
import SocialSignupModal from './SocialSignupModal.vue';
import {
  DEFAULT_SOCIAL_PROVIDERS,
  requestFacebookAccessToken,
  requestGoogleCredential,
  type SocialProvidersConfig,
} from '../utils/socialAuth';

const props = defineProps<{
  sessionNotice?: string;
}>();

const emit = defineEmits<{
  (e: 'login', role: 'director' | 'secretary' | 'teacher', name: string, permissions?: string[]): void;
}>();

const step = ref<'credentials' | 'verify'>('credentials');
const email = ref('');
const password = ref('');
const showPassword = ref(false);

const challengeToken = ref('');
const maskedEmail = ref('');
const verificationCode = ref('');
const resendCooldown = ref(0);
let cooldownTimer: ReturnType<typeof setInterval> | null = null;

const loading = ref(false);
const resending = ref(false);
const errorMessage = ref('');
const infoMessage = ref('');
const activeNotice = ref('');
const socialProviders = ref<SocialProvidersConfig>({ ...DEFAULT_SOCIAL_PROVIDERS });
const socialLoading = ref<'google' | 'facebook' | null>(null);
const socialError = ref('');
const showSocialSignupModal = ref(false);
const socialSignupData = ref<{
  provider: 'google' | 'facebook';
  signupToken: string;
  profileName: string;
  profileEmail: string | null;
  centers: Array<{ id: number; name: string; city?: string | null }>;
  hasPendingRequest: boolean;
}>({
  provider: 'google',
  signupToken: '',
  profileName: '',
  profileEmail: null,
  centers: [],
  hasPendingRequest: false,
});

onMounted(() => {
  activeNotice.value = props.sessionNotice || consumeNotice() || '';
  const envGoogleClientId = String((import.meta as any).env?.VITE_GOOGLE_CLIENT_ID || '').trim();
  if (envGoogleClientId) {
    socialProviders.value.google = {
      enabled: true,
      client_id: envGoogleClientId,
    };
  }
  loadSocialProviders();
});

async function loadSocialProviders() {
  const envGoogleClientId = String((import.meta as any).env?.VITE_GOOGLE_CLIENT_ID || '').trim();
  try {
    const res = await api.get('/api/auth/providers');
    if (res.data?.google && res.data?.facebook) {
      const googleClientId = res.data.google.client_id || envGoogleClientId || null;
      socialProviders.value = {
        google: {
          enabled: Boolean((res.data.google.enabled && res.data.google.client_id) || envGoogleClientId),
          client_id: googleClientId,
        },
        facebook: {
          enabled: Boolean(res.data.facebook.enabled && res.data.facebook.app_id),
          app_id: res.data.facebook.app_id || null,
        },
      };
    }
  } catch {
    // Silent: keep standard email/password form working
  }
}

async function handleGoogleCredential(credential: string) {
  socialLoading.value = 'google';
  socialError.value = '';
  errorMessage.value = '';

  try {
    const res = await api.post('/api/auth/google', { credential });
    if (res.data?.status === 'needs_registration' && res.data?.signup_token) {
      socialSignupData.value = {
        provider: 'google',
        signupToken: res.data.signup_token,
        profileName: res.data.profile?.name || '',
        profileEmail: res.data.profile?.email || null,
        centers: Array.isArray(res.data.centers) ? res.data.centers : [],
        hasPendingRequest: Boolean(res.data.has_pending_request),
      };
      showSocialSignupModal.value = true;
    } else if (res.data?.token && res.data?.user) {
      completeAuthentication(res.data);
    } else {
      socialError.value = 'Réponse serveur inattendue.';
    }
  } catch (err: any) {
    console.error('[Google Login] Backend error:', err);
    socialError.value = err.response?.data?.message || err.message || 'Impossible de vous connecter avec Google.';
  } finally {
    socialLoading.value = null;
  }
}

async function handleGoogleLogin() {
  const clientId = socialProviders.value.google.client_id;
  if (!clientId) return;

  socialLoading.value = 'google';
  socialError.value = '';
  errorMessage.value = '';

  try {
    const credential = await requestGoogleCredential(clientId);
    await handleGoogleCredential(credential);
  } catch (err: any) {
    console.error('[Google Login] Fallback prompt error:', err);
    socialError.value = err.response?.data?.message || err.message || 'Impossible de vous connecter avec Google.';
    socialLoading.value = null;
  }
}

async function handleFacebookLogin() {
  const appId = socialProviders.value.facebook.app_id;
  if (!appId) return;

  socialLoading.value = 'facebook';
  socialError.value = '';
  errorMessage.value = '';

  try {
    const access_token = await requestFacebookAccessToken(appId);
    const res = await api.post('/api/auth/facebook', { access_token });
    if (res.data?.status === 'needs_registration' && res.data?.signup_token) {
      socialSignupData.value = {
        provider: 'facebook',
        signupToken: res.data.signup_token,
        profileName: res.data.profile?.name || '',
        profileEmail: res.data.profile?.email || null,
        centers: Array.isArray(res.data.centers) ? res.data.centers : [],
        hasPendingRequest: Boolean(res.data.has_pending_request),
      };
      showSocialSignupModal.value = true;
    } else if (res.data?.token && res.data?.user) {
      completeAuthentication(res.data);
    } else {
      socialError.value = 'Réponse serveur inattendue.';
    }
  } catch (err: any) {
    socialError.value = err.response?.data?.message || err.message || 'Impossible de vous connecter avec Facebook.';
  } finally {
    socialLoading.value = null;
  }
}

onUnmounted(() => {
  clearCooldownTimer();
});

watch(() => props.sessionNotice, (newVal) => {
  if (newVal) {
    activeNotice.value = newVal;
  }
});

function clearCooldownTimer() {
  if (cooldownTimer) {
    clearInterval(cooldownTimer);
    cooldownTimer = null;
  }
}

function startResendCooldown(seconds = 30) {
  clearCooldownTimer();
  resendCooldown.value = seconds;
  cooldownTimer = setInterval(() => {
    resendCooldown.value--;
    if (resendCooldown.value <= 0) {
      resendCooldown.value = 0;
      clearCooldownTimer();
    }
  }, 1000);
}

function onCodeInput() {
  verificationCode.value = verificationCode.value.replace(/\D+/g, '').slice(0, 6);
}

function resetToCredentials() {
  clearCooldownTimer();
  step.value = 'credentials';
  challengeToken.value = '';
  verificationCode.value = '';
  errorMessage.value = '';
  infoMessage.value = '';
  resendCooldown.value = 0;
}

function completeAuthentication(data: any) {
  const loginTime = data.login_time ? new Date(data.login_time).getTime() : Date.now();
  setSession(data.token, data.user, loginTime);
  emit('login', data.user.role, data.user.name, data.user.permissions);
}

async function handleLoginSubmit() {
  loading.value = true;
  errorMessage.value = '';
  infoMessage.value = '';
  activeNotice.value = '';

  try {
    const res = await api.post('/api/login', {
      email: email.value.trim(),
      password: password.value,
    });

    if (res.data?.requires_verification && res.data?.challenge_token) {
      challengeToken.value = res.data.challenge_token;
      maskedEmail.value = res.data.masked_email || email.value.trim();
      verificationCode.value = '';
      password.value = '';
      step.value = 'verify';
      infoMessage.value = res.data.message || 'Un code de vérification à 6 chiffres a été envoyé à votre adresse e-mail.';
      startResendCooldown(30);
    } else if (res.data && res.data.token && res.data.user) {
      completeAuthentication(res.data);
    } else {
      errorMessage.value = 'Réponse serveur inattendue.';
    }
  } catch (err: any) {
    console.error('Erreur login:', err);
    if (err.response?.status === 403) {
      errorMessage.value = err.response.data?.message || 'Ce compte est inactif.';
    } else if (err.response?.status === 401) {
      errorMessage.value = 'Adresse email ou mot de passe incorrect.';
    } else if (err.response?.status === 429) {
      errorMessage.value = 'Trop de tentatives de connexion. Veuillez patienter 1 minute.';
    } else {
      errorMessage.value = err.response?.data?.message || 'Impossible de joindre le serveur. Vérifiez la connexion.';
    }
  } finally {
    loading.value = false;
  }
}

async function handleVerifySubmit() {
  if (!challengeToken.value || verificationCode.value.length !== 6) {
    errorMessage.value = 'Veuillez saisir le code à 6 chiffres.';
    return;
  }

  loading.value = true;
  errorMessage.value = '';
  infoMessage.value = '';

  try {
    const res = await api.post('/api/login/verify', {
      challenge_token: challengeToken.value,
      code: verificationCode.value.trim(),
    });

    if (res.data && res.data.token && res.data.user) {
      clearCooldownTimer();
      completeAuthentication(res.data);
    } else {
      errorMessage.value = 'Réponse serveur inattendue.';
    }
  } catch (err: any) {
    console.error('Erreur vérification code:', err);
    if (err.response?.status === 429) {
      errorMessage.value = err.response.data?.message || 'Trop de tentatives. Veuillez vous reconnecter.';
    } else {
      errorMessage.value = err.response?.data?.message || 'Code de vérification invalide ou expiré.';
    }
  } finally {
    loading.value = false;
  }
}

async function handleResendCode() {
  if (!challengeToken.value || resendCooldown.value > 0) return;

  resending.value = true;
  errorMessage.value = '';
  infoMessage.value = '';

  try {
    const res = await api.post('/api/login/resend', {
      challenge_token: challengeToken.value,
    });

    if (res.data?.challenge_token) {
      challengeToken.value = res.data.challenge_token;
      maskedEmail.value = res.data.masked_email || maskedEmail.value;
    }
    verificationCode.value = '';
    infoMessage.value = res.data?.message || 'Un nouveau code de vérification a été envoyé.';
    startResendCooldown(30);
  } catch (err: any) {
    console.error('Erreur renvoi code:', err);
    errorMessage.value = err.response?.data?.message || 'Impossible de renvoyer le code pour le moment.';
  } finally {
    resending.value = false;
  }
}
</script>
