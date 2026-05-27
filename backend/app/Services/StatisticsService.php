<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StatisticsService
{
    /**
     * Durée de mise en cache par défaut (24 heures)
     */
    const CACHE_DURATION = 86400;

    /**
     * Préfixe pour les clés de cache
     */
    const CACHE_PREFIX = 'stats_';

    /**
     * Obtenir les statistiques générales
     */
    public function getGeneralStatistics($semestre, $anneeAcademique, $user)
    {
        $cacheKey = $this->generateCacheKey('general', [
            'semestre' => $semestre,
            'annee' => $anneeAcademique,
            'user' => $user->id
        ]);

        return Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($semestre, $anneeAcademique, $user) {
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

            $statistics = [
                'total_evaluations' => $query->count(),
                'average_score' => round($query->avg('note_globale'), 2),
                'semestre' => $semestre,
                'annee_academique' => $anneeAcademique,
            ];

            // Distribution des scores
            $scoreDistribution = $query->selectRaw('
                CASE 
                    WHEN note_globale >= 4.5 THEN "Excellent (4.5-5.0)"
                    WHEN note_globale >= 4.0 THEN "Très bien (4.0-4.49)"
                    WHEN note_globale >= 3.5 THEN "Bien (3.5-3.99)"
                    WHEN note_globale >= 3.0 THEN "Assez bien (3.0-3.49)"
                    ELSE "Insuffisant (< 3.0)"
                END as category,
                COUNT(*) as count
            ')
            ->groupBy('category')
            ->get();

            $statistics['score_distribution'] = $scoreDistribution;

            return $statistics;
        });
    }

    /**
     * Obtenir les statistiques par critère
     */
    public function getCriteriaStatistics($semestre, $anneeAcademique, $user)
    {
        $cacheKey = $this->generateCacheKey('criteria', [
            'semestre' => $semestre,
            'annee' => $anneeAcademique,
            'user' => $user->id
        ]);

        return Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($semestre, $anneeAcademique, $user) {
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

            return $query->selectRaw('
                criteria.id,
                criteria.nom,
                criteria.description,
                criteria.poids,
                AVG(evaluation_details.note) as average_score,
                COUNT(evaluation_details.id) as total_evaluations,
                MIN(evaluation_details.note) as min_score,
                MAX(evaluation_details.note) as max_score
            ')
            ->groupBy('criteria.id', 'criteria.nom', 'criteria.description', 'criteria.poids')
            ->orderBy('criteria.id')
            ->get();
        });
    }

    /**
     * Invalider le cache des statistiques
     */
    public function invalidateCache($type = null, $params = [])
    {
        if ($type) {
            $cacheKey = $this->generateCacheKey($type, $params);
            Cache::forget($cacheKey);
        } else {
            // Invalider tout le cache des statistiques
            $keys = Cache::get('statistics_cache_keys', []);
            foreach ($keys as $key) {
                Cache::forget($key);
            }
            Cache::forget('statistics_cache_keys');
        }
    }

    /**
     * Générer une clé de cache unique
     */
    private function generateCacheKey($type, $params = [])
    {
        $key = self::CACHE_PREFIX . $type;
        
        if (!empty($params)) {
            $key .= '_' . md5(serialize($params));
        }

        // Stocker la clé pour pouvoir invalider le cache plus tard
        $keys = Cache::get('statistics_cache_keys', []);
        if (!in_array($key, $keys)) {
            $keys[] = $key;
            Cache::forever('statistics_cache_keys', $keys);
        }

        return $key;
    }
} 