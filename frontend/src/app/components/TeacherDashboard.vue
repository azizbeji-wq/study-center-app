<template>
  <div class="size-full flex bg-gray-50 overflow-hidden">
    <!-- Overlay Mobile -->
    <div
      v-if="isMobileMenuOpen"
      class="fixed inset-0 bg-gray-900/50 z-40 md:hidden transition-opacity"
      @click="isMobileMenuOpen = false"
    ></div>

    <!-- Sidebar / Drawer -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-50 w-64 bg-white text-[#1E1A2B] border-r border-[#E5E7EB] flex flex-col transition-transform duration-300 md:translate-x-0 md:static shrink-0',
        isMobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
      ]"
    >
      <!-- Sidebar Header (Logo) -->
      <div class="h-16 flex items-center px-6 border-b border-[#E5E7EB] gap-3 shrink-0">
        <div class="w-9 h-9 bg-white rounded-lg border border-[#E5E7EB] p-1 flex items-center justify-center shadow-xs shrink-0">
          <img src="/logo.png" alt="Logo" class="w-full h-full object-contain" />
        </div>
        <div class="min-w-0">
          <h1 class="text-base font-bold text-[#1E1A2B] leading-tight truncate">{{ centerName }}</h1>
          <p class="text-xs text-[#5A5470] flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-[#E0705A] inline-block" aria-hidden="true"></span>
            <span>Espace Enseignant</span>
          </p>
        </div>
      </div>

      <!-- Navigation Links -->
      <div class="px-3 pt-3 pb-1 shrink-0 flex items-center gap-1.5">
        <button
          @click="isSearchOpen = true"
          class="flex-1 min-h-[44px] px-3 py-2 rounded-xl bg-[#F3F0FF]/70 hover:bg-[#F3F0FF]/70 border border-[#7C3AED]/25/80 text-[#7C3AED] text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer group shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#7C3AED]"
          aria-label="Recherche rapide d'élèves (Touche /)"
        >
          <div class="flex items-center gap-2">
            <Search class="w-4 h-4 text-[#7C3AED]" />
            <span>Rechercher...</span>
          </div>
          <kbd class="px-1.5 py-0.5 text-[10px] bg-white border border-[#7C3AED]/25 rounded text-[#7C3AED] font-mono shadow-2xs">/</kbd>
        </button>
        <button
          @click="isGuideOpen = true"
          class="min-h-[44px] min-w-[44px] px-2.5 rounded-xl bg-[#7C3AED]/10 hover:bg-[#7C3AED]/20 border border-[#7C3AED]/20 text-[#7C3AED] text-xs font-bold flex items-center justify-center gap-1 transition-colors cursor-pointer shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#7C3AED]"
          aria-label="Guide d'utilisation (Touche ?)"
          title="Guide d'utilisation (Touche ?)"
        >
          <BookOpen class="w-4 h-4" />
          <span class="inline-flex items-center justify-center w-4 h-4 text-[10px] font-black rounded-full bg-[#7C3AED] text-white">?</span>
        </button>
      </div>

      <nav class="flex-1 overflow-y-auto py-3 px-3 flex flex-col gap-1">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          @click="selectTab(tab.id)"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all text-left text-sm font-medium w-full min-h-[44px] cursor-pointer',
            activeTab === tab.id
              ? 'bg-[#F3F0FF] text-[#7C3AED] font-bold'
              : 'text-[#5A5470] hover:bg-[#F5F5F7] hover:text-[#1E1A2B]'
          ]"
        >
          <span
            v-if="activeTab === tab.id"
            class="w-2 h-2 rounded-full bg-[#F59E0B] shrink-0"
            aria-hidden="true"
          ></span>
          <component
            :is="tab.icon"
            :class="['w-5 h-5 shrink-0', activeTab === tab.id ? 'text-[#7C3AED]' : 'text-[#5A5470]']"
            aria-hidden="true"
          />
          <span class="truncate">{{ tab.label }}</span>
          <span
            v-if="tab.badge"
            class="ml-auto text-[10px] px-2 py-0.5 rounded-full font-bold bg-[#F3F0FF] text-[#7C3AED]"
          >
            {{ tab.badge }}
          </span>
        </button>
      </nav>

      <!-- Résumé Enseignant & Profil (Bas de sidebar) -->
      <div class="p-4 border-t border-gray-200 flex flex-col gap-2 shrink-0">
        <!-- Bouton Retour au Rôle Principal (Direction ou Secrétariat) -->
        <button
          v-if="primaryRole !== 'teacher'"
          @click="$emit('switch-back'); isMobileMenuOpen = false"
          class="w-full flex items-center justify-between p-2.5 rounded-xl bg-[#7C3AED] hover:from-indigo-100 hover:to-blue-100 border border-[#7C3AED]/25 text-[#7C3AED] transition-all shadow-2xs group cursor-pointer"
          :title="primaryRole === 'director' ? 'Retourner à l\'espace Direction' : 'Retourner à l\'espace Personnel'"
        >
          <div class="flex items-center gap-2 min-w-0">
            <component :is="primaryRole === 'director' ? Building2 : ClipboardList" class="w-4 h-4 text-[#7C3AED] shrink-0" />
            <div class="text-left min-w-0">
              <p class="text-xs font-bold leading-tight truncate">
                {{ primaryRole === 'director' ? 'Retour Direction' : 'Retour Secrétariat' }}
              </p>
              <p class="text-[10px] text-[#7C3AED] font-medium truncate">Quitter mode enseignant</p>
            </div>
          </div>
          <span class="text-xs font-bold text-[#7C3AED] group-hover:text-[#7C3AED] group-hover:-translate-x-0.5 transition-transform shrink-0">←</span>
        </button>

        <!-- Carte Enseignant -->
        <button
          @click="showAccountModal = true; isMobileMenuOpen = false"
          class="flex items-center gap-2.5 p-2 rounded-xl border border-transparent hover:bg-[#F3F0FF]/60 transition-all text-left group min-h-[44px]"
        >
          <div class="w-9 h-9 rounded-xl bg-[#F3F0FF] text-[#7C3AED] flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
            {{ currentDisplayName ? currentDisplayName.charAt(0).toUpperCase() : 'P' }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-gray-900 truncate group-hover:text-[#7C3AED]">{{ currentDisplayName }}</p>
            <p class="text-[10px] text-gray-500 truncate">{{ teacherProfile?.subject || 'Enseignant' }}</p>
          </div>
          <UserCog class="w-4 h-4 text-gray-400 group-hover:text-[#7C3AED] shrink-0" />
        </button>

        <button
          @click="$emit('logout')"
          class="flex items-center gap-2.5 p-2 rounded-xl text-gray-600 hover:bg-red-50 hover:text-red-600 transition-all text-left w-full min-h-[44px]"
        >
          <LogOut class="w-5 h-5 text-gray-400 group-hover:text-red-500" />
          <span class="text-sm font-medium">Déconnexion</span>
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col min-w-0">
      <!-- Mobile Header -->
      <header class="md:hidden bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 shrink-0">
        <div class="flex items-center gap-3">
          <button
            @click="isMobileMenuOpen = true"
            aria-label="Menu"
            :aria-expanded="isMobileMenuOpen"
            class="p-2 -ml-2 text-gray-600 hover:bg-gray-100 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center"
          >
            <Menu class="w-6 h-6" />
          </button>
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 bg-white rounded-lg border border-gray-200 p-1 flex items-center justify-center shadow-xs">
              <img src="/logo.png" alt="Logo" class="w-full h-full object-contain" />
            </div>
            <div>
              <h1 class="text-sm font-bold text-gray-900 leading-tight">Centre d'Études</h1>
              <p class="text-[10px] font-semibold text-[#7C3AED]">Portail Enseignant</p>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            @click="isSearchOpen = true"
            class="px-2.5 py-1.5 rounded-lg bg-gray-100 border border-gray-200 text-gray-700 text-xs font-bold flex items-center gap-1.5 hover:bg-gray-200 transition-colors cursor-pointer min-h-[44px]"
            aria-label="Rechercher des élèves"
          >
            <Search class="w-4 h-4 text-gray-500" />
            <span class="text-xs">Rechercher</span>
          </button>

          <GuideButton color-scheme="violet" keyboard-hint="Touche ?" @open="isGuideOpen = true" />

          <button
            v-if="primaryRole !== 'teacher'"
            @click="$emit('switch-back')"
            class="px-2.5 py-1.5 rounded-lg bg-[#F3F0FF] border border-[#7C3AED]/25 text-[#7C3AED] text-xs font-bold flex items-center gap-1 hover:bg-[#F3F0FF] transition-colors shadow-2xs cursor-pointer min-h-[44px]"
            :title="primaryRole === 'director' ? 'Retourner à la Direction' : 'Retourner au Secrétariat'"
          >
            <span>←</span>
            <span class="text-[11px]">{{ primaryRole === 'director' ? 'Direction' : 'Personnel' }}</span>
          </button>

          <button
            @click="showAccountModal = true"
            class="w-8 h-8 rounded-lg bg-[#F3F0FF] text-[#7C3AED] flex items-center justify-center font-bold text-xs"
          >
            {{ currentDisplayName ? currentDisplayName.charAt(0).toUpperCase() : 'P' }}
          </button>
        </div>
      </header>

      <!-- Bannière Mode Double Rôle (Directeur ou Personnel en Mode Enseignant) -->
      <div v-if="primaryRole !== 'teacher'" class="px-4 md:px-6 pt-4 shrink-0">
        <div class="bg-[#7C3AED] text-white rounded-2xl p-3.5 px-4.5 shadow-sm border border-[#7C3AED]/25/30 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-white shadow-xs shrink-0">
              <component :is="primaryRole === 'director' ? Building2 : ClipboardList" class="w-5 h-5" />
            </div>
            <div>
              <div class="flex items-center gap-2">
                <p class="text-xs font-black uppercase tracking-wider text-indigo-200">Mode Enseignant Actif</p>
                <span class="text-[10px] font-bold bg-white/25 px-2 py-0.5 rounded-full text-white">
                  {{ primaryRole === 'director' ? 'Compte Directeur' : 'Compte Personnel' }}
                </span>
              </div>
              <p class="text-xs text-indigo-100 mt-0.5">
                Vous gérez ici vos propres classes, planning et fiches d'appel en tant qu'enseignant du centre.
              </p>
            </div>
          </div>

          <button
            @click="$emit('switch-back')"
            class="px-3.5 py-2 bg-white hover:bg-[#F3F0FF] text-[#7C3AED] font-bold rounded-xl text-xs transition-all flex items-center gap-1.5 shadow-sm shrink-0 cursor-pointer"
          >
            <span>← Revenir {{ primaryRole === 'director' ? 'à la Direction' : 'au Secrétariat' }}</span>
          </button>
        </div>
      </div>

      <!-- Bannière d'accueil & métriques Enseignant -->
      <div v-if="teacherProfile" class="px-4 md:px-6 pt-4 shrink-0 hidden sm:block">
        <div class="bg-white rounded-2xl p-4 border border-gray-200/90 shadow-2xs flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-[#7C3AED] text-white flex items-center justify-center font-black text-sm shadow-sm">
              {{ currentDisplayName.charAt(0).toUpperCase() }}
            </div>
            <div>
              <div class="flex items-center gap-2">
                <h2 class="text-sm font-black text-gray-900">{{ currentDisplayName }}</h2>
                <span class="text-[10px] bg-[#F3F0FF] text-[#7C3AED] border border-[#7C3AED]/25/80 px-2 py-0.5 rounded-full font-bold">
                  {{ teacherProfile.subject }}
                </span>
              </div>
              <p class="text-xs text-gray-500 mt-0.5">
                {{ teacherProfile.groups_count }} groupe(s) assigné(s) • {{ teacherProfile.student_count }} élève(s) inscrit(s)
              </p>
            </div>
          </div>

          <!-- Métriques rapides -->
          <div class="flex items-center gap-3 text-xs">
            <div class="bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">
              <span class="text-gray-400 block text-[10px] font-bold uppercase">Cours/semaine</span>
              <span class="font-extrabold text-gray-900 tabular-nums">{{ teacherSchedule.length || teacherProfile.weekly_lessons || 0 }} séances</span>
            </div>

            <div class="bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">
              <span class="text-gray-400 block text-[10px] font-bold uppercase">Régularisation</span>
              <span
                :class="[
                  'font-extrabold inline-flex items-center gap-1',
                  teacherProfile.payout_status === 'paid' ? 'text-emerald-600' : 'text-amber-600'
                ]"
              >
                <span :class="['w-1.5 h-1.5 rounded-full', teacherProfile.payout_status === 'paid' ? 'bg-emerald-500' : 'bg-amber-500']"></span>
                {{ teacherProfile.payout_status === 'paid' ? 'Rémunéré' : 'En attente' }}
              </span>
            </div>

            <button
              @click="selectTab('attendance')"
              class="px-3 py-2 bg-[#7C3AED] hover:bg-[#7C3AED] text-white font-bold rounded-xl text-xs transition-all flex items-center gap-1.5 shadow-sm shadow-[#7C3AED]/20 cursor-pointer"
            >
              <UserCheck class="w-3.5 h-3.5" />
              <span>Faire l'appel</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Content Area -->
      <div class="flex-1 overflow-auto p-4 md:p-6 relative">
        <NewHereBanner
          :tab="activeTab as TabKey"
          role="teacher"
          :has-tour-steps="currentTourSteps.length > 0"
          @start-tour="startTour"
        />

        <!-- Onglet 0 : Mes Séances d'Aujourd'hui (Accueil) -->
        <div v-if="activeTab === 'today'" class="space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-[#F3F0FF] text-[#7C3AED] text-xs font-bold mb-1">
                <Sparkles class="w-3.5 h-3.5" />
                <span>Accueil Enseignant</span>
              </div>
              <h2 class="text-2xl font-black text-gray-900 tracking-tight">Mes Séances d'Aujourd'hui</h2>
              <p class="text-xs text-gray-500 mt-0.5">
                {{ currentFullDateText }} • {{ todaySessions.length }} séance(s) programmée(s)
              </p>
            </div>

            <button
              @click="fetchScheduleData"
              :disabled="loadingSchedule"
              class="min-h-[44px] px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition-colors flex items-center justify-center gap-2 shadow-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#7C3AED]"
              aria-label="Actualiser mes séances d'aujourd'hui"
            >
              <RotateCw :class="['w-3.5 h-3.5', loadingSchedule ? 'animate-spin text-[#7C3AED]' : '']" />
              <span>Actualiser mes séances</span>
            </button>
          </div>

          <!-- Alerte si des cours existent mais aucun groupe n'est créé -->
          <div
            v-if="!loadingSchedule && !loadingGroups && teacherSchedule.length > 0 && groupsList.length === 0"
            role="status"
            class="rounded-2xl bg-[#F3F0FF] border border-[#F59E0B] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <p class="text-sm font-semibold text-[#1E1A2B]">
              Vos cours ne sont liés à aucun groupe. Créez un groupe pour faire l'appel.
            </p>
            <button
              type="button"
              @click="showCreateGroupModal = true"
              class="min-h-[44px] px-4 py-2 rounded-xl bg-[#7C3AED] hover:bg-[#6D28D9] text-white text-sm font-bold shrink-0 cursor-pointer"
            >
              Créer un groupe
            </button>
          </div>

          <TeacherQuickActions
            :actions="quickActions"
            :permissions="userPermissions"
            :is-director="primaryRole === 'director'"
            @action="handleQuickAction"
          />

          <!-- Suivi des demandes d'empêchement -->
          <section
            v-if="scheduleRequests.length > 0"
            aria-labelledby="teacher-requests-heading"
            class="rounded-2xl bg-[#F6F4FA] border border-[#E3DDF0] p-4 space-y-2.5"
          >
            <h3 id="teacher-requests-heading" class="text-sm font-bold text-[#1E1A2B]">
              Mes demandes d'empêchement
            </h3>
            <ul class="space-y-2">
              <li
                v-for="req in scheduleRequests"
                :key="req.id"
                class="rounded-xl bg-white border border-[#E3DDF0] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-sm"
              >
                <div class="min-w-0">
                  <span class="font-bold text-[#1E1A2B]">{{ req.group_name }}</span>
                  <span class="text-[#5A5470]"> • {{ req.session_date }} • {{ req.type }}</span>
                  <p class="text-[#5A5470] mt-0.5">{{ req.reason }}</p>
                </div>
                <span
                  :class="[
                    'px-2.5 py-1 rounded-full font-bold shrink-0 text-sm',
                    req.status === 'acceptée'
                      ? 'bg-[#DDF1E6] text-[#14573C]'
                      : req.status === 'refusée'
                        ? 'bg-[#F9DDD7] text-[#8A271B]'
                        : 'bg-[#FBEBB5] text-[#6B4700]'
                  ]"
                >
                  {{ formatRequestStatus(req.status) }}
                </span>
              </li>
            </ul>
          </section>

          <!-- Liste des cartes de séances du jour -->
          <div v-if="todaySessions.length > 0" data-tour="teacher-today-cards" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
              v-for="session in todaySessions"
              :key="session.id"
              class="bg-white rounded-2xl p-5 border-2 border-[#7C3AED]/25 hover:border-[#7C3AED]/25 shadow-xs hover:shadow-md transition-all flex flex-col justify-between"
            >
              <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                  <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-[#F3F0FF] text-[#7C3AED] flex items-center justify-center font-bold text-xs">
                      <Clock class="w-4 h-4" />
                    </span>
                    <span class="text-sm font-black text-gray-900">{{ session.time }}</span>
                  </div>
                  <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-[#F3F0FF] text-[#7C3AED] border border-[#7C3AED]/25">
                    {{ formatRoomLabel(session.room) }}
                  </span>
                </div>

                <h3 class="text-base font-black text-gray-900 mb-1">{{ session.subject }}</h3>
                <p class="text-xs text-gray-600 mb-2">
                  Groupe : <strong class="text-gray-900">{{ session.group_name || 'Général' }}</strong>
                  <span v-if="session.level" class="text-gray-400"> ({{ session.level }})</span>
                </p>
              </div>

              <div class="pt-4 mt-2 border-t border-gray-100">
                <button
                  @click="handleTakeAttendanceFromSchedule({ group_name: session.group_name, subject_name: session.subject })"
                  data-tour="teacher-attendance-btn"
                  class="min-h-[44px] w-full px-4 py-2.5 bg-[#7C3AED] hover:bg-[#7C3AED] active:bg-[#7C3AED] text-white rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm shadow-[#7C3AED]/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#7C3AED] cursor-pointer"
                  :aria-label="`Faire l'appel pour le cours de ${session.subject} avec le groupe ${session.group_name}`"
                >
                  <UserCheck class="w-4 h-4" />
                  <span>Faire l'appel</span>
                </button>
              </div>
            </div>
          </div>

          <!-- État vide : aucune séance aujourd'hui -->
          <div
            v-else-if="!loadingSchedule"
            class="bg-white rounded-2xl p-8 border border-gray-200/90 text-center max-w-lg mx-auto space-y-4 shadow-xs"
          >
            <div class="w-16 h-16 rounded-2xl bg-[#F3F0FF] text-[#7C3AED] flex items-center justify-center mx-auto">
              <Coffee class="w-8 h-8 stroke-[1.5]" />
            </div>
            <div class="space-y-1">
              <h3 class="text-lg font-black text-gray-900">Aucune séance aujourd'hui</h3>
              <p class="text-xs text-gray-500 leading-relaxed">
                Vous n'avez aucun cours programmé pour ce <strong>{{ currentDayName }}</strong>.
                Profitez de votre journée ou consultez votre planning hebdomadaire complet.
              </p>
            </div>
            <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
              <button
                @click="selectTab('schedule')"
                class="min-h-[44px] px-4 py-2.5 bg-[#7C3AED] hover:bg-[#7C3AED] text-white rounded-xl text-xs font-bold transition-all shadow-sm shadow-[#7C3AED]/20 flex items-center gap-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#7C3AED]"
              >
                <Calendar class="w-4 h-4" />
                <span>Consulter tout le planning</span>
              </button>
              <button
                @click="selectTab('attendance')"
                class="min-h-[44px] px-4 py-2.5 bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 rounded-xl text-xs font-bold transition-all shadow-2xs flex items-center gap-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-gray-300"
              >
                <UserCheck class="w-4 h-4" />
                <span>Faire un appel libre</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Onglet 1 : Emploi du Temps -->
        <TeacherSchedule
          v-if="activeTab === 'schedule'"
          :teacher-name="currentDisplayName"
          :subjects="teacherSubjects"
          @take-attendance="handleTakeAttendanceFromSchedule"
        />

        <!-- Onglet 2 : Mes Groupes & Élèves -->
        <div v-else-if="activeTab === 'groups'" class="space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-[#F3F0FF] text-[#7C3AED] text-xs font-bold mb-1">
                <Users class="w-3.5 h-3.5" />
                <span>Groupes Pédagogiques</span>
              </div>
              <h2 class="text-2xl font-black text-gray-900 tracking-tight">Mes Groupes & Élèves</h2>
              <p class="text-xs text-gray-500 mt-0.5">Effectifs de vos classes, niveaux scolaires et créneaux associés</p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
              <button
                @click="showCreateGroupModal = true"
                class="px-3.5 py-2 bg-[#7C3AED] hover:bg-[#7C3AED] text-white rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm shadow-[#7C3AED]/20 cursor-pointer"
              >
                <Plus class="w-3.5 h-3.5" />
                <span>Créer un groupe</span>
              </button>

              <button
                @click="fetchGroups"
                :disabled="loadingGroups"
                class="px-3 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition-colors flex items-center gap-1.5 shadow-2xs shrink-0 cursor-pointer"
              >
                <RotateCw :class="['w-3.5 h-3.5', loadingGroups ? 'animate-spin text-[#7C3AED]' : '']" />
                <span>Actualiser</span>
              </button>
            </div>
          </div>

          <!-- Chargement -->
          <div v-if="loadingGroups" class="flex justify-center py-16">
            <div class="w-8 h-8 border-4 border-[#7C3AED]/25 border-t-transparent rounded-full animate-spin"></div>
          </div>

          <!-- Aucun groupe -->
          <div
            v-else-if="groupsList.length === 0"
            class="bg-white rounded-2xl border border-gray-200 p-12 text-center max-w-lg mx-auto space-y-4"
          >
            <div class="w-14 h-14 bg-[#F3F0FF] text-[#7C3AED] rounded-2xl flex items-center justify-center mx-auto">
              <Users class="w-7 h-7" />
            </div>
            <h3 class="text-base font-bold text-gray-900">Aucun groupe assigné</h3>
            <p class="text-xs text-gray-500 leading-relaxed">
              Aucun groupe d'élèves n'est actuellement lié à votre compte enseignant. Vous pouvez créer directement vos propres groupes pédagogiques.
            </p>
            <div class="pt-2">
              <button
                @click="showCreateGroupModal = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#7C3AED] hover:bg-[#7C3AED] text-white rounded-xl text-xs font-bold transition-all shadow-sm shadow-[#7C3AED]/20 cursor-pointer"
              >
                <Plus class="w-4 h-4" />
                <span>Créer un groupe</span>
              </button>
            </div>
          </div>

          <!-- Liste des cartes de groupe -->
          <div v-else data-tour="teacher-groups-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
              v-for="grp in groupsList"
              :key="grp.group_name"
              class="bg-white rounded-2xl p-5 border border-gray-200/90 shadow-xs hover:border-[#7C3AED]/25 hover:shadow-md transition-all flex flex-col justify-between"
            >
              <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                  <div class="w-10 h-10 rounded-xl bg-[#F3F0FF] text-[#7C3AED] flex items-center justify-center font-bold">
                    <Users class="w-5 h-5" />
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="text-xs font-extrabold text-[#7C3AED] bg-[#F3F0FF] px-2.5 py-1 rounded-full border border-[#7C3AED]/25/70">
                      {{ grp.student_count }} élève(s)
                    </span>
                    <button
                      @click="openEditGroup(grp)"
                      class="p-1.5 text-gray-400 hover:text-[#7C3AED] hover:bg-[#F3F0FF] rounded-lg transition-colors cursor-pointer"
                      title="Modifier les informations du groupe"
                    >
                      <Pencil class="w-3.5 h-3.5" />
                    </button>
                    <button
                      @click="deleteGroup(grp)"
                      class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors cursor-pointer"
                      title="Supprimer ce groupe"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>

                <h3 class="text-base font-black text-gray-900 mb-1">{{ grp.group_name }}</h3>
                <p class="text-xs text-gray-500 mb-3">
                  Niveau : <span class="font-bold text-gray-700">{{ grp.level }}</span>
                </p>

                <!-- Matières -->
                <div class="flex flex-wrap gap-1.5 mb-4">
                  <span
                    v-for="sub in grp.subjects"
                    :key="sub"
                    class="text-[11px] font-semibold bg-gray-100 text-gray-700 px-2 py-0.5 rounded-md"
                  >
                    {{ sub }}
                  </span>
                </div>

                <!-- Créneaux hebdomadaires -->
                <div v-if="grp.schedule_slots && grp.schedule_slots.length > 0" class="space-y-1.5 pt-3 border-t border-gray-100 text-xs text-gray-600">
                  <div v-for="(slot, sIdx) in grp.schedule_slots" :key="sIdx" class="flex items-center justify-between text-[11px]">
                    <span class="font-bold text-gray-800">{{ slot.day }}</span>
                    <span>{{ slot.time }} ({{ formatRoomLabel(slot.room) }})</span>
                  </div>
                </div>
              </div>

              <!-- Actions : Gérer les élèves + Faire l'appel -->
              <div class="mt-5 pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                <button
                  @click="openGroupStudents(grp)"
                  class="px-2.5 py-1.5 bg-[#F3F0FF] hover:bg-[#F3F0FF] text-[#7C3AED] rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border border-[#7C3AED]/25/60"
                  title="Ajouter ou gérer les élèves de ce groupe"
                >
                  <UserPlus class="w-3.5 h-3.5" />
                  <span>Élèves ({{ grp.student_count }})</span>
                </button>

                <button
                  @click="openAttendanceForGroup(grp.group_name, grp.subjects?.[0])"
                  class="px-3 py-1.5 bg-[#7C3AED] hover:bg-[#7C3AED] text-white rounded-xl text-xs font-bold transition-all flex items-center gap-1 shadow-sm shadow-[#7C3AED]/20 cursor-pointer"
                >
                  <UserCheck class="w-3.5 h-3.5" />
                  <span>Faire l'appel</span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Onglet 3 : Faire l'Appel -->
        <TeacherAttendance
          v-else-if="activeTab === 'attendance'"
          :initial-group="attendanceInitialGroup"
          :initial-subject="attendanceInitialSubject"
          :initial-date="attendanceInitialDate"
          :initial-notice="attendanceInitialNotice"
          :teacher-name="currentDisplayName"
        />
      </div>
    </main>

    <!-- Modale Mon Compte Enseignant -->
    <AccountManagementModal
      :is-open="showAccountModal"
      current-role="teacher"
      :current-user-name="currentDisplayName"
      @close="showAccountModal = false"
      @user-updated="handleUserUpdated"
    />

    <!-- Modale Création de Groupe Enseignant -->
    <CreateGroupModal
      :is-open="showCreateGroupModal"
      :subjects="teacherSubjects"
      @close="showCreateGroupModal = false"
      @group-created="handleGroupCreated"
    />

    <!-- Feuille de compte rendu de séance -->
    <SessionNoteSheet
      :is-open="showSessionNoteSheet"
      :groups="groupsList"
      :initial-group-id="lastSessionGroupId"
      @close="showSessionNoteSheet = false"
    />

    <!-- Feuille de demande d'empêchement -->
    <ScheduleRequestModal
      :is-open="showScheduleRequestModal"
      :groups="groupsList"
      :schedule="teacherSchedule"
      @close="showScheduleRequestModal = false"
      @created="fetchScheduleRequests"
    />

    <!-- Feuille pour prévenir un parent -->
    <ParentContactSheet
      :is-open="showParentContactSheet"
      @close="showParentContactSheet = false"
    />

    <!-- Feuille d'assistant pour préparer la prochaine séance -->
    <SessionPrepAssistantSheet
      :is-open="showSessionPrepSheet"
      :session="nextTeacherSession"
      :fallback-group="groupsList[0] || null"
      @close="showSessionPrepSheet = false"
    />

    <!-- Modale Gestion des Élèves du Groupe -->
    <GroupStudentsModal
      :is-open="showGroupStudentsModal"
      :group="selectedGroupForStudents"
      @close="showGroupStudentsModal = false"
      @students-updated="handleStudentsUpdated"
      @student-attached="handleStudentAttached"
      @student-detached="handleStudentDetached"
      @open-attendance="(groupName, subjectName) => { showGroupStudentsModal = false; openAttendanceForGroup(groupName, subjectName); }"
    />

    <!-- Modale Modification de Groupe Enseignant -->
    <EditGroupModal
      :is-open="showEditGroupModal"
      :group="selectedGroupToEdit"
      @close="showEditGroupModal = false"
      @group-updated="handleGroupUpdated"
    />

    <!-- Modale de Recherche Globale (Touche /) -->
    <GlobalSearchModal
      :is-open="isSearchOpen"
      @close="isSearchOpen = false"
      @view-student="handleSearchStudentView"
      @collect-student="() => {}"
      @statement-student="() => {}"
      @view-teacher="() => {}"
    />

    <!-- Tiroir Guide -->
    <GuideDrawer
      :is-open="isGuideOpen"
      role="teacher"
      :current-tab="activeTab as TabKey"
      @close="isGuideOpen = false"
      @start-tour="startTour"
      @navigate-tab="(tab) => selectTab(tab as Tab)"
    />

    <!-- Visite guidée -->
    <TourOverlay
      :steps="currentTourSteps"
      :active="isTourActive"
      @finish="onTourFinish"
      @skip="isTourActive = false"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { getCenterName } from '../utils/session';

const centerName = computed(() => getCenterName());
import {
  LogOut, Calendar, Users, UserCheck, UserCog, Menu, RotateCw, Plus, UserPlus,
  Pencil, Trash2, Sparkles, Clock, Search, BookOpen, Building2, ClipboardList, Coffee,
  NotebookPen, CalendarOff, MessageCircle
} from 'lucide-vue-next';
import TeacherSchedule from './TeacherSchedule.vue';
import TeacherAttendance from './TeacherAttendance.vue';
import TeacherQuickActions, { type TeacherQuickAction } from './TeacherQuickActions.vue';
import SessionNoteSheet from './SessionNoteSheet.vue';
import ScheduleRequestModal from './ScheduleRequestModal.vue';
import ParentContactSheet from './ParentContactSheet.vue';
import SessionPrepAssistantSheet from './SessionPrepAssistantSheet.vue';
import { findCurrentOrUpcomingSession, formatLocalDateISO } from '../utils/teacherQuickAttendance';
import { findNextTeacherSession } from '../utils/sessionPrepPrompt';
import AccountManagementModal from './AccountManagementModal.vue';
import CreateGroupModal from './CreateGroupModal.vue';
import EditGroupModal from './EditGroupModal.vue';
import GroupStudentsModal from './GroupStudentsModal.vue';
import GlobalSearchModal from './GlobalSearchModal.vue';
import GuideDrawer from './GuideDrawer.vue';
import GuideButton from './GuideButton.vue';
import NewHereBanner from './NewHereBanner.vue';
import TourOverlay from './TourOverlay.vue';
import { useGuide, loadProgress } from '../guide/useGuide';
import type { TabKey } from '../guide/types';
import api from '../utils/api';

const props = withDefaults(
  defineProps<{
    userName: string;
    primaryRole?: 'director' | 'secretary' | 'teacher';
  }>(),
  {
    primaryRole: 'teacher',
  }
);

defineEmits<{
  (e: 'logout'): void;
  (e: 'switch-back'): void;
}>();

const currentDisplayName = ref(props.userName);

function formatRoomLabel(room?: string | null): string {
  const value = (room || '').trim();
  if (!value) return 'Salle standard';
  return /^salle\b/i.test(value) ? value : `Salle ${value}`;
}
const showAccountModal = ref(false);
const showCreateGroupModal = ref(false);
const showEditGroupModal = ref(false);
const selectedGroupToEdit = ref<any>(null);
const showGroupStudentsModal = ref(false);
const selectedGroupForStudents = ref<any>(null);
const showSessionNoteSheet = ref(false);
const showScheduleRequestModal = ref(false);
const showParentContactSheet = ref(false);
const showSessionPrepSheet = ref(false);
const scheduleRequests = ref<any[]>([]);
const isMobileMenuOpen = ref(false);
const isSearchOpen = ref(false);
const isGuideOpen = ref(false);
const isTourActive = ref(false);

// ─── Guide ───────────────────────────────────────────────────────
const { getTourSteps, completeTour } = useGuide('teacher');
const currentTourSteps = computed(() => getTourSteps(activeTab.value as TabKey));

function startTour() {
  if (currentTourSteps.value.length > 0) {
    isTourActive.value = true;
  }
}

async function onTourFinish() {
  isTourActive.value = false;
  await completeTour(activeTab.value as TabKey);
}
// ─────────────────────────────────────────────────────────────────

function handleSearchStudentView(student: any) {
  selectTab('groups');
}

function onGlobalKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && isMobileMenuOpen.value) {
    isMobileMenuOpen.value = false;
    return;
  }
  if (e.key === '/' && !isSearchOpen.value) {
    const target = e.target as HTMLElement;
    if (
      target &&
      (target.tagName === 'INPUT' ||
        target.tagName === 'TEXTAREA' ||
        target.tagName === 'SELECT' ||
        target.isContentEditable)
    ) {
      return;
    }
    e.preventDefault();
    isSearchOpen.value = true;
  }
  if (e.key === '?' && !isGuideOpen.value) {
    const target = e.target as HTMLElement;
    if (
      target &&
      (target.tagName === 'INPUT' ||
        target.tagName === 'TEXTAREA' ||
        target.tagName === 'SELECT' ||
        target.isContentEditable)
    ) {
      return;
    }
    e.preventDefault();
    isGuideOpen.value = true;
  }
}

const teacherProfile = ref<any>(null);
const groupsList = ref<any[]>([]);
const loadingGroups = ref(false);

function openEditGroup(grp: any) {
  selectedGroupToEdit.value = grp;
  showEditGroupModal.value = true;
}

function handleGroupUpdated() {
  fetchGroups();
  fetchProfile();
}

async function deleteGroup(grp: any) {
  const gName = grp.group_name || grp.name;
  const gId = grp.id || gName;
  if (!confirm(`Êtes-vous sûr de vouloir supprimer définitivement le groupe « ${gName} » ?`)) {
    return;
  }
  try {
    await api.delete(`/api/groups/${gId}`);
    fetchGroups();
  } catch (err: any) {
    console.error('Erreur suppression groupe:', err);
    alert(err.response?.data?.message || 'Erreur lors de la suppression du groupe.');
  }
}

function openGroupStudents(grp: any) {
  selectedGroupForStudents.value = grp;
  showGroupStudentsModal.value = true;
}

function handleStudentsUpdated(groupName: string, newCount: number) {
  const match = groupsList.value.find(g => g.group_name === groupName || g.name === groupName);
  if (match) {
    match.student_count = newCount;
    match.students_count = newCount;
  }
  fetchGroups();
}

// Mise à jour locale immédiate quand un élève est rattaché à un groupe
function handleStudentAttached(studentId: number, groupName: string) {
  const match = groupsList.value.find(g => g.group_name === groupName || g.name === groupName);
  if (match) {
    const prev = match.student_count ?? match.students_count ?? 0;
    match.student_count = prev + 1;
    match.students_count = prev + 1;
  }
}

// Mise à jour locale immédiate quand un élève est retiré d'un groupe
function handleStudentDetached(studentId: number) {
  const grpName = selectedGroupForStudents.value?.group_name || selectedGroupForStudents.value?.name;
  if (!grpName) return;
  const match = groupsList.value.find(g => g.group_name === grpName || g.name === grpName);
  if (match) {
    const prev = match.student_count ?? match.students_count ?? 1;
    match.student_count = Math.max(0, prev - 1);
    match.students_count = Math.max(0, prev - 1);
  }
}

const teacherSubjects = computed<string[]>(() => {
  const list: string[] = [];
  if (teacherProfile.value?.subjects_list && Array.isArray(teacherProfile.value.subjects_list)) {
    list.push(...teacherProfile.value.subjects_list);
  }
  if (teacherProfile.value?.subject) {
    const parts = teacherProfile.value.subject.split(',').map((s: string) => s.trim()).filter(Boolean);
    list.push(...parts);
  }
  return Array.from(new Set(list));
});

function handleGroupCreated() {
  fetchGroups();
  fetchProfile();
}

const attendanceInitialGroup = ref('');
const attendanceInitialSubject = ref('');
const attendanceInitialDate = ref('');
const attendanceInitialNotice = ref('');

type Tab = 'today' | 'schedule' | 'groups' | 'attendance';

interface NavTab {
  id: Tab;
  label: string;
  icon: any;
  badge?: string;
}

const tabs = computed<NavTab[]>(() => [
  {
    id: 'today',
    label: "Séances du jour",
    icon: Sparkles,
    badge: todaySessions.value.length > 0 ? String(todaySessions.value.length) : undefined
  },
  { id: 'schedule', label: 'Emploi du temps', icon: Calendar },
  { id: 'groups', label: 'Mes Groupes', icon: Users },
  { id: 'attendance', label: "Faire l'Appel", icon: UserCheck },
]);

const activeTab = ref<Tab>('today');

const teacherSchedule = ref<any[]>([]);
const loadingSchedule = ref(false);

const currentDayName = computed(() => {
  const dayIndex = new Date().getDay(); // 0 = Dimanche, 1 = Lundi, ...
  const map: Record<number, string> = {
    0: 'Dimanche',
    1: 'Lundi',
    2: 'Mardi',
    3: 'Mercredi',
    4: 'Jeudi',
    5: 'Vendredi',
    6: 'Samedi',
  };
  return map[dayIndex] || 'Lundi';
});

const currentFullDateText = computed(() => {
  const now = new Date();
  return now.toLocaleDateString('fr-FR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  });
});

const todaySessions = computed(() => {
  const day = currentDayName.value.toLowerCase();
  return teacherSchedule.value.filter(s => (s.day || '').trim().toLowerCase() === day);
});

async function fetchScheduleData() {
  loadingSchedule.value = true;
  try {
    const res = await api.get('/api/teacher/schedule');
    teacherSchedule.value = res.data || [];
  } catch (err) {
    console.error('Erreur chargement planning enseignant:', err);
  } finally {
    loadingSchedule.value = false;
  }
}

const selectTab = (tabId: string) => {
  activeTab.value = tabId as Tab;
  isMobileMenuOpen.value = false;
};

const userPermissions = computed<string[] | undefined>(() => {
  try {
    const raw = localStorage.getItem('user');
    if (!raw) return undefined;
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed?.permissions) ? parsed.permissions : undefined;
  } catch {
    return undefined;
  }
});

const hasNoGroups = computed(() => !loadingGroups.value && groupsList.value.length === 0);

const nextTeacherSession = computed(() =>
  findNextTeacherSession(teacherSchedule.value, new Date())
);

const lastSessionGroupId = computed<number | null>(() => {
  const currentOrNext = findCurrentOrUpcomingSession(teacherSchedule.value, new Date(), 30);
  const candidateName = currentOrNext?.group_name || todaySessions.value[todaySessions.value.length - 1]?.group_name;
  if (candidateName) {
    const matched = groupsList.value.find(g => (g.group_name || g.name) === candidateName);
    if (matched && typeof matched.id === 'number') return matched.id;
  }
  const firstWithId = groupsList.value.find(g => typeof g.id === 'number');
  return firstWithId ? firstWithId.id : null;
});

const quickActions = computed<TeacherQuickAction[]>(() => [
  {
    id: 'take-attendance',
    title: "Faire l'appel maintenant",
    description: 'Ouvrir la feuille de présence de votre séance.',
    icon: UserCheck,
    event: 'quick-attendance',
    permission: 'attendance',
    tone: 'primary',
    disabled: hasNoGroups.value,
    disabledReason: hasNoGroups.value ? 'Aucun groupe assigné pour le moment.' : undefined,
  },
  {
    id: 'session-note',
    title: 'Noter la séance',
    description: 'Résumer ce qui a été fait et les devoirs.',
    icon: NotebookPen,
    event: 'open-session-note',
    permission: 'teacher_portal',
    disabled: hasNoGroups.value,
    disabledReason: hasNoGroups.value ? 'Aucun groupe assigné pour le moment.' : undefined,
  },
  {
    id: 'schedule-request',
    title: 'Signaler un empêchement',
    description: 'Demander une annulation, un report ou un remplacement.',
    icon: CalendarOff,
    event: 'open-schedule-request',
    permission: 'schedule',
    disabled: hasNoGroups.value,
    disabledReason: hasNoGroups.value ? 'Aucun groupe assigné pour le moment.' : undefined,
  },
  {
    id: 'contact-parent',
    title: 'Prévenir un parent',
    description: 'Contacter les parents des absents ou retardataires.',
    icon: MessageCircle,
    event: 'open-parent-contact',
    permission: 'attendance',
    disabled: hasNoGroups.value,
    disabledReason: hasNoGroups.value ? 'Aucun groupe assigné pour le moment.' : undefined,
  },
  {
    id: 'prep-session',
    title: 'Préparer ma prochaine séance',
    description: "Générer un déroulé et des exercices avec l'assistant.",
    icon: Sparkles,
    event: 'open-session-prep',
    permission: 'teacher_portal',
  },
]);

function handleQuickAttendance() {
  if (hasNoGroups.value) return;

  const today = formatLocalDateISO();
  const slot = findCurrentOrUpcomingSession(teacherSchedule.value, new Date(), 30);

  attendanceInitialDate.value = today;

  if (slot && slot.group_name) {
    attendanceInitialGroup.value = slot.group_name;
    attendanceInitialSubject.value = slot.subject || '';
    attendanceInitialNotice.value = '';
  } else {
    attendanceInitialGroup.value = '';
    attendanceInitialSubject.value = '';
    attendanceInitialNotice.value = 'Aucune séance en ce moment. Choisissez un groupe.';
  }

  selectTab('attendance');
}

function handleQuickAction(action: TeacherQuickAction) {
  switch (action.event) {
    case 'quick-attendance':
      handleQuickAttendance();
      break;
    case 'open-session-note':
      if (!hasNoGroups.value) {
        showSessionNoteSheet.value = true;
      }
      break;
    case 'open-schedule-request':
      if (!hasNoGroups.value) {
        showScheduleRequestModal.value = true;
      }
      break;
    case 'open-parent-contact':
      if (!hasNoGroups.value) {
        showParentContactSheet.value = true;
      }
      break;
    case 'open-session-prep':
      showSessionPrepSheet.value = true;
      break;
    case 'open-attendance':
      attendanceInitialNotice.value = '';
      attendanceInitialDate.value = formatLocalDateISO();
      selectTab('attendance');
      break;
    case 'open-schedule':
      selectTab('schedule');
      break;
    case 'open-groups':
      selectTab('groups');
      break;
    case 'open-search':
      isSearchOpen.value = true;
      break;
    default:
      break;
  }
}

function handleUserUpdated(newName: string) {
  currentDisplayName.value = newName;
}

function handleTakeAttendanceFromSchedule(data: { group_name?: string; subject_name?: string }) {
  attendanceInitialGroup.value = data.group_name || '';
  attendanceInitialSubject.value = data.subject_name || '';
  attendanceInitialDate.value = formatLocalDateISO();
  attendanceInitialNotice.value = '';
  selectTab('attendance');
}

function openAttendanceForGroup(groupName: string, subjectName?: string) {
  attendanceInitialGroup.value = groupName;
  attendanceInitialSubject.value = subjectName || '';
  attendanceInitialDate.value = formatLocalDateISO();
  attendanceInitialNotice.value = '';
  selectTab('attendance');
}

async function fetchProfile() {
  try {
    const res = await api.get('/api/teacher/profile');
    if (res.data?.teacher) {
      teacherProfile.value = res.data.teacher;
    }
  } catch (err) {
    console.error('Erreur profil enseignant:', err);
  }
}

function formatRequestStatus(status: string): string {
  if (status === 'acceptée') return 'Acceptée';
  if (status === 'refusée') return 'Refusée';
  return 'En attente';
}

async function fetchScheduleRequests() {
  try {
    const res = await api.get('/api/schedule-requests');
    scheduleRequests.value = res.data?.requests || [];
  } catch (err) {
    console.error('Erreur chargement demandes empêchement:', err);
  }
}

async function fetchGroups() {
  loadingGroups.value = true;
  try {
    const res = await api.get('/api/teacher/groups');
    groupsList.value = res.data || [];
  } catch (err) {
    console.error('Erreur chargement groupes:', err);
  } finally {
    loadingGroups.value = false;
  }
}

const syncFromHash = () => {
  const hash = window.location.hash.replace('#', '') as Tab;
  if (hash && tabs.value.some(t => t.id === hash)) {
    activeTab.value = hash;
  }
};

function onOpenGuideEvent() {
  isGuideOpen.value = true;
}

onMounted(() => {
  syncFromHash();
  window.addEventListener('hashchange', syncFromHash);
  window.addEventListener('keydown', onGlobalKeydown);
  window.addEventListener('open-guide-drawer', onOpenGuideEvent);
  fetchProfile();
  fetchGroups();
  fetchScheduleData();
  fetchScheduleRequests();
  loadProgress();
});

onUnmounted(() => {
  window.removeEventListener('hashchange', syncFromHash);
  window.removeEventListener('keydown', onGlobalKeydown);
  window.removeEventListener('open-guide-drawer', onOpenGuideEvent);
});

watch(activeTab, (newTab) => {
  if (window.location.hash !== `#${newTab}`) {
    window.location.hash = `#${newTab}`;
  }
});
</script>
