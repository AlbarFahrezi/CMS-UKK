<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $table = 'students';
    protected $primaryKey = 'id_student';

    protected $fillable = [
        'nama_peserta',
        'no_hp',
        'email',
        'alamat',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'id_student', 'id_student');
    }
}