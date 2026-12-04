<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'school_id' => $request->user()->school_id,
                    'status' => $request->user()->status,
                ] : null,
            ],
            'mocas_access' => function () use ($request) {
                $user = $request->user();
                if (!$user) {
                    return ['mode' => 'public', 'can_use_advanced' => false, 'expires_at' => null, 'days_remaining' => null];
                }
                $school = null;
                if ($user->school_id) {
                    $school = \App\Models\School::find($user->school_id);
                } elseif (session('active_school_id')) {
                    $school = \App\Models\School::find(session('active_school_id'));
                }
                return app(\App\Services\MocasAccessService::class)->resolveAccess($user, $school);
            },
            'linked_schools' => function () use ($request) {
                $user = $request->user();
                if (!$user || !$user->email || $user->role === 'super_admin') {
                    return [];
                }
                return \App\Models\User::with('school')
                    ->where('email', $user->email)
                    ->where('id', '!=', $user->id)
                    ->get()
                    ->map(function ($u) {
                        return [
                            'id' => $u->id,
                            'role' => $u->role,
                            'school_name' => $u->school?->name ?? 'Établissement',
                            'school_city' => $u->school?->city,
                            'school_logo' => $u->school?->logo_path ? asset('storage/' . $u->school->logo_path) : null,
                        ];
                    });
            },
            'active_school_id' => session('active_school_id'),
            'school_cycle' => function () use ($request) {
                $school = null;
                if (session('active_school_id')) {
                    $school = \App\Models\School::find(session('active_school_id'));
                } elseif (session('active_school_name')) {
                    $school = \App\Models\School::where('name', session('active_school_name'))->first();
                } elseif ($request->user() && $request->user()->school_id) {
                    $school = \App\Models\School::find($request->user()->school_id);
                }
                return \App\Services\EducationCycleService::detectCycle(null, $school);
            },
            'school_name' => function () use ($request) {
                if (session('active_school_name')) {
                    return session('active_school_name');
                }
                if ($request->user() && $request->user()->school_id) {
                    return \App\Models\School::find($request->user()->school_id)?->name ?? 'SLASH MOCAS';
                }
                return \App\Models\SchoolSetting::where('key', 'school_name')->value('value') ?? 'SLASH MOCAS';
            },
            'theme_color' => function () use ($request) {
                // If super admin is "managing" a school, use that school's theme
                if (session('active_school_name')) {
                    $school = \App\Models\School::where('name', session('active_school_name'))->first();
                    return $school?->theme_color ?? 'emerald';
                }
                // If user is staff/student, use their school theme
                if ($request->user() && $request->user()->school_id) {
                    return \App\Models\School::find($request->user()->school_id)?->theme_color ?? 'emerald';
                }
                return 'emerald';
            },
            'school_logo' => function () use ($request) {
                if (session('active_school_name')) {
                    $school = \App\Models\School::where('name', session('active_school_name'))->first();
                    return $school?->logo_path ? asset('storage/' . $school->logo_path) : null;
                }
                if ($request->user() && $request->user()->school_id) {
                    $school = \App\Models\School::find($request->user()->school_id);
                    return $school?->logo_path ? asset('storage/' . $school->logo_path) : null;
                }
                return null;
            },
            'ziggy' => fn() => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'flash' => [
                'success'         => fn() => $request->session()->get('success'),
                'error'           => fn() => $request->session()->get('error'),
                'warning'         => fn() => $request->session()->get('warning'),
                'info'            => fn() => $request->session()->get('info'),
                'import_errors'   => fn() => $request->session()->get('import_errors'),
                'import_warnings' => fn() => $request->session()->get('import_warnings'),
            ],
            'mocas_unread_count' => function () use ($request) {
                $user = $request->user();
                if ($user) {
                    try {
                        $school = null;
                        if ($user->school_id) {
                            $school = \App\Models\School::find($user->school_id);
                        } elseif (session('active_school_id')) {
                            $school = \App\Models\School::find(session('active_school_id'));
                        }

                        $notifService = app(\App\Services\MocasNotificationService::class);

                        // Détection automatique en temps réel à chaque navigation si école active
                        if ($school) {
                            if ($user->role === 'enseignant') {
                                $notifService->checkMissingGradesForTeacher($user, $school, 1);
                            } elseif (in_array($user->role, ['proviseur', 'censeur', 'super_admin'])) {
                                $notifService->checkSchoolMissingGradesForDirectors($school, 1);
                            }
                        }

                        return $notifService->countUnread($user);
                    } catch (\Throwable $e) {
                        return 0;
                    }
                }
                return 0;
            },
        ];
    }
}
