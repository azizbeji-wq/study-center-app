<?php

namespace App\Http\Controllers\Api\Dev;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DevUserController extends Controller
{
    /**
     * GET /api/dev/users
     * Liste des comptes utilisateurs autorisés (tous centres confondus).
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::withoutGlobalScope('center')
            ->with(['center:id,name', 'socialAccounts:id,user_id,provider,email'])
            ->orderByDesc('created_at');

        if ($role = trim((string) $request->query('role', ''))) {
            $query->where('role', $role);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $like = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }

        $users = $query->limit(200)->get()->map(function (User $user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'center_id' => $user->center_id,
                'center_name' => $user->center?->name,
                'has_google_link' => $user->socialAccounts->contains('provider', 'google'),
                'created_at' => $user->created_at?->toISOString(),
            ];
        });

        return response()->json([
            'data' => $users,
        ]);
    }

    /**
     * POST /api/dev/users
     * Ajoute un compte email (Gmail ou autre) pour accéder à l'application.
     * Si aucun mot de passe n'est fourni, un mot de passe aléatoire fort est généré
     * (utile pour les comptes connectés uniquement via Google / Gmail).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:40',
            'role' => ['required', Rule::in(['developer', 'director', 'secretary', 'teacher'])],
            'center_id' => [
                Rule::requiredIf(fn () => $request->input('role') !== 'developer'),
                'nullable',
                'integer',
                'exists:centers,id',
            ],
            'password' => 'nullable|string|min:8|max:128',
            'is_active' => 'sometimes|boolean',
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'email.unique' => 'Cette adresse email est déjà enregistrée.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.in' => 'Le rôle sélectionné est invalide.',
            'center_id.required' => 'Le centre est obligatoire pour ce rôle.',
            'center_id.exists' => 'Le centre sélectionné est introuvable.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ]);

        $plainPassword = ! empty($validated['password'])
            ? $validated['password']
            : Str::random(32);

        $permissions = in_array($validated['role'], ['secretary', 'teacher'], true)
            ? User::defaultPersonnelPermissions()
            : null;

        $user = User::withoutGlobalScope('center')->create([
            'center_id' => $validated['role'] === 'developer' ? null : ($validated['center_id'] ?? null),
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($plainPassword),
            'role' => $validated['role'],
            'permissions' => $permissions,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        ActivityLog::record(
            $request->user(),
            'account',
            'dev_user_created',
            "Ajout de l'accès {$user->email} (rôle : {$user->role}) depuis le Support technique",
            ['created_user_id' => $user->id, 'role' => $user->role, 'center_id' => $user->center_id],
            $request->ip()
        );

        return response()->json([
            'message' => 'Compte ajouté avec succès. L\'utilisateur peut maintenant se connecter avec son email (ou via Google si c\'est une adresse Gmail).',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'center_id' => $user->center_id,
                'center_name' => $user->center?->name,
                'has_google_link' => false,
                'created_at' => $user->created_at?->toISOString(),
            ],
        ], 201);
    }

    /**
     * PATCH /api/dev/users/{user}
     * Met à jour un compte (nom, email, téléphone, rôle, centre, mot de passe optionnel, statut actif).
     */
    public function update(Request $request, int $userId): JsonResponse
    {
        $user = User::withoutGlobalScope('center')->findOrFail($userId);

        $targetRole = $request->input('role', $user->role);

        $validated = $request->validate([
            'is_active' => 'sometimes|boolean',
            'role' => ['sometimes', Rule::in(['developer', 'director', 'secretary', 'teacher'])],
            'center_id' => [
                Rule::requiredIf(fn () => $targetRole !== 'developer' && $request->has('role')),
                'sometimes',
                'nullable',
                'integer',
                'exists:centers,id',
            ],
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => 'sometimes|nullable|string|max:40',
            'password' => 'sometimes|nullable|string|min:8|max:128',
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'email.unique' => 'Cette adresse email est déjà enregistrée.',
            'role.in' => 'Le rôle sélectionné est invalide.',
            'center_id.required' => 'Le centre est obligatoire pour ce rôle.',
            'center_id.exists' => 'Le centre sélectionné est introuvable.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ]);

        if (isset($validated['is_active']) && ! $validated['is_active'] && $user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas désactiver votre propre compte.',
            ], 422);
        }

        if (isset($validated['role']) && $validated['role'] !== 'developer' && $user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas retirer le rôle developer de votre propre compte.',
            ], 422);
        }

        $data = $validated;
        if (array_key_exists('name', $data)) {
            $data['name'] = trim($data['name']);
        }
        if (array_key_exists('email', $data)) {
            $data['email'] = strtolower(trim($data['email']));
        }
        if (isset($data['role']) && $data['role'] === 'developer') {
            $data['center_id'] = null;
        }
        if (array_key_exists('password', $data)) {
            if (! empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }
        }

        $user->update($data);

        ActivityLog::record(
            $request->user(),
            'account',
            'dev_user_updated',
            "Mise à jour de l'accès {$user->email} depuis le Support technique",
            ['updated_user_id' => $user->id, 'changes' => array_values(array_diff(array_keys($data), ['password']))],
            $request->ip()
        );

        return response()->json([
            'message' => 'Compte mis à jour avec succès.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'center_id' => $user->center_id,
                'center_name' => $user->center?->name,
                'has_google_link' => $user->socialAccounts()->where('provider', 'google')->exists(),
                'created_at' => $user->created_at?->toISOString(),
            ],
        ]);
    }

    /**
     * DELETE /api/dev/users/{user}
     * Supprime définitivement un compte utilisateur depuis le Support technique.
     */
    public function destroy(Request $request, int $userId): JsonResponse
    {
        $user = User::withoutGlobalScope('center')->findOrFail($userId);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas supprimer votre propre compte.',
            ], 422);
        }

        $email = $user->email;
        $role = $user->role;

        $user->tokens()->delete();
        $user->socialAccounts()->delete();
        $user->delete();

        ActivityLog::record(
            $request->user(),
            'account',
            'dev_user_deleted',
            "Suppression de l'accès {$email} (rôle : {$role}) depuis le Support technique",
            ['deleted_user_id' => $userId, 'role' => $role],
            $request->ip()
        );

        return response()->json([
            'message' => "Le compte {$email} a été supprimé avec succès.",
        ]);
    }
}
