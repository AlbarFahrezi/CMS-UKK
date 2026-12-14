<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $table = 'courses';
    protected $primaryKey = 'id_course';

    protected $fillable = [
        'nama_kursus',
        'deskripsi',
        'durasi_pertemuan',
        'biaya_kursus',
    ];

    public function classes(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_course', 'id_course');
    }
}