<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\User;
use App\Models\Departement;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExportService
{
    /**
     * Exporter les statistiques générales
     */
    public function exportGeneralStatistics($semestre, $anneeAcademique, User $user, array $filters = [])
    {
        $query = Evaluation::where('is_submitted', true)
            ->where('semestre', $semestre)
            ->where('annee_academique', $anneeAcademique);

        if ($user->isTeacher()) {
            $query->where('enseignant_id', $user->id);
        } elseif ($user->isDepartmentHead()) {
            $departmentId = $user->departementChef->id ?? null;
            if ($departmentId) {
                $teacherIds = User::whereHas('matieresEnseignees', function ($q) use ($departmentId) {
                    $q->whereHas('departement', function ($q2) use ($departmentId) {
                        $q2->where('id', $departmentId);
                    });
                })->pluck('id');
                $query->whereIn('enseignant_id', $teacherIds);
            }
        }

        // Appliquer les filtres supplémentaires
        if (isset($filters['departement_id'])) {
            $query->whereHas('matiere', function ($q) use ($filters) {
                $q->where('departement_id', $filters['departement_id']);
            });
        }

        return [
            'total_evaluations' => $query->count(),
            'average_score' => round($query->avg('note_globale') ?? 0, 2),
            'min_score' => round($query->min('note_globale') ?? 0, 2),
            'max_score' => round($query->max('note_globale') ?? 0, 2),
            'semestre' => $semestre,
            'annee_academique' => $anneeAcademique
        ];
    }

    /**
     * Exporter les statistiques par critère
     */
    public function exportCriteriaStatistics($semestre, $anneeAcademique, User $user)
    {
        $query = Evaluation::join('evaluation_details', 'evaluations.id', '=', 'evaluation_details.evaluation_id')
            ->join('criteria', 'evaluation_details.critere_id', '=', 'criteria.id')
            ->where('evaluations.is_submitted', true)
            ->where('evaluations.semestre', $semestre)
            ->where('evaluations.annee_academique', $anneeAcademique);

        if ($user->isTeacher()) {
            $query->where('evaluations.enseignant_id', $user->id);
        } elseif ($user->isDepartmentHead()) {
            $departmentId = $user->departementChef->id ?? null;
            if ($departmentId) {
                $teacherIds = User::whereHas('matieresEnseignees', function ($q) use ($departmentId) {
                    $q->whereHas('departement', function ($q2) use ($departmentId) {
                        $q2->where('id', $departmentId);
                    });
                })->pluck('id');
                $query->whereIn('evaluations.enseignant_id', $teacherIds);
            }
        }

        return $query->select([
            'criteria.id',
            'criteria.nom',
            'criteria.description',
            'criteria.poids',
            \DB::raw('AVG(evaluation_details.note) as average_score'),
            \DB::raw('COUNT(evaluation_details.id) as total_evaluations'),
            \DB::raw('MIN(evaluation_details.note) as min_score'),
            \DB::raw('MAX(evaluation_details.note) as max_score')
        ])
        ->groupBy('criteria.id', 'criteria.nom', 'criteria.description', 'criteria.poids')
        ->get()
        ->toArray();
    }

    /**
     * Exporter les statistiques par département
     */
    public function exportDepartmentStatistics($semestre, $anneeAcademique, User $user)
    {
        $query = Departement::with(['matieres.evaluations' => function ($q) use ($semestre, $anneeAcademique) {
            $q->where('is_submitted', true)
                ->where('semestre', $semestre)
                ->where('annee_academique', $anneeAcademique);
        }]);

        if ($user->isDepartmentHead()) {
            $departmentId = $user->departementChef->id ?? null;
            if ($departmentId) {
                $query->where('id', $departmentId);
            }
        }

        $departments = $query->get();
        $stats = [];

        foreach ($departments as $department) {
            $evaluations = $department->matieres->flatMap->evaluations;
            
            if ($evaluations->isEmpty()) {
                continue;
            }

            $stats[] = [
                'id' => $department->id,
                'nom' => $department->nom,
                'code' => $department->code,
                'total_evaluations' => $evaluations->count(),
                'average_score' => round($evaluations->avg('note_globale'), 2),
                'total_teachers' => $evaluations->pluck('enseignant_id')->unique()->count(),
                'total_students' => $evaluations->pluck('etudiant_id')->unique()->count()
            ];
        }

        return $stats;
    }

    /**
     * Générer un fichier CSV
     */
    public function generateCsvFile(array $headers, array $rows, string $prefix = 'export'): string
    {
        $filename = $prefix . '_' . Str::random(10) . '.csv';
        $path = storage_path('app/' . $filename);

        $file = fopen($path, 'w');
        
        // Ajouter BOM pour UTF-8
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Écrire les en-têtes
        fputcsv($file, $headers);
        
        // Écrire les données
        foreach ($rows as $row) {
            fputcsv($file, $row);
        }
        
        fclose($file);

        return $filename;
    }

    /**
     * Nettoyer un fichier d'export
     */
    public function cleanupExportFile(string $filename): void
    {
        if (Storage::disk('local')->exists($filename)) {
            Storage::disk('local')->delete($filename);
        }
    }

    /**
     * Formater les données pour l'export CSV
     */
    private function formatDataForCsv(array $data): array
    {
        $formatted = [];
        
        foreach ($data as $row) {
            $formatted[] = array_map(function ($value) {
                return is_numeric($value) ? number_format($value, 2, ',', ' ') : $value;
            }, $row);
        }
        
        return $formatted;
    }
} 