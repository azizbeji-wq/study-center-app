<?php

namespace App\Http\Controllers\Api\Dev;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Center;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DevCenterController extends Controller
{
    /**
     * GET /api/dev/centers
     * Liste des centres avec compteurs et informations du directeur.
     */
    public function index(): JsonResponse
    {
        $centers = Center::query()
            ->with(['director:id,center_id,name,email,phone,is_active'])
            ->withCount(['users', 'students', 'teachers'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Center $center) {
                return [
                    'id' => $center->id,
                    'name' => $center->name,
                    'slug' => $center->slug,
                    'city' => $center->city,
                    'address' => $center->address,
                    'phone' => $center->phone,
                    'logo_url' => $center->logo_url,
                    'is_active' => (bool) $center->is_active,
                    'subscription_ends_at' => $center->subscription_ends_at?->toISOString(),
                    'created_at' => $center->created_at?->toISOString(),
                    'users_count' => (int) $center->users_count,
                    'students_count' => (int) $center->students_count,
                    'teachers_count' => (int) $center->teachers_count,
                    'director' => $center->director ? [
                        'id' => $center->director->id,
                        'name' => $center->director->name,
                        'email' => $center->director->email,
                        'phone' => $center->director->phone,
                        'is_active' => (bool) $center->director->is_active,
                    ] : null,
                ];
            });

        return response()->json([
            'data' => $centers,
        ]);
    }

    /**
     * POST /api/dev/centers
     * Transaction atomique : crée le centre + son compte directeur.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:40',
            'logo_url' => 'nullable|url|max:500',
            'is_active' => 'sometimes|boolean',
            'subscription_ends_at' => 'nullable|date',

            'director_name' => 'required|string|max:255',
            'director_email' => 'required|email|max:255|unique:users,email',
            'director_phone' => 'nullable|string|max:40',
            'director_password' => 'required|string|min:8|max:128',
        ], [
            'name.required' => 'Le nom du centre est obligatoire.',
            'director_name.required' => 'Le nom du directeur est obligatoire.',
            'director_email.required' => 'L\'email du directeur est obligatoire.',
            'director_email.email' => 'Veuillez saisir une adresse email valide.',
            'director_email.unique' => 'Cette adresse email est déjà utilisée.',
            'director_password.required' => 'Le mot de passe initial est obligatoire.',
            'director_password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ]);

        [$center, $director] = DB::transaction(function () use ($validated) {
            $baseSlug = Str::slug($validated['name']);
            if ($baseSlug === '') {
                $baseSlug = 'centre';
            }

            $slug = $baseSlug;
            $suffix = 2;
            while (Center::withTrashed()->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $center = Center::create([
                'name' => trim($validated['name']),
                'slug' => $slug,
                'city' => $validated['city'] ?? null,
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'logo_url' => $validated['logo_url'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'subscription_ends_at' => $validated['subscription_ends_at'] ?? null,
            ]);

            $director = User::create([
                'center_id' => $center->id,
                'name' => trim($validated['director_name']),
                'email' => strtolower(trim($validated['director_email'])),
                'phone' => $validated['director_phone'] ?? null,
                'password' => Hash::make($validated['director_password']),
                'role' => 'director',
                'is_active' => true,
            ]);

            return [$center, $director];
        });

        ActivityLog::record(
            $request->user(),
            'account',
            'center_created',
            "Création du centre {$center->name} avec directeur {$director->name}",
            ['center_id' => $center->id, 'director_id' => $director->id],
            $request->ip()
        );

        return response()->json([
            'message' => 'Centre et compte directeur créés avec succès.',
            'center' => $center,
            'director' => [
                'id' => $director->id,
                'center_id' => $director->center_id,
                'name' => $director->name,
                'email' => $director->email,
                'phone' => $director->phone,
                'role' => $director->role,
                'is_active' => (bool) $director->is_active,
            ],
        ], 201);
    }

    /**
     * PATCH /api/dev/centers/{center}
     * Mettre à jour les infos du centre ou basculer is_active / subscription_ends_at.
     */
    public function update(Request $request, Center $center): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'city' => 'sometimes|nullable|string|max:255',
            'address' => 'sometimes|nullable|string|max:500',
            'phone' => 'sometimes|nullable|string|max:40',
            'logo_url' => 'sometimes|nullable|url|max:500',
            'is_active' => 'sometimes|boolean',
            'subscription_ends_at' => 'sometimes|nullable|date',
        ], [
            'name.required' => 'Le nom du centre ne peut pas être vide.',
        ]);

        $center->update($validated);

        ActivityLog::record(
            $request->user(),
            'account',
            'center_updated',
            "Mise à jour du centre {$center->name}",
            ['center_id' => $center->id, 'changes' => array_keys($validated)],
            $request->ip()
        );

        return response()->json([
            'message' => 'Centre mis à jour avec succès.',
            'center' => $center->fresh()->load('director:id,center_id,name,email,phone,is_active'),
        ]);
    }

    /**
     * DELETE /api/dev/centers/{center}
     * Supprime (soft delete) un centre depuis le Support technique.
     */
    public function destroy(Request $request, Center $center): JsonResponse
    {
        $centerId = $center->id;
        $centerName = $center->name;

        $center->update(['is_active' => false]);
        $center->delete();

        ActivityLog::record(
            $request->user(),
            'account',
            'center_deleted',
            "Suppression du centre {$centerName} depuis le Support technique",
            ['center_id' => $centerId],
            $request->ip()
        );

        return response()->json([
            'message' => "Le centre {$centerName} a été supprimé avec succès.",
        ]);
    }
}
