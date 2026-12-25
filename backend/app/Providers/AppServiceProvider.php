<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\DaycareChild;
use App\Models\Expense;
use App\Models\MonthlyClosing;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentSubjectEnrollment;
use App\Models\Teacher;
use App\Services\CenterCache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('social.verifier.google', \App\Services\SocialAuth\GoogleIdentityVerifier::class);
        $this->app->bind('social.verifier.facebook', \App\Services\SocialAuth\FacebookIdentityVerifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $centerScopedModels = [
            Student::class,
            Payment::class,
            Attendance::class,
            Expense::class,
            Teacher::class,
            DaycareChild::class,
            MonthlyClosing::class,
        ];

        foreach ($centerScopedModels as $modelClass) {
            $invalidate = function ($model) {
                CenterCache::invalidate($model->center_id ?? null);
            };

            $modelClass::saved($invalidate);
            $modelClass::deleted($invalidate);

            if (method_exists($modelClass, 'restored')) {
                $modelClass::restored($invalidate);
            }
        }

        $invalidateEnrollment = function (StudentSubjectEnrollment $enrollment) {
            $centerId = $enrollment->relationLoaded('student')
                ? $enrollment->student?->center_id
                : Student::withoutGlobalScopes()->whereKey($enrollment->student_id)->value('center_id');

            CenterCache::invalidate($centerId);
        };

        StudentSubjectEnrollment::saved($invalidateEnrollment);
        StudentSubjectEnrollment::deleted($invalidateEnrollment);
    }
}
