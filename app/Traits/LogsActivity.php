<?php

namespace App\Traits;

use App\Models\AuditTrail;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

trait LogsActivity
{
    public static function bootLogsActivity()
    {
        static::updated(function ($model) {
            $model->logChange('UPDATE');
        });

        static::created(function ($model) {
            $model->logChange('INSERT');
        });

        static::deleted(function ($model) {
            $model->logChange('DELETE');
        });
    }

    protected function logChange($actionType)
    {
        $user = Auth::user();
        $userId = $user ? $user->EmpNo : 'SYSTEM';
        $userName = $user ? $user->EmpName : 'SYSTEM';

        $oldValues = [];
        $newValues = [];

        if ($actionType === 'UPDATE') {
            foreach ($this->getDirty() as $attribute => $value) {
                if (in_array($attribute, $this->dontLog() ?? [])) continue;
                $oldValues[$attribute] = $this->getOriginal($attribute);
                $newValues[$attribute] = $value;
            }
        } elseif ($actionType === 'INSERT') {
            $newValues = $this->getAttributes();
            // Tapis medan sensitif / dalaman
            foreach ($this->dontLog() ?? [] as $field) {
                unset($newValues[$field]);
            }
        } elseif ($actionType === 'DELETE') {
            $oldValues = $this->getOriginal();
            foreach ($this->dontLog() ?? [] as $field) {
                unset($oldValues[$field]);
            }
        }

        if (empty($oldValues) && empty($newValues) && $actionType === 'UPDATE') {
            return;
        }

        AuditTrail::create([
            'USER_ID' => $userId,
            'USER_NAME' => $userName,
            'ACTION_TYPE' => $actionType,
            'PAGE_NAME' => request()->path(),
            'DESCRIPTION' => "{$actionType} record in " . $this->getTable(),
            'OLD_VALUES' => $oldValues,
            'NEW_VALUES' => $newValues,
            'SIGNATURE_PURPOSE' => request()->input('esign_purpose'),
            'ESIGN_DATE' => request()->has('esign_purpose') ? Carbon::now() : null,
            'IP_ADDRESS' => request()->ip(),
            'ADDDATE' => Carbon::now()->format('Y-m-d'),
            'ADDTIME' => Carbon::now()->format('H:i:s'),
        ]);
    }

    protected function dontLog()
    {
        return ['id', 'created_at', 'updated_at', 'deleted_at', 'Pass'];
    }
}
