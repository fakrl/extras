<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA Gemini round 2 (SA-02/ADM-01/F2-02): root cause-nya CSS `sembunyi-selesai`
 * yang nempel permanen di wrapper tab "Semua" sejak banner arsip (tombol toggle
 * & link "Buka tab Selesai") kehapus di refactor M3, jadi badge/paginasi benar
 * tapi baris "selesai" disembunyikan display:none tanpa cara menampilkannya lagi.
 */
class QaGemini2ProyekSelesaiTertahanTest extends TestCase
{
    use RefreshDatabase;

    private function buatProyek(User $admin, User $klien, string $nama, bool $selesai, ?string $peserta = null): CastingProject
    {
        $p = CastingProject::factory()->create([
            'admin_id' => $admin->id,
            'client_id' => $klien->id,
            'nama_produksi' => $nama,
            'status' => $selesai ? 'ditutup' : 'dibuka',
        ]);
        $p->shootingDates()->create(['tanggal' => $selesai ? now()->subDays(5) : now()->addDays(5)]);

        if ($peserta) {
            $profil = ExtrasProfile::factory()->create();
            ProjectApplication::create(['casting_project_id' => $p->id, 'extras_id' => $profil->id, 'status_partisipasi' => $peserta]);
        }

        return $p;
    }

    public function test_tab_semua_tidak_menyembunyikan_proyek_selesai_lewat_css(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $klien = User::factory()->create(['role' => 'client']);

        $this->buatProyek($admin, $klien, 'Proyek Aktif', false);
        $this->buatProyek($admin, $klien, 'Proyek Rampung', true);

        $r = $this->actingAs($sa)->get(route('admin.projects.index'));

        $r->assertOk()->assertSee('Proyek Aktif')->assertSee('Proyek Rampung');
        $r->assertDontSee('sembunyi-selesai', false);

        $projects = $r->viewData('projects');
        $this->assertSame(2, $projects->total());
        $this->assertSame(2, $projects->count());
    }

    public function test_jumlah_badge_tab_semua_sama_dengan_jumlah_baris_yang_benar_benar_terlihat(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $klien = User::factory()->create(['role' => 'client']);

        for ($i = 0; $i < 5; $i++) {
            $this->buatProyek($admin, $klien, "Aktif $i", false);
        }
        for ($i = 0; $i < 10; $i++) {
            $this->buatProyek($admin, $klien, "Rampung $i", true);
        }

        $r = $this->actingAs($sa)->get(route('admin.projects.index'));
        $r->assertOk();

        $projects = $r->viewData('projects');
        $jumlahTahap = $r->viewData('jumlahTahap');

        $this->assertSame(15, $jumlahTahap['']);
        $this->assertSame(15, $projects->total());
        $this->assertSame(12, $projects->count());

        foreach ($projects as $p) {
            $r->assertSee($p->nama_produksi);
        }

        $r2 = $this->actingAs($sa)->get(route('admin.projects.index', ['page' => 2]));
        $r2->assertOk();
        $projects2 = $r2->viewData('projects');
        $this->assertSame(3, $projects2->count());
        foreach ($projects2 as $p) {
            $r2->assertSee($p->nama_produksi);
        }
    }

    public function test_tab_selesai_tetap_tampil_normal(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $klien = User::factory()->create(['role' => 'client']);

        $this->buatProyek($admin, $klien, 'Proyek Aktif', false);
        $this->buatProyek($admin, $klien, 'Proyek Rampung', true);

        $r = $this->actingAs($sa)->get(route('admin.projects.index', ['tahap' => 'selesai']));

        $r->assertOk()->assertSee('Proyek Rampung')->assertDontSee('Proyek Aktif');
        $this->assertSame(1, $r->viewData('projects')->total());
    }

    public function test_filter_peserta_dengan_tab_selesai_konsisten_dengan_badge(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);
        $klien = User::factory()->create(['role' => 'client']);

        $this->buatProyek($admin, $klien, 'Diajukan Rampung', true, 'diajukan');
        $this->buatProyek($admin, $klien, 'Deal Rampung', true, 'deal');
        $this->buatProyek($admin, $klien, 'Diajukan Aktif', false, 'diajukan');

        $rDiajukan = $this->actingAs($sa)->get(route('admin.projects.index', ['peserta' => 'diajukan', 'tahap' => 'selesai']));
        $rDiajukan->assertOk()->assertSee('Diajukan Rampung')->assertDontSee('Deal Rampung')->assertDontSee('Diajukan Aktif');
        $this->assertSame(1, $rDiajukan->viewData('jumlahTahap')['selesai']);
        $this->assertSame(1, $rDiajukan->viewData('projects')->total());

        $rDeal = $this->actingAs($sa)->get(route('admin.projects.index', ['peserta' => 'deal', 'tahap' => 'selesai']));
        $rDeal->assertOk()->assertSee('Deal Rampung')->assertDontSee('Diajukan Rampung');
        $this->assertSame(1, $rDeal->viewData('jumlahTahap')['selesai']);
        $this->assertSame(1, $rDeal->viewData('projects')->total());
    }
}
