<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'matricule',
        'nom',
        'prenom',
        'email',
        'password',
        'role_id',
        'date_naissance',
        'telephone',
        'adresse',
        'photo',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'date_naissance' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
     * Get the role that owns the user.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the evaluations created by the user (as student).
     */
    public function evaluationsAsStudent()
    {
        return $this->hasMany(Evaluation::class, 'etudiant_id');
    }

    /**
     * Get the evaluations received by the user (as teacher).
     */
    public function evaluationsAsTeacher()
    {
        return $this->hasMany(Evaluation::class, 'enseignant_id');
    }

    /**
     * Get the matieres taught by the user (as teacher).
     */
    public function matieresEnseignees()
    {
        return $this->belongsToMany(Matiere::class, 'enseignant_matieres', 'enseignant_id', 'matiere_id')
                    ->withPivot('semestre', 'annee_academique', 'heures_attribuees', 'is_active')
                    ->withTimestamps();
    }

    /**
     * Get the matieres enrolled by the user (as student).
     */
    public function matieresInscrites()
    {
        return $this->belongsToMany(Matiere::class, 'etudiant_matieres', 'etudiant_id', 'matiere_id')
                    ->withPivot('semestre', 'annee_academique', 'is_active')
                    ->withTimestamps();
    }

    /**
     * Get the department where the user is head (if any).
     */
    public function departementChef()
    {
        return $this->hasOne(Departement::class, 'chef_departement_id');
    }

    /**
     * Get the activity logs for the user.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Check if user has a specific role.
     */
    public function hasRole($role)
    {
        return $this->role->nom === $role;
    }

    /**
     * Check if user is admin.
     */
    public function isAdmin()
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is teacher.
     */
    public function isTeacher()
    {
        return $this->hasRole('enseignant');
    }

    /**
     * Check if user is student.
     */
    public function isStudent()
    {
        return $this->hasRole('etudiant');
    }

    /**
     * Check if user is department head.
     */
    public function isDepartmentHead()
    {
        return $this->hasRole('chef_departement');
    }

    /**
     * Get user's full name.
     */
    public function getFullNameAttribute()
    {
        return $this->prenom . ' ' . $this->nom;
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include users by role.
     */
    public function scopeByRole($query, $role)
    {
        return $query->whereHas('role', function ($q) use ($role) {
            $q->where('nom', $role);
        });
    }
} 