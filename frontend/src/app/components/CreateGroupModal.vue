<template>
  <div
    v-if="isOpen"
    class="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center z-50 p-3 sm:p-4 overflow-y-auto"
    @click.self="handleClose"
  >
    <div
      class="bg-white rounded-2xl shadow-2xl w-full max-w-lg my-6 flex flex-col border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200"
    >
      <!-- Modal Header -->
      <div class="px-6 py-4.5 bg-[#4F46E5] text-white flex items-center justify-between shrink-0 shadow-sm">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center font-bold text-lg border border-white/20 shadow-inner">
            <Users class="w-5 h-5 text-white" />
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h2 class="text-base font-black tracking-tight text-white">Nouveau Groupe Pédagogique</h2>
              <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-white/20 text-white border border-white/30">
                {{ allowTeacherSelect ? 'Administration' : 'Espace Enseignant' }}
              </span>
            </div>
            <p class="text-xs text-violet-100/90 mt-0.5">
              {{ allowTeacherSelect ? 'Créez un groupe avec sa matière et son enseignant pour inscrire les élèves en un clic' : 'Créez une nouvelle classe pour organiser vos séances et vos élèves' }}
            </p>
          </div>
        </div>

        <button
          @click="handleClose"
          class="p-1.5 rounded-xl text-white/80 hover:text-white hover:bg-white/15 transition-colors cursor-pointer"
          title="Fermer"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Modal Body / Form -->
      <form @submit.prevent="handleSubmit" class="p-6 space-y-4 text-left">
        <!-- Message d'erreur -->
        <div
          v-if="errorMessage"
          class="p-3 bg-red-50 border border-red-200 rounded-xl flex items-start gap-2.5 text-xs text-red-700 animate-in fade-in"
        >
          <AlertCircle class="w-4 h-4 shrink-0 mt-0.5 text-red-500" />
          <div class="flex-1 font-medium">{{ errorMessage }}</div>
        </div>

        <!-- Message de succès -->
        <div
          v-if="successMessage"
          class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-2.5 text-xs text-emerald-700 animate-in fade-in"
        >
          <CheckCircle2 class="w-4 h-4 shrink-0 mt-0.5 text-emerald-500" />
          <div class="flex-1 font-medium">{{ successMessage }}</div>
        </div>

        <!-- Champ 1 : Nom du groupe -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-gray-700 flex items-center justify-between">
            <span>Nom du groupe <span class="text-red-500">*</span></span>
            <span v-if="suggestedGroupsForSelectedLevel.length > 0" class="text-[11px] font-normal text-[#4F46E5] flex items-center gap-1">
              <Sparkles class="w-3 h-3" />
              Suggestions rapides
            </span>
          </label>
          <div class="relative">
            <input
              v-model="form.name"
              type="text"
              required
              placeholder="ex: Bac M1, Groupe 3ème Math B, 9B1..."
              class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl border border-gray-200 bg-gray-50/50 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5]/25 focus:bg-white transition-all placeholder:text-gray-400"
            />
          </div>
          <!-- Suggestions cliquables -->
          <div v-if="suggestedGroupsForSelectedLevel.length > 0" class="flex flex-wrap items-center gap-1.5 pt-1">
            <span class="text-[10px] text-gray-400">Exemples :</span>
            <button
              v-for="sug in suggestedGroupsForSelectedLevel"
              :key="sug"
              type="button"
              @click="form.name = sug"
              class="px-2 py-0.5 text-[10px] font-semibold bg-[#EEF2FF] hover:bg-[#EEF2FF] text-[#4F46E5] rounded-md border border-[#4F46E5]/25/60 transition-colors cursor-pointer"
            >
              {{ sug }}
            </button>
          </div>
          <p class="text-[11px] text-gray-400">Identifiant visuel qui sera affiché sur les feuilles d'appel et le planning.</p>
        </div>

        <!-- Champ 2 : Niveau scolaire (Importé de tunisianEducation.ts) -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-gray-700 flex items-center justify-between">
            <span>Niveau scolaire (Cursus Tunisien) <span class="text-red-500">*</span></span>
            <span class="text-[10px] px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold border border-emerald-200/60">
              Conforme Tunisie
            </span>
          </label>
          <div class="relative">
            <select
              v-model="form.level"
              required
              class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl border border-gray-200 bg-gray-50/50 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5]/25 focus:bg-white transition-all cursor-pointer font-medium"
            >
              <option disabled value="">Sélectionnez un niveau scolaire</option>

              <!-- Baccalauréat -->
              <optgroup label="Baccalauréat (4ème Année)">
                <option v-for="lvl in bacLevels" :key="lvl.id" :value="lvl.name">
                  {{ lvl.name }}
                </option>
              </optgroup>

              <!-- 3ème Année -->
              <optgroup label="3ème Année Secondaire">
                <option v-for="lvl in lycee3Levels" :key="lvl.id" :value="lvl.name">
                  {{ lvl.name }}
                </option>
              </optgroup>

              <!-- 2ème Année -->
              <optgroup label="2ème Année Secondaire">
                <option v-for="lvl in lycee2Levels" :key="lvl.id" :value="lvl.name">
                  {{ lvl.name }}
                </option>
              </optgroup>

              <!-- 1ère Année -->
              <optgroup label="1ère Année Secondaire">
                <option v-for="lvl in lyceeCommonLevels" :key="lvl.id" :value="lvl.name">
                  {{ lvl.name }}
                </option>
              </optgroup>

              <!-- Collège -->
              <optgroup label="Collège (Enseignement de Base)">
                <option v-for="lvl in collegeLevels" :key="lvl.id" :value="lvl.name">
                  {{ lvl.name }}
                </option>
              </optgroup>

              <!-- Autre -->
              <optgroup label="Autre cursus">
                <option value="Primaire">Enseignement Primaire</option>
                <option value="Universitaire / Supérieur">Universitaire / Supérieur</option>
                <option value="Formation Continue">Formation Continue</option>
              </optgroup>
            </select>
          </div>
        </div>

        <!-- Champ 3 : Matière enseignée -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-gray-700 flex items-center justify-between">
            <span>Matière enseignée <span class="text-red-500">*</span></span>
            <span class="text-[11px] font-normal text-[#4F46E5]">
              Tarif par défaut : <strong>{{ selectedSubjectDefaultPrice }} TND / séance</strong> ({{ selectedSubjectDefaultPrice * 4 }} TND / mois)
            </span>
          </label>
          <div class="relative">
            <select
              v-model="form.subject"
              required
              class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl border border-gray-200 bg-gray-50/50 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5]/25 focus:bg-white transition-all cursor-pointer font-medium"
            >
              <option disabled value="">Sélectionnez la matière</option>
              <option v-for="subj in normalizedSubjects" :key="subj" :value="subj">
                {{ subj }}
              </option>
            </select>
          </div>
          <p class="text-[11px] text-gray-400">
            Ce tarif par défaut sera utilisé automatiquement lors de l'ajout d'élèves à ce groupe.
          </p>
        </div>

        <!-- Champ 3b : Enseignant responsable (Administration / Secrétaire) -->
        <div v-if="allowTeacherSelect" class="space-y-1.5">
          <label class="block text-xs font-bold text-gray-700 flex items-center justify-between">
            <span>Enseignant responsable <span class="text-red-500">*</span></span>
            <span class="text-[11px] font-normal text-gray-500">Utilisé pour l'inscription automatique</span>
          </label>
          <select
            v-model="form.teacher_id"
            required
            class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl border border-gray-200 bg-gray-50/50 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5]/25 focus:bg-white transition-all cursor-pointer font-medium"
          >
            <option :value="undefined" disabled>Sélectionnez un enseignant</option>
            <option v-for="t in orderedTeachers" :key="t.id" :value="t.id">
              {{ t.name }} ({{ t.subject }})
            </option>
          </select>
        </div>

        <!-- Champ 4 : Capacité max (optionnel) -->
        <div class="grid grid-cols-2 gap-3 pt-1">
          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-700">
              Capacité maximale
            </label>
            <input
              v-model.number="form.max_capacity"
              type="number"
              min="1"
              max="50"
              placeholder="15 élèves"
              class="w-full px-3.5 py-2 rounded-xl border border-gray-200 bg-gray-50/50 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5]/25 focus:bg-white transition-all"
            />
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-700">
              Remarque / Salle (opt.)
            </label>
            <input
              v-model="form.notes"
              type="text"
              placeholder="ex: Salle 2, créneau samedi"
              class="w-full px-3.5 py-2 rounded-xl border border-gray-200 bg-gray-50/50 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5]/25 focus:bg-white transition-all"
            />
          </div>
        </div>

        <!-- Modal Footer Actions -->
        <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
          <button
            type="button"
            @click="handleClose"
            :disabled="loading"
            class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-100 text-xs font-bold transition-all cursor-pointer disabled:opacity-50"
          >
            Annuler
          </button>

          <button
            type="submit"
            :disabled="loading"
            class="px-5 py-2.5 rounded-xl bg-[#4F46E5] hover:bg-[#4F46E5] text-white text-xs font-bold shadow-md shadow-[#4F46E5]/20 transition-all flex items-center gap-2 cursor-pointer disabled:opacity-50"
          >
            <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
            <Plus v-else class="w-4 h-4" />
            <span>{{ loading ? 'Création en cours...' : 'Créer le groupe' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch } from 'vue';
import { Users, X, Plus, AlertCircle, CheckCircle2, Loader2, Sparkles } from 'lucide-vue-next';
import api from '../utils/api';
import { TUNISIAN_LEVELS, getSubjectsForLevel, getSuggestedGroups } from '../utils/tunisianEducation';
import { filterTeachersBySubject } from '../utils/teacherSubjects';

const props = defineProps<{
  isOpen: boolean;
  subjects?: string[];
  allowTeacherSelect?: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'groupCreated', group: any): void;
}>();

const loading = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const dbSubjectRecords = ref<any[]>([]);
const dbSubjects = computed(() => dbSubjectRecords.value.map((s: any) => s.name || s.subject).filter(Boolean));
const teachersList = ref<any[]>([]);

// Groupement structuré des niveaux scolaires tunisiens
const collegeLevels = computed(() => TUNISIAN_LEVELS.filter(l => l.cycle === 'college'));
const lyceeCommonLevels = computed(() => TUNISIAN_LEVELS.filter(l => l.id.startsWith('1_')));
const lycee2Levels = computed(() => TUNISIAN_LEVELS.filter(l => l.id.startsWith('2_')));
const lycee3Levels = computed(() => TUNISIAN_LEVELS.filter(l => l.id.startsWith('3_')));
const bacLevels = computed(() => TUNISIAN_LEVELS.filter(l => l.id.startsWith('4_bac')));

const defaultLevel = computed(() => bacLevels.value[0]?.name || '4ème Année Bac Mathématiques');

const suggestedGroupsForSelectedLevel = computed(() => {
  return getSuggestedGroups(form.level);
});

const normalizedSubjects = computed(() => {
  if (props.subjects && props.subjects.length > 0) {
    return props.subjects;
  }
  const set = new Set<string>();
  for (const s of dbSubjects.value) {
    if (s) set.add(s);
  }
  // Sujet recommandé pour le niveau sélectionné selon le cursus tunisien
  const levelSubjects = getSubjectsForLevel(form.level);
  for (const s of levelSubjects) {
    if (s) set.add(s);
  }
  if (set.size === 0) {
    [
      'Mathématiques',
      'Sciences Physiques',
      'Sciences de la Vie et de la Terre (SVT)',
      'Français',
      'Anglais',
      'Informatique',
      'Économie & Gestion',
      'Philosophie',
      'Arabe',
    ].forEach(s => set.add(s));
  }
  return Array.from(set);
});

const selectedSubjectRecord = computed(() => {
  const target = (form.subject || '').trim().toLowerCase();
  if (!target) return null;
  return dbSubjectRecords.value.find(
    (s: any) => (s.name || '').trim().toLowerCase() === target
  ) || null;
});

const selectedSubjectDefaultPrice = computed(() => {
  const rec = selectedSubjectRecord.value;
  if (!rec) return 15;
  const custom = Number(rec.default_price_per_session ?? 0);
  if (custom > 0) return custom;
  return Number(rec.effective_default_price_per_session ?? 15);
});

const orderedTeachers = computed(() => {
  if (!form.subject) return teachersList.value;
  const { list, matched } = filterTeachersBySubject(teachersList.value, form.subject);
  if (!matched || list.length === teachersList.value.length) return teachersList.value;
  const matchedIds = new Set(list.map((t: any) => t.id));
  const others = teachersList.value.filter((t: any) => !matchedIds.has(t.id));
  return [...list, ...others];
});

async function loadSubjects() {
  try {
    const res = await api.get('/api/subjects');
    dbSubjectRecords.value = res.data || [];
  } catch (err) {
    console.error('Erreur chargement matières:', err);
  }
}

async function loadTeachers() {
  if (!props.allowTeacherSelect) return;
  try {
    const res = await api.get('/api/teachers');
    teachersList.value = res.data || [];
  } catch (err) {
    console.error('Erreur chargement enseignants:', err);
  }
}

const form = reactive({
  name: '',
  level: defaultLevel.value,
  subject: '',
  teacher_id: undefined as number | undefined,
  max_capacity: 15,
  notes: '',
});

// Quand le niveau change, si la matière actuelle n'est pas dans la liste des matières possibles et si pas d'affectation fixe, mettre à jour
watch(
  () => form.level,
  (newLevel) => {
    if (!props.subjects || props.subjects.length === 0) {
      const levelSubjects = getSubjectsForLevel(newLevel);
      if (levelSubjects.length > 0 && !levelSubjects.includes(form.subject)) {
        form.subject = levelSubjects[0];
      }
    }
  }
);

watch(
  () => form.subject,
  (newSub) => {
    if (!props.allowTeacherSelect || !newSub || teachersList.value.length === 0) return;
    const { list, matched } = filterTeachersBySubject(teachersList.value, newSub);
    if (matched && list.length === 1) {
      form.teacher_id = list[0].id;
    } else if (form.teacher_id && matched && !list.some((t: any) => t.id === form.teacher_id)) {
      form.teacher_id = list[0]?.id;
    }
  }
);

// Initialiser les valeurs par défaut à l'ouverture du modal
watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      loadSubjects();
      loadTeachers();
      errorMessage.value = '';
      successMessage.value = '';
      form.name = '';
      form.level = defaultLevel.value;
      form.max_capacity = 15;
      form.notes = '';
      form.teacher_id = undefined;
      form.subject = normalizedSubjects.value[0] || 'Mathématiques';
    }
  },
  { immediate: true }
);

function handleClose() {
  if (loading.value) return;
  emit('close');
}

async function handleSubmit() {
  if (!form.name.trim()) {
    errorMessage.value = 'Le nom du groupe est obligatoire.';
    return;
  }

  if (!form.level) {
    errorMessage.value = 'Veuillez sélectionner un niveau scolaire.';
    return;
  }

  if (!form.subject) {
    errorMessage.value = 'Veuillez sélectionner une matière.';
    return;
  }

  if (props.allowTeacherSelect && !form.teacher_id) {
    errorMessage.value = 'Veuillez sélectionner un enseignant responsable.';
    return;
  }

  loading.value = true;
  errorMessage.value = '';
  successMessage.value = '';

  try {
    const payload: Record<string, any> = {
      name: form.name.trim(),
      level: form.level,
      subject: form.subject,
      subject_id: selectedSubjectRecord.value?.id || null,
      max_capacity: form.max_capacity || 15,
      notes: form.notes?.trim() || null,
    };
    if (props.allowTeacherSelect && form.teacher_id) {
      payload.teacher_id = form.teacher_id;
    }

    const res = await api.post('/api/groups', payload);

    successMessage.value = res.data?.message || 'Groupe créé avec succès !';
    
    // Informer le composant parent du nouveau groupe pour actualiser la liste
    emit('groupCreated', res.data?.group || res.data);

    // Fermer le modal après un bref instant pour confirmer la réussite
    setTimeout(() => {
      emit('close');
    }, 400);
  } catch (err: any) {
    console.error('Erreur lors de la création du groupe:', err);
    if (err.response?.data?.message) {
      errorMessage.value = err.response.data.message;
    } else if (err.response?.data?.errors) {
      const firstError = Object.values(err.response.data.errors)[0] as string[];
      errorMessage.value = Array.isArray(firstError) ? firstError[0] : String(firstError);
    } else {
      errorMessage.value = 'Impossible de créer le groupe. Veuillez réessayer.';
    }
  } finally {
    loading.value = false;
  }
}
</script>
