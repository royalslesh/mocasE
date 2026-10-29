<?php

namespace Tests\Feature;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Matiere;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $proviseur;
    private Classe $classe;
    private Matiere $matiere;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'Lycée de Test',
            'city' => 'Yaoundé',
            'is_active' => true,
            'is_grades_submission_open' => true,
        ]);

        $this->proviseur = User::create([
            'name' => 'M. Proviseur',
            'email' => 'proviseur@test.cm',
            'password' => bcrypt('password'),
            'role' => 'proviseur',
            'school_id' => $this->school->id,
        ]);

        $this->classe = Classe::create([
            'nom' => 'Terminale C',
            'section' => 'Francophone',
            'school_id' => $this->school->id,
            'annee_academique' => '2025-2026',
        ]);

        $this->matiere = Matiere::create([
            'nom' => 'Mathématiques',
            'school_id' => $this->school->id,
            'coef' => 5,
        ]);

        $this->classe->matieres()->attach($this->matiere->id, ['coefficient' => 5]);
    }

    public function test_proviseur_can_create_teacher_without_500_error(): void
    {
        $response = $this->actingAs($this->proviseur)->post(route('proviseur.staff.store'), [
            'name' => 'Professeur Dupont',
            'email' => 'dupont@test.cm',
            'role' => 'enseignant',
            'assignments' => [
                [
                    'subject_id' => $this->matiere->id,
                    'classe_ids' => [$this->classe->id],
                ]
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'name' => 'Professeur Dupont',
            'email' => 'dupont@test.cm',
            'role' => 'enseignant',
            'school_id' => $this->school->id,
        ]);

        $teacher = User::where('email', 'dupont@test.cm')->first();
        $this->assertDatabaseHas('teacher_assignments', [
            'user_id' => $teacher->id,
            'subject_id' => $this->matiere->id,
            'classe_id' => $this->classe->id,
            'school_id' => $this->school->id,
        ]);
    }

    public function test_proviseur_can_update_teacher_without_500_error(): void
    {
        $teacher = User::create([
            'name' => 'Prof Initial',
            'email' => 'initial@test.cm',
            'password' => bcrypt('password'),
            'role' => 'enseignant',
            'school_id' => $this->school->id,
        ]);

        $response = $this->actingAs($this->proviseur)->put(route('proviseur.staff.update', $teacher->id), [
            'name' => 'Prof Modifié',
            'email' => 'modifie@test.cm',
            'role' => 'enseignant',
            'assignments' => [
                [
                    'subject_id' => $this->matiere->id,
                    'classe_ids' => [$this->classe->id],
                ]
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'name' => 'Prof Modifié',
            'email' => 'modifie@test.cm',
        ]);
    }

    public function test_teacher_can_view_dashboard_and_grades_page(): void
    {
        $teacher = User::create([
            'name' => 'Professeur Actif',
            'email' => 'actif@test.cm',
            'password' => bcrypt('password'),
            'role' => 'enseignant',
            'school_id' => $this->school->id,
        ]);

        \App\Models\TeacherAssignment::create([
            'user_id' => $teacher->id,
            'subject_id' => $this->matiere->id,
            'classe_id' => $this->classe->id,
            'school_id' => $this->school->id,
        ]);

        $student = Eleve::create([
            'nom' => 'Kamga',
            'prenom' => 'Paul',
            'date_naissance' => '2008-05-10',
            'lieu_naissance' => 'Douala',
            'sexe' => 'M',
            'section' => 'Francophone',
            'classe' => 'Terminale C',
            'classe_id' => $this->classe->id,
            'school_id' => $this->school->id,
            'MATRICULE' => 'MC-001-2026-00010',
            'parent_phone' => '699112233',
        ]);

        // Dashboard
        $dashResponse = $this->actingAs($teacher)->get('/dashboard');
        $dashResponse->assertOk();

        // Grades Create
        $gradesResponse = $this->actingAs($teacher)->get(route('grades.create'));
        $gradesResponse->assertOk();

        // Save Single Grade
        $saveResponse = $this->actingAs($teacher)->postJson(route('grades.single'), [
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->matiere->id,
            'sequence' => 1,
            'student_id' => $student->id,
            'score' => 15.5,
        ]);

        $saveResponse->assertOk();
        $this->assertDatabaseHas('notes', [
            'eleve_id' => $student->id,
            'matiere_id' => $this->matiere->id,
            'sequence' => 1,
            'note' => 15.5,
        ]);
    }
}
