<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SocialAccessRequestController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\DaycareController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\SchoolController;
use App\Http\Controllers\Api\SchoolCalendarController;
use App\Http\Controllers\Api\AiAssistantController;
use App\Http\Controllers\Api\SubjectController; // Phase 1A
use App\Http\Controllers\Api\TeacherPortalController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\GuideController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\SessionNoteController;
use App\Http\Controllers\Api\ScheduleRequestController;
use App\Http\Controllers\Api\ParentContactController;
use App\Http\Controllers\Api\Dev\DevAuditController;
use App\Http\Controllers\Api\Dev\DevCenterController;
use App\Http\Controllers\Api\Dev\DevUserController;
use App\Http\Controllers\Api\Dev\DevHealthController;
use App\Http\Controllers\Api\Dev\DevIntegrityController;
use App\Http\Controllers\Api\Dev\DevMaintenanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route publique : vérification de santé (Health Check)
|--------------------------------------------------------------------------
*/
Route::get('/health', HealthController::class);

// État public de maintenance (aucune autre information exposée)
Route::get('/system/status', [DevMaintenanceController::class, 'publicStatus'])->middleware('throttle:60,1');

/*
|--------------------------------------------------------------------------
| Routes publiques : connexion + vérification code e-mail (limitée)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/login/verify', [AuthController::class, 'verifyCode'])->middleware('throttle:10,1');
Route::post('/login/resend', [AuthController::class, 'resendCode'])->middleware('throttle:5,1');

// Connexion sociale (Google & Facebook) + demande d'accès Facebook
Route::get('/auth/providers', [SocialAuthController::class, 'providers'])->middleware('throttle:60,1');
Route::post('/auth/google', [SocialAuthController::class, 'google'])->middleware('throttle:10,1');
Route::post('/auth/facebook', [SocialAuthController::class, 'facebook'])->middleware('throttle:10,1');
Route::post('/auth/social/request-access', [SocialAuthController::class, 'requestAccess'])->middleware('throttle:10,1');

/*
|--------------------------------------------------------------------------
| DIRECTEUR + SECRETAIRE (connexion obligatoire)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Liaison / déliaison de comptes sociaux (Google / Facebook)
    Route::get('/auth/links', [SocialAuthController::class, 'links']);
    Route::post('/auth/link/{provider}', [SocialAuthController::class, 'link'])->middleware('throttle:10,1');
    Route::delete('/auth/link/{provider}', [SocialAuthController::class, 'unlink']);

    // Toutes les routes métier sont interdites au rôle 'developer' (aucun héritage de permissions)
    Route::middleware('role:director,secretary,teacher')->group(function () {

    // Recherche globale sécurisée (Élèves, Enseignants)
    Route::get('/search', [SearchController::class, 'search']);

    // Guide d'utilisation — progression par utilisateur (3 routes)
    Route::get('/guide/progress', [GuideController::class, 'progress']);
    Route::post('/guide/progress/{key}', [GuideController::class, 'markDone']);
    Route::delete('/guide/progress/{key}', [GuideController::class, 'markUndone']);

    // Comptes rendus de séance (lecture : directeur, secrétaire, enseignant du groupe ; écriture : enseignant du groupe uniquement)
    Route::get('/session-notes', [SessionNoteController::class, 'show']);
    Route::put('/session-notes', [SessionNoteController::class, 'upsert']);

    // Demandes d'empêchement enseignant (POST : enseignant pour ses groupes ; GET : ses demandes ou toutes pour staff ; PATCH : directeur/secrétaire)
    Route::get('/schedule-requests', [ScheduleRequestController::class, 'index']);
    Route::post('/schedule-requests', [ScheduleRequestController::class, 'store']);
    Route::patch('/schedule-requests/{id}', [ScheduleRequestController::class, 'decide']);

    // Profil utilisateur & Changement de mot de passe (Directeur & Secrétaire)
    Route::get('/profile', [UserController::class, 'profile']);
    Route::put('/profile', [UserController::class, 'updateProfile']);
    Route::put('/profile/password', [UserController::class, 'updatePassword']);

    // Chatbot Assistant IA Gemini (accessible à tous les utilisateurs connectés, limité à 20 requêtes/minute)
    Route::post('/ai/ask', [AiAssistantController::class, 'ask'])->middleware('throttle:20,1');
    Route::post('/ai/chat', [AiAssistantController::class, 'ask'])->middleware('throttle:20,1');

    Route::get('/stats', [DashboardController::class, 'index']);

    Route::apiResource('teachers', TeacherController::class)->except(['destroy']);

    // Gestion élèves, garderie et paiements (Directeur & Secrétaire uniquement)
    Route::middleware('role:director,secretary')->group(function () {
        Route::apiResource('students', StudentController::class)->except(['destroy']);
        Route::apiResource('daycare', DaycareController::class)->except(['destroy']);

        // Soldes a regler (calcules : seances par enseignant, mois de garderie)
        Route::get('/payment-dues', [PaymentController::class, 'dues']);

        // Extraits de gestion de paiements (Directeur uniquement)
        Route::get('/payments/extract-teachers', [PaymentController::class, 'extractTeachers']);
        Route::get('/payments/extract-students', [PaymentController::class, 'extractStudents']);

        Route::apiResource('payments', PaymentController::class)->except(['destroy']);
    });

    // Groupes pédagogiques & Rattachement dynamique d'élèves
    Route::post('/groups/{group}/students', [GroupController::class, 'attachStudent']);
    Route::delete('/groups/{group}/students/{student}', [GroupController::class, 'detachStudent']);
    Route::apiResource('groups', GroupController::class);

    Route::apiResource('schedules', ScheduleController::class);

    // Matieres : consultation publique au personnel connecté
    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::get('/subjects/{subject}', [SubjectController::class, 'show']);

    Route::get('/attendances/summary/{studentId}', [\App\Http\Controllers\Api\AttendanceController::class, 'studentSummary']);
    Route::post('/attendances/batch', [\App\Http\Controllers\Api\AttendanceController::class, 'batch']);
    Route::apiResource('attendances', \App\Http\Controllers\Api\AttendanceController::class)->except(['destroy']);

    /*
    |----------------------------------------------------------------------
    | Ecoles primaires
    |----------------------------------------------------------------------
    */
    Route::get('/schools', [SchoolController::class, 'index']);
    Route::post('/schools', [SchoolController::class, 'store']);
    Route::put('/schools/{school}', [SchoolController::class, 'update']);
    Route::delete('/schools/{school}', [SchoolController::class, 'destroy']);
    Route::get('/schools/{school}/classes', [SchoolController::class, 'classes']);

    /*
    |----------------------------------------------------------------------
    | Emplois du temps importes (PDF / JPG / PNG)
    |----------------------------------------------------------------------
    */
    Route::get('/school-calendar-imports', [SchoolCalendarController::class, 'index']);
    Route::post('/school-calendar-imports', [SchoolCalendarController::class, 'store']);
    Route::get('/school-calendar-imports/{id}/file', [SchoolCalendarController::class, 'file']);
    Route::post('/school-calendar-imports/{id}', [SchoolCalendarController::class, 'update']);
    Route::delete('/school-calendar-imports/{id}', [SchoolCalendarController::class, 'destroy']);

    /*
    |----------------------------------------------------------------------
    | ACTIONS SOUMISES À PERMISSIONS GRANULAIRES (OU DIRECTEUR)
    |----------------------------------------------------------------------
    */
    // 1. Suppression définitive d'enregistrements (Permission 'can_delete')
    Route::middleware('permission:can_delete')->group(function () {
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);
        Route::middleware('role:director,secretary')->group(function () {
            Route::delete('/students/{student}', [StudentController::class, 'destroy']);
            Route::delete('/daycare/{daycare}', [DaycareController::class, 'destroy']);
            Route::delete('/payments/{payment}', [PaymentController::class, 'destroy']);
        });
        Route::delete('/attendances/{attendance}', [\App\Http\Controllers\Api\AttendanceController::class, 'destroy']);
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);
    });

    // 2. Module Comptabilité & Finance Avancée (Permission 'reports')
    Route::middleware('permission:reports')->group(function () {
        Route::get('/accounting/summary', [\App\Http\Controllers\Api\AccountingController::class, 'summary']);
        Route::get('/accounting/expenses', [\App\Http\Controllers\Api\AccountingController::class, 'expenses']);
        Route::post('/accounting/expenses', [\App\Http\Controllers\Api\AccountingController::class, 'storeExpense']);
        Route::put('/accounting/expenses/{id}', [\App\Http\Controllers\Api\AccountingController::class, 'updateExpense']);
        Route::delete('/accounting/expenses/{id}', [\App\Http\Controllers\Api\AccountingController::class, 'destroyExpense']);
        Route::post('/accounting/expenses/generate-recurring', [\App\Http\Controllers\Api\AccountingController::class, 'generateRecurringExpenses']);
        Route::get('/accounting/audit-logs', [\App\Http\Controllers\Api\AccountingController::class, 'auditLogs']);
        Route::get('/accounting/closings', [\App\Http\Controllers\Api\AccountingController::class, 'closings']);
        Route::post('/accounting/close-month', [\App\Http\Controllers\Api\AccountingController::class, 'closeMonth']);
        Route::post('/accounting/reopen-month', [\App\Http\Controllers\Api\AccountingController::class, 'reopenMonth']);
        Route::get('/accounting/teachers/{id}/payslip', [\App\Http\Controllers\Api\AccountingController::class, 'teacherPayslip']);
    });

    // 3. Gestion exclusive de la Direction & Équipe (Rôle 'director' strict)
    Route::middleware('role:director')->group(function () {
        Route::post('/teachers/{id}/toggle-payout', [TeacherController::class, 'togglePayout']);
        Route::post('/subjects', [SubjectController::class, 'store']);
        Route::put('/subjects/{subject}', [SubjectController::class, 'update']);

        // Gestion des comptes & Personnel (Réservé au Directeur)
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);

        // Demandes d'accès Facebook / social (Directeur du centre uniquement)
        Route::get('/social-access-requests', [SocialAccessRequestController::class, 'index']);
        Route::post('/social-access-requests/{socialAccessRequest}/approve', [SocialAccessRequestController::class, 'approve']);
        Route::post('/social-access-requests/{socialAccessRequest}/reject', [SocialAccessRequestController::class, 'reject']);
    });

    // Élèves absents / en retard de la dernière séance (enseignant connecté uniquement, sans données de paiement)
    Route::get('/teacher/last-session-absences', [ParentContactController::class, 'lastSessionAbsences']);

    /*
    |----------------------------------------------------------------------
    | 4. PORTAIL ENSEIGNANT (Rôle 'teacher', 'director' ou 'secretary')
    |----------------------------------------------------------------------
    */
    Route::middleware('role:teacher,director,secretary')->prefix('teacher')->group(function () {
        Route::get('/profile', [TeacherPortalController::class, 'profile']);
        Route::get('/schedule', [TeacherPortalController::class, 'schedule']);
        Route::get('/groups', [TeacherPortalController::class, 'groups']);
        Route::get('/groups/{group}/students', [TeacherPortalController::class, 'groupStudents']);
        Route::post('/attendance/batch', [TeacherPortalController::class, 'batchAttendance']);
        Route::get('/attendances', [TeacherPortalController::class, 'attendances']);
    });

    }); // fin role:director,secretary,teacher
});

/*
|--------------------------------------------------------------------------
| ESPACE SUPPORT TECHNIQUE (Rôle 'developer' strict, IP allowlist, 30 req/min)
|--------------------------------------------------------------------------
*/
Route::prefix('dev')
    ->middleware(['dev.ip', 'dev.session', 'auth:sanctum', 'role:developer', 'throttle:30,1'])
    ->group(function () {
        Route::get('/health', [DevHealthController::class, 'health']);
        Route::post('/health/gemini-test', [DevHealthController::class, 'testGemini']);
        Route::get('/errors', [DevHealthController::class, 'errors']);

        Route::get('/integrity', [DevIntegrityController::class, 'index']);
        Route::get('/integrity/{checkId}', [DevIntegrityController::class, 'show']);

        Route::get('/audit', [DevAuditController::class, 'index']);

        Route::get('/maintenance', [DevMaintenanceController::class, 'show']);
        Route::put('/maintenance', [DevMaintenanceController::class, 'update']);
        Route::put('/backup-date', [DevMaintenanceController::class, 'updateBackupDate']);

        Route::get('/centers', [DevCenterController::class, 'index']);
        Route::post('/centers', [DevCenterController::class, 'store']);
        Route::patch('/centers/{center}', [DevCenterController::class, 'update']);
        Route::delete('/centers/{center}', [DevCenterController::class, 'destroy']);

        Route::get('/users', [DevUserController::class, 'index']);
        Route::post('/users', [DevUserController::class, 'store']);
        Route::patch('/users/{user}', [DevUserController::class, 'update']);
        Route::delete('/users/{user}', [DevUserController::class, 'destroy']);
    });