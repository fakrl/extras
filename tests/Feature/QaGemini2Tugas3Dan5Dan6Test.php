<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\EventShootingDate;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * laporan_qa_sicasti.md TUGAS 3 (sebagian, yang testable lewat backend), TUGAS 5, TUGAS 6.
 */
class QaGemini2Tugas3Dan5Dan6Test extends TestCase
{
    use RefreshDatabase;

    private function proyek(User $admin, array $attrs = []): CastingProject
    {
        return CastingProject::create(array_merge([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Proyek QA Tugas 3',
            'deadline' => now()->addDays(10),
            'kuota' => 5,
        ], $attrs));
    }

    /** SA-06: badge status "Menunggu ACC" di modal ringkasan, bukan raw "Menunggu_acc". */
    public function test_sa06_modal_ringkasan_tampilkan_label_manusiawi_bukan_snake_case(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->proyek($admin, ['client_request_status' => 'menunggu_acc', 'nama_produksi' => 'Proyek Menunggu ACC Test']);

        $html = $this->actingAs($admin)->get(route('admin.projects.index'))->assertOk()->getContent();

        $this->assertStringContainsString('Menunggu ACC', $html);
        $this->assertStringNotContainsString('Menunggu_acc', $html);
    }

    /** SA-07: banner mode lihat-saja pakai kalimat kondisional saat PIC kosong. */
    public function test_sa07_banner_pic_kosong_pakai_kalimat_benar(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->proyek($admin, ['admin_id' => null, 'client_request_status' => 'disetujui']);

        $html = $this->actingAs($superAdmin)->get(route('admin.projects.show', $project))->assertOk()->getContent();

        $this->assertStringContainsString('Proyek ini belum memiliki PIC.', $html);
        $this->assertStringNotContainsString('ditugaskan kepada belum ada PIC', $html);
    }

    /** ADM-04: pesan validasi pakai nama atribut ramah pengguna, bukan key mentah Laravel. */
    public function test_adm04_pesan_validasi_ramah_pengguna(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.projects.store'), [])
            ->assertSessionHasErrors();

        $errors = session('errors')->getBag('default')->all();
        $gabungan = implode(' ', $errors);

        $this->assertStringNotContainsString('client id wajib diisi', $gabungan);
        $this->assertStringContainsString('Client wajib diisi', $gabungan);
        $this->assertStringNotContainsString('kelas.0.nama_kelas wajib diisi', $gabungan);
    }

    /** SA-01: tombol "+ Buat Proyek" disembunyikan & GET create redirect untuk super_admin di luar mode Monitoring. */
    public function test_sa01_super_admin_di_luar_mode_monitoring_tidak_lihat_tombol_dan_create_direct(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->proyek($admin, ['client_request_status' => 'disetujui']);

        $this->actingAs($superAdmin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertDontSee('+ Buat Proyek');

        $this->actingAs($superAdmin)->get(route('admin.projects.create'))
            ->assertRedirect(route('admin.projects.index'))
            ->assertSessionHas('status');

        // Masuk mode Monitoring Admin: tombol & form create kembali tersedia.
        $this->actingAs($superAdmin)->withSession(['sa_mode' => 'admin'])
            ->get(route('admin.projects.index'))->assertOk()->assertSee('+ Buat Proyek');
        $this->actingAs($superAdmin)->withSession(['sa_mode' => 'admin'])
            ->get(route('admin.projects.create'))->assertOk();
    }

    /** CLI-02: label tombol tidak lagi menjanjikan prefill template yang belum ada. */
    public function test_cli02_label_tombol_tidak_overpromise_template(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $html = $this->actingAs($client)->get(route('client.dashboard'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Gunakan Sebagai Template', $html);
    }

    /** SA-05: sidebar semua role pakai "SiCasti", bukan "JBTB Casting". */
    public function test_sa05_sidebar_pakai_sicasti_bukan_jbtb_casting(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('<span>SiCasti</span>', $html);
        $this->assertStringNotContainsString('<span>JBTB Casting</span>', $html);
    }

    /** KOR-04: dropdown proyek tetap sertakan proyek lampau yang masih ada item menunggu validasi. */
    public function test_kor04_dropdown_proyek_sertakan_proyek_lampau_dengan_validasi_pending(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $korlap = User::factory()->create(['role' => 'korlap']);
        $project = $this->proyek($admin, ['nama_produksi' => 'Proyek Lampau Pending', 'client_request_status' => 'disetujui']);
        $project->adminAssignments()->create(['user_id' => $korlap->id, 'assigned_by' => $admin->id]);
        $sd = EventShootingDate::create(['casting_project_id' => $project->id, 'tanggal' => now()->subDays(10)]);

        $extrasUser = User::factory()->create(['role' => 'extras', 'username' => 'kor04_test']);
        $extras = ExtrasProfile::create(['user_id' => $extrasUser->id, 'nama_asli' => 'Nama Asli', 'usia' => 25, 'gender' => 'Pria', 'rate_card' => 200000]);
        $app = ProjectApplication::create([
            'casting_project_id' => $project->id,
            'extras_id' => $extras->id,
            'status_partisipasi' => 'lolos',
        ]);
        $app->attendances()->create(['event_shooting_date_id' => $sd->id, 'status' => 'hadir', 'status_validasi' => 'menunggu', 'dicatat_oleh' => $korlap->id]);

        $html = $this->actingAs($korlap)->get(route('admin.attendance.index'))->assertOk()->getContent();

        $this->assertStringContainsString('Proyek Lampau Pending', $html);
    }

    /** KOR-03: search 0 hasil di halaman absensi tampilkan empty state, bukan kosong melompong. */
    public function test_kor03_empty_state_tersedia_di_markup_absensi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $korlap = User::factory()->create(['role' => 'korlap']);
        $project = $this->proyek($admin, ['nama_produksi' => 'Proyek KOR-03', 'client_request_status' => 'disetujui']);
        $project->adminAssignments()->create(['user_id' => $korlap->id, 'assigned_by' => $admin->id]);
        EventShootingDate::create(['casting_project_id' => $project->id, 'tanggal' => now()]);

        $extrasUser = User::factory()->create(['role' => 'extras', 'username' => 'kor03_test']);
        $extras = ExtrasProfile::create(['user_id' => $extrasUser->id, 'nama_asli' => 'Nama Asli', 'usia' => 25, 'gender' => 'Pria', 'rate_card' => 200000]);
        ProjectApplication::create(['casting_project_id' => $project->id, 'extras_id' => $extras->id, 'status_partisipasi' => 'lolos']);

        $html = $this->actingAs($korlap)->get(route('admin.attendance.index', ['project' => $project->id]))->assertOk()->getContent();

        $this->assertStringContainsString('search-extras-kosong', $html);
        $this->assertStringContainsString('Tidak ada extras yang cocok dengan pencarian.', $html);
    }

    /** EXT-01/EXT-02: section "Sudah Selesai" terpisah dari grid lowongan aktif, kartunya tidak ikut ter-filter JS. */
    public function test_ext01_ext02_sudah_selesai_terpisah_dari_grid_aktif(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $extrasUser = User::factory()->create(['role' => 'extras']);
        $project = $this->proyek($admin, ['nama_produksi' => 'Proyek Selesai EXT', 'status' => 'ditutup', 'client_request_status' => 'disetujui']);
        $peranExtrasUser = User::factory()->create(['role' => 'extras', 'username' => 'ext_selesai_test']);
        $peranExtras = ExtrasProfile::create(['user_id' => $peranExtrasUser->id, 'nama_asli' => 'Nama Asli', 'usia' => 25, 'gender' => 'Pria', 'rate_card' => 200000]);
        ProjectApplication::create(['casting_project_id' => $project->id, 'extras_id' => $peranExtras->id, 'status_partisipasi' => 'lolos']);

        $html = $this->actingAs($extrasUser)->get(route('extras.projects.index'))->assertOk()->getContent();

        $posisiTutupGrid = strpos($html, 'id="casting-list"');
        $posisiTutupDiv = strpos($html, '</div>', $posisiTutupGrid);
        $posisiSudahSelesai = strpos($html, 'Sudah Selesai');

        $this->assertNotFalse($posisiSudahSelesai);
        $this->assertGreaterThan($posisiTutupDiv, $posisiSudahSelesai, '"Sudah Selesai" harus di luar (setelah) grid #casting-list ditutup.');
        $this->assertStringNotContainsString('class="card casting-card-item" style="margin-bottom: 14px; opacity: 0.7;"', $html);
    }
}
