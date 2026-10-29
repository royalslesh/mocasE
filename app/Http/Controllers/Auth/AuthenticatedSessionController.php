<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');

        // Récupérer tous les comptes associés à cet email avec leur établissement
        $candidates = User::with('school')->where('email', $email)->get();

        $validUsers = $candidates->filter(function ($user) use ($password) {
            return Hash::check($password, $user->password);
        });

        if ($validUsers->isEmpty()) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($request->throttleKey());

        // Si l'utilisateur appartient à plusieurs établissements avec cet email
        if ($validUsers->count() > 1) {
            $request->session()->put('multi_school_candidates', $validUsers->pluck('id')->toArray());
            $request->session()->put('multi_school_remember', (bool) $request->boolean('remember'));

            return redirect()->route('auth.select_school');
        }

        // Un seul compte trouvé : connexion directe
        $user = $validUsers->first();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectForUser($user);
    }

    /**
     * Afficher le sélecteur d'établissement si plusieurs comptes existent
     */
    public function selectSchool(Request $request): Response|RedirectResponse
    {
        $candidateIds = $request->session()->get('multi_school_candidates', []);
        if (empty($candidateIds)) {
            return redirect()->route('login');
        }

        $accounts = User::with('school')->whereIn('id', $candidateIds)->get()->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'email' => $u->email,
                'school' => $u->school ? [
                    'id' => $u->school->id,
                    'name' => $u->school->name,
                    'city' => $u->school->city,
                    'logo_path' => $u->school->logo_path ? asset('storage/' . $u->school->logo_path) : null,
                    'code' => $u->school->code,
                ] : null,
            ];
        });

        return Inertia::render('Auth/SelectSchool', [
            'accounts' => $accounts,
        ]);
    }

    /**
     * Confirmer le choix d'établissement et connecter l'utilisateur
     */
    public function confirmSchool(Request $request): RedirectResponse
    {
        $candidateIds = $request->session()->get('multi_school_candidates', []);
        if (empty($candidateIds)) {
            return redirect()->route('login');
        }

        $request->validate([
            'user_id' => ['required', 'integer', function ($attr, $value, $fail) use ($candidateIds) {
                if (!in_array((int) $value, array_map('intval', $candidateIds))) {
                    $fail('Établissement non valide pour ce compte.');
                }
            }],
        ]);

        $remember = (bool) $request->session()->get('multi_school_remember', false);
        $user = User::with('school')->findOrFail($request->input('user_id'));

        $request->session()->forget(['multi_school_candidates', 'multi_school_remember']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return $this->redirectForUser($user);
    }

    /**
     * Basculer instantanément d'établissement pour un enseignant multi-écoles connecté
     */
    public function switchSchool(Request $request, int $userId): RedirectResponse
    {
        $currentUser = Auth::user();
        if (!$currentUser) {
            return redirect()->route('login');
        }

        $targetUser = User::with('school')->findOrFail($userId);

        // Sécurité : l'email doit être strictement identique
        if (strtolower(trim($targetUser->email)) !== strtolower(trim($currentUser->email))) {
            abort(403, 'Action non autorisée : compte non lié.');
        }

        Auth::login($targetUser, true);
        $request->session()->regenerate();

        $schoolName = $targetUser->school ? $targetUser->school->name : 'Établissement';
        return redirect()->route('dashboard')->with('success', "Vous êtes maintenant connecté à {$schoolName}.");
    }

    /**
     * Redirection appropriée selon le rôle
     */
    protected function redirectForUser(User $user): RedirectResponse
    {
        if ($user->role === 'super_admin') {
            return redirect()->intended(route('superadmin.schools.index', absolute: false));
        } elseif ($user->role === 'visiteur') {
            return redirect()->intended(route('visitor.schools', absolute: false));
        }

        // Staff (Proviseur, Censeur, Enseignant, etc.) -> Dashboard
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
