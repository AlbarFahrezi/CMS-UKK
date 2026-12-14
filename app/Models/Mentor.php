<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mentor extends Model
{
    protected $table = 'mentors';
    protected $primaryKey = 'id_mentor';
    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'nama_mentor',
        'spesialisasi',
        'no_hp',
        'alamat',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_mentor', 'id_mentor');
    }
}