<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditTrail extends Model
{
    /**
     * Nama sambungan bagi model ini.
     *
     * @var string|null
     */
    protected $connection = 'mysql';

    /**
     * Jadual yang dikaitkan dengan model ini.
     *
     * @var string
     */
    protected $table = 'TE_AUDIT_TRAIL';

    /**
     * Kunci primer bagi model ini.
     *
     * @var string
     */
    protected $primaryKey = 'ID'; // Mengandaikan terdapat medan ID, jika tiada ia akan diselaraskan.

    /**
     * Menunjukkan sama ada model harus mempunyai cap masa automatik.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Atribut yang boleh diberikan nilai secara pukal (mass assignable).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'USER_ID',
        'USER_NAME',
        'ACTION_TYPE',
        'PAGE_NAME',
        'DESCRIPTION',
        'OLD_VALUES',
        'NEW_VALUES',
        'SIGNATURE_PURPOSE',
        'ESIGN_DATE',
        'IP_ADDRESS',
        'ADDDATE',
        'ADDTIME',
    ];

    /**
     * Atribut yang patut ditukar jenisnya (cast).
     *
     * @var array<string, string>
     */
    protected $casts = [
        'OLD_VALUES' => 'array',
        'NEW_VALUES' => 'array',
        'ESIGN_DATE' => 'datetime',
    ];

    /**
     * Halang sebarang kemaskini pada log audit sedia ada (Keperluan GAMP 5).
     */
    public function save(array $options = [])
    {
        if ($this->exists) {
            throw new \Exception("Audit Trail records are immutable and cannot be updated.");
        }
        return parent::save($options);
    }

    /**
     * Halang pemadaman log audit (Keperluan GAMP 5).
     */
    public function delete()
    {
        throw new \Exception("Audit Trail records cannot be deleted.");
    }
}

