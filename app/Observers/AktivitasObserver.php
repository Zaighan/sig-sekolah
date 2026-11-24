<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\Sekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AktivitasObserver
{
    public function created(Model $model): void
    {
        $this->catat('dibuat', $model);
    }

    public function updated(Model $model): void
    {
        $perubahan = [];

        foreach ($model->getChanges() as $kolom => $nilai) {
            if ($kolom === 'updated_at') {
                continue;
            }
            $perubahan[$kolom] = [
                'lama' => $model->getOriginal($kolom),
                'baru' => $model->getAttribute($kolom),
            ];
        }

        if ($perubahan) {
            $this->catat('diubah', $model, $perubahan);
        }
    }

    public function deleted(Model $model): void
    {
        $this->catat('dihapus', $model);
    }

    private function catat(string $aksi, Model $model, ?array $perubahan = null): void
    {
        $sekolah = $model instanceof Sekolah ? $model : $model->sekolah;

        LogAktivitas::create([
            'user_id'      => Auth::id(),
            'aksi'         => $aksi,
            'objek'        => $model instanceof Sekolah ? 'Data sekolah' : 'Profil sekolah',
            'objek_id'     => $model->getKey(),
            'nama_sekolah' => $sekolah?->nama,
            'perubahan'    => $perubahan,
        ]);
    }
}