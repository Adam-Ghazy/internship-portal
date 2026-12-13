<?php

namespace App\Http\Controllers;

use App\Models\Recruitment\ApplicantProfile;
use App\Models\Recruitment\Vacancy;
use App\Services\PortalCache;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApplyController extends Controller
{
    private const EDUCATION_LEVELS = ['SMA/SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];
    private const WITHDRAWABLE_STAGES = ['draft', 'submitted', 'needs_revision', 'administrative_review'];

    public function create(Request $request, string $slug)
    {
        $profile = $this->profile($request);
        $application = DB::transaction(function () use ($profile, $slug, $request) {
            // Serialize creation for this profile before checking the unique profile/vacancy pair.
            $profile->newQuery()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $vacancy = Vacancy::where('slug', $slug)->firstOrFail();
            $application = DB::table('recruitment.applications')
                ->where('applicant_profile_id', $profile->id)->where('vacancy_id', $vacancy->id)
                ->lockForUpdate()->first();
            if ($application) {
                $this->assertEditable($application);
            }
            $this->openVacancy($vacancy->id);
            if (! $application) {
                $initialPayload = [];
                if (filled($profile->phone)) {
                    $initialPayload['profile'] = [
                        'name' => $request->user()->name,
                        'email' => $request->user()->email,
                        'phone' => $profile->phone,
                    ];
                }
                $profileEducations = DB::table('recruitment.applicant_educations as e')
                    ->join('recruitment.institutions as i', 'i.id', '=', 'e.institution_id')
                    ->where('e.applicant_profile_id', $profile->id)
                    ->orderBy('e.id')
                    ->select('e.institution_id', 'i.name as institution_name', 'e.education_level', 'e.major', 'e.is_active', 'e.grade', 'e.grade_scale')
                    ->get()
                    ->map(fn ($row) => [
                        'institution_id' => (int) $row->institution_id,
                        'institution_name' => $row->institution_name,
                        'education_level' => $row->education_level,
                        'major' => $row->major,
                        'is_active' => (bool) $row->is_active,
                        'grade' => $row->grade,
                        'grade_scale' => $row->grade_scale,
                    ])
                    ->all();
                if ($profileEducations !== []) {
                    $initialPayload['educations'] = $profileEducations;
                }

                $id = DB::table('recruitment.applications')->insertGetId([
                    // The existing schema requires a unique, non-null value even for drafts.
                    'public_reference' => 'DRAFT-'.Str::uuid(),
                    'applicant_profile_id' => $profile->id,
                    'applicant_user_id' => $request->user()->id,
                    'vacancy_id' => $vacancy->id,
                    'period_id' => $vacancy->period_id,
                    'stage' => 'draft',
                ]);
                DB::table('recruitment.application_drafts')->insert([
                    'application_id' => $id,
                    'payload' => json_encode((object) $initialPayload, JSON_THROW_ON_ERROR),
                    'lock_version' => 0,
                ]);
                $application = DB::table('recruitment.applications')->find($id);
            }

            return $application;
        });
        $vacancy = Vacancy::with(['position', 'orgUnit', 'period', 'documentRequirements.documentType'])
            ->findOrFail($application->vacancy_id);
        $draft = DB::table('recruitment.application_drafts')->where('application_id', $application->id)->first();
        $payload = json_decode($draft->payload, true);
        $educations = $payload['educations'] ?? DB::table('recruitment.applicant_educations')
            ->where('applicant_profile_id', $profile->id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $institutions = PortalCache::activeInstitutions();
        $educationLevels = self::EDUCATION_LEVELS;
        $institutionTypes = ApplicantDashboardController::INSTITUTION_TYPES;
        $documents = $this->draftDocuments($application->id);
        $profileComplete = filled($payload['profile']['phone'] ?? null);
        $missingDocuments = $vacancy->documentRequirements->filter(fn ($requirement) =>
            $requirement->required && (! isset($documents[$requirement->document_type_id])
                || $documents[$requirement->document_type_id]->scan_status !== 'clean'));
        $openRevision = $application->stage === 'needs_revision'
            ? DB::table('recruitment.application_revision_requests')
                ->where('application_id', $application->id)
                ->where('status', 'open')
                ->first()
            : null;

        return view('applications.create', compact('application', 'vacancy', 'profile', 'draft', 'payload',
            'educations', 'institutions', 'educationLevels', 'institutionTypes', 'documents', 'profileComplete', 'missingDocuments', 'openRevision'));
    }

    public function index(Request $request)
    {
        $profile = $this->profile($request);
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
                'u.name as unit_name',
                'rp.title as period_title',
                'pub.published_at',
                'final_rev.outcome as published_outcome'
            )
            ->orderByDesc('a.updated_at')
            ->orderByDesc('a.id')
            ->paginate(12)
            ->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'withdrawableStages' => self::WITHDRAWABLE_STAGES,
        ]);
    }

    /** Label tahap lamaran untuk pelamar. */
    public static function stageLabel(string $stage): string
    {
        return match ($stage) {
            'draft' => 'Draf',
            'submitted' => 'Terkirim',
            'administrative_review' => 'Pemeriksaan berkas',
            'needs_revision' => 'Perlu revisi',
            'manager_review' => 'Penilaian Manager',
            'sm_review' => 'Persetujuan SM',
            'decided' => 'Sudah diputuskan',
            'withdrawn' => 'Ditarik',
            default => $stage,
        };
    }

    /** Ringkasan progres tahapan seleksi untuk ditampilkan kepada pelamar (tanpa membocorkan catatan internal). */
    public static function progressFor(object $application): array
    {
        $stage = (string) ($application->stage ?? 'draft');
        $publishedAt = $application->published_at ?? null;
        $publishedOutcome = $publishedAt ? ($application->published_outcome ?? null) : null;
        $isPublished = $stage === 'decided' && $publishedAt !== null;

        $stepOrder = [
            'submitted' => ['label' => 'Lamaran dikirim', 'short' => 'Terkirim'],
            'screening' => ['label' => 'Pemeriksaan berkas SDM', 'short' => 'Berkas SDM'],
            'manager' => ['label' => 'Penilaian Manager unit', 'short' => 'Manager'],
            'sm' => ['label' => 'Persetujuan Senior Manager', 'short' => 'Senior Manager'],
            'announcement' => ['label' => 'Pengumuman hasil', 'short' => 'Pengumuman'],
        ];

        $activeIndex = match ($stage) {
            'submitted', 'administrative_review', 'needs_revision' => 1,
            'manager_review' => 2,
            'sm_review' => 3,
            'decided' => $isPublished ? 5 : 4,
            default => -1,
        };

        $steps = [];
        $i = 0;
        foreach ($stepOrder as $key => $meta) {
            if ($stage === 'draft' || $stage === 'withdrawn') {
                $state = 'upcoming';
            } elseif ($i < $activeIndex) {
                $state = 'done';
            } elseif ($i === $activeIndex) {
                $state = $stage === 'needs_revision' ? 'warning' : 'current';
            } else {
                $state = 'upcoming';
            }
            $steps[] = [
                'key' => $key,
                'number' => $i + 1,
                'label' => $meta['label'],
                'short' => $meta['short'],
                'state' => $state,
            ];
            $i++;
        }

        $badgeLabel = match (true) {
            $isPublished && $publishedOutcome === 'accepted' => 'Diterima',
            $isPublished => 'Tidak diterima',
            $stage === 'decided' => 'Menunggu pengumuman',
            default => self::stageLabel($stage),
        };

        $badgeVariant = match (true) {
            $isPublished && $publishedOutcome === 'accepted' => 'green',
            $isPublished => 'neutral',
            $stage === 'submitted' => 'primary',
            $stage === 'needs_revision' => 'default',
            in_array($stage, ['administrative_review', 'manager_review', 'sm_review', 'decided'], true) => 'default',
            default => 'neutral',
        };

        $stepHeading = match (true) {
            $stage === 'draft' => 'Draf belum dikirim',
            $stage === 'withdrawn' => 'Lamaran ditarik',
            $stage === 'submitted' => 'Tahap 2 dari 5 · Menunggu pemeriksaan berkas SDM',
            $stage === 'administrative_review' => 'Tahap 2 dari 5 · Sedang dalam pemeriksaan berkas SDM',
            $stage === 'needs_revision' => 'Tahap 2 dari 5 · Perlu perbaikan berkas atau data',
            $stage === 'manager_review' => 'Tahap 3 dari 5 · Sedang dinilai Manager unit',
            $stage === 'sm_review' => 'Tahap 4 dari 5 · Menunggu persetujuan Senior Manager',
            $stage === 'decided' && ! $isPublished => 'Tahap 5 dari 5 · Menunggu pengumuman resmi SDM',
            $isPublished => 'Tahap 5 dari 5 · Hasil seleksi telah diumumkan',
            default => self::stageLabel($stage),
        };

        $summary = match (true) {
            $stage === 'draft' => 'Lengkapi profil, pendidikan, dan seluruh dokumen wajib, lalu tekan Kirim lamaran.',
            $stage === 'withdrawn' => 'Lamaran dibatalkan dan disimpan sebagai arsip. Tidak dapat dibuka kembali.',
            $stage === 'submitted' => 'Lamaran telah diterima sistem dan masuk antrean pemeriksaan kelengkapan berkas tim SDM.',
            $stage === 'administrative_review' => 'Tim SDM sedang memeriksa kelengkapan profil dan keabsahan dokumen PDF Anda.',
            $stage === 'needs_revision' => 'Ada data atau dokumen yang perlu diperbaiki. Buka formulir lamaran untuk memperbarui dan mengirim ulang.',
            $stage === 'manager_review' => 'Lolos pemeriksaan berkas. Manager unit kerja sedang meninjau kesesuaian profil dan dokumen Anda.',
            $stage === 'sm_review' => 'Penilaian Manager unit telah selesai. Lamaran sedang ditinjau Senior Manager untuk persetujuan akhir.',
            $stage === 'decided' && ! $isPublished => 'Penilaian telah rampung. Hasil resmi akan tampil di sini segera setelah dipublikasikan oleh tim SDM.',
            $isPublished && $publishedOutcome === 'accepted' => 'Selamat! Anda dinyatakan diterima. Buka detail lamaran untuk membaca pesan resmi dari tim SDM.',
            $isPublished => 'Hasil seleksi telah diumumkan. Buka detail lamaran untuk membaca pesan resmi dari tim SDM.',
            default => 'Pantau halaman ini secara berkala untuk pembaruan tahap seleksi.',
        };

        return [
            'stage' => $stage,
            'badge_label' => $badgeLabel,
            'badge_variant' => $badgeVariant,
            'step_heading' => $stepHeading,
            'summary' => $summary,
            'steps' => $steps,
            'is_draft' => $stage === 'draft',
            'is_withdrawn' => $stage === 'withdrawn',
            'is_published' => $isPublished,
            'published_outcome' => $publishedOutcome,
        ];
    }

    public function show(Request $request, int $application)
    {
        $application = $this->ownedApplication($request, $application);
        if (in_array($application->stage, ['draft', 'needs_revision'], true)) {
            return redirect()->route('apply.create', Vacancy::findOrFail($application->vacancy_id)->slug);
        }
        $submission = DB::table('recruitment.application_submissions')->find($application->current_submission_id);
        abort_unless($submission, 404);
        $profileSnapshot = json_decode($submission->profile_snapshot, true);
        $educationSnapshot = json_decode($submission->education_snapshot, true);
        $vacancySnapshot = json_decode($submission->vacancy_snapshot, true);
        $documents = DB::table('recruitment.application_documents as d')
            ->join('recruitment.stored_files as f', 'f.id', '=', 'd.stored_file_id')
            ->join('recruitment.document_types as t', 't.id', '=', 'd.document_type_id')
            ->where('d.submission_id', $submission->id)->select('d.document_type_id', 't.label', 'f.*')->get();

        // Keputusan akhir hanya untuk pelamar: hasil SM + pesan publikasi (internal note tidak dibocorkan).
        $decision = null;
        if ($application->stage === 'decided') {
            $decision = DB::table('recruitment.application_publications as p')
                ->join('recruitment.application_reviews as r', 'r.id', '=', 'p.final_review_id')
                ->where('p.application_id', $application->id)
                ->select('p.public_message', 'p.published_at', 'r.outcome as sm_outcome')
                ->first();
        }

        $application->published_at = $decision->published_at ?? null;
        $application->published_outcome = $decision->sm_outcome ?? null;
        $withdrawable = in_array($application->stage, self::WITHDRAWABLE_STAGES, true);

        return view('applications.show', compact('application', 'submission', 'profileSnapshot',
            'educationSnapshot', 'vacancySnapshot', 'documents', 'decision', 'withdrawable'));
    }

    public function confirmWithdrawal(Request $request, int $application)
    {
        $application = $this->ownedApplication($request, $application);
        $this->assertWithdrawable($application);
        $vacancy = Vacancy::with(['position', 'orgUnit'])->findOrFail($application->vacancy_id);

        return view('applications.withdraw', compact('application', 'vacancy'));
    }

    public function withdraw(Request $request, int $application)
    {
        DB::transaction(function () use ($request, $application) {
            $profile = $this->profile($request);
            $profile->newQuery()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $owned = $this->ownedApplication($request, $application);
            // Match the DB function's vacancy -> application lock order.
            DB::table('recruitment.vacancies')->where('id', $owned->vacancy_id)->lockForUpdate()->first();
            $owned = $this->ownedApplication($request, $application, true);
            $this->assertWithdrawable($owned);

            if ($owned->stage === 'draft') {
                DB::table('recruitment.application_draft_documents')->where('application_id', $owned->id)->delete();
                DB::table('recruitment.application_drafts')->where('application_id', $owned->id)->delete();
                DB::table('recruitment.applications')->where('id', $owned->id)->delete();
            } else {
                DB::select('SELECT recruitment.withdraw_application(?, ?)', [$owned->id, $request->user()->id]);
            }
        });

        return redirect()->route('applications.index')->with('status', 'Lamaran berhasil ditarik.');
    }

    public function saveProfile(Request $request, int $application)
    {
        $institutionCreated = false;
        DB::transaction(function () use ($request, $application, &$institutionCreated) {
            [$application, $draft, $vacancy] = $this->editableDraft($request, $application);
            $activeInstitutionIds = PortalCache::activeInstitutions()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
            $allowedInstitutionValues = array_merge($activeInstitutionIds, ['__other__']);

            $validator = Validator::make($request->all(), [
                'phone' => ['required', 'string', 'max:32', 'regex:/^[+0-9][0-9 ()-]{5,31}$/'],
                'educations' => ['sometimes', 'array'],
                'educations.*' => ['array'],
                'educations.*.institution_id' => ['required', 'string', Rule::in($allowedInstitutionValues)],
                'educations.*.custom_institution_name' => ['nullable', 'required_if:educations.*.institution_id,__other__', 'string', 'max:200'],
                'educations.*.custom_institution_type' => ['nullable', Rule::in(array_keys(ApplicantDashboardController::INSTITUTION_TYPES))],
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
                'integer' => ':attribute tidak valid. Pilih dari daftar yang tersedia.',
                'in' => ':attribute tidak tersedia. Pilih dari daftar yang tersedia.',
                'boolean' => ':attribute tidak valid. Pilih status pendidikan yang tersedia.',
                'numeric' => ':attribute harus berupa angka. Gunakan titik untuk desimal.',
                'decimal' => ':attribute hanya boleh memiliki maksimal dua angka desimal. Bulatkan nilai lalu simpan kembali.',
                'max' => ':attribute melebihi batas :max. Kurangi nilai atau panjang isian.',
                'min' => ':attribute tidak boleh kurang dari :min. Periksa kembali nilainya.',
                'gt' => ':attribute harus lebih dari :value. Isi skala nilai yang berlaku.',
                'lte' => 'Nilai tidak boleh melebihi skala nilai. Periksa kedua kolom.',
                'required_with' => 'Nilai dan skala nilai harus diisi bersama. Isi keduanya atau kosongkan keduanya.',
                'phone.regex' => 'Nomor telepon tidak valid. Isi 6–32 karakter berupa angka, tanda +, spasi, kurung, atau tanda hubung.',
            ], [
                'phone' => 'Nomor telepon', 'educations' => 'Data pendidikan',
                'educations.*.institution_id' => 'Institusi',
                'educations.*.custom_institution_name' => 'Nama institusi',
                'educations.*.custom_institution_type' => 'Jenis institusi',
                'educations.*.education_level' => 'Jenjang pendidikan',
                'educations.*.major' => 'Jurusan', 'educations.*.is_active' => 'Status pendidikan',
                'educations.*.grade' => 'Nilai', 'educations.*.grade_scale' => 'Skala nilai',
            ]);
            $data = $validator->validate();
            $educations = [];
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
                    $institutionName = (string) DB::table('recruitment.institutions')->where('id', $institutionId)->value('name');
                }
                $educations[] = [
                    'institution_id' => $institutionId,
                    'institution_name' => $institutionName,
                    'education_level' => $row['education_level'], 'major' => trim($row['major']),
                    'is_active' => (bool) $row['is_active'],
                    'grade' => $row['grade'] ?? null, 'grade_scale' => $row['grade_scale'] ?? null,
                ];
            }
            DB::table('recruitment.applicant_profiles')->where('id', $application->applicant_profile_id)
                ->update(['phone' => $data['phone']]);
            DB::table('recruitment.applicant_educations')->where('applicant_profile_id', $application->applicant_profile_id)->delete();
            foreach ($educations as $row) {
                unset($row['institution_name']);
                DB::table('recruitment.applicant_educations')->insert($row + ['applicant_profile_id' => $application->applicant_profile_id]);
            }
            $payload = json_decode($draft->payload, true);
            $payload['profile'] = ['name' => $request->user()->name, 'email' => $request->user()->email, 'phone' => $data['phone']];
            $payload['educations'] = $educations;
            $this->saveDraft($application->id, $draft, $payload);
        });

        if ($institutionCreated) {
            PortalCache::invalidateInstitutions();
        }

        return back()->with('status', 'Profil dan pendidikan berhasil disimpan. Lanjutkan unggah dokumen.');
    }

    public function uploadDocument(Request $request, int $application)
    {
        $storedPath = null;
        try {
            DB::transaction(function () use ($request, $application, &$storedPath) {
                [$application, $draft, $vacancy] = $this->editableDraft($request, $application);
                $request->validate([
                    'document_type_id' => ['required', 'integer', Rule::in($vacancy->documentRequirements->pluck('document_type_id')->all())],
                    'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'min:0.0009765625', 'max:5120'],
                ], [
                    'document_type_id.required' => 'Jenis dokumen belum dipilih. Pilih dokumen pada formulir lamaran.',
                    'document_type_id.integer' => 'Jenis dokumen tidak valid. Muat ulang formulir lamaran.',
                    'document_type_id.in' => 'Jenis dokumen tidak diminta untuk posisi ini. Pilih tipe yang tercantum.',
                    'file.required' => 'Dokumen belum dipilih. Pilih PDF maksimal 5 MB.',
                    'file.file' => 'Dokumen tidak valid. Pilih ulang PDF maksimal 5 MB.',
                    'file.uploaded' => 'Dokumen gagal diunggah. Pilih ulang PDF maksimal 5 MB.',
                    'file.mimes' => 'Dokumen harus berformat PDF. Unggah PDF maksimal 5 MB.',
                    'file.mimetypes' => 'Isi dokumen bukan PDF. Unggah PDF maksimal 5 MB.',
                    'file.min' => 'Dokumen kosong. Unggah PDF berisi dokumen Anda, maksimal 5 MB.',
                    'file.max' => 'Ukuran dokumen melebihi 5 MB. Kompres PDF hingga maksimal 5 MB lalu unggah kembali.',
                ]);
                $file = $request->file('file');
                $header = @file_get_contents($file->getRealPath(), false, null, 0, 5);
                if ($header !== '%PDF-') {
                    throw ValidationException::withMessages(['file' => 'Isi berkas bukan PDF yang valid. Unggah dokumen PDF asli maksimal 5 MB.']);
                }
                $type = (int) $request->input('document_type_id');
                $sha256 = hash_file('sha256', $file->getRealPath());
                $storedPath = 'private/applications/'.$application->id.'/'.$type.'-'.now()->format('YmdHisu').'.pdf';
                if (! Storage::disk('local')->putFileAs(dirname($storedPath), $file, basename($storedPath))) {
                    throw ValidationException::withMessages(['file' => 'Dokumen belum tersimpan. Coba unggah kembali PDF Anda.']);
                }
                $fileId = DB::table('recruitment.stored_files')->insertGetId([
                    'disk' => 'local', 'object_key' => $storedPath, 'uploader_id' => $request->user()->id,
                    'mime' => 'application/pdf', 'byte_size' => $file->getSize(), 'sha256' => $sha256,
                    'scan_status' => 'clean', // Simulation only; not a malware scanner.
                ]);
                DB::table('recruitment.application_draft_documents')->upsert([
                    'application_id' => $application->id, 'document_type_id' => $type,
                    'stored_file_id' => $fileId, 'source_group_document_id' => null,
                ], ['application_id', 'document_type_id'], ['stored_file_id', 'source_group_document_id']);
                $payload = json_decode($draft->payload, true);
                $payload['documents'][$type] = ['original_name' => $file->getClientOriginalName()];
                $this->saveDraft($application->id, $draft, $payload);
            });
        } catch (\Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }

        return back()->with('status', 'Dokumen berhasil diunggah. Periksa kelengkapan sebelum mengirim lamaran.');
    }

    public function submit(Request $request, int $application)
    {
        DB::transaction(function () use ($request, $application) {
            [$application, $draft, $vacancy] = $this->editableDraft($request, $application);
            $payload = json_decode($draft->payload, true);
            $errors = [];
            if (blank($payload['profile']['phone'] ?? null)) {
                $errors['phone'] = 'Profil belum lengkap. Isi nomor telepon lalu simpan profil dan pendidikan.';
            }
            $documents = $this->draftDocuments($application->id);
            foreach ($vacancy->documentRequirements as $requirement) {
                if ($requirement->required && (! isset($documents[$requirement->document_type_id])
                    || $documents[$requirement->document_type_id]->scan_status !== 'clean')) {
                    $errors['documents.'.$requirement->document_type_id] = 'Dokumen '.$requirement->documentType->label.' belum diunggah. Unggah PDF maksimal 5 MB.';
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            $version = (int) DB::table('recruitment.application_submissions')->where('application_id', $application->id)->max('version_no') + 1;
            $reference = $application->public_reference;
            if ($version === 1) {
                do {
                    $reference = 'APP-'.strtoupper(Str::random(8));
                    // Serialize only contenders for this reference; the unique constraint remains authoritative.
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', [$reference]);
                } while (DB::table('recruitment.applications')->where('public_reference', $reference)->exists());
            }
            $time = now();
            $submissionId = DB::table('recruitment.application_submissions')->insertGetId([
                'application_id' => $application->id, 'version_no' => $version,
                'profile_snapshot' => json_encode((object) $payload['profile'], JSON_THROW_ON_ERROR),
                'education_snapshot' => json_encode(array_values($payload['educations'] ?? []), JSON_THROW_ON_ERROR),
                'vacancy_snapshot' => json_encode([
                    'title' => $vacancy->position->title, 'unit' => $vacancy->orgUnit->name,
                    'period' => $vacancy->period->title, 'quota' => $vacancy->quota,
                ], JSON_THROW_ON_ERROR),
                'submitted_by' => $request->user()->id, 'submitted_at' => $time,
            ]);
            foreach ($documents as $document) {
                DB::table('recruitment.application_documents')->insert([
                    'submission_id' => $submissionId, 'document_type_id' => $document->document_type_id,
                    'stored_file_id' => $document->stored_file_id,
                    'source_group_document_id' => $document->source_group_document_id,
                ]);
            }
            DB::table('recruitment.applications')->where('id', $application->id)->update([
                'stage' => 'submitted', 'submitted_at' => $time, 'current_submission_id' => $submissionId,
                'public_reference' => $reference, 'updated_at' => $time,
            ]);

            if ($application->stage === 'needs_revision') {
                DB::table('recruitment.application_revision_requests')
                    ->where('application_id', $application->id)
                    ->where('status', 'open')
                    ->update([
                        'status' => 'fulfilled',
                        'completed_submission_id' => $submissionId,
                        'completed_at' => $time,
                    ]);
            }

            DB::table('recruitment.application_events')->insert([
                'application_id' => $application->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'application.submitted',
                'metadata' => json_encode(['version_no' => $version], JSON_UNESCAPED_UNICODE),
            ]);
        });

        return redirect()->route('applications.index')->with('status', 'Lamaran berhasil dikirim.');
    }

    private function profile(Request $request): ApplicantProfile
    {
        $profile = $request->user()->applicantProfile;
        abort_unless($profile, 403, 'Akun ini tidak memiliki profil pelamar. Gunakan akun pelamar untuk melamar.');

        return $profile;
    }

    private function ownedApplication(Request $request, int $id, bool $lock = false): object
    {
        $query = DB::table('recruitment.applications')->where('id', $id)
            ->where('applicant_profile_id', $this->profile($request)->id)
            ->where('applicant_user_id', $request->user()->id);
        $application = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($application, 404);

        return $application;
    }

    private function assertEditable(object $application): void
    {
        if ($application->stage === 'withdrawn') {
            throw new HttpResponseException(redirect()->route('applications.index')
                ->withErrors(['application' => 'Anda sudah pernah mendaftar posisi ini. Lamaran ditarik dan tidak dapat dibuka kembali.']));
        }
        if (! in_array($application->stage, ['draft', 'needs_revision'], true)) {
            throw new HttpResponseException(redirect()->route('applications.index')
                ->with('status', 'Lamaran untuk posisi ini sudah dikirim. Anda tidak dapat membuat lamaran kedua atau mengubahnya.'));
        }
    }

    private function assertWithdrawable(object $application): void
    {
        if (! in_array($application->stage, self::WITHDRAWABLE_STAGES, true)) {
            throw new HttpResponseException(redirect()->route('applications.index')->withErrors([
                'application' => $application->stage === 'withdrawn'
                    ? 'Lamaran sudah ditarik dan tidak dapat ditarik kembali.'
                    : 'Lamaran pada tahap ini tidak dapat ditarik.',
            ]));
        }

        if ($application->stage === 'draft') {
            abort_if($application->submitted_at !== null || $application->current_submission_id !== null
                || DB::table('recruitment.application_submissions')->where('application_id', $application->id)->exists(),
                409, 'Lamaran yang pernah dikirim tidak dapat dihapus sebagai draft.');
        }
    }

    private function openVacancy(int $id): Vacancy
    {
        $vacancy = Vacancy::with(['position', 'orgUnit', 'documentRequirements.documentType'])->sharedLock()->findOrFail($id);
        $period = $vacancy->period()->sharedLock()->firstOrFail();
        $vacancy->setRelation('period', $period);
        if ($vacancy->status !== 'published' || $period->closes_at->lessThanOrEqualTo(now())) {
            throw new HttpResponseException(redirect()->route('applications.index')
                ->withErrors(['application' => 'Pendaftaran posisi ini sudah ditutup.']));
        }
        if ($period->opens_at->isFuture()) {
            throw new HttpResponseException(redirect()->route('applications.index')
                ->withErrors(['application' => 'Pendaftaran posisi ini belum dibuka. Kembali saat periode pendaftaran dimulai.']));
        }

        return $vacancy;
    }

    private function editableDraft(Request $request, int $id): array
    {
        $profile = $this->profile($request);
        $profile->newQuery()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
        $application = $this->ownedApplication($request, $id, true);
        $this->assertEditable($application);
        $vacancy = $this->openVacancy($application->vacancy_id);
        $draft = DB::table('recruitment.application_drafts')->where('application_id', $id)->lockForUpdate()->first();
        $request->validate(['lock_version' => ['required', 'integer', 'min:0']], [
            'lock_version.required' => 'Versi draft tidak tersedia. Muat ulang halaman lalu coba lagi.',
            'lock_version.integer' => 'Versi draft tidak valid. Muat ulang halaman lalu coba lagi.',
            'lock_version.min' => 'Versi draft tidak valid. Muat ulang halaman lalu coba lagi.',
        ]);
        if ((int) $request->input('lock_version') !== (int) $draft->lock_version) {
            throw ValidationException::withMessages(['lock_version' => 'Draft telah berubah di tab lain. Muat ulang halaman, periksa data terbaru, lalu coba lagi.']);
        }

        return [$application, $draft, $vacancy];
    }

    private function saveDraft(int $id, object $draft, array $payload): void
    {
        $updated = DB::table('recruitment.application_drafts')->where('application_id', $id)
            ->where('lock_version', $draft->lock_version)->update([
                'payload' => json_encode((object) $payload, JSON_THROW_ON_ERROR),
                'lock_version' => $draft->lock_version + 1, 'updated_at' => now(),
            ]);
        if ($updated !== 1) {
            throw ValidationException::withMessages(['lock_version' => 'Draft telah berubah. Muat ulang halaman lalu coba lagi.']);
        }
        DB::table('recruitment.applications')->where('id', $id)->update(['updated_at' => now()]);
    }

    private function draftDocuments(int $id)
    {
        return DB::table('recruitment.application_draft_documents as d')
            ->join('recruitment.stored_files as f', 'f.id', '=', 'd.stored_file_id')
            ->join('recruitment.document_types as t', 't.id', '=', 'd.document_type_id')
            ->where('d.application_id', $id)->select('d.*', 't.label', 'f.mime', 'f.byte_size', 'f.object_key', 'f.scan_status')
            ->get()->keyBy('document_type_id');
    }
}
