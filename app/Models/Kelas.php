<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'classes';
    protected $primaryKey = 'id_class';
    public $timestamps = false;

    protected $fillable = [
        'id_course',
        'id_mentor',
        'nama_kelas',
        'jadwal_hari_jam',
        'ruangan',
        'kapasitas_maks',
        'status_kelas',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'id_course', 'id_course');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Mentor::class, 'id_mentor', 'id_mentor');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'id_class', 'id_class');
    }
}