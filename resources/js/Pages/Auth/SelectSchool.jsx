import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

export default function SelectSchool({ accounts = [] }) {
    const { post, processing } = useForm({
        user_id: null,
    });

    const handleSelectSchool = (userId) => {
        post(route('auth.confirm_school', { user_id: userId }));
    };

    const getRoleLabel = (role) => {
        switch (role) {
            case 'proviseur': return 'Chef d\'Établissement';
            case 'censeur': return 'Censeur des Études';
            case 'surveillant_general': return 'Surveillant Général';
            case 'enseignant': return 'Professeur / Enseignant';
            case 'comptable': return 'Intendant / Comptable';
            default: return role ? role.toUpperCase() : 'Personnel';
        }
    };

    return (
        <div className="min-h-screen bg-gradient-to-br from-slate-900 via-slate-950 to-slate-900 flex items-center justify-center p-4 sm:p-6 text-slate-100">
            <Head title="Choisir un Établissement — mocasE" />

            <div className="w-full max-w-2xl bg-white/5 backdrop-blur-xl border border-white/10 rounded-3xl p-6 sm:p-10 shadow-2xl relative overflow-hidden">
                {/* Subtle decorative glow */}
                <div className="absolute -top-24 -right-24 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none" />
                <div className="absolute -bottom-24 -left-24 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl pointer-events-none" />

                {/* Header */}
                <div className="text-center mb-8 relative z-10">
                    <div className="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 mb-4 shadow-inner">
                        <svg className="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <h1 className="text-2xl sm:text-3xl font-black tracking-tight text-white">
                        Sélection de l'Établissement
                    </h1>
                    <p className="mt-2 text-sm text-slate-400 max-w-md mx-auto">
                        Votre adresse e-mail est affiliée à plusieurs établissements scolaires. Choisissez l'espace dans lequel vous souhaitez travailler.
                    </p>
                </div>

                {/* School List */}
                <div className="space-y-3 relative z-10">
                    {accounts.map((acc) => {
                        const school = acc.school || {};
                        const initials = (school.name || 'EC')
                            .split(' ')
                            .filter(Boolean)
                            .slice(0, 2)
                            .map((word) => word[0])
                            .join('')
                            .toUpperCase();

                        return (
                            <button
                                key={acc.id}
                                type="button"
                                disabled={processing}
                                onClick={() => handleSelectSchool(acc.id)}
                                className="w-full text-left p-4 sm:p-5 rounded-2xl bg-white/[0.03] hover:bg-white/[0.08] active:bg-white/[0.12] border border-white/10 hover:border-emerald-500/40 transition-all duration-200 group flex items-center justify-between gap-4 cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                                <div className="flex items-center gap-4 min-w-0">
                                    {/* Logo / Monogram */}
                                    <div className="w-13 h-13 rounded-2xl bg-slate-800 border border-white/10 flex items-center justify-center overflow-hidden shrink-0 group-hover:scale-105 transition-transform duration-200">
                                        {school.logo_path ? (
                                            <img
                                                src={school.logo_path}
                                                alt={school.name}
                                                className="w-full h-full object-cover"
                                            />
                                        ) : (
                                            <span className="text-sm font-black text-emerald-400 tracking-wider">
                                                {initials}
                                            </span>
                                        )}
                                    </div>

                                    {/* School & User Details */}
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2 flex-wrap">
                                            <h3 className="font-bold text-base text-white truncate group-hover:text-emerald-400 transition-colors">
                                                {school.name || 'Établissement scolaire'}
                                            </h3>
                                            {school.code && (
                                                <span className="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-white/10 text-slate-300">
                                                    {school.code}
                                                </span>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-2 text-xs text-slate-400 mt-1 flex-wrap">
                                            {school.city && (
                                                <span className="flex items-center gap-1">
                                                    <svg className="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    {school.city}
                                                </span>
                                            )}
                                            <span className="text-slate-600">•</span>
                                            <span className="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-300 font-semibold text-[11px]">
                                                {getRoleLabel(acc.role)}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {/* Arrow Action */}
                                <div className="shrink-0 flex items-center justify-center w-10 h-10 rounded-xl bg-white/5 group-hover:bg-emerald-500 group-hover:text-slate-950 text-slate-400 transition-all duration-200">
                                    <svg className="w-5 h-5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </div>
                            </button>
                        );
                    })}
                </div>

                {/* Back to Login link */}
                <div className="mt-8 pt-6 border-t border-white/10 text-center relative z-10">
                    <Link
                        href={route('login')}
                        className="text-xs font-semibold text-slate-400 hover:text-white transition-colors inline-flex items-center gap-2"
                    >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Se connecter avec un autre compte
                    </Link>
                </div>
            </div>
        </div>
    );
}
