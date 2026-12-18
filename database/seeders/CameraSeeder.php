<?php

namespace Database\Seeders;

use App\Models\Camera;
use App\Models\Reading;
use Illuminate\Database\Seeder;

/**
 * DATA CONTOH untuk demo tampilan. Nama, lokasi, koordinat, dan angka
 * kepadatan di sini BUKAN data nyata. Ubah/hapus lewat menu "Kelola Kamera".
 */
class CameraSeeder extends Seeder
{
    public function run(): void
    {
        $cams = [
            ['Contoh: Simpang A', -5.4290, 105.2610],
            ['Contoh: Simpang B', -5.4380, 105.2680],
            ['Contoh: Ruas Jalan C', -5.4200, 105.2560],
            ['Contoh: Ruas Jalan D', -5.4460, 105.2590],
        ];

        foreach ($cams as $i => [$name, $lat, $lng]) {
            $cam = Camera::create([
                'name' => $name,
                'location' => '[ISI LOKASI]',
                'latitude' => $lat,
                'longitude' => $lng,
                'is_active' => true,
            ]);

            for ($m = 24 * 60; $m >= 0; $m -= 30) {
                $t = now()->subMinutes($m);
                $h = $t->hour + $t->minute / 60;
                $base = 12 + 28 * exp(-pow($h - 7.5, 2) / 3) + 32 * exp(-pow($h - 17, 2) / 4) + $i * 4;
                $occ = max(1, min(95, $base + rand(-4, 4)));

                $tot = (int) ($occ * 0.9);
                $mo = (int) round($tot * 0.6);
                $ca = (int) round($tot * 0.28);
                $bu = (int) round($tot * 0.04);
                $tr = (int) round($tot * 0.05);
                $sp = max(0, $tot - $mo - $ca - $bu - $tr);

                $r = new Reading([
                    'camera_id' => $cam->id,
                    'occupancy' => round($occ, 1),
                    'vehicle_count' => $tot,
                    'count_motor' => $mo,
                    'count_car' => $ca,
                    'count_bus' => $bu,
                    'count_truck' => $tr,
                    'count_bicycle' => $sp,
                    'level' => Reading::levelFor($occ),
                ]);
                $r->created_at = $t;
                $r->updated_at = $t;
                $r->save();
            }
        }
    }
}
