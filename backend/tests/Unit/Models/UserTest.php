<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Departement;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $teacher;
    protected $student;
    protected $departmentHead;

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

        // Création d'un département
        $departement = Departement::create([
            'nom' => 'Département Test',
            'code' => 'DEP1',
            'chef_departement_id' => $this->departmentHead->id
        ]);

        // Création d'une matière
        $matiere = Matiere::create([
            'nom' => 'Matière Test',
            'code' => 'MAT101',
            'credits' => 3,
            'departement_id' => $departement->id
        ]);

        // Associer la matière à l'enseignant
        $this->teacher->matieresEnseignees()->attach($matiere->id);
    }

    public function test_user_has_role()
    {
        $this->assertTrue($this->admin->isAdmin());
        $this->assertTrue($this->teacher->isTeacher());
        $this->assertTrue($this->student->isStudent());
        $this->assertTrue($this->departmentHead->isDepartmentHead());
    }

    public function test_teacher_has_matieres()
    {
        $this->assertCount(1, $this->teacher->matieresEnseignees);
        $this->assertEquals('Matière Test', $this->teacher->matieresEnseignees->first()->nom);
    }

    public function test_department_head_has_department()
    {
        $this->assertNotNull($this->departmentHead->departementChef);
        $this->assertEquals('Département Test', $this->departmentHead->departementChef->nom);
    }

    public function test_student_can_submit_evaluation()
    {
        $evaluation = Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => 1,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => false
        ]);

        $this->assertCount(1, $this->student->evaluationsSoumises);
        $this->assertEquals($this->teacher->id, $this->student->evaluationsSoumises->first()->enseignant_id);
    }

    public function test_teacher_can_view_received_evaluations()
    {
        $evaluation = Evaluation::create([
            'etudiant_id' => $this->student->id,
            'enseignant_id' => $this->teacher->id,
            'matiere_id' => 1,
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'note_globale' => 4.0,
            'is_submitted' => true
        ]);

        $this->assertCount(1, $this->teacher->evaluationsRecues);
        $this->assertEquals($this->student->id, $this->teacher->evaluationsRecues->first()->etudiant_id);
    }

    public function test_user_full_name()
    {
        $user = User::factory()->create([
            'nom' => 'Doe',
            'prenom' => 'John'
        ]);

        $this->assertEquals('John Doe', $user->full_name);
    }

    public function test_user_can_be_soft_deleted()
    {
        $user = User::factory()->create();
        $user->delete();

        $this->assertSoftDeleted($user);
    }

    public function test_user_has_correct_hidden_attributes()
    {
        $user = User::factory()->create();
        $userArray = $user->toArray();

        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);
    }

    public function test_user_can_check_role_permission()
    {
        $this->assertTrue($this->admin->hasRole('admin'));
        $this->assertFalse($this->teacher->hasRole('admin'));
        $this->assertTrue($this->teacher->hasRole(['enseignant', 'admin']));
    }
} 