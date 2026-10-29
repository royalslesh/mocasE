<?php

namespace App\Services;

use App\Models\MocasNotification;
use App\Models\Note;
use App\Models\TeacherAssignment;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\School;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * MocasNotificationService
 *
 * Détecte les notes manquantes par enseignant sur une séquence ouverte,
 * génère des notifications persistantes en base et expose les helpers
 * de lecture / marquage lu pour l'API et le frontend.
 */
class MocasNotificationService
{
    /**
     * Détecte les notes manquantes pour un enseignant sur une séquence donnée
     * et crée/met à jour une notification persistante en base.
     */
    public function checkMissingGradesForTeacher(User $teacher, School $school, int $sequence): void
    {
        $assignments = TeacherAssignment::where('user_id', $teacher->id)
            ->where('school_id', $school->id)
            ->with(['classe', 'subject'])
            ->get();

        if ($assignments->isEmpty()) {
            return;
        }

        // Étendre les affectations globales (classe_id null) à toutes les classes de l'école
        $expandedAssignments = collect();
        foreach ($assignments as $assignment) {
            if ($assignment->classe_id !== null) {
                $expandedAssignments->push($assignment);
            } else {
                $allClasses = Classe::where('school_id', $school->id)->get();
                foreach ($allClasses as $classe) {
                    $clone = clone $assignment;
                    $clone->classe_id = $classe->id;
                    $clone->setRelation('classe', $classe);
                    $expandedAssignments->push($clone);
                }
            }
        }

        $manquantesParClasseMatiere = [];
        $totalManquantes = 0;

        foreach ($expandedAssignments as $assignment) {
            $classeId  = $assignment->classe_id;
            $matiereId = $assignment->subject_id ?? null;

            if (!$classeId || !$matiereId) {
                continue;
            }

            $eleveIds = Eleve::where('classe_id', $classeId)
                ->where('school_id', $school->id)
                ->pluck('id');

            if ($eleveIds->isEmpty()) {
                continue;
            }

            $notesSaisies = Note::where('classe_id', $classeId)
                ->where('matiere_id', $matiereId)
                ->where('sequence', $sequence)
                ->whereIn('eleve_id', $eleveIds)
                ->pluck('eleve_id')
                ->toArray();

            $manquantes = $eleveIds->diff($notesSaisies);

            if ($manquantes->isNotEmpty()) {
                $classeNom  = $assignment->classe?->nom ?? "Classe #{$classeId}";
                $matiereNom = $assignment->subject?->nom ?? "Matière #{$matiereId}";
                $manquantesParClasseMatiere[] = [
                    'classe'        => $classeNom,
                    'matiere'       => $matiereNom,
                    'classe_id'     => $classeId,
                    'matiere_id'    => $matiereId,
                    'nb_manquantes' => $manquantes->count(),
                ];
                $totalManquantes += $manquantes->count();
            }
        }

        $refKey = "missing_grades_t{$teacher->id}_s{$school->id}_seq{$sequence}";

        if ($totalManquantes === 0) {
            // Tout saisi : marquer comme résolu
            MocasNotification::where('reference_key', $refKey)
                ->where('user_id', $teacher->id)
                ->update(['task_resolved' => true]);
            return;
        }

        // Construire le message lisible
        $lignes = [];
        foreach ($manquantesParClasseMatiere as $item) {
            $lignes[] = "• **{$item['nb_manquantes']} note(s)** manquante(s) en **{$item['matiere']}** — Classe **{$item['classe']}**";
        }
        $message = "📋 **Séquence {$sequence}** — Il vous reste **{$totalManquantes} note(s)** à saisir :\n\n"
            . implode("\n", $lignes)
            . "\n\nAccédez à la saisie pour compléter votre travail.";

        MocasNotification::updateOrCreate(
            ['user_id' => $teacher->id, 'reference_key' => $refKey],
            [
                'school_id'     => $school->id,
                'type'          => 'missing_grades',
                'payload'       => [
                    'sequence' => $sequence,
                    'details'  => $manquantesParClasseMatiere,
                    'total'    => $totalManquantes,
                ],
                'message'       => $message,
                'priority'      => $totalManquantes > 5 ? 2 : 1,
                'task_resolved' => false,
                'read_at'       => null,
            ]
        );
    }

    /**
     * Retourne les notifications non lues d'un utilisateur.
     */
    public function getUnreadNotifications(User $user): Collection
    {
        return MocasNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->where('task_resolved', false)
            ->orderByDesc('priority')
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * Compte les notifications non lues.
     */
    public function countUnread(User $user): int
    {
        return MocasNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->where('task_resolved', false)
            ->count();
    }

    /**
     * Marque une notification comme lue.
     */
    public function markAsRead(User $user, int $notificationId): bool
    {
        $notification = MocasNotification::where('id', $notificationId)
            ->where('user_id', $user->id)
            ->first();

        if (!$notification) {
            return false;
        }

        $notification->update(['read_at' => Carbon::now()]);
        return true;
    }

    /**
     * Marque toutes les notifications d'un utilisateur comme lues.
     */
    public function markAllAsRead(User $user): void
    {
        MocasNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now()]);
    }
}
