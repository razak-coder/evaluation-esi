<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'etudiant_id',
        'enseignant_id',
        'matiere_id',
        'semestre',
        'annee_academique',
        'note_globale',
        'commentaire',
        'is_anonymous',
        'is_submitted',
        'submitted_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'note_globale' => 'decimal:2',
        'is_anonymous' => 'boolean',
        'is_submitted' => 'boolean',
        'submitted_at' => 'datetime',
    ];

    /**
     * Get the student that created the evaluation.
     */
    public function etudiant()
    {
        return $this->belongsTo(User::class, 'etudiant_id');
    }

    /**
     * Get the teacher that received the evaluation.
     */
    public function enseignant()
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    /**
     * Get the matiere that was evaluated.
     */
    public function matiere()
    {
        return $this->belongsTo(Matiere::class);
    }

    /**
     * Get the evaluation details (notes by criteria).
     */
    public function details()
    {
        return $this->hasMany(EvaluationDetail::class);
    }

    /**
     * Scope a query to only include submitted evaluations.
     */
    public function scopeSubmitted($query)
    {
        return $query->where('is_submitted', true);
    }

    /**
     * Scope a query to only include evaluations by semester and academic year.
     */
    public function scopeBySemesterAndYear($query, $semestre, $anneeAcademique)
    {
        return $query->where('semestre', $semestre)
                    ->where('annee_academique', $anneeAcademique);
    }

    /**
     * Scope a query to only include evaluations by teacher.
     */
    public function scopeByTeacher($query, $enseignantId)
    {
        return $query->where('enseignant_id', $enseignantId);
    }

    /**
     * Scope a query to only include evaluations by student.
     */
    public function scopeByStudent($query, $etudiantId)
    {
        return $query->where('etudiant_id', $etudiantId);
    }

    /**
     * Scope a query to only include evaluations by matiere.
     */
    public function scopeByMatiere($query, $matiereId)
    {
        return $query->where('matiere_id', $matiereId);
    }

    /**
     * Calculate the global score based on criteria scores.
     */
    public function calculateGlobalScore()
    {
        $totalScore = 0;
        $totalWeight = 0;

        foreach ($this->details as $detail) {
            $totalScore += $detail->note * $detail->critere->poids;
            $totalWeight += $detail->critere->poids;
        }

        if ($totalWeight > 0) {
            $this->note_globale = round($totalScore / $totalWeight, 2);
            $this->save();
        }

        return $this->note_globale;
    }

    /**
     * Submit the evaluation.
     */
    public function submit()
    {
        $this->is_submitted = true;
        $this->submitted_at = now();
        $this->save();
    }

    /**
     * Get the evaluation status.
     */
    public function getStatusAttribute()
    {
        if ($this->is_submitted) {
            return 'submitted';
        }
        return 'draft';
    }

    /**
     * Check if evaluation can be edited.
     */
    public function canBeEdited()
    {
        return !$this->is_submitted;
    }

    /**
     * Check if evaluation can be viewed by teacher.
     */
    public function canBeViewedByTeacher($teacherId)
    {
        return $this->enseignant_id === $teacherId && $this->is_submitted;
    }

    /**
     * Check if evaluation can be viewed by student.
     */
    public function canBeViewedByStudent($studentId)
    {
        return $this->etudiant_id === $studentId;
    }
} 