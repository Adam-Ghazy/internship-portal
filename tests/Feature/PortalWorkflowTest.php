<?php

namespace Tests\Feature;

use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentPeriod;
use App\Models\Recruitment\RecruitmentUser;
use App\Models\Recruitment\StaffAssignment;
use App\Models\Recruitment\Vacancy;
use Database\Seeders\PortalSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function fakePdf(string $name = 'dokumen.pdf'): UploadedFile
    {
        $pdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >> endobj\n"
            ."xref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n"
            ."trailer << /Root 1 0 R /Size 4 >>\nstartxref\n190\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $pdfBytes);
    }

    public function test_seeded_users_and_master_data_match_real_requirements(): void
    {
        $this->assertSame(2, StaffAssignment::where('role_code', 'admin')->whereNull('valid_to')->count());

        $units = OrgUnit::whereNull('archived_at')->get();
        $this->assertCount(3, $units);

        foreach ($units as $unit) {
            $this->assertSame(
                2,
                StaffAssignment::where('role_code', 'manager')->where('org_unit_id', $unit->id)->whereNull('valid_to')->count(),
                "Expected 2 managers for unit {$unit->code}"
            );
            $this->assertSame(
                2,
                StaffAssignment::where('role_code', 'sm')->where('org_unit_id', $unit->id)->whereNull('valid_to')->count(),
                "Expected 2 senior managers for unit {$unit->code}"
            );
        }

        $applicantCount = RecruitmentUser::whereDoesntHave('staffAssignments')->whereNull('disabled_at')->count();
        $this->assertSame(3, $applicantCount);
    }

    public function test_public_pages_render_real_db_data_without_demo_copy(): void
    {
        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('Pengembangan Aplikasi Web')
            ->assertSee('Perancangan Mekanik')
            ->assertSee('Analisis Keuangan')
            ->assertDontSee('Sintetis')
            ->assertDontSee('PORTAL-DEMO');

        $catalog = $this->get('/posisi?unit=ENG&status=open&q=Mekanik');
        $catalog->assertOk()
            ->assertSee('Perancangan Mekanik')
            ->assertDontSee('Analisis Keuangan');

        $flow = $this->get('/alur-seleksi');
        $flow->assertOk()
            ->assertSee('Teknologi Informasi')
            ->assertSee('Engineering')
            ->assertSee('Keuangan')
            ->assertSee('Transkrip Nilai');

        $detail = $this->get('/posisi/pengembangan-aplikasi-web');
        $detail->assertOk()
            ->assertSee('Pengembangan Aplikasi Web')
            ->assertSee('Lamar posisi ini');
    }

    public function test_auth_login_register_and_disabled_account_error(): void
    {
        // Login with username
        $this->post('/login', [
            'login' => 'pelamar1',
            'password' => PortalSeeder::DEFAULT_PASSWORD,
        ])->assertRedirect('/dashboard');

        $this->post('/logout')->assertRedirect('/login');

        // Login with email (mixed case)
        $this->post('/login', [
            'login' => 'ADMIN1@INKA.CO.ID',
            'password' => PortalSeeder::DEFAULT_PASSWORD,
        ])->assertRedirect('/staf');

        $this->post('/logout')->assertRedirect('/login');

        // Disabled user sees disabled error message (not wrong password)
        $pelamar3 = RecruitmentUser::where('username', 'pelamar3')->firstOrFail();
        $pelamar3->update(['disabled_at' => now()]);

        $this->followingRedirects()->post('/login', [
            'login' => 'pelamar3',
            'password' => PortalSeeder::DEFAULT_PASSWORD,
        ])->assertSee('Akun tidak aktif. Hubungi administrator.');

        // Register new applicant
        $this->post('/register', [
            'name' => 'Raka Pratama',
            'email' => 'Raka.Pratama@Example.Id',
            'password' => 'Rahasia2026!',
            'password_confirmation' => 'Rahasia2026!',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('recruitment.users', [
            'email' => 'raka.pratama@example.id',
            'name' => 'Raka Pratama',
        ]);
    }

    public function test_role_based_access_control(): void
    {
        $pelamar = RecruitmentUser::where('username', 'pelamar1')->firstOrFail();
        $managerIt = RecruitmentUser::where('username', 'manager.it1')->firstOrFail();
        $smIt = RecruitmentUser::where('username', 'sm.it1')->firstOrFail();
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();

        // Applicant cannot access staff pages
        $this->actingAs($pelamar, 'web')->get('/staf')->assertForbidden();
        $this->actingAs($pelamar, 'web')->get('/staf/lamaran')->assertForbidden();
        $this->actingAs($pelamar, 'web')->get('/staf/permintaan')->assertForbidden();
        $this->actingAs($pelamar, 'web')->get('/staf/pengguna')->assertForbidden();

        // Staff cannot apply & dashboard redirects to /staf
        $this->actingAs($admin, 'web')->get('/dashboard')->assertRedirect('/staf');
        $this->actingAs($admin, 'web')->get('/profil')->assertRedirect('/staf');
        $this->actingAs($admin, 'web')->get('/posisi/pengembangan-aplikasi-web/lamar')->assertForbidden();

        // Manager cannot access user management
        $this->actingAs($managerIt, 'web')->get('/staf/pengguna')->assertForbidden();
        $this->actingAs($managerIt, 'web')->get('/staf/permintaan/create')->assertOk();

        // SM cannot access requests or user management
        $this->actingAs($smIt, 'web')->get('/staf/permintaan')->assertForbidden();
        $this->actingAs($smIt, 'web')->get('/staf/pengguna')->assertForbidden();
    }

    public function test_full_end_to_end_recruitment_lifecycle_with_revision(): void
    {
        Storage::fake('local');

        $pelamar = RecruitmentUser::where('username', 'pelamar1')->firstOrFail();
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();
        $managerIt = RecruitmentUser::where('username', 'manager.it1')->firstOrFail();
        $managerEng = RecruitmentUser::where('username', 'manager.eng1')->firstOrFail();
        $smIt = RecruitmentUser::where('username', 'sm.it1')->firstOrFail();
        $vacancy = Vacancy::where('slug', 'pengembangan-aplikasi-web')->with('documentRequirements')->firstOrFail();
        $institutionId = DB::table('recruitment.institutions')->value('id');

        // 1. Applicant updates profile + education
        $this->actingAs($pelamar, 'web')
            ->put('/profil', [
                'name' => 'Ahmad Fauzi',
                'phone' => '081234567890',
                'educations' => [[
                    'institution_id' => (string) $institutionId,
                    'education_level' => 'S1',
                    'major' => 'Teknik Informatika',
                    'is_active' => '1',
                    'grade' => '3.85',
                    'grade_scale' => '4.00',
                ]],
            ])
            ->assertRedirect('/profil');

        // 2. Applicant opens draft form (profile pre-filled from DB)
        $this->actingAs($pelamar, 'web')
            ->get('/posisi/pengembangan-aplikasi-web/lamar')
            ->assertOk()
            ->assertSee('081234567890');

        $app = DB::table('recruitment.applications')->where('applicant_user_id', $pelamar->id)->first();
        $this->assertNotNull($app);
        $this->assertSame('draft', $app->stage);

        // Reject non-PDF upload
        $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();
        $firstDocTypeId = $vacancy->documentRequirements->first()->document_type_id;
        $this->actingAs($pelamar, 'web')
            ->post("/lamaran/{$app->id}/dokumen", [
                'lock_version' => $draft->lock_version,
                'document_type_id' => $firstDocTypeId,
                'file' => UploadedFile::fake()->create('fake.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        // Upload all required PDF documents
        foreach ($vacancy->documentRequirements as $req) {
            $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();
            $this->actingAs($pelamar, 'web')
                ->post("/lamaran/{$app->id}/dokumen", [
                    'lock_version' => $draft->lock_version,
                    'document_type_id' => $req->document_type_id,
                    'file' => $this->fakePdf("doc-{$req->document_type_id}.pdf"),
                ])
                ->assertSessionHasNoErrors();
        }

        // Submit application (v1)
        $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();
        $this->actingAs($pelamar, 'web')
            ->post("/lamaran/{$app->id}/submit", ['lock_version' => $draft->lock_version])
            ->assertRedirect('/lamaran');

        $app = DB::table('recruitment.applications')->find($app->id);
        $this->assertSame('submitted', $app->stage);
        $this->assertStringStartsWith('APP-', $app->public_reference);
        $this->assertDatabaseHas('recruitment.application_events', [
            'application_id' => $app->id,
            'event_type' => 'application.submitted',
        ]);

        // 3. Admin requests revision
        $this->actingAs($admin, 'web')
            ->post("/staf/lamaran/{$app->id}/revisi", [
                'revision_reason' => 'Mohon unggah ulang transkrip nilai semester terbaru yang lebih jelas.',
                'due_days' => 5,
            ])
            ->assertRedirect("/staf/lamaran/{$app->id}");

        $this->assertDatabaseHas('recruitment.applications', ['id' => $app->id, 'stage' => 'needs_revision']);
        $this->assertDatabaseHas('recruitment.application_revision_requests', ['application_id' => $app->id, 'status' => 'open']);

        // Applicant sees revision banner & resubmits (v2)
        $this->actingAs($pelamar, 'web')
            ->get('/posisi/pengembangan-aplikasi-web/lamar')
            ->assertOk()
            ->assertSee('Mohon unggah ulang transkrip nilai semester terbaru yang lebih jelas.');

        $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();
        $this->actingAs($pelamar, 'web')
            ->post("/lamaran/{$app->id}/submit", ['lock_version' => $draft->lock_version])
            ->assertRedirect('/lamaran');

        $this->assertDatabaseHas('recruitment.applications', ['id' => $app->id, 'stage' => 'submitted']);
        $this->assertDatabaseHas('recruitment.application_revision_requests', ['application_id' => $app->id, 'status' => 'fulfilled']);

        // 4. Admin forwards to IT Manager & IT SM
        $mgrAssignment = StaffAssignment::where('user_id', $managerIt->id)->where('role_code', 'manager')->firstOrFail();
        $smAssignment = StaffAssignment::where('user_id', $smIt->id)->where('role_code', 'sm')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post("/staf/lamaran/{$app->id}/assign", [
                'manager_assignment_id' => $mgrAssignment->id,
                'sm_assignment_id' => $smAssignment->id,
                'screening_note' => 'Berkas sudah lengkap dan sesuai kualifikasi unit IT.',
            ])
            ->assertRedirect("/staf/lamaran/{$app->id}");

        $this->assertDatabaseHas('recruitment.applications', ['id' => $app->id, 'stage' => 'manager_review']);

        // Admin can still find application in filter tab 'manager_review'
        $this->actingAs($admin, 'web')
            ->get('/staf/lamaran?stage=manager_review')
            ->assertOk()
            ->assertSee('Ahmad Fauzi');

        // Unrelated unit manager (ENG) cannot access IT application
        $this->actingAs($managerEng, 'web')
            ->get("/staf/lamaran/{$app->id}")
            ->assertNotFound();

        // 5. Manager IT downloads document, adds internal note, and recommends
        $docId = DB::table('recruitment.application_documents')
            ->where('submission_id', DB::table('recruitment.applications')->where('id', $app->id)->value('current_submission_id'))
            ->value('id');
        $this->actingAs($managerIt, 'web')
            ->get("/staf/lamaran/{$app->id}/dokumen/{$docId}")
            ->assertOk();

        $this->actingAs($managerIt, 'web')
            ->post("/staf/lamaran/{$app->id}/catatan", ['staff_note' => 'Portofolio proyek web cukup kuat.'])
            ->assertRedirect("/staf/lamaran/{$app->id}");

        $this->actingAs($managerIt, 'web')
            ->post("/staf/lamaran/{$app->id}/review", [
                'outcome' => 'recommended',
                'note_internal' => 'Sangat sesuai dengan kebutuhan pengembangan aplikasi web unit IT.',
            ])
            ->assertRedirect("/staf/lamaran/{$app->id}");

        $this->assertDatabaseHas('recruitment.applications', ['id' => $app->id, 'stage' => 'sm_review']);

        // Manager IT sees it in 'completed' history tab
        $this->actingAs($managerIt, 'web')
            ->get('/staf/lamaran?stage=completed')
            ->assertOk()
            ->assertSee('Ahmad Fauzi');

        // 6. SM IT approves candidate
        $this->actingAs($smIt, 'web')
            ->get("/staf/lamaran/{$app->id}")
            ->assertOk()
            ->assertSee('Direkomendasikan')
            ->assertSee('Sangat sesuai dengan kebutuhan pengembangan aplikasi web unit IT.');

        $this->actingAs($smIt, 'web')
            ->post("/staf/lamaran/{$app->id}/review", [
                'outcome' => 'accepted',
                'note_internal' => 'Disetujui masuk kuota batch berjalan.',
            ])
            ->assertRedirect("/staf/lamaran/{$app->id}");

        $this->assertDatabaseHas('recruitment.applications', ['id' => $app->id, 'stage' => 'decided']);

        // 7. Admin publishes final decision
        $this->actingAs($admin, 'web')
            ->get("/staf/lamaran/{$app->id}")
            ->assertOk()
            ->assertSee('Keputusan SM: Diterima');

        $this->actingAs($admin, 'web')
            ->post("/staf/lamaran/{$app->id}/putuskan", [
                'public_message' => 'Selamat Ahmad Fauzi, Anda diterima magang di PT INKA (Persero) pada posisi Pengembangan Aplikasi Web.',
            ])
            ->assertRedirect("/staf/lamaran/{$app->id}");

        // 8. Applicant sees accepted decision + public message, NOT internal notes
        $this->actingAs($pelamar, 'web')
            ->get("/lamaran/{$app->id}")
            ->assertOk()
            ->assertSee('Hasil seleksi: diterima')
            ->assertSee('Selamat Ahmad Fauzi, Anda diterima magang')
            ->assertDontSee('Portofolio proyek web cukup kuat.')
            ->assertDontSee('Disetujui masuk kuota batch berjalan.');
    }

    public function test_internship_request_and_staff_user_management_flows(): void
    {
        $managerEng = RecruitmentUser::where('username', 'manager.eng1')->firstOrFail();
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();
        $engUnit = OrgUnit::where('code', 'ENG')->firstOrFail();
        $period = RecruitmentPeriod::firstOrFail();

        // Manager creates new internship request
        $this->actingAs($managerEng, 'web')
            ->post('/staf/permintaan', [
                'org_unit_id' => $engUnit->id,
                'position_mode' => 'new',
                'new_position_title' => 'Analisis Struktur Bogie',
                'period_id' => $period->id,
                'requested_count' => 2,
                'criteria' => 'Mahasiswa aktif S1 Teknik Mesin semester 6 ke atas',
                'duties' => 'Membantu simulasi elemen hingga struktur rangka bogie kereta.',
            ])
            ->assertRedirect('/staf/permintaan');

        $reqId = DB::table('recruitment.internship_requests')
            ->where('org_unit_id', $engUnit->id)
            ->where('status', 'submitted')
            ->orderByDesc('id')
            ->value('id');
        $this->assertNotNull($reqId);

        // Admin processes then publishes as vacancy
        $this->actingAs($admin, 'web')
            ->post("/staf/permintaan/{$reqId}/proses")
            ->assertRedirect('/staf/permintaan');

        $this->actingAs($admin, 'web')
            ->post("/staf/permintaan/{$reqId}/terbitkan")
            ->assertRedirect('/staf/permintaan');

        // Published vacancy immediately appears on public catalog with requirements
        $this->get('/posisi')
            ->assertOk()
            ->assertSee('Analisis Struktur Bogie')
            ->assertSee('Mahasiswa aktif S1 Teknik Mesin');

        // Admin creates staff user with mixed-case email (must normalize cleanly, no PG 500)
        $this->actingAs($admin, 'web')
            ->post('/staf/pengguna', [
                'name' => 'Rizky Pratama',
                'username' => 'mgr.eng3',
                'email' => 'Rizky.Eng3@Inka.Co.Id',
                'password' => 'Inka@2026',
                'password_confirmation' => 'Inka@2026',
                'role_code' => 'manager',
                'org_unit_id' => $engUnit->id,
                'valid_from' => today()->format('Y-m-d'),
            ])
            ->assertRedirect('/staf/pengguna');

        $newStaff = RecruitmentUser::where('email', 'rizky.eng3@inka.co.id')->firstOrFail();

        // Admin filters staff users by unit & role
        $this->actingAs($admin, 'web')
            ->get("/staf/pengguna?role=manager&unit={$engUnit->id}&q=Rizky")
            ->assertOk()
            ->assertSee('Rizky Pratama');

        // Admin toggles new staff status
        $this->actingAs($admin, 'web')
            ->post("/staf/pengguna/{$newStaff->id}/status")
            ->assertRedirect();
        $this->assertNotNull($newStaff->fresh()->disabled_at);

        // Admin cannot edit an applicant via staff user route
        $pelamar = RecruitmentUser::where('username', 'pelamar1')->firstOrFail();
        $this->actingAs($admin, 'web')
            ->get("/staf/pengguna/{$pelamar->id}/edit")
            ->assertNotFound();
    }

    public function test_applicant_withdrawal_and_reassignment_after_review(): void
    {
        Storage::fake('local');

        $pelamar2 = RecruitmentUser::where('username', 'pelamar2')->firstOrFail();
        $vacancyFin = Vacancy::where('slug', 'analisis-keuangan')->with('documentRequirements')->firstOrFail();

        // 1. Draft withdrawal deletes draft and allows re-creating
        $this->actingAs($pelamar2, 'web')->get('/posisi/analisis-keuangan/lamar')->assertOk();
        $draftApp = DB::table('recruitment.applications')->where('applicant_user_id', $pelamar2->id)->first();
        $this->assertNotNull($draftApp);

        $this->actingAs($pelamar2, 'web')
            ->get("/lamaran/{$draftApp->id}/tarik")
            ->assertOk()
            ->assertSee('Draf');

        $this->actingAs($pelamar2, 'web')
            ->post("/lamaran/{$draftApp->id}/tarik")
            ->assertRedirect('/lamaran');

        $this->assertNull(DB::table('recruitment.applications')->find($draftApp->id));

        // 2. Re-apply, submit, then withdraw submitted application
        $this->actingAs($pelamar2, 'web')->get('/posisi/analisis-keuangan/lamar')->assertOk();
        $app = DB::table('recruitment.applications')->where('applicant_user_id', $pelamar2->id)->first();
        $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();

        $this->actingAs($pelamar2, 'web')
            ->post("/lamaran/{$app->id}/profil", [
                'lock_version' => $draft->lock_version,
                'phone' => '081398765432',
            ])
            ->assertSessionHasNoErrors();

        foreach ($vacancyFin->documentRequirements as $req) {
            $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();
            $this->actingAs($pelamar2, 'web')
                ->post("/lamaran/{$app->id}/dokumen", [
                    'lock_version' => $draft->lock_version,
                    'document_type_id' => $req->document_type_id,
                    'file' => $this->fakePdf("fin-{$req->document_type_id}.pdf"),
                ])
                ->assertSessionHasNoErrors();
        }

        $draft = DB::table('recruitment.application_drafts')->where('application_id', $app->id)->first();
        $this->actingAs($pelamar2, 'web')
            ->post("/lamaran/{$app->id}/submit", ['lock_version' => $draft->lock_version])
            ->assertRedirect('/lamaran');

        $this->actingAs($pelamar2, 'web')
            ->get("/lamaran/{$app->id}")
            ->assertOk()
            ->assertSee('Tarik lamaran');

        $this->actingAs($pelamar2, 'web')
            ->post("/lamaran/{$app->id}/tarik")
            ->assertRedirect('/lamaran');

        $this->assertDatabaseHas('recruitment.applications', ['id' => $app->id, 'stage' => 'withdrawn']);

        // Cannot re-apply to withdrawn vacancy
        $this->actingAs($pelamar2, 'web')
            ->get('/posisi/analisis-keuangan/lamar')
            ->assertRedirect('/lamaran')
            ->assertSessionHasErrors('application');
    }

    public function test_staff_vacancy_management_syncs_with_landing_page_and_request_actions(): void
    {
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();
        $managerIt = RecruitmentUser::where('username', 'manager.it1')->firstOrFail();
        $smIt = RecruitmentUser::where('username', 'sm.it1')->firstOrFail();
        $pelamar = RecruitmentUser::where('username', 'pelamar1')->firstOrFail();
        $vacancy = Vacancy::where('slug', 'analisis-keuangan')->firstOrFail();

        // RBAC: Pelamar ditolak; Manager & SM hanya lihat unit sendiri dan tidak bisa edit/tutup
        $this->actingAs($pelamar, 'web')->get('/staf/lowongan')->assertForbidden();

        $this->actingAs($managerIt, 'web')->get('/staf/lowongan')
            ->assertOk()
            ->assertSee('Pengembangan Aplikasi Web')
            ->assertDontSee('Analisis Keuangan');

        $this->actingAs($smIt, 'web')->get('/staf/lowongan')
            ->assertOk()
            ->assertSee('Pengembangan Aplikasi Web')
            ->assertDontSee('Analisis Keuangan');

        $this->actingAs($managerIt, 'web')->get("/staf/lowongan/{$vacancy->id}/edit")->assertForbidden();
        $this->actingAs($smIt, 'web')->post("/staf/lowongan/{$vacancy->id}/tutup")->assertForbidden();

        // Admin melihat semua lowongan di /staf/lowongan
        $this->actingAs($admin, 'web')->get('/staf/lowongan')
            ->assertOk()
            ->assertSee('Pengembangan Aplikasi Web')
            ->assertSee('Perancangan Mekanik')
            ->assertSee('Analisis Keuangan');

        // Permintaan magang: tombol Lihat lowongan, Kelola, Tutup ada di kolom Tindakan (bukan teks "Lihat lowongan →")
        $this->actingAs($admin, 'web')->get('/staf/permintaan')
            ->assertOk()
            ->assertSee('Lihat lowongan')
            ->assertSee('Kelola')
            ->assertDontSee('Lihat lowongan →');

        // Admin menutup lowongan -> landing page langsung tidak menampilkan lowongan tersebut & metrik sinkron
        $this->actingAs($admin, 'web')
            ->post("/staf/lowongan/{$vacancy->id}/tutup")
            ->assertRedirect();

        $this->assertSame('closed', $vacancy->fresh()->status);

        $this->get('/')
            ->assertOk()
            ->assertSee('2 posisi')
            ->assertSee('7 peserta')
            ->assertSee('2 unit')
            ->assertDontSee('Analisis Keuangan');

        // Admin mengedit kuota + menayangkan kembali lowongan -> landing page langsung terbarui
        $this->actingAs($admin, 'web')
            ->patch("/staf/lowongan/{$vacancy->id}", [
                'status' => 'published',
                'quota' => 5,
                'starts_on' => $vacancy->starts_on->format('Y-m-d'),
                'ends_on' => $vacancy->ends_on->format('Y-m-d'),
                'description' => 'Mendukung analisis laporan keuangan, rekonsiliasi data, dan evaluasi biaya unit.',
                'requirements' => [
                    ['label' => 'Jurusan', 'description' => 'Akuntansi / Ekonomi'],
                    ['label' => 'Jenjang', 'description' => 'D3 / S1'],
                ],
                'document_type_ids' => DB::table('recruitment.document_types')->pluck('id')->all(),
            ])
            ->assertRedirect('/staf/lowongan');

        $this->assertSame('published', $vacancy->fresh()->status);
        $this->assertSame(5, $vacancy->fresh()->quota);

        $this->get('/')
            ->assertOk()
            ->assertSee('3 posisi')
            ->assertSee('12 peserta')
            ->assertSee('Analisis Keuangan')
            ->assertSee('Akuntansi / Ekonomi');
    }
}
