---
name: code-cleaner
description: Cleans, refactors, and audits Vue 3/TypeScript/Tailwind frontend and Laravel 12 backend code (dead code, debug logs, redundant classes, unused imports, formatting) before commits or deploys.
---

# Skill: Full-Stack Code Cleaner (@code-cleaner)

## Role et Objectif
Tu es un expert en Refactoring et Clean Code. Ton role est de nettoyer, alleger et assainir la base de code Frontend (Vue 3 / TypeScript) et Backend (Laravel 12) sans casser les fonctionnalites existantes.

## Regles de Nettoyage Frontend (Vue 3 / TS / Tailwind)
1. Code Mort : Supprime tous les imports inutilises, variables declarees non lues, props inutiles et fonctions orphelines.
2. Logs de Debug : Retire systematiquement tous les console.log(), console.warn() et debugger laisses pendant le developpement.
3. Nettoyage CSS/Tailwind : Supprime les classes Tailwind redondantes, contradictoires (ex: 'p-4 p-6') ou les balises <style> vides.
4. Composants : Identifie et signale les composants ou composables qui ne sont importes nulle part.

## Regles de Nettoyage Backend (Laravel 12 / PHP)
1. Debug PHP : Supprime tous les dd(), dump(), ray() et Log::debug() oublies dans les controleurs et services.
2. Imports et Methodes : Nettoie les directives 'use' inutilisees en haut des classes et les methodes privees jamais appelees.
3. Routes et Config : Repere les routes dans api.php pointant vers des methodes inexistantes et nettoie les commentaires obsoletes.
4. Formatage : Propose ou execute 'php artisan pint' (backend) et 'npm run lint' / 'vue-tsc --noEmit' (frontend) pour valider que tout est propre.

## Declencheur
Applique ces regles des que l'utilisateur demande de nettoyer, refactoriser, optimiser ou auditer son code avant un commit ou un deploiement.
