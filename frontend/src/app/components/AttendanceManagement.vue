<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-gray-900">Suivi des Présences & Tarification</h2>
        <p class="text-sm text-gray-500 mt-1">
          Appel par groupe, suivi des absences et calcul automatique du montant dû par élève
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          @click="activeSubTab = activeSubTab === 'groups' ? 'attendance' : 'groups'"
          class="flex items-center gap-2 px-3.5 py-2.5 bg-[#F0FDFA] text-[#0F766E] font-bold rounded-lg hover:bg-[#CCFBF1] transition-colors border border-[#0D9488]/25 text-sm cursor-pointer"
        >
          <Users class="w-4 h-4" />
          <span>{{ activeSubTab === 'groups' ? 'Voir les présences' : `Groupes (${groupsList.length})` }}</span>
        </button>

        <button
          @click="openBatchModal"
          data-tour="attendance-take-btn"
          class="flex items-center gap-2 px-4 py-2.5 bg-[#0F766E] text-white font-medium rounded-lg hover:bg-[#115E59] transition-colors shadow-sm cursor-pointer"
        >
          <UserCheck class="w-4 h-4" />
          Faire l'appel de groupe
        </button>
      </div>
    </div>

    <!-- Navigation sous-onglets : Présences / Groupes & Inscriptions -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-2">
      <div class="flex items-center gap-2">
        <button
          type="button"
          @click="activeSubTab = 'attendance'"
          :class="[
            'px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer',
            activeSubTab === 'attendance'
              ? 'bg-[#0F766E] text-white shadow-xs'
              : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'
          ]"
        >
          <UserCheck class="w-3.5 h-3.5" />
          <span>Feuilles de Présence ({{ attendances.length }})</span>
        </button>
        <button
          type="button"
          @click="activeSubTab = 'groups'"
          :class="[
            'px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer',
            activeSubTab === 'groups'
              ? 'bg-[#0F766E] text-white shadow-xs'
              : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'
          ]"
        >
          <Users class="w-3.5 h-3.5" />
          <span>Groupes & Inscriptions ({{ groupsList.length }})</span>
        </button>
      </div>

      <div v-if="activeSubTab === 'groups'" class="flex items-center gap-2">
        <button
          v-if="isDirector"
          type="button"
          @click="showSubjectsPricingModal = true"
          class="px-3.5 py-2 bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer"
        >
          <BookOpen class="w-3.5 h-3.5 text-[#0F766E]" />
          <span>Tarifs par matière</span>
        </button>
        <button
          type="button"
          @click="showCreateGroupModal = true"
          class="px-3.5 py-2 bg-[#0F766E] hover:bg-[#115E59] text-white rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 shadow-xs cursor-pointer"
        >
          <Plus class="w-3.5 h-3.5" />
          <span>Créer un groupe</span>
        </button>
      </div>
    </div>

    <!-- Toast de confirmation avec Annuler 10s -->
    <div
      v-if="toastMessage"
      :class="[
        'p-4 rounded-2xl text-xs font-bold flex flex-wrap items-center justify-between gap-3 shadow-md animate-in fade-in',
        toastType === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'
      ]"
    >
      <div class="flex items-center gap-2.5">
        <CheckCircle2 v-if="toastType === 'success'" class="w-5 h-5 shrink-0" />
        <XCircle v-else class="w-5 h-5 shrink-0" />
        <span>{{ toastMessage }}</span>
      </div>

      <div class="flex items-center gap-2">
        <button
          v-if="undoCountdown > 0"
          type="button"
          @click="undoAttendance"
          class="min-h-[44px] px-3.5 py-1.5 bg-white text-emerald-900 hover:bg-emerald-50 rounded-xl font-black text-xs transition-colors flex items-center gap-1.5 shadow-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-white"
        >
          <RotateCcw class="w-3.5 h-3.5 text-emerald-700" />
          <span>Annuler ({{ undoCountdown }}s)</span>
        </button>

        <button @click="toastMessage = ''; undoCountdown = 0" class="text-white/80 hover:text-white p-1 cursor-pointer">
          <X class="w-4 h-4" />
        </button>
      </div>
    </div>

    <!-- Sous-onglet : GROUPES & INSCRIPTIONS -->
    <div v-if="activeSubTab === 'groups'" class="space-y-4">
      <div class="bg-[#F0FDFA]/60 border border-[#0D9488]/20 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-[#0F766E]">
          <p class="font-bold">Inscription simplifiée par groupe</p>
          <p class="text-[#0D9488]/90 text-[11px] mt-0.5">
            Lorsque vous ajoutez un élève dans un groupe, son inscription (matière, enseignant et tarif par défaut de la matière) est créée automatiquement.
          </p>
        </div>
        <button
          type="button"
          @click="() => loadData(true)"
          :disabled="loading"
          class="px-3 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 flex items-center gap-1.5 cursor-pointer"
        >
          <RotateCw :class="['w-3.5 h-3.5', loading ? 'animate-spin text-[#0F766E]' : '']" />
          <span>Actualiser</span>
        </button>
      </div>

      <div v-if="loading" class="py-12 text-center text-xs text-gray-500">
        Chargement des groupes...
      </div>

      <div
        v-else-if="groupsList.length === 0"
        class="bg-white rounded-2xl border border-gray-200 p-10 text-center space-y-3"
      >
        <div class="w-12 h-12 rounded-xl bg-[#F0FDFA] text-[#0F766E] flex items-center justify-center mx-auto">
          <Users class="w-6 h-6" />
        </div>
        <p class="text-sm font-bold text-gray-900">Aucun groupe créé pour le moment</p>
        <p class="text-xs text-gray-500">
          Créez un groupe avec sa matière et son enseignant pour pouvoir y inscrire des élèves en un clic.
        </p>
        <button
          type="button"
          @click="showCreateGroupModal = true"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0F766E] text-white text-xs font-bold rounded-xl cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Créer un groupe</span>
        </button>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div
          v-for="grp in groupsList"
          :key="grp.id || grp.name"
          class="bg-white rounded-2xl p-5 border border-gray-200 shadow-xs hover:border-[#0D9488]/30 hover:shadow-md transition-all flex flex-col justify-between gap-4"
        >
          <div>
            <div class="flex items-start justify-between gap-2 mb-3">
              <div class="w-10 h-10 rounded-xl bg-[#F0FDFA] text-[#0F766E] flex items-center justify-center font-bold shrink-0">
                <Users class="w-5 h-5" />
              </div>
              <div class="flex items-center gap-1">
                <span class="text-xs font-extrabold text-[#0F766E] bg-[#F0FDFA] px-2.5 py-1 rounded-full border border-[#0D9488]/20">
                  {{ grp.students_count ?? 0 }} / {{ grp.max_capacity || 15 }} élève(s)
                </span>
                <button
                  type="button"
                  @click="openEditGroup(grp)"
                  class="p-1.5 text-gray-400 hover:text-[#115E59] hover:bg-[#F0FDFA] rounded-lg transition-colors cursor-pointer"
                  title="Modifier le groupe"
                >
                  <Pencil class="w-3.5 h-3.5" />
                </button>
                <button
                  v-if="isDirector"
                  type="button"
                  @click="deleteGroup(grp)"
                  class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors cursor-pointer"
                  title="Supprimer le groupe"
                >
                  <Trash2 class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <h3 class="text-base font-black text-gray-900">{{ grp.name }}</h3>
            <p class="text-xs text-gray-500 mt-0.5">
              Niveau : <span class="font-semibold text-gray-700">{{ grp.level || 'Non spécifié' }}</span>
            </p>

            <div class="mt-3 flex flex-wrap gap-1.5">
              <span class="text-[11px] font-bold bg-gray-100 text-gray-800 px-2.5 py-0.5 rounded-md border border-gray-200">
                {{ grp.subject_name || (typeof grp.subject === 'string' ? grp.subject : grp.subject?.name) || 'Matière non définie' }}
              </span>
              <span class="text-[11px] font-bold bg-emerald-50 text-emerald-700 px-2.5 py-0.5 rounded-md border border-emerald-200">
                {{ grp.default_price_per_session ?? 15 }} TND / séance
              </span>
            </div>

            <p class="text-xs mt-2.5" :class="grp.teacher_name || grp.teacher?.name ? 'text-gray-700 font-medium' : 'text-amber-700 font-semibold'">
              {{ grp.teacher_name || grp.teacher?.name ? `Enseignant : ${grp.teacher_name || grp.teacher?.name}` : '⚠ Aucun enseignant assigné' }}
            </p>
          </div>

          <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
            <button
              type="button"
              @click="openGroupStudents(grp)"
              class="px-3 py-2 bg-[#F0FDFA] hover:bg-[#CCFBF1] text-[#0F766E] rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer"
            >
              <UserPlus class="w-3.5 h-3.5" />
              <span>Élèves / Inscrire</span>
            </button>
            <button
              type="button"
              @click="openBatchModalForGroup(grp)"
              class="px-3 py-2 bg-[#0F766E] hover:bg-[#115E59] text-white rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer"
            >
              <UserCheck class="w-3.5 h-3.5" />
              <span>Faire l'appel</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Sous-onglet : PRÉSENCES (Vue existante) -->
    <template v-else>
    <!-- Overview Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-xs">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-gray-500 uppercase">Total Séances</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ attendances.length }}</p>
          </div>
          <div class="w-10 h-10 bg-[#F0FDFA] text-[#0F766E] rounded-lg flex items-center justify-center">
            <Calendar class="w-5 h-5" />
          </div>
        </div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-xs">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-green-600 uppercase">Présences</p>
            <p class="text-2xl font-bold text-green-700 mt-1">{{ presentCount }}</p>
          </div>
          <div class="w-10 h-10 bg-green-50 text-green-600 rounded-lg flex items-center justify-center">
            <CheckCircle2 class="w-5 h-5" />
          </div>
        </div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-xs">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-red-600 uppercase">Absences</p>
            <p class="text-2xl font-bold text-red-700 mt-1">{{ absentCount }}</p>
          </div>
          <div class="w-10 h-10 bg-red-50 text-red-600 rounded-lg flex items-center justify-center">
            <XCircle class="w-5 h-5" />
          </div>
        </div>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-xs">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-[#0F766E] uppercase">Groupes Actifs</p>
            <p class="text-2xl font-bold text-[#0F766E] mt-1">{{ uniqueGroups.length }}</p>
          </div>
          <div class="w-10 h-10 bg-[#F0FDFA] text-[#0F766E] rounded-lg flex items-center justify-center">
            <Users class="w-5 h-5" />
          </div>
        </div>
      </div>
    </div>

    <!-- Filters & Group Selector -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-xs space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
        <!-- Filter Group -->
        <div>
          <label class="block text-xs font-semibold text-gray-700 mb-1">Filtrer par Groupe</label>
          <select
            v-model="filterGroup"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E] focus:outline-none"
          >
            <option value="">Tous les groupes</option>
            <option v-for="grp in allAvailableGroups" :key="grp" :value="grp">{{ grp }}</option>
          </select>
        </div>

        <!-- Filter Date -->
        <div>
          <label class="block text-xs font-semibold text-gray-700 mb-1">Date de la séance</label>
          <input
            type="date"
            v-model="filterDate"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E] focus:outline-none"
          />
        </div>

        <!-- Filter Teacher -->
        <div>
          <label class="block text-xs font-semibold text-gray-700 mb-1">Enseignant</label>
          <select
            v-model="filterTeacherId"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E] focus:outline-none"
          >
            <option value="">Tous les enseignants</option>
            <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }} ({{ t.subject }})</option>
          </select>
        </div>

        <!-- Search Student -->
        <div>
          <label class="block text-xs font-semibold text-gray-700 mb-1">Recherche élève</label>
          <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
            <input
              type="text"
              placeholder="Nom de l'élève..."
              v-model="searchTerm"
              class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-base focus:ring-2 focus:ring-[#0F766E] focus:outline-none"
            />
          </div>
        </div>
      </div>

      <div class="flex items-center justify-between pt-2 border-t border-gray-100 text-xs text-gray-500">
        <span>{{ filteredAttendances.length }} fiche(s) de présence trouvée(s)</span>
        <button
          v-if="filterGroup || filterDate || filterTeacherId || searchTerm"
          @click="resetFilters"
          class="text-[#0F766E] hover:text-[#115E59] font-medium"
        >
          Réinitialiser les filtres
        </button>
      </div>
    </div>

    <!-- Attendance Table -->
    <div data-tour="attendance-table" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-xs">
      <div class="w-full overflow-x-auto pb-4"><table class="w-full whitespace-nowrap">
        <thead class="bg-gray-50/75 border-b border-gray-200">
          <tr>
            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Élève</th>
            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Groupe / Niveau</th>
            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Matière & Professeur</th>
            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Statut Présence</th>
            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Séances Présent(e)</th>
            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <tr v-for="att in filteredAttendances" :key="att.id" class="hover:bg-gray-50/80 transition-colors">
            <!-- Student -->
            <td class="px-6 py-4">
              <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-[#F0FDFA] text-[#0F766E] flex items-center justify-center text-xs font-bold">
                  {{ att.student?.name?.charAt(0) || '?' }}
                </div>
                <div>
                  <p class="text-sm font-medium text-gray-900">{{ att.student?.name || 'Inconnu' }}</p>
                  <p class="text-xs text-gray-500">{{ att.student?.phone }}</p>
                </div>
              </div>
            </td>

            <!-- Group & Level -->
            <td class="px-6 py-4">
              <div class="space-y-0.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                  {{ att.group_name || att.student?.group_name || 'Sans groupe' }}
                </span>
                <p class="text-xs text-gray-500">{{ att.student?.level }}</p>
              </div>
            </td>

            <!-- Subject & Teacher -->
            <td class="px-6 py-4">
              <p class="text-sm font-medium text-gray-900">{{ att.subject_name }}</p>
              <p class="text-xs text-gray-500">{{ att.teacher?.name ? 'Prof: ' + att.teacher.name : '-' }}</p>
            </td>

            <!-- Date -->
            <td class="px-6 py-4 text-sm text-gray-600">
              {{ formatDate(att.session_date) }}
            </td>

            <!-- Status -->
            <td class="px-6 py-4">
              <span
                :class="[
                  'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium',
                  att.status === 'present' ? 'bg-green-100 text-green-800' :
                  att.status === 'absent' ? 'bg-red-100 text-red-800' :
                  att.status === 'excused' ? 'bg-yellow-100 text-yellow-800' : 'bg-[#F0FDFA] text-[#0F766E]'
                ]"
              >
                <component :is="getStatusIcon(att.status)" class="w-3.5 h-3.5" />
                {{ getStatusLabel(att.status) }}
              </span>
            </td>

            <!-- Sessions count (sans calcul) -->
            <td class="px-6 py-4">
              <span v-if="att.student" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-[#F0FDFA] text-[#0F766E] border border-[#0D9488]/25">
                Présent {{ getStudentPresenceRate(att.student.id) }} séance(s)
              </span>
              <span v-else class="text-xs text-gray-400">-</span>
            </td>

            <!-- Actions -->
            <td class="px-6 py-4 text-right">
              <div class="flex items-center justify-end gap-1.5">
                <button
                  @click="openStudentSummary(att.student)"
                  class="p-1.5 text-[#0F766E] hover:bg-[#F0FDFA] rounded-lg transition-colors"
                  title="Fiche financière & présence"
                >
                  <FileText class="w-4 h-4" />
                </button>
                <button
                  @click="deleteAttendance(att.id)"
                  class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                  title="Supprimer"
                >
                  <Trash2 class="w-4 h-4" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table></div>

      <div v-if="filteredAttendances.length === 0" class="text-center py-12">
        <Users class="w-10 h-10 text-gray-300 mx-auto mb-2" />
        <p class="text-gray-500 font-medium text-sm">Aucune présence trouvée</p>
        <p class="text-gray-400 text-xs mt-1">Cliquez sur "Faire l'appel de groupe" pour enregistrer les séances.</p>
      </div>
    </div>
    </template>

    <!-- Modales de gestion des groupes -->
    <CreateGroupModal
      :is-open="showCreateGroupModal"
      :allow-teacher-select="true"
      @close="showCreateGroupModal = false"
      @group-created="handleGroupSaved"
    />

    <EditGroupModal
      :is-open="showEditGroupModal"
      :group="selectedGroupToEdit"
      :allow-teacher-select="true"
      @close="showEditGroupModal = false"
      @group-updated="handleGroupSaved"
    />

    <GroupStudentsModal
      :is-open="showGroupStudentsModal"
      :group="selectedGroupForStudents"
      @close="showGroupStudentsModal = false"
      @students-updated="() => loadData(true)"
      @open-attendance="(groupName, subjectName) => { showGroupStudentsModal = false; openBatchModalForGroup({ name: groupName, subject_name: subjectName }); }"
    />

    <SubjectsPricingModal
      :is-open="showSubjectsPricingModal"
      :is-director="isDirector"
      @close="showSubjectsPricingModal = false"
      @updated="loadData"
    />

    <!-- Batch Attendance Modal -->
    <div v-if="showBatchModal" class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center z-50 p-4" @click="closeBatchModal">
      <div class="bg-white rounded-2xl p-6 max-w-2xl w-full shadow-2xl space-y-4 max-h-[90vh] flex flex-col max-h-[90vh] overflow-y-auto mx-4 md:mx-auto" @click.stop>
        <div class="flex items-center justify-between border-b pb-3 border-gray-100">
          <div>
            <h3 class="text-lg font-bold text-gray-900">Appel de Présence par Groupe</h3>
            <p class="text-xs text-gray-500">Sélectionnez le groupe ou niveau pour marquer qui est présent ou absent</p>
          </div>
          <button @click="closeBatchModal" class="text-gray-400 hover:text-gray-600 text-lg">×</button>
        </div>

        <form @submit.prevent="submitBatchAttendance" class="space-y-4 flex-1 overflow-y-auto pr-1">
          <!-- Session config -->
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 bg-gray-50 p-3.5 rounded-xl border border-gray-200">
            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Date *</label>
              <input
                type="date"
                v-model="batchForm.session_date"
                required
                class="w-full px-3 py-2 min-h-[44px] border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E]"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Groupe *</label>
              <select
                v-model="batchForm.group_name"
                @change="onBatchGroupChange"
                required
                class="w-full px-3 py-2 min-h-[44px] border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E] font-medium"
              >
                <option value="" disabled>Choisir un groupe</option>
                <option v-for="grp in allAvailableGroups" :key="grp" :value="grp">{{ grp }}</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Matière *</label>
              <select
                v-model="batchForm.subject_name"
                @change="onBatchSubjectChange"
                required
                class="w-full px-3 py-2 min-h-[44px] border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E] font-medium"
              >
                <option value="" disabled>Choisir la matière</option>
                <option v-for="sub in activeGroupSubjects" :key="sub" :value="sub">{{ sub }}</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Enseignant</label>
              <select
                v-model="batchForm.teacher_id"
                :disabled="!batchForm.subject_name || batchTeacherOptions.list.length === 0"
                class="w-full px-3 py-2 min-h-[44px] border border-gray-300 rounded-lg text-base bg-white focus:ring-2 focus:ring-[#0F766E] disabled:bg-gray-100 disabled:text-gray-400 font-medium"
              >
                <option :value="undefined">
                  {{ !batchForm.subject_name
                      ? 'Sélectionnez d’abord une matière'
                      : (batchTeacherOptions.list.length === 0
                          ? "Il n'y a pas d'enseignant"
                          : 'Sélectionner prof...') }}
                </option>
                <option v-for="t in batchTeacherOptions.list" :key="t.id" :value="t.id">
                  {{ t.name }} ({{ t.subject }})
                </option>
              </select>
              <p v-if="batchForm.subject_name && !batchTeacherOptions.matched" class="text-[11px] text-rose-600 font-semibold mt-1 flex items-center gap-1">
                <span>⚠️ Il n'y a pas d'enseignant pour cette matière</span>
              </p>
            </div>
          </div>

          <!-- Live Synthesis & Students List for Attendance -->
          <div>
            <!-- Synthèse mise à jour en direct (aria-live="polite") -->
            <div
              v-if="studentsInSelectedGroup.length > 0"
              aria-live="polite"
              class="mb-3 p-3 bg-[#F0FDFA]/80 border border-[#0D9488]/25 rounded-xl flex flex-wrap items-center justify-between gap-3 text-xs font-bold text-gray-800"
            >
              <div class="flex items-center gap-2 flex-wrap">
                <span class="text-gray-500 font-semibold">{{ studentsInSelectedGroup.length }} élèves :</span>
                <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 font-black">
                  {{ batchCountStatus('present') }} présent{{ batchCountStatus('present') > 1 ? 's' : '' }}
                </span>
                <span>•</span>
                <span class="text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 font-black">
                  {{ batchCountStatus('late') }} en retard
                </span>
                <span>•</span>
                <span class="text-rose-800 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 font-black">
                  {{ batchCountStatus('absent') }} absent{{ batchCountStatus('absent') > 1 ? 's' : '' }}
                </span>
                <span>•</span>
                <span class="text-blue-800 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200 font-black">
                  {{ batchCountStatus('excused') }} excusé{{ batchCountStatus('excused') > 1 ? 's' : '' }}
                </span>
              </div>

              <div class="flex items-center gap-2">
                <button
                  type="button"
                  @click="markAllStudents('present')"
                  class="min-h-[44px] px-3 py-1.5 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 rounded-xl font-bold border border-emerald-300 transition-colors cursor-pointer flex items-center gap-1"
                >
                  <CheckCircle2 class="w-3.5 h-3.5" />
                  <span>Tous Présents</span>
                </button>
              </div>
            </div>

            <div v-if="studentsInSelectedGroup.length === 0" class="p-8 text-center bg-gray-50 border rounded-2xl text-gray-500 text-sm space-y-1">
              <Users class="w-8 h-8 mx-auto text-gray-300" />
              <p class="font-bold">Aucun élève trouvé pour le groupe « {{ batchForm.group_name }} ».</p>
              <p class="text-xs text-gray-400">Vérifiez les groupes attribués aux élèves dans l'onglet « Élèves ».</p>
            </div>

            <div v-else class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
              <div
                v-for="st in studentsInSelectedGroup"
                :key="st.id"
                class="flex items-center justify-between p-3 border border-gray-200/90 rounded-xl hover:bg-gray-50/70 transition-colors gap-3"
              >
                <div class="min-w-0">
                  <p class="text-sm font-bold text-gray-900 truncate">{{ st.name }}</p>
                  <p class="text-xs text-gray-500">
                    {{ st.level }}
                    <span v-if="st.is_remise" class="text-amber-600 font-semibold ml-1">
                      (Remise: {{ st.remise }}{{ st.discount_type === 'percentage' ? '%' : ' TND' }})
                    </span>
                  </p>
                </div>

                <!-- Bouton unique 44px cyclique (Présent -> Absent -> En retard -> Excusé) -->
                <button
                  type="button"
                  @click="cycleBatchRecord(st.id)"
                  class="min-h-[44px] min-w-[135px] px-4 py-2.5 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer shadow-xs border-2 focus:outline-none focus:ring-2 focus:ring-offset-2 shrink-0"
                  :class="getBatchStatusTheme(batchRecords[st.id] || 'present')"
                  :aria-label="`${st.name} : ${formatBatchStatusLabel(batchRecords[st.id] || 'present').toLowerCase()}. Toucher pour changer.`"
                >
                  <component :is="getBatchStatusIcon(batchRecords[st.id] || 'present')" class="w-4 h-4 shrink-0" />
                  <span>{{ formatBatchStatusLabel(batchRecords[st.id] || 'present') }}</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Barre fixe en bas du formulaire : Enregistrer la feuille d'appel -->
          <div class="sticky bottom-0 bg-white/95 backdrop-blur-xs pt-3 pb-1 border-t border-gray-100 flex items-center justify-between gap-3 z-10">
            <button
              type="button"
              @click="closeBatchModal"
              class="min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 text-xs font-bold rounded-xl hover:bg-gray-50 transition-colors cursor-pointer"
            >
              Annuler
            </button>
            <button
              type="submit"
              :disabled="submitting || studentsInSelectedGroup.length === 0"
              class="min-h-[44px] px-5 py-2.5 bg-[#0F766E] hover:bg-[#115E59] active:bg-[#134E4A] text-white text-xs font-bold rounded-xl disabled:opacity-50 transition-all shadow-md shadow-[#0D9488]/20 cursor-pointer flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#0F766E]"
            >
              <CheckCircle2 class="w-4 h-4" />
              <span>{{ submitting ? 'Enregistrement...' : 'Enregistrer la feuille d\'appel' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Student Summary Modal -->
    <div v-if="selectedStudentSummary" class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center z-50 p-4" @click="selectedStudentSummary = null">
      <div class="bg-white rounded-2xl p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto mx-4 md:mx-auto" @click.stop>
        <div class="flex items-center justify-between border-b pb-3 border-gray-100">
          <div>
            <h3 class="text-xl font-bold text-gray-900">{{ selectedStudentSummary.name }}</h3>
            <p class="text-xs text-gray-500">{{ selectedStudentSummary.level }} • Groupe {{ selectedStudentSummary.group_name || 'N/A' }}</p>
          </div>
          <button @click="selectedStudentSummary = null" class="text-gray-400 hover:text-gray-600 text-lg">×</button>
        </div>

        <!-- Financial & Attendance Card -->
        <div class="bg-[#0F766E] border border-[#0D9488]/25 rounded-xl p-4 space-y-3">
          <div class="flex justify-between items-center text-sm">
            <span class="text-gray-600">Tarif Brut de base:</span>
            <span class="font-bold text-gray-900">{{ studentFeeDetails.gross }} TND</span>
          </div>

          <div v-if="selectedStudentSummary.is_remise" class="flex justify-between items-center text-sm text-amber-700">
            <span>Remise accordée ({{ selectedStudentSummary.remise }}{{ selectedStudentSummary.discount_type === 'percentage' ? '%' : ' TND' }}):</span>
            <span class="font-bold">-{{ studentFeeDetails.discount }} TND</span>
          </div>

          <div class="pt-2 border-t border-[#0D9488]/25 flex justify-between items-center">
            <span class="text-base font-bold text-gray-900">Total Net à Payer:</span>
            <span class="text-xl font-black text-[#0F766E]">{{ studentFeeDetails.net }} TND</span>
          </div>
        </div>

        <!-- Attendance Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-center">
          <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
            <p class="text-xs text-gray-500">Séances</p>
            <p class="text-lg font-bold text-gray-800">{{ getStudentAttendanceStats(selectedStudentSummary.id).total }}</p>
          </div>
          <div class="bg-green-50 p-2.5 rounded-lg border border-green-100">
            <p class="text-xs text-green-700">Présences</p>
            <p class="text-lg font-bold text-green-800">{{ getStudentAttendanceStats(selectedStudentSummary.id).present }}</p>
          </div>
          <div class="bg-red-50 p-2.5 rounded-lg border border-red-100">
            <p class="text-xs text-red-700">Absences</p>
            <p class="text-lg font-bold text-red-800">{{ getStudentAttendanceStats(selectedStudentSummary.id).absent }}</p>
          </div>
        </div>

        <div class="flex justify-end pt-2">
          <button
            @click="selectedStudentSummary = null"
            class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200"
          >
            Fermer
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import {
  Calendar,
  CheckCircle2,
  XCircle,
  Clock,
  Users,
  UserCheck,
  Search,
  Trash2,
  FileText,
  RotateCcw,
  RotateCw,
  Check,
  X,
  ShieldAlert,
  Plus,
  Pencil,
  UserPlus,
  BookOpen
} from 'lucide-vue-next';
import api, { cachedGet } from '../utils/api';
import CreateGroupModal from './CreateGroupModal.vue';
import EditGroupModal from './EditGroupModal.vue';
import GroupStudentsModal from './GroupStudentsModal.vue';
import SubjectsPricingModal from './SubjectsPricingModal.vue';
import { TUNISIAN_LEVELS, COMMON_TUNISIAN_GROUPS, getSubjectsForLevel } from '../utils/tunisianEducation';
import { filterTeachersBySubject } from '../utils/teacherSubjects';

const props = defineProps<{
  openBatchOnMount?: boolean;
}>();

const emit = defineEmits<{
  (e: 'batch-modal-closed'): void;
}>();

interface StudentSubject {
  subject: string;
  teacher?: string;
  teacher_id?: number;
  group_name?: string;
  price_per_month?: number;
  price_per_session?: number;
}

interface Student {
  id: number;
  name: string;
  level: string;
  group_name?: string;
  phone: string;
  is_remise?: boolean;
  remise?: number;
  discount_type?: 'percentage' | 'fixed';
  base_fee?: number;
  calculated_fee?: {
    gross: number;
    discount: number;
    netPayable: number;
    isDefaultPrice?: boolean;
  };
  subjects?: StudentSubject[];
}

interface Teacher {
  id: number;
  name: string;
  subject: string;
  subjects?: string[];
}

interface AttendanceRecord {
  id: number;
  student_id: number;
  teacher_id?: number;
  group_name?: string;
  subject_name: string;
  session_date: string;
  status: 'present' | 'absent' | 'excused' | 'late';
  notes?: string;
  student?: Student;
  teacher?: Teacher;
}

const attendances = ref<AttendanceRecord[]>([]);
const students = ref<Student[]>([]);
const teachers = ref<Teacher[]>([]);
const schedules = ref<any[]>([]);
const groupsList = ref<any[]>([]);

const activeSubTab = ref<'attendance' | 'groups'>('attendance');
const showCreateGroupModal = ref(false);
const showEditGroupModal = ref(false);
const selectedGroupToEdit = ref<any>(null);
const showGroupStudentsModal = ref(false);
const selectedGroupForStudents = ref<any>(null);
const showSubjectsPricingModal = ref(false);

const isDirector = computed(() => {
  try {
    const raw = localStorage.getItem('user');
    if (!raw) return false;
    return JSON.parse(raw)?.role === 'director';
  } catch {
    return false;
  }
});

const toastMessage = ref('');
const toastType = ref<'success' | 'error'>('success');
const undoCountdown = ref(0);
let undoTimer: ReturnType<typeof setInterval> | null = null;
let previousSnapshot: Array<{ student_id: number; status: 'present' | 'absent' | 'excused' | 'late' }> = [];

const loading = ref(false);
const submitting = ref(false);

function cycleBatchRecord(studentId: number) {
  const current = batchRecords.value[studentId] || 'present';
  const cycle: Record<string, 'present' | 'absent' | 'late' | 'excused'> = {
    present: 'absent',
    absent: 'late',
    late: 'excused',
    excused: 'present',
  };
  batchRecords.value[studentId] = cycle[current] || 'present';
}

function formatBatchStatusLabel(status: string): string {
  const map: Record<string, string> = {
    present: 'Présent',
    absent: 'Absent',
    late: 'En retard',
    excused: 'Excusé',
  };
  return map[status] || status;
}

function getBatchStatusTheme(status: string): string {
  switch (status) {
    case 'present':
      return 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100 focus:ring-emerald-500';
    case 'absent':
      return 'bg-rose-50 text-rose-800 border-rose-300 hover:bg-rose-100 focus:ring-rose-500';
    case 'late':
      return 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100 focus:ring-amber-500';
    case 'excused':
      return 'bg-blue-50 text-blue-900 border-blue-300 hover:bg-blue-100 focus:ring-blue-500';
    default:
      return 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100 focus:ring-emerald-500';
  }
}

function getBatchStatusIcon(status: string) {
  switch (status) {
    case 'present': return CheckCircle2;
    case 'absent': return XCircle;
    case 'late': return Clock;
    case 'excused': return ShieldAlert;
    default: return CheckCircle2;
  }
}

function batchCountStatus(status: 'present' | 'absent' | 'late' | 'excused'): number {
  return studentsInSelectedGroup.value.filter(s => (batchRecords.value[s.id] || 'present') === status).length;
}

function findBestScheduleSlot(schedulesList: any[]): any | null {
  if (!schedulesList || schedulesList.length === 0) return null;
  const dayIndex = new Date().getDay();
  const dayMap: Record<number, string> = {
    0: 'Dimanche', 1: 'Lundi', 2: 'Mardi', 3: 'Mercredi', 4: 'Jeudi', 5: 'Vendredi', 6: 'Samedi'
  };
  const todayDay = dayMap[dayIndex].toLowerCase();
  const todayItems = schedulesList.filter(s => (s.day || '').trim().toLowerCase() === todayDay);
  if (todayItems.length === 0) return null;

  const now = new Date();
  const currentMinutes = now.getHours() * 60 + now.getMinutes();

  function parseTimeSlot(timeStr: string): { start: number; end: number } {
    if (!timeStr) return { start: 0, end: 0 };
    const parts = timeStr.split(/[-–àa]/).map(p => p.trim());
    function toMinutes(t: string): number {
      const match = t.match(/(\d{1,2})[h:]?(\d{2})?/i);
      if (!match) return 0;
      const h = parseInt(match[1], 10);
      const m = match[2] ? parseInt(match[2], 10) : 0;
      return h * 60 + m;
    }
    const start = toMinutes(parts[0] || '0');
    const end = parts[1] ? toMinutes(parts[1]) : start + 120;
    return { start, end };
  }

  for (const item of todayItems) {
    const { start, end } = parseTimeSlot(item.time);
    if (currentMinutes >= start && currentMinutes <= end) {
      return item;
    }
  }

  let bestItem = todayItems[0];
  let minDiff = Infinity;
  for (const item of todayItems) {
    const { start } = parseTimeSlot(item.time);
    const diff = Math.abs(currentMinutes - start);
    if (diff < minDiff) {
      minDiff = diff;
      bestItem = item;
    }
  }

  return bestItem;
}

// Filters
const filterGroup = ref('');
const filterDate = ref('');
const filterTeacherId = ref<number | ''>('');
const searchTerm = ref('');

// Modals
const showBatchModal = ref(false);
const selectedStudentSummary = ref<Student | null>(null);

const batchForm = ref({
  session_date: new Date().toISOString().split('T')[0],
  group_name: 'M1',
  subject_name: 'Mathématiques',
  teacher_id: undefined as number | undefined,
});

const batchRecords = ref<Record<number, 'present' | 'absent' | 'excused' | 'late'>>({});

const allAvailableGroups = computed(() => {
  const fromStudents = students.value.map(s => s.group_name).filter(Boolean) as string[];
  const fromGroups = groupsList.value.map(g => g.name).filter(Boolean) as string[];
  const combined = Array.from(new Set([...COMMON_TUNISIAN_GROUPS, ...fromStudents, ...fromGroups]));
  return combined.sort();
});

const uniqueGroups = computed(() => {
  const grps = attendances.value.map(a => a.group_name || a.student?.group_name).filter(Boolean);
  return Array.from(new Set(grps));
});

const presentCount = computed(() => attendances.value.filter(a => a.status === 'present').length);
const absentCount = computed(() => attendances.value.filter(a => a.status === 'absent').length);

const activeGroupSubjects = computed(() => {
  const set = new Set<string>();
  const matchedGroup = groupsList.value.find(g => g.name === batchForm.value.group_name);
  const groupSubj = matchedGroup?.subject_name || (typeof matchedGroup?.subject === 'string' ? matchedGroup.subject : matchedGroup?.subject?.name);
  if (groupSubj) set.add(groupSubj);
  if (batchForm.value.subject_name) set.add(batchForm.value.subject_name);

  const firstStudent = students.value.find(s => s.group_name === batchForm.value.group_name);
  const list = firstStudent && firstStudent.level
    ? getSubjectsForLevel(firstStudent.level)
    : [
        'Mathématiques',
        'Sciences Physiques',
        'SVT',
        'Informatique',
        'Français',
        'Anglais',
        'Arabe',
        'Économie',
        'Gestion'
      ];
  list.forEach(s => set.add(s));
  return Array.from(set);
});

const studentsInSelectedGroup = computed(() => {
  if (!batchForm.value.group_name) return [];
  const target = batchForm.value.group_name;
  return students.value.filter(s =>
    s.group_name === target ||
    (s.subjects || []).some(sub => sub.group_name === target)
  );
});

// Enseignants de la matière choisie (un enseignant peut donner plusieurs matières)
const batchTeacherOptions = computed(() =>
  filterTeachersBySubject(teachers.value, batchForm.value.subject_name)
);

watch(() => batchForm.value.subject_name, (newSub: string) => {
  const { list } = filterTeachersBySubject(teachers.value, newSub);
  if (batchForm.value.teacher_id && !list.some(t => t.id === batchForm.value.teacher_id)) {
    batchForm.value.teacher_id = list.length === 1 ? list[0].id : undefined;
  } else if (!batchForm.value.teacher_id && list.length === 1) {
    batchForm.value.teacher_id = list[0].id;
  }
});

const filteredAttendances = computed(() => {
  return attendances.value.filter(a => {
    const studentName = a.student?.name?.toLowerCase() || '';
    const matchesSearch = !searchTerm.value || studentName.includes(searchTerm.value.toLowerCase());
    const matchesGroup = !filterGroup.value || a.group_name === filterGroup.value || a.student?.group_name === filterGroup.value;
    const matchesDate = !filterDate.value || a.session_date === filterDate.value;
    const matchesTeacher = !filterTeacherId.value || a.teacher_id === Number(filterTeacherId.value);

    return matchesSearch && matchesGroup && matchesDate && matchesTeacher;
  });
});

async function loadData(force = false) {
  loading.value = true;
  try {
    const [attRes, stRes, teaRes, schedRes, grpRes] = await Promise.all([
      cachedGet('/api/attendances', undefined, { force, onUpdate: (data) => { attendances.value = data || []; } }).catch(() => ({ data: [] })),
      cachedGet('/api/students', undefined, { force, onUpdate: (data) => { students.value = data || []; } }).catch(() => ({ data: [] })),
      cachedGet('/api/teachers', undefined, { force, onUpdate: (data) => { teachers.value = data || []; } }).catch(() => ({ data: [] })),
      cachedGet('/api/schedules', undefined, { force, onUpdate: (data) => { schedules.value = data || []; } }).catch(() => ({ data: [] })),
      cachedGet('/api/groups', undefined, { force, onUpdate: (data) => { groupsList.value = data || []; } }).catch(() => ({ data: [] })),
    ]);
    attendances.value = attRes.data || [];
    students.value = stRes.data || [];
    teachers.value = teaRes.data || [];
    schedules.value = schedRes.data || [];
    groupsList.value = grpRes.data || [];
  } catch (err) {
    console.error('Error fetching data', err);
  } finally {
    loading.value = false;
  }
}

function openGroupStudents(grp: any) {
  selectedGroupForStudents.value = grp;
  showGroupStudentsModal.value = true;
}

function openEditGroup(grp: any) {
  selectedGroupToEdit.value = grp;
  showEditGroupModal.value = true;
}

async function deleteGroup(grp: any) {
  if (!confirm(`Voulez-vous vraiment supprimer le groupe « ${grp.name} » ?`)) return;
  try {
    await api.delete(`/api/groups/${grp.id}`);
    await loadData();
    showToast(`Groupe « ${grp.name} » supprimé.`, 'success');
  } catch (err: any) {
    showToast(err.response?.data?.message || 'Erreur lors de la suppression du groupe.', 'error');
  }
}

function handleGroupSaved() {
  loadData();
}

function openBatchModalForGroup(grp: any) {
  showBatchModal.value = true;
  batchForm.value.group_name = grp.name || grp.group_name || batchForm.value.group_name;
  const subj = grp.subject_name || (typeof grp.subject === 'string' ? grp.subject : grp.subject?.name);
  if (subj) {
    batchForm.value.subject_name = subj;
  }
  if (grp.teacher_id) {
    batchForm.value.teacher_id = grp.teacher_id;
  }
  onBatchGroupChange();
}

onMounted(async () => {
  await loadData();
  if (props.openBatchOnMount) {
    openBatchModal();
  }
});

watch(() => props.openBatchOnMount, (open) => {
  if (open) {
    openBatchModal();
  }
});

function resetFilters() {
  filterGroup.value = '';
  filterDate.value = '';
  filterTeacherId.value = '';
  searchTerm.value = '';
}

function openBatchModal() {
  showBatchModal.value = true;

  // Préselection automatique d'après l'emploi du temps du jour et l'heure actuelle
  if (schedules.value.length > 0) {
    const bestSlot = findBestScheduleSlot(schedules.value);
    if (bestSlot && bestSlot.group_name) {
      batchForm.value.group_name = bestSlot.group_name;
      if (bestSlot.subject) {
        batchForm.value.subject_name = bestSlot.subject;
      }
      if (bestSlot.teacher) {
        const tMatch = teachers.value.find(t => t.name === bestSlot.teacher || (t.name && bestSlot.teacher.includes(t.name)));
        if (tMatch) {
          batchForm.value.teacher_id = tMatch.id;
        }
      }
    }
  }

  onBatchGroupChange();
}

function closeBatchModal() {
  showBatchModal.value = false;
  emit('batch-modal-closed');
}

function onBatchGroupChange() {
  batchRecords.value = {};
  // Tous les élèves sont "Présent" par défaut
  studentsInSelectedGroup.value.forEach(s => {
    batchRecords.value[s.id] = 'present';
  });
  onBatchSubjectChange();
}

// Quand la matière change : on ne garde que les enseignants de cette matière
function onBatchSubjectChange() {
  const { list, matched } = batchTeacherOptions.value;
  const current = batchForm.value.teacher_id;

  if (current && !list.some(t => t.id === current)) {
    batchForm.value.teacher_id = undefined;
  }
  if (!batchForm.value.teacher_id && matched && list.length === 1) {
    batchForm.value.teacher_id = list[0].id;
  }
}

function markAllStudents(status: 'present' | 'absent') {
  studentsInSelectedGroup.value.forEach(s => {
    batchRecords.value[s.id] = status;
  });
}

async function submitBatchAttendance() {
  if (studentsInSelectedGroup.value.length === 0) return;
  submitting.value = true;

  // Snapshot pour annulation pendant 10 secondes
  previousSnapshot = studentsInSelectedGroup.value.map(s => ({
    student_id: s.id,
    status: batchRecords.value[s.id] || 'present',
  }));

  try {
    const payload = {
      session_date: batchForm.value.session_date,
      group_name: batchForm.value.group_name,
      subject_name: batchForm.value.subject_name,
      teacher_id: batchForm.value.teacher_id || null,
      records: studentsInSelectedGroup.value.map(s => ({
        student_id: s.id,
        status: batchRecords.value[s.id] || 'present',
      }))
    };

    await api.post('/api/attendances/batch', payload);
    await loadData();
    showBatchModal.value = false;
    startUndoCountdown();
    showToast(`Feuille d'appel enregistrée (${studentsInSelectedGroup.value.length} élèves pointés).`, 'success');
  } catch (err: any) {
    console.error('Failed to submit batch attendance', err);
    showToast(err.response?.data?.message || 'Erreur lors de l\'enregistrement des présences', 'error');
  } finally {
    submitting.value = false;
  }
}

function startUndoCountdown() {
  undoCountdown.value = 10;
  if (undoTimer) clearInterval(undoTimer);
  undoTimer = setInterval(() => {
    undoCountdown.value--;
    if (undoCountdown.value <= 0) {
      if (undoTimer) clearInterval(undoTimer);
      undoTimer = null;
    }
  }, 1000);
}

async function undoAttendance() {
  if (undoTimer) clearInterval(undoTimer);
  undoCountdown.value = 0;

  try {
    const payload = {
      session_date: batchForm.value.session_date,
      group_name: batchForm.value.group_name,
      subject_name: batchForm.value.subject_name,
      teacher_id: batchForm.value.teacher_id || null,
      records: previousSnapshot,
    };
    await api.post('/api/attendances/batch', payload);
    await loadData();
    showToast('Feuille d\'appel rétablie avec succès (Annulation effectuée).', 'success');
  } catch (err) {
    console.error('Erreur annulation appel:', err);
    showToast('Impossible d\'annuler la feuille d\'appel.', 'error');
  }
}

function showToast(msg: string, type: 'success' | 'error' = 'success') {
  toastMessage.value = msg;
  toastType.value = type;
  setTimeout(() => {
    toastMessage.value = '';
  }, 4500);
}

async function deleteAttendance(id: number) {
  if (!confirm('Supprimer cet enregistrement de présence ?')) return;
  try {
    await api.delete(`/api/attendances/${id}`);
    attendances.value = attendances.value.filter(a => a.id !== id);
  } catch (err) {
    console.error('Delete attendance error', err);
  }
}

function openStudentSummary(student?: Student) {
  if (!student) return;
  selectedStudentSummary.value = student;
}

const studentFeeDetails = computed(() => {
  if (!selectedStudentSummary.value) return { gross: 0, discount: 0, net: 0 };
  const s = selectedStudentSummary.value;

  if (s.calculated_fee) {
    return {
      gross: s.calculated_fee.gross,
      discount: s.calculated_fee.discount,
      net: s.calculated_fee.netPayable
    };
  }

  // Fallback
  const gross = s.base_fee || 120;
  let discount = 0;
  if (s.is_remise && s.remise) {
    discount = s.discount_type === 'percentage' ? (gross * s.remise) / 100 : s.remise;
  }
  return {
    gross,
    discount,
    net: Math.max(0, gross - discount)
  };
});

function getStudentPayable(student: Student): number {
  if (student.calculated_fee?.netPayable !== undefined) {
    return student.calculated_fee.netPayable;
  }
  const gross = student.base_fee || 120;
  const rem = student.remise || 0;
  const disc = student.discount_type === 'percentage' ? (gross * rem) / 100 : rem;
  return Math.max(0, gross - disc);
}

function getStudentPresenceRate(studentId: number): number {
  return attendances.value.filter(a => a.student_id === studentId && a.status === 'present').length;
}

function getStudentAttendanceStats(studentId: number) {
  const records = attendances.value.filter(a => a.student_id === studentId);
  return {
    total: records.length,
    present: records.filter(r => r.status === 'present').length,
    absent: records.filter(r => r.status === 'absent').length,
  };
}

function getStatusLabel(status: string) {
  switch (status) {
    case 'present': return 'Présent';
    case 'absent': return 'Absent';
    case 'excused': return 'Excusé';
    case 'late': return 'En Retard';
    default: return status;
  }
}

function getStatusIcon(status: string) {
  switch (status) {
    case 'present': return CheckCircle2;
    case 'absent': return XCircle;
    case 'excused': return Clock;
    default: return Clock;
  }
}

function formatDate(dateStr: string) {
  if (!dateStr) return '-';
  try {
    return new Date(dateStr).toLocaleDateString('fr-FR', {
      day: '2-digit',
      month: 'short',
      year: 'numeric'
    });
  } catch {
    return dateStr;
  }
}
</script>