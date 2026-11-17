<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Matiere;
use App\Models\SubjectGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BulletinStructureController extends Controller
{
    /**
     * Affiche l'interface de gestion de la structure du bulletin
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        $classes = Classe::where('school_id', $schoolId)
            ->orderBy('nom')
            ->get(['id', 'nom', 'niveau', 'section', 'level_id', 'filiere_id']);

        $selectedClasseId = $request->query('classe_id');
        if (!$selectedClasseId && $classes->isNotEmpty()) {
            $selectedClasseId = $classes->first()->id;
        }

        $selectedClasse = null;
        $groups = [];
        $unassignedSubjects = [];
        $availableSchoolSubjects = [];

        if ($selectedClasseId) {
            $selectedClasse = Classe::with(['level', 'filiere'])->find($selectedClasseId);

            if ($selectedClasse && $selectedClasse->school_id === $schoolId) {
                // Groupes de la classe
                $groups = SubjectGroup::where('classe_id', $selectedClasseId)
                    ->orderBy('ordre')
                    ->get();

                // Matières associées à la classe via le pivot matiere_classe
                $classeSubjects = DB::table('matiere_classe')
                    ->join('matieres', 'matieres.id', '=', 'matiere_classe.matiere_id')
                    ->where('matiere_classe.classe_id', $selectedClasseId)
                    ->select(
                        'matieres.id',
                        'matieres.nom',
                        'matieres.attribut',
                        'matieres.categori',
                        'matiere_classe.coefficient',
                        'matiere_classe.subject_group_id',
                        'matiere_classe.ordre'
                    )
                    ->orderBy('matiere_classe.ordre')
                    ->orderBy('matieres.nom')
                    ->get();

                // Grouper les matières par subject_group_id
                $subjectsByGroup = $classeSubjects->groupBy('subject_group_id');

                $groups = $groups->map(function ($grp) use ($subjectsByGroup) {
                    $mats = $subjectsByGroup->get($grp->id, collect());
                    return [
                        'id'         => $grp->id,
                        'nom'        => $grp->nom,
                        'ordre'      => $grp->ordre,
                        'matieres'   => $mats->values(),
                        'total_coef' => $mats->sum('coefficient'),
                    ];
                });

                // Matières de la classe sans groupe attribué
                $unassignedSubjects = $subjectsByGroup->get(null, collect())->values();

                // Toutes les matières de l'école non encore ajoutées à cette classe
                $existingMatiereIds = $classeSubjects->pluck('id')->toArray();
                $availableSchoolSubjects = Matiere::where('school_id', $schoolId)
                    ->whereNotIn('id', $existingMatiereIds)
                    ->orderBy('nom')
                    ->get(['id', 'nom', 'attribut', 'coef', 'categori']);
            }
        }

        return Inertia::render('Bulletin/Structure', [
            'classes'                 => $classes,
            'selectedClasseId'        => $selectedClasseId ? (int) $selectedClasseId : null,
            'selectedClasse'          => $selectedClasse,
            'groups'                  => $groups,
            'unassignedSubjects'      => $unassignedSubjects,
            'availableSchoolSubjects' => $availableSchoolSubjects,
        ]);
    }

    /**
     * Crée un nouveau groupe pour une classe
     */
    public function storeGroup(Request $request)
    {
        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'nom'       => 'required|string|max:150',
        ]);

        $classe = Classe::where('id', $request->classe_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        $maxOrdre = SubjectGroup::where('classe_id', $classe->id)->max('ordre') ?? 0;

        SubjectGroup::create([
            'school_id' => $classe->school_id,
            'classe_id' => $classe->id,
            'nom'       => trim($request->nom),
            'ordre'     => $maxOrdre + 1,
        ]);

        return redirect()->back()->with('success', "Groupe « {$request->nom} » créé avec succès.");
    }

    /**
     * Renomme ou modifie l'ordre d'un groupe
     */
    public function updateGroup(Request $request, $id)
    {
        $request->validate([
            'nom'   => 'required|string|max:150',
            'ordre' => 'nullable|integer',
        ]);

        $group = SubjectGroup::where('id', $id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        $group->nom = trim($request->nom);
        if ($request->has('ordre')) {
            $group->ordre = (int) $request->ordre;
        }
        $group->save();

        return redirect()->back()->with('success', "Groupe mis à jour.");
    }

    /**
     * Supprime un groupe (les matières passent en non-assignées)
     */
    public function deleteGroup(Request $request, $id)
    {
        $group = SubjectGroup::where('id', $id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        DB::table('matiere_classe')
            ->where('subject_group_id', $group->id)
            ->update(['subject_group_id' => null]);

        $group->delete();

        return redirect()->back()->with('success', "Groupe supprimé. Les matières restent dans la classe.");
    }

    /**
     * Réordonne la liste des groupes
     */
    public function reorderGroups(Request $request)
    {
        $request->validate([
            'classe_id'  => 'required|exists:classes,id',
            'group_ids'  => 'required|array',
            'group_ids.*'=> 'integer|exists:subject_groups,id',
        ]);

        $schoolId = $request->user()->school_id;

        foreach ($request->group_ids as $index => $groupId) {
            SubjectGroup::where('id', $groupId)
                ->where('school_id', $schoolId)
                ->where('classe_id', $request->classe_id)
                ->update(['ordre' => $index + 1]);
        }

        return redirect()->back()->with('success', "Ordre des groupes mis à jour.");
    }

    /**
     * Déplace ou met à jour une matière (groupe, position, coefficient)
     */
    public function updateSubject(Request $request)
    {
        $request->validate([
            'classe_id'        => 'required|exists:classes,id',
            'matiere_id'       => 'required|exists:matieres,id',
            'subject_group_id' => 'nullable|exists:subject_groups,id',
            'ordre'            => 'nullable|integer',
            'coefficient'      => 'nullable|numeric|min:0.5',
        ]);

        $classe = Classe::where('id', $request->classe_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        $update = [];
        if ($request->has('subject_group_id')) {
            $update['subject_group_id'] = $request->subject_group_id;
        }
        if ($request->has('ordre')) {
            $update['ordre'] = (int) $request->ordre;
        }
        if ($request->has('coefficient')) {
            $update['coefficient'] = $request->coefficient;
        }

        if (!empty($update)) {
            DB::table('matiere_classe')
                ->where('classe_id', $classe->id)
                ->where('matiere_id', $request->matiere_id)
                ->update($update);
        }

        return redirect()->back()->with('success', "Position de la matière enregistrée.");
    }

    /**
     * Sauvegarde en lot l'ordre des matières d'un groupe ou de toute la classe
     */
    public function batchUpdateSubjects(Request $request)
    {
        $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'items'     => 'required|array',
            'items.*.matiere_id'       => 'required|integer',
            'items.*.subject_group_id' => 'nullable|integer',
            'items.*.ordre'            => 'required|integer',
            'items.*.coefficient'      => 'nullable|numeric|min:0.5',
        ]);

        $classe = Classe::where('id', $request->classe_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        DB::transaction(function () use ($request, $classe) {
            foreach ($request->items as $item) {
                $payload = [
                    'subject_group_id' => $item['subject_group_id'] ?? null,
                    'ordre'            => (int) $item['ordre'],
                ];
                if (isset($item['coefficient'])) {
                    $payload['coefficient'] = $item['coefficient'];
                }

                DB::table('matiere_classe')
                    ->where('classe_id', $classe->id)
                    ->where('matiere_id', $item['matiere_id'])
                    ->update($payload);
            }
        });

        return redirect()->back()->with('success', "Structure du bulletin synchronisée avec succès.");
    }

    /**
     * Ajoute une matière du collège/lycée à la classe avec son groupe et coefficient
     */
    public function attachSubject(Request $request)
    {
        $request->validate([
            'classe_id'        => 'required|exists:classes,id',
            'matiere_id'       => 'required|exists:matieres,id',
            'subject_group_id' => 'nullable|exists:subject_groups,id',
            'coefficient'      => 'nullable|numeric|min:0.5',
        ]);

        $classe = Classe::where('id', $request->classe_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        $matiere = Matiere::where('id', $request->matiere_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        $coef = $request->coefficient ?: ($matiere->coef ?: 1);

        $maxOrdre = DB::table('matiere_classe')
            ->where('classe_id', $classe->id)
            ->where('subject_group_id', $request->subject_group_id)
            ->max('ordre') ?? 0;

        DB::table('matiere_classe')->updateOrInsert(
            [
                'classe_id'  => $classe->id,
                'matiere_id' => $matiere->id,
            ],
            [
                'subject_group_id' => $request->subject_group_id,
                'coefficient'      => $coef,
                'ordre'            => $maxOrdre + 1,
                'updated_at'       => now(),
            ]
        );

        return redirect()->back()->with('success', "Matière {$matiere->nom} ajoutée à la classe.");
    }

    /**
     * Retire une matière de la classe
     */
    public function detachSubject(Request $request)
    {
        $request->validate([
            'classe_id'  => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
        ]);

        $classe = Classe::where('id', $request->classe_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        DB::table('matiere_classe')
            ->where('classe_id', $classe->id)
            ->where('matiere_id', $request->matiere_id)
            ->delete();

        return redirect()->back()->with('success', "Matière retirée de la classe.");
    }

    /**
     * Initialisation automatique des groupes officiels (Standard Cameroun APC)
     */
    public function autoInitialize(Request $request)
    {
        $request->validate([
            'classe_id' => 'required|exists:classes,id',
        ]);

        $classe = Classe::where('id', $request->classe_id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();

        DB::transaction(function () use ($classe) {
            // Créer les 3 groupes officiels APC s'ils n'existent pas
            $g1 = SubjectGroup::firstOrCreate(
                ['classe_id' => $classe->id, 'nom' => 'Groupe 1 : Matières Fondamentales / Scientifiques'],
                ['school_id' => $classe->school_id, 'ordre' => 1]
            );

            $g2 = SubjectGroup::firstOrCreate(
                ['classe_id' => $classe->id, 'nom' => 'Groupe 2 : Langues & Littérature'],
                ['school_id' => $classe->school_id, 'ordre' => 2]
            );

            $g3 = SubjectGroup::firstOrCreate(
                ['classe_id' => $classe->id, 'nom' => 'Groupe 3 : Développement Personnel & Pratiques'],
                ['school_id' => $classe->school_id, 'ordre' => 3]
            );

            // Dispatcher les matières actuelles de la classe
            $subjects = DB::table('matiere_classe')
                ->join('matieres', 'matieres.id', '=', 'matiere_classe.matiere_id')
                ->where('matiere_classe.classe_id', $classe->id)
                ->select('matiere_classe.id as pivot_id', 'matieres.nom', 'matieres.attribut')
                ->get();

            $orderG1 = 1;
            $orderG2 = 1;
            $orderG3 = 1;

            foreach ($subjects as $s) {
                $nom = strtolower($s->nom);

                if (
                    str_contains($nom, 'math') || str_contains($nom, 'physiq') ||
                    str_contains($nom, 'chim') || str_contains($nom, 'svt') ||
                    str_contains($nom, 'biolog') || str_contains($nom, 'techno') ||
                    str_contains($nom, 'info') || str_contains($nom, 'scient')
                ) {
                    $targetGroup = $g1->id;
                    $order = $orderG1++;
                } elseif (
                    str_contains($nom, 'francais') || str_contains($nom, 'français') ||
                    str_contains($nom, 'anglais') || str_contains($nom, 'english') ||
                    str_contains($nom, 'litterature') || str_contains($nom, 'littérature') ||
                    str_contains($nom, 'hist') || str_contains($nom, 'geo') ||
                    str_contains($nom, 'philo')
                ) {
                    $targetGroup = $g2->id;
                    $order = $orderG2++;
                } else {
                    $targetGroup = $g3->id;
                    $order = $orderG3++;
                }

                DB::table('matiere_classe')
                    ->where('id', $s->pivot_id)
                    ->update([
                        'subject_group_id' => $targetGroup,
                        'ordre'            => $order,
                    ]);
            }
        });

        return redirect()->back()->with('success', "Structure officielle initialisée pour la classe.");
    }

    /**
     * Duplique la structure d'une classe source vers une ou plusieurs classes cibles
     */
    public function duplicateStructure(Request $request)
    {
        $request->validate([
            'source_classe_id' => 'required|exists:classes,id',
            'target_classe_ids'=> 'required|array|min:1',
            'target_classe_ids.*' => 'integer|exists:classes,id',
        ]);

        $schoolId = $request->user()->school_id;

        $sourceClasse = Classe::where('id', $request->source_classe_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();

        $sourceGroups = SubjectGroup::where('classe_id', $sourceClasse->id)
            ->orderBy('ordre')
            ->get();

        $sourceSubjects = DB::table('matiere_classe')
            ->where('classe_id', $sourceClasse->id)
            ->get();

        DB::transaction(function () use ($request, $schoolId, $sourceGroups, $sourceSubjects) {
            foreach ($request->target_classe_ids as $targetId) {
                // Ne pas dupliquer sur soi-même
                if ($targetId == $request->source_classe_id) continue;

                // Map des anciens group_id vers nouveaux group_id
                $groupMapping = [];

                // Supprimer anciens groupes de la cible
                SubjectGroup::where('classe_id', $targetId)
                    ->where('school_id', $schoolId)
                    ->delete();

                // Recréer les groupes
                foreach ($sourceGroups as $sg) {
                    $newGroup = SubjectGroup::create([
                        'school_id' => $schoolId,
                        'classe_id' => $targetId,
                        'nom'       => $sg->nom,
                        'ordre'     => $sg->ordre,
                    ]);
                    $groupMapping[$sg->id] = $newGroup->id;
                }

                // Recréer les matières dans la classe cible
                foreach ($sourceSubjects as $subj) {
                    $newGroupId = $subj->subject_group_id ? ($groupMapping[$subj->subject_group_id] ?? null) : null;

                    DB::table('matiere_classe')->updateOrInsert(
                        [
                            'classe_id'  => $targetId,
                            'matiere_id' => $subj->matiere_id,
                        ],
                        [
                            'subject_group_id' => $newGroupId,
                            'coefficient'      => $subj->coefficient,
                            'ordre'            => $subj->ordre,
                            'updated_at'       => now(),
                        ]
                    );
                }
            }
        });

        return redirect()->back()->with('success', "Structure dupliquée vers les classes sélectionnées avec succès.");
    }
}
