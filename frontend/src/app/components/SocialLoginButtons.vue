<template>
  <div v-if="hasAnyProvider" class="space-y-3">
    <div class="space-y-2.5">
      <div v-if="providers.google.enabled" class="w-full flex flex-col items-center">
        <div
          ref="googleBtnRef"
          v-show="googleRendered"
          class="w-full flex justify-center min-h-[44px]"
        />
        <button
          v-if="!googleRendered"
          type="button"
          :disabled="disabled || loadingProvider !== null"
          @click="$emit('google')"
          class="relative w-full min-h-[44px] px-4 py-2.5 bg-white hover:bg-gray-50 disabled:opacity-60 border border-gray-300 rounded-xl text-sm font-semibold text-gray-800 flex items-center justify-center transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#2563EB]"
        >
          <span class="absolute left-4 flex items-center justify-center" aria-hidden="true">
            <svg v-if="loadingProvider !== 'google'" class="w-4 h-4" viewBox="0 0 24 24">
              <path fill="#4285F4" d="M23.52 12.27c0-.85-.08-1.68-.22-2.48H12v4.69h6.46a5.52 5.52 0 0 1-2.4 3.62v3.01h3.88c2.27-2.09 3.58-5.17 3.58-8.84z" />
              <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.94-2.9l-3.88-3.01c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.28v3.1A12 12 0 0 0 12 24z" />
              <path fill="#FBBC05" d="M5.29 14.29a7.2 7.2 0 0 1 0-4.58v-3.1H1.28a12 12 0 0 0 0 10.78l4.01-3.1z" />
              <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.6 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.61l4.01 3.1C6.23 6.87 8.88 4.76 12 4.76z" />
            </svg>
            <span v-else class="w-4 h-4 border-2 border-[#2563EB] border-t-transparent rounded-full animate-spin" />
          </span>
          <span>Continuer avec Google</span>
        </button>
      </div>

      <button
        v-if="providers.facebook.enabled"
        type="button"
        :disabled="disabled || loadingProvider !== null"
        @click="$emit('facebook')"
        class="relative w-full min-h-[44px] px-4 py-2.5 bg-white hover:bg-gray-50 disabled:opacity-60 border border-gray-300 rounded-xl text-sm font-semibold text-gray-800 flex items-center justify-center transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#2563EB]"
      >
        <span class="absolute left-4 flex items-center justify-center" aria-hidden="true">
          <svg v-if="loadingProvider !== 'facebook'" class="w-4 h-4" viewBox="0 0 24 24" fill="#1877F2">
            <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.026 4.388 11.02 10.125 11.927v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.235 2.686.235v2.97h-1.514c-1.49 0-1.955.93-1.955 1.886v2.268h3.328l-.532 3.49h-2.796V24C19.612 23.093 24 18.099 24 12.073z" />
          </svg>
          <span v-else class="w-4 h-4 border-2 border-[#1877F2] border-t-transparent rounded-full animate-spin" />
        </span>
        <span>Continuer avec Facebook</span>
      </button>
    </div>

    <p v-if="error" role="alert" class="text-[11px] font-semibold text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
      {{ error }}
    </p>

    <div class="flex items-center gap-3 py-1" aria-hidden="true">
      <div class="flex-1 h-px bg-gray-200" />
      <span class="text-xs font-medium text-gray-400">ou</span>
      <div class="flex-1 h-px bg-gray-200" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted } from 'vue';
import { renderGoogleButton, type SocialProvidersConfig } from '../utils/socialAuth';

const props = defineProps<{
  providers: SocialProvidersConfig;
  loadingProvider?: 'google' | 'facebook' | null;
  error?: string;
  disabled?: boolean;
}>();

const emit = defineEmits<{
  (e: 'google'): void;
  (e: 'google-credential', credential: string): void;
  (e: 'google-error', message: string): void;
  (e: 'facebook'): void;
}>();

const googleBtnRef = ref<HTMLElement | null>(null);
const googleRendered = ref(false);

async function tryRenderGoogleButton() {
  const clientId = props.providers?.google?.enabled ? props.providers.google.client_id : null;
  if (!clientId) {
    googleRendered.value = false;
    return;
  }

  await nextTick();
  if (!googleBtnRef.value) return;

  const ok = await renderGoogleButton(
    googleBtnRef.value,
    clientId,
    (credential) => emit('google-credential', credential),
    (err) => emit('google-error', err.message)
  );
  googleRendered.value = ok;
}

onMounted(() => {
  tryRenderGoogleButton();
});

watch(
  () => [props.providers?.google?.enabled, props.providers?.google?.client_id],
  () => {
    tryRenderGoogleButton();
  }
);

const hasAnyProvider = computed(
  () => Boolean(props.providers?.google?.enabled || props.providers?.facebook?.enabled)
);
</script>
