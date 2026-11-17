import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';

export default function Annales({ eleve, epreuves, classe, school, error, searched }) {
    const [matricule, setMatricule] = useState(searched || '');

    const handleSearch = (e) => {
        e.preventDefault();
        if (matricule.trim()) {
            router.get(route('visitor.annales', matricule.trim().toUpperCase()));
        }
    };

    const sequenceLabel = (seq) => {
        const labels = { 1: 'Séq. 1', 2: 'Séq. 2', 3: 'Séq. 3', 4: 'Séq. 4', 5: 'Séq. 5', 6: 'Séq. 6' };
        return labels[seq] || `Séq. ${seq}`;
    };

    const trimestreLabel = (t) => {
        const labels = { 1: '1ᵉʳ Trimestre', 2: '2ᵉ Trimestre', 3: '3ᵉ Trimestre' };
        return labels[t] || `Trim. ${t}`;
    };

    return (
        <>
            <Head title="Annales des Épreuves — MOCAS" />

            {/* Header public */}
            <div className="min-h-screen bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-900">
                {/* Nav */}
                <nav className="border-b border-white/10 bg-white/5 backdrop-blur-sm">
                    <div className="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between">
                        <Link href={route('welcome')} className="flex items-center gap-2 text-white font-black text-lg tracking-tight">
                            <span className="text-2xl">📚</span>
                            <span>MOCAS</span>
                            <span className="text-xs font-normal text-white/50 hidden sm:inline">· Annales</span>
                        </Link>
                        <div className="flex gap-3">
                            <Link href={route('visitor.schools')} className="text-xs text-white/70 hover:text-white transition-colors">
                                Établissements
                            </Link>
                            <Link href={route('login')} className="text-xs bg-white/10 hover:bg-white/20 text-white px-3 py-1.5 rounded-lg transition-colors">
                                Connexion
                            </Link>
                        </div>
                    </div>
                </nav>

                {/* Hero */}
                <div className="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-8">
                    <div className="text-center mb-10">
                        <span className="inline-block px-3 py-1 rounded-full bg-blue-500/20 text-blue-300 text-xs font-bold mb-4 border border-blue-500/30">
                            🏛️ ANNALES DES ÉPREUVES
                        </span>
                        <h1 className="text-3xl sm:text-4xl font-black text-white mb-3 tracking-tight">
                            Accédez aux sujets d'examen
                        </h1>
                        <p className="text-white/60 text-sm sm:text-base max-w-lg mx-auto">
                            Entrez le matricule d'un élève pour consulter toutes les épreuves officielles validées de sa classe.
                        </p>
                    </div>

                    {/* Formulaire de recherche */}
                    <div className="max-w-lg mx-auto">
                        <form onSubmit={handleSearch} className="flex gap-2">
                            <input
                                type="text"
                                value={matricule}
                                onChange={(e) => setMatricule(e.target.value.toUpperCase())}
                                placeholder="Ex: CM202401234"
                                className="flex-1 px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:ring-2 focus:ring-blue-400 text-sm font-mono font-bold tracking-widest"
                                autoFocus
                            />
                            <button
                                type="submit"
                                className="px-6 py-3 rounded-xl bg-blue-500 hover:bg-blue-400 text-white font-black text-sm transition-colors shadow-lg shadow-blue-500/30"
                            >
                                Chercher
                            </button>
                        </form>

                        {error && (
                            <div className="mt-4 p-4 rounded-xl bg-red-500/20 border border-red-500/40 text-red-200 text-sm text-center">
                                ⚠️ {error}
                            </div>
                        )}
                    </div>
                </div>

                {/* Résultats */}
                {eleve && (
                    <div className="max-w-6xl mx-auto px-4 sm:px-6 pb-16">
                        {/* Infos élève / classe */}
                        <div className="bg-white/5 border border-white/10 rounded-2xl p-5 mb-8 backdrop-blur-sm">
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div>
                                    <p className="text-white/50 text-xs mb-1">Classe identifiée</p>
                                    <h2 className="text-white font-black text-xl sm:text-2xl">
                                        {classe?.nom || '—'}
                                    </h2>
                                    {school && (
                                        <p className="text-white/60 text-sm mt-0.5">
                                            {school.name}
                                            {school.ville ? ` · ${school.ville}` : ''}
                                        </p>
                                    )}
                                </div>
                                <div className="bg-blue-500/20 border border-blue-500/30 rounded-xl px-4 py-2 text-center">
                                    <p className="text-blue-300 text-xs font-bold">MATRICULE</p>
                                    <p className="text-white font-black font-mono tracking-widest">{eleve.MATRICULE}</p>
                                </div>
                            </div>
                        </div>

                        {/* Épreuves par matière */}
                        {epreuves.length === 0 ? (
                            <div className="text-center py-16">
                                <div className="text-5xl mb-4">📭</div>
                                <h3 className="text-white font-bold text-lg mb-2">Aucune épreuve disponible</h3>
                                <p className="text-white/50 text-sm">Aucune épreuve validée n'est encore disponible pour cette classe.</p>
                            </div>
                        ) : (
                            <div className="space-y-6">
                                {epreuves.map((groupe) => (
                                    <div key={groupe.matiere.id} className="bg-white/5 border border-white/10 rounded-2xl overflow-hidden backdrop-blur-sm">
                                        {/* En-tête matière */}
                                        <div className="px-5 py-4 border-b border-white/10 flex items-center gap-3">
                                            <span className="w-8 h-8 rounded-lg bg-indigo-500/30 flex items-center justify-center text-indigo-300 font-black text-sm flex-shrink-0">
                                                📖
                                            </span>
                                            <div>
                                                <h3 className="text-white font-black text-base">{groupe.matiere.nom}</h3>
                                                <p className="text-white/40 text-xs">Coefficient {groupe.matiere.coef} · {groupe.epreuves.length} épreuve(s)</p>
                                            </div>
                                        </div>

                                        {/* Liste des épreuves */}
                                        <div className="divide-y divide-white/5">
                                            {groupe.epreuves.map((ep) => (
                                                <div key={ep.id} className="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                                    <div className="flex items-start gap-3 min-w-0">
                                                        <span className="mt-0.5 w-6 h-6 rounded-full bg-emerald-500/20 flex items-center justify-center text-emerald-400 text-xs flex-shrink-0 font-bold">
                                                            {ep.sequence}
                                                        </span>
                                                        <div className="min-w-0">
                                                            <p className="text-white font-semibold text-sm truncate">{ep.titre}</p>
                                                            <div className="flex flex-wrap gap-2 mt-1">
                                                                <span className="text-xs text-white/40">{sequenceLabel(ep.sequence)}</span>
                                                                <span className="text-white/20">·</span>
                                                                <span className="text-xs text-white/40">{trimestreLabel(ep.trimestre)}</span>
                                                                {ep.duree && (
                                                                    <>
                                                                        <span className="text-white/20">·</span>
                                                                        <span className="text-xs text-white/40">⏱ {ep.duree}</span>
                                                                    </>
                                                                )}
                                                                <span className="text-white/20">·</span>
                                                                <span className="text-xs text-white/40">{ep.total_points} pts</span>
                                                            </div>
                                                            {ep.teacher && (
                                                                <p className="text-xs text-white/30 mt-0.5">Par {ep.teacher.name}</p>
                                                            )}
                                                        </div>
                                                    </div>
                                                    <a
                                                        href={route('visitor.annales.pdf', { matricule: eleve.MATRICULE, epreuve_id: ep.id })}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-500/20 hover:bg-blue-500/40 border border-blue-500/30 text-blue-300 hover:text-blue-200 text-xs font-bold transition-all flex-shrink-0"
                                                    >
                                                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                                        </svg>
                                                        Sujet PDF
                                                    </a>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {/* Info légale */}
                        <p className="text-center text-white/25 text-xs mt-10">
                            🔒 Les corrigés-types sont confidentiels et réservés au personnel enseignant.
                        </p>
                    </div>
                )}

                {/* Footer */}
                <div className="border-t border-white/5 py-6 text-center">
                    <p className="text-white/25 text-xs">
                        © {new Date().getFullYear()} MOCAS · Plateforme de gestion scolaire · 
                        <a href="tel:+237679543584" className="hover:text-white/50 ml-1">679 54 35 84</a>
                    </p>
                </div>
            </div>
        </>
    );
}
