<template>
  <div
    v-if="visible"
    role="status"
    aria-live="polite"
    class="bg-amber-50 border-b border-amber-300 text-amber-950 px-4 py-2.5 text-xs font-semibold flex items-center justify-center gap-2"
  >
    <AlertTriangle class="w-4 h-4 text-amber-600 shrink-0" />
    <span>{{ message || 'Maintenance en cours. Certaines fonctionnalités peuvent être temporairement indisponibles.' }}</span>
  </div>
</template>

<script setup lang="ts">
import { AlertTriangle } from 'lucide-vue-next';

defineProps<{
  visible: boolean;
  message?: string | null;
}>();
</script>
