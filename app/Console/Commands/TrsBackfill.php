<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Training\LegacyTrsAllocator;

/**
 * Arahan: trs:backfill
 *
 * Memberi TRS LAZY/on-demand kepada rekod latihan lama HR_0020 yang BELUM mempunyai TRS.
 * Ia TIDAK mengimbas 103k+ rekod sejarah. Ia hanya memproses rekod yang anda nyatakan
 * secara eksplisit (melalui --emp untuk seorang pekerja, atau --title + --date).
 *
 * Contoh penggunaan:
 *   php artisan trs:backfill --emp=12345 --dry-run
 *   php artisan trs:backfill --emp=12345
 *   php artisan trs:backfill --title="FORKLIFT SAFETY" --date=2025-03-14
 *
 * Dasar TnD:
 *   - Format TRS{YY}xxxxx (YY = tahun rekod, bukan tahun semasa).
 *   - Idempotent: rekod yang sudah mempunyai TRS tidak diubah.
 *   - GAMP 5: setiap penugasan diaudit (ASSIGN_LEGACY_TRS).
 */
class TrsBackfill extends Command
{
    protected $signature = 'trs:backfill
                            {--emp= : No pekerja sasaran (wajib jika tiada --title)}
                            {--title= : Tajuk latihan sasaran (guna bersama --date)}
                            {--date= : Tarikh latihan sasaran (Y-m-d, guna bersama --title)}
                            {--dry-run : Papar sahaja tanpa mengubah apa-apa}';

    protected $description = 'Assign TRS on-demand kepada rekod HR_0020 lama yang belum mempunyai TRS (bukan backfill pukal)';

    public function handle(LegacyTrsAllocator $allocator): int
    {
        $emp = trim((string) $this->option('emp'));
        $title = trim((string) $this->option('title'));
        $date = trim((string) $this->option('date'));
        $dryRun = (bool) $this->option('dry-run');

        if ($emp === '' && ($title === '' || $date === '')) {
            $this->error('Sila berikan --emp=NO_PEKERJA, ATAU --title=... --date=YYYY-MM-DD');
            return self::INVALID;
        }

        $this->info('[trs:backfill] Dijalankan ' . ($dryRun ? '(DRY RUN) ' : '') . '— lazy assignment');

        // Kumpul rekod sasaran yang belum mempunyai TRS.
        $targets = $this->collectTargets($emp, $title, $date);
        if ($targets->isEmpty()) {
            $this->warn('Tiada rekod HR_0020 sasaran yang belum mempunyai TRS ditemui.');
            return self::SUCCESS;
        }

        $this->info("Ditemui {$targets->count()} rekod sasaran tanpa TRS.");

        $assigned = 0;
        $rows = [];

        foreach ($targets as $t) {
            $empNo = trim($t->EmpNo ?? '');
            $ttl = trim($t->Title ?? '');
            $tdate = substr((string) ($t->TDate ?? ''), 0, 10);
            $venue = trim((string) ($t->Venue ?? ''));
            $trainer = trim((string) ($t->Trainer ?? ''));

            if ($empNo === '' || $ttl === '' || $tdate === '') {
                continue;
            }

            if ($dryRun) {
                // Dalam dry-run, jana cadangan TRS tanpa menulis.
                $preview = $this->previewTrs($allocator, $tdate);
                $rows[] = [$empNo, mb_substr($ttl, 0, 40), $tdate, '-> ' . ($preview ?: '?') . ' (dry)'];
                continue;
            }

            $trs = $allocator->ensureTrs($empNo, $ttl, $tdate, $venue ?: null, $trainer ?: null);
            if ($trs) {
                $assigned++;
                $rows[] = [$empNo, mb_substr($ttl, 0, 40), $tdate, $trs];
            } else {
                $rows[] = [$empNo, mb_substr($ttl, 0, 40), $tdate, 'GAGAL'];
            }
        }

        $this->table(['EmpNo', 'Title', 'TDate', 'Assigned TRS'], $rows);

        if ($dryRun) {
            $this->info('[trs:backfill] DRY RUN selesai. Tiada perubahan dibuat.');
        } else {
            $this->info("[trs:backfill] Selesai. {$assigned} rekod diberi TRS.");
        }

        return self::SUCCESS;
    }

    /**
     * Kumpul rekod HR_0020 tanpa TRS mengikut kriteria.
     */
    protected function collectTargets(string $emp, string $title, string $date)
    {
        $rows = collect();

        // MySQL (cermin) dahulu — lebih pantas.
        try {
            $q = \Illuminate\Support\Facades\DB::table('HR_0020')
                ->whereNotNull('Title')->whereRaw("TRIM(Title) <> ''")
                ->where(function ($w) {
                    $w->whereNull('TopicNo')
                      ->orWhereRaw("TRIM(TopicNo) IN ('','-')")
                      ->orWhere(function ($x) {
                          $x->where('TopicNo', 'not like', 'TRS%')
                            ->where('TopicNo', 'not like', 'DIR%');
                      });
                });

            if ($emp !== '') {
                $q->whereRaw('TRIM(EmpNo) = ?', [$emp]);
            }
            if ($title !== '') {
                $q->whereRaw('TRIM(Title) = ?', [$title]);
            }
            if ($date !== '') {
                $q->where('TDate', \Carbon\Carbon::parse($date)->format('Y-m-d'));
            }

            $rows = $q->orderByDesc('TDate')->limit(500)->get(['EmpNo', 'Title', 'TDate', 'Venue', 'Trainer']);
        } catch (\Throwable $e) {
            $this->warn('MySQL query gagal: ' . $e->getMessage());
        }

        // Jika MySQL tiada hasil, cuba SQLSRV.
        if ($rows->isEmpty()) {
            try {
                $q = \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('HR_0020')
                    ->whereNotNull('Title')->whereRaw("RTRIM(Title) <> ''")
                    ->where(function ($w) {
                        $w->whereNull('TopicNo')
                          ->orWhereRaw("RTRIM(TopicNo) IN ('','-')")
                          ->orWhere(function ($x) {
                              $x->where('TopicNo', 'not like', 'TRS%')
                                ->where('TopicNo', 'not like', 'DIR%');
                          });
                    });

                if ($emp !== '') {
                    $q->whereRaw('RTRIM(LTRIM(EmpNo)) = ?', [$emp]);
                }
                if ($title !== '') {
                    $q->whereRaw('RTRIM(Title) = ?', [$title]);
                }
                if ($date !== '') {
                    $q->whereRaw('CONVERT(varchar(10), TDate, 120) = ?', [\Carbon\Carbon::parse($date)->format('Y-m-d')]);
                }

                $rows = $q->orderByDesc('TDate')->limit(500)->get(['EmpNo', 'Title', 'TDate', 'Venue', 'Trainer']);
            } catch (\Throwable $e) {
                $this->warn('SQLSRV query gagal: ' . $e->getMessage());
            }
        }

        return $rows;
    }

    /**
     * Jana cadangan TRS tanpa menulis (untuk dry-run).
     */
    protected function previewTrs(LegacyTrsAllocator $allocator, string $tdate): ?string
    {
        try {
            $year = \Carbon\Carbon::parse($tdate)->format('y');
            $prefix = 'TRS' . $year;

            $max = 0;
            foreach (['HR_0026', 'HR_0020'] as $table) {
                foreach ([null, 'sqlsrv'] as $conn) {
                    try {
                        $q = $conn ? \Illuminate\Support\Facades\DB::connection($conn) : \Illuminate\Support\Facades\DB::connection();
                        $col = $table === 'HR_0026' ? 'TRS' : 'TopicNo';
                        $val = $q->table($table)->where($col, 'like', $prefix . '%')->orderByDesc($col)->value($col);
                        $val = strtoupper(trim((string) $val));
                        if (str_starts_with($val, $prefix)) {
                            $tail = substr($val, strlen($prefix));
                            if (ctype_digit($tail)) {
                                $max = max($max, (int) $tail);
                            }
                        }
                    } catch (\Throwable $e) {}
                }
            }

            return $prefix . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
