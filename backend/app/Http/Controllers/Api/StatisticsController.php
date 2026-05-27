<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Departement;
use App\Models\User;
use App\Models\Critere;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StatisticsService;

/**
 * @OA\Tag(
 *     name="Statistiques",
 *     description="Statistiques et analyses des évaluations"
 * )
 */
class StatisticsController extends Controller
{
    protected $statisticsService;

    /**
     * Create a new StatisticsController instance.
     *
     * @return void
     */
    public function __construct(StatisticsService $statisticsService)
    {
        $this->middleware('auth:api');
        $this->statisticsService = $statisticsService;
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/general",
     *     tags={"Statistiques"},
     *     summary="Statistiques générales",
     *     description="Accessible aux enseignants et chefs de département",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="semestre",
     *         in="query",
     *         description="Filtrer par semestre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="annee_academique",
     *         in="query",
     *         description="Filtrer par année académique",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Statistiques générales",
     *         @OA\JsonContent(
     *             @OA\Property(property="statistics", type="object",
     *                 @OA\Property(property="total_evaluations", type="integer"),
     *                 @OA\Property(property="average_score", type="number"),
     *                 @OA\Property(property="score_distribution", type="array",
     *                     @OA\Items(type="object")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function general(Request $request)
    {
        $semestre = $request->get('semestre', 'S1');
        $anneeAcademique = $request->get('annee_academique', '2024-2025');
        $user = auth()->user();

        $statistics = $this->statisticsService->getGeneralStatistics(
            $semestre,
            $anneeAcademique,
            $user
        );

        return response()->json(['statistics' => $statistics]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/criteria",
     *     tags={"Statistiques"},
     *     summary="Statistiques par critère",
     *     description="Accessible aux enseignants et chefs de département",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="semestre",
     *         in="query",
     *         description="Filtrer par semestre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="annee_academique",
     *         in="query",
     *         description="Filtrer par année académique",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Statistiques par critère"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function byCriteria(Request $request)
    {
        $semestre = $request->get('semestre', 'S1');
        $anneeAcademique = $request->get('annee_academique', '2024-2025');
        $user = auth()->user();

        $statistics = $this->statisticsService->getCriteriaStatistics(
            $semestre,
            $anneeAcademique,
            $user
        );

        return response()->json(['criteria_statistics' => $statistics]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/matieres",
     *     tags={"Statistiques"},
     *     summary="Statistiques par matière",
     *     description="Accessible aux enseignants et chefs de département",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="semestre",
     *         in="query",
     *         description="Filtrer par semestre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="annee_academique",
     *         in="query",
     *         description="Filtrer par année académique",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Statistiques par matière"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function byMatiere(Request $request)
    {
        $user = auth()->user();
        $semestre = $request->get('semestre', 'S1');
        $anneeAcademique = $request->get('annee_academique', '2024-2025');

        $query = Evaluation::join('matieres', 'evaluations.matiere_id', '=', 'matieres.id')
            ->where('evaluations.is_submitted', true)
            ->where('evaluations.semestre', $semestre)
            ->where('evaluations.annee_academique', $anneeAcademique);

        // Filter based on user role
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

        $matiereStats = $query->selectRaw('
            matieres.id,
            matieres.nom,
            matieres.code,
            matieres.credits,
            AVG(evaluations.note_globale) as average_score,
            COUNT(evaluations.id) as total_evaluations,
            MIN(evaluations.note_globale) as min_score,
            MAX(evaluations.note_globale) as max_score
        ')
        ->groupBy('matieres.id', 'matieres.nom', 'matieres.code', 'matieres.credits')
        ->orderBy('average_score', 'desc')
        ->get();

        return response()->json(['matiere_statistics' => $matiereStats]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/departments",
     *     tags={"Statistiques"},
     *     summary="Statistiques par département",
     *     description="Accessible uniquement aux chefs de département et administrateurs",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="semestre",
     *         in="query",
     *         description="Filtrer par semestre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="annee_academique",
     *         in="query",
     *         description="Filtrer par année académique",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Statistiques par département"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function byDepartment(Request $request)
    {
        $user = auth()->user();
        $semestre = $request->get('semestre', 'S1');
        $anneeAcademique = $request->get('annee_academique', '2024-2025');

        // Only admin and department heads can access this
        if (!$user->isAdmin() && !$user->isDepartmentHead()) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        $query = Evaluation::join('matieres', 'evaluations.matiere_id', '=', 'matieres.id')
            ->join('departements', 'matieres.departement_id', '=', 'departements.id')
            ->where('evaluations.is_submitted', true)
            ->where('evaluations.semestre', $semestre)
            ->where('evaluations.annee_academique', $anneeAcademique);

        // Filter by department if user is department head
        if ($user->isDepartmentHead()) {
            $departmentId = $user->departementChef->id ?? null;
            if ($departmentId) {
                $query->where('departements.id', $departmentId);
            }
        }

        $departmentStats = $query->selectRaw('
            departements.id,
            departements.nom,
            departements.code,
            AVG(evaluations.note_globale) as average_score,
            COUNT(evaluations.id) as total_evaluations,
            COUNT(DISTINCT evaluations.enseignant_id) as total_teachers,
            COUNT(DISTINCT evaluations.etudiant_id) as total_students
        ')
        ->groupBy('departements.id', 'departements.nom', 'departements.code')
        ->orderBy('average_score', 'desc')
        ->get();

        return response()->json(['department_statistics' => $departmentStats]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/teachers",
     *     tags={"Statistiques"},
     *     summary="Performance des enseignants",
     *     description="Accessible uniquement aux chefs de département et administrateurs",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="semestre",
     *         in="query",
     *         description="Filtrer par semestre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="annee_academique",
     *         in="query",
     *         description="Filtrer par année académique",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Statistiques de performance des enseignants"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function teacherPerformance(Request $request)
    {
        $user = auth()->user();
        $semestre = $request->get('semestre', 'S1');
        $anneeAcademique = $request->get('annee_academique', '2024-2025');

        // Only admin and department heads can access this
        if (!$user->isAdmin() && !$user->isDepartmentHead()) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        $query = Evaluation::join('users as teachers', 'evaluations.enseignant_id', '=', 'teachers.id')
            ->where('evaluations.is_submitted', true)
            ->where('evaluations.semestre', $semestre)
            ->where('evaluations.annee_academique', $anneeAcademique);

        // Filter by department if user is department head
        if ($user->isDepartmentHead()) {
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

        $teacherStats = $query->selectRaw('
            teachers.id,
            teachers.nom,
            teachers.prenom,
            teachers.matricule,
            AVG(evaluations.note_globale) as average_score,
            COUNT(evaluations.id) as total_evaluations,
            COUNT(DISTINCT evaluations.matiere_id) as total_matieres,
            MIN(evaluations.note_globale) as min_score,
            MAX(evaluations.note_globale) as max_score
        ')
        ->groupBy('teachers.id', 'teachers.nom', 'teachers.prenom', 'teachers.matricule')
        ->having('total_evaluations', '>', 0)
        ->orderBy('average_score', 'desc')
        ->get();

        return response()->json(['teacher_statistics' => $teacherStats]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/trends",
     *     tags={"Statistiques"},
     *     summary="Tendances des évaluations",
     *     description="Accessible aux enseignants et chefs de département",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="years",
     *         in="query",
     *         description="Nombre d'années à analyser",
     *         required=false,
     *         @OA\Schema(type="integer", default=3)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tendances des évaluations"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function trends(Request $request)
    {
        $user = auth()->user();
        $years = $request->get('years', 3); // Last 3 years by default

        $query = Evaluation::where('is_submitted', true);

        // Filter based on user role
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

        $trends = $query->selectRaw('
            annee_academique,
            semestre,
            AVG(note_globale) as average_score,
            COUNT(*) as total_evaluations
        ')
        ->groupBy('annee_academique', 'semestre')
        ->orderBy('annee_academique', 'desc')
        ->orderBy('semestre', 'desc')
        ->limit($years * 2) // 2 semesters per year
        ->get();

        return response()->json(['trends' => $trends]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/comparison",
     *     tags={"Statistiques"},
     *     summary="Comparaison entre périodes",
     *     description="Accessible uniquement aux chefs de département et administrateurs",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="period1[semestre]",
     *         in="query",
     *         description="Semestre de la première période",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="period1[annee_academique]",
     *         in="query",
     *         description="Année académique de la première période",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="period2[semestre]",
     *         in="query",
     *         description="Semestre de la deuxième période",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="period2[annee_academique]",
     *         in="query",
     *         description="Année académique de la deuxième période",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comparaison entre les périodes"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function comparison(Request $request)
    {
        $user = auth()->user();
        $period1 = $request->get('period1', ['semestre' => 'S1', 'annee_academique' => '2024-2025']);
        $period2 = $request->get('period2', ['semestre' => 'S2', 'annee_academique' => '2023-2024']);

        $query = Evaluation::where('is_submitted', true);

        // Filter based on user role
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

        // Period 1 statistics
        $period1Stats = $query->where('semestre', $period1['semestre'])
            ->where('annee_academique', $period1['annee_academique'])
            ->selectRaw('
                AVG(note_globale) as average_score,
                COUNT(*) as total_evaluations,
                MIN(note_globale) as min_score,
                MAX(note_globale) as max_score
            ')
            ->first();

        // Period 2 statistics
        $period2Stats = $query->where('semestre', $period2['semestre'])
            ->where('annee_academique', $period2['annee_academique'])
            ->selectRaw('
                AVG(note_globale) as average_score,
                COUNT(*) as total_evaluations,
                MIN(note_globale) as min_score,
                MAX(note_globale) as max_score
            ')
            ->first();

        $comparison = [
            'period1' => [
                'period' => $period1,
                'statistics' => $period1Stats
            ],
            'period2' => [
                'period' => $period2,
                'statistics' => $period2Stats
            ],
            'difference' => [
                'average_score_change' => round(($period1Stats->average_score - $period2Stats->average_score), 2),
                'total_evaluations_change' => $period1Stats->total_evaluations - $period2Stats->total_evaluations,
                'percentage_change' => $period2Stats->average_score > 0 ? 
                    round((($period1Stats->average_score - $period2Stats->average_score) / $period2Stats->average_score) * 100, 2) : 0
            ]
        ];

        return response()->json(['comparison' => $comparison]);
    }

    /**
     * @OA\Get(
     *     path="/api/statistics/export",
     *     tags={"Statistiques"},
     *     summary="Exporter les statistiques",
     *     description="Accessible uniquement aux chefs de département et administrateurs",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="Type de statistiques à exporter (general, by_criteria, by_matiere)",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="semestre",
     *         in="query",
     *         description="Filtrer par semestre",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="annee_academique",
     *         in="query",
     *         description="Filtrer par année académique",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Fichier CSV des statistiques",
     *         @OA\Header(
     *             header="Content-Type",
     *             description="text/csv",
     *             @OA\Schema(type="string")
     *         ),
     *         @OA\Header(
     *             header="Content-Disposition",
     *             description="attachment; filename=statistics.csv",
     *             @OA\Schema(type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     )
     * )
     */
    public function export(Request $request)
    {
        $user = auth()->user();
        $type = $request->get('type', 'general');
        $semestre = $request->get('semestre', 'S1');
        $anneeAcademique = $request->get('annee_academique', '2024-2025');

        // Only admin and department heads can export
        if (!$user->isAdmin() && !$user->isDepartmentHead()) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        $filename = "statistics_{$type}_{$semestre}_{$anneeAcademique}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ];

        $callback = function() use ($type, $semestre, $anneeAcademique, $user) {
            $file = fopen('php://output', 'w');
            
            // Add headers based on type
            switch ($type) {
                case 'general':
                    fputcsv($file, ['Métrique', 'Valeur']);
                    fputcsv($file, ['Total Évaluations', $this->getGeneralStats($semestre, $anneeAcademique, $user)['total_evaluations']]);
                    fputcsv($file, ['Note Moyenne', $this->getGeneralStats($semestre, $anneeAcademique, $user)['average_score']]);
                    break;
                    
                case 'by_criteria':
                    fputcsv($file, ['Critère', 'Note Moyenne', 'Total Évaluations', 'Note Min', 'Note Max']);
                    $criteriaStats = $this->getCriteriaStats($semestre, $anneeAcademique, $user);
                    foreach ($criteriaStats as $stat) {
                        fputcsv($file, [$stat->nom, $stat->average_score, $stat->total_evaluations, $stat->min_score, $stat->max_score]);
                    }
                    break;
                    
                case 'by_matiere':
                    fputcsv($file, ['Matière', 'Code', 'Note Moyenne', 'Total Évaluations', 'Note Min', 'Note Max']);
                    $matiereStats = $this->getMatiereStats($semestre, $anneeAcademique, $user);
                    foreach ($matiereStats as $stat) {
                        fputcsv($file, [$stat->nom, $stat->code, $stat->average_score, $stat->total_evaluations, $stat->min_score, $stat->max_score]);
                    }
                    break;
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Helper method to get general statistics.
     */
    private function getGeneralStats($semestre, $anneeAcademique, $user)
    {
        $query = Evaluation::where('is_submitted', true)
            ->where('semestre', $semestre)
            ->where('annee_academique', $anneeAcademique);

        if ($user->isDepartmentHead()) {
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

        return [
            'total_evaluations' => $query->count(),
            'average_score' => round($query->avg('note_globale'), 2)
        ];
    }

    /**
     * Helper method to get criteria statistics.
     */
    private function getCriteriaStats($semestre, $anneeAcademique, $user)
    {
        $query = Evaluation::join('evaluation_details', 'evaluations.id', '=', 'evaluation_details.evaluation_id')
            ->join('criteria', 'evaluation_details.critere_id', '=', 'criteria.id')
            ->where('evaluations.is_submitted', true)
            ->where('evaluations.semestre', $semestre)
            ->where('evaluations.annee_academique', $anneeAcademique);

        if ($user->isDepartmentHead()) {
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

        return $query->selectRaw('
            criteria.nom,
            AVG(evaluation_details.note) as average_score,
            COUNT(evaluation_details.id) as total_evaluations,
            MIN(evaluation_details.note) as min_score,
            MAX(evaluation_details.note) as max_score
        ')
        ->groupBy('criteria.id', 'criteria.nom')
        ->get();
    }

    /**
     * Helper method to get matiere statistics.
     */
    private function getMatiereStats($semestre, $anneeAcademique, $user)
    {
        $query = Evaluation::join('matieres', 'evaluations.matiere_id', '=', 'matieres.id')
            ->where('evaluations.is_submitted', true)
            ->where('evaluations.semestre', $semestre)
            ->where('evaluations.annee_academique', $anneeAcademique);

        if ($user->isDepartmentHead()) {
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

        return $query->selectRaw('
            matieres.nom,
            matieres.code,
            AVG(evaluations.note_globale) as average_score,
            COUNT(evaluations.id) as total_evaluations,
            MIN(evaluations.note_globale) as min_score,
            MAX(evaluations.note_globale) as max_score
        ')
        ->groupBy('matieres.id', 'matieres.nom', 'matieres.code')
        ->get();
    }

    /**
     * Clear statistics cache.
     */
    public function clearCache(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            return response()->json(['error' => 'Non autorisé'], 403);
        }

        $type = $request->get('type');
        $params = $request->get('params', []);

        $this->statisticsService->invalidateCache($type, $params);

        return response()->json(['message' => 'Cache invalidé avec succès']);
    }
} 