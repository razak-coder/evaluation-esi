<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Departement extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nom',
        'code',
        'description',
        'chef_departement_id',
    ];

    /**
     * Get the department head.
     */
    public function chefDepartement()
    {
        return $this->belongsTo(User::class, 'chef_departement_id');
    }

    /**
     * Get the matieres for this department.
     */
    public function matieres()
    {
        return $this->hasMany(Matiere::class);
    }

    /**
     * Get the teachers in this department.
     */
    public function enseignants()
    {
        return $this->hasMany(User::class)->whereHas('role', function ($query) {
            $query->where('nom', 'enseignant');
        });
    }

    /**
     * Get the students in this department.
     */
    public function etudiants()
    {
        return $this->hasMany(User::class)->whereHas('role', function ($query) {
            $query->where('nom', 'etudiant');
        });
    }

    /**
     * Scope a query to only include departments by code.
     */
    public function scopeByCode($query, $code)
    {
        return $query->where('code', $code);
    }

    /**
     * Get the average evaluation score for this department.
     */
    public function getAverageScoreAttribute()
    {
        return $this->matieres()
                    ->with('evaluations')
                    ->get()
                    ->flatMap(function ($matiere) {
                        return $matiere->evaluations->where('is_submitted', true);
                    })
                    ->avg('note_globale');
    }

    /**
     * Get the number of evaluations for this department.
     */
    public function getEvaluationsCountAttribute()
    {
        return $this->matieres()
                    ->with('evaluations')
                    ->get()
                    ->flatMap(function ($matiere) {
                        return $matiere->evaluations->where('is_submitted', true);
                    })
                    ->count();
    }
} 