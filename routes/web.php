<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SchoolBrandingController;
use App\Http\Controllers\ClasseController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public / Visitor Routes
Route::get('/', [VisitorController::class, 'welcome'])->name('welcome');
Route::get('/schools', [VisitorController::class, 'schools'])->name('visitor.schools');
Route::get('/schools/{school}/details', [VisitorController::class, 'schoolDetails'])->name('visitor.schoolDetails');
Route::post('/schools/{school}/admission', [VisitorController::class, 'submitAdmission'])
    ->middleware('throttle:10,1')
    ->name('visitor.admission');
// Accès bulletin par matricule (parents/visiteurs publics)
Route::get('/bulletin/{matricule}', [VisitorController::class, 'showBulletin'])->name('visitor.bulletin');
// Téléchargement PDF public du bulletin (parents, sans authentification)
Route::get('/bulletin/{matricule}/pdf', [VisitorController::class, 'downloadBulletinPdf'])->name('visitor.bulletin.pdf');
Route::get('/bulletin/{matricule}/excel', [VisitorController::class, 'downloadBulletinPdf'])->name('visitor.bulletin.excel');
// Annales publiques par matricule élève (visiteurs — sujet seulement, jamais corrigé)
Route::get('/annales/{matricule}', [VisitorController::class, 'showAnnales'])->name('visitor.annales');
Route::get('/annales/{matricule}/epreuve/{epreuve_id}/pdf', [VisitorController::class, 'downloadAnnalePdf'])->name('visitor.annales.pdf');

// Flyer officiel de presentation MOCAS (Apercu HTML et Telechargement PDF)
Route::get('/flyer', function () {
    return view('pdf.flyer_mocas');
})->name('flyer.preview');

Route::get('/flyer/pdf', function () {
    if (app()->bound('dompdf.wrapper')) {
        $pdf = app('dompdf.wrapper');
        $pdf->loadView('pdf.flyer_mocas');
        $pdf->setPaper('A4', 'portrait');
        return $pdf->download('Plaquette_Presentation_MOCAS.pdf');
    }
    return view('pdf.flyer_mocas');
})->name('flyer.pdf');


// =================================================================
// MOCAS — Assistant IA natif (public + authentifié + super admin)
// =================================================================

// Endpoint public MOCAS (visiteurs non authentifiés)
Route::post('/mocas/chat', [\App\Http\Controllers\MocasController::class, 'chat'])
    ->name('mocas.chat')
    ->middleware('throttle:30,1');

Route::get('/mocas/status', [\App\Http\Controllers\MocasController::class, 'status'])
    ->name('mocas.status')
    ->middleware('throttle:60,1');

// Notifications MOCAS (requiert auth)
Route::prefix('api/mocas')->middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::get('/notifications', function (\Illuminate\Http\Request $req) {
        $user    = $req->user();
        $service = app(\App\Services\MocasNotificationService::class);
        $notifs  = $service->getUnreadNotifications($user);
        return response()->json([
            'notifications' => $notifs->map(fn($n) => [
                'id'         => $n->id,
                'message'    => $n->message,
                'type'       => $n->type,
                'priority'   => $n->priority,
                'payload'    => $n->payload,
                'created_at' => $n->created_at?->toISOString(),
            ]),
            'unread_count' => $notifs->count(),
        ]);
    })->name('mocas.notifications.index');

    Route::post('/notifications/{id}/read', function (\Illuminate\Http\Request $req, int $id) {
        $service = app(\App\Services\MocasNotificationService::class);
        $ok      = $service->markAsRead($req->user(), $id);
        return response()->json(['success' => $ok]);
    })->name('mocas.notifications.read');

    Route::post('/notifications/read-all', function (\Illuminate\Http\Request $req) {
        $service = app(\App\Services\MocasNotificationService::class);
        $service->markAllAsRead($req->user());
        return response()->json(['success' => true]);
    })->name('mocas.notifications.read_all');
});


Route::middleware(['auth', 'verified', 'school.isolate'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Super Admin Routes
    Route::middleware(['role:super_admin'])->group(function () {
        Route::get('/super-admin/schools', [SuperAdminController::class, 'index'])->name('superadmin.schools.index');
        Route::post('/super-admin/schools', [SuperAdminController::class, 'storeSchool'])->name('superadmin.schools.store');

        // These actions are ALWAYS available to Super Admin (regardless of consent):
        // - Suspending/unsuspending a school (toggle)
        // - Toggling consent status
        
        // MOCAS — Gestion accès par établissement (Super Admin)
        Route::post('/super-admin/schools/{school}/mocas/trial', [\App\Http\Controllers\MocasController::class, 'startTrial'])->name('mocas.trial');
        Route::post('/super-admin/schools/{school}/mocas/activate', [\App\Http\Controllers\MocasController::class, 'activatePaid'])->name('mocas.activate');
        Route::post('/super-admin/schools/{school}/mocas/restrict', [\App\Http\Controllers\MocasController::class, 'restrict'])->name('mocas.restrict');

        Route::post('/super-admin/schools/{school}/toggle', [SuperAdminController::class, 'toggleSchoolStatus'])->name('superadmin.schools.toggle');
        Route::post('/super-admin/schools/{school}/consent/toggle', [SuperAdminController::class, 'toggleSuperAdminConsent'])->name('superadmin.schools.consent.toggle');
        Route::post('/super-admin/schools/{school}/change-proviseur', [SuperAdminController::class, 'changeProviseur'])->name('superadmin.schools.change_proviseur');

        // ── Gestion Licences & Droits d'accès ──────────────────────────────
        Route::get('/super-admin/licenses', [\App\Http\Controllers\SuperAdmin\LicenseController::class, 'index'])->name('superadmin.licenses.index');
        Route::post('/super-admin/licenses/{school}/action', [\App\Http\Controllers\SuperAdmin\LicenseController::class, 'action'])->name('superadmin.licenses.action');

        // These actions require the school's consent (manage dashboard & edit school info):
        Route::middleware(['consent'])->group(function () {
            Route::get('/super-admin/schools/{school}/manage', [SuperAdminController::class, 'manage'])->middleware('password.confirm')->name('superadmin.schools.manage');
            Route::patch('/super-admin/schools/{school}', [SuperAdminController::class, 'update'])->name('superadmin.schools.update');
        });
    });

    // Branding / Identity (Proviseur)
    Route::middleware(['role:proviseur'])->group(function () {
        Route::get('/my-school/branding', [SchoolBrandingController::class, 'edit'])->name('school.branding.edit');
        Route::post('/my-school/branding', [SchoolBrandingController::class, 'update'])->name('school.branding.update');
        Route::post('/my-school/consent/toggle', [SchoolBrandingController::class, 'toggleConsent'])->name('school.consent.toggle');
        
        // Academic Toggles
        Route::post('/my-school/academic/grades-toggle', [SchoolBrandingController::class, 'toggleGrades'])->name('school.academic.grades_toggle');
        Route::post('/my-school/academic/reports-toggle', [SchoolBrandingController::class, 'toggleReports'])->name('school.academic.reports_toggle');
    });

    // Options non disponibles -> Coming Soon
    Route::get('/settings', function () {
        return Inertia::render('ComingSoon');
    })->name('settings.edit');
    Route::get('/coming-soon', function () {
        return Inertia::render('ComingSoon');
    })->name('coming.soon');

    // Academic Management (Proviseur & Censeur)
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur'])->group(function () {
        // Importation en masse d'élèves par classe (Mode classique)
        Route::get('/students/import', [\App\Http\Controllers\StudentImportController::class, 'showImport'])->name('students.import');
        Route::post('/students/import', [\App\Http\Controllers\StudentImportController::class, 'processImport'])->name('students.import.process');
        Route::get('/students/import/template', [\App\Http\Controllers\StudentImportController::class, 'downloadTemplate'])->name('students.import.template');

        // Importation Universelle Intelligente (SQL, Excel, CSV avec Mapping interactif)
        Route::get('/students/universal-import', [\App\Http\Controllers\UniversalImportController::class, 'index'])->name('students.universal_import.index');
        Route::post('/students/universal-import/analyze', [\App\Http\Controllers\UniversalImportController::class, 'analyze'])->name('students.universal_import.analyze');
        Route::post('/students/universal-import/execute', [\App\Http\Controllers\UniversalImportController::class, 'execute'])->name('students.universal_import.execute');

        Route::resource('students', StudentController::class)->except(['index']);
        Route::post('/students/{student}/reinstate', [StudentController::class, 'reinstate'])->name('students.reinstate');
        Route::resource('subjects', SubjectController::class);
        Route::resource('levels', LevelController::class);
        Route::post('/levels/seed-cycle', [LevelController::class, 'seedCycle'])->name('levels.seed_cycle');
        Route::resource('classes', ClasseController::class);
        Route::post('/classes/{classe}/sequence-auth', [ClasseController::class, 'toggleSequenceAuth'])->name('classes.sequence.auth');
        Route::post('/classes/sequence-auth-all', [ClasseController::class, 'toggleAllClassesSequence'])->name('classes.sequence.auth.all');
    });

    // Enseignant Routes
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur,enseignant'])->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/grades/create', [GradeController::class, 'create'])->name('grades.create');
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
        Route::post('/grades/single', [GradeController::class, 'storeSingle'])->name('grades.single');
        Route::post('/extensions/request', [\App\Http\Controllers\DeadlineController::class, 'requestExtension'])->name('extensions.request');

        // Module de Conception des Épreuves & Examens (Enseignants & Direction)
        Route::get('/epreuves', [\App\Http\Controllers\EpreuveController::class, 'index'])->name('epreuves.index');
        Route::get('/epreuves/create', [\App\Http\Controllers\EpreuveController::class, 'create'])->name('epreuves.create');
        Route::post('/epreuves', [\App\Http\Controllers\EpreuveController::class, 'store'])->name('epreuves.store');
        Route::post('/epreuves/upload-image', [\App\Http\Controllers\EpreuveController::class, 'uploadImage'])->name('epreuves.upload_image');
        Route::get('/epreuves/{id}/edit', [\App\Http\Controllers\EpreuveController::class, 'edit'])->name('epreuves.edit');
        Route::post('/epreuves/{id}/save-structure', [\App\Http\Controllers\EpreuveController::class, 'saveStructure'])->name('epreuves.save_structure');
        Route::post('/epreuves/{id}/submit', [\App\Http\Controllers\EpreuveController::class, 'submit'])->name('epreuves.submit');
        Route::post('/epreuves/{id}/review', [\App\Http\Controllers\EpreuveController::class, 'review'])->name('epreuves.review');
        Route::delete('/epreuves/{id}', [\App\Http\Controllers\EpreuveController::class, 'destroy'])->name('epreuves.destroy');
        Route::get('/epreuves/{id}/pdf/{mode?}', [\App\Http\Controllers\EpreuveController::class, 'downloadPdf'])->name('epreuves.pdf');
        // Annales (toutes épreuves validées) — personnel authentifié
        Route::get('/annales', [\App\Http\Controllers\EpreuveController::class, 'annales'])->name('epreuves.annales');

        // Espace Maîtresse (Primaire / Maternelle : Profils élèves, Fiches à colorier/lire/dictée, Cahier de texte virtuel)
        Route::get('/maitresse', [\App\Http\Controllers\MaitresseController::class, 'index'])->name('maitresse.workspace');
        Route::post('/maitresse/skill-profiles', [\App\Http\Controllers\MaitresseController::class, 'storeSkillProfile'])->name('maitresse.skill_profiles.store');
        Route::post('/maitresse/sheets', [\App\Http\Controllers\MaitresseController::class, 'storeSheet'])->name('maitresse.sheets.store');
        Route::get('/maitresse/sheets/{id}/pdf', [\App\Http\Controllers\MaitresseController::class, 'downloadSheetPdf'])->name('maitresse.sheets.pdf');
        Route::post('/maitresse/logbooks', [\App\Http\Controllers\MaitresseController::class, 'storeLogbook'])->name('maitresse.logbooks.store');
        Route::post('/maitresse/logbooks/{id}/review', [\App\Http\Controllers\MaitresseController::class, 'reviewLogbook'])->name('maitresse.logbooks.review');
    });

    // Student & Report Routes
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur,enseignant,etudiant'])->group(function () {
        Route::get('/reports/{id}', [ReportController::class, 'show'])->name('reports.show');
        Route::post('/reports/{id}/sign', [ReportController::class, 'sign'])->name('reports.sign');
        // PDF Downloads
        Route::get('/reports/{id}/pdf/seq/{sequence}', [ReportController::class, 'downloadPdf'])->name('reports.pdf.seq');
        Route::get('/reports/{id}/pdf/tri/{trimestre}', [ReportController::class, 'downloadPdfTrimestre'])->name('reports.pdf.tri');
        Route::get('/reports/class/{classeId}/sequence/{sequence?}', [ReportController::class, 'classBulletins'])->name('reports.class.bulletins');
        Route::get('/reports/{id}/excel/seq/{sequence}', [ReportController::class, 'downloadExcel'])->name('reports.excel.seq');
        Route::get('/reports/{id}/excel/tri/{trimestre}', [ReportController::class, 'downloadExcelTrimestre'])->name('reports.excel.tri');
        Route::get('/reports/class/{classeId}/excel/sequence/{sequence?}', [ReportController::class, 'classBulletinsExcel'])->name('reports.class.excel');
        // Tableaux d'Honneur (Moyenne >= 14/20)
        Route::get('/reports/{id}/tableau-honneur/seq/{sequence}', [ReportController::class, 'downloadTableauHonneur'])->name('reports.tableau.seq');
        Route::get('/reports/{id}/tableau-honneur/tri/{trimestre}', [ReportController::class, 'downloadTableauHonneurTrimestre'])->name('reports.tableau.tri');
        Route::get('/reports/class/{classeId}/tableau-honneur/seq/{sequence}', [ReportController::class, 'classTableauHonneur'])->name('reports.class.tableau');
    });

    // Prof Principal (Proviseur & Censeur)
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur'])->group(function () {
        Route::put('/classes/{classeId}/principal', [ReportController::class, 'setPrincipalTeacher'])->name('classes.principal');

        // Structure & Groupes des Bulletins
        Route::get('/bulletin-structure', [\App\Http\Controllers\BulletinStructureController::class, 'index'])->name('bulletin.structure.index');
        Route::post('/bulletin-structure/groups', [\App\Http\Controllers\BulletinStructureController::class, 'storeGroup'])->name('bulletin.structure.group.store');
        Route::put('/bulletin-structure/groups/{id}', [\App\Http\Controllers\BulletinStructureController::class, 'updateGroup'])->name('bulletin.structure.group.update');
        Route::delete('/bulletin-structure/groups/{id}', [\App\Http\Controllers\BulletinStructureController::class, 'deleteGroup'])->name('bulletin.structure.group.delete');
        Route::post('/bulletin-structure/groups/reorder', [\App\Http\Controllers\BulletinStructureController::class, 'reorderGroups'])->name('bulletin.structure.group.reorder');
        Route::post('/bulletin-structure/subjects/update', [\App\Http\Controllers\BulletinStructureController::class, 'updateSubject'])->name('bulletin.structure.subject.update');
        Route::post('/bulletin-structure/subjects/batch-update', [\App\Http\Controllers\BulletinStructureController::class, 'batchUpdateSubjects'])->name('bulletin.structure.subject.batch_update');
        Route::post('/bulletin-structure/subjects/attach', [\App\Http\Controllers\BulletinStructureController::class, 'attachSubject'])->name('bulletin.structure.subject.attach');
        Route::post('/bulletin-structure/subjects/detach', [\App\Http\Controllers\BulletinStructureController::class, 'detachSubject'])->name('bulletin.structure.subject.detach');
        Route::post('/bulletin-structure/auto-init', [\App\Http\Controllers\BulletinStructureController::class, 'autoInitialize'])->name('bulletin.structure.auto_init');
        Route::post('/bulletin-structure/duplicate', [\App\Http\Controllers\BulletinStructureController::class, 'duplicateStructure'])->name('bulletin.structure.duplicate');
    });

    // Staff Management & Deadlines (Proviseur specific)
    Route::middleware(['role:super_admin,proviseur'])->group(function () {
        Route::get('/staff', [\App\Http\Controllers\ProviseurController::class, 'staffIndex'])->name('proviseur.staff.index');
        Route::post('/staff', [\App\Http\Controllers\ProviseurController::class, 'storeStaff'])->name('proviseur.staff.store');
        Route::put('/staff/{user}', [\App\Http\Controllers\ProviseurController::class, 'updateStaff'])->name('proviseur.staff.update');
        Route::delete('/staff/{user}', [\App\Http\Controllers\ProviseurController::class, 'destroyStaff'])->name('proviseur.staff.destroy');
        // Mise ÃÆÂÂ  jour mot de passe du personnel
        Route::put('/staff/{user}/password', [\App\Http\Controllers\ProviseurController::class, 'updatePassword'])->name('proviseur.staff.password');
        
        // Deadlines & Extensions
        Route::get('/deadlines', [\App\Http\Controllers\DeadlineController::class, 'index'])->name('proviseur.deadlines.index');
        Route::post('/deadlines', [\App\Http\Controllers\DeadlineController::class, 'storeDeadlines'])->name('proviseur.deadlines.store');
        Route::post('/deadlines/toggle-sequence', [\App\Http\Controllers\DeadlineController::class, 'toggleSequence'])->name('proviseur.deadlines.toggle_sequence');
        Route::put('/extensions/{extension}/respond', [\App\Http\Controllers\DeadlineController::class, 'respondToExtension'])->name('proviseur.extensions.respond');

        // Clôture d'Année & Délibérations
        Route::get('/year-closure', [\App\Http\Controllers\YearClosureController::class, 'index'])->name('year.closure.index');
        Route::post('/year-closure/thresholds', [\App\Http\Controllers\YearClosureController::class, 'updateThresholds'])->name('year.closure.thresholds');
        Route::post('/year-closure/calculate', [\App\Http\Controllers\YearClosureController::class, 'calculate'])->name('year.closure.calculate');
        Route::put('/year-closure/students/{student}', [\App\Http\Controllers\YearClosureController::class, 'updateStudentDecision'])->name('year.closure.students.update');
        Route::put('/year-closure/classes/{classe}/progression', [\App\Http\Controllers\YearClosureController::class, 'updateClassProgression'])->name('year.closure.classes.progression');
        Route::post('/year-closure/close', [\App\Http\Controllers\YearClosureController::class, 'closeYear'])->name('year.closure.close');
    });

    // Module Discipline (Proviseur, Censeur, Surveillant)
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur,surveillant'])->group(function () {
        Route::get('/discipline', [\App\Http\Controllers\DisciplineController::class, 'index'])->name('discipline.index');
        Route::get('/discipline/classe/{classe}', [\App\Http\Controllers\DisciplineController::class, 'classe'])->name('discipline.classe');
        Route::post('/discipline', [\App\Http\Controllers\DisciplineController::class, 'store'])->name('discipline.store');
        Route::delete('/discipline/{disciplineRecord}', [\App\Http\Controllers\DisciplineController::class, 'destroy'])->name('discipline.destroy');
        Route::delete('/discipline/{disciplineRecord}', [\App\Http\Controllers\DisciplineController::class, 'destroy'])->name('discipline.destroy');
        // Feuille d'Appel Journalière pour le Surveillant Général & la Direction
        Route::get('/attendance/daily-sheet', [\App\Http\Controllers\TimetableController::class, 'dailySheet'])->name('attendance.daily_sheet');
        Route::get('/school/subscription', [\App\Http\Controllers\SubscriptionPaymentController::class, 'index'])->name('school.subscription.index');
        Route::post('/school/subscription/submit', [\App\Http\Controllers\SubscriptionPaymentController::class, 'submitPayment'])->name('school.subscription.submit');
        Route::get('/attendance/scan', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.scan');
        Route::post('/attendance/batch', [\App\Http\Controllers\AttendanceController::class, 'storeBatch'])->name('attendance.store_batch');
    });

    // Export / Impression PDF & Emplois du Temps (Proviseur + Censeur)
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur'])->group(function () {
        Route::get('/exports', [\App\Http\Controllers\ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/students', [\App\Http\Controllers\ExportController::class, 'studentList'])->name('exports.students');
        Route::get('/exports/students/excel', [\App\Http\Controllers\ExportController::class, 'studentList'])->name('exports.students.excel');
        Route::get('/exports/staff', [\App\Http\Controllers\ExportController::class, 'staffList'])->name('exports.staff');
        Route::get('/exports/staff/excel', [\App\Http\Controllers\ExportController::class, 'staffList'])->name('exports.staff.excel');
        Route::get('/exports/id-cards', [\App\Http\Controllers\ExportController::class, 'idCards'])->name('exports.id_cards');
        Route::get('/exports/students/csv', [\App\Http\Controllers\ExportController::class, 'studentListCsv'])->name('exports.students.csv');
        Route::get('/exports/pv-deliberation', [\App\Http\Controllers\ExportController::class, 'pvDeliberation'])->name('exports.pv_deliberation');

        // Gestion des Emplois du Temps par la Direction
        Route::get('/timetables', [\App\Http\Controllers\TimetableController::class, 'index'])->name('timetables.index');
        Route::post('/timetables', [\App\Http\Controllers\TimetableController::class, 'store'])->name('timetables.store');
        Route::delete('/timetables/{timetable}', [\App\Http\Controllers\TimetableController::class, 'destroy'])->name('timetables.destroy');
        Route::post('/timetables/generate-template', [\App\Http\Controllers\TimetableController::class, 'generateTemplate'])->name('timetables.template');
    });
    // ========================================================
    // Module Finances & Scolarité
    // ========================================================

    // Tarifs scolaires (Proviseur / Super Admin uniquement)
    Route::middleware(['role:super_admin,proviseur'])->group(function () {
        Route::get('/fees/tarifs', [\App\Http\Controllers\SchoolFeeConfigController::class, 'index'])->name('fees.tarifs.index');
        Route::post('/fees/tarifs', [\App\Http\Controllers\SchoolFeeConfigController::class, 'store'])->name('fees.tarifs.store');
        Route::post('/fees/tarifs/apply-section', [\App\Http\Controllers\SchoolFeeConfigController::class, 'applyToSection'])->name('fees.tarifs.apply_section');
    });

    // Guichet de caisse & Finances (Comptable + Proviseur + Vice-Principal + Super Admin)
    Route::middleware(['role:super_admin,proviseur,vice_principal,comptable'])->group(function () {
        Route::get('/finances/caisse', [\App\Http\Controllers\StudentPaymentController::class, 'index'])->name('caisse.index');
        Route::post('/finances/caisse', [\App\Http\Controllers\StudentPaymentController::class, 'store'])->name('caisse.store');
        Route::put('/finances/caisse/payments/{id}', [\App\Http\Controllers\StudentPaymentController::class, 'updatePayment'])->name('caisse.payment.update');
        Route::get('/finances/caisse/search', [\App\Http\Controllers\StudentPaymentController::class, 'searchStudents'])->name('caisse.search');
        Route::get('/finances/caisse/recu/{id}', [\App\Http\Controllers\StudentPaymentController::class, 'printReceipt'])->name('caisse.receipt');

        // État Financier & Recouvrement
        Route::get('/finances/etat-financier', [\App\Http\Controllers\StudentPaymentController::class, 'etatFinancier'])->name('finances.etat_financier');
        Route::get('/finances/etat-financier/print', [\App\Http\Controllers\StudentPaymentController::class, 'printEtatFinancier'])->name('finances.etat_financier.print');
        Route::get('/finances/etat-financier/excel', [\App\Http\Controllers\StudentPaymentController::class, 'printEtatFinancier'])->name('finances.etat_financier.excel');
    });

    // Annales Super Admin — toutes épreuves de tous les établissements
    Route::middleware(['role:super_admin'])->group(function () {
                Route::get('/super-admin/annales', [\App\Http\Controllers\EpreuveController::class, 'annalesAdmin'])->name('epreuves.annales.admin');

        // Studio d'Entraînement & Cerveau MOCAS
        Route::get('/super-admin/mocas/brain', [\App\Http\Controllers\MocasTrainingController::class, 'index'])->name('superadmin.mocas.brain');
        Route::post('/super-admin/mocas/settings', [\App\Http\Controllers\MocasTrainingController::class, 'updateSettings'])->name('superadmin.mocas.settings.update');
        Route::post('/super-admin/mocas/knowledge', [\App\Http\Controllers\MocasTrainingController::class, 'storeKnowledge'])->name('superadmin.mocas.knowledge.store');
        Route::put('/super-admin/mocas/knowledge/{id}', [\App\Http\Controllers\MocasTrainingController::class, 'updateKnowledge'])->name('superadmin.mocas.knowledge.update');
        Route::delete('/super-admin/mocas/knowledge/{id}', [\App\Http\Controllers\MocasTrainingController::class, 'deleteKnowledge'])->name('superadmin.mocas.knowledge.destroy');
        Route::post('/super-admin/mocas/test-chat', [\App\Http\Controllers\MocasTrainingController::class, 'testChat'])->name('superadmin.mocas.test_chat');
        Route::post('/super-admin/mocas/learn-correction', [\App\Http\Controllers\MocasTrainingController::class, 'learnCorrection'])->name('superadmin.mocas.learn_correction');
    });

    // Journal d'Audit & Non-Répudiation (Tous les profils habilités SAUF Enseignants)
    Route::middleware(['role:super_admin,proviseur,vice_principal,censeur,comptable'])->group(function () {
        Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/audit-logs/export/excel', [\App\Http\Controllers\AuditLogController::class, 'exportExcel'])->name('audit.excel');
    });

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__ . '/auth.php';
