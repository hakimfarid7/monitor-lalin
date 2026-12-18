<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reading extends Model
{
    protected $fillable = ['camera_id', 'occupancy', 'vehicle_count', 'count_motor', 'count_car', 'count_bus', 'count_truck', 'count_bicycle', 'level'];

    public static function levelFor(float $occ): string
    {
        return $occ < 12 ? 'Lancar' : ($occ < 30 ? 'Ramai lancar' : ($occ < 50 ? 'Padat' : 'Macet'));
    }

    public static function colorFor(?string $level): string
    {
        return [
            'Lancar' => '#16a34a',
            'Ramai lancar' => '#ca8a04',
            'Padat' => '#ea580c',
            'Macet' => '#dc2626',
        ][$level] ?? '#64748b';
    }

    public function camera()
    {
        return $this->belongsTo(Camera::class);
    }
}
