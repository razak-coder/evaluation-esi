<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\Critere;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Tag(
 *     name="Évaluations",
 *     description="Gestion des évaluations des enseignements"
 * )
 */
class EvaluationController extends Controller
{
    /**
     * Create a new EvaluationController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    /**
     * @OA\Get(
     *     path="/api/evaluations",
     *     tags={"Évaluations"},
     *     summary="Liste des évaluations",
     *     description="Retourne la liste des évaluations selon le rôle de l'utilisateur",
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
     *     @OA\Parameter(
     *         name="matiere_id",
     *         in="query",
     *         description="Filtrer par matière",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrer par statut (submitted/draft)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Liste des évaluations",
     *         @OA\JsonContent(
     *             @OA\Property(property="evaluations", type="object"),
     *             @OA\Property(property="filters", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Non authentifié"
     *     )
     * )
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Evaluation::with(['etudiant', 'enseignant', 'matiere', 'details.critere']);

        // Filter based on user role
        if ($user->isStudent()) {
            $query->where('etudiant_id', $user->id);
        } elseif ($user->isTeacher()) {
            $query->where('enseignant_id', $user->id);
        } elseif ($user->isDepartmentHead()) {
            // Get evaluations for teachers in the same department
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

        // Apply filters
        if ($request->has('semestre')) {
            $query->where('semestre', $request->semestre);
        }

        if ($request->has('annee_academique')) {
            $query->where('annee_academique', $request->annee_academique);
        }

        if ($request->has('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }

        if ($request->has('status')) {
            if ($request->status === 'submitted') {
                $query->where('is_submitted', true);
            } elseif ($request->status === 'draft') {
                $query->where('is_submitted', false);
            }
        }

        $evaluations = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'evaluations' => $evaluations,
            'filters' => $request->only(['semestre', 'annee_academique', 'matiere_id', 'status'])
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/evaluations",
     *     tags={"Évaluations"},
     *     summary="Créer une nouvelle évaluation",
     *     description="Accessible uniquement aux étudiants",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"enseignant_id","matiere_id","semestre","annee_academique","details"},
     *             @OA\Property(property="enseignant_id", type="integer"),
     *             @OA\Property(property="matiere_id", type="integer"),
     *             @OA\Property(property="semestre", type="string"),
     *             @OA\Property(property="annee_academique", type="string"),
     *             @OA\Property(property="commentaire", type="string"),
     *             @OA\Property(property="is_anonymous", type="boolean"),
     *             @OA\Property(property="details", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="critere_id", type="integer"),
     *                     @OA\Property(property="note", type="number"),
     *                     @OA\Property(property="commentaire", type="string")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Évaluation créée avec succès"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Données invalides"
     *     )
     * )
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        if (!$user->isStudent()) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'enseignant_id' => 'required|exists:users,id',
            'matiere_id' => 'required|exists:matieres,id',
            'semestre' => 'required|string|max:20',
            'annee_academique' => 'required|string|max:9',
            'commentaire' => 'nullable|string',
            'is_anonymous' => 'boolean',
            'details' => 'required|array|min:1',
            'details.*.critere_id' => 'required|exists:criteria,id',
            'details.*.note' => 'required|numeric|min:0|max:5',
            'details.*.commentaire' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Check if student is enrolled in this matiere
        $isEnrolled = $user->matieresInscrites()
            ->where('matiere_id', $request->matiere_id)
            ->where('semestre', $request->semestre)
            ->where('annee_academique', $request->annee_academique)
            ->exists();

        if (!$isEnrolled) {
            return response()->json(['error' => 'Vous n\'êtes pas inscrit à cette matière'], 403);
        }

        // Check if teacher teaches this matiere
        $teacherTeaches = User::find($request->enseignant_id)
            ->matieresEnseignees()
            ->where('matiere_id', $request->matiere_id)
            ->where('semestre', $request->semestre)
            ->where('annee_academique', $request->annee_academique)
            ->exists();

        if (!$teacherTeaches) {
            return response()->json(['error' => 'Cet enseignant n\'enseigne pas cette matière'], 403);
        }

        // Check if evaluation already exists
        $existingEvaluation = Evaluation::where([
            'etudiant_id' => $user->id,
            'enseignant_id' => $request->enseignant_id,
            'matiere_id' => $request->matiere_id,
            'semestre' => $request->semestre,
            'annee_academique' => $request->annee_academique,
        ])->first();

        if ($existingEvaluation) {
            return response()->json(['error' => 'Une évaluation existe déjà pour cette matière'], 409);
        }

        DB::beginTransaction();

        try {
            // Create evaluation
            $evaluation = Evaluation::create([
                'etudiant_id' => $user->id,
                'enseignant_id' => $request->enseignant_id,
                'matiere_id' => $request->matiere_id,
                'semestre' => $request->semestre,
                'annee_academique' => $request->annee_academique,
                'commentaire' => $request->commentaire,
                'is_anonymous' => $request->is_anonymous ?? false,
                'is_submitted' => $request->is_submitted ?? false,
            ]);

            // Create evaluation details
            foreach ($request->details as $detail) {
                EvaluationDetail::create([
                    'evaluation_id' => $evaluation->id,
                    'critere_id' => $detail['critere_id'],
                    'note' => $detail['note'],
                    'commentaire' => $detail['commentaire'] ?? null,
                ]);
            }

            // Calculate global score
            $evaluation->calculateGlobalScore();

            // Submit evaluation if requested
            if ($request->is_submitted) {
                $evaluation->submit();
            }

            DB::commit();

            return response()->json([
                'message' => 'Évaluation créée avec succès',
                'evaluation' => $evaluation->load(['etudiant', 'enseignant', 'matiere', 'details.critere'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Erreur lors de la création de l\'évaluation'], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/evaluations/{id}",
     *     tags={"Évaluations"},
     *     summary="Détails d'une évaluation",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID de l'évaluation",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Détails de l'évaluation"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Évaluation non trouvée"
     *     )
     * )
     */
    public function show($id)
    {
        $user = auth()->user();
        $evaluation = Evaluation::with(['etudiant', 'enseignant', 'matiere', 'details.critere'])->findOrFail($id);

        // Check permissions
        if ($user->isStudent() && $evaluation->etudiant_id !== $user->id) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        if ($user->isTeacher() && $evaluation->enseignant_id !== $user->id) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        if ($user->isTeacher() && !$evaluation->is_submitted) {
            return response()->json(['error' => 'Cette évaluation n\'est pas encore soumise'], 403);
        }

        return response()->json(['evaluation' => $evaluation]);
    }

    /**
     * @OA\Put(
     *     path="/api/evaluations/{id}",
     *     tags={"Évaluations"},
     *     summary="Modifier une évaluation",
     *     description="Accessible uniquement aux étudiants propriétaires de l'évaluation",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID de l'évaluation",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="commentaire", type="string"),
     *             @OA\Property(property="is_anonymous", type="boolean"),
     *             @OA\Property(property="details", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="critere_id", type="integer"),
     *                     @OA\Property(property="note", type="number"),
     *                     @OA\Property(property="commentaire", type="string")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Évaluation mise à jour avec succès"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Évaluation non trouvée"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Données invalides"
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $evaluation = Evaluation::findOrFail($id);

        if (!$user->isStudent() || $evaluation->etudiant_id !== $user->id) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        if (!$evaluation->canBeEdited()) {
            return response()->json(['error' => 'Cette évaluation ne peut plus être modifiée'], 403);
        }

        $validator = Validator::make($request->all(), [
            'commentaire' => 'nullable|string',
            'is_anonymous' => 'boolean',
            'details' => 'sometimes|array|min:1',
            'details.*.critere_id' => 'required|exists:criteria,id',
            'details.*.note' => 'required|numeric|min:0|max:5',
            'details.*.commentaire' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            // Update evaluation
            $evaluation->update($request->only(['commentaire', 'is_anonymous']));

            // Update evaluation details if provided
            if ($request->has('details')) {
                // Delete existing details
                $evaluation->details()->delete();

                // Create new details
                foreach ($request->details as $detail) {
                    EvaluationDetail::create([
                        'evaluation_id' => $evaluation->id,
                        'critere_id' => $detail['critere_id'],
                        'note' => $detail['note'],
                        'commentaire' => $detail['commentaire'] ?? null,
                    ]);
                }

                // Recalculate global score
                $evaluation->calculateGlobalScore();
            }

            DB::commit();

            return response()->json([
                'message' => 'Évaluation mise à jour avec succès',
                'evaluation' => $evaluation->load(['etudiant', 'enseignant', 'matiere', 'details.critere'])
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Erreur lors de la mise à jour de l\'évaluation'], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/evaluations/{id}/submit",
     *     tags={"Évaluations"},
     *     summary="Soumettre une évaluation",
     *     description="Accessible uniquement aux étudiants propriétaires de l'évaluation",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID de l'évaluation",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Évaluation soumise avec succès"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Évaluation non trouvée"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Évaluation déjà soumise ou critères incomplets"
     *     )
     * )
     */
    public function submit($id)
    {
        $user = auth()->user();
        $evaluation = Evaluation::findOrFail($id);

        if (!$user->isStudent() || $evaluation->etudiant_id !== $user->id) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        if ($evaluation->is_submitted) {
            return response()->json(['error' => 'Cette évaluation est déjà soumise'], 400);
        }

        // Check if all criteria are evaluated
        $criteriaCount = Critere::active()->count();
        $evaluatedCriteriaCount = $evaluation->details()->count();

        if ($evaluatedCriteriaCount < $criteriaCount) {
            return response()->json(['error' => 'Tous les critères doivent être évalués'], 400);
        }

        $evaluation->submit();

        return response()->json([
            'message' => 'Évaluation soumise avec succès',
            'evaluation' => $evaluation->load(['etudiant', 'enseignant', 'matiere', 'details.critere'])
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/evaluations/{id}",
     *     tags={"Évaluations"},
     *     summary="Supprimer une évaluation",
     *     description="Accessible uniquement aux étudiants propriétaires de l'évaluation non soumise",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID de l'évaluation",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Évaluation supprimée avec succès"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Non autorisé"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Évaluation non trouvée"
     *     )
     * )
     */
    public function destroy($id)
    {
        $user = auth()->user();
        $evaluation = Evaluation::findOrFail($id);

        if (!$user->isStudent() || $evaluation->etudiant_id !== $user->id) {
            return response()->json(['error' => 'Accès non autorisé'], 403);
        }

        if ($evaluation->is_submitted) {
            return response()->json(['error' => 'Impossible de supprimer une évaluation soumise'], 403);
        }

        $evaluation->delete();

        return response()->json(['message' => 'Évaluation supprimée avec succès']);
    }

    /**
     * @OA\Get(
     *     path="/api/evaluations/criteria",
     *     tags={"Évaluations"},
     *     summary="Liste des critères d'évaluation",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Liste des critères"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Non authentifié"
     *     )
     * )
     */
    public function getCriteria()
    {
        $criteria = Critere::active()->get();

        return response()->json(['criteria' => $criteria]);
    }

    /**
     * @OA\Get(
     *     path="/api/evaluations/matieres",
     *     tags={"Évaluations"},
     *     summary="Liste des matières disponibles pour l'évaluation",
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
     *         description="Liste des matières"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Non authentifié"
     *     )
     * )
     */
    public function getMatieres(Request $request)
    {
        $user = auth()->user();
        $query = Matiere::with(['departement', 'niveau'])->active();

        if ($user->isStudent()) {
            $query->whereHas('etudiants', function ($q) use ($user) {
                $q->where('etudiant_id', $user->id);
                if ($request->has('semestre')) {
                    $q->where('semestre', $request->semestre);
                }
                if ($request->has('annee_academique')) {
                    $q->where('annee_academique', $request->annee_academique);
                }
            });
        } elseif ($user->isTeacher()) {
            $query->whereHas('enseignants', function ($q) use ($user) {
                $q->where('enseignant_id', $user->id);
                if ($request->has('semestre')) {
                    $q->where('semestre', $request->semestre);
                }
                if ($request->has('annee_academique')) {
                    $q->where('annee_academique', $request->annee_academique);
                }
            });
        }

        $matieres = $query->get();

        return response()->json(['matieres' => $matieres]);
    }
} 