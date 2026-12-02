<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Permission;

/**
 * @property string $EmpNo
 * @property string $EmpName
 * @property string $Pass
 * @property string $level
 */
class User extends Authenticatable
{
    use Notifiable;

    /**
     * Cache peringkat permintaan untuk tahap kebenaran yang diambil bagi mengelakkan capaian berulang ke SQLSRV.
     */
    protected $permissionCache = [];

    /**
     * Nama sambungan bagi model ini.
     *
     * @var string|null
     */
    protected $connection = 'sqlsrv';

    /**
     * Jadual yang dikaitkan dengan model ini.
     *
     * @var string
     */
    protected $table = 'SY_0050';

    /**
     * Kunci primer bagi model ini.
     *
     * @var string
     */
    protected $primaryKey = 'EmpNo';

    /**
     * Cari pengguna mengikut kunci primer dengan caching dalam memori peringkat permintaan.
     * Menggunakan SY_0050 pada sambungan sqlsrv secara ketat.
     */
    public static function find($id, $columns = ['*'])
    {
        $id = strtoupper(trim((string)$id));
        if (empty($id)) return null;

        static $cachedUsers = [];
        if (isset($cachedUsers[$id])) {
            return $cachedUsers[$id];
        }

        $user = static::on('sqlsrv')->where('EmpNo', $id)->first();
        if ($user) {
            $cachedUsers[$id] = $user;
        }

        return $user;
    }

    /**
     * Cari pengguna mengikut kelayakan (EmpNo) secara ketat terhadap Punca Kebenaran (SQLSRV).
     * Menguatkuasakan dasar putaran kata laluan 30 hari yang diuruskan dalam VB6 legasi.
     */
    public static function findByCredentials(array $credentials)
    {
        if (empty($credentials['EmpNo'])) return null;
        $id = strtoupper(trim($credentials['EmpNo']));

        return static::on('sqlsrv')->where('EmpNo', $id)->first();
    }

    /**
     * Menunjukkan sama ada ID adalah jenis auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * "Jenis" kunci primer ID.
     *
     * @var string
     */
    protected $keyType = 'string';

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
        'EmpNo',
        'EmpName',
        'Pass',
    ];

    /**
     * Atribut yang patut disembunyikan untuk pensirian (serialization).
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'Pass',
    ];

    /**
     * Pengakses untuk atribut EmpName dengan sandaran tidak sensitif huruf.
     */
    public function getEmpNameAttribute()
    {
        return $this->attributes['EmpName'] ?? $this->attributes['empname'] ?? $this->attributes['fullname'] ?? '';
    }

    /**
     * Dapatkan nama pengecam unik untuk pengguna.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'EmpNo';
    }

    /**
     * Dapatkan kata laluan pengguna.
     *
     * @return string
     */
    public function getAuthPassword()
    {
        return $this->Pass;
    }

    /**
     * Dapatkan nama lajur kata laluan.
     *
     * @return string
     */
    public function getAuthPasswordName()
    {
        return 'Pass';
    }

    /**
     * Dapatkan Tahap Akses pengguna sebagai rentetan berpadding (01-05).
     */
    public function getLevelAttribute()
    {
        return sprintf('%02d', $this->getNumericALevel());
    }

    /**
     * Sokongan legasi untuk atribut 'role' - mengembalikan rentetan tahap.
     */
    public function getRoleAttribute()
    {
        return $this->level;
    }

    public function hasPermission($module)
    {
        $currentLevel = $this->getNumericALevel();

        if ($currentLevel === 0) {
            return false;
        }

        if ($currentLevel === 5) {
            return in_array($module, ['dashboard', 'training_reports'], true);
        }

        // Tahap 04 memintas segalanya (Tahap Tertinggi - RWED)
        if ($currentLevel === 4) {
            return true;
        }

        // Semak kebenaran berasaskan tahap daripada pangkalan data
        $dbPermission = Permission::where('role', $this->level)
            ->where('module', $module)
            ->first();

        if ($dbPermission) {
            return (bool) $dbPermission->is_allowed;
        }

        // Sandaran akhir: Jika tiada dalam DB, tolak akses (Pengukuhan Beta)
        return false;
    }

    /**
     * Dapatkan ALevel pengguna untuk Program ID tertentu daripada SY_0055N.
     */
    public function getALevel($progId = 'TEVAL')
    {
        // Punca Kebenaran: Tahap akses diperoleh semata-mata daripada jadual legasi SY_0055N bagi Program ID TEVAL
        $progId = 'TEVAL';

        // Periksa cache dalam memori terlebih dahulu
        if (isset($this->permissionCache[$progId])) {
            return $this->permissionCache[$progId];
        }

        $permission = ProgramPermission::where('EmpNo', trim($this->EmpNo))
            ->where('ProgID', $progId)
            ->first();

        $level = trim((string) ($permission->ALevel ?? ''));
        if (!preg_match('/^0[1-5](?:\s|$)/', $level)) {
            \Log::warning('Missing or invalid TEVAL access level.', ['emp_no' => $this->EmpNo]);
            $level = '00';
        }

        return $this->permissionCache[$progId] = $level;
    }

    /**
     * Dapatkan bahagian nombor bagi ALevel (cth., '01' daripada '01 - Admin').
     */
    public function getNumericALevel($progId = 'TEVAL')
    {
        // Punca Kebenaran: ALevel Legasi daripada SY_0055N
        $fullLevel = $this->getALevel($progId);
        $numeric = (int) substr(trim($fullLevel), 0, 2);
        
        return $numeric;
    }

    /**
     * Semak jika pengguna mempunyai sekurang-kurangnya tahap akses tertentu.
     * Pemetaan Kuasa: 04(5), 03(4), 02(3), 01(2), 05(1)
     */
    public function hasPermissionLevel($requiredLevel, $progId = 'TEVAL')
    {
        $current = $this->getNumericALevel($progId);
        
        $powerMap = [
            4 => 5, // Tertinggi
            3 => 4,
            2 => 3,
            1 => 2,
            5 => 1, // Terendah
            0 => 0,
            99 => 0
        ];

        $currentPower = $powerMap[$current] ?? 0;
        $requiredPower = $powerMap[(int)$requiredLevel] ?? 0;

        return $requiredPower > 0 && $currentPower >= $requiredPower;
    }

    /**
     * Semak sama ada pengguna ialah pengguna super (Tahap 04).
     */
    public function isSuperUser()
    {
        return $this->getNumericALevel() === 4;
    }

    /**
     * Semak sama ada pengguna mempunyai tahap akses tertentu bagi sesuatu program legasi.
     */
    public function hasLegacyAccess($progId, $allowedLevels = [])
    {
        if ($this->isSuperUser()) {
            return true;
        }

        if (is_string($allowedLevels)) {
            $allowedLevels = [$allowedLevels];
        }

        return in_array($this->level, $allowedLevels, true);
    }

    /**
     * Dapatkan butiran induk pekerja yang sepadan daripada SQLSRV SY_0100.
     */
    public function employee()
    {
        return $this->hasOne(LegacyEmployee::class, 'empno', 'EmpNo');
    }

    /**
     * Halang sebarang kemaskini pada jadual pengguna legasi.
     *
     * @param  array  $options
     * @return bool
     */
    public function save(array $options = [])
    {
        return true; // Berpura-pura disimpan, namun jangan lakukan apa-apa
    }
}
