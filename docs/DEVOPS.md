# Guide DevOps — Study Center App

Ce document décrit les pratiques de développement, d'intégration continue, de déploiement et d'exploitation de **Study Center App** (`backend/` Laravel 12 + `frontend/` Vue 3 / Vite / TypeScript).

---

## 1. Flux de branches

- **`main`** : branche de production stable, déployée automatiquement sur Render. **Aucune modification directe** : tout passe par Pull Request (PR).
- **Branches de travail** :
  - `feat/<sujet>` : nouvelles fonctionnalités (ex. `feat/actions-enseignant`).
  - `fix/<sujet>` : corrections de bugs.
  - `chore/<sujet>` : maintenance, CI/CD, outillage, dépendances.
- **Convention de commits** : messages concis au format `type(portée): description`.
- **Revue** : une PR par fonctionnalité ou lot cohérent, en suivant la liste de contrôle de `.github/pull_request_template.md`.

---

## 2. Vérifications obligatoires (CI)

À chaque `push` ou `pull_request` vers `main`, le workflow `.github/workflows/ci.yml` exécute trois jobs :

1. **`backend`** (`backend/`, PHP 8.3) : `composer install`, copie de `.env.example`, `php artisan key:generate`, puis `php artisan test` (SQLite `:memory:`).
2. **`frontend`** (`frontend/`, Node 20) : `npm ci`, `npm run test:unit` (Vitest non interactif), puis `npm run build`.
3. **`secrets`** : analyse de l'historique et des commits avec `gitleaks` afin de bloquer toute fuite de secret.

La fusion dans `main` est conditionnée au succès de ces 3 jobs et à la vérification de la checklist PR :
- Tests unitaires / Feature ajoutés et verts.
- Contrôle de rôle et d'appartenance côté serveur (`auth:sanctum`).
- Migrations réversibles (`up()` / `down()`).
- Vérification des 3 rôles (**directeur**, **secrétaire**, **enseignant**) et du rejet non connecté (`401`).
- Documentation mise à jour si nécessaire.

Les mises à jour de dépendances (`npm`, `composer`, `github-actions`) sont proposées chaque semaine par `.github/dependabot.yml`.

---

## 3. Déploiement (Render)

La configuration d'infrastructure réside dans `render.yaml` :

- **API Backend (`study-center-api`)** : service web Docker (`rootDir: backend`).
  - Sonde de santé : `GET /up` (`healthCheckPath: /up`).
  - Journaux envoyés vers la sortie standard (`LOG_CHANNEL=stderr`) pour consultation dans Render Logs.
  - `APP_DEBUG=false` en production.
  - `entrypoint.sh` exécute `php artisan migrate --force` à chaque démarrage.
  - `RUN_SEEDERS=false` par défaut en production : les seeders ne sont exécutés que si `RUN_SEEDERS=true` (local / staging).
- **Frontend (`study-center-client`)** : site statique (`rootDir: frontend`).
  - Build : `npm install && npx vite build`.
  - Publication : `dist/` avec réécriture SPA `/* -> /index.html`.

---

## 4. Retour arrière (Rollback)

### Application (Render)
1. Ouvrir le service concerné dans le tableau de bord Render (`study-center-api` ou `study-center-client`).
2. Aller dans l'onglet **Events** / **Deploys**.
3. Sélectionner le dernier déploiement stable connu et déclencher **Rollback to this deploy**.
4. Vérifier `GET /up` sur l'API et les parcours critiques côté client (connexion, appel, paiements).

### Base de données
- Toute migration ajoutée doit être réversible (`down()`).
- En cas d'incident après migration, restaurer d'abord l'application compatible ou exécuter un rollback ciblé (`php artisan migrate:rollback --step=1`) uniquement après vérification de l'impact sur les données.
- Préférer les migrations additives (ajouter une colonne nullable avant de déprécier l'ancienne) pour permettre un rollback applicatif sans perte.

---

## 5. Sauvegardes

- **Base de production (TiDB Cloud)** :
  - Activer et vérifier les sauvegardes automatiques quotidiennes dans la console TiDB Cloud.
  - Avant toute migration destructive ou opération de maintenance majeure, déclencher un instantané manuel.
- **Vérification de restauration** :
  - Tester périodiquement la restauration d'une sauvegarde dans un environnement de staging isolé (jamais en production).
  - Vérifier le nombre de lignes sur les tables critiques (`users`, `students`, `teachers`, `groups`, `payments`, `attendances`).

---

## 6. Variables d'environnement (noms uniquement)

Aucune valeur secrète ne doit jamais être écrite dans Git.

### Backend (`study-center-api`)
- `APP_NAME`
- `APP_ENV`
- `APP_DEBUG`
- `APP_KEY` *(secret — `sync: false` sur Render)*
- `LOG_CHANNEL`
- `RUN_SEEDERS`
- `DB_CONNECTION`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD` *(secret — `sync: false` sur Render)*
- `DB_SSL_MODE`
- `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT`
- `MYSQL_ATTR_SSL_CA`
- `GEMINI_API_KEY` *(secret — `sync: false` sur Render)*

### Frontend (`study-center-client`)
- `VITE_API_URL`

---

## 7. Procédure de publication d'une version

1. Vérifier que toutes les PR incluses sont validées et que la CI (`backend`, `frontend`, `secrets`) est verte.
2. Si des secrets ont été exposés ou renouvelés, les faire tourner dans Render (`APP_KEY`, `DB_PASSWORD`, `GEMINI_API_KEY`) avant déploiement.
3. S'assurer qu'un point de sauvegarde base de données est disponible si la version contient des migrations.
4. Fusionner la PR dans `main` (déclenche le déploiement automatique Render).
5. Créer un tag Git sémantique (ex. `v1.2.0`) sur le commit de `main` publié.
6. Contrôler post-déploiement :
   - `GET /up` répond `200`.
   - Les logs Render (`stderr`) ne contiennent pas d'erreurs critiques.
   - Vérification rapide des accès selon les 3 rôles (directeur, secrétaire, enseignant).

---

## 8. Créer le premier directeur et nettoyer les comptes de démo

Avant toute intervention sur la base de production :
- **Déclencher un instantané (snapshot) TiDB Cloud.**
- Ne jamais écrire de mot de passe dans Git, dans un script versionné, ni dans un historique de terminal partagé.

### Dans le Shell Render (`study-center-api`)
1. Créer le compte Directeur avec une vraie adresse e-mail :
   ```bash
   php artisan account:create director
   ```
   *(Au besoin : `php artisan account:create secretary` ou `php artisan account:create teacher`. Le rôle `developer` reste géré par `php artisan dev:create-account`.)*
2. Vérifier en **simulation** les comptes de démonstration (`@studycenter.com`) :
   ```bash
   php artisan account:deactivate-demo
   ```
3. Désactiver les comptes de démonstration et révoquer leurs jetons (sans supprimer aucune ligne) :
   ```bash
   php artisan account:deactivate-demo --apply
   ```

### En local avec des variables d'environnement temporaires
Si vous ne disposez pas du shell Render, vous pouvez définir temporairement `DB_*` uniquement pour la session courante (ne jamais modifier `.env` ni commiter ces valeurs), exécuter les commandes ci-dessus, puis fermer le terminal immédiatement pour effacer les variables et l'historique.

