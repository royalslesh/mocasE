<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\School;
use App\Models\SchoolFeeConfig;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SchoolFeeConfigController extends Controller
{
    /**
     * Détermine le school_id actif selon le rôle (même pattern que ExportController)
     */
    private function getSchoolId(): int
    {
        $user = Auth::user();
        if ($user->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return (int) $user->school_id;
    }

    /**
     * Page de configuration des tarifs (Proviseur / Super Admin uniquement)
     */
    public function index()
    {
        $schoolId = $this->getSchoolId();
        $school   = School::find($schoolId);

        $classes = Classe::where('school_id', $schoolId)
            ->orderBy('nom')
            ->with('feeConfig')
            ->get()
            ->map(function ($classe) {
                return [
                    'id'               => $classe->id,
                    'nom'              => $classe->nom,
                    'section'          => $classe->section,
                    'fee_config'       => $classe->feeConfig ? [
                        'id'                  => $classe->feeConfig->id,
                        'frais_inscription'   => $classe->feeConfig->frais_inscription,
                        'frais_scolarite_t1'  => $classe->feeConfig->frais_scolarite_t1,
                        'frais_scolarite_t2'  => $classe->feeConfig->frais_scolarite_t2,
                        'frais_scolarite_t3'  => $classe->feeConfig->frais_scolarite_t3,
                        'frais_apee'          => $classe->feeConfig->frais_apee,
                        'frais_annexes'       => $classe->feeConfig->frais_annexes,
                        'total_exigible'      => $classe->feeConfig->total_exigible,
                        'date_limite_t1'      => $classe->feeConfig->date_limite_t1?->format('Y-m-d'),
                        'date_limite_t2'      => $classe->feeConfig->date_limite_t2?->format('Y-m-d'),
                        'date_limite_t3'      => $classe->feeConfig->date_limite_t3?->format('Y-m-d'),
                    ] : null,
                ];
            });

        return Inertia::render('Proviseur/Fees/Index', [
            'classes' => $classes,
            'school'  => $school ? [
                'name'          => $school->name,
                'academic_year' => $school->academic_year ?? '2025/2026',
            ] : null,
        ]);
    }

    /**
     * Crée ou met à jour le tarif d'une classe (upsert)
     */
    public function store(Request $request)
    {
        $schoolId = $this->getSchoolId();

        $validated = $request->validate([
            'classe_id'           => 'required|exists:classes,id',
            'frais_inscription'   => 'required|integer|min:0',
            'frais_scolarite_t1'  => 'required|integer|min:0',
            'frais_scolarite_t2'  => 'required|integer|min:0',
            'frais_scolarite_t3'  => 'required|integer|min:0',
            'frais_apee'          => 'nullable|integer|min:0',
            'frais_annexes'       => 'nullable|integer|min:0',
            'date_limite_t1'      => 'nullable|date',
            'date_limite_t2'      => 'nullable|date',
            'date_limite_t3'      => 'nullable|date',
        ]);

        // S'assurer que la classe appartient bien à l'école
        $classe = Classe::where('id', $validated['classe_id'])
            ->where('school_id', $schoolId)
            ->firstOrFail();

        $config = SchoolFeeConfig::updateOrCreate(
            ['school_id' => $schoolId, 'classe_id' => $classe->id],
            [
                'frais_inscription'  => $validated['frais_inscription'],
                'frais_scolarite_t1' => $validated['frais_scolarite_t1'],
                'frais_scolarite_t2' => $validated['frais_scolarite_t2'],
                'frais_scolarite_t3' => $validated['frais_scolarite_t3'],
                'frais_apee'         => $validated['frais_apee'] ?? 0,
                'frais_annexes'      => $validated['frais_annexes'] ?? 0,
                'date_limite_t1'     => $validated['date_limite_t1'] ?? null,
                'date_limite_t2'     => $validated['date_limite_t2'] ?? null,
                'date_limite_t3'     => $validated['date_limite_t3'] ?? null,
            ]
        );

        AuditLogger::log(
            action: 'tarif_classe_modifie',
            category: 'configuration',
            description: "Mise à jour des tarifs pour la classe {$classe->nom} (Total exigible : " . number_format($config->total_exigible, 0, ',', ' ') . " FCFA)",
            targetLabel: "Classe {$classe->nom}",
            targetType: 'SchoolFeeConfig',
            targetId: $config->id,
            oldValues: null,
            newValues: $config->toArray(),
            schoolId: $schoolId
        );

        return back()->with('success', "Tarifs de la classe {$classe->nom} enregistrés avec succès.");
    }

    /**
     * Applique les mêmes tarifs à toutes les classes d'une section
     */
    public function applyToSection(Request $request)
    {
        $schoolId = $this->getSchoolId();

        $validated = $request->validate([
            'source_classe_id'    => 'required|exists:classes,id',
            'section'             => 'required|string',
        ]);

        $source = SchoolFeeConfig::where('school_id', $schoolId)
            ->where('classe_id', $validated['source_classe_id'])
            ->firstOrFail();

        $targets = Classe::where('school_id', $schoolId)
            ->where('section', $validated['section'])
            ->where('id', '!=', $validated['source_classe_id'])
            ->get();

        foreach ($targets as $classe) {
            SchoolFeeConfig::updateOrCreate(
                ['school_id' => $schoolId, 'classe_id' => $classe->id],
                [
                    'frais_inscription'  => $source->frais_inscription,
                    'frais_scolarite_t1' => $source->frais_scolarite_t1,
                    'frais_scolarite_t2' => $source->frais_scolarite_t2,
                    'frais_scolarite_t3' => $source->frais_scolarite_t3,
                    'frais_apee'         => $source->frais_apee,
                    'frais_annexes'      => $source->frais_annexes,
                    'date_limite_t1'     => $source->date_limite_t1,
                    'date_limite_t2'     => $source->date_limite_t2,
                    'date_limite_t3'     => $source->date_limite_t3,
                ]
            );
        }

        return back()->with('success', "Tarifs appliqués à toutes les classes de la section {$validated['section']}.");
    }
}
