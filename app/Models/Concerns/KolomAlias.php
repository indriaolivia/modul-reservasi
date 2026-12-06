<?php

namespace App\Models\Concerns;

/**
 * Memetakan nama atribut gaya Laravel (mis. "status", "kafe_id") ke nama kolom
 * asli di database teno (mis. "Status", "Id_Kafe"), supaya $model->status,
 * $model->update(['status' => ...]) dan create([...]) tetap bekerja.
 *
 * Catatan: ini hanya berlaku untuk atribut model. Pada query (where, orderBy,
 * pluck, update massal) tetap gunakan nama kolom asli.
 *
 * Model yang memakai trait ini wajib mendefinisikan: protected const ALIAS = [...].
 */
trait KolomAlias
{
    public function getAttribute($key)
    {
        return parent::getAttribute(static::ALIAS[$key] ?? $key);
    }

    public function setAttribute($key, $value)
    {
        return parent::setAttribute(static::ALIAS[$key] ?? $key, $value);
    }

    public function __isset($key)
    {
        return parent::__isset(static::ALIAS[$key] ?? $key);
    }
}
