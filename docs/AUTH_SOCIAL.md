# Authentification sociale (Google & Facebook)

## Principe & politique « pas d'inscription libre »
- **Aucun compte n'est créé automatiquement** par la connexion sociale.
- Seuls les comptes préalablement créés par la Direction (`director`) peuvent se connecter via Google ou Facebook.
- Le **rôle et les permissions** proviennent toujours de la base de données (`users.role`), jamais du fournisseur externe.
- Les comptes désactivés (`is_active = false`) et les comptes **`developer` (Support technique)** sont strictement interdits de connexion sociale (HTTP `403`).
- Le flux historique **e-mail + mot de passe + code à 6 chiffres par e-mail** reste inchangé.
- La connexion sociale délivre le **même jeton Sanctum** et applique exactement la même durée de session que `verifyCode` (via `AuthController::issueSanctumSessionResponse`).

## Fonctionnement
1. **Google (Identity Services — ID token)**
   - Le backend vérifie la signature RS256, l'émetteur (`accounts.google.com`), l'expiration, l'audience (`GOOGLE_CLIENT_ID`) et `email_verified = true` via `firebase/php-jwt` et les clés publiques Google (`JWKS`).
   - Recherche d'abord dans `social_accounts` (`provider = 'google'`, `provider_user_id = sub`).
   - Sinon, rapproche par e-mail **uniquement** si Google confirme `email_verified = true`, puis crée le lien `social_accounts`.
   - Si aucun compte existant ne correspond : HTTP `403`.
2. **Facebook (SDK JS — Access Token)**
   - Le backend valide le jeton via l'API Graph `debug_token` (`is_valid = true` et `app_id = FACEBOOK_APP_ID`), puis lit `/me?fields=id,name,email`.
   - **Jamais de rapprochement automatique par e-mail pour Facebook.** Un compte doit déjà être lié dans `social_accounts`.
   - L'utilisateur se connecte d'abord par e-mail + mot de passe + code, puis lie son compte Facebook dans **Mon compte → Connexions liées**.

## Variables d'environnement (noms uniquement)
À définir dans l'environnement backend (ex. Render) sans jamais les commiter :
- `GOOGLE_CLIENT_ID`
- `FACEBOOK_APP_ID`
- `FACEBOOK_APP_SECRET`

Si une variable manque, le fournisseur est automatiquement désactivé (`enabled: false`) dans `GET /api/auth/providers` et le bouton correspondant n'apparaît pas sur la page de connexion.

## Configuration Google Cloud Console
1. Créer un projet dans Google Cloud Console.
2. Configurer l'écran de consentement OAuth (nom de l'application, e-mail de support, domaines autorisés).
3. Créer un identifiant **OAuth 2.0 Client ID** de type **Application Web**.
4. Ajouter les **Origines JavaScript autorisées** (ex. URL de production frontend et `http://localhost:5173` en développement).
5. Copier le **Client ID** dans la variable `GOOGLE_CLIENT_ID` sur Render.

## Configuration Meta for Developers (Facebook)
1. Créer une application dans Meta for Developers (cas d'usage **Authentification / Facebook Login**).
2. Activer **Facebook Login** et renseigner les domaines autorisés du frontend.
3. En production, basculer l'application en mode **Live** (avec URL de politique de confidentialité).
4. Copier l'**App ID** dans `FACEBOOK_APP_ID` et l'**App Secret** dans `FACEBOOK_APP_SECRET` sur Render.

## Préparer un compte pour qu'un employé utilise Google
1. Le Directeur ouvre **Gestion du Compte & Accès → Équipe & Personnel**.
2. Il crée le compte de l'employé avec son **adresse Gmail / Google Workspace exacte** et lui attribue son rôle et ses permissions.
3. L'employé peut ensuite cliquer sur **« Continuer avec Google »** sur la page de connexion : le backend vérifie le jeton, rapproche l'adresse vérifiée, crée automatiquement le lien `social_accounts` et ouvre sa session.
4. Pour Facebook, l'employé doit d'abord se connecter une première fois avec **e-mail + mot de passe + code e-mail**, puis cliquer sur **Lier** en face de Facebook dans **Mon compte → Connexions liées**.
