<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pertandingan extends Model
{
    protected $table = 'pertandingan';

    protected $fillable = [
        'kompetisi_id',
        'stadion_id',
        'tim_a_id',
        'tim_b_id',
        'nomor_pertandingan',
        'grup',
        'tanggal_pertandingan',
        'jam_kick_off',
        'estimasi_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pertandingan' => 'date',
        ];
    }

    public function kompetisi(): BelongsTo
    {
        return $this->belongsTo(Kompetisi::class);
    }

    public function stadion(): BelongsTo
    {
        return $this->belongsTo(Stadion::class);
    }

    public function timA(): BelongsTo
    {
        return $this->belongsTo(Tim::class, 'tim_a_id');
    }

    public function timB(): BelongsTo
    {
        return $this->belongsTo(Tim::class, 'tim_b_id');
    }
}
