<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_non_application_kkn_and_mbkm_programs(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)->post(route('apanel.projects.store'), [
            'title' => 'Bank Sampah Digital RW 04',
            'slug' => 'bank-sampah-rw-04',
            'year' => 2026,
            'program_type' => Project::PROGRAM_TYPE_KKN,
            'category' => 'Lingkungan & Pemberdayaan',
            'partner_name' => 'Kelurahan Sukamaju',
            'summary' => 'Program pengelolaan sampah terpilah berbasis komunitas.',
            'features' => [
                ['icon' => 'check', 'title' => 'Pelatihan Pilah Sampah', 'description' => 'Diikuti 45 warga.'],
            ],
            'is_published' => '1',
        ])->assertRedirect(route('apanel.dashboard'));

        $this->actingAs($admin)->post(route('apanel.projects.store'), [
            'title' => 'Pendampingan Legalitas UMKM',
            'slug' => 'pendampingan-legalitas-umkm',
            'year' => 2025,
            'program_type' => Project::PROGRAM_TYPE_MBKM,
            'category' => 'Ekonomi Kreatif',
            'partner_name' => 'Kecamatan Cibeunying',
            'summary' => 'Pendampingan pengurusan NIB dan sertifikasi halal pelaku UMKM.',
            'is_published' => '1',
        ])->assertRedirect(route('apanel.dashboard'));

        $this->assertDatabaseHas('projects', [
            'slug' => 'bank-sampah-rw-04',
            'program_type' => 'kkn-tematik',
            'live_url' => null,
        ]);

        $this->assertDatabaseHas('projects', [
            'slug' => 'pendampingan-legalitas-umkm',
            'program_type' => 'mbkm',
            'live_url' => null,
        ]);
    }

    public function test_admin_rejects_invalid_program_type(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)->post(route('apanel.projects.store'), [
            'title' => 'Program Tidak Valid',
            'slug' => 'program-tidak-valid',
            'year' => 2026,
            'program_type' => 'capstone',
            'category' => 'Umum',
            'partner_name' => 'Desa Uji',
            'summary' => 'Ringkasan program.',
        ])->assertSessionHasErrors('program_type');
    }

    public function test_program_catalog_filters_by_type_year_and_search(): void
    {
        Project::create([
            'title' => 'Edukasi Sanitasi Desa',
            'slug' => 'edukasi-sanitasi-desa',
            'year' => 2026,
            'program_type' => Project::PROGRAM_TYPE_KKN,
            'category' => 'Kesehatan Masyarakat',
            'partner_name' => 'Desa Cibenda',
            'summary' => 'Program KKN sanitasi bersih.',
            'is_published' => true,
        ]);

        Project::create([
            'title' => 'Klinik Bisnis UMKM',
            'slug' => 'klinik-bisnis-umkm',
            'year' => 2025,
            'program_type' => Project::PROGRAM_TYPE_MBKM,
            'category' => 'Pemberdayaan Ekonomi',
            'partner_name' => 'Kelurahan Cikutra',
            'summary' => 'Program MBKM pendampingan UMKM.',
            'is_published' => true,
        ]);

        $this->get(route('projects.index', ['program' => 'kkn-tematik']))
            ->assertStatus(200)
            ->assertSee('Edukasi Sanitasi Desa')
            ->assertDontSee('Klinik Bisnis UMKM');

        $this->get(route('projects.index', ['program' => 'mbkm', 'year' => '2025']))
            ->assertStatus(200)
            ->assertSee('Klinik Bisnis UMKM')
            ->assertDontSee('Edukasi Sanitasi Desa');

        $this->get(route('projects.index', ['q' => 'Cibenda']))
            ->assertStatus(200)
            ->assertSee('Edukasi Sanitasi Desa')
            ->assertDontSee('Klinik Bisnis UMKM');
    }

    public function test_landing_has_view_all_link_and_detail_shows_output_heading(): void
    {
        $project = Project::create([
            'title' => 'Program Pemberdayaan Warga',
            'slug' => 'program-pemberdayaan-warga',
            'year' => 2026,
            'program_type' => Project::PROGRAM_TYPE_KKN,
            'category' => 'Sosial',
            'partner_name' => 'Desa Mekarwangi',
            'summary' => 'Program pemberdayaan warga.',
            'features' => [
                ['icon' => 'check', 'title' => 'Modul Pelatihan Warga', 'description' => 'Panduan praktis.'],
            ],
            'is_published' => true,
        ]);

        $this->get(route('landing'))
            ->assertStatus(200)
            ->assertSee('Lihat Program KKN Tematik')
            ->assertSee('Lihat Program MBKM')
            ->assertSee('KKN Tematik')
            ->assertSee('MBKM');

        $this->get(route('projects.show', $project->slug))
            ->assertStatus(200)
            ->assertSee('Output &amp; Poin Utama', false)
            ->assertDontSee('Tech Stack')
            ->assertDontSee('Kunjungi Web');
    }

    public function test_admin_can_store_multiple_supervisors_and_display_them(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin)->post(route('apanel.projects.store'), [
            'title' => 'Program Dua Pembimbing',
            'slug' => 'program-dua-pembimbing',
            'year' => 2026,
            'program_type' => Project::PROGRAM_TYPE_KKN,
            'category' => 'Pemberdayaan Desa',
            'partner_name' => 'Desa Sukajaya',
            'summary' => 'Program dengan dua dosen pembimbing.',
            'supervisors' => [
                [
                    'name' => 'Dr. Hendra Wijaya, M.Kom.',
                    'title' => 'Dosen Pembimbing Utama',
                    'photo' => UploadedFile::fake()->image('dosen1.jpg', 200, 200),
                ],
                [
                    'name' => 'Siti Aminah, M.T.',
                    'title' => 'Dosen Pendamping Lapangan',
                ],
            ],
            'is_published' => '1',
        ])->assertRedirect(route('apanel.dashboard'));

        $project = Project::where('slug', 'program-dua-pembimbing')->firstOrFail();
        $this->assertSame('Dr. Hendra Wijaya, M.Kom.', $project->supervisor_name);
        $this->assertCount(2, $project->all_supervisors);

        $this->get(route('projects.show', $project->slug))
            ->assertStatus(200)
            ->assertSee('Dr. Hendra Wijaya, M.Kom.')
            ->assertSee('Siti Aminah, M.T.');

        $this->get(route('projects.index'))
            ->assertStatus(200)
            ->assertSee('Dr. Hendra Wijaya, M.Kom., Siti Aminah, M.T.');
    }
}
