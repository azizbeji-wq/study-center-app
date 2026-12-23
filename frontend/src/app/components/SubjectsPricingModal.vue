<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center z-50 p-3 sm:p-4 overflow-y-auto"
    @click.self="handleClose"
  >
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl my-6 flex flex-col border border-gray-200 overflow-hidden max-h-[90vh]">
      <!-- Header -->
      <div class="px-6 py-4 bg-[#7C3AED] text-white flex items-center justify-between shrink-0">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center border border-white/20">
            <BookOpen class="w-5 h-5 text-white" />
          </div>
          <div>
            <h2 class="text-base font-black tracking-tight text-white">Matières & Tarifs par Défaut</h2>
            <p class="text-xs text-violet-100/90 mt-0.5">
              Tarif par séance appliqué automatiquement lors de l'ajout d'un élève à un groupe
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="handleClose"
          class="p-1.5 rounded-xl text-white/80 hover:text-white hover:bg-white/15 transition-colors cursor-pointer"
          title="Fermer"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Body -->
      <div class="p-6 overflow-y-auto space-y-4 flex-1">
        <div v-if="feedback" :class="[
          'p-3 rounded-xl text-xs font-semibold border flex items-center justify-between',
          feedbackType === 'success' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'
        ]">
          <span>{{ feedback }}</span>
          <button type="button" @click="feedback = ''" class="text-gray-400 hover:text-gray-700 cursor-pointer">
            <X class="w-3.5 h-3.5" />
          </button>
        </div>

        <!-- Ajouter une nouvelle matière (Directeur) -->
        <form v-if="isDirector" @submit.prevent="createSubject" class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 space-y-2.5">
          <p class="text-xs font-bold text-gray-800 uppercase tracking-wider">Ajouter une matière</p>
          <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
            <input
              v-model="newSubject.name"
              type="text"
              required
              placeholder="Nom (ex: Mathématiques)"
              class="sm:col-span-6 px-3 py-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#7C3AED] focus:outline-none"
            />
            <div class="sm:col-span-3 relative">
              <input
                v-model.number="newSubject.default_price_per_session"
                type="number"
                min="0"
                step="0.5"
                placeholder="15"
                class="w-full pl-3 pr-10 py-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#7C3AED] focus:outline-none font-semibold"
              />
              <span class="absolute right-2.5 top-2 text-[10px] font-bold text-gray-400">TND</span>
            </div>
            <button
              type="submit"
              :disabled="creating"
              class="sm:col-span-3 px-3 py-2 bg-[#7C3AED] text-white rounded-lg text-xs font-bold hover:bg-[#6D28D9] transition-colors flex items-center justify-center gap-1 cursor-pointer disabled:opacity-50"
            >
              <Plus class="w-3.5 h-3.5" />
              <span>{{ creating ? 'Ajout...' : 'Ajouter' }}</span>
            </button>
          </div>
          <p class="text-[11px] text-gray-500">
            Si le tarif est laissé vide, le tarif global par défaut (15 TND / séance) est appliqué.
          </p>
        </form>

        <!-- Liste des matières -->
        <div v-if="loading" class="py-10 text-center text-xs text-gray-500">
          Chargement des matières...
        </div>

        <div v-else-if="subjects.length === 0" class="py-8 text-center text-xs text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
          Aucune matière configurée dans la base de données.
        </div>

        <div v-else class="divide-y divide-gray-100 border border-gray-200 rounded-xl overflow-hidden bg-white">
          <div
            v-for="sub in subjects"
            :key="sub.id"
            class="p-3.5 flex flex-wrap items-center justify-between gap-3 hover:bg-gray-50/70"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <span
                class="w-3 h-3 rounded-full shrink-0"
                :style="{ backgroundColor: sub.color || '#7C3AED' }"
              ></span>
              <div class="min-w-0">
                <p class="text-xs font-bold text-gray-900 truncate">{{ sub.name }}</p>
                <p class="text-[11px] text-gray-500">
                  Tarif appliqué : <strong class="text-[#7C3AED]">{{ effectivePrice(sub) }} TND / séance</strong>
                  ({{ (effectivePrice(sub) * 4).toFixed(0) }} TND / mois)
                </p>
              </div>
            </div>

            <div v-if="isDirector" class="flex items-center gap-2">
              <div class="relative w-28">
                <input
                  v-model.number="draftPrices[sub.id]"
                  type="number"
                  min="0"
                  step="0.5"
                  placeholder="15"
                  class="w-full pl-2.5 pr-9 py-1.5 text-xs font-bold border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-[#7C3AED] focus:outline-none"
                />
                <span class="absolute right-2 top-1.5 text-[10px] font-bold text-gray-400">TND</span>
              </div>
              <button
                type="button"
                @click="saveSubjectPrice(sub)"
                :disabled="savingId === sub.id"
                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-colors cursor-pointer disabled:opacity-50"
              >
                {{ savingId === sub.id ? '...' : 'Enregistrer' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-6 py-3.5 border-t border-gray-100 flex justify-end bg-gray-50/50">
        <button
          type="button"
          @click="handleClose"
          class="px-4 py-2 bg-gray-900 hover:bg-black text-white text-xs font-bold rounded-xl cursor-pointer"
        >
          Fermer
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, watch } from 'vue';
import { BookOpen, Plus, X } from 'lucide-vue-next';
import api from '../utils/api';

const props = defineProps<{
  isOpen: boolean;
  isDirector: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'updated'): void;
}>();

const subjects = ref<any[]>([]);
const draftPrices = reactive<Record<number, number | null>>({});
const loading = ref(false);
const creating = ref(false);
const savingId = ref<number | null>(null);
const feedback = ref('');
const feedbackType = ref<'success' | 'error'>('success');

const newSubject = reactive<{ name: string; default_price_per_session: number | null }>({
  name: '',
  default_price_per_session: 15,
});

function effectivePrice(sub: any): number {
  const raw = Number(sub.default_price_per_session ?? 0);
  if (raw > 0) return raw;
  return Number(sub.effective_default_price_per_session ?? 15);
}

async function fetchSubjects() {
  loading.value = true;
  try {
    const res = await api.get('/api/subjects');
    subjects.value = res.data || [];
    for (const s of subjects.value) {
      draftPrices[s.id] = s.default_price_per_session ?? null;
    }
  } catch (err) {
    console.error('Erreur chargement matières:', err);
  } finally {
    loading.value = false;
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      feedback.value = '';
      fetchSubjects();
    }
  },
  { immediate: true }
);

async function createSubject() {
  if (!newSubject.name.trim()) return;
  creating.value = true;
  feedback.value = '';
  try {
    await api.post('/api/subjects', {
      name: newSubject.name.trim(),
      default_price_per_session: newSubject.default_price_per_session && newSubject.default_price_per_session > 0
        ? newSubject.default_price_per_session
        : null,
    });
    newSubject.name = '';
    newSubject.default_price_per_session = 15;
    await fetchSubjects();
    emit('updated');
    feedbackType.value = 'success';
    feedback.value = 'Matière ajoutée avec succès.';
  } catch (err: any) {
    feedbackType.value = 'error';
    feedback.value = err.response?.data?.message || "Impossible d'ajouter la matière.";
  } finally {
    creating.value = false;
  }
}

async function saveSubjectPrice(sub: any) {
  savingId.value = sub.id;
  feedback.value = '';
  try {
    const val = draftPrices[sub.id];
    await api.put(`/api/subjects/${sub.id}`, {
      default_price_per_session: val !== null && val !== undefined && Number(val) > 0 ? Number(val) : null,
    });
    await fetchSubjects();
    emit('updated');
    feedbackType.value = 'success';
    feedback.value = `Tarif par défaut de « ${sub.name} » mis à jour.`;
  } catch (err: any) {
    feedbackType.value = 'error';
    feedback.value = err.response?.data?.message || 'Erreur lors de la mise à jour du tarif.';
  } finally {
    savingId.value = null;
  }
}

function handleClose() {
  emit('close');
}
</script>
