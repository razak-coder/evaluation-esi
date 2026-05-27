<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Critere extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nom',
        'description',
        'poids',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'poids' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the evaluation details for this critere.
     */
    public function evaluationDetails()
    {
        return $this->hasMany(EvaluationDetail::class);
    }

    /**
     * Scope a query to only include active criteria.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the average score for this critere.
     */
    public function getAverageScoreAttribute()
    {
        return $this->evaluationDetails()
                    ->whereHas('evaluation', function ($query) {
                        $query->where('is_submitted', true);
                    })
                    ->avg('note');
    }

    /**
     * Get the number of evaluations for this critere.
     */
    public function getEvaluationsCountAttribute()
    {
        return $this->evaluationDetails()
                    ->whereHas('evaluation', function ($query) {
                        $query->where('is_submitted', true);
                    })
                    ->count();
    }
} 