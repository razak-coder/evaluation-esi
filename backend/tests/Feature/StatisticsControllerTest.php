<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\Critere;
use App\Models\Departement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tymon\JWTAuth\Facades\JWTAuth;

class StatisticsControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $admin;
    protected $teacher;
    protected $student;
    protected $departmentHead;
    protected $adminToken;
    protected $teacherToken;
    protected $studentToken;
    protected $departmentHeadToken;

    public function setUp(): void
    {
        parent::setUp();

        // Création des rôles
        $adminRole = Role::create(['nom' => 'admin']);
        $teacherRole = Role::create(['nom' => 'enseignant']);
        $studentRole = Role::create(['nom' => 'etudiant']);
        $deptHeadRole = Role::create(['nom' => 'chef_departement']);

        // Création des utilisateurs
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->student = User::factory()->create(['role_id' => $studentRole->id]);
        $this->departmentHead = User::factory()->create(['role_id' => $deptHeadRole->id]);

        // Génération des tokens JWT
        $this->adminToken = JWTAuth::fromUser($this->admin);
        $this->teacherToken = JWTAuth::fromUser($this->teacher);
        $this->studentToken = JWTAuth::fromUser($this->student);
        $this->departmentHeadToken = JWTAuth::fromUser($this->departmentHead);

        // Création des données de test
        $this->setupTestData();
    }

    private function setupTestData()
    {
        // Création d'un département
        $departement = Departement::create([
            'nom' => 'Département Test',
            'code' => 'DEP1',
            'chef_departement_id' => $this->departmentHead->id
        ]);

        // Création des critères
        $critere = Critere::create([
            'nom' => 'Critère 1',
            'description' => 'Description 1',
            'poids' => 1,
            'is_active' => true
        ]);

        // Création des évaluations
        $notes = [3.0, 3.5, 4.0, 4.5, 5.0];
        foreach ($notes as $note) {
            $evaluation = Evaluation::create([
                'etudiant_id' => $this->student->id,
                'enseignant_id' => $this->teacher->id,
                'matiere_id' => 1,
                'semestre' => 'S1',
                'annee_academique' => '2024-2025',
                'note_globale' => $note,
                'is_submitted' => true
            ]);

            EvaluationDetail::create([
                'evaluation_id' => $evaluation->id,
                'critere_id' => $critere->id,
                'note' => $note
            ]);
        }
    }

    public function test_student_cannot_access_statistics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken
        ])->getJson('/api/statistics/general');

        $response->assertStatus(403);
    }

    public function test_teacher_can_access_own_statistics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->teacherToken
        ])->getJson('/api/statistics/general');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'statistics' => [
                    'total_evaluations',
                    'average_score',
                    'score_distribution'
                ]
            ]);
    }

    public function test_department_head_can_access_department_statistics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->departmentHeadToken
        ])->getJson('/api/statistics/departments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'department_statistics' => [
                    '*' => [
                        'id',
                        'nom',
                        'code',
                        'average_score',
                        'total_evaluations',
                        'total_teachers',
                        'total_students'
                    ]
                ]
            ]);
    }

    public function test_admin_can_clear_cache()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken
        ])->postJson('/api/statistics/cache/clear', [
            'type' => 'general',
            'params' => [
                'semestre' => 'S1',
                'annee_academique' => '2024-2025'
            ]
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Cache invalidé avec succès']);
    }

    public function test_non_admin_cannot_clear_cache()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->teacherToken
        ])->postJson('/api/statistics/cache/clear');

        $response->assertStatus(403);
    }

    public function test_statistics_filtering()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->teacherToken
        ])->getJson('/api/statistics/general?semestre=S1&annee_academique=2024-2025');

        $response->assertStatus(200)
            ->assertJson([
                'statistics' => [
                    'semestre' => 'S1',
                    'annee_academique' => '2024-2025'
                ]
            ]);
    }

    public function test_criteria_statistics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->teacherToken
        ])->getJson('/api/statistics/criteria');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'criteria_statistics' => [
                    '*' => [
                        'id',
                        'nom',
                        'description',
                        'poids',
                        'average_score',
                        'total_evaluations',
                        'min_score',
                        'max_score'
                    ]
                ]
            ]);
    }

    public function test_export_statistics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken
        ])->getJson('/api/statistics/export?type=general&semestre=S1&annee_academique=2024-2025');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename=statistics_general_S1_2024-2025.csv');
    }
} 