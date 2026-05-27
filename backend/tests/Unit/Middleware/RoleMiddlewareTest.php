<?php

namespace Tests\Unit\Middleware;

use Tests\TestCase;
use App\Http\Middleware\CheckRole;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected $middleware;
    protected $admin;
    protected $teacher;
    protected $student;

    public function setUp(): void
    {
        parent::setUp();

        $this->middleware = new CheckRole();

        // Création des rôles
        $adminRole = Role::create(['nom' => 'admin']);
        $teacherRole = Role::create(['nom' => 'enseignant']);
        $studentRole = Role::create(['nom' => 'etudiant']);

        // Création des utilisateurs
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->student = User::factory()->create(['role_id' => $studentRole->id]);
    }

    public function test_admin_can_access_admin_route()
    {
        $request = new Request();
        $request->setUserResolver(function () {
            return $this->admin;
        });

        $response = $this->middleware->handle($request, function () {
            return response('OK');
        }, 'admin');

        $this->assertEquals('OK', $response->getContent());
    }

    public function test_teacher_cannot_access_admin_route()
    {
        $this->expectException(AccessDeniedHttpException::class);

        $request = new Request();
        $request->setUserResolver(function () {
            return $this->teacher;
        });

        $this->middleware->handle($request, function () {
            return response('OK');
        }, 'admin');
    }

    public function test_multiple_roles_allowed()
    {
        $request = new Request();
        $request->setUserResolver(function () {
            return $this->teacher;
        });

        $response = $this->middleware->handle($request, function () {
            return response('OK');
        }, 'enseignant,admin');

        $this->assertEquals('OK', $response->getContent());
    }

    public function test_student_can_access_student_route()
    {
        $request = new Request();
        $request->setUserResolver(function () {
            return $this->student;
        });

        $response = $this->middleware->handle($request, function () {
            return response('OK');
        }, 'etudiant');

        $this->assertEquals('OK', $response->getContent());
    }

    public function test_unauthenticated_user_cannot_access()
    {
        $this->expectException(AccessDeniedHttpException::class);

        $request = new Request();
        $request->setUserResolver(function () {
            return null;
        });

        $this->middleware->handle($request, function () {
            return response('OK');
        }, 'admin');
    }

    public function test_invalid_role_throws_exception()
    {
        $this->expectException(AccessDeniedHttpException::class);

        $request = new Request();
        $request->setUserResolver(function () {
            return $this->student;
        });

        $this->middleware->handle($request, function () {
            return response('OK');
        }, 'role_inexistant');
    }
} 