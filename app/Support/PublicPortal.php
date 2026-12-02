<?php

namespace App\Support;

/**
 * PublicPortal
 *
 * Sumber tunggal (single source of truth) untuk menjana URL portal awam yang boleh
 * dicapai oleh peranti mudah alih staf dari luar rangkaian pejabat (internet).
 *
 * MASALAH LAMA:
 *   URL kuiz/QR dahulunya menggunakan `config('app.public_portal_url')` yang lalai kepada
 *   alamat pelayan LAN dalaman (contoh `http://<ip-lan>/<app>`). Alamat ini TIDAK boleh dicapai
 *   dari luar rangkaian, jadi pengguna yang mengimbas QR kuiz tidak dapat membuka portal.
 *
 * PENYELESAIAN:
 *   Keutamaan diberi kepada portal AINEdu dalam talian (`https://ainedu.ainmedicare.com.my`)
 *   yang menyediakan laluan `/quiz` dan `/observation`. Ini selari dengan pembetulan yang
 *   dibuat pada QR Pemerhatian OJT (HG15) yang menunjuk terus ke portal AINEdu.
 *   Jika portal dalam talian tidak dikonfigurasi/tidak tersedia, ia akan kembali (fallback)
 *   ke URL portal awam tempatan + laluan `/public/...`.
 */
class PublicPortal
{
    /**
     * Pangkalan URL portal dalam talian (AINEdu). Ditentukan daripada konfigurasi.
     */
    public static function onlineBase(): ?string
    {
        $online = config('services.ainedu.url');

        if (is_string($online) && trim($online) !== '') {
            return rtrim(trim($online), '/');
        }

        return null;
    }

    /**
     * Pangkalan URL portal awam tempatan (fallback). Boleh jadi alamat LAN.
     */
    public static function localBase(): string
    {
        $base = config('app.public_portal_url') ?: url('/');

        return rtrim($base, '/');
    }

    /**
     * Tentukan sama ada pangkalan yang diberikan merujuk kepada portal AINEdu dalam talian.
     */
    protected static function isOnlineHost(string $url): bool
    {
        return str_contains(strtolower($url), 'ainedu.ainmedicare.com.my');
    }

    /**
     * URL portal kuiz awam untuk sesuatu sesi (TRS).
     *
     * - Portal dalam talian (disyorkan): {onlineBase}/quiz?trs=TRSxxxx
     * - Fallback tempatan:              {localBase}/public/quiz?trs=TRSxxxx
     */
    public static function quizUrl(string $trs): string
    {
        $trs = trim($trs);

        $online = self::onlineBase();
        if ($online !== null && self::isOnlineHost($online)) {
            return $online . '/quiz?trs=' . urlencode($trs);
        }

        return self::localBase() . '/public/quiz?trs=' . urlencode($trs);
    }

    /**
     * URL portal pemerhatian OJT awam (padanan dengan fix HG15).
     * Sentiasa menunjuk ke portal AINEdu dalam talian apabila tersedia.
     */
    public static function observationBaseUrl(): ?string
    {
        $online = self::onlineBase();
        if ($online !== null && self::isOnlineHost($online)) {
            return $online . '/observation';
        }

        // Jika portal dalam talian tidak dikonfigurasi, tiada fallback bermakna untuk OJT
        // kerana borang pemerhatian hanya dihoskan di portal AINEdu.
        return $online !== null ? rtrim($online, '/') . '/observation' : null;
    }

    /**
     * Pangkalan URL portal kuiz (tanpa query). Berguna untuk pembinaan URL di sisi klien.
     */
    public static function quizBaseUrl(): string
    {
        $online = self::onlineBase();
        if ($online !== null && self::isOnlineHost($online)) {
            return $online . '/quiz';
        }

        return self::localBase() . '/public/quiz';
    }

    /**
     * Pangkalan URL untuk laluan generik portal awam (self-attendance, handout, dsb.).
     * Laluan generik ini hanya dihoskan oleh aplikasi Laravel; gunakan portal dalam talian
     * jika ia benar-benar menyediakan laluan yang sama, jika tidak kembali ke tempatan.
     */
    public static function genericBaseUrl(): string
    {
        $online = self::onlineBase();
        if ($online !== null && self::isOnlineHost($online)) {
            return $online;
        }

        return self::localBase();
    }
}
