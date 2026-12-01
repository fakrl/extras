<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesIndonesiaTest extends TestCase
{
    public function test_halaman_429_bahasa_indonesia(): void
    {
        Route::get('/__test-abort-429', fn () => abort(429));
        $this->get('/__test-abort-429')->assertStatus(429)->assertSee('Terlalu banyak percobaan', false);
    }

    public function test_halaman_401_bahasa_indonesia(): void
    {
        Route::get('/__test-abort-401', fn () => abort(401));
        $this->get('/__test-abort-401')->assertStatus(401)->assertSee('masuk (login) dulu', false);
    }

    public function test_halaman_405_bahasa_indonesia(): void
    {
        Route::get('/__test-abort-405', fn () => abort(405));
        $this->get('/__test-abort-405')->assertStatus(405)->assertSee('tidak didukung', false);
    }

    /**
     * Regresi: partial staging-banner (sudah dihapus, lihat de0323f) dulu jadi
     * sibling <div> langsung sebelum <main class="auth-card"> di dalam <body
     * style="display:flex">, tanpa flex-direction:column -> default row bikin
     * banner & kartu tampil bersebelahan ("dua kartu"). Hanya kelihatan saat
     * APP_ENV=staging (makanya lolos dari tes lokal/produksi sebelumnya).
     */
    public function test_halaman_error_cuma_satu_kartu_saat_staging(): void
    {
        // Ganti cuma binding container 'env' (yang dibaca app()->environment()),
        // BUKAN refreshApplication() - itu bikin instance app baru yang di-share
        // statis ke semua tes lain di proses yang sama & merusak transaksi
        // RefreshDatabase tes lain yang jalan setelahnya.
        $asli = $this->app['env'];
        $this->app['env'] = 'staging';

        try {
            Route::get('/__test-abort-404-staging', fn () => abort(404));
            $html = $this->get('/__test-abort-404-staging')->assertStatus(404)->getContent();

            $this->assertMatchesRegularExpression(
                '/<body>\s*<main class="auth-card">/',
                $html,
                '<main class="auth-card"> harus jadi child PERTAMA <body> - elemen lain di depannya (mis. banner) jadi flex-sibling bersebelahan (body display:flex, tanpa flex-direction:column).'
            );
        } finally {
            $this->app['env'] = $asli;
        }
    }
}
