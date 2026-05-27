<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matiere extends Model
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
        'credits',
        'heures_cours',
        'heures_tp',
        'departement_id',
        'niveau_id',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'credits' => 'integer',
        'heures_cours' => 'integer',
        'heures_tp' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the department that owns the matiere.
     */
    public function departement()
    {
        return $this->belongsTo(Departement::class);
    }

    /**
     * Get the niveau that owns the matiere.
     */
    public function niveau()
    {
        return $this->belongsTo(Niveau::class);
    }

    /**
     * Get the evaluations for this matiere.
     */
    public function evaluations()
    {
        return $this->hasMany(Evaluation::class);
    }

    /**
     * Get the teachers that teach this matiere.
     */
    public function enseignants()
    {
        return $this->belongsToMany(User::class, 'enseignant_matieres', 'matiere_id', 'enseignant_id')
                    ->withPivot('semestre', 'annee_academique', 'heures_attribuees', 'is_active')
                    ->withTimestamps();
    }

    /**
     * Get the students enrolled in this matiere.
     */
    public function etudiants()
    {
        return $this->belongsToMany(User::class, 'etudiant_matieres', 'matiere_id', 'etudiant_id')
                    ->withPivot('semestre', 'annee_academique', 'is_active')
                    ->withTimestamps();
    }

    /**
     * Scope a query to only include active matieres.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include matieres by department.
     */
    public function scopeByDepartement($query, $departementId)
    {
        return $query->where('departement_id', $departementId);
    }

    /**
     * Scope a query to only include matieres by niveau.
     */
    public function scopeByNiveau($query, $niveauId)
    {
        return $query->where('niveau_id', $niveauId);
    }

    /**
     * Get the total hours for this matiere.
     */
    public function getTotalHeuresAttribute()
    {
        return $this->heures_cours + $this->heures_tp;
    }

    /**
     * Get the average evaluation score for this matiere.
     */
    public function getAverageScoreAttribute()
    {
        return $this->evaluations()->where('is_submitted', true)->avg('note_globale');
    }

    /**
     * Get the number of evaluations for this matiere.
     */
    public function getEvaluationsCountAttribute()
    {
        return $this->evaluations()->where('is_submitted', true)->count();
    }
} 