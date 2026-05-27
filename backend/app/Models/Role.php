<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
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
    ];

    /**
     * Get the users that belong to this role.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Check if role is admin.
     */
    public function isAdmin()
    {
        return $this->nom === 'admin';
    }

    /**
     * Check if role is teacher.
     */
    public function isTeacher()
    {
        return $this->nom === 'enseignant';
    }

    /**
     * Check if role is student.
     */
    public function isStudent()
    {
        return $this->nom === 'etudiant';
    }

    /**
     * Check if role is department head.
     */
    public function isDepartmentHead()
    {
        return $this->nom === 'chef_departement';
    }
} 