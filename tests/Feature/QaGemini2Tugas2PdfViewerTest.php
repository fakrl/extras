<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\StaffPayroll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TUGAS 2 (laporan_qa_sicasti.md): ADM-02/KOR-02/CLI-01 - pratinjau PDF harus viewer
 * in-app (bukan buka PDF mentah), biar tidak menjebak pengguna di PWA standalone.
 * CLI-03/CLI-04 numpang di sini karena satu file (client/reviews/show.blade.php).
 */
class QaGemini2Tugas2PdfViewerTest extends TestCase
{
    use RefreshDatabase;

    private function proyek(User $admin): CastingProject
    {
        return CastingProject::create([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Proyek QA Tugas 2',
            'deadline' => now()->addDays(10),
            'kuota' => 5,
        ]);
    }

    public function test_adm02_kor02_payroll_slip_viewer_merender_iframe_dan_tetap_cek_otorisasi(): void
    {
        Storage::fake('local');
        $korlap = User::factory()->create(['role' => 'korlap', 'status' => 'aktif']);
        $lain = User::factory()->create(['role' => 'korlap', 'status' => 'aktif']);
        $admin = User::factory()->create(['role' => 'admin']);
        $a = $this->proyek($admin)->adminAssignments()->create(['user_id' => $korlap->id, 'assigned_by' => $korlap->id, 'status_log' => 'selesai', 'completed_at' => now()]);
        $payroll = StaffPayroll::create(['admin_project_assignment_id' => $a->id, 'nominal_pokok' => 300000]);
        Storage::disk('local')->put("payrolls/pdf/{$payroll->id}.pdf", '%PDF-1.4 slip');
        $payroll->tandaiSlipDibuat("payrolls/pdf/{$payroll->id}.pdf");

        $this->actingAs($korlap)->get(route('admin.payrolls.slip.viewer', $payroll))
            ->assertOk()
            ->assertSee('<iframe', false)
            ->assertSee(route('admin.payrolls.slip', [$payroll, 'preview' => 1]), false)
            ->assertSee(route('admin.payrolls.slip', $payroll), false)
            ->assertSee('Kembali');

        $this->actingAs($lain)->get(route('admin.payrolls.slip.viewer', $payroll))->assertForbidden();
    }

    public function test_cli01_pdf_viewer_merender_iframe_dan_tetap_cek_milik_client(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $klien = User::factory()->create(['role' => 'client']);
        $lain = User::factory()->create(['role' => 'client']);
        $project = $this->proyek($admin);
        $project->update(['client_id' => $klien->id]);

        $this->actingAs($klien)->get(route('client.riwayat.export.pdf.viewer', $project))
            ->assertOk()
            ->assertSee('<iframe', false)
            ->assertSee(route('client.riwayat.export.pdf', [$project, 'preview' => 1]), false)
            ->assertSee(route('client.riwayat.export.pdf', $project), false);

        $this->actingAs($lain)->get(route('client.riwayat.export.pdf.viewer', $project))->assertForbidden();

        // Link "Pratinjau PDF" di halaman review kandidat kini mengarah ke viewer, bukan PDF mentah.
        $this->actingAs($klien)->get(route('client.reviews.show', $project))
            ->assertSee(route('client.riwayat.export.pdf.viewer', $project), false);
    }

    public function test_cli03_progress_bar_terpilih_tidak_ikut_berubah_karena_tab_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $klien = User::factory()->create(['role' => 'client']);
        $project = $this->proyek($admin);
        $project->update(['client_id' => $klien->id, 'kuota' => 15]);

        foreach (['lolos', 'diajukan_ke_client', 'diajukan_ke_client'] as $i => $status) {
            $extrasUser = User::factory()->create(['role' => 'extras', 'username' => 'alias_cli03_'.$i]);
            $extras = ExtrasProfile::create(['user_id' => $extrasUser->id, 'nama_asli' => 'Nama Asli', 'usia' => 25, 'gender' => 'Pria', 'rate_card' => 200000]);
            ProjectApplication::create([
                'casting_project_id' => $project->id,
                'extras_id' => $extras->id,
                'status_partisipasi' => $status,
            ]);
        }

        // Tanpa filter: 1 kandidat lolos dari 3.
        $this->actingAs($klien)->get(route('client.reviews.show', $project))
            ->assertSee('1 <span', false)
            ->assertDontSee('0 <span', false);

        // Tab "Menunggu" cuma menampilkan yang diajukan_ke_client, TAPI progress bar
        // harus tetap bilang 1 kandidat terpilih (bukan 0) karena itu total proyek.
        $this->actingAs($klien)->get(route('client.reviews.show', [$project, 'status' => 'menunggu']))
            ->assertSee('1 <span', false)
            ->assertDontSee('0 <span', false);
    }

    public function test_cli04_input_pencarian_mencegah_enter_submit_form_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $klien = User::factory()->create(['role' => 'client']);
        $project = $this->proyek($admin);
        $project->update(['client_id' => $klien->id]);

        $this->actingAs($klien)->get(route('client.reviews.show', $project))
            ->assertSee('id="filter-candidate-search"', false)
            ->assertSee('event.key === \'Enter\'', false);
    }
}
