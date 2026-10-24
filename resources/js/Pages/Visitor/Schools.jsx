import React, { useState, useMemo, useRef } from 'react';
import { Link, Head } from '@inertiajs/react';
import GuestLayout from '@/Layouts/GuestLayout';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

// Couleurs d'accent subtiles et modernes
const THEME_ACCENTS = {
    emerald: { color: '#10b981', bg: 'bg-emerald-50 dark:bg-emerald-950/30', text: 'text-emerald-700 dark:text-emerald-300', dot: 'bg-emerald-500' },
    blue:    { color: '#3b82f6', bg: 'bg-blue-50 dark:bg-blue-950/30', text: 'text-blue-700 dark:text-blue-300', dot: 'bg-blue-500' },
    indigo:  { color: '#6366f1', bg: 'bg-indigo-50 dark:bg-indigo-950/30', text: 'text-indigo-700 dark:text-indigo-300', dot: 'bg-indigo-500' },
    purple:  { color: '#a855f7', bg: 'bg-purple-50 dark:bg-purple-950/30', text: 'text-purple-700 dark:text-purple-300', dot: 'bg-purple-500' },
    rose:    { color: '#f43f5e', bg: 'bg-rose-50 dark:bg-rose-950/30', text: 'text-rose-700 dark:text-rose-300', dot: 'bg-rose-500' },
    amber:   { color: '#f59e0b', bg: 'bg-amber-50 dark:bg-amber-950/30', text: 'text-amber-700 dark:text-amber-300', dot: 'bg-amber-500' },
    slate:   { color: '#475569', bg: 'bg-slate-100 dark:bg-slate-800/40', text: 'text-slate-700 dark:text-slate-300', dot: 'bg-slate-500' },
    orange:  { color: '#f97316', bg: 'bg-orange-50 dark:bg-orange-950/30', text: 'text-orange-700 dark:text-orange-300', dot: 'bg-orange-500' },
    cyan:    { color: '#06b6d4', bg: 'bg-cyan-50 dark:bg-cyan-950/30', text: 'text-cyan-700 dark:text-cyan-300', dot: 'bg-cyan-500' },
    teal:    { color: '#14b8a6', bg: 'bg-teal-50 dark:bg-teal-950/30', text: 'text-teal-700 dark:text-teal-300', dot: 'bg-teal-500' },
};

// Carte d'établissement moderne, aérée et épurée (Subtle 3D Hover)
function ModernSchoolCard({ school }) {
    const cardRef = useRef(null);
    const [tilt, setTilt] = useState({ x: 0, y: 0 });
    const [isHovered, setIsHovered] = useState(false);

    const accent = THEME_ACCENTS[school.theme_color] || THEME_ACCENTS.emerald;

    const handleMouseMove = (e) => {
        if (!cardRef.current) return;
        const rect = cardRef.current.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width - 0.5;
        const y = (e.clientY - rect.top) / rect.height - 0.5;
        // Tilt très doux et subtil (max 4.5 deg) pour ne pas fatiguer l'œil
        setTilt({ x: -y * 8, y: x * 8 });
    };

    const coverUrl = school.cover_image_url || (school.cover_image_path ? (school.cover_image_path.startsWith('http') ? school.cover_image_path : `/storage/${school.cover_image_path}`) : null);
    const logoUrl = school.logo_url || (school.logo_path ? (school.logo_path.startsWith('http') ? school.logo_path : `/storage/${school.logo_path}`) : null);

    return (
        <div style={{ perspective: '1000px' }} className="h-full">
            <Link
                href={route('visitor.schoolDetails', school.id)}
                ref={cardRef}
                onMouseMove={handleMouseMove}
                onMouseEnter={() => setIsHovered(true)}
                onMouseLeave={() => { setIsHovered(false); setTilt({ x: 0, y: 0 }); }}
                style={{
                    transform: isHovered ? `rotateX(${tilt.x}deg) rotateY(${tilt.y}deg) translateY(-6px)` : 'none',
                    transition: isHovered ? 'transform 0.12s ease-out' : 'transform 0.4s ease-out, box-shadow 0.3s ease',
                }}
                className="group flex flex-col h-full bg-white dark:bg-[#0d1410] rounded-3xl border border-gray-200/80 dark:border-white/[0.08] shadow-sm hover:shadow-xl dark:hover:shadow-black/50 overflow-hidden transition-all duration-300"
            >
                {/* ── IMAGE DE COUVERTURE ÉPURÉE ───────────────────────────────── */}
                <div className="relative h-44 w-full bg-gray-100 dark:bg-white/5 overflow-hidden">
                    {coverUrl ? (
                        <img
                            src={coverUrl}
                            alt={school.name}
                            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 filter brightness-95"
                        />
                    ) : (
                        <div
                            className="w-full h-full flex items-center justify-center relative overflow-hidden"
                            style={{
                                background: `linear-gradient(135deg, ${accent.color}25, ${accent.color}08)`
                            }}
                        >
                            <svg className="w-16 h-16 opacity-15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m0 0h10" />
                            </svg>
                        </div>
                    )}

                    {/* Gradient doux pour la lisibilité */}
                    <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent" />

                    {/* Badge ville / localisation discret */}
                    <div className="absolute top-3.5 left-3.5">
                        <span className="px-3 py-1 rounded-full text-[11px] font-bold bg-white/90 dark:bg-black/70 backdrop-blur-md text-gray-800 dark:text-gray-200 shadow-sm flex items-center gap-1.5">
                            <span className="w-1.5 h-1.5 rounded-full" style={{ backgroundColor: accent.color }} />
                            {school.city || 'Cameroun'}
                        </span>
                    </div>

                    {/* Statut bulletins discret */}
                    <div className="absolute top-3.5 right-3.5">
                        <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider backdrop-blur-md ${
                            school.is_report_cards_visible
                                ? 'bg-emerald-500/90 text-white'
                                : 'bg-black/60 text-white/80'
                        }`}>
                            {school.is_report_cards_visible ? 'Bulletins Prêts' : 'En calcul'}
                        </span>
                    </div>

                    {/* Logo incrusté proprement en bas à gauche */}
                    <div className="absolute -bottom-4 left-5">
                        <div className="w-13 h-13 sm:w-14 sm:h-14 rounded-2xl p-1 bg-white dark:bg-[#0d1410] border-2 border-white dark:border-white/10 shadow-md flex items-center justify-center overflow-hidden">
                            {logoUrl ? (
                                <img src={logoUrl} alt="Logo" className="w-full h-full object-cover rounded-xl" />
                            ) : (
                                <div
                                    className="w-full h-full rounded-xl flex items-center justify-center text-white font-black text-sm uppercase"
                                    style={{ backgroundColor: accent.color }}
                                >
                                    {school.name.substring(0, 2)}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* ── CONTENU TEXTUEL CLAIR & LISIBLE ──────────────────────────── */}
                <div className="pt-6 p-5 sm:p-6 flex-1 flex flex-col justify-between space-y-4">
                    <div className="space-y-1.5">
                        <div className="flex items-center gap-2">
                            {school.code && (
                                <span className="text-[10px] font-black uppercase tracking-wider text-gray-400">
                                    {school.code}
                                </span>
                            )}
                            {school.academic_year && (
                                <span className="text-[10px] font-bold text-gray-400">
                                    • {school.academic_year}
                                </span>
                            )}
                        </div>

                        <h3 className="text-base sm:text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors line-clamp-1">
                            {school.name}
                        </h3>

                        {school.motto ? (
                            <p className="text-xs text-gray-500 dark:text-gray-400 italic line-clamp-1 font-serif">
                                « {school.motto} »
                            </p>
                        ) : (
                            <p className="text-xs text-gray-400 dark:text-gray-500 line-clamp-1">
                                {school.city || 'Établissement homologué'}
                            </p>
                        )}
                    </div>

                    {/* Données clés simples (sans boîtes lourdes) */}
                    <div className="pt-3 border-t border-gray-100 dark:border-white/5 flex items-center justify-between text-xs">
                        <div className="flex items-center gap-4 text-gray-600 dark:text-gray-300 font-bold">
                            <span>{school.classes_count || 0} classes</span>
                            <span className="text-gray-300 dark:text-gray-700">•</span>
                            <span>{school.eleves_count || 0} élèves</span>
                        </div>

                        <span className="font-black text-xs text-emerald-600 dark:text-emerald-400 group-hover:translate-x-1 transition-transform flex items-center gap-1">
                            Consulter
                            <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </div>
                </div>
            </Link>
        </div>
    );
}

export default function Schools({ schools = [], auth = {} }) {
    const Layout = auth?.user ? AuthenticatedLayout : GuestLayout;

    const [searchQuery, setSearchQuery] = useState('');
    const [selectedCity, setSelectedCity] = useState('ALL');

    // Extraction dynamique des villes uniques
    const cities = useMemo(() => {
        const unique = Array.from(new Set(schools.map(s => s.city).filter(Boolean)));
        return unique.sort();
    }, [schools]);

    // Filtrage clair
    const filteredSchools = useMemo(() => {
        return schools.filter((s) => {
            const matchCity = selectedCity === 'ALL' || s.city === selectedCity;
            if (!searchQuery) return matchCity;
            const q = searchQuery.toLowerCase().trim();
            return matchCity && (
                s.name?.toLowerCase().includes(q) ||
                s.city?.toLowerCase().includes(q) ||
                s.code?.toLowerCase().includes(q)
            );
        });
    }, [schools, searchQuery, selectedCity]);

    return (
        <Layout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="font-black text-lg sm:text-2xl uppercase tracking-tight text-gray-900 dark:text-white">
                        Établissements Partenaires
                    </h2>
                    <span className="text-xs font-bold text-gray-500 dark:text-gray-400">
                        {schools.length} établissement(s)
                    </span>
                </div>
            }
        >
            <Head title="Établissements — Répertoire Officiel" />

            <div className="max-w-7xl mx-auto py-8 sm:py-12 px-4 sm:px-6 space-y-8">

                {/* ── EN-TÊTE ÉPURÉ & MODERNE ────────────────────────────────────── */}
                <div className="text-center max-w-2xl mx-auto space-y-3">
                    <h1 className="text-2xl sm:text-4xl font-black uppercase tracking-tight text-gray-900 dark:text-white">
                        Explorez les Établissements
                    </h1>
                    <p className="text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed font-medium">
                        Consultez la fiche publique des campus, leurs classes et accédez directement aux bulletins de notes officiels.
                    </p>

                    {/* ── RECHERCHE SIMPLE & LISIBLE ────────────────────────────── */}
                    <div className="pt-2 max-w-md mx-auto">
                        <div className="relative">
                            <input
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Rechercher par nom, ville ou code..."
                                className="w-full pl-11 pr-4 py-3 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl text-xs sm:text-sm font-bold text-gray-900 dark:text-white placeholder-gray-400 shadow-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none transition-all"
                            />
                            <div className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            {searchQuery && (
                                <button
                                    onClick={() => setSearchQuery('')}
                                    className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            )}
                        </div>

                        {/* Filtres par ville (Pills épurées) */}
                        {cities.length > 0 && (
                            <div className="flex flex-wrap items-center justify-center gap-1.5 mt-3">
                                <button
                                    onClick={() => setSelectedCity('ALL')}
                                    className={`px-3 py-1 rounded-full text-[11px] font-bold transition-all ${
                                        selectedCity === 'ALL'
                                            ? 'bg-gray-900 text-white dark:bg-white dark:text-black shadow-xs'
                                            : 'bg-gray-100 dark:bg-white/5 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'
                                    }`}
                                >
                                    Tous ({schools.length})
                                </button>
                                {cities.map((city) => (
                                    <button
                                        key={city}
                                        onClick={() => setSelectedCity(city)}
                                        className={`px-3 py-1 rounded-full text-[11px] font-bold transition-all ${
                                            selectedCity === city
                                                ? 'bg-gray-900 text-white dark:bg-white dark:text-black shadow-xs'
                                                : 'bg-gray-100 dark:bg-white/5 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'
                                        }`}
                                    >
                                        {city}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                {/* ── GRILLE CLAIRE DES ÉCOLES ──────────────────────────────────── */}
                {filteredSchools.length > 0 ? (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                        {filteredSchools.map((school) => (
                            <ModernSchoolCard key={school.id} school={school} />
                        ))}
                    </div>
                ) : (
                    <div className="p-12 text-center rounded-3xl bg-gray-50 dark:bg-white/[0.02] border border-gray-100 dark:border-white/5 max-w-md mx-auto space-y-3">
                        <p className="text-sm font-bold text-gray-500 dark:text-gray-400">
                            Aucun établissement trouvé pour « {searchQuery} »
                        </p>
                        <button
                            onClick={() => { setSearchQuery(''); setSelectedCity('ALL'); }}
                            className="px-4 py-2 rounded-xl bg-gray-900 text-white dark:bg-white dark:text-black text-xs font-bold"
                        >
                            Voir tous les établissements
                        </button>
                    </div>
                )}
            </div>
        </Layout>
    );
}
