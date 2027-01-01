<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Lock one row inside the caller's transaction and return it as it stands now.
 *
 * SQLite has no SELECT ... FOR UPDATE, so the row is written first: that takes the write lock before
 * anything is read, and avoids a read-to-write upgrade failing with SQLITE_BUSY.
 */
final class RowLock
{
    /**
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @return T
     *
     * @throws ModelNotFoundException
     */
    public static function acquire(string $model, int $id): Model
    {
        if (DB::getDriverName() !== 'sqlite') {
            return $model::query()->whereKey($id)->lockForUpdate()->firstOrFail();
        }

        DB::table((new $model)->getTable())->where('id', $id)->update(['updated_at' => now()]);

        return $model::query()->findOrFail($id);
    }
}
