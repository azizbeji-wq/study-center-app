## Description

Résumez brièvement l'objectif de cette pull request et les changements apportés.

## Liste de contrôle

- [ ] **Tests** : les tests backend (`php artisan test`) et frontend (`npm run test:unit`) passent, et de nouveaux tests couvrent le changement.
- [ ] **Contrôle de rôle serveur** : chaque nouvel endpoint ou action sensible vérifie l'authentification (`auth:sanctum`), le rôle et l'appartenance des ressources côté serveur.
- [ ] **Migration réversible** : toute nouvelle migration implémente `up()` et `down()` proprement (sans perte de données involontaire).
- [ ] **Test des 3 rôles** : le comportement a été vérifié pour les 3 rôles (**directeur**, **secrétaire**, **enseignant**) ainsi que pour un utilisateur non connecté (`401`).
- [ ] **Documentation** : la documentation (`README.md`, `docs/DEVOPS.md`, commentaires API) a été mise à jour si nécessaire.

## Notes complémentaires

Ajoutez ici les éventuelles variables d'environnement ajoutées (noms uniquement, jamais de valeurs secrètes) ou les captures d'écran.
