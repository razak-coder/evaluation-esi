<?php

namespace Tests\Feature\Middleware;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $teacher;
    protected $student;

    public function setUp(): void
    {
        parent::setUp();

        // Création des rôles
        $adminRole = Role::create(['nom' => 'admin']);
        $teacherRole = Role::create(['nom' => 'enseignant']);
        $studentRole = Role::create(['nom' => 'etudiant']);

        // Création des utilisateurs
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->student = User::factory()->create(['role_id' => $studentRole->id]);
    }

    public function test_admin_can_access_admin_routes()
    {
        $this->actingAs($this->admin);

        $response = $this->getJson('/api/admin/users');
        
        $response->assertStatus(200);
    }

    public function test_teacher_cannot_access_admin_routes()
    {
        $this->actingAs($this->teacher);

        $response = $this->getJson('/api/admin/users');
        
        $response->assertStatus(403);
    }

    public function test_student_cannot_access_teacher_routes()
    {
        $this->actingAs($this->student);

        $response = $this->getJson('/api/teacher/evaluations');
        
        $response->assertStatus(403);
    }

    public function test_guest_cannot_access_protected_routes()
    {
        $response = $this->getJson('/api/evaluations');
        
        $response->assertStatus(401);
    }

    public function test_multiple_roles_access()
    {
        $this->actingAs($this->admin);

        // L'admin devrait pouvoir accéder aux routes d'admin et d'enseignant
        $response1 = $this->getJson('/api/admin/users');
        $response2 = $this->getJson('/api/teacher/evaluations');

        $response1->assertStatus(200);
        $response2->assertStatus(200);
    }

    public function test_role_middleware_with_array()
    {
        $this->actingAs($this->teacher);

        // Route accessible aux enseignants et aux admins
        $response = $this->getJson('/api/statistics');
        
        $response->assertStatus(200);
    }

    public function test_role_middleware_with_specific_permission()
    {
        $this->actingAs($this->admin);

        // Route nécessitant une permission spécifique
        $response = $this->getJson('/api/admin/settings');
        
        $response->assertStatus(200);
    }

    public function test_department_head_specific_access()
    {
        // Création du rôle chef de département
        $deptHeadRole = Role::create(['nom' => 'chef_departement']);
        $departmentHead = User::factory()->create(['role_id' => $deptHeadRole->id]);

        $this->actingAs($departmentHead);

        // Route spécifique aux chefs de département
        $response = $this->getJson('/api/department/statistics');
        
        $response->assertStatus(200);
    }
} 