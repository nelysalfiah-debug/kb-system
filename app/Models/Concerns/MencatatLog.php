<?php

namespace App\Models\Concerns;

use App\Models\LogAktivitas;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat tambah/ubah/hapus pada model ke tabel log_aktivitas.
 */
trait MencatatLog
{
    protected static function bootMencatatLog(): void
    {
        $peta = ['created' => 'tambah', 'updated' => 'ubah', 'deleted' => 'hapus'];

        foreach ($peta as $event => $aksi) {
            static::registerModelEvent($event, function (Model $model) use ($aksi) {
                if ($aksi === 'ubah' && ! $model->wasChanged()) {
                    return;
                }

                LogAktivitas::create([
                    'user_id' => auth()->id(),
                    'aksi' => $aksi,
                    'tabel' => $model->getTable(),
                    'record_id' => $model->getKey(),
                    'waktu' => now(),
                ]);
            });
        }
    }
}
