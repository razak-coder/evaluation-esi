<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\Critere;
use App\Models\Matiere;
use App\Models\Departement;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected $student;
    protected $teacher;
    protected $matiere;
    protected $critere;
    protected $evaluation;

    public function setUp(): void
    {
        parent::setUp();

        // Création des rôles
        $teacherRole = Role::create(['nom' => 'enseignant']);
        $studentRole = Role::create(['nom' => 'etudiant']);

        // Création des utilisateurs
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->student = User::factory()->create(['role_id' => $studentRole->id]);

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

        // Création de l'évaluation
        $this->evaluation = Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => false
        ]);
    }

    public function test_evaluation_belongs_to_student()
    {
        $this->assertEquals($this->student->id, $this->evaluation->etudiant->id);
        $this->assertEquals($this->student->nom, $this->evaluation->etudiant->nom);
    }

    public function test_evaluation_belongs_to_teacher()
    {
        $this->assertEquals($this->teacher->id, $this->evaluation->enseignant->id);
        $this->assertEquals($this->teacher->nom, $this->evaluation->enseignant->nom);
    }

    public function test_evaluation_belongs_to_matiere()
    {
        $this->assertEquals($this->matiere->id, $this->evaluation->matiere->id);
        $this->assertEquals($this->matiere->nom, $this->evaluation->matiere->nom);
    }

    public function test_evaluation_has_details()
    {
        EvaluationDetail::create([
            'evaluation_id' => $this->evaluation->id,
            'critere_id' => $this->critere->id,
            'note' => 4.5
        ]);

        $this->assertCount(1, $this->evaluation->details);
        $this->assertEquals(4.5, $this->evaluation->details->first()->note);
    }

    public function test_evaluation_can_be_submitted()
    {
        $this->assertFalse($this->evaluation->is_submitted);
        
        $this->evaluation->submit();
        
        $this->assertTrue($this->evaluation->fresh()->is_submitted);
    }

    public function test_evaluation_calculates_global_score()
    {
        EvaluationDetail::create([
            'evaluation_id' => $this->evaluation->id,
            'critere_id' => $this->critere->id,
            'note' => 4.5
        ]);

        $this->evaluation->calculateGlobalScore();
        
        $this->assertEquals(4.5, $this->evaluation->fresh()->note_globale);
    }

    public function test_evaluation_scope_submitted()
    {
        $submittedEvaluation = Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => true
        ]);

        $this->assertCount(1, Evaluation::submitted()->get());
        $this->assertEquals($submittedEvaluation->id, Evaluation::submitted()->first()->id);
    }

    public function test_evaluation_scope_by_semester()
    {
        $evaluation = Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S2',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => true
        ]);

        $this->assertCount(1, Evaluation::bySemester('S2')->get());
        $this->assertEquals($evaluation->id, Evaluation::bySemester('S2')->first()->id);
    }

    public function test_evaluation_scope_by_academic_year()
    {
        $evaluation = Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => $this->matiere->id,
            'semestre' => 'S1',
            'annee_academique' => '2023-2024',
            'note_globale' => 4.0,
            'is_submitted' => true
        ]);

        $this->assertCount(1, Evaluation::byAcademicYear('2023-2024')->get());
        $this->assertEquals($evaluation->id, Evaluation::byAcademicYear('2023-2024')->first()->id);
    }
} 