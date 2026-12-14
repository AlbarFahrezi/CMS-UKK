<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'id_payment';
    public $timestamps = false;

    protected $fillable = [
        'id_enrollment',
        'id_user',
        'nomor_unik',
        'total_tagihan',
        'uang_bayar',
        'uang_kembali',
        'metode_pembayaran',
        'tgl_bayar',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'id_enrollment', 'id_enrollment');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}