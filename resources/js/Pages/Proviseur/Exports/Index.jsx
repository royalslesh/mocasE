import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ auth, classes = [], userRole }) {
    const [selectedClasse, setSelectedClasse] = useState('');
    const [selectedFiltre, setSelectedFiltre] = useState('tous');
    const [selectedClasseCards, setSelectedClasseCards] = useState('');

    // Feuille d'appel journalière
    const [selectedDailyClasse, setSelectedDailyClasse] = useState(classes[0]?.id || '');
    const [selectedDailyDate, setSelectedDailyDate] = useState(new Date().toISOString().split('T')[0]);

    // Procès-Verbal de Délibération (PV)
    const [selectedPvClasse, setSelectedPvClasse] = useState(classes[0]?.id || '');
    const [selectedPvType, setSelectedPvType] = useState('sequence');
    const [selectedPvPeriode, setSelectedPvPeriode] = useState('1');

    const handlePrintPv = (format = 'html') => {
        if (!selectedPvClasse) {
            alert('Veuillez sélectionner une classe pour le Procès-Verbal.');
            return;
        }
        const params = new URLSearchParams({
            classe_id: selectedPvClasse,
            type: selectedPvType,
            periode: selectedPvPeriode,
        });
        if (format === 'pdf' || format === 'excel') {
            params.append('format', format);
        }
        if (format === 'excel') {
            window.location.href = `${route('exports.pv_deliberation')}?${params.toString()}`;
            return;
        }
        window.open(`${route('exports.pv_deliberation')}?${params.toString()}`, '_blank');
    };

    const handlePrintStudents = () => {
        const params = new URLSearchParams();
        if (selectedClasse) params.append('classe_id', selectedClasse);
        if (selectedFiltre) params.append('filtre', selectedFiltre);
        window.open(`${route('exports.students')}?${params.toString()}`, '_blank');
    };

    const handleExportStudentsExcel = () => {
        const params = new URLSearchParams();
        if (selectedClasse) params.append('classe_id', selectedClasse);
        if (selectedFiltre) params.append('filtre', selectedFiltre);
        window.location.href = `${route('exports.students.excel')}?${params.toString()}`;
    };

    const handlePrintStaff = () => {
        window.open(route('exports.staff'), '_blank');
    };

    const handleExportStaffExcel = () => {
        window.location.href = route('exports.staff.excel');
    };

    const handlePrintIdCards = () => {
        const params = new URLSearchParams();
        if (selectedClasseCards) params.append('classe_id', selectedClasseCards);
        window.open(`${route('exports.id_cards')}?${params.toString()}`, '_blank');
    };

    const handlePrintDailyAttendance = (format = 'html') => {
        if (!selectedDailyClasse) {
            alert('Veuillez sélectionner une classe pour la feuille d\'appel.');
            return;
        }
        const params = new URLSearchParams({
            classe_id: selectedDailyClasse,
            date: selectedDailyDate || new Date().toISOString().split('T')[0],
        });
        if (format === 'excel') {
            params.append('format', 'excel');
            window.location.href = `${route('attendance.daily_sheet')}?${params.toString()}`;
            return;
        }
        window.open(`${route('attendance.daily_sheet')}?${params.toString()}`, '_blank');
    };

    const handleExportCsv = () => {
        const params = new URLSearchParams();
        if (selectedClasse) params.append('classe_id', selectedClasse);
        if (selectedFiltre && selectedFiltre !== 'tous') params.append('filtre', selectedFiltre);
        window.location.href = `${route('exports.students.csv')}?${params.toString()}`;
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-[0.2em] mb-1" style={{ color: 'var(--primary-color)' }}>
                            Documents Officiels &amp; Vie Scolaire
                        </p>
                        <h2 className="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white leading-tight tracking-tight">
                            Centre d'Exports &amp; Impressions PDF
                        </h2>
                    </div>

                    {['super_admin', 'proviseur', 'censeur'].includes(userRole) && (
                        <Link
                            href={route('timetables.index')}
                            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-white dark:bg-white/10 text-gray-800 dark:text-white font-extrabold text-xs uppercase tracking-wider border border-gray-200 dark:border-white/10 shadow-sm hover:border-[var(--primary-color)] transition-all"
                        >
                            <svg className="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Gérer les Emplois du Temps
                        </Link>
                    )}
                </div>
            }
        >
            <Head title="Exports & Listes Officielles" />

            <div className="py-8 sm:py-12 bg-transparent min-h-screen">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

                    {/* Notice informatif */}
                    <div className="p-6 bg-white dark:bg-[var(--dark-bg)] rounded-[2rem] border border-gray-100 dark:border-white/5 shadow-sm flex items-center gap-4">
                        <div className="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0" style={{ backgroundColor: 'color-mix(in srgb, var(--primary-color), transparent 85%)' }}>
                            <svg className="w-6 h-6" style={{ color: 'var(--primary-color)' }} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <div>
                            <p className="text-sm font-bold text-gray-900 dark:text-white">
                                {userRole === 'censeur' 
                                    ? 'Espace Censeur : Vos exports sont automatiquement restreints aux classes et aux enseignants de votre niveau de responsabilité.'
                                    : 'Espace Proviseur & Surveillance : Accès complet aux listes officielles, feuilles d\'appel quotidiennes et documents de contrôle.'}
                            </p>
                            <p className="text-xs text-gray-400 mt-0.5">
                                Chaque document généré respecte les normes officielles MINESEC avec en-tête d'État, logo de l'établissement et signatures réglementaires.
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-8">

                        {/* Carte 0 : PROCÈS-VERBAL DE DÉLIBÉRATION (PV OFFICIEL DE CLASSE) */}
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border-2 border-emerald-500/40 shadow-xl p-8 flex flex-col justify-between relative overflow-hidden md:col-span-2 bg-gradient-to-br from-white via-white to-emerald-50/20 dark:from-white/5 dark:to-emerald-950/20">
                            <div className="space-y-6">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-gray-100 dark:border-white/5">
                                    <div className="flex items-center gap-4">
                                        <div className="w-14 h-14 rounded-2xl flex items-center justify-center bg-emerald-600 text-white shadow-lg shadow-emerald-600/30 shrink-0">
                                            <svg className="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Procès-Verbal de Délibération (PV)</h3>
                                                <span className="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 text-[10px] font-black uppercase tracking-wider">Officiel MINESEC</span>
                                            </div>
                                            <p className="text-xs font-bold text-gray-400 uppercase tracking-widest mt-0.5">Tableau croisé officiel de tous les élèves, coefficients, moyennes &amp; rangs</p>
                                        </div>
                                    </div>
                                    <span className="text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-3 py-1.5 rounded-xl border border-emerald-200 dark:border-emerald-800 self-start sm:self-auto">
                                        Format A4 Paysage
                                    </span>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Classe à délibérer *</label>
                                        <select
                                            value={selectedPvClasse}
                                            onChange={(e) => setSelectedPvClasse(e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-4 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                        >
                                            {classes.map((cls) => (
                                                <option key={cls.id} value={cls.id} className="dark:bg-[#111614]">
                                                    {cls.nom} {cls.section ? `(${cls.section.toUpperCase()})` : ''} — {cls.eleves_count || 0} élève(s)
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Type d'évaluation</label>
                                        <select
                                            value={selectedPvType}
                                            onChange={(e) => {
                                                setSelectedPvType(e.target.value);
                                                setSelectedPvPeriode('1');
                                            }}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-4 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                        >
                                            <option value="sequence">Séquence (1 à 6)</option>
                                            <option value="trimestre">Trimestre (1 à 3)</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">
                                            {selectedPvType === 'trimestre' ? 'Trimestre concerné' : 'Séquence concernée'}
                                        </label>
                                        <select
                                            value={selectedPvPeriode}
                                            onChange={(e) => setSelectedPvPeriode(e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-4 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                        >
                                            {selectedPvType === 'trimestre' ? (
                                                <>
                                                    <option value="1">1er Trimestre (Séquences 1 &amp; 2)</option>
                                                    <option value="2">2ème Trimestre (Séquences 3 &amp; 4)</option>
                                                    <option value="3">3ème Trimestre (Séquences 5 &amp; 6)</option>
                                                </>
                                            ) : (
                                                <>
                                                    <option value="1">1ère Séquence</option>
                                                    <option value="2">2ème Séquence</option>
                                                    <option value="3">3ème Séquence</option>
                                                    <option value="4">4ème Séquence</option>
                                                    <option value="5">5ème Séquence</option>
                                                    <option value="6">6ème Séquence</option>
                                                </>
                                            )}
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-8 flex flex-col sm:flex-row gap-4 pt-4 border-t border-gray-100 dark:border-white/5">
                                <button
                                    onClick={() => handlePrintPv('html')}
                                    className="flex-1 py-4 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-xl transition-all hover:opacity-90 active:scale-95 inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    Générer &amp; Imprimer le Procès-Verbal (PV)
                                </button>
                                <button
                                    onClick={() => {
                                        if (!selectedPvClasse) { alert('Veuillez sélectionner une classe.'); return; }
                                        const seqArg = selectedPvType === 'trimestre' ? (Number(selectedPvSeq) * 2) : selectedPvSeq;
                                        const modeQ = selectedPvType === 'trimestre' ? '?mode=trimestre' : '';
                                        window.open(`/reports/class/${selectedPvClasse}/sequence/${seqArg}${modeQ}`, '_blank');
                                    }}
                                    className="py-4 px-5 text-xs font-black uppercase tracking-widest rounded-2xl bg-indigo-600 text-white hover:bg-indigo-700 shadow-lg transition-all active:scale-95 inline-flex items-center justify-center gap-2"
                                >
                                    Bulletins {selectedPvType === 'trimestre' ? `T${selectedPvSeq}` : `Séq ${selectedPvSeq}`} (PDF)
                                </button>
                                <button
                                    onClick={() => {
                                        if (!selectedPvClasse) { alert('Veuillez sélectionner une classe.'); return; }
                                        const seqArg = selectedPvType === 'trimestre' ? (Number(selectedPvSeq) * 2) : selectedPvSeq;
                                        const modeQ = selectedPvType === 'trimestre' ? '?mode=trimestre' : '';
                                        window.open(`/reports/class/${selectedPvClasse}/tableau-honneur/seq/${seqArg}${modeQ}`, '_blank');
                                    }}
                                    className="py-4 px-5 text-xs font-black uppercase tracking-widest rounded-2xl bg-amber-400 text-amber-950 hover:bg-amber-500 shadow-lg transition-all active:scale-95 inline-flex items-center justify-center gap-2"
                                >
                                    Tableaux d'Honneur {selectedPvType === 'trimestre' ? `T${selectedPvSeq}` : `Séq ${selectedPvSeq}`}
                                </button>
                                <button
                                    onClick={() => handlePrintPv('pdf')}
                                    className="py-4 px-6 text-xs font-black uppercase tracking-widest rounded-2xl border-2 border-emerald-500 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-all inline-flex items-center justify-center gap-2"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    Télécharger le PDF
                                </button>
                                <button
                                    onClick={() => handlePrintPv('excel')}
                                    className="py-4 px-6 text-xs font-black uppercase tracking-widest rounded-2xl border-2 border-teal-500 bg-teal-50 dark:bg-teal-950/30 text-teal-700 dark:text-teal-300 hover:bg-teal-100 dark:hover:bg-teal-950/50 transition-all inline-flex items-center justify-center gap-2"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Exporter Excel (.xlsx)
                                </button>
                            </div>
                        </div>

                        {/* Carte 1 : FEUILLE D'APPEL JOURNALIÈRE (Nouveauté demandée) */}
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border-2 border-emerald-500/30 shadow-xl p-8 flex flex-col justify-between relative overflow-hidden">
                            <div className="space-y-6">
                                <div className="flex items-center gap-4 pb-6 border-b border-gray-100 dark:border-white/5">
                                    <div className="w-12 h-12 rounded-2xl flex items-center justify-center bg-emerald-500 text-white shadow-lg shadow-emerald-500/30">
                                        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                    </div>
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Feuille d'Appel Journalière</h3>
                                            <span className="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 text-[9px] font-black uppercase">Vie Scolaire</span>
                                        </div>
                                        <p className="text-xs font-bold text-gray-400 uppercase tracking-widest mt-0.5">Pour le Surveillant Général &amp; Professeurs</p>
                                    </div>
                                </div>

                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Classe à contrôler *</label>
                                        <select
                                            value={selectedDailyClasse}
                                            onChange={(e) => setSelectedDailyClasse(e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-5 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                        >
                                            {classes.map((cls) => (
                                                <option key={cls.id} value={cls.id} className="dark:bg-[#111614]">
                                                    {cls.nom} {cls.section ? `(${cls.section.toUpperCase()})` : ''} — {cls.eleves_count || 0} élève(s)
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Date du contrôle d'appel *</label>
                                        <input
                                            type="date"
                                            value={selectedDailyDate}
                                            onChange={(e) => setSelectedDailyDate(e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-5 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                        />
                                    </div>

                                    <div className="bg-emerald-50/50 dark:bg-emerald-950/20 rounded-2xl p-4 border border-emerald-500/20 text-xs text-gray-600 dark:text-gray-300 space-y-1">
                                        <p className="font-black text-emerald-800 dark:text-emerald-300 uppercase">Fonctionnement en temps réel :</p>
                                        <p>• Génère automatiquement les colonnes horaires du jour selon l'emploi du temps de la classe.</p>
                                        <p>• Affiche le nom de la matière et du professeur pour chaque heure.</p>
                                        <p>• Cases pour cocher Présent (P) / Absent (A) / Retard (R) par élève.</p>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-8 flex flex-col gap-3">
                                <button
                                    onClick={() => handlePrintDailyAttendance('html')}
                                    className="w-full py-4 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-xl transition-all hover:opacity-90 active:scale-95 inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/30"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                    Imprimer la Feuille d'Appel (A4 Paysage)
                                </button>
                                <button
                                    onClick={() => handlePrintDailyAttendance('excel')}
                                    className="w-full py-3.5 text-xs font-black uppercase tracking-widest rounded-2xl border-2 transition-all hover:opacity-80 active:scale-95 inline-flex items-center justify-center gap-2 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    Exporter en Excel (.xlsx)
                                </button>
                            </div>
                        </div>

                        {/* Carte 2 : Export Liste des Élèves */}
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 shadow-xl p-8 flex flex-col justify-between">
                            <div className="space-y-6">
                                <div className="flex items-center gap-4 pb-6 border-b border-gray-100 dark:border-white/5">
                                    <div className="w-12 h-12 rounded-2xl flex items-center justify-center" style={{ backgroundColor: 'color-mix(in srgb, var(--primary-color), transparent 88%)' }}>
                                        <svg className="w-6 h-6" style={{ color: 'var(--primary-color)' }} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Liste Définitive des Élèves</h3>
                                        <p className="text-xs font-bold text-gray-400 uppercase tracking-widest mt-0.5">Registre officiel d'inscriptions</p>
                                    </div>
                                </div>

                                <div className="space-y-5">
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Classe ciblée</label>
                                        <select
                                            value={selectedClasse}
                                            onChange={(e) => setSelectedClasse(e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-5 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                        >
                                            <option value="" className="dark:bg-[#111614]">Toutes les classes disponibles</option>
                                            {classes.map((cls) => (
                                                <option key={cls.id} value={cls.id} className="dark:bg-[#111614]">
                                                    {cls.nom} {cls.section ? `(${cls.section.toUpperCase()})` : ''} — {cls.eleves_count || 0} élève(s)
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Filtre du Statut</label>
                                        <div className="grid grid-cols-3 gap-3">
                                            {[
                                                { id: 'tous', label: 'Tous' },
                                                { id: 'nouveaux', label: 'Nouveaux' },
                                                { id: 'redoublants', label: 'Redoublants' },
                                            ].map((opt) => (
                                                <button
                                                    key={opt.id}
                                                    type="button"
                                                    onClick={() => setSelectedFiltre(opt.id)}
                                                    className={`py-2.5 px-2 rounded-xl text-xs font-black uppercase tracking-wider border transition-all text-center ${
                                                        selectedFiltre === opt.id
                                                            ? 'text-white border-transparent shadow-md'
                                                            : 'bg-gray-50 dark:bg-white/5 text-gray-500 border-gray-100 dark:border-white/5 hover:bg-gray-100 dark:hover:bg-white/10'
                                                    }`}
                                                    style={selectedFiltre === opt.id ? { backgroundColor: 'var(--primary-color)' } : {}}
                                                >
                                                    {opt.label}
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    <div className="bg-gray-50 dark:bg-white/5 rounded-2xl p-4 border border-gray-100 dark:border-white/5 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                                        <p className="font-bold text-gray-900 dark:text-white">Colonnes officielles incluses :</p>
                                        <p>• N°, Nom &amp; Prénom, Sexe, Matricule, Date &amp; Lieu de Naissance</p>
                                        <p>• Statut de l'élève (Nouveau ou Redoublant)</p>
                                        <p>• Signature officielle du Proviseur</p>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-8 flex flex-col gap-3">
                                <button
                                    onClick={handlePrintStudents}
                                    className="w-full py-4 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-xl transition-all hover:opacity-90 active:scale-95 inline-flex items-center justify-center gap-2"
                                    style={{ backgroundColor: 'var(--primary-color)' }}
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                    Générer la Liste Définitive (PDF)
                                </button>
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <button
                                        onClick={handleExportStudentsExcel}
                                        className="w-full py-3.5 text-xs font-black uppercase tracking-widest rounded-2xl border-2 transition-all hover:opacity-80 active:scale-95 inline-flex items-center justify-center gap-2 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800"
                                    >
                                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        Exporter Excel (.xlsx)
                                    </button>
                                    <button
                                        onClick={handleExportCsv}
                                        className="w-full py-3.5 text-xs font-black uppercase tracking-widest rounded-2xl border-2 transition-all hover:opacity-80 active:scale-95 inline-flex items-center justify-center gap-2 bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-white/10"
                                    >
                                        Exporter CSV
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Carte 3 : Export Personnel */}
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 shadow-xl p-8 flex flex-col justify-between">
                            <div className="space-y-6">
                                <div className="flex items-center gap-4 pb-6 border-b border-gray-100 dark:border-white/5">
                                    <div className="w-12 h-12 rounded-2xl flex items-center justify-center" style={{ backgroundColor: 'color-mix(in srgb, var(--primary-color), transparent 88%)' }}>
                                        <svg className="w-6 h-6" style={{ color: 'var(--primary-color)' }} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Liste du Personnel</h3>
                                        <p className="text-xs font-bold text-gray-400 uppercase tracking-widest mt-0.5">Corps enseignant &amp; Encadrement</p>
                                    </div>
                                </div>

                                <div className="space-y-5">
                                    <div className="bg-gray-50 dark:bg-white/5 rounded-2xl p-4 border border-gray-100 dark:border-white/5 space-y-2">
                                        <p className="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                            {userRole === 'censeur' ? 'Périmètre Censeur :' : 'Périmètre Proviseur :'}
                                        </p>
                                        <p className="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                            {userRole === 'censeur'
                                                ? 'La liste contient uniquement les enseignants assignés aux classes sous votre supervision directe.'
                                                : 'La liste regroupe l\'ensemble des effectifs par catégorie : Censeurs, Enseignants, Surveillants et Administration.'}
                                        </p>
                                    </div>

                                    <div className="bg-gray-50 dark:bg-white/5 rounded-2xl p-4 border border-gray-100 dark:border-white/5 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                                        <p className="font-bold text-gray-900 dark:text-white">Inclus dans ce document :</p>
                                        <p>• Corps de métier et matières assignées</p>
                                        <p>• En-tête officiel et signatures réglementaires</p>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-8 flex flex-col gap-3">
                                <button
                                    onClick={handlePrintStaff}
                                    className="w-full py-4 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-xl transition-all hover:opacity-90 active:scale-95 inline-flex items-center justify-center gap-2"
                                    style={{ backgroundColor: 'var(--primary-color)' }}
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                    Générer la Liste du Personnel (PDF)
                                </button>
                                <button
                                    onClick={handleExportStaffExcel}
                                    className="w-full py-3.5 text-xs font-black uppercase tracking-widest rounded-2xl border-2 transition-all hover:opacity-80 active:scale-95 inline-flex items-center justify-center gap-2 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    Exporter en Excel (.xlsx)
                                </button>
                            </div>
                        </div>

                        {/* Carte 4 : Cartes d'Identité Scolaires (Badges) */}
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 shadow-xl p-8 flex flex-col justify-between">
                            <div className="space-y-6">
                                <div className="flex items-center gap-4 pb-6 border-b border-gray-100 dark:border-white/5">
                                    <div className="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 bg-emerald-500/10 text-emerald-600">
                                        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Cartes Scolaires</h3>
                                        <p className="text-xs font-bold text-gray-400 uppercase tracking-widest mt-0.5">Badges Élèves Imprimables (A4)</p>
                                    </div>
                                </div>

                                <div className="space-y-5">
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Classe à imprimer</label>
                                        <select
                                            value={selectedClasseCards}
                                            onChange={(e) => setSelectedClasseCards(e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-5 py-3.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                        >
                                            <option value="" className="dark:bg-[#111614]">Toutes les classes de l'école</option>
                                            {classes.map((cls) => (
                                                <option key={cls.id} value={cls.id} className="dark:bg-[#111614]">
                                                    {cls.nom} {cls.section ? `(${cls.section.toUpperCase()})` : ''} — {cls.eleves_count || 0} élève(s)
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div className="bg-gray-50 dark:bg-white/5 rounded-2xl p-4 border border-gray-100 dark:border-white/5 text-xs text-gray-500 dark:text-gray-400 space-y-1">
                                        <p className="font-bold text-gray-900 dark:text-white">Caractéristiques du Badge :</p>
                                        <p>• Planche de 8 cartes au format standard par page A4</p>
                                        <p>• Liseré national Cameroun, cadre photo &amp; matricule</p>
                                        <p>• Code-barres de contrôle &amp; signature Proviseur</p>
                                    </div>
                                </div>
                            </div>

                            <button
                                onClick={handlePrintIdCards}
                                className="mt-8 w-full py-4 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-xl transition-all hover:opacity-90 active:scale-95 inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                Imprimer les Badges Élèves (A4)
                            </button>
                        </div>

                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
