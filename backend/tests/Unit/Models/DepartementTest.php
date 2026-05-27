<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Departement;
use App\Models\Matiere;
use App\Models\Evaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DepartementTest extends TestCase
{
    use RefreshDatabase;

    protected $departement;
    protected $departmentHead;
    protected $teacher;
    protected $matiere;

    public function setUp(): void
    {
        parent::setUp();

        // Création des rôles
        $deptHeadRole = Role::create(['nom' => 'chef_departement']);
        $teacherRole = Role::create(['nom' => 'enseignant']);

        // Création des utilisateurs
        $this->departmentHead = User::factory()->create(['role_id' => $deptHeadRole->id]);
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);

        // Création du département
        $this->departement = Departement::create([
            'nom' => 'Département Test',
            'code' => 'DEP1',
            'chef_departement_id' => $this->departmentHead->id
        ]);

        // Création de la matière
        $this->matiere = Matiere::create([
            'nom' => 'Matière Test',
            'code' => 'MAT101',
            'credits' => 3,
            'departement_id' => $this->departement->id
        ]);

        // Associer la matière à l'enseignant
        $this->teacher->matieresEnseignees()->attach($this->matiere->id);
    }

    public function test_departement_has_chef()
    {
        $this->assertEquals($this->departmentHead->id, $this->departement->chefDepartement->id);
        $this->assertEquals($this->departmentHead->nom, $this->departement->chefDepartement->nom);
    }

    public function test_departement_has_matieres()
    {
        $this->assertCount(1, $this->departement->matieres);
        $this->assertEquals('Matière Test', $this->departement->matieres->first()->nom);
    }

    public function test_departement_has_teachers_through_matieres()
    {
        $this->assertCount(1, $this->departement->enseignants);
        $this->assertEquals($this->teacher->id, $this->departement->enseignants->first()->id);
    }

    public function test_departement_can_get_evaluations()
    {
        // Créer une évaluation
        $evaluation = Evaluation::create([
            'etudiant_id' => 1,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => true
        ]);

        $evaluations = $this->departement->getEvaluations('S1', '2024-2025');
        
        $this->assertCount(1, $evaluations);
        $this->assertEquals($evaluation->id, $evaluations->first()->id);
    }

    public function test_departement_can_get_statistics()
    {
        // Créer plusieurs évaluations
        for ($i = 0; $i < 3; $i++) {
            Evaluation::create([
                'etudiant_id' => 1,
                'enseignant_id' => $this->teacher->id,
                'matiere_id' => $this->matiere->id,
                'semestre' => 'S1',
                'annee_academique' => '2024-2025',
                'note_globale' => 4.0,
                'is_submitted' => true
            ]);
        }

        $stats = $this->departement->getStatistics('S1', '2024-2025');

        $this->assertEquals(3, $stats['total_evaluations']);
        $this->assertEquals(4.0, $stats['average_score']);
        $this->assertEquals(1, $stats['total_teachers']);
    }

    public function test_departement_scope_with_evaluations_count()
    {
        // Créer des évaluations
        Evaluation::create([
            'etudiant_id' => 1,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => true
        ]);

        $departement = Departement::withEvaluationsCount('S1', '2024-2025')->first();
        
        $this->assertEquals(1, $departement->evaluations_count);
    }

    public function test_departement_scope_with_teachers_count()
    {
        $departement = Departement::withTeachersCount()->first();
        
        $this->assertEquals(1, $departement->teachers_count);
    }

    public function test_departement_can_be_soft_deleted()
    {
        $this->departement->delete();

        $this->assertSoftDeleted($this->departement);
        $this->assertDatabaseHas('matieres', ['id' => $this->matiere->id]);
    }

    public function test_departement_has_unique_code()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        Departement::create([
            'nom' => 'Autre Département',
            'code' => 'DEP1', // Code déjà utilisé
            'chef_departement_id' => $this->departmentHead->id
        ]);
    }
} 