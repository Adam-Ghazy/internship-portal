<?php

namespace App\Http\Controllers;

use App\Models\Recruitment\ApplicantProfile;
use App\Models\Recruitment\Vacancy;
use App\Services\PortalCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ApplicantDashboardController extends Controller
{
    public const EDUCATION_LEVELS = ['SMA/SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];

    public const INSTITUTION_TYPES = [
        'university' => 'Universitas / Institut',
        'polytechnic' => 'Politeknik / Akademi',
        'vocational' => 'SMK / SMA',
        'other' => 'Lainnya',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user('web');

        if ($user->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        $profile = ApplicantProfile::firstOrCreate(['user_id' => $user->id]);

        $educations = DB::table('recruitment.applicant_educations as e')
            ->join('recruitment.institutions as i', 'i.id', '=', 'e.institution_id')
            ->where('e.applicant_profile_id', $profile->id)
            ->orderByDesc('e.is_active')
            ->orderBy('e.id')
            ->select('e.*', 'i.name as institution_name', 'i.institution_type')
            ->get();

        $primaryEducation = $educations->first();
        $hasPhone = filled($profile->phone);
        $hasEducation = $educations->isNotEmpty();
        $profileComplete = $hasPhone && $hasEducation;

        $statsRow = DB::table('recruitment.applications as a')
            ->leftJoin('recruitment.application_publications as pub', 'pub.application_id', '=', 'a.id')
            ->where('a.applicant_profile_id', $profile->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("COUNT(*) FILTER (WHERE a.stage IN ('submitted', 'administrative_review', 'manager_review', 'sm_review') OR (a.stage = 'decided' AND pub.published_at IS NULL)) as in_progress")
            ->selectRaw("COUNT(*) FILTER (WHERE a.stage IN ('draft', 'needs_revision')) as needs_action")
            ->selectRaw("COUNT(*) FILTER (WHERE a.stage = 'decided' AND pub.published_at IS NOT NULL) as announced")
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'in_progress' => (int) ($statsRow->in_progress ?? 0),
            'needs_action' => (int) ($statsRow->needs_action ?? 0),
            'announced' => (int) ($statsRow->announced ?? 0),
        ];

        $applications = DB::table('recruitment.applications as a')
            ->join('recruitment.vacancies as v', 'v.id', '=', 'a.vacancy_id')
            ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
            ->join('recruitment.org_units as u', 'u.id', '=', 'v.org_unit_id')
            ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
            ->leftJoin('recruitment.application_publications as pub', 'pub.application_id', '=', 'a.id')
            ->leftJoin('recruitment.application_reviews as final_rev', 'final_rev.id', '=', 'pub.final_review_id')
            ->where('a.applicant_profile_id', $profile->id)
            ->select(
                'a.*',
                'v.slug',
                'p.title as position_title',
                'p.code as position_code',
                'u.name as unit_name',
                'rp.title as period_title',
                'pub.published_at',
                'final_rev.outcome as published_outcome'
            )
            ->orderByDesc('a.updated_at')
            ->orderByDesc('a.id')
            ->limit(5)
            ->get();

        $openVacancies = Vacancy::where('status', 'published')
            ->whereNotExists(function ($sub) use ($profile): void {
                $sub->selectRaw('1')
                    ->from('recruitment.applications as a')
                    ->whereColumn('a.vacancy_id', 'recruitment.vacancies.id')
                    ->where('a.applicant_profile_id', $profile->id);
            })
            ->whereHas('period', fn ($query) => $query->where('opens_at', '<=', now())->where('closes_at', '>', now()))
            ->with(['position', 'orgUnit', 'period', 'requirements'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('dashboard', compact(
            'user',
            'profile',
            'educations',
            'primaryEducation',
            'hasPhone',
            'hasEducation',
            'profileComplete',
            'applications',
            'stats',
            'openVacancies'
        ));
    }

    public function editProfile(Request $request): View|RedirectResponse
    {
        $user = $request->user('web');

        if ($user->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        $profile = ApplicantProfile::firstOrCreate(['user_id' => $user->id]);

        $educations = DB::table('recruitment.applicant_educations')
            ->where('applicant_profile_id', $profile->id)
            ->orderBy('id')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        $institutions = PortalCache::activeInstitutions();

        $educationLevels = self::EDUCATION_LEVELS;
        $institutionTypes = self::INSTITUTION_TYPES;
        $hasPhone = filled($profile->phone);
        $hasEducation = count($educations) > 0;
        $profileComplete = $hasPhone && $hasEducation;

        $draftCount = DB::table('recruitment.applications')
            ->where('applicant_profile_id', $profile->id)
            ->where('stage', 'draft')
            ->count();

        return view('applicant.profile', compact(
            'user',
            'profile',
            'educations',
            'institutions',
            'educationLevels',
            'institutionTypes',
            'hasPhone',
            'hasEducation',
            'profileComplete',
            'draftCount'
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user('web');

        if ($user->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        $activeInstitutionIds = PortalCache::activeInstitutions()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $allowedInstitutionValues = array_merge($activeInstitutionIds, ['__other__']);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[+0-9][0-9 ()-]{5,31}$/'],
            'educations' => ['sometimes', 'array'],
            'educations.*' => ['array'],
            'educations.*.institution_id' => ['required', 'string', Rule::in($allowedInstitutionValues)],
            'educations.*.custom_institution_name' => ['nullable', 'required_if:educations.*.institution_id,__other__', 'string', 'max:200'],
            'educations.*.custom_institution_type' => ['nullable', Rule::in(array_keys(self::INSTITUTION_TYPES))],
            'educations.*.education_level' => ['required', Rule::in(self::EDUCATION_LEVELS)],
            'educations.*.major' => ['required', 'string', 'max:160'],
            'educations.*.is_active' => ['required', 'boolean'],
            'educations.*.grade' => ['nullable', 'required_with:educations.*.grade_scale', 'numeric', 'decimal:0,2', 'min:0', 'max:9999.99', 'lte:educations.*.grade_scale'],
            'educations.*.grade_scale' => ['nullable', 'required_with:educations.*.grade', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999.99'],
        ], [
            'required' => ':attribute belum diisi. Lengkapi kolom ini lalu simpan kembali.',
            'required_if' => ':attribute wajib diisi saat memilih institusi lainnya.',
            'string' => ':attribute harus berupa teks. Periksa kembali isian Anda.',
            'array' => ':attribute tidak valid. Muat ulang formulir lalu isi kembali.',
            'in' => ':attribute tidak tersedia. Pilih dari daftar yang tersedia.',
            'boolean' => ':attribute tidak valid. Pilih status pendidikan yang tersedia.',
            'numeric' => ':attribute harus berupa angka. Gunakan titik untuk desimal.',
            'decimal' => ':attribute hanya boleh memiliki maksimal dua angka desimal. Bulatkan nilai lalu simpan kembali.',
            'max' => ':attribute melebihi batas :max. Kurangi nilai atau panjang isian.',
            'min' => ':attribute tidak boleh kurang dari :min. Periksa kembali nilainya.',
            'lte' => 'Nilai tidak boleh melebihi skala nilai. Periksa kedua kolom.',
            'required_with' => 'Nilai dan skala nilai harus diisi bersama. Isi keduanya atau kosongkan keduanya.',
            'phone.regex' => 'Nomor telepon tidak valid. Isi 6–32 karakter berupa angka, tanda +, spasi, kurung, atau tanda hubung.',
        ], [
            'name' => 'Nama lengkap',
            'phone' => 'Nomor telepon',
            'educations' => 'Data pendidikan',
            'educations.*.institution_id' => 'Institusi',
            'educations.*.custom_institution_name' => 'Nama institusi',
            'educations.*.custom_institution_type' => 'Jenis institusi',
            'educations.*.education_level' => 'Jenjang pendidikan',
            'educations.*.major' => 'Jurusan',
            'educations.*.is_active' => 'Status pendidikan',
            'educations.*.grade' => 'Nilai',
            'educations.*.grade_scale' => 'Skala nilai',
        ]);

        $data = $validator->validate();

        $institutionCreated = false;
        DB::transaction(function () use ($user, $data, &$institutionCreated): void {
            $profile = ApplicantProfile::firstOrCreate(['user_id' => $user->id]);
            $profile->newQuery()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            $cleanName = trim($data['name']);
            $cleanPhone = trim($data['phone']);

            DB::table('recruitment.users')
                ->where('id', $user->id)
                ->update(['name' => $cleanName, 'updated_at' => now()]);

            DB::table('recruitment.applicant_profiles')
                ->where('id', $profile->id)
                ->update(['phone' => $cleanPhone]);

            $savedEducations = [];
            foreach ($data['educations'] ?? [] as $row) {
                if ($row['institution_id'] === '__other__') {
                    $customName = trim((string) $row['custom_institution_name']);
                    $customType = (string) ($row['custom_institution_type'] ?: 'university');
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['inst:' . mb_strtolower($customName)]);
                    $existing = DB::table('recruitment.institutions')
                        ->whereNull('archived_at')
                        ->whereRaw('LOWER(name) = LOWER(?)', [$customName])
                        ->first();

                    if ($existing) {
                        $institutionId = (int) $existing->id;
                        $institutionName = $existing->name;
                    } else {
                        $institutionId = (int) DB::table('recruitment.institutions')->insertGetId([
                            'name' => $customName,
                            'institution_type' => $customType,
                        ]);
                        $institutionName = $customName;
                        $institutionCreated = true;
                    }
                } else {
                    $institutionId = (int) $row['institution_id'];
                    $institutionName = (string) DB::table('recruitment.institutions')
                        ->where('id', $institutionId)
                        ->value('name');
                }

                $savedEducations[] = [
                    'institution_id' => $institutionId,
                    'institution_name' => $institutionName,
                    'education_level' => $row['education_level'],
                    'major' => trim($row['major']),
                    'is_active' => (bool) $row['is_active'],
                    'grade' => $row['grade'] ?? null,
                    'grade_scale' => $row['grade_scale'] ?? null,
                ];
            }

            DB::table('recruitment.applicant_educations')
                ->where('applicant_profile_id', $profile->id)
                ->delete();

            foreach ($savedEducations as $row) {
                $dbRow = $row;
                unset($dbRow['institution_name']);
                DB::table('recruitment.applicant_educations')->insert($dbRow + [
                    'applicant_profile_id' => $profile->id,
                ]);
            }

            // Sinkronkan draf kosong yang belum memiliki profil agar siap dikirim.
            $drafts = DB::table('recruitment.applications as a')
                ->join('recruitment.application_drafts as d', 'd.application_id', '=', 'a.id')
                ->where('a.applicant_profile_id', $profile->id)
                ->where('a.stage', 'draft')
                ->select('d.application_id', 'd.payload', 'd.lock_version')
                ->lockForUpdate()
                ->get();

            foreach ($drafts as $draft) {
                $payload = json_decode($draft->payload, true) ?: [];
                $payload['profile'] = [
                    'name' => $cleanName,
                    'email' => $user->email,
                    'phone' => $cleanPhone,
                ];
                $payload['educations'] = $savedEducations;

                DB::table('recruitment.application_drafts')
                    ->where('application_id', $draft->application_id)
                    ->where('lock_version', $draft->lock_version)
                    ->update([
                        'payload' => json_encode((object) $payload, JSON_THROW_ON_ERROR),
                        'lock_version' => $draft->lock_version + 1,
                        'updated_at' => now(),
                    ]);
            }
        });

        if ($institutionCreated) {
            PortalCache::invalidateInstitutions();
        }

        return redirect()
            ->route('applicant.profile.edit')
            ->with('status', 'Profil dan riwayat pendidikan berhasil disimpan. Data ini akan terisi otomatis saat Anda melamar posisi magang.');
    }
}
