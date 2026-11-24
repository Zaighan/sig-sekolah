<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sekolah extends Model
{
    /** Jarak maksimal (meter) sekolah boleh menggeser titik lokasinya. */
    public const BATAS_GESER_METER = 500;

    protected $fillable = [
        'npsn', 'nama', 'jenjang', 'status', 'alamat',
        'kecamatan', 'telepon', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
        ];
    }

    public function profil(): HasOne
    {
        return $this->hasOne(ProfilSekolah::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Jarak (meter) dari titik tersimpan ke titik baru, rumus Haversine. */
    public function jarakKe(float $lat, float $lng): float
    {
        $radius = 6371000;
        $p1 = deg2rad($this->latitude);
        $p2 = deg2rad($lat);
        $dLat = $p2 - $p1;
        $dLng = deg2rad($lng - $this->longitude);

        $a = sin($dLat / 2) ** 2
           + cos($p1) * cos($p2) * sin($dLng / 2) ** 2;

        return 2 * $radius * asin(min(1, sqrt($a)));
    }
}