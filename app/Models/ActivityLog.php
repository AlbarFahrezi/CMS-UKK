<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';
    protected $primaryKey = 'id_log';
    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'role_user',
        'aktivitas',
        'created_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public static function catat(int $userId, string $role, string $aktivitas): void
    {
        self::create([
            'id_user' => $userId,
            'role_user' => $role,
            'aktivitas' => $aktivitas,
            'created_at' => now(),
        ]);
    }
}