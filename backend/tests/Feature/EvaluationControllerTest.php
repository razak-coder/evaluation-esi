<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Departement;
use App\Models\Critere;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class EvaluationControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $student;
    protected $teacher;
    protected $admin;
    protected $matiere;
    protected $critere;

    public function setUp(): void
    {
        parent::setUp();

        // Création des rôles
        $studentRole = Role::create(['nom' => 'etudiant']);
        $teacherRole = Role::create(['nom' => 'enseignant']);
        $adminRole = Role::create(['nom' => 'admin']);

        // Création des utilisateurs
        $this->student = User::factory()->create(['role_id' => $studentRole->id]);
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);

        // Création du département
        $departement = Departement::create([
            'nom' => 'Département Test',
            'code' => 'DEP1'
        ]);

        // Création de la matière
        $this->matiere = Matiere::create([
            'nom' => 'Matière Test',
            'code' => 'MAT101',
            'credits' => 3,
            'departement_id' => $departement->id
        ]);

        // Création du critère
        $this->critere = Critere::create([
            'nom' => 'Critère Test',
            'description' => 'Description du critère',
            'poids' => 1,
            'is_active' => true
        ]);

        // Associer la matière à l'enseignant
        $this->teacher->matieresEnseignees()->attach($this->matiere->id);
    }

    public function test_student_can_create_evaluation()
    {
        $this->actingAs($this->student);

        $response = $this->postJson('/api/evaluations', [
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'criteres' => [
                [
                    'critere_id' => $this->critere->id,
                    'note' => 4.5
                ]
            ]
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'etudiant_id',
                     'enseignant_id',
                     'matiere_id',
                     'note_globale',
                     'created_at'
                 ]);

        $this->assertDatabaseHas('evaluations', [
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id
        ]);
    }

    public function test_student_cannot_evaluate_same_teacher_twice()
    {
        $this->actingAs($this->student);

        // Première évaluation
        $this->postJson('/api/evaluations', [
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'criteres' => [
                [
                    'critere_id' => $this->critere->id,
                    'note' => 4.5
                ]
            ]
        ]);

        // Deuxième évaluation (devrait échouer)
        $response = $this->postJson('/api/evaluations', [
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'criteres' => [
                [
                    'critere_id' => $this->critere->id,
                    'note' => 4.0
                ]
            ]
        ]);

        $response->assertStatus(422);
    }

    public function test_teacher_can_view_their_evaluations()
    {
        $this->actingAs($this->teacher);

        // Créer quelques évaluations
        Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.5,
            'is_submitted' => true
        ]);

        $response = $this->getJson('/api/evaluations/received');

        $response->assertStatus(200)
                 ->assertJsonCount(1)
                 ->assertJsonStructure([
                     '*' => [
                         'id',
                         'note_globale',
                         'semestre',
                         'annee_academique',
                         'matiere' => [
                             'nom',
                             'code'
                         ]
                     ]
                 ]);
    }

    public function test_admin_can_view_all_evaluations()
    {
        $this->actingAs($this->admin);

        // Créer quelques évaluations
        Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.5,
            'is_submitted' => true
        ]);

        $response = $this->getJson('/api/evaluations');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'etudiant_id',
                             'enseignant_id',
                             'note_globale',
                             'created_at'
                         ]
                     ],
                     'meta' => [
                         'current_page',
                         'total'
                     ]
                 ]);
    }

    public function test_student_can_view_their_evaluations()
    {
        $this->actingAs($this->student);

        // Créer une évaluation
        Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.5,
            'is_submitted' => true
        ]);

        $response = $this->getJson('/api/evaluations/submitted');

        $response->assertStatus(200)
                 ->assertJsonCount(1)
                 ->assertJsonStructure([
                     '*' => [
                         'id',
                         'enseignant' => [
                             'nom',
                             'prenom'
                         ],
                         'matiere' => [
                             'nom',
                             'code'
                         ],
                         'note_globale'
                     ]
                 ]);
    }
} 