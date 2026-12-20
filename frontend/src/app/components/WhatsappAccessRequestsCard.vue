<template>
  <div v-if="requests.length > 0" class="mb-6 bg-white rounded-2xl border border-amber-200 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 bg-amber-50/70 border-b border-amber-200/80 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
          <MessageCircle class="w-4 h-4" />
        </div>
        <div>
          <h3 class="text-sm font-bold text-gray-900">Demandes d'accès WhatsApp</h3>
          <p class="text-[11px] text-gray-600">Nouveaux comptes en attente de validation</p>
        </div>
      </div>
      <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full bg-amber-500 text-white text-xs font-black">
        {{ requests.length }}
      </span>
    </div>

    <div v-if="errorMessage" class="mx-5 mt-3 p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
      {{ errorMessage }}
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="bg-gray-50 border-b border-gray-200 text-gray-600">
            <th class="px-4 py-2.5 font-bold">Nom</th>
            <th class="px-4 py-2.5 font-bold">Téléphone</th>
            <th class="px-4 py-2.5 font-bold">Rôle demandé</th>
            <th class="px-4 py-2.5 font-bold">Date</th>
            <th class="px-4 py-2.5 font-bold text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="req in requests" :key="req.id" class="hover:bg-gray-50/60">
            <td class="px-4 py-3 font-bold text-gray-900">{{ req.full_name }}</td>
            <td class="px-4 py-3 font-mono text-gray-700">{{ req.phone }}</td>
            <td class="px-4 py-3">
              <select
                v-model="selectedRoles[req.id]"
                class="px-2 py-1 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-800"
              >
                <option value="teacher">Enseignant</option>
                <option value="secretary">Secrétaire</option>
              </select>
            </td>
            <td class="px-4 py-3 text-gray-500">{{ formatDate(req.created_at) }}</td>
            <td class="px-4 py-3 text-right">
              <div class="inline-flex items-center gap-1.5">
                <button
                  type="button"
                  :disabled="busyId === req.id"
                  @click="approveRequest(req)"
                  class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-[11px] font-bold cursor-pointer"
                >
                  Accepter
                </button>
                <button
                  type="button"
                  :disabled="busyId === req.id"
                  @click="rejectRequest(req)"
                  class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 disabled:opacity-50 text-red-700 text-[11px] font-bold cursor-pointer"
                >
                  Refuser
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { MessageCircle } from 'lucide-vue-next';
import api from '../utils/api';

interface AccessRequestItem {
  id: number;
  full_name: string;
  phone: string;
  requested_role: 'teacher' | 'secretary';
  status: string;
  created_at?: string;
}

const requests = ref<AccessRequestItem[]>([]);
const selectedRoles = ref<Record<number, 'teacher' | 'secretary'>>({});
const busyId = ref<number | null>(null);
const errorMessage = ref('');

function formatDate(val?: string): string {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

async function loadRequests() {
  try {
    const res = await api.get('/api/whatsapp-access-requests', { params: { status: 'pending' } });
    const list: AccessRequestItem[] = Array.isArray(res.data?.data) ? res.data.data : [];
    requests.value = list;
    const rolesMap: Record<number, 'teacher' | 'secretary'> = {};
    for (const item of list) {
      rolesMap[item.id] = item.requested_role;
    }
    selectedRoles.value = rolesMap;
  } catch {
    // Silent if unauthorized or unavailable
  }
}

async function approveRequest(req: AccessRequestItem) {
  busyId.value = req.id;
  errorMessage.value = '';
  try {
    await api.post(`/api/whatsapp-access-requests/${req.id}/approve`, {
      requested_role: selectedRoles.value[req.id] || req.requested_role,
    });
    await loadRequests();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible d\'approuver la demande.';
  } finally {
    busyId.value = null;
  }
}

async function rejectRequest(req: AccessRequestItem) {
  busyId.value = req.id;
  errorMessage.value = '';
  try {
    await api.post(`/api/whatsapp-access-requests/${req.id}/reject`);
    await loadRequests();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de refuser la demande.';
  } finally {
    busyId.value = null;
  }
}

onMounted(() => {
  loadRequests();
});
</script>
