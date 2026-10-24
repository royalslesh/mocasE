import React, { useState, useMemo } from 'react';
import { Head, router } from '@inertiajs/react';
import GuestLayout from '@/Layouts/GuestLayout';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function SchoolDetails({ school, stats, levels = [], matieres = [], academic_histories = [], auth }) {
    const Layout = auth?.user ? AuthenticatedLayout : GuestLayout;

    // Navigation par onglets (Aperçu & Bulletins, Classes, Matières, Campus & Médias)
    const [activeTab, setActiveTab] = useState('bulletins');

    // Recherche de bulletin par matricule
    const [matriculeInput, setMatriculeInput] = useState('');
    const [searchError, setSearchError] = useState('');

    // Modal pour la classe sélectionnée
    const [selectedClass, setSelectedClass] = useState(null);

    // Lightbox galerie
    const [activeImageIndex, setActiveImageIndex] = useState(null);

    // Filtre des matières
    const [subjectSearch, setSubjectSearch] = useState('');

    const handleSearchBulletin = (e) => {
        e.preventDefault();
        const trimmed = matriculeInput.trim().toUpperCase();
        if (!trimmed) {
            setSearchError('Veuillez renseigner un matricule élève.');
            return;
        }
        setSearchError('');
        router.visit(route('visitor.bulletin', trimmed));
    };

    // Helper vidéo
    const getVideoEmbed = (url) => {
        if (!url) return null;
        try {
            const ytMatch = url.match(/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})/);
            if (ytMatch && ytMatch[1]) {
                return { type: 'iframe', src: `https://www.youtube.com/embed/${ytMatch[1]}?autoplay=0&rel=0` };
            }
            const vimeoMatch = url.match(/vimeo\.com\/(?:video\/)?([0-9]+)/);
            if (vimeoMatch && vimeoMatch[1]) {
                return { type: 'iframe', src: `https://player.vimeo.com/video/${vimeoMatch[1]}` };
            }
            if (url.match(/\.(mp4|webm|ogg)($|\?)/i) || url.includes('/video/upload/')) {
                return { type: 'video', src: url };
            }
            return { type: 'iframe', src: url };
        } catch {
            return null;
        }
    };

    const videoEmbed = getVideoEmbed(school.video_url);
    const gallery = Array.isArray(school.gallery_images) ? school.gallery_images : [];
    const coverUrl = school.cover_image_url || (school.cover_image_path ? (school.cover_image_path.startsWith('http') ? school.cover_image_path : `/storage/${school.cover_image_path}`) : null);
    const logoUrl = school.logo_url || (school.logo_path ? (school.logo_path.startsWith('http') ? school.logo_path : `/storage/${school.logo_path}`) : null);

    // Groupement des matières sans coefficients
    const filteredMatieres = useMemo(() => {
        if (!subjectSearch) return matieres;
        const q = subjectSearch.toLowerCase().trim();
        return matieres.filter(m => m.nom.toLowerCase().includes(q));
    }, [matieres, subjectSearch]);

    return (
        <Layout
            header={
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-8 h-8 rounded-lg overflow-hidden shrink-0 bg-emerald-600 flex items-center justify-center text-white font-black text-xs">
                            {logoUrl ? <img src={logoUrl} className="w-full h-full object-cover" alt="Logo" /> : school.name.substring(0, 2).toUpperCase()}
                        </div>
                        <h2 className="font-black text-base sm:text-xl uppercase tracking-tight truncate text-gray-900 dark:text-white">
                            {school.name}
                        </h2>
                    </div>

                    <div className="flex items-center gap-2">
                        {school.code && (
                            <span className="hidden sm:inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300">
                                {school.code}
                            </span>
                        )}
                        <span className="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">
                            {school.city || 'Cameroun'}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title={`${school.name} — Présentation & Bulletins`} />

            <div className="max-w-6xl mx-auto py-6 sm:py-10 px-4 sm:px-6 space-y-8">

                {/* ── HERO BANNER ÉPURÉ & AÉRÉ ──────────────────────────────────── */}
                <div className="relative rounded-3xl overflow-hidden bg-slate-900 text-white shadow-xl">
                    {/* Arrière-plan de couverture */}
                    {coverUrl ? (
                        <div className="absolute inset-0">
                            <img src={coverUrl} alt="Bannière" className="w-full h-full object-cover filter brightness-[0.4] contrast-105" />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent" />
                        </div>
                    ) : (
                        <div className="absolute inset-0 bg-gradient-to-br from-emerald-950 via-slate-900 to-black" />
                    )}

                    <div className="relative z-10 p-6 sm:p-10 space-y-6">
                        {/* En-tête : Logo + Titre + Devise */}
                        <div className="flex flex-col sm:flex-row items-center sm:items-start gap-5 sm:gap-6 text-center sm:text-left">
                            <div className="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl p-1 bg-white dark:bg-black/40 border border-white/20 shadow-lg shrink-0 flex items-center justify-center overflow-hidden">
                                {logoUrl ? (
                                    <img src={logoUrl} alt="Logo" className="w-full h-full object-cover rounded-xl" />
                                ) : (
                                    <div className="w-full h-full rounded-xl bg-emerald-600 flex items-center justify-center font-black text-xl text-white">
                                        {school.name.substring(0, 2)}
                                    </div>
                                )}
                            </div>

                            <div className="space-y-1.5 flex-1 min-w-0">
                                <div className="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        Homologué MINESEC
                                    </span>
                                    {school.academic_year && (
                                        <span className="text-[11px] font-bold text-white/70">
                                            Année {school.academic_year}
                                        </span>
                                    )}
                                </div>

                                <h1 className="text-2xl sm:text-4xl font-black uppercase tracking-tight text-white leading-tight">
                                    {school.name}
                                </h1>

                                {school.motto && (
                                    <p className="text-sm sm:text-base font-serif italic text-white/90">
                                        « {school.motto} »
                                    </p>
                                )}

                                {school.contacts && (
                                    <p className="text-xs text-white/70 font-medium pt-1">
                                        Contact : {school.contacts}
                                    </p>
                                )}
                            </div>
                        </div>

                        {/* 4 Chiffres Clés en ligne simple */}
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4 border-t border-white/10 text-center">
                            <div className="p-3 rounded-2xl bg-white/10 backdrop-blur-md">
                                <span className="block text-xl sm:text-3xl font-black text-emerald-300">{stats.success_rate}%</span>
                                <span className="text-[10px] uppercase font-bold text-white/70 tracking-wider">Réussite</span>
                            </div>
                            <div className="p-3 rounded-2xl bg-white/10 backdrop-blur-md">
                                <span className="block text-xl sm:text-3xl font-black text-white">{stats.student_count}</span>
                                <span className="text-[10px] uppercase font-bold text-white/70 tracking-wider">Élèves</span>
                            </div>
                            <div className="p-3 rounded-2xl bg-white/10 backdrop-blur-md">
                                <span className="block text-xl sm:text-3xl font-black text-white">{stats.class_count}</span>
                                <span className="text-[10px] uppercase font-bold text-white/70 tracking-wider">Classes</span>
                            </div>
                            <div className="p-3 rounded-2xl bg-white/10 backdrop-blur-md">
                                <span className="block text-xl sm:text-3xl font-black text-white">{stats.teacher_count || stats.subject_count}</span>
                                <span className="text-[10px] uppercase font-bold text-white/70 tracking-wider">Enseignants</span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* ── BARRE D'ONGLETS MODERNE & INTUITIVE ───────────────────────── */}
                <div className="flex items-center justify-center sm:justify-start gap-2 border-b border-gray-200 dark:border-white/10 pb-1 overflow-x-auto">
                    <button
                        onClick={() => setActiveTab('bulletins')}
                        className={`px-4 sm:px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition-all flex items-center gap-2 shrink-0 ${
                            activeTab === 'bulletins'
                                ? 'bg-emerald-600 text-white shadow-md'
                                : 'text-gray-500 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/5'
                        }`}
                    >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Bulletins Scolaires
                    </button>

                    <button
                        onClick={() => setActiveTab('classes')}
                        className={`px-4 sm:px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition-all flex items-center gap-2 shrink-0 ${
                            activeTab === 'classes'
                                ? 'bg-emerald-600 text-white shadow-md'
                                : 'text-gray-500 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/5'
                        }`}
                    >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m0 0h10" /></svg>
                        Classes ({stats.class_count})
                    </button>

                    <button
                        onClick={() => setActiveTab('matieres')}
                        className={`px-4 sm:px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition-all flex items-center gap-2 shrink-0 ${
                            activeTab === 'matieres'
                                ? 'bg-emerald-600 text-white shadow-md'
                                : 'text-gray-500 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/5'
                        }`}
                    >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5S19.832 5.477 21 6.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        Matières ({matieres.length})
                    </button>

                    {(videoEmbed || gallery.length > 0) && (
                        <button
                            onClick={() => setActiveTab('medias')}
                            className={`px-4 sm:px-6 py-3 rounded-2xl text-xs sm:text-sm font-black uppercase tracking-wider transition-all flex items-center gap-2 shrink-0 ${
                                activeTab === 'medias'
                                    ? 'bg-emerald-600 text-white shadow-md'
                                    : 'text-gray-500 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/5'
                            }`}
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Campus &amp; Photos
                        </button>
                    )}
                </div>

                {/* ── CONTENU DE L'ONGLET 1 : BULLETINS SCOLAIRES ─────────────────── */}
                {activeTab === 'bulletins' && (
                    <div className="bg-white dark:bg-[#0d1410] rounded-3xl p-6 sm:p-10 border border-gray-200/80 dark:border-white/10 shadow-sm space-y-6">
                        <div className="max-w-xl mx-auto text-center space-y-2">
                            <span className="text-xs font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                                Espace Famille &amp; Élèves
                            </span>
                            <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                Consulter un Bulletin Scolaire
                            </h2>
                            <p className="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                Saisissez le matricule officiel de l'élève pour afficher instantanément ses notes et ses moyennes certifiées.
                            </p>
                        </div>

                        {school.is_report_cards_visible ? (
                            <form onSubmit={handleSearchBulletin} className="max-w-xl mx-auto space-y-4 pt-2">
                                <div className="flex flex-col sm:flex-row gap-2.5">
                                    <div className="relative flex-1">
                                        <input
                                            type="text"
                                            value={matriculeInput}
                                            onChange={(e) => setMatriculeInput(e.target.value)}
                                            placeholder="Ex : MC-002-2026-00001"
                                            className="w-full px-4 py-3.5 pl-11 bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider focus:ring-2 focus:ring-emerald-500 focus:outline-none transition-all"
                                        />
                                        <div className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        className="px-6 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs uppercase tracking-wider rounded-2xl shadow-md transition-all active:scale-95 shrink-0 flex items-center justify-center gap-2"
                                    >
                                        <span>Afficher</span>
                                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </button>
                                </div>

                                {searchError && (
                                    <p className="text-xs text-rose-500 font-bold text-center">{searchError}</p>
                                )}

                                <div className="text-center pt-2">
                                    <span className="inline-flex items-center gap-1.5 text-[11px] text-gray-400 font-medium">
                                        <svg className="w-3.5 h-3.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd"/></svg>
                                        Accès sécurisé conforme aux grilles officielles MINESEC
                                    </span>
                                </div>
                            </form>
                        ) : (
                            <div className="max-w-md mx-auto p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-500/30 text-center space-y-2">
                                <span className="font-bold text-xs uppercase tracking-wider text-amber-800 dark:text-amber-300 block">
                                    Délibérations en cours
                                </span>
                                <p className="text-xs text-amber-700 dark:text-amber-400 leading-relaxed font-medium">
                                    Les bulletins de notes sont en cours de validation par la direction et le conseil des professeurs. Ils seront disponibles dès la clôture des calculs.
                                </p>
                            </div>
                        )}
                    </div>
                )}

                {/* ── CONTENU DE L'ONGLET 2 : CLASSES & NIVEAUX ───────────────────── */}
                {activeTab === 'classes' && (
                    <div className="space-y-6">
                        <div className="bg-white dark:bg-[#0d1410] rounded-3xl p-6 sm:p-8 border border-gray-200/80 dark:border-white/10 shadow-sm space-y-6">
                            <div className="space-y-1">
                                <h3 className="text-lg sm:text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                    Organisation des Classes
                                </h3>
                                <p className="text-xs text-gray-500 dark:text-gray-400">
                                    Cliquez sur une classe pour découvrir son professeur principal et ses meilleurs élèves.
                                </p>
                            </div>

                            <div className="space-y-6">
                                {levels.length > 0 ? levels.map((lvl) => (
                                    <div key={lvl.id} className="space-y-3">
                                        <div className="flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-white/5">
                                            <span className="w-2 h-2 rounded-full bg-emerald-500" />
                                            <h4 className="text-sm font-black uppercase text-gray-900 dark:text-white">
                                                {lvl.name}
                                            </h4>
                                            <span className="text-[10px] text-gray-400 font-bold uppercase">
                                                • {lvl.classes?.length || 0} salle(s)
                                            </span>
                                        </div>

                                        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                            {lvl.classes?.map((classe) => (
                                                <button
                                                    key={classe.id}
                                                    onClick={() => setSelectedClass(classe)}
                                                    className="p-3.5 rounded-2xl bg-gray-50 dark:bg-white/5 hover:bg-emerald-50 dark:hover:bg-emerald-950/20 border border-gray-200/70 dark:border-white/5 hover:border-emerald-500/40 text-left transition-all group active:scale-95 flex items-center justify-between"
                                                >
                                                    <div className="min-w-0 pr-1">
                                                        <span className="block text-xs font-black uppercase text-gray-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 truncate">
                                                            {classe.nom}
                                                        </span>
                                                        <span className="block text-[10px] font-bold text-gray-400">
                                                            {classe.eleves_count} élèves
                                                        </span>
                                                    </div>
                                                    <svg className="w-3.5 h-3.5 text-gray-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M9 5l7 7-7 7"/></svg>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                )) : (
                                    <p className="text-xs text-gray-400 text-center py-6 font-bold uppercase">Aucune classe enregistrée</p>
                                )}
                            </div>
                        </div>
                    </div>
                )}

                {/* ── CONTENU DE L'ONGLET 3 : MATIÈRES (SANS COEFFICIENTS) ───────── */}
                {activeTab === 'matieres' && (
                    <div className="bg-white dark:bg-[#0d1410] rounded-3xl p-6 sm:p-8 border border-gray-200/80 dark:border-white/10 shadow-sm space-y-6">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h3 className="text-lg sm:text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                    Matières Enseignées
                                </h3>
                                <p className="text-xs text-gray-500 dark:text-gray-400">
                                    Enseignements dispensés dans l'établissement (présentation sans coefficients).
                                </p>
                            </div>

                            <div className="relative w-full sm:w-64">
                                <input
                                    type="text"
                                    value={subjectSearch}
                                    onChange={(e) => setSubjectSearch(e.target.value)}
                                    placeholder="Rechercher une matière..."
                                    className="w-full px-3.5 py-2 pl-9 bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-xl text-xs font-bold text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                />
                                <div className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                                    <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-wrap gap-2.5 pt-2">
                            {filteredMatieres.length > 0 ? filteredMatieres.map((m) => (
                                <div
                                    key={m.id}
                                    className="px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200/70 dark:border-white/10 text-xs font-extrabold uppercase text-gray-800 dark:text-gray-200 flex items-center gap-2"
                                >
                                    <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" />
                                    <span>{m.nom}</span>
                                </div>
                            )) : (
                                <p className="text-xs text-gray-400 font-bold uppercase py-6 text-center w-full">Aucune matière trouvée</p>
                            )}
                        </div>
                    </div>
                )}

                {/* ── CONTENU DE L'ONGLET 4 : CAMPUS & PHOTOS ─────────────────────── */}
                {activeTab === 'medias' && (
                    <div className="space-y-6">
                        {/* Vidéo */}
                        {videoEmbed && (
                            <div className="bg-white dark:bg-[#0d1410] rounded-3xl p-6 sm:p-8 border border-gray-200/80 dark:border-white/10 shadow-sm space-y-4">
                                <h3 className="text-base sm:text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                    Vidéo de Présentation
                                </h3>
                                <div className="relative rounded-2xl overflow-hidden aspect-video bg-black max-w-4xl mx-auto shadow-md">
                                    {videoEmbed.type === 'iframe' ? (
                                        <iframe
                                            src={videoEmbed.src}
                                            title="Vidéo"
                                            className="w-full h-full border-0"
                                            allowFullScreen
                                        />
                                    ) : (
                                        <video src={videoEmbed.src} controls className="w-full h-full object-cover" />
                                    )}
                                </div>
                            </div>
                        )}

                        {/* Galerie Photos */}
                        {gallery.length > 0 && (
                            <div className="bg-white dark:bg-[#0d1410] rounded-3xl p-6 sm:p-8 border border-gray-200/80 dark:border-white/10 shadow-sm space-y-4">
                                <h3 className="text-base sm:text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                    Photos du Campus ({gallery.length})
                                </h3>
                                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                    {gallery.map((img, idx) => (
                                        <div
                                            key={idx}
                                            onClick={() => setActiveImageIndex(idx)}
                                            className="aspect-video rounded-xl overflow-hidden cursor-pointer bg-gray-100 dark:bg-white/5 border border-gray-200/60 dark:border-white/5 hover:opacity-90 transition-opacity"
                                        >
                                            <img src={img} alt={`Campus ${idx + 1}`} className="w-full h-full object-cover" />
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                )}

                {/* ── MODALE ÉPURÉE DE LA CLASSE CLIQUÉE ─────────────────────────── */}
                {selectedClass && (
                    <div
                        className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-150"
                        onClick={() => setSelectedClass(null)}
                    >
                        <div
                            className="bg-white dark:bg-[#111813] rounded-3xl border border-gray-200 dark:border-white/10 shadow-2xl w-full max-w-lg overflow-hidden flex flex-col"
                            onClick={e => e.stopPropagation()}
                        >
                            {/* Modal Header */}
                            <div className="p-5 sm:p-6 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
                                <div>
                                    <span className="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                                        Fiche Classe
                                    </span>
                                    <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                        {selectedClass.nom} {selectedClass.section ? `(${selectedClass.section})` : ''}
                                    </h3>
                                </div>
                                <button
                                    onClick={() => setSelectedClass(null)}
                                    className="p-2 rounded-xl text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/10 transition-colors"
                                >
                                    <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            {/* Modal Body */}
                            <div className="p-5 sm:p-6 space-y-5 overflow-y-auto max-h-[75vh]">
                                {/* 2 Infos Essentielles */}
                                <div className="grid grid-cols-2 gap-3 text-center">
                                    <div className="p-3 rounded-2xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                                        <span className="text-[10px] font-bold text-gray-400 uppercase block">Effectif</span>
                                        <span className="text-xl font-black text-gray-900 dark:text-white">{selectedClass.eleves_count} Élèves</span>
                                    </div>
                                    <div className="p-3 rounded-2xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                                        <span className="text-[10px] font-bold text-gray-400 uppercase block">Prof. Principal</span>
                                        <span className="text-xs font-black text-gray-900 dark:text-white truncate block mt-1">
                                            {selectedClass.professeur_principal?.name || 'Non attribué'}
                                        </span>
                                    </div>
                                </div>

                                {/* Tableau d'Honneur (Top 3 Meilleurs Élèves) */}
                                {selectedClass.eleves && selectedClass.eleves.length > 0 && (
                                    <div className="space-y-2.5">
                                        <span className="text-[11px] font-black uppercase tracking-wider text-gray-400 block">
                                            Meilleurs Élèves de la classe
                                        </span>
                                        <div className="space-y-1.5">
                                            {selectedClass.eleves.map((st, i) => (
                                                <div key={st.id} className="p-2.5 rounded-xl bg-gray-50 dark:bg-white/5 flex items-center justify-between text-xs">
                                                    <div className="flex items-center gap-2">
                                                        <span className={`w-5 h-5 rounded-md font-black text-[10px] flex items-center justify-center ${
                                                            i === 0 ? 'bg-amber-400 text-black' : i === 1 ? 'bg-slate-300 text-black' : 'bg-amber-700 text-white'
                                                        }`}>
                                                            {i + 1}
                                                        </span>
                                                        <span className="font-extrabold uppercase text-gray-800 dark:text-gray-200 truncate">
                                                            {st.nom} {st.prenom}
                                                        </span>
                                                    </div>
                                                    {st.moy1 !== null && (
                                                        <span className="font-black text-emerald-600 dark:text-emerald-400">
                                                            {Number(st.moy1).toFixed(2)}/20
                                                        </span>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {/* Matières de la classe (SANS COEFFICIENTS) */}
                                {selectedClass.matieres && selectedClass.matieres.length > 0 && (
                                    <div className="space-y-2">
                                        <span className="text-[11px] font-black uppercase tracking-wider text-gray-400 block">
                                            Matières enseignées ({selectedClass.matieres.length})
                                        </span>
                                        <div className="flex flex-wrap gap-1.5">
                                            {selectedClass.matieres.map((m) => (
                                                <span key={m.id} className="px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
                                                    {m.nom}
                                                </span>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </div>

                            {/* Modal Footer */}
                            <div className="p-4 border-t border-gray-100 dark:border-white/5 bg-gray-50 dark:bg-white/[0.02] flex justify-end">
                                <button
                                    onClick={() => setSelectedClass(null)}
                                    className="px-5 py-2 rounded-xl bg-gray-900 text-white dark:bg-white dark:text-black font-black text-xs uppercase"
                                >
                                    Fermer
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                {/* Lightbox photo agrandie */}
                {activeImageIndex !== null && gallery[activeImageIndex] && (
                    <div
                        className="fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-4"
                        onClick={() => setActiveImageIndex(null)}
                    >
                        <button
                            onClick={() => setActiveImageIndex(null)}
                            className="absolute top-5 right-5 text-white/80 hover:text-white p-2"
                        >
                            <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <img
                            src={gallery[activeImageIndex]}
                            alt="Agrandissement"
                            className="max-w-full max-h-[85vh] rounded-2xl object-contain shadow-2xl"
                            onClick={e => e.stopPropagation()}
                        />
                    </div>
                )}
            </div>
        </Layout>
    );
}
