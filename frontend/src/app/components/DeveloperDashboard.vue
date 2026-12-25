<template>
  <div class="min-h-screen bg-[#F8FAFA] text-gray-900 flex flex-col">
    <!-- En-tête -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-[#0F766E] text-white flex items-center justify-center shrink-0">
            <Wrench class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <h1 class="text-sm sm:text-base font-bold text-gray-900 truncate">Support technique</h1>
            <p class="text-[11px] text-gray-500 truncate">Espace développeur • {{ userName }}</p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#F0FDFA] text-[#0F766E] border border-[#0D9488]/20">
            <ShieldCheck class="w-3.5 h-3.5" />
            <span>Rôle : developer</span>
          </span>
          <button
            type="button"
            @click="$emit('logout')"
            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold transition-colors cursor-pointer"
          >
            <LogOut class="w-3.5 h-3.5" />
            <span>Déconnexion</span>
          </button>
        </div>
      </div>

      <!-- Navigation par onglets -->
      <nav class="max-w-7xl mx-auto px-4 sm:px-6 flex gap-1 overflow-x-auto" aria-label="Onglets Support technique">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          :aria-selected="activeTab === tab.id"
          role="tab"
          @click="selectTab(tab.id)"
          :class="[
            'min-h-[44px] flex items-center gap-2 px-4 py-3 text-xs sm:text-sm font-bold border-b-2 transition-colors whitespace-nowrap cursor-pointer',
            activeTab === tab.id
              ? 'border-[#0D9488] text-[#0F766E] bg-[#F0FDFA]/40'
              : 'border-transparent text-gray-600 hover:text-gray-900 hover:bg-gray-50'
          ]"
        >
          <component :is="tab.icon" class="w-4 h-4 shrink-0" />
          <span>{{ tab.label }}</span>
        </button>
      </nav>
    </header>

    <!-- Contenu principal -->
    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 flex-1 space-y-6">
      <!-- Message d'erreur global -->
      <div
        v-if="errorMessage"
        role="alert"
        class="p-3.5 bg-red-50 border border-red-200 text-red-800 rounded-xl text-xs font-semibold flex items-center justify-between gap-2"
      >
        <div class="flex items-center gap-2">
          <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
          <span>{{ errorMessage }}</span>
        </div>
        <button type="button" @click="errorMessage = ''" aria-label="Fermer l'alerte" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-red-600 hover:text-red-900 hover:bg-red-100 cursor-pointer">
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Message de succès global -->
      <div
        v-if="successMessage"
        role="status"
        class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center justify-between gap-2"
      >
        <div class="flex items-center gap-2">
          <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
          <span>{{ successMessage }}</span>
        </div>
        <button type="button" @click="successMessage = ''" aria-label="Fermer le message" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-emerald-600 hover:text-emerald-900 hover:bg-emerald-100 cursor-pointer">
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- ================================================================ -->
      <!-- ONGLET 1 : SANTÉ DU SYSTÈME                                       -->
      <!-- ================================================================ -->
      <section v-if="activeTab === 'health'" class="space-y-6" aria-label="Santé du système">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-lg font-bold text-gray-900">Santé du système</h2>
            <p class="text-xs text-gray-500">Diagnostics techniques sans aucune donnée personnelle ni secret.</p>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              :disabled="geminiTesting"
              @click="runGeminiTest"
              class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#0D9488]/30 bg-[#F0FDFA] hover:bg-[#CCFBF1] disabled:opacity-50 text-[#0F766E] text-xs font-bold transition-colors cursor-pointer"
            >
              <RefreshCw v-if="geminiTesting" class="w-3.5 h-3.5 animate-spin" />
              <Sparkles v-else class="w-3.5 h-3.5" />
              <span>Tester Gemini</span>
            </button>
            <button
              type="button"
              :disabled="loadingHealth"
              @click="loadHealth"
              class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold transition-colors cursor-pointer"
            >
              <RefreshCw :class="['w-3.5 h-3.5', loadingHealth ? 'animate-spin' : '']" />
              <span>Actualiser</span>
            </button>
          </div>
        </div>

        <div v-if="geminiTestResult" class="p-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2" :class="geminiTestResult.status === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-900'">
          <CheckCircle2 v-if="geminiTestResult.status === 'ok'" class="w-4 h-4 shrink-0" />
          <AlertTriangle v-else class="w-4 h-4 shrink-0" />
          <span>{{ geminiTestResult.message }}</span>
          <span v-if="geminiTestResult.latency_ms !== undefined" class="ml-auto font-mono">{{ geminiTestResult.latency_ms }} ms</span>
        </div>

        <div v-if="loadingHealth && !health" class="p-8 bg-white rounded-2xl border border-gray-200 text-center text-xs text-gray-500">
          Chargement des indicateurs système...
        </div>

        <template v-else-if="health">
          <!-- Cartes d'état -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-600">Base de données</span>
                <span :class="statusBadgeClass(health.database.status)">{{ statusLabel(health.database.status) }}</span>
              </div>
              <p class="text-lg font-bold text-gray-900 font-mono">
                {{ health.database.latency_ms !== null ? `${health.database.latency_ms} ms` : '—' }}
              </p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-600">Cache</span>
                <span :class="statusBadgeClass(health.cache.status)">{{ statusLabel(health.cache.status) }}</span>
              </div>
              <p class="text-xs text-gray-500">Test d'écriture / lecture éphémère</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-600">Stockage</span>
                <span :class="statusBadgeClass(health.storage.status)">{{ statusLabel(health.storage.status) }}</span>
              </div>
              <p class="text-xs text-gray-500">Disque local sans effet durable</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-600">Gemini IA</span>
                <span :class="statusBadgeClass(health.gemini.configured ? 'ok' : 'warning')">
                  {{ health.gemini.configured ? 'Configuré' : 'Non configuré' }}
                </span>
              </div>
              <p class="text-xs text-gray-500">Aucun appel automatique effectué</p>
            </div>
          </div>

          <!-- Version, Migrations, Sauvegarde -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
              <h3 class="text-xs font-bold text-gray-600">Version déployée</h3>
              <p class="text-sm font-bold font-mono text-gray-900">{{ health.version.commit }}</p>
              <p class="text-[11px] text-gray-500">
                Env : {{ health.version.env }} • PHP {{ health.version.php }} • Laravel {{ health.version.laravel }}
              </p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
              <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-gray-600">Migrations</h3>
                <span :class="statusBadgeClass(health.migrations.pending_count === 0 ? 'ok' : 'warning')">
                  {{ health.migrations.pending_count === 0 ? 'À jour' : `${health.migrations.pending_count} en attente` }}
                </span>
              </div>
              <p class="text-xs text-gray-600 font-mono">
                Dernière : {{ health.migrations.last_applied || '—' }}
              </p>
            </div>

            <div class="bg-white rounded-2xl border p-4 space-y-2" :class="health.backup.older_than_7_days ? 'border-amber-300 bg-amber-50/40' : 'border-gray-200'">
              <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-gray-600">Dernière sauvegarde TiDB</h3>
                <span v-if="health.backup.older_than_7_days" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                  Plus de 7 jours
                </span>
                <span v-else-if="health.backup.last_backup_at" :class="statusBadgeClass('ok')">OK</span>
                <span v-else :class="statusBadgeClass('warning')">Non renseignée</span>
              </div>
              <p class="text-sm font-bold font-mono text-gray-900">
                {{ health.backup.last_backup_at || 'Aucune date saisie' }}
              </p>
            </div>
          </div>
        </template>

        <!-- Erreurs récentes -->
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
          <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900">Erreurs récentes ({{ errorsTotal }})</h3>
            <button type="button" @click="loadErrors(errorsPage)" class="text-xs font-bold text-[#0F766E] hover:underline cursor-pointer">
              Recharger
            </button>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 text-gray-600 font-bold border-b border-gray-200">
                <tr>
                  <th class="py-2.5 px-3">Date</th>
                  <th class="py-2.5 px-3">Code</th>
                  <th class="py-2.5 px-3">Exception</th>
                  <th class="py-2.5 px-3">Route</th>
                  <th class="py-2.5 px-3">Message (nettoyé)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr v-for="err in errorsList" :key="err.id" class="hover:bg-gray-50">
                  <td class="py-2.5 px-3 font-mono whitespace-nowrap">{{ formatDate(err.occurred_at) }}</td>
                  <td class="py-2.5 px-3 font-mono">{{ err.status_code ?? '—' }}</td>
                  <td class="py-2.5 px-3 font-mono text-[#0F766E]">{{ err.exception_class }}</td>
                  <td class="py-2.5 px-3 font-mono">{{ err.route || '—' }}</td>
                  <td class="py-2.5 px-3 max-w-md truncate" :title="err.message">{{ err.message }}</td>
                </tr>
                <tr v-if="errorsList.length === 0">
                  <td colspan="5" class="py-6 text-center text-gray-400">Aucune erreur enregistrée.</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="errorsLastPage > 1" class="px-4 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between text-xs">
            <span class="text-gray-500">Page {{ errorsPage }} / {{ errorsLastPage }}</span>
            <div class="flex gap-2">
              <button type="button" :disabled="errorsPage <= 1" @click="loadErrors(errorsPage - 1)" class="min-h-[40px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40 cursor-pointer">Précédent</button>
              <button type="button" :disabled="errorsPage >= errorsLastPage" @click="loadErrors(errorsPage + 1)" class="min-h-[40px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40 cursor-pointer">Suivant</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ================================================================ -->
      <!-- ONGLET 2 : CONTRÔLES D'INTÉGRITÉ (LECTURE SEULE)                  -->
      <!-- ================================================================ -->
      <section v-else-if="activeTab === 'integrity'" class="space-y-4" aria-label="Contrôles d'intégrité des données">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-lg font-bold text-gray-900">Contrôles d'intégrité des données</h2>
            <p class="text-xs font-bold text-[#0F766E] mt-0.5">Lecture seule — aucune donnée n'est modifiée</p>
          </div>
          <button
            type="button"
            :disabled="loadingIntegrity"
            @click="loadIntegrity"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold transition-colors cursor-pointer"
          >
            <RefreshCw :class="['w-3.5 h-3.5', loadingIntegrity ? 'animate-spin' : '']" />
            <span>Relancer les contrôles</span>
          </button>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 text-gray-600 font-bold border-b border-gray-200">
                <tr>
                  <th class="py-3 px-4">Contrôle</th>
                  <th class="py-3 px-4">Gravité</th>
                  <th class="py-3 px-4">Statut</th>
                  <th class="py-3 px-4 text-right">Anomalies</th>
                  <th class="py-3 px-4 text-right">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr
                  v-for="check in integrityChecks"
                  :key="check.id"
                  @click="openIntegritySample(check)"
                  class="hover:bg-[#F0FDFA]/30 cursor-pointer transition-colors"
                >
                  <td class="py-3 px-4">
                    <p class="font-bold text-gray-900">{{ check.title }}</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">{{ check.description }}</p>
                  </td>
                  <td class="py-3 px-4">
                    <span :class="severityBadgeClass(check.severity)">{{ severityLabel(check.severity) }}</span>
                  </td>
                  <td class="py-3 px-4">
                    <span v-if="check.status === 'not_applicable'" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-300">
                      Non applicable
                    </span>
                    <span v-else-if="check.status === 'not_implemented'" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-300">
                      Non implémenté
                    </span>
                    <span v-else :class="statusBadgeClass(check.count === 0 ? 'ok' : 'warning')">
                      {{ check.count === 0 ? 'OK' : 'À vérifier' }}
                    </span>
                  </td>
                  <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">{{ check.count }}</td>
                  <td class="py-3 px-4 text-right">
                    <button
                      type="button"
                      @click.stop="openIntegritySample(check)"
                      class="text-[#0F766E] hover:underline font-bold cursor-pointer"
                    >
                      Voir échantillon
                    </button>
                  </td>
                </tr>
                <tr v-if="!loadingIntegrity && integrityChecks.length === 0">
                  <td colspan="5" class="py-6 text-center text-gray-400">Aucun contrôle disponible.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ================================================================ -->
      <!-- ONGLET 3 : JOURNAL D'AUDIT                                        -->
      <!-- ================================================================ -->
      <section v-else-if="activeTab === 'audit'" class="space-y-4" aria-label="Journal d'audit">
        <div>
          <h2 class="text-lg font-bold text-gray-900">Journal d'audit</h2>
          <p class="text-xs text-gray-500">Activités système et paiements. Les adresses e-mail et numéros de téléphone sont masqués.</p>
        </div>

        <form @submit.prevent="loadAudit(1)" class="bg-white rounded-2xl border border-gray-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
          <div>
            <label class="block font-bold text-gray-600 mb-1">Du</label>
            <input v-model="auditFilters.from" type="date" class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg" />
          </div>
          <div>
            <label class="block font-bold text-gray-600 mb-1">Au</label>
            <input v-model="auditFilters.to" type="date" class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg" />
          </div>
          <div>
            <label class="block font-bold text-gray-600 mb-1">Utilisateur (ID)</label>
            <input v-model="auditFilters.user_id" type="number" min="1" placeholder="ex: 1" class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg" />
          </div>
          <div>
            <label class="block font-bold text-gray-600 mb-1">Action</label>
            <input v-model="auditFilters.action" type="text" placeholder="created, updated..." class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg" />
          </div>
          <div>
            <label class="block font-bold text-gray-600 mb-1">Module</label>
            <input v-model="auditFilters.module" type="text" placeholder="maintenance, payment..." class="w-full px-2.5 py-1.5 border border-gray-300 rounded-lg" />
          </div>
          <div class="flex items-end gap-2">
            <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-lg bg-[#0F766E] text-white font-bold hover:bg-[#115E59] cursor-pointer">
              Filtrer
            </button>
            <button type="button" @click="resetAuditFilters" class="min-h-[40px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white font-bold text-gray-700 hover:bg-gray-50 cursor-pointer">
              Effacer
            </button>
          </div>
        </form>

        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 text-gray-600 font-bold border-b border-gray-200">
                <tr>
                  <th class="py-2.5 px-3">Date</th>
                  <th class="py-2.5 px-3">Acteur (ID / Rôle)</th>
                  <th class="py-2.5 px-3">Module</th>
                  <th class="py-2.5 px-3">Action</th>
                  <th class="py-2.5 px-3">Description (masquée)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr v-for="entry in auditList" :key="`${entry.source}-${entry.id}`" class="hover:bg-gray-50">
                  <td class="py-2.5 px-3 font-mono whitespace-nowrap">{{ formatDate(entry.created_at) }}</td>
                  <td class="py-2.5 px-3 whitespace-nowrap">
                    <span class="font-mono">user #{{ entry.user_id ?? '—' }}</span>
                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-gray-100 text-[10px] font-bold">{{ entry.user_role || '—' }}</span>
                  </td>
                  <td class="py-2.5 px-3">{{ entry.module }}</td>
                  <td class="py-2.5 px-3 font-mono">{{ entry.action }}</td>
                  <td class="py-2.5 px-3">{{ entry.description }}</td>
                </tr>
                <tr v-if="!loadingAudit && auditList.length === 0">
                  <td colspan="5" class="py-6 text-center text-gray-400">Aucune entrée d'audit.</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="auditLastPage > 1" class="px-4 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between text-xs">
            <span class="text-gray-500">Page {{ auditPage }} / {{ auditLastPage }} ({{ auditTotal }} entrées)</span>
            <div class="flex gap-2">
              <button type="button" :disabled="auditPage <= 1" @click="loadAudit(auditPage - 1)" class="min-h-[40px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40 cursor-pointer">Précédent</button>
              <button type="button" :disabled="auditPage >= auditLastPage" @click="loadAudit(auditPage + 1)" class="min-h-[40px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40 cursor-pointer">Suivant</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ================================================================ -->
      <!-- ONGLET 4 : MODE MAINTENANCE                                       -->
      <!-- ================================================================ -->
      <section v-else-if="activeTab === 'maintenance'" class="space-y-6" aria-label="Mode maintenance">
        <div>
          <h2 class="text-lg font-bold text-gray-900">Mode maintenance</h2>
          <p class="text-xs text-gray-500">Lorsque la maintenance est active, tous les utilisateurs (sauf developer) reçoivent un écran 503.</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 p-5 space-y-5">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <h3 class="text-sm font-bold text-gray-900">État actuel du mode maintenance</h3>
              <p class="text-xs text-gray-500 mt-0.5">
                {{ maintenanceEnabled ? 'Actif — les utilisateurs non-developer sont actuellement bloqués.' : 'Inactif — la plateforme fonctionne normalement.' }}
              </p>
            </div>
            <button
              type="button"
              role="switch"
              :aria-checked="maintenanceEnabled"
              @click="onToggleMaintenanceClick"
              :class="[
                'relative inline-flex h-7 w-13 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus:outline-none focus:ring-2 focus:ring-[#0F766E] focus:ring-offset-2',
                maintenanceEnabled ? 'bg-red-600' : 'bg-gray-300'
              ]"
            >
              <span
                :class="[
                  'pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow transition',
                  maintenanceEnabled ? 'translate-x-6' : 'translate-x-0'
                ]"
              />
            </button>
          </div>

          <div>
            <label for="maintenance-message" class="block text-xs font-bold text-gray-700 mb-1">
              Message affiché (max 200 caractères)
            </label>
            <textarea
              id="maintenance-message"
              v-model="maintenanceMessage"
              maxlength="200"
              rows="2"
              placeholder="Ex : Intervention technique en cours jusqu'à 18h."
              class="w-full px-3 py-2 border border-gray-300 rounded-xl text-xs focus:ring-2 focus:ring-[#0F766E] focus:border-[#0D9488]"
            />
            <p class="text-[11px] text-gray-400 text-right mt-1">{{ maintenanceMessage.length }} / 200</p>
          </div>

          <!-- Aperçu du bandeau -->
          <div class="space-y-1.5">
            <p class="text-[11px] font-bold text-gray-600">Aperçu du bandeau public :</p>
            <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold flex items-center gap-2">
              <AlertTriangle class="w-4 h-4 text-amber-600 shrink-0" />
              <span>{{ maintenanceMessage || 'Maintenance en cours. Merci de réessayer dans quelques instants.' }}</span>
            </div>
          </div>

          <div class="flex justify-end">
            <button
              type="button"
              :disabled="savingMaintenance"
              @click="saveMaintenanceMessageOnly"
              class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              Enregistrer le message
            </button>
          </div>
        </div>

        <!-- Date manuelle de dernière sauvegarde TiDB -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 space-y-3">
          <h3 class="text-sm font-bold text-gray-900">Dernière sauvegarde TiDB (saisie manuelle)</h3>
          <form @submit.prevent="saveBackupDate" class="flex flex-wrap items-end gap-3">
            <div>
              <label for="backup-date" class="block text-xs font-bold text-gray-700 mb-1">Date de sauvegarde</label>
              <input
                id="backup-date"
                v-model="backupDate"
                type="date"
                required
                class="px-3 py-2 border border-gray-300 rounded-xl text-xs"
              />
            </div>
            <button
              type="submit"
              :disabled="savingBackup"
              class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              Enregistrer la date
            </button>
          </form>
        </div>
      </section>

      <!-- ================================================================ -->
      <!-- ONGLET 5 : CENTRES (MULTI-CENTRES SAAS)                           -->
      <!-- ================================================================ -->
      <section v-if="activeTab === 'centers'" class="space-y-6" aria-label="Gestion des centres">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-lg font-bold text-gray-900">Centres</h2>
            <p class="text-xs text-gray-500">Gestion des établissements et de leurs comptes directeurs.</p>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              :disabled="loadingCenters"
              @click="loadCenters"
              class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 disabled:opacity-50 text-gray-700 text-xs font-bold transition-colors cursor-pointer"
            >
              <RefreshCw :class="['w-3.5 h-3.5', loadingCenters ? 'animate-spin' : '']" />
              <span>Actualiser</span>
            </button>
            <button
              type="button"
              @click="openCreateCenterModal"
              class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-bold transition-colors cursor-pointer"
            >
              <Plus class="w-3.5 h-3.5" />
              <span>Nouveau Centre &amp; Directeur</span>
            </button>
          </div>
        </div>

        <!-- Formulaire de modification du centre -->
        <form
          v-if="editingCenter"
          @submit.prevent="updateCenter"
          class="bg-white rounded-2xl border border-[#0D9488]/30 p-5 space-y-4 shadow-sm"
        >
          <div class="flex items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-gray-900">Modifier le centre : {{ editingCenter.name }}</h3>
            <button type="button" @click="editingCenter = null" aria-label="Fermer" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 cursor-pointer">
              <X class="w-4 h-4" />
            </button>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Nom du centre *</label>
              <input
                v-model="editCenterForm.name"
                type="text"
                required
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Ville</label>
              <input
                v-model="editCenterForm.city"
                type="text"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Téléphone</label>
              <input
                v-model="editCenterForm.phone"
                type="text"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Adresse</label>
              <input
                v-model="editCenterForm.address"
                type="text"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Fin d'abonnement</label>
              <input
                v-model="editCenterForm.subscription_ends_at"
                type="date"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[11px] font-bold text-gray-700 mb-1">URL du logo</label>
              <input
                v-model="editCenterForm.logo_url"
                type="url"
                placeholder="https://..."
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
          </div>
          <div class="flex items-center justify-end gap-2">
            <button
              type="button"
              @click="editingCenter = null"
              class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold cursor-pointer"
            >
              Annuler
            </button>
            <button
              type="submit"
              :disabled="updatingCenter"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              <RefreshCw v-if="updatingCenter" class="w-3.5 h-3.5 animate-spin" />
              <span>Enregistrer</span>
            </button>
          </div>
        </form>

        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
          <div v-if="loadingCenters && centersList.length === 0" class="p-8 text-center text-xs text-gray-500">
            Chargement des centres...
          </div>
          <div v-else-if="centersList.length === 0" class="p-8 text-center text-xs text-gray-500">
            Aucun centre enregistré pour le moment.
          </div>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-gray-600">
                  <th class="px-4 py-3 font-bold">Nom</th>
                  <th class="px-4 py-3 font-bold">Ville</th>
                  <th class="px-4 py-3 font-bold">Directeur</th>
                  <th class="px-4 py-3 font-bold text-center">Élèves</th>
                  <th class="px-4 py-3 font-bold text-center">Statut</th>
                  <th class="px-4 py-3 font-bold text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr v-for="center in centersList" :key="center.id" class="hover:bg-gray-50/70">
                  <td class="px-4 py-3">
                    <div class="font-bold text-gray-900">{{ center.name }}</div>
                    <div v-if="center.phone" class="text-[11px] text-gray-500">{{ center.phone }}</div>
                  </td>
                  <td class="px-4 py-3 text-gray-700">{{ center.city || '—' }}</td>
                  <td class="px-4 py-3">
                    <template v-if="center.director">
                      <div class="font-semibold text-gray-900">{{ center.director.name }}</div>
                      <div class="text-[11px] text-gray-500">{{ center.director.email }}</div>
                    </template>
                    <span v-else class="text-gray-400">Aucun directeur</span>
                  </td>
                  <td class="px-4 py-3 text-center font-mono font-bold text-gray-800">
                    {{ center.students_count ?? 0 }}
                  </td>
                  <td class="px-4 py-3 text-center">
                    <span
                      :class="center.is_active
                        ? 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200'
                        : 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200'"
                    >
                      {{ center.is_active ? 'Actif' : 'Suspendu' }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-right">
                    <div class="inline-flex items-center gap-1.5">
                      <button
                        type="button"
                        @click="startEditCenter(center)"
                        title="Modifier"
                        class="min-h-[40px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 text-[11px] font-bold transition-colors cursor-pointer"
                      >
                        <Pencil class="w-3 h-3" />
                        <span>Modifier</span>
                      </button>
                      <button
                        type="button"
                        @click="askToggleCenterStatus(center)"
                        :class="center.is_active
                          ? 'min-h-[40px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[11px] font-bold transition-colors cursor-pointer'
                          : 'min-h-[40px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold transition-colors cursor-pointer'"
                      >
                        <span>{{ center.is_active ? 'Suspendre' : 'Activer' }}</span>
                      </button>
                      <button
                        type="button"
                        @click="centerToDelete = center"
                        title="Supprimer"
                        class="min-h-[40px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold transition-colors cursor-pointer"
                      >
                        <Trash2 class="w-3 h-3" />
                        <span>Supprimer</span>
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
      <!-- ================================================================ -->
      <!-- ONGLET 6 : ACCÈS & EMAILS (GMAIL / COMPTES)                      -->
      <!-- ================================================================ -->
      <section v-if="activeTab === 'users'" class="space-y-6" aria-label="Gestion des accès et emails">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-lg font-bold text-gray-900">Accès &amp; Emails</h2>
            <p class="text-xs text-gray-500">Ajoutez un compte email (notamment Gmail) pour autoriser l'accès à l'application via Google ou mot de passe.</p>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              :disabled="loadingUsers"
              @click="loadUsers"
              class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 disabled:opacity-50 text-gray-700 text-xs font-bold transition-colors cursor-pointer"
            >
              <RefreshCw :class="['w-3.5 h-3.5', loadingUsers ? 'animate-spin' : '']" />
              <span>Actualiser</span>
            </button>
            <button
              type="button"
              @click="showCreateUserForm = !showCreateUserForm"
              class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-bold transition-colors cursor-pointer"
            >
              <Plus class="w-3.5 h-3.5" />
              <span>{{ showCreateUserForm ? 'Fermer' : 'Ajouter un email' }}</span>
            </button>
          </div>
        </div>

        <!-- Filtres (recherche + rôle) -->
        <div class="bg-white rounded-2xl border border-gray-200 p-4 flex flex-wrap items-center gap-3">
          <div class="relative flex-1 min-w-[200px]">
            <Search class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              v-model="usersSearch"
              @keyup.enter="loadUsers"
              type="text"
              placeholder="Rechercher par nom ou email..."
              class="w-full pl-9 pr-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
            />
          </div>
          <select
            v-model="usersRoleFilter"
            @change="loadUsers"
            class="px-3 py-2 rounded-xl border border-gray-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
          >
            <option value="">Tous les rôles</option>
            <option value="developer">Développeur (Support)</option>
            <option value="director">Directeur</option>
            <option value="secretary">Secrétaire</option>
            <option value="teacher">Enseignant</option>
          </select>
          <button
            type="button"
            @click="loadUsers"
            class="px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold cursor-pointer"
          >
            Filtrer
          </button>
        </div>

        <!-- Formulaire d'ajout -->
        <form
          v-if="showCreateUserForm"
          @submit.prevent="createUser"
          class="bg-white rounded-2xl border border-gray-200 p-5 space-y-4"
        >
          <h3 class="text-sm font-bold text-gray-900">Nouvel accès email / Gmail</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Nom complet *</label>
              <input
                v-model="newUserForm.name"
                type="text"
                required
                placeholder="Ex: Ahmed Benali"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Email (Gmail ou autre) *</label>
              <input
                v-model="newUserForm.email"
                type="email"
                required
                placeholder="exemple@gmail.com"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Rôle *</label>
              <select
                v-model="newUserForm.role"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              >
                <option value="director">Directeur</option>
                <option value="secretary">Secrétaire</option>
                <option value="teacher">Enseignant</option>
                <option value="developer">Développeur (Support)</option>
              </select>
            </div>
            <div v-if="newUserForm.role !== 'developer'">
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Centre *</label>
              <select
                v-model="newUserForm.center_id"
                required
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              >
                <option value="">Sélectionner un centre...</option>
                <option v-for="center in centersList" :key="center.id" :value="center.id">
                  {{ center.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Téléphone (optionnel)</label>
              <input
                v-model="newUserForm.phone"
                type="text"
                placeholder="+212..."
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Mot de passe (optionnel pour Gmail)</label>
              <input
                v-model="newUserForm.password"
                type="password"
                minlength="8"
                placeholder="Vide = accès Google uniquement"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
          </div>
          <div class="flex items-center justify-end gap-2">
            <button
              type="button"
              @click="showCreateUserForm = false"
              class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold cursor-pointer"
            >
              Annuler
            </button>
            <button
              type="submit"
              :disabled="creatingUser"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              <RefreshCw v-if="creatingUser" class="w-3.5 h-3.5 animate-spin" />
              <span>Autoriser cet email</span>
            </button>
          </div>
        </form>

        <!-- Formulaire de modification -->
        <form
          v-if="editingUser"
          @submit.prevent="updateUser"
          class="bg-white rounded-2xl border border-[#0D9488]/30 p-5 space-y-4 shadow-sm"
        >
          <div class="flex items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-gray-900">Modifier le compte : {{ editingUser.email }}</h3>
            <button type="button" @click="cancelEditUser" aria-label="Fermer" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 cursor-pointer">
              <X class="w-4 h-4" />
            </button>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Nom complet *</label>
              <input
                v-model="editUserForm.name"
                type="text"
                required
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Email (Gmail ou autre) *</label>
              <input
                v-model="editUserForm.email"
                type="email"
                required
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Rôle *</label>
              <select
                v-model="editUserForm.role"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              >
                <option value="director">Directeur</option>
                <option value="secretary">Secrétaire</option>
                <option value="teacher">Enseignant</option>
                <option value="developer">Développeur (Support)</option>
              </select>
            </div>
            <div v-if="editUserForm.role !== 'developer'">
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Centre *</label>
              <select
                v-model="editUserForm.center_id"
                required
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              >
                <option value="">Sélectionner un centre...</option>
                <option v-for="center in centersList" :key="center.id" :value="center.id">
                  {{ center.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Téléphone (optionnel)</label>
              <input
                v-model="editUserForm.phone"
                type="text"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-700 mb-1">Nouveau mot de passe (laisser vide pour conserver)</label>
              <input
                v-model="editUserForm.password"
                type="password"
                minlength="8"
                placeholder="Vide = inchangé"
                class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0D9488]"
              />
            </div>
          </div>
          <div class="flex items-center justify-end gap-2">
            <button
              type="button"
              @click="cancelEditUser"
              class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold cursor-pointer"
            >
              Annuler
            </button>
            <button
              type="submit"
              :disabled="updatingUser"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              <RefreshCw v-if="updatingUser" class="w-3.5 h-3.5 animate-spin" />
              <span>Enregistrer</span>
            </button>
          </div>
        </form>

        <!-- Liste des emails autorisés -->
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
          <div v-if="loadingUsers && usersList.length === 0" class="p-8 text-center text-xs text-gray-500">
            Chargement des comptes...
          </div>
          <div v-else-if="usersList.length === 0" class="p-8 text-center text-xs text-gray-500">
            Aucun compte trouvé.
          </div>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-bold text-gray-600 uppercase">
                  <th class="px-4 py-3">Nom</th>
                  <th class="px-4 py-3">Email</th>
                  <th class="px-4 py-3">Rôle</th>
                  <th class="px-4 py-3">Centre</th>
                  <th class="px-4 py-3">Google</th>
                  <th class="px-4 py-3">Statut</th>
                  <th class="px-4 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 text-xs">
                <tr v-for="u in usersList" :key="u.id" class="hover:bg-gray-50/70">
                  <td class="px-4 py-3 font-semibold text-gray-900">{{ u.name }}</td>
                  <td class="px-4 py-3 text-gray-700 font-mono text-[11px]">{{ u.email }}</td>
                  <td class="px-4 py-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F0FDFA] text-[#0F766E] border border-[#0D9488]/20">
                      {{ u.role }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-gray-600">{{ u.center_name || '—' }}</td>
                  <td class="px-4 py-3">
                    <span
                      :class="[
                        'px-2 py-0.5 rounded-full text-[10px] font-bold border',
                        u.has_google_link
                          ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                          : 'bg-gray-50 text-gray-500 border-gray-200',
                      ]"
                    >
                      {{ u.has_google_link ? 'Lié' : 'Non lié' }}
                    </span>
                  </td>
                  <td class="px-4 py-3">
                    <span
                      :class="[
                        'px-2 py-0.5 rounded-full text-[10px] font-bold border',
                        u.is_active
                          ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                          : 'bg-red-50 text-red-700 border-red-200',
                      ]"
                    >
                      {{ u.is_active ? 'Actif' : 'Désactivé' }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-right">
                    <div class="inline-flex items-center gap-1.5">
                      <button
                        type="button"
                        @click="startEditUser(u)"
                        title="Modifier"
                        class="min-h-[40px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 text-[11px] font-bold transition-colors cursor-pointer"
                      >
                        <Pencil class="w-3 h-3" />
                        <span>Modifier</span>
                      </button>
                      <button
                        type="button"
                        @click="toggleUserStatus(u)"
                        class="min-h-[40px] px-2.5 py-1.5 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer"
                        :class="u.is_active ? 'border-amber-200 text-amber-800 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'"
                      >
                        {{ u.is_active ? 'Désactiver' : 'Réactiver' }}
                      </button>
                      <button
                        type="button"
                        @click="userToDelete = u"
                        title="Supprimer"
                        class="min-h-[40px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 text-[11px] font-bold transition-colors cursor-pointer"
                      >
                        <Trash2 class="w-3 h-3" />
                        <span>Supprimer</span>
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>

    <!-- Modale de confirmation de suppression d'utilisateur -->
    <div
      v-if="userToDelete"
      role="dialog"
      aria-modal="true"
      aria-label="Confirmer la suppression"
      @click.self="userToDelete = null"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
      <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-start gap-3">
          <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
            <Trash2 class="w-4 h-4" />
          </div>
          <div>
            <h3 class="text-sm font-bold text-gray-900">Supprimer ce compte ?</h3>
            <p class="text-xs text-gray-600 mt-1">
              L'accès <strong>{{ userToDelete.email }}</strong> ({{ userToDelete.role }}) sera supprimé définitivement, ainsi que ses sessions actives et liens Google.
            </p>
          </div>
        </div>
        <div class="flex items-center justify-end gap-2">
          <button
            type="button"
            @click="userToDelete = null"
            class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold cursor-pointer"
          >
            Annuler
          </button>
          <button
            type="button"
            :disabled="deletingUser"
            @click="confirmDeleteUser"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
          >
            <RefreshCw v-if="deletingUser" class="w-3.5 h-3.5 animate-spin" />
            <span>Supprimer définitivement</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Modale de confirmation de suppression de centre -->
    <div
      v-if="centerToDelete"
      role="dialog"
      aria-modal="true"
      aria-label="Confirmer la suppression du centre"
      @click.self="centerToDelete = null"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
      <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-start gap-3">
          <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
            <Trash2 class="w-4 h-4" />
          </div>
          <div>
            <h3 class="text-sm font-bold text-gray-900">Supprimer ce centre ?</h3>
            <p class="text-xs text-gray-600 mt-1">
              Le centre <strong>{{ centerToDelete.name }}</strong> sera désactivé et archivé (suppression douce).
            </p>
          </div>
        </div>
        <div class="flex items-center justify-end gap-2">
          <button
            type="button"
            @click="centerToDelete = null"
            class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold cursor-pointer"
          >
            Annuler
          </button>
          <button
            type="button"
            :disabled="deletingCenter"
            @click="confirmDeleteCenter"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
          >
            <RefreshCw v-if="deletingCenter" class="w-3.5 h-3.5 animate-spin" />
            <span>Supprimer</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Modale échantillon d'intégrité -->
    <div
      v-if="selectedCheck"
      role="dialog"
      aria-modal="true"
      aria-label="Échantillon d'intégrité"
      @click.self="selectedCheck = null"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
      <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between">
          <div>
            <h3 class="text-sm font-bold text-gray-900">{{ selectedCheck.title }}</h3>
            <p class="text-[11px] text-gray-500">Lecture seule — identifiants non personnels (max 50)</p>
          </div>
          <button type="button" @click="selectedCheck = null" aria-label="Fermer" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>
        <div class="p-5 overflow-y-auto flex-1 text-xs">
          <div v-if="loadingSample" class="py-8 text-center text-gray-400">Chargement de l'échantillon...</div>
          <div v-else-if="selectedSample.length === 0" class="py-8 text-center text-gray-400">
            Aucune anomalie détectée dans l'échantillon.
          </div>
          <pre v-else class="bg-gray-50 border border-gray-200 rounded-xl p-4 overflow-x-auto font-mono text-[11px]">{{ JSON.stringify(selectedSample, null, 2) }}</pre>
        </div>
      </div>
    </div>

    <!-- Modale de confirmation OBLIGATOIRE pour activer la maintenance -->
    <div
      v-if="showConfirmMaintenance"
      role="dialog"
      aria-modal="true"
      aria-label="Confirmation d'activation du mode maintenance"
      @click.self="showConfirmMaintenance = false"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
      <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center gap-2 text-red-700">
          <AlertTriangle class="w-5 h-5 shrink-0" />
          <h3 class="text-sm font-bold">Activer le mode maintenance ?</h3>
        </div>
        <p class="text-xs text-gray-700 leading-relaxed">
          <strong>Les utilisateurs seront bloqués</strong> (réponse HTTP 503) jusqu'à la désactivation.
          Seuls les comptes <span class="font-mono font-bold">developer</span> resteront autorisés.
        </p>
        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            @click="showConfirmMaintenance = false"
            class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
          >
            Annuler
          </button>
          <button
            type="button"
            :disabled="savingMaintenance"
            @click="applyMaintenance(true)"
            class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-xs font-bold text-white cursor-pointer"
          >
            Confirmer l'activation
          </button>
        </div>
      </div>
    </div>
    <!-- Modale Nouveau Centre & Directeur -->
    <div
      v-if="showCreateCenterModal"
      role="dialog"
      aria-modal="true"
      aria-label="Nouveau Centre & Directeur"
      @click.self="showCreateCenterModal = false"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
      <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between">
          <div>
            <h3 class="text-sm font-bold text-gray-900">Nouveau Centre &amp; Directeur</h3>
            <p class="text-[11px] text-gray-500">Création atomique du centre et du compte directeur associé.</p>
          </div>
          <button type="button" @click="showCreateCenterModal = false" aria-label="Fermer" class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitCreateCenter" class="p-5 overflow-y-auto space-y-5 text-xs">
          <div v-if="createCenterError" role="alert" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl font-semibold">
            {{ createCenterError }}
          </div>

          <!-- Section 1 : Informations du centre -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-[#0F766E] uppercase tracking-wider border-b border-gray-100 pb-1.5">
              Informations du centre
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Nom du centre *</label>
                <input
                  v-model="centerForm.name"
                  type="text"
                  required
                  placeholder="Ex : Centre El Najah"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Ville</label>
                <input
                  v-model="centerForm.city"
                  type="text"
                  placeholder="Ex : Tunis"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Téléphone</label>
                <input
                  v-model="centerForm.phone"
                  type="text"
                  placeholder="Ex : +216 71 000 000"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Adresse</label>
                <input
                  v-model="centerForm.address"
                  type="text"
                  placeholder="Ex : Avenue Habib Bourguiba"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
            </div>
          </div>

          <!-- Section 2 : Compte Directeur -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-[#0F766E] uppercase tracking-wider border-b border-gray-100 pb-1.5">
              Compte Directeur
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Nom complet *</label>
                <input
                  v-model="centerForm.director_name"
                  type="text"
                  required
                  placeholder="Ex : Ahmed Ben Ali"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Email *</label>
                <input
                  v-model="centerForm.director_email"
                  type="email"
                  required
                  placeholder="directeur@centre.tn"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Téléphone</label>
                <input
                  v-model="centerForm.director_phone"
                  type="text"
                  placeholder="Ex : +216 98 000 000"
                  class="w-full px-3 py-2 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                />
              </div>
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-gray-700 mb-1">Mot de passe initial *</label>
                <div class="flex gap-2">
                  <input
                    v-model="centerForm.director_password"
                    type="text"
                    required
                    minlength="8"
                    placeholder="Minimum 8 caractères"
                    class="flex-1 px-3 py-2 rounded-xl border border-gray-300 font-mono focus:outline-none focus:ring-2 focus:ring-[#0F766E]"
                  />
                  <button
                    type="button"
                    @click="generateDirectorPassword"
                    class="px-3 py-2 rounded-xl border border-[#0D9488]/30 bg-[#F0FDFA] hover:bg-[#CCFBF1] text-[#0F766E] text-xs font-bold whitespace-nowrap cursor-pointer"
                  >
                    Générer
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
            <button
              type="button"
              @click="showCreateCenterModal = false"
              class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
            >
              Annuler
            </button>
            <button
              type="submit"
              :disabled="creatingCenter"
              class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-50 text-xs font-bold text-white cursor-pointer"
            >
              {{ creatingCenter ? 'Création...' : 'Créer le centre' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modale de confirmation Activer / Suspendre centre -->
    <div
      v-if="centerToToggle"
      role="dialog"
      aria-modal="true"
      aria-label="Confirmation de statut du centre"
      @click.self="centerToToggle = null"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
      <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center gap-2" :class="centerToToggle.is_active ? 'text-red-700' : 'text-emerald-700'">
          <AlertTriangle class="w-5 h-5 shrink-0" />
          <h3 class="text-sm font-bold">
            {{ centerToToggle.is_active ? 'Suspendre ce centre ?' : 'Réactiver ce centre ?' }}
          </h3>
        </div>
        <p class="text-xs text-gray-700 leading-relaxed">
          <template v-if="centerToToggle.is_active">
            Les utilisateurs du centre <strong>{{ centerToToggle.name }}</strong> ne pourront plus se connecter jusqu'à sa réactivation.
          </template>
          <template v-else>
            Les utilisateurs du centre <strong>{{ centerToToggle.name }}</strong> pourront de nouveau accéder à leur espace.
          </template>
        </p>
        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            @click="centerToToggle = null"
            class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer"
          >
            Annuler
          </button>
          <button
            type="button"
            :disabled="togglingCenter"
            @click="confirmToggleCenterStatus"
            :class="centerToToggle.is_active
              ? 'px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-xs font-bold text-white cursor-pointer'
              : 'px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-xs font-bold text-white cursor-pointer'"
          >
            {{ centerToToggle.is_active ? 'Confirmer la suspension' : 'Confirmer l\'activation' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import {
  Activity,
  AlertCircle,
  AlertTriangle,
  Building2,
  CheckCircle2,
  DatabaseZap,
  FileText,
  LogOut,
  Pencil,
  Plus,
  RefreshCw,
  Search,
  ShieldCheck,
  Sparkles,
  Trash2,
  Users,
  Wrench,
  X,
} from 'lucide-vue-next';
import api from '../utils/api';

type DevTab = 'health' | 'integrity' | 'audit' | 'maintenance' | 'centers' | 'users';

defineProps<{
  userName: string;
}>();

defineEmits<{
  (e: 'logout'): void;
}>();

const tabs = [
  { id: 'health' as DevTab, label: 'Santé', icon: Activity },
  { id: 'integrity' as DevTab, label: 'Intégrité', icon: DatabaseZap },
  { id: 'audit' as DevTab, label: 'Journal', icon: FileText },
  { id: 'maintenance' as DevTab, label: 'Maintenance', icon: Wrench },
  { id: 'centers' as DevTab, label: 'Centres', icon: Building2 },
  { id: 'users' as DevTab, label: 'Accès', icon: Users },
];

const activeTab = ref<DevTab>('health');
const errorMessage = ref('');
const successMessage = ref('');

// Santé
const loadingHealth = ref(false);
const health = ref<any | null>(null);
const geminiTesting = ref(false);
const geminiTestResult = ref<any | null>(null);
const errorsList = ref<any[]>([]);
const errorsPage = ref(1);
const errorsLastPage = ref(1);
const errorsTotal = ref(0);

// Intégrité
const loadingIntegrity = ref(false);
const integrityChecks = ref<any[]>([]);
const selectedCheck = ref<any | null>(null);
const selectedSample = ref<any[]>([]);
const loadingSample = ref(false);

// Journal
const loadingAudit = ref(false);
const auditList = ref<any[]>([]);
const auditPage = ref(1);
const auditLastPage = ref(1);
const auditTotal = ref(0);
const auditFilters = ref({
  from: '',
  to: '',
  user_id: '',
  action: '',
  module: '',
});

// Maintenance
const maintenanceEnabled = ref(false);
const maintenanceMessage = ref('');
const backupDate = ref('');
const savingMaintenance = ref(false);
const savingBackup = ref(false);
const showConfirmMaintenance = ref(false);

// Centres
const loadingCenters = ref(false);
const centersList = ref<any[]>([]);
const showCreateCenterModal = ref(false);
const creatingCenter = ref(false);
const createCenterError = ref('');
const centerToToggle = ref<any | null>(null);
const togglingCenter = ref(false);
const centerForm = ref({
  name: '',
  city: '',
  phone: '',
  address: '',
  director_name: '',
  director_email: '',
  director_phone: '',
  director_password: '',
});

function handleKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    selectedCheck.value = null;
    showConfirmMaintenance.value = false;
    showCreateCenterModal.value = false;
    centerToToggle.value = null;
  }
}

function selectTab(tab: DevTab) {
  activeTab.value = tab;
  errorMessage.value = '';
  successMessage.value = '';
  if (tab === 'health' && !health.value) {
    loadHealth();
    loadErrors(1);
  } else if (tab === 'integrity' && integrityChecks.value.length === 0) {
    loadIntegrity();
  } else if (tab === 'audit' && auditList.value.length === 0) {
    loadAudit(1);
  } else if (tab === 'maintenance') {
    loadMaintenance();
  } else if (tab === 'centers') {
    loadCenters();
  } else if (tab === 'users') {
    loadUsers();
    if (centersList.value.length === 0) {
      loadCenters();
    }
  }
}

function statusBadgeClass(status: string): string {
  if (status === 'ok') return 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
  if (status === 'warning') return 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
  return 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200';
}

function statusLabel(status: string): string {
  if (status === 'ok') return 'OK';
  if (status === 'warning') return 'Avertissement';
  return 'Erreur';
}

function severityBadgeClass(severity: string): string {
  if (severity === 'high') return 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200';
  if (severity === 'medium') return 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
  return 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700 border border-gray-200';
}

function severityLabel(severity: string): string {
  if (severity === 'high') return 'Haute';
  if (severity === 'medium') return 'Moyenne';
  return 'Faible';
}

function formatDate(val?: string | null): string {
  if (!val) return '—';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleString('fr-FR');
}

async function loadHealth() {
  loadingHealth.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get('/api/dev/health');
    health.value = res.data;
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger l\'état de santé du système.';
  } finally {
    loadingHealth.value = false;
  }
}

async function runGeminiTest() {
  geminiTesting.value = true;
  geminiTestResult.value = null;
  errorMessage.value = '';
  try {
    const res = await api.post('/api/dev/health/gemini-test');
    geminiTestResult.value = res.data;
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Échec du test Gemini.';
  } finally {
    geminiTesting.value = false;
  }
}

async function loadErrors(page = 1) {
  try {
    const res = await api.get('/api/dev/errors', { params: { page } });
    errorsList.value = Array.isArray(res.data?.data) ? res.data.data : [];
    errorsPage.value = res.data?.current_page ?? 1;
    errorsLastPage.value = res.data?.last_page ?? 1;
    errorsTotal.value = res.data?.total ?? 0;
  } catch {
    // Non-blocking
  }
}

async function loadIntegrity() {
  loadingIntegrity.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get('/api/dev/integrity');
    integrityChecks.value = Array.isArray(res.data?.checks) ? res.data.checks : [];
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger les contrôles d\'intégrité.';
  } finally {
    loadingIntegrity.value = false;
  }
}

async function openIntegritySample(check: any) {
  selectedCheck.value = check;
  selectedSample.value = [];
  loadingSample.value = true;
  try {
    const res = await api.get(`/api/dev/integrity/${check.id}`);
    selectedSample.value = Array.isArray(res.data?.sample) ? res.data.sample : [];
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger l\'échantillon.';
  } finally {
    loadingSample.value = false;
  }
}

async function loadAudit(page = 1) {
  loadingAudit.value = true;
  errorMessage.value = '';
  try {
    const params: Record<string, any> = { page };
    if (auditFilters.value.from) params.from = auditFilters.value.from;
    if (auditFilters.value.to) params.to = auditFilters.value.to;
    if (auditFilters.value.user_id) params.user_id = auditFilters.value.user_id;
    if (auditFilters.value.action) params.action = auditFilters.value.action;
    if (auditFilters.value.module) params.module = auditFilters.value.module;

    const res = await api.get('/api/dev/audit', { params });
    auditList.value = Array.isArray(res.data?.data) ? res.data.data : [];
    auditPage.value = res.data?.current_page ?? 1;
    auditLastPage.value = res.data?.last_page ?? 1;
    auditTotal.value = res.data?.total ?? 0;
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger le journal d\'audit.';
  } finally {
    loadingAudit.value = false;
  }
}

function resetAuditFilters() {
  auditFilters.value = { from: '', to: '', user_id: '', action: '', module: '' };
  loadAudit(1);
}

async function loadMaintenance() {
  errorMessage.value = '';
  try {
    const res = await api.get('/api/dev/maintenance');
    maintenanceEnabled.value = Boolean(res.data?.maintenance?.enabled);
    maintenanceMessage.value = res.data?.maintenance?.message || '';
    backupDate.value = res.data?.last_backup_at || '';
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger l\'état de maintenance.';
  }
}

function onToggleMaintenanceClick() {
  if (!maintenanceEnabled.value) {
    // Activation requires mandatory confirmation modal
    showConfirmMaintenance.value = true;
  } else {
    applyMaintenance(false);
  }
}

async function applyMaintenance(enabled: boolean) {
  savingMaintenance.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await api.put('/api/dev/maintenance', {
      enabled,
      message: maintenanceMessage.value || null,
    });
    maintenanceEnabled.value = Boolean(res.data?.maintenance?.enabled);
    successMessage.value = res.data?.message || (enabled ? 'Mode maintenance activé.' : 'Mode maintenance désactivé.');
    showConfirmMaintenance.value = false;
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de modifier le mode maintenance.';
  } finally {
    savingMaintenance.value = false;
  }
}

async function saveMaintenanceMessageOnly() {
  await applyMaintenance(maintenanceEnabled.value);
}

async function saveBackupDate() {
  if (!backupDate.value) return;
  savingBackup.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await api.put('/api/dev/backup-date', { date: backupDate.value });
    successMessage.value = res.data?.message || 'Date de sauvegarde enregistrée.';
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible d\'enregistrer la date de sauvegarde.';
  } finally {
    savingBackup.value = false;
  }
}

async function loadCenters() {
  loadingCenters.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get('/api/dev/centers');
    centersList.value = Array.isArray(res.data?.data) ? res.data.data : [];
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger la liste des centres.';
  } finally {
    loadingCenters.value = false;
  }
}

function openCreateCenterModal() {
  createCenterError.value = '';
  centerForm.value = {
    name: '',
    city: '',
    phone: '',
    address: '',
    director_name: '',
    director_email: '',
    director_phone: '',
    director_password: '',
  };
  showCreateCenterModal.value = true;
}

function generateDirectorPassword() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
  let pwd = '';
  const values = new Uint32Array(12);
  window.crypto.getRandomValues(values);
  for (let i = 0; i < values.length; i++) {
    pwd += chars[values[i] % chars.length];
  }
  centerForm.value.director_password = pwd;
}

async function submitCreateCenter() {
  creatingCenter.value = true;
  createCenterError.value = '';
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await api.post('/api/dev/centers', {
      name: centerForm.value.name,
      city: centerForm.value.city || null,
      phone: centerForm.value.phone || null,
      address: centerForm.value.address || null,
      director_name: centerForm.value.director_name,
      director_email: centerForm.value.director_email,
      director_phone: centerForm.value.director_phone || null,
      director_password: centerForm.value.director_password,
    });
    showCreateCenterModal.value = false;
    successMessage.value = res.data?.message || 'Centre et compte directeur créés avec succès.';
    await loadCenters();
  } catch (err: any) {
    createCenterError.value = err.response?.data?.message || 'Impossible de créer le centre.';
  } finally {
    creatingCenter.value = false;
  }
}

function askToggleCenterStatus(center: any) {
  centerToToggle.value = center;
}

async function confirmToggleCenterStatus() {
  if (!centerToToggle.value) return;
  const target = centerToToggle.value;
  togglingCenter.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const nextStatus = !target.is_active;
    await api.patch(`/api/dev/centers/${target.id}`, { is_active: nextStatus });
    successMessage.value = nextStatus
      ? `Le centre ${target.name} a été réactivé.`
      : `Le centre ${target.name} a été suspendu.`;
    centerToToggle.value = null;
    await loadCenters();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de modifier le statut du centre.';
  } finally {
    togglingCenter.value = false;
  }
}

const editingCenter = ref<any | null>(null);
const updatingCenter = ref(false);
const editCenterForm = ref({
  name: '',
  city: '',
  address: '',
  phone: '',
  logo_url: '',
  subscription_ends_at: '',
});

const centerToDelete = ref<any | null>(null);
const deletingCenter = ref(false);

function startEditCenter(center: any) {
  editingCenter.value = center;
  editCenterForm.value = {
    name: center.name || '',
    city: center.city || '',
    address: center.address || '',
    phone: center.phone || '',
    logo_url: center.logo_url || '',
    subscription_ends_at: center.subscription_ends_at ? String(center.subscription_ends_at).slice(0, 10) : '',
  };
}

async function updateCenter() {
  if (!editingCenter.value) return;
  updatingCenter.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const payload: Record<string, any> = {
      name: editCenterForm.value.name.trim(),
      city: editCenterForm.value.city.trim() || null,
      address: editCenterForm.value.address.trim() || null,
      phone: editCenterForm.value.phone.trim() || null,
      logo_url: editCenterForm.value.logo_url.trim() || null,
      subscription_ends_at: editCenterForm.value.subscription_ends_at || null,
    };
    const res = await api.patch(`/api/dev/centers/${editingCenter.value.id}`, payload);
    successMessage.value = res.data?.message || 'Centre mis à jour avec succès.';
    editingCenter.value = null;
    await loadCenters();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de modifier ce centre.';
  } finally {
    updatingCenter.value = false;
  }
}

async function confirmDeleteCenter() {
  if (!centerToDelete.value) return;
  deletingCenter.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await api.delete(`/api/dev/centers/${centerToDelete.value.id}`);
    successMessage.value = res.data?.message || 'Centre supprimé avec succès.';
    if (editingCenter.value?.id === centerToDelete.value.id) {
      editingCenter.value = null;
    }
    centerToDelete.value = null;
    await loadCenters();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de supprimer ce centre.';
  } finally {
    deletingCenter.value = false;
  }
}

// Accès & Emails (Gmail / comptes) — CRUD complet
const loadingUsers = ref(false);
const usersList = ref<any[]>([]);
const usersSearch = ref('');
const usersRoleFilter = ref('');
const showCreateUserForm = ref(false);
const creatingUser = ref(false);
const newUserForm = ref({
  name: '',
  email: '',
  role: 'director',
  center_id: '' as string | number,
  phone: '',
  password: '',
});

const editingUser = ref<any | null>(null);
const updatingUser = ref(false);
const editUserForm = ref({
  name: '',
  email: '',
  role: 'director',
  center_id: '' as string | number,
  phone: '',
  password: '',
});

const userToDelete = ref<any | null>(null);
const deletingUser = ref(false);

async function loadUsers() {
  loadingUsers.value = true;
  errorMessage.value = '';
  try {
    const params: Record<string, string> = {};
    if (usersSearch.value.trim()) params.search = usersSearch.value.trim();
    if (usersRoleFilter.value) params.role = usersRoleFilter.value;
    const res = await api.get('/api/dev/users', { params });
    usersList.value = Array.isArray(res.data?.data) ? res.data.data : [];
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de charger la liste des accès.';
  } finally {
    loadingUsers.value = false;
  }
}

function startEditUser(user: any) {
  showCreateUserForm.value = false;
  editingUser.value = user;
  editUserForm.value = {
    name: user.name || '',
    email: user.email || '',
    role: user.role || 'director',
    center_id: user.center_id ?? '',
    phone: user.phone || '',
    password: '',
  };
}

function cancelEditUser() {
  editingUser.value = null;
}

async function updateUser() {
  if (!editingUser.value) return;
  updatingUser.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const payload: Record<string, any> = {
      name: editUserForm.value.name.trim(),
      email: editUserForm.value.email.trim(),
      role: editUserForm.value.role,
      phone: editUserForm.value.phone.trim() || null,
      center_id: editUserForm.value.role === 'developer' ? null : Number(editUserForm.value.center_id),
    };
    if (editUserForm.value.password) {
      payload.password = editUserForm.value.password;
    }
    const res = await api.patch(`/api/dev/users/${editingUser.value.id}`, payload);
    successMessage.value = res.data?.message || 'Compte mis à jour avec succès.';
    editingUser.value = null;
    await loadUsers();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de modifier ce compte.';
  } finally {
    updatingUser.value = false;
  }
}

async function confirmDeleteUser() {
  if (!userToDelete.value) return;
  deletingUser.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const res = await api.delete(`/api/dev/users/${userToDelete.value.id}`);
    successMessage.value = res.data?.message || 'Compte supprimé avec succès.';
    if (editingUser.value?.id === userToDelete.value.id) {
      editingUser.value = null;
    }
    userToDelete.value = null;
    await loadUsers();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de supprimer ce compte.';
  } finally {
    deletingUser.value = false;
  }
}

async function createUser() {
  creatingUser.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const payload: Record<string, any> = {
      name: newUserForm.value.name.trim(),
      email: newUserForm.value.email.trim(),
      role: newUserForm.value.role,
      phone: newUserForm.value.phone.trim() || null,
    };
    if (newUserForm.value.role !== 'developer') {
      payload.center_id = Number(newUserForm.value.center_id);
    }
    if (newUserForm.value.password) {
      payload.password = newUserForm.value.password;
    }
    const res = await api.post('/api/dev/users', payload);
    successMessage.value = res.data?.message || 'Email autorisé avec succès.';
    newUserForm.value = { name: '', email: '', role: 'director', center_id: '', phone: '', password: '' };
    showCreateUserForm.value = false;
    await loadUsers();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible d\'ajouter cet email.';
  } finally {
    creatingUser.value = false;
  }
}

async function toggleUserStatus(user: any) {
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const nextStatus = !user.is_active;
    await api.patch(`/api/dev/users/${user.id}`, { is_active: nextStatus });
    successMessage.value = nextStatus
      ? `Le compte ${user.email} a été réactivé.`
      : `Le compte ${user.email} a été désactivé.`;
    await loadUsers();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Impossible de modifier le statut de ce compte.';
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
  loadHealth();
  loadErrors(1);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
});
</script>
