<?php

namespace App\Models\Concerns;

use App\Models\Center;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCenter
{
    public static function bootBelongsToCenter(): void
    {
        static::addGlobalScope('center', function (Builder $builder) {
            if (!auth()->hasUser()) {
                return;
            }

            $user = auth()->user();
            if (!$user || $user->role === 'developer' || $user->center_id === null) {
                return;
            }

            $builder->where(
                $builder->getModel()->getTable() . '.center_id',
                $user->center_id
            );
        });

        static::creating(function (Model $model) {
            if (!empty($model->center_id)) {
                return;
            }

            if (auth()->hasUser()) {
                $user = auth()->user();
                if ($user && $user->center_id !== null) {
                    $model->center_id = $user->center_id;
                }
            }
        });
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }
}
