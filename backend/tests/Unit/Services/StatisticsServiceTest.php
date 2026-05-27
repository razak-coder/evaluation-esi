<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\StatisticsService;
use App\Models\User;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\Critere;
use App\Models\Role;
use App\Models\Departement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class StatisticsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $statisticsService;
    protected $admin;
    protected $teacher;
    protected $student;
    protected $departmentHead;

    public function setUp(): void
    {
        parent::setUp();

        $this->statisticsService = new StatisticsService();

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

        // Création des critères
        Critere::create([
            'nom' => 'Critère 1',
            'description' => 'Description 1',
            'poids' => 1,
            'is_active' => true
        ]);

        // Création des évaluations
        $this->createTestEvaluations();
    }

    private function createTestEvaluations()
    {
        // Créer plusieurs évaluations avec différentes notes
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
                'critere_id' => 1,
                'note' => $note
            ]);
        }
    }

    public function test_get_general_statistics_as_teacher()
    {
        $stats = $this->statisticsService->getGeneralStatistics('S1', '2024-2025', $this->teacher);

        $this->assertEquals(5, $stats['total_evaluations']);
        $this->assertEquals(4.0, $stats['average_score']);
        $this->assertArrayHasKey('score_distribution', $stats);
    }

    public function test_get_general_statistics_with_cache()
    {
        // Premier appel - devrait mettre en cache
        $stats1 = $this->statisticsService->getGeneralStatistics('S1', '2024-2025', $this->teacher);

        // Modifier une évaluation
        Evaluation::first()->update(['note_globale' => 1.0]);

        // Deuxième appel - devrait retourner les données en cache
        $stats2 = $this->statisticsService->getGeneralStatistics('S1', '2024-2025', $this->teacher);

        // Les statistiques devraient être identiques malgré la modification
        $this->assertEquals($stats1, $stats2);
    }

    public function test_get_criteria_statistics()
    {
        $stats = $this->statisticsService->getCriteriaStatistics('S1', '2024-2025', $this->teacher);

        $this->assertCount(1, $stats);
        $this->assertEquals(4.0, round($stats[0]->average_score, 2));
        $this->assertEquals(5, $stats[0]->total_evaluations);
    }

    public function test_invalidate_cache()
    {
        // Mettre en cache des données
        $this->statisticsService->getGeneralStatistics('S1', '2024-2025', $this->teacher);

        // Invalider le cache
        $this->statisticsService->invalidateCache('general', [
            'semestre' => 'S1',
            'annee' => '2024-2025',
            'user' => $this->teacher->id
        ]);

        // Vérifier que le cache est vide
        $cacheKey = 'stats_general_' . md5(serialize([
            'semestre' => 'S1',
            'annee' => '2024-2025',
            'user' => $this->teacher->id
        ]));
        
        $this->assertNull(Cache::get($cacheKey));
    }

    public function test_department_head_sees_only_department_statistics()
    {
        $stats = $this->statisticsService->getGeneralStatistics('S1', '2024-2025', $this->departmentHead);

        // Le chef de département ne devrait voir que les évaluations de son département
        $this->assertEquals(5, $stats['total_evaluations']);
    }

    public function test_cache_key_generation()
    {
        $reflection = new \ReflectionClass($this->statisticsService);
        $method = $reflection->getMethod('generateCacheKey');
        $method->setAccessible(true);

        $key = $method->invoke($this->statisticsService, 'test', ['param' => 'value']);
        
        $this->assertStringStartsWith('stats_test_', $key);
        $this->assertEquals(
            'stats_test_' . md5(serialize(['param' => 'value'])),
            $key
        );
    }
} 