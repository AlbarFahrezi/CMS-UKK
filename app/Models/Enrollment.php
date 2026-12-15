<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    protected $table = 'enrollments';
    protected $primaryKey = 'id_enrollment';
    public $timestamps = false;

    protected $fillable = [
        'id_student',
        'id_class',
        'id_user',
        'tgl_pendaftaran',
        'tgl_selesai',
        'status_pendaftaran',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'id_student', 'id_student');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_class', 'id_class');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'id_enrollment', 'id_enrollment');
    }
}