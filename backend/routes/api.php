<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EvaluationController;
use App\Http\Controllers\Api\StatisticsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Routes publiques
Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register'])->middleware('role:admin');
});

// Routes protégées
Route::group(['middleware' => 'auth:api'], function () {
    // Routes d'authentification
    Route::group(['prefix' => 'auth'], function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
    });

    // Routes des évaluations
    Route::group(['prefix' => 'evaluations'], function () {
        // Routes accessibles aux étudiants
        Route::group(['middleware' => 'role:etudiant,admin'], function () {
            Route::post('/', [EvaluationController::class, 'store']);
            Route::put('/{id}', [EvaluationController::class, 'update']);
            Route::delete('/{id}', [EvaluationController::class, 'destroy']);
            Route::post('/{id}/submit', [EvaluationController::class, 'submit']);
        });

        // Routes accessibles à tous les utilisateurs authentifiés
        Route::get('/', [EvaluationController::class, 'index']);
        Route::get('/{id}', [EvaluationController::class, 'show']);
        Route::get('/criteria', [EvaluationController::class, 'getCriteria']);
        Route::get('/matieres', [EvaluationController::class, 'getMatieres']);
    });

    // Routes des statistiques
    Route::group(['prefix' => 'statistics'], function () {
        // Statistiques de base accessibles aux enseignants et chefs de département
        Route::group(['middleware' => 'role:enseignant,chef_departement,admin'], function () {
            Route::get('/general', [StatisticsController::class, 'general']);
            Route::get('/criteria', [StatisticsController::class, 'byCriteria']);
            Route::get('/matieres', [StatisticsController::class, 'byMatiere']);
            Route::get('/trends', [StatisticsController::class, 'trends']);
        });

        // Statistiques avancées accessibles uniquement aux chefs de département et admin
        Route::group(['middleware' => 'role:chef_departement,admin'], function () {
            Route::get('/departments', [StatisticsController::class, 'byDepartment']);
            Route::get('/teachers', [StatisticsController::class, 'teacherPerformance']);
            Route::get('/comparison', [StatisticsController::class, 'comparison']);
            Route::get('/export', [StatisticsController::class, 'export']);
        });

        // Gestion du cache (admin uniquement)
        Route::group(['middleware' => 'role:admin'], function () {
            Route::post('/cache/clear', [StatisticsController::class, 'clearCache']);
        });
    });
}); 