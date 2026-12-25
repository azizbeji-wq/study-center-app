<template>
  <div class="size-full bg-gray-50 flex flex-col min-h-screen">
    <!-- Bandeau public de maintenance -->
    <MaintenanceBanner
      :visible="maintenanceActive && (!user || user.role !== 'developer')"
      :message="maintenanceMessage"
    />

    <!-- Écran plein « Maintenance en cours » sur réponse 503 pour un non-developer -->
    <div
      v-if="maintenanceBlocked && user && user.role !== 'developer'"
      class="flex-1 flex items-center justify-center p-6 bg-[#F8FAFA]"
    >
      <div class="max-w-md w-full bg-white rounded-3xl border border-amber-200 shadow-xl p-8 text-center space-y-4">
        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 mx-auto flex items-center justify-center">
          <AlertTriangle class="w-6 h-6" />
        </div>
        <h1 class="text-xl font-bold text-gray-900">Maintenance en cours</h1>
        <p class="text-xs text-gray-600 leading-relaxed">
          {{ maintenanceMessage || 'La plateforme est temporairement indisponible pour maintenance. Merci de réessayer dans quelques instants.' }}
        </p>
        <div class="flex items-center justify-center gap-2 pt-2">
          <button
            type="button"
            @click="retryAfterMaintenance"
            class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-bold cursor-pointer"
          >
            Réessayer
          </button>
          <button
            type="button"
            @click="handleLogout()"
            class="px-4 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold cursor-pointer"
          >
            Déconnexion
          </button>
        </div>
      </div>
    </div>

    <LoginPage
      v-else-if="!user"
      :session-notice="sessionNotice"
      @login="handleLogin"
    />
    <template v-else>
      <DeveloperDashboard
        v-if="user.role === 'developer'"
        :user-name="user.name"
        @logout="handleLogout"
      />
      <DirectorDashboard
        v-else-if="activePortal === 'director'"
        :user-name="user.name"
        @switch-portal="switchPortal"
        @logout="handleLogout"
      />
      <SecretaryDashboard
        v-else-if="activePortal === 'secretary'"
        :user-name="user.name"
        :permissions="user.permissions"
        @switch-portal="switchPortal"
        @logout="handleLogout"
      />
      <TeacherDashboard
        v-else-if="activePortal === 'teacher'"
        :user-name="user.name"
        :primary-role="user.role"
        @switch-back="switchPortal(user.role)"
        @logout="handleLogout"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, defineAsyncComponent, onMounted, onUnmounted } from 'vue';
import { AlertTriangle } from 'lucide-vue-next';
import LoginPage from './components/LoginPage.vue';
import MaintenanceBanner from './components/MaintenanceBanner.vue';
import api from './utils/api';
import {
  checkSessionValidity,
  clearSession,
  getStoredUser,
  consumeNotice,
  startSessionMonitor,
} from './utils/session';

const DeveloperDashboard = defineAsyncComponent(() => import('./components/DeveloperDashboard.vue'));
const DirectorDashboard = defineAsyncComponent(() => import('./components/DirectorDashboard.vue'));
const SecretaryDashboard = defineAsyncComponent(() => import('./components/SecretaryDashboard.vue'));
const TeacherDashboard = defineAsyncComponent(() => import('./components/TeacherDashboard.vue'));

type UserRole = 'director' | 'secretary' | 'teacher' | 'developer';

interface User {
  role: UserRole;
  name: string;
  permissions?: string[];
}

const user = ref<User | null>(null);
const activePortal = ref<UserRole>('director');
const sessionNotice = ref<string>('');
const maintenanceActive = ref(false);
const maintenanceMessage = ref<string | null>(null);
const maintenanceBlocked = ref(false);

let stopMonitor: (() => void) | null = null;
let statusPollId: number | null = null;

const resolveAllowedPortal = (
  role: UserRole,
  candidate?: string | null,
  permissions?: string[]
): UserRole => {
  if (role === 'developer') {
    return 'developer';
  }
  if (role === 'director') {
    return candidate === 'teacher' ? 'teacher' : 'director';
  }
  if (role === 'secretary') {
    const canSwitchToTeacher = Array.isArray(permissions) && permissions.includes('teacher_portal');
    if (candidate === 'teacher' && canSwitchToTeacher) {
      return 'teacher';
    }
    return 'secretary';
  }
  return 'teacher';
};

const switchPortal = (portal: UserRole) => {
  if (!user.value) return;
  const safePortal = resolveAllowedPortal(user.value.role, portal, user.value.permissions);
  activePortal.value = safePortal;
  sessionStorage.setItem('active_portal', safePortal);
};

const fetchSystemStatus = async () => {
  try {
    const res = await api.get('/api/system/status');
    const isMaint = Boolean(res.data?.maintenance);
    maintenanceActive.value = isMaint;
    maintenanceMessage.value = res.data?.message || null;
    if (!isMaint) {
      maintenanceBlocked.value = false;
    }
  } catch {
    // Non-blocking
  }
};

const startStatusPolling = () => {
  if (statusPollId !== null) {
    window.clearInterval(statusPollId);
  }
  statusPollId = window.setInterval(fetchSystemStatus, 60_000);
};

const stopStatusPolling = () => {
  if (statusPollId !== null) {
    window.clearInterval(statusPollId);
    statusPollId = null;
  }
};

const onMaintenanceEvent = (e: Event) => {
  const custom = e as CustomEvent<{ message?: string }>;
  maintenanceActive.value = true;
  maintenanceMessage.value = custom.detail?.message || 'Maintenance en cours.';
  if (user.value && user.value.role !== 'developer') {
    maintenanceBlocked.value = true;
  }
};

const retryAfterMaintenance = async () => {
  await fetchSystemStatus();
  if (!maintenanceActive.value) {
    maintenanceBlocked.value = false;
  }
};

const onSessionExpired = (message: string) => {
  handleLogout(message);
};

onMounted(() => {
  window.addEventListener('app:maintenance', onMaintenanceEvent);

  // Vérification du statut public de maintenance au chargement
  fetchSystemStatus();

  // 1. Récupération d'un éventuel message d'expiration
  const pendingNotice = consumeNotice();
  if (pendingNotice) {
    sessionNotice.value = pendingNotice;
  }

  // 2. Vérification des règles d'expiration (1h fermé / 2h ouvert)
  const status = checkSessionValidity();
  if (!status.isValid) {
    if (status.message) {
      sessionNotice.value = status.message;
    }
    clearSession(sessionNotice.value);
    user.value = null;
    return;
  }

  // 3. Restauration de l'utilisateur actif
  const savedUser = getStoredUser();
  if (savedUser) {
    user.value = savedUser;
    const savedPortal = sessionStorage.getItem('active_portal');
    activePortal.value = resolveAllowedPortal(savedUser.role, savedPortal, savedUser.permissions);
    sessionStorage.setItem('active_portal', activePortal.value);
    stopMonitor = startSessionMonitor(onSessionExpired);
    startStatusPolling();
  } else {
    user.value = null;
  }
});

onUnmounted(() => {
  window.removeEventListener('app:maintenance', onMaintenanceEvent);
  stopStatusPolling();
  if (stopMonitor) {
    stopMonitor();
    stopMonitor = null;
  }
});

const handleLogin = (role: UserRole, name: string, permissions?: string[]) => {
  user.value = { role, name, permissions };
  activePortal.value = resolveAllowedPortal(role, role, permissions);
  sessionStorage.setItem('active_portal', activePortal.value);
  sessionNotice.value = '';
  maintenanceBlocked.value = false;

  if (stopMonitor) {
    stopMonitor();
  }
  stopMonitor = startSessionMonitor(onSessionExpired);
  startStatusPolling();
};

const handleLogout = (reason?: string) => {
  stopStatusPolling();
  if (stopMonitor) {
    stopMonitor();
    stopMonitor = null;
  }

  api.post('/api/logout').catch(() => {});

  sessionStorage.removeItem('active_portal');
  clearSession(reason);
  user.value = null;
  maintenanceBlocked.value = false;
  sessionNotice.value = reason || '';
};
</script>
