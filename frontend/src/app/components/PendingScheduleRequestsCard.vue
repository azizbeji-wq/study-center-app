<template>
  <section
    v-if="pendingRequests.length > 0"
    aria-labelledby="pending-requests-heading"
    class="rounded-2xl bg-[#F4F5F1] border border-[#1F3A33]/15 p-4 sm:p-5 space-y-3"
  >
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <span
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#F2C94C] text-[#1F3A33] text-xs font-bold"
        >
          <CalendarOff class="w-3.5 h-3.5" aria-hidden="true" />
          <span>Demandes à traiter</span>
          <span class="tabular-nums">{{ pendingRequests.length }}</span>
        </span>
        <h3 id="pending-requests-heading" class="text-sm font-bold text-[#1F3A33]">
          Empêchements signalés
        </h3>
      </div>
    </div>

    <div
      v-if="feedback"
      role="status"
      class="text-xs font-semibold text-[#1F3A33] bg-[#F4F1E8] border border-[#1F3A33]/20 rounded-xl px-3 py-2"
    >
      {{ feedback }}
    </div>

    <div class="space-y-2.5">
      <article
        v-for="item in pendingRequests"
        :key="item.id"
        class="rounded-xl bg-[#F4F1E8] border border-[#1F3A33]/15 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <div class="min-w-0 space-y-0.5">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-bold text-[#1F3A33]">{{ item.teacher_name }}</span>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-[#1F3A33]/10 text-[#1F3A33] capitalize">
              {{ item.type }}
            </span>
            <span class="text-xs text-[#1F3A33]/75">
              {{ item.group_name }} • {{ item.session_date }}
            </span>
          </div>
          <p class="text-xs text-[#1F3A33]/85">{{ item.reason }}</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <button
            type="button"
            :disabled="processingId === item.id"
            @click="decide(item.id, 'acceptée')"
            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#1F3A33] hover:bg-[#182f29] disabled:opacity-50 text-[#F4F1E8] text-xs font-bold cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F1E8]"
          >
            Accepter
          </button>
          <button
            type="button"
            :disabled="processingId === item.id"
            @click="decide(item.id, 'refusée')"
            class="min-h-[44px] px-3.5 py-2 rounded-xl bg-white hover:bg-red-50 disabled:opacity-50 border border-[#1F3A33]/25 text-[#1F3A33] text-xs font-bold cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F3A33] focus-visible:ring-offset-2 focus-visible:ring-offset-[#F4F1E8]"
          >
            Refuser
          </button>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { CalendarOff } from 'lucide-vue-next';
import api from '../utils/api';

interface ScheduleRequestItem {
  id: number;
  teacher_name?: string;
  group_name?: string;
  session_date: string;
  type: string;
  reason: string;
  status: string;
}

const requests = ref<ScheduleRequestItem[]>([]);
const processingId = ref<number | null>(null);
const feedback = ref('');

const pendingRequests = computed(() =>
  requests.value.filter((r) => r.status === 'en_attente')
);

async function fetchRequests() {
  try {
    const res = await api.get('/api/schedule-requests');
    requests.value = res.data?.requests || [];
  } catch (err) {
    console.error('Erreur chargement demandes empêchement:', err);
  }
}

async function decide(id: number, status: 'acceptée' | 'refusée') {
  processingId.value = id;
  feedback.value = '';
  try {
    const res = await api.patch(`/api/schedule-requests/${id}`, { status });
    const target = requests.value.find((r) => r.id === id);
    if (target) {
      target.status = res.data?.request?.status || status;
    }
    feedback.value = res.data?.message || (status === 'acceptée' ? 'Demande acceptée.' : 'Demande refusée.');
  } catch (err: any) {
    feedback.value = err.response?.data?.message || 'Erreur lors du traitement.';
  } finally {
    processingId.value = null;
  }
}

onMounted(fetchRequests);

defineExpose({ fetchRequests });
</script>
