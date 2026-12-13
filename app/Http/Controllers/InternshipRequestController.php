<?php

namespace App\Http\Controllers;

use App\Models\Recruitment\DocumentType;
use App\Models\Recruitment\InternshipPosition;
use App\Models\Recruitment\InternshipProgram;
use App\Models\Recruitment\InternshipRequest;
use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentPeriod;
use App\Models\Recruitment\Vacancy;
use App\Models\Recruitment\VacancyDocumentRequirement;
use App\Models\Recruitment\VacancyRequirement;
use App\Services\PortalCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InternshipRequestController extends Controller
{
    private const STATUS_LABELS = [
        'submitted' => 'Menunggu SDM',
        'processing' => 'Diproses SDM',
        'fulfilled' => 'Lowongan terbit',
        'cancelled' => 'Dibatalkan',
        'draft' => 'Draf',
    ];

    public function index(Request $request)
    {
        $user = $request->user('web');
        $isAdmin = $this->isAdmin($request);
        $managerUnitIds = $this->managerUnitIds($request);

        abort_unless($isAdmin || $managerUnitIds !== [], 403);

        $data = $request->validate([
            'status' => ['nullable', Rule::in(['submitted', 'processing', 'fulfilled', 'cancelled'])],
        ]);
        $status = $data['status'] ?? null;

        $query = InternshipRequest::query()
            ->with(['requester', 'orgUnit', 'position', 'period', 'vacancies'])
            ->where('status', '<>', 'draft');

        if (! $isAdmin) {
            $query->whereIn('org_unit_id', $managerUnitIds);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $requests = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('staff.requests.index', [
            'requests' => $requests,
            'isAdmin' => $isAdmin,
            'canRequest' => $managerUnitIds !== [],
            'status' => $status,
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    public function show(Request $request, int $internshipRequest)
    {
        $isAdmin = $this->isAdmin($request);
        $managerUnitIds = $this->managerUnitIds($request);

        $item = InternshipRequest::query()
            ->with(['requester', 'orgUnit', 'position', 'period', 'vacancies'])
            ->where('status', '<>', 'draft')
            ->findOrFail($internshipRequest);

        abort_unless($isAdmin || in_array($item->org_unit_id, $managerUnitIds, true), 403);

        return view('staff.requests.show', [
            'item' => $item,
            'isAdmin' => $isAdmin,
            'canRequest' => $managerUnitIds !== [],
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    public function create(Request $request)
    {
        $managerUnitIds = $this->managerUnitIds($request);
        abort_if($managerUnitIds === [], 403);

        $units = OrgUnit::whereIn('id', $managerUnitIds)
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get();
        $positions = InternshipPosition::whereNull('archived_at')
            ->orderBy('title')
            ->get();
        $periods = RecruitmentPeriod::orderByDesc('closes_at')->get();

        return view('staff.requests.create', compact('units', 'positions', 'periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $managerUnitIds = $this->managerUnitIds($request);
        abort_if($managerUnitIds === [], 403);

        $data = $request->validate([
            'org_unit_id' => ['required', 'integer', Rule::in($managerUnitIds)],
            'position_mode' => ['required', Rule::in(['existing', 'new'])],
            'position_id' => ['nullable', 'required_if:position_mode,existing', 'integer'],
            'new_position_title' => ['nullable', 'required_if:position_mode,new', 'string', 'min:3', 'max:160'],
            'period_id' => ['required', 'integer', Rule::exists('pgsql.recruitment.recruitment_periods', 'id')],
            'requested_count' => ['required', 'integer', 'min:1', 'max:50'],
            'criteria' => ['required', 'string', 'min:5', 'max:2000'],
            'duties' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'org_unit_id.required' => 'Unit organisasi wajib dipilih.',
            'org_unit_id.in' => 'Anda hanya dapat mengajukan kebutuhan untuk unit penugasan aktif Anda.',
            'position_id.required_if' => 'Pilih posisi magang yang tersedia.',
            'new_position_title.required_if' => 'Masukkan nama posisi magang baru.',
            'new_position_title.min' => 'Nama posisi baru minimal 3 karakter.',
            'period_id.required' => 'Periode rekrutmen wajib dipilih.',
            'requested_count.required' => 'Jumlah kebutuhan anak magang wajib diisi.',
            'requested_count.min' => 'Jumlah kebutuhan minimal 1 peserta.',
            'requested_count.max' => 'Jumlah kebutuhan maksimal 50 peserta.',
            'criteria.required' => 'Kriteria peserta wajib diisi.',
            'criteria.min' => 'Kriteria peserta minimal 5 karakter.',
            'duties.required' => 'Lingkup tugas wajib diisi.',
            'duties.min' => 'Lingkup tugas minimal 10 karakter.',
        ]);

        $createdRequest = DB::transaction(function () use ($request, $data): InternshipRequest {
            if ($data['position_mode'] === 'existing') {
                $position = InternshipPosition::whereNull('archived_at')->find($data['position_id']);
                if (! $position) {
                    throw ValidationException::withMessages(['position_id' => 'Posisi magang yang dipilih tidak ditemukan.']);
                }
            } else {
                $title = trim($data['new_position_title']);
                $position = InternshipPosition::whereRaw('LOWER(title) = ?', [Str::lower($title)])
                    ->whereNull('archived_at')
                    ->first();
                if (! $position) {
                    $code = $this->generatePositionCode($title);
                    $position = InternshipPosition::create([
                        'code' => $code,
                        'title' => $title,
                        'description' => trim($data['duties']),
                    ]);
                }
            }

            $internshipRequest = InternshipRequest::create([
                'requester_id' => $request->user('web')->id,
                'org_unit_id' => $data['org_unit_id'],
                'position_id' => $position->id,
                'period_id' => $data['period_id'],
                'requested_count' => $data['requested_count'],
                'criteria' => trim($data['criteria']),
                'duties' => trim($data['duties']),
                'status' => 'submitted',
            ]);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'internship_request',
                'resource_id' => $internshipRequest->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'request.submitted',
                'metadata' => json_encode([
                    'position' => $position->title,
                    'requested_count' => (int) $data['requested_count'],
                ], JSON_UNESCAPED_UNICODE),
            ]);

            return $internshipRequest->load(['orgUnit', 'position', 'period', 'requester']);
        });

        $this->notifyAdminsOfNewRequest($createdRequest);

        return redirect()
            ->route('staff.requests.index')
            ->with('status', 'Permintaan kebutuhan magang berhasil dikirim ke HR / SDM.');
    }

    public function process(Request $request, int $internshipRequest): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);

        DB::transaction(function () use ($request, $internshipRequest): void {
            $item = InternshipRequest::lockForUpdate()->findOrFail($internshipRequest);
            if ($item->status !== 'submitted') {
                throw ValidationException::withMessages(['request' => 'Hanya permintaan berstatus Menunggu SDM yang dapat ditandai diproses.']);
            }
            $item->update(['status' => 'processing']);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'internship_request',
                'resource_id' => $item->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'request.processing',
                'metadata' => json_encode(['status' => 'processing'], JSON_UNESCAPED_UNICODE),
            ]);
        });

        return redirect()->route('staff.requests.index')->with('status', 'Permintaan ditandai sedang diproses SDM.');
    }

    public function publish(Request $request, int $internshipRequest): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);

        $vacancy = DB::transaction(function () use ($request, $internshipRequest): Vacancy {
            $item = InternshipRequest::with(['position', 'period', 'orgUnit'])->lockForUpdate()->findOrFail($internshipRequest);
            if (! in_array($item->status, ['submitted', 'processing'], true)) {
                throw ValidationException::withMessages(['request' => 'Permintaan ini tidak lagi dapat diterbitkan menjadi lowongan.']);
            }

            $program = InternshipProgram::whereNull('archived_at')->orderBy('id')->first();
            if (! $program) {
                $program = InternshipProgram::create([
                    'code' => 'MAGANG',
                    'name' => 'Program Magang PT INKA (Persero)',
                ]);
            }

            $baseSlug = Str::slug($item->position->title);
            $slug = $baseSlug ?: 'posisi-magang-' . $item->id;
            $suffix = 2;
            while (Vacancy::where('slug', $slug)->exists()) {
                $slug = ($baseSlug ?: 'posisi-magang') . '-' . $suffix;
                $suffix++;
            }

            $startsOn = $item->period->opens_at->copy()->toDateString();
            $endsOn = $item->period->closes_at->copy()->toDateString();
            if ($endsOn < $startsOn) {
                $endsOn = $startsOn;
            }

            $vacancy = Vacancy::create([
                'request_id' => $item->id,
                'org_unit_id' => $item->org_unit_id,
                'position_id' => $item->position_id,
                'period_id' => $item->period_id,
                'program_id' => $program->id,
                'slug' => $slug,
                'quota' => $item->requested_count,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'description' => $item->duties,
                'status' => 'published',
                'published_at' => now(),
            ]);

            $criteriaItems = collect(preg_split('/[;\r\n]+/', (string) $item->criteria) ?: [])
                ->map(static fn (string $part): string => trim($part))
                ->filter(static fn (string $part): bool => $part !== '')
                ->values();

            if ($criteriaItems->isEmpty()) {
                VacancyRequirement::create([
                    'vacancy_id' => $vacancy->id,
                    'label' => 'Kriteria peserta',
                    'description' => trim((string) $item->criteria) ?: 'Sesuai ketentuan unit',
                ]);
            } else {
                $defaultLabels = ['Kriteria utama', 'Kualifikasi pendidikan', 'Ketentuan tambahan'];
                foreach ($criteriaItems->take(5) as $idx => $part) {
                    $label = $defaultLabels[$idx] ?? ('Kriteria ' . ($idx + 1));
                    $desc = $part;
                    if (str_contains($part, ':')) {
                        [$maybeLabel, $maybeDesc] = array_map('trim', explode(':', $part, 2));
                        if ($maybeLabel !== '' && mb_strlen($maybeLabel) <= 40 && $maybeDesc !== '') {
                            $label = $maybeLabel;
                            $desc = $maybeDesc;
                        }
                    }

                    VacancyRequirement::create([
                        'vacancy_id' => $vacancy->id,
                        'label' => $label,
                        'description' => $desc,
                    ]);
                }
            }

            $docTypes = DocumentType::whereIn('code', ['identity_card', 'transcript', 'cv'])->get();
            foreach ($docTypes as $docType) {
                VacancyDocumentRequirement::updateOrCreate([
                    'vacancy_id' => $vacancy->id,
                    'document_type_id' => $docType->id,
                ], [
                    'required' => true,
                    'source_allowed' => 'individual',
                ]);
            }

            $item->update(['status' => 'fulfilled']);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'internship_request',
                'resource_id' => $item->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'request.fulfilled',
                'metadata' => json_encode(['vacancy_id' => $vacancy->id, 'slug' => $vacancy->slug], JSON_UNESCAPED_UNICODE),
            ]);

            $vacancy->load('position');

            return $vacancy;
        });

        PortalCache::invalidateVacancyData();

        return redirect()
            ->route('staff.requests.index')
            ->with('status', 'Lowongan "' . ($vacancy->position?->title ?? $vacancy->slug) . '" berhasil diterbitkan ke katalog publik.');
    }

    public function cancel(Request $request, int $internshipRequest): RedirectResponse
    {
        $isAdmin = $this->isAdmin($request);
        $managerUnitIds = $this->managerUnitIds($request);

        DB::transaction(function () use ($request, $internshipRequest, $isAdmin, $managerUnitIds): void {
            $item = InternshipRequest::lockForUpdate()->findOrFail($internshipRequest);
            if (! $isAdmin && ! in_array($item->org_unit_id, $managerUnitIds, true)) {
                abort(403);
            }
            $allowedStatuses = $isAdmin ? ['submitted', 'processing'] : ['submitted'];
            if (! in_array($item->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages(['request' => 'Permintaan pada status ini tidak dapat dibatalkan.']);
            }
            $item->update(['status' => 'cancelled']);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'internship_request',
                'resource_id' => $item->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'request.cancelled',
                'metadata' => json_encode(['status' => 'cancelled'], JSON_UNESCAPED_UNICODE),
            ]);
        });

        return redirect()->route('staff.requests.index')->with('status', 'Permintaan kebutuhan magang telah dibatalkan.');
    }

    public function reopen(Request $request, int $internshipRequest): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);

        DB::transaction(function () use ($request, $internshipRequest): void {
            $item = InternshipRequest::lockForUpdate()->findOrFail($internshipRequest);
            if ($item->status !== 'cancelled') {
                throw ValidationException::withMessages(['request' => 'Hanya permintaan berstatus Dibatalkan yang dapat dibuka kembali.']);
            }
            $item->update(['status' => 'submitted']);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'internship_request',
                'resource_id' => $item->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'request.reopened',
                'metadata' => json_encode(['status' => 'submitted'], JSON_UNESCAPED_UNICODE),
            ]);
        });

        return redirect()->route('staff.requests.index')->with('status', 'Permintaan kebutuhan magang dibuka kembali ke status Menunggu SDM.');
    }

    private function isAdmin(Request $request): bool
    {
        return (bool) DB::selectOne("SELECT recruitment.has_staff_scope(?, 'admin', NULL) AS allowed", [$request->user('web')->id])->allowed;
    }

    private function managerUnitIds(Request $request): array
    {
        return $request->user('web')
            ->activeStaffAssignments()
            ->where('role_code', 'manager')
            ->whereNotNull('org_unit_id')
            ->pluck('org_unit_id')
            ->unique()
            ->values()
            ->all();
    }

    private function generatePositionCode(string $title): string
    {
        $prefix = Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $title) ?: 'MAG', 0, 4));
        do {
            $code = $prefix . '-' . random_int(100, 999);
        } while (InternshipPosition::where('code', $code)->exists());

        return $code;
    }

    private function notifyAdminsOfNewRequest(InternshipRequest $internshipRequest): void
    {
        try {
            $adminEmails = DB::table('recruitment.users as u')
                ->whereNull('u.disabled_at')
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('recruitment.staff_assignments as s')
                        ->whereColumn('s.user_id', 'u.id')
                        ->where('s.role_code', 'admin')
                        ->whereRaw('s.valid_from <= CURRENT_TIMESTAMP AND (s.valid_to IS NULL OR CURRENT_TIMESTAMP < s.valid_to)');
                })
                ->pluck('u.email')
                ->filter()
                ->all();

            if ($adminEmails === []) {
                return;
            }

            $body = implode("\n", [
                'Permintaan kebutuhan magang baru telah diajukan ke HR / SDM.',
                '',
                'Unit: ' . ($internshipRequest->orgUnit?->name ?? '-'),
                'Posisi: ' . ($internshipRequest->position?->title ?? '-'),
                'Jumlah kebutuhan: ' . $internshipRequest->requested_count . ' peserta',
                'Diajukan oleh: ' . ($internshipRequest->requester?->name ?? '-'),
                'Kriteria: ' . $internshipRequest->criteria,
                '',
                'Tinjau permintaan: ' . route('staff.requests.index'),
            ]);

            Mail::raw($body, function ($message) use ($adminEmails, $internshipRequest): void {
                $message->to($adminEmails)
                    ->subject('[Ruang Magang] Permintaan magang baru: ' . ($internshipRequest->position?->title ?? 'Posisi baru'));
            });
        } catch (\Throwable) {
            // Email notification is best-effort and must not block the workflow.
        }
    }
}
