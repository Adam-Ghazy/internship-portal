<?php

namespace Tests\Feature;

use App\Models\Recruitment\ApplicantProfile;
use App\Models\Recruitment\InternshipPosition;
use App\Models\Recruitment\InternshipProgram;
use App\Models\Recruitment\InternshipRequest;
use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentPeriod;
use App\Models\Recruitment\RecruitmentUser;
use App\Models\Recruitment\Vacancy;
use App\Services\PortalCache;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalPerformanceAndSafetyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        PortalCache::invalidateAll();
    }

    public function test_pagination_handles_more_than_100_vacancies_and_100_applications(): void
    {
        $unitIt = OrgUnit::where('code', 'IT')->firstOrFail();
        $unitEng = OrgUnit::where('code', 'ENG')->firstOrFail();
        $period = RecruitmentPeriod::orderByDesc('closes_at')->firstOrFail();
        $program = InternshipProgram::orderBy('id')->firstOrFail();
        $managerIt = RecruitmentUser::where('username', 'manager.it1')->firstOrFail();
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();
        $pelamar = RecruitmentUser::where('username', 'pelamar1')->firstOrFail();
        $profile = ApplicantProfile::firstOrCreate(['user_id' => $pelamar->id]);

        // Buat 120 posisi & lowongan baru + 110 lamaran (menguji skala >100 data)
        $createdVacancyIds = [];
        for ($i = 1; $i <= 120; $i++) {
            $unit = $i % 2 === 0 ? $unitEng : $unitIt;
            $posId = DB::table('recruitment.internship_positions')->insertGetId([
                'code' => sprintf('TST-%04d', $i),
                'title' => sprintf('Posisi Uji Skala %03d', $i),
                'description' => 'Deskripsi posisi skala besar nomor ' . $i,
            ]);
            $reqId = DB::table('recruitment.internship_requests')->insertGetId([
                'requester_id' => $managerIt->id,
                'org_unit_id' => $unit->id,
                'position_id' => $posId,
                'period_id' => $period->id,
                'requested_count' => 2,
                'criteria' => 'Mahasiswa aktif',
                'duties' => 'Tugas proyek magang nomor ' . $i,
                'status' => 'fulfilled',
            ]);
            $vacId = DB::table('recruitment.vacancies')->insertGetId([
                'request_id' => $reqId,
                'org_unit_id' => $unit->id,
                'position_id' => $posId,
                'period_id' => $period->id,
                'program_id' => $program->id,
                'slug' => sprintf('posisi-uji-skala-%03d', $i),
                'quota' => 2,
                'starts_on' => now()->toDateString(),
                'ends_on' => now()->addMonths(3)->toDateString(),
                'description' => 'Deskripsi lowongan skala besar ' . $i,
                'status' => 'published',
                'published_at' => now()->subMinutes(130 - $i),
            ]);
            $createdVacancyIds[] = $vacId;
        }

        // Buat 110 lamaran submitted untuk pelamar1 ke 110 lowongan berbeda (ikuti constraint applications_draft_check)
        for ($j = 0; $j < 110; $j++) {
            $ts = now()->subMinutes(120 - $j);
            $appId = DB::table('recruitment.applications')->insertGetId([
                'public_reference' => sprintf('APP-T%06d', $j + 1),
                'applicant_profile_id' => $profile->id,
                'applicant_user_id' => $pelamar->id,
                'vacancy_id' => $createdVacancyIds[$j],
                'period_id' => $period->id,
                'stage' => 'draft',
                'updated_at' => $ts,
            ]);
            $subId = DB::table('recruitment.application_submissions')->insertGetId([
                'application_id' => $appId,
                'version_no' => 1,
                'profile_snapshot' => json_encode(['name' => $pelamar->name, 'email' => $pelamar->email, 'phone' => '081234567890']),
                'education_snapshot' => json_encode([]),
                'vacancy_snapshot' => json_encode(['title' => 'Posisi Uji Skala ' . ($j + 1), 'unit' => 'Teknologi Informasi', 'period' => $period->title, 'quota' => 2]),
                'submitted_by' => $pelamar->id,
                'submitted_at' => $ts,
            ]);
            DB::table('recruitment.applications')->where('id', $appId)->update([
                'stage' => 'submitted',
                'submitted_at' => $ts,
                'current_submission_id' => $subId,
                'updated_at' => $ts,
            ]);
        }

        PortalCache::invalidateAll();

        // 1. Landing page hanya memuat 6 kartu terbaru (bukan 123!), namun angka total akurat.
        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('Menampilkan 6 dari 123 posisi terbaru')
            ->assertSee('Lihat semua 123 posisi magang');
        $this->assertSame(6, substr_count($home->getContent(), '<article class="card'));

        // 2. Katalog /posisi terpaginasi 12 per halaman dengan UI Bahasa Indonesia & query string bertahan.
        $catalogPage1 = $this->get('/posisi');
        $catalogPage1->assertOk()
            ->assertSee('Menampilkan')
            ->assertSee('123')
            ->assertSee('Berikutnya');
        $this->assertSame(12, substr_count($catalogPage1->getContent(), '<article class="card'));

        $catalogPage2 = $this->get('/posisi?unit=IT&page=2');
        $catalogPage2->assertOk()
            ->assertSee('Sebelumnya')
            ->assertSee('unit=IT');
        $this->assertSame(12, substr_count($catalogPage2->getContent(), '<article class="card'));

        // 3. Halaman /lamaran pelamar terpaginasi 12 per halaman (bukan 110 sekaligus).
        $applicantApps1 = $this->actingAs($pelamar, 'web')->get('/lamaran');
        $applicantApps1->assertOk()
            ->assertSee('110')
            ->assertSee('Berikutnya');
        $this->assertSame(12, $applicantApps1->viewData('applications')->count());
        $this->assertSame(110, $applicantApps1->viewData('applications')->total());

        $applicantAppsLast = $this->actingAs($pelamar, 'web')->get('/lamaran?page=10');
        $applicantAppsLast->assertOk();
        $this->assertSame(2, $applicantAppsLast->viewData('applications')->count());

        // 4. Dashboard pelamar hanya memuat 5 kartu tapi KPI SQL total = 110.
        $applicantDash = $this->actingAs($pelamar, 'web')->get('/dashboard');
        $applicantDash->assertOk()
            ->assertSee('Lihat semua 110 lamaran');
        $this->assertSame(5, $applicantDash->viewData('applications')->count());
        $this->assertSame(110, $applicantDash->viewData('stats')['total']);

        // 5. Antrean Admin /staf/lamaran terpaginasi 15 per halaman dari 110 lamaran.
        $staffQueue1 = $this->actingAs($admin, 'web')->get('/staf/lamaran');
        $staffQueue1->assertOk()
            ->assertSee('110 peserta')
            ->assertSee('Berikutnya');
        $this->assertSame(15, $staffQueue1->viewData('applications')->count());
        $this->assertSame(110, $staffQueue1->viewData('applications')->total());

        // 6. Dashboard Admin membatasi widget sidebar lowongan ke 8 item namun metrik agregat tetap 123 posisi.
        $staffDash = $this->actingAs($admin, 'web')->get('/staf');
        $staffDash->assertOk()
            ->assertSee('Lihat semua 123 lowongan');
        $this->assertCount(8, $staffDash->viewData('vacancies'));
        $this->assertSame(123, $staffDash->viewData('totalVacanciesCount'));

        // 7. Halaman pengelolaan lowongan /staf/lowongan terpaginasi 15 per halaman dari 123 lowongan.
        $staffVacancies = $this->actingAs($admin, 'web')->get('/staf/lowongan');
        $staffVacancies->assertOk()
            ->assertSee('123')
            ->assertSee('Berikutnya');
        $this->assertSame(15, $staffVacancies->viewData('vacancies')->count());
        $this->assertSame(123, $staffVacancies->viewData('vacancies')->total());
    }

    public function test_portal_cache_populates_and_invalidates_safely_on_mutations(): void
    {
        // Pastikan pengujian selalu memakai array store agar tidak mencemari file cache aplikasi live.
        $this->assertSame('array', config('cache.default'));

        // Isi cache publik via landing page & katalog
        $before = PortalCache::homeSummary();
        $this->assertSame(3, $before['totalPublishedCount']);
        $this->assertTrue(Cache::has('portal:v1:public:home_summary'));

        // Publish lowongan baru lewat alur bisnis (Manager -> Admin publish) -> cache harus langsung bersih & akurat!
        $manager = RecruitmentUser::where('username', 'manager.it1')->firstOrFail();
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();
        $unitIt = OrgUnit::where('code', 'IT')->firstOrFail();
        $period = RecruitmentPeriod::orderByDesc('closes_at')->firstOrFail();

        $this->actingAs($manager, 'web')->post('/staf/permintaan', [
            'org_unit_id' => $unitIt->id,
            'position_mode' => 'new',
            'new_position_title' => 'Data Engineer Magang',
            'period_id' => $period->id,
            'requested_count' => 4,
            'criteria' => 'Mahasiswa S1 Informatika atau Statistika',
            'duties' => 'Membangun pipeline ETL internal dan dashboard analitik.',
        ])->assertRedirect(route('staff.requests.index'));

        $req = InternshipRequest::orderByDesc('id')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post(route('staff.requests.publish', $req->id))
            ->assertRedirect(route('staff.requests.index'));

        $this->assertFalse(Cache::has('portal:v1:public:home_summary'));

        $after = PortalCache::homeSummary();
        $this->assertSame(4, $after['totalPublishedCount']);
        $this->assertSame($before['totalQuota'] + 4, $after['totalQuota']);

        // Tambah institusi custom lewat profil pelamar -> cache institusi otomatis ter-invalidate!
        $pelamar = RecruitmentUser::where('username', 'pelamar2')->firstOrFail();
        $beforeInstCount = PortalCache::activeInstitutions()->count();

        $this->actingAs($pelamar, 'web')->put('/profil', [
            'name' => $pelamar->name,
            'phone' => '+6281299998888',
            'educations' => [[
                'institution_id' => '__other__',
                'custom_institution_name' => 'Politeknik Perkeretaapian Indonesia Madiun',
                'custom_institution_type' => 'polytechnic',
                'education_level' => 'D3',
                'major' => 'Teknologi Elektro Perkeretaapian',
                'is_active' => '1',
                'grade' => '3.85',
                'grade_scale' => '4.00',
            ]],
        ])->assertRedirect(route('applicant.profile.edit'));

        $afterInstitutions = PortalCache::activeInstitutions();
        $this->assertSame($beforeInstCount + 1, $afterInstitutions->count());
        $this->assertTrue($afterInstitutions->contains('name', 'Politeknik Perkeretaapian Indonesia Madiun'));
    }

    public function test_security_headers_pdf_magic_bytes_role_memoization_and_login_throttle(): void
    {
        // 1. Security headers + no-store pada halaman terautentikasi
        $admin = RecruitmentUser::where('username', 'admin1')->firstOrFail();
        $res = $this->actingAs($admin, 'web')->get('/staf');
        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cacheControl = (string) $res->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);

        // 2. Role memoization di RecruitmentUser: 5 pemanggilan role beruntun hanya mengeksekusi 1 query SQL
        $freshAdmin = RecruitmentUser::findOrFail($admin->id);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->assertTrue($freshAdmin->isStaff());
        $this->assertTrue($freshAdmin->hasRole('admin'));
        $this->assertFalse($freshAdmin->hasRole('manager'));
        $this->assertFalse($freshAdmin->hasRole('sm'));
        $this->assertFalse($freshAdmin->isApplicant());
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertCount(1, $queries, 'Expected single memoized query for repeated staff role checks.');

        // 3. Validasi PDF magic bytes: file fake non-PDF yang menyamar .pdf harus ditolak!
        Storage::fake('local');
        $pelamar = RecruitmentUser::where('username', 'pelamar3')->firstOrFail();
        $vacancy = Vacancy::where('status', 'published')->with('documentRequirements')->firstOrFail();

        $this->actingAs($pelamar, 'web')->get(route('apply.create', $vacancy->slug))->assertOk();
        $application = DB::table('recruitment.applications')
            ->where('applicant_user_id', $pelamar->id)
            ->where('vacancy_id', $vacancy->id)
            ->first();
        $draft = DB::table('recruitment.application_drafts')->where('application_id', $application->id)->first();
        $docTypeId = $vacancy->documentRequirements->first()->document_type_id;

        $fakeDisguisedFile = UploadedFile::fake()->createWithContent('malicious.pdf', '<html>not-a-pdf</html>');
        $this->actingAs($pelamar, 'web')->post(route('apply.documents', $application->id), [
            'lock_version' => $draft->lock_version,
            'document_type_id' => $docTypeId,
            'file' => $fakeDisguisedFile,
        ])->assertSessionHasErrors('file');

        // 4. Rate limiter login memblokir brute force setelah 10 percobaan
        $this->post('/logout');
        $targetLogin = 'brute_' . Str::lower(Str::random(6)) . '@inka.co.id';
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post('/login', [
                'login' => $targetLogin,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }
        $throttled = $this->post('/login', [
            'login' => $targetLogin,
            'password' => 'wrong-password',
        ]);
        $throttled->assertSessionHasErrors('login');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('login'));
    }
}
