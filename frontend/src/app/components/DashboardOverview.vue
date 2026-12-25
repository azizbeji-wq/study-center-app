<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-2xl font-black text-gray-900 tracking-tight">Tableau de Bord</h2>
        <p class="text-xs text-gray-500 mt-1">Vue d'ensemble en temps réel et gestion opérationnelle du centre</p>
      </div>
      <button
        @click="loadStats(true)"
        class="min-h-[44px] px-4 py-2 text-xs bg-white border border-gray-200 text-gray-700 rounded-xl hover:bg-gray-50 shadow-xs flex items-center justify-center gap-2 font-bold transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#0F766E] cursor-pointer"
        aria-label="Actualiser les données du tableau de bord"
      >
        <RotateCw :class="['w-4 h-4 text-gray-600', { 'animate-spin': loading }]" />
        <span>Actualiser les données</span>
      </button>
    </div>

    <!-- BLOC ACTIONS RAPIDES (Directeur et Secrétaire) -->
    <div class="bg-white text-[#1E1A2B] rounded-2xl p-5 shadow-xs border border-[#E5E7EB]">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
        <div class="flex items-center gap-2">
          <Zap class="w-4 h-4 text-[#0F766E]" aria-hidden="true" />
          <h3 class="text-sm font-bold uppercase tracking-wider text-[#1E1A2B]">Actions rapides</h3>
        </div>
        <span class="text-sm text-[#5A5470] font-medium">Accès direct aux tâches fréquentes</span>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        <!-- Action 1 : Ajouter un élève -->
        <button
          @click="$emit('quick-action', 'add-student')"
          class="min-h-[44px] px-4 py-3 bg-[#0F766E] hover:bg-[#115E59] rounded-xl text-left font-bold text-sm text-white border border-[#0D9488] transition-colors flex items-center gap-3 cursor-pointer"
          title="Ouvrir le formulaire d'inscription d'un nouvel élève"
        >
          <div class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center shrink-0 text-white">
            <UserPlus class="w-4 h-4" aria-hidden="true" />
          </div>
          <div class="min-w-0">
            <p class="leading-tight">Ajouter un élève</p>
            <p class="text-xs font-normal text-white/85">Inscription et matières</p>
          </div>
        </button>

        <!-- Action 2 : Faire l'appel -->
        <button
          @click="$emit('quick-action', 'take-attendance')"
          class="min-h-[44px] px-4 py-3 bg-[#D97706] hover:bg-[#d8a91e] rounded-xl text-left font-bold text-sm text-[#1E1A2B] border border-[#D97706] transition-colors flex items-center gap-3 cursor-pointer"
          title="Pointer les présences d'une classe ou séance"
        >
          <div class="w-9 h-9 rounded-lg bg-[#1E1A2B]/10 flex items-center justify-center shrink-0 text-[#1E1A2B]">
            <UserCheck class="w-4 h-4" aria-hidden="true" />
          </div>
          <div class="min-w-0">
            <p class="leading-tight">Faire l'appel</p>
            <p class="text-xs font-normal text-[#1E1A2B]/85">Présences de groupe</p>
          </div>
        </button>

        <!-- Action 3 : Encaisser un paiement -->
        <button
          @click="$emit('quick-action', 'add-payment')"
          class="min-h-[44px] px-4 py-3 bg-[#D97706] hover:bg-[#d8a91e] rounded-xl text-left font-bold text-sm text-[#1E1A2B] border border-[#D97706] transition-colors flex items-center gap-3 cursor-pointer md:col-span-2 lg:col-span-1"
          title="Enregistrer un nouveau paiement et éditer un reçu"
        >
          <div class="w-9 h-9 rounded-lg bg-[#1E1A2B]/10 flex items-center justify-center shrink-0 text-[#1E1A2B]">
            <DollarSign class="w-4 h-4" aria-hidden="true" />
          </div>
          <div class="min-w-0">
            <p class="leading-tight">Encaisser un paiement</p>
            <p class="text-xs font-normal text-[#1E1A2B]/85">Reçus et cotisations</p>
          </div>
        </button>
      </div>
    </div>

    <!-- Demandes d'empêchement à traiter -->
    <PendingScheduleRequestsCard />

    <!-- Stats Grid (avec Indicateur Impayés Cliquable) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <!-- Total Élèves -->
      <div class="bg-white border border-gray-200/90 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
          <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
            <Users class="w-5 h-5 text-blue-600" />
          </div>
          <span class="text-xs text-green-600 flex items-center gap-1 font-semibold bg-green-50 px-2.5 py-0.5 rounded-full border border-green-200">
            <TrendingUp class="w-3 h-3" />
            {{ statsData.activeStudents }} actifs
          </span>
        </div>
        <p class="text-2xl font-bold text-gray-900 mb-1 tabular-nums">{{ statsData.totalStudents }}</p>
        <p class="text-xs font-bold text-gray-700">Total Élèves</p>
        <p class="text-[11px] text-gray-400 mt-0.5">{{ statsData.activeStudents }} réguliers</p>
      </div>

      <!-- Garderie -->
      <div class="bg-white border border-gray-200/90 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
          <div class="w-10 h-10 bg-[#F0FDFA] rounded-xl flex items-center justify-center">
            <Baby class="w-5 h-5 text-[#0F766E]" />
          </div>
          <span class="text-xs text-[#0F766E] font-semibold bg-[#F0FDFA] px-2.5 py-0.5 rounded-full border border-[#0D9488]/25">
            Garderie
          </span>
        </div>
        <p class="text-2xl font-bold text-gray-900 mb-1 tabular-nums">{{ daycareCount }}</p>
        <p class="text-xs font-bold text-gray-700">Élèves de garde</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Enfants inscrits</p>
      </div>

      <!-- INDICATEUR IMPAYÉS À RELANCER (CLIQUABLE) -->
      <div
        role="button"
        tabindex="0"
        @click="$emit('open-unpaid-dues')"
        @keydown.enter.prevent="$emit('open-unpaid-dues')"
        @keydown.space.prevent="$emit('open-unpaid-dues')"
        :class="[
          'bg-white rounded-2xl p-5 shadow-xs transition-all cursor-pointer group border-2',
          unpaidCount > 0
            ? 'border-amber-300 hover:border-amber-500 hover:shadow-md bg-gradient-to-br from-white via-amber-50/20 to-amber-100/30'
            : 'border-emerald-200 hover:border-emerald-400'
        ]"
        class="focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-amber-500 min-h-[44px]"
        :title="unpaidCount > 0 ? 'Cliquer pour ouvrir la liste des impayés à relancer' : 'Aucun impayé en attente'"
        aria-label="Impayés à relancer. Ouvrir les paiements filtrés."
      >
        <div class="flex items-center justify-between mb-3">
          <div
            :class="[
              'w-10 h-10 rounded-xl flex items-center justify-center',
              unpaidCount > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'
            ]"
          >
            <AlertCircle v-if="unpaidCount > 0" class="w-5 h-5" />
            <ShieldCheck v-else class="w-5 h-5" />
          </div>
          <span
            v-if="unpaidCount > 0"
            class="text-[11px] font-extrabold text-amber-800 bg-amber-100 px-2.5 py-0.5 rounded-full border border-amber-300 group-hover:bg-amber-200 transition-colors flex items-center gap-1"
          >
            <span>À relancer</span>
            <span class="text-xs">→</span>
          </span>
          <span
            v-else
            class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-full"
          >
            À jour
          </span>
        </div>

        <p class="text-2xl font-bold text-gray-900 mb-1 tabular-nums">
          {{ unpaidAmount.toFixed(2) }} <span class="text-sm font-bold text-gray-500">TND</span>
        </p>
        <p class="text-xs font-bold text-gray-900 flex items-center gap-1.5">
          <span>Impayés à relancer</span>
        </p>
        <p class="text-[11px] font-semibold text-amber-700 mt-0.5">
          {{ unpaidCount }} élève(s) en attente / retard
        </p>
      </div>

      <!-- Recettes ou Leçons -->
      <div v-if="showRevenue" class="bg-white border border-gray-200/90 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
          <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
            <DollarSign class="w-5 h-5 text-green-600" />
          </div>
          <span class="text-xs text-green-700 font-semibold bg-green-50 px-2.5 py-0.5 rounded-full border border-green-200">
            Encaissé
          </span>
        </div>
        <p class="text-2xl font-bold text-gray-900 mb-1 tabular-nums">{{ Number(statsData.totalRevenue).toFixed(2) }} TND</p>
        <p class="text-xs font-bold text-gray-700">Revenus perçus</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Mois en cours</p>
      </div>

      <div v-else class="bg-white border border-gray-200/90 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
          <div class="w-10 h-10 bg-[#F0FDFA] rounded-xl flex items-center justify-center">
            <Calendar class="w-5 h-5 text-[#0F766E]" />
          </div>
        </div>
        <p class="text-2xl font-bold text-gray-900 mb-1 tabular-nums">{{ statsData.weeklyLessons }}</p>
        <p class="text-xs font-bold text-gray-700">Leçons / Semaine</p>
        <p class="text-[11px] text-gray-400 mt-0.5">Planning d'activités</p>
      </div>
    </div>

    <!-- Section Détails Enseignants & Activité -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Teachers Performance -->
      <div class="bg-white border border-gray-200/90 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center gap-2 mb-4">
          <BookOpen class="w-5 h-5 text-[#0F766E]" />
          <h3 class="text-base font-black text-gray-900">Enseignants & Matières</h3>
        </div>
        <div class="space-y-3">
          <div
            v-for="teacher in topTeachers"
            :key="teacher.name"
            class="flex items-center justify-between p-3.5 bg-gray-50/75 rounded-xl border border-gray-100"
          >
            <div class="flex-1 min-w-0 pr-3">
              <p class="text-sm font-bold text-gray-900 truncate">{{ teacher.name }}</p>
              <p class="text-xs text-[#0F766E] font-medium truncate">{{ teacher.subject }}</p>
              <div v-if="showRevenue && teacher.teacher_share !== undefined" class="mt-1 flex items-center gap-2 text-[11px]">
                <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 inline-flex items-center gap-1">
                  <Coins class="w-3 h-3 text-emerald-600" />
                  <span>Part: {{ teacher.teacher_share }} TND/m</span>
                </span>
                <span v-if="teacher.center_share !== undefined" class="text-[#0F766E] font-semibold bg-[#F0FDFA] px-1.5 py-0.5 rounded border border-[#0D9488]/25">
                  Centre: +{{ teacher.center_share }} TND
                </span>
              </div>
            </div>
            <div class="flex gap-4 text-right shrink-0">
              <div>
                <p class="text-sm font-bold text-gray-900">{{ teacher.students }}</p>
                <p class="text-[10px] uppercase font-semibold text-gray-400">élèves</p>
              </div>
              <div>
                <p class="text-sm font-bold text-[#0F766E]">{{ teacher.lessons }}</p>
                <p class="text-[10px] uppercase font-semibold text-gray-400">leçons/sem</p>
              </div>
            </div>
          </div>
          <div v-if="topTeachers.length === 0" class="text-center py-6 text-sm text-gray-400">
            Aucun enseignant enregistré
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="bg-white border border-gray-200/90 rounded-2xl p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
          <div class="flex items-center gap-2">
            <Activity class="w-5 h-5 text-[#0F766E]" aria-hidden="true" />
            <h3 class="text-base font-black text-gray-900">Activité récente</h3>
          </div>
          <button
            v-if="loginActivityCount > 0"
            type="button"
            @click="showLoginActivities = !showLoginActivities"
            class="min-h-[44px] px-3 py-1.5 text-xs font-semibold text-[#0F766E] hover:bg-[#F0FDFA] rounded-lg transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0D9488]"
          >
            {{ showLoginActivities ? 'Masquer les connexions' : `Afficher les connexions (${loginActivityCount})` }}
          </button>
          <span v-else class="text-xs text-[#5A5470] font-medium">Historique en direct</span>
        </div>
        <div class="space-y-3">
          <div
            v-for="activity in displayedActivities"
            :key="activity.id"
            class="flex items-start gap-3 p-3 hover:bg-gray-50/80 rounded-xl transition-colors border border-gray-100/70"
          >
            <div
              :class="[
                'w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0',
                activity.type === 'payment' ? 'bg-emerald-100 text-emerald-600' :
                activity.type === 'student' ? 'bg-blue-100 text-blue-600' :
                activity.type === 'daycare' ? 'bg-[#F0FDFA] text-[#0F766E]' :
                activity.type === 'expense' ? 'bg-rose-100 text-rose-600' :
                activity.type === 'teacher' ? 'bg-teal-100 text-teal-600' :
                activity.type === 'account' ? 'bg-[#F0FDFA] text-[#0F766E]' :
                activity.type === 'attendance' ? 'bg-cyan-100 text-cyan-600' :
                'bg-[#F0FDFA] text-[#0F766E]'
              ]"
            >
              <DollarSign v-if="activity.type === 'payment'" class="w-4.5 h-4.5" />
              <Users v-else-if="activity.type === 'student'" class="w-4.5 h-4.5" />
              <Baby v-else-if="activity.type === 'daycare'" class="w-4.5 h-4.5" />
              <Receipt v-else-if="activity.type === 'expense'" class="w-4.5 h-4.5" />
              <UserPlus v-else-if="activity.type === 'teacher'" class="w-4.5 h-4.5" />
              <ShieldCheck v-else-if="activity.type === 'account'" class="w-4.5 h-4.5" />
              <UserCheck v-else-if="activity.type === 'attendance'" class="w-4.5 h-4.5" />
              <Calendar v-else class="w-4.5 h-4.5" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold text-gray-900 leading-snug">{{ activity.message }}</p>
              <div class="flex flex-wrap items-center gap-2 mt-1.5">
                <span
                  class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-bold"
                  :class="activity.user_role === 'secretary'
                    ? 'bg-[#F0FDFA] text-[#0F766E] border border-[#0D9488]/25'
                    : 'bg-[#F0FDFA] text-[#0F766E] border border-[#0D9488]/25'"
                >
                  <User class="w-3 h-3" />
                  <span>Par {{ activity.user_name || 'Directeur' }}</span>
                  <span class="text-[10px] font-medium opacity-80">({{ activity.user_role === 'secretary' ? 'Personnel' : 'Directeur' }})</span>
                </span>
                <span class="text-xs text-gray-400 flex items-center gap-1">
                  <Clock class="w-3 h-3" />
                  {{ activity.time }}
                </span>
              </div>
            </div>
          </div>
          <div v-if="displayedActivities.length === 0" class="text-center py-6 space-y-2">
            <p class="text-sm font-medium text-[#5A5470]">Aucune activité récente.</p>
            <button
              v-if="loginActivityCount > 0 && !showLoginActivities"
              type="button"
              @click="showLoginActivities = true"
              class="min-h-[44px] px-3 py-1.5 text-sm font-semibold text-[#0F766E] underline underline-offset-2 hover:bg-[#F0FDFA] rounded-lg cursor-pointer"
            >
              Afficher les connexions ({{ loginActivityCount }})
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import PendingScheduleRequestsCard from './PendingScheduleRequestsCard.vue';
import {
  Users, UserPlus, DollarSign, Calendar, TrendingUp, BookOpen, Baby,
  Activity, User, Clock, Receipt, ShieldCheck, UserCheck, Zap, AlertCircle, RotateCw, Coins
} from 'lucide-vue-next';
import api, { cachedGet } from '../utils/api';

const props = withDefaults(defineProps<{
  role?: 'director' | 'secretary';
}>(), {
  role: 'director'
});

defineEmits<{
  (e: 'quick-action', action: 'add-student' | 'take-attendance' | 'add-payment'): void;
  (e: 'open-unpaid-dues'): void;
}>();

const showRevenue = computed(() => props.role === 'director');

const loading = ref(false);
const daycareCount = ref(0);
const unpaidCount = ref(0);
const unpaidAmount = ref(0);

const statsData = ref({
  totalStudents: 0,
  activeStudents: 0,
  totalTeachers: 0,
  totalRevenue: 0,
  pendingPayments: 0,
  weeklyLessons: 0,
});

const topTeachers = ref<Array<{
  name: string;
  subject: string;
  students: number;
  lessons: number;
  teacher_share?: number;
  center_share?: number;
}>>([]);

interface ActivityItem {
  id: string | number;
  type: string;
  message: string;
  time: string;
  user_name?: string;
  user_role?: string;
  action?: string;
}

const recentActivity = ref<ActivityItem[]>([]);
const showLoginActivities = ref(false);

const isLoginActivity = (item: ActivityItem): boolean => {
  const action = (item.action || '').toLowerCase();
  const msg = (item.message || '').toLowerCase();
  return action === 'login' || msg.includes('connexion au système') || msg.includes("s'est connecté");
};

const loginActivityCount = computed(() => recentActivity.value.filter(isLoginActivity).length);

const displayedActivities = computed(() => {
  if (showLoginActivities.value) return recentActivity.value;
  return recentActivity.value.filter((item) => !isLoginActivity(item));
});

function applyStatsData(data: any) {
  if (data?.stats) {
    statsData.value = data.stats;
  }
  if (data?.topTeachers) {
    topTeachers.value = data.topTeachers;
  }
  if (data?.recentActivity) {
    recentActivity.value = data.recentActivity;
  }
}

function applyDaycareData(data: any) {
  if (Array.isArray(data)) {
    daycareCount.value = data.length;
  }
}

function applyDuesData(data: any) {
  if (data && data.totals) {
    const pCount = data.totals.pendingCount || 0;
    const oCount = data.totals.overdueCount || 0;
    unpaidCount.value = pCount + oCount;

    const pAmount = data.totals.pending || 0;
    const oAmount = data.totals.overdue || 0;
    unpaidAmount.value = pAmount + oAmount;
  }
}

async function loadStats(force = false) {
  loading.value = true;
  try {
    const [statsRes, daycareRes, duesRes] = await Promise.all([
      cachedGet('/api/stats', undefined, { force, onUpdate: applyStatsData }),
      cachedGet('/api/daycare', undefined, { force, onUpdate: applyDaycareData }),
      cachedGet('/api/payment-dues', undefined, { force, onUpdate: applyDuesData }),
    ]);

    applyStatsData(statsRes.data);
    applyDaycareData(daycareRes.data);
    applyDuesData(duesRes.data);
  } catch (e) {
    console.error('Erreur chargement statistiques:', e);
  } finally {
    loading.value = false;
  }
}

onMounted(() => loadStats(false));
</script>
