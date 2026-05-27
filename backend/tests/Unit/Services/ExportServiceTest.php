<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\ExportService;
use App\Models\User;
use App\Models\Role;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\Critere;
use App\Models\Departement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

class ExportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $exportService;
    protected $admin;
    protected $teacher;
    protected $departmentHead;

    public function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        
        $this->exportService = new ExportService();

        // Création des rôles
        $adminRole = Role::create(['nom' => 'admin']);
        $teacherRole = Role::create(['nom' => 'enseignant']);
        $deptHeadRole = Role::create(['nom' => 'chef_departement']);

        // Création des utilisateurs
        $this->admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->teacher = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->departmentHead = User::factory()->create(['role_id' => $deptHeadRole->id]);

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
                'etudiant_id' => 1,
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

    public function test_export_general_statistics()
    {
        $data = $this->exportService->exportGeneralStatistics('S1', '2024-2025', $this->admin);
        
        $this->assertIsArray($data);
        $this->assertArrayHasKey('total_evaluations', $data);
        $this->assertArrayHasKey('average_score', $data);
        $this->assertEquals(5, $data['total_evaluations']);
    }

    public function test_export_criteria_statistics()
    {
        $data = $this->exportService->exportCriteriaStatistics('S1', '2024-2025', $this->admin);
        
        $this->assertIsArray($data);
        $this->assertCount(1, $data);
        $this->assertEquals('Critère 1', $data[0]['nom']);
        $this->assertEquals(4.0, round($data[0]['average_score'], 2));
    }

    public function test_export_department_statistics()
    {
        $data = $this->exportService->exportDepartmentStatistics('S1', '2024-2025', $this->departmentHead);
        
        $this->assertIsArray($data);
        $this->assertCount(1, $data);
        $this->assertEquals('Département Test', $data[0]['nom']);
        $this->assertArrayHasKey('total_evaluations', $data[0]);
    }

    public function test_generate_csv_file()
    {
        $headers = ['Nom', 'Note'];
        $rows = [
            ['Test 1', 4.0],
            ['Test 2', 3.5]
        ];

        $filename = $this->exportService->generateCsvFile($headers, $rows, 'test_export');
        
        $this->assertNotNull($filename);
        Storage::disk('local')->assertExists($filename);
    }

    public function test_export_with_filters()
    {
        $filters = [
            'semestre' => 'S1',
            'annee_academique' => '2024-2025',
            'departement_id' => 1
        ];

        $data = $this->exportService->exportGeneralStatistics('S1', '2024-2025', $this->admin, $filters);
        
        $this->assertIsArray($data);
        $this->assertArrayHasKey('total_evaluations', $data);
        $this->assertEquals(5, $data['total_evaluations']);
    }

    public function test_export_empty_data()
    {
        // Supprimer toutes les évaluations
        Evaluation::query()->delete();

        $data = $this->exportService->exportGeneralStatistics('S1', '2024-2025', $this->admin);
        
        $this->assertIsArray($data);
        $this->assertEquals(0, $data['total_evaluations']);
        $this->assertEquals(0, $data['average_score']);
    }

    public function test_export_with_invalid_filters()
    {
        $filters = [
            'semestre' => 'S3', // Semestre invalide
            'annee_academique' => '2024-2025'
        ];

        $data = $this->exportService->exportGeneralStatistics('S3', '2024-2025', $this->admin, $filters);
        
        $this->assertIsArray($data);
        $this->assertEquals(0, $data['total_evaluations']);
    }

    public function test_export_file_cleanup()
    {
        $headers = ['Nom', 'Note'];
        $rows = [['Test', 4.0]];

        $filename = $this->exportService->generateCsvFile($headers, $rows, 'test_cleanup');
        
        // Vérifier que le fichier existe
        Storage::disk('local')->assertExists($filename);
        
        // Simuler le nettoyage
        $this->exportService->cleanupExportFile($filename);
        
        // Vérifier que le fichier a été supprimé
        Storage::disk('local')->assertMissing($filename);
    }
} 