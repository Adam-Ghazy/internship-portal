<?php

namespace App\Http\Controllers;

use App\Models\Recruitment\Vacancy;
use App\Models\Recruitment\VacancyDocumentRequirement;
use App\Models\Recruitment\VacancyRequirement;
use App\Services\PortalCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffVacancyController extends Controller
{
    private const STATUS_TABS = [
        'live' => 'Tayang di landing page',
        'published' => 'Terbit (semua periode)',
        'closed' => 'Ditutup',
        'draft' => 'Draf',
    ];

    public function index(Request $request): View
    {
        $user = $request->user('web');
        $isAdmin = $this->isAdmin($request);
        $unitIds = $user->activeStaffAssignments()
            ->whereNotNull('org_unit_id')
            ->pluck('org_unit_id')
            ->unique()
            ->values()
            ->all();

        abort_unless($isAdmin || $unitIds !== [], 403);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_TABS))],
            'unit' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $selectedStatus = $filters['status'] ?? null;
        $selectedUnit = ($isAdmin && isset($filters['unit'])) ? (int) $filters['unit'] : null;
        $search = trim((string) ($filters['q'] ?? ''));
        $now = now();

        $summaryQuery = DB::table('recruitment.vacancies as v')
            ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id');

        if (! $isAdmin) {
            $summaryQuery->whereIn('v.org_unit_id', $unitIds);
        }

        $summaryRow = $summaryQuery
            ->selectRaw('COUNT(*) as total_all')
            ->selectRaw("COUNT(*) FILTER (WHERE v.status = 'published' AND rp.opens_at <= ? AND rp.closes_at > ?) as live_count", [$now, $now])
            ->selectRaw("COUNT(*) FILTER (WHERE v.status = 'published') as published_count")
            ->selectRaw("COUNT(*) FILTER (WHERE v.status IN ('closed', 'draft', 'archived')) as inactive_count")
            ->selectRaw("COALESCE(SUM(v.quota) FILTER (WHERE v.status = 'published' AND rp.opens_at <= ? AND rp.closes_at > ?), 0) as live_quota", [$now, $now])
            ->first();

        $appCountsSub = DB::table('recruitment.applications')
            ->whereNotIn('stage', ['draft', 'withdrawn'])
            ->selectRaw('vacancy_id, COUNT(*) as applicants_count')
            ->groupBy('vacancy_id');

        $acceptedCountsSub = DB::table('recruitment.applications as a')
            ->join('recruitment.application_reviews as r', 'r.application_id', '=', 'a.id')
            ->where('a.stage', 'decided')
            ->where('r.stage', 'sm')
            ->where('r.status', 'completed')
            ->where('r.outcome', 'accepted')
            ->selectRaw('a.vacancy_id, COUNT(*) as accepted_count')
            ->groupBy('a.vacancy_id');

        $query = DB::table('recruitment.vacancies as v')
            ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
            ->join('recruitment.org_units as u', 'u.id', '=', 'v.org_unit_id')
            ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
            ->leftJoin('recruitment.internship_requests as req', 'req.id', '=', 'v.request_id')
            ->leftJoin('recruitment.users as requester', 'requester.id', '=', 'req.requester_id')
            ->leftJoinSub($appCountsSub, 'ac', 'ac.vacancy_id', '=', 'v.id')
            ->leftJoinSub($acceptedCountsSub, 'acc', 'acc.vacancy_id', '=', 'v.id')
            ->select([
                'v.id',
                'v.slug',
                'v.status',
                'v.quota',
                'v.starts_on',
                'v.ends_on',
                'v.published_at',
                'v.org_unit_id',
                'v.request_id',
                'p.title as position_title',
                'p.code as position_code',
                'u.name as unit_name',
                'rp.title as period_title',
                'rp.opens_at',
                'rp.closes_at',
                'requester.name as requester_name',
            ])
            ->selectRaw('COALESCE(ac.applicants_count, 0) as applicants_count')
            ->selectRaw('COALESCE(acc.accepted_count, 0) as accepted_count');

        if (! $isAdmin) {
            $query->whereIn('v.org_unit_id', $unitIds);
        }

        if ($selectedUnit) {
            $query->where('v.org_unit_id', $selectedUnit);
        }

        if ($selectedStatus === 'live') {
            $query->where('v.status', 'published')
                ->where('rp.opens_at', '<=', $now)
                ->where('rp.closes_at', '>', $now);
        } elseif ($selectedStatus !== null) {
            $query->where('v.status', $selectedStatus);
        }

        if ($search !== '') {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(static function ($q) use ($pattern): void {
                $q->where('p.title', 'ilike', $pattern)
                    ->orWhere('p.code', 'ilike', $pattern)
                    ->orWhere('v.slug', 'ilike', $pattern)
                    ->orWhere('u.name', 'ilike', $pattern);
            });
        }

        $vacancies = $query
            ->orderByRaw("CASE WHEN v.status = 'published' AND rp.opens_at <= ? AND rp.closes_at > ? THEN 0 WHEN v.status = 'published' THEN 1 WHEN v.status = 'draft' THEN 2 ELSE 3 END", [$now, $now])
            ->orderByDesc('v.published_at')
            ->orderByDesc('v.id')
            ->paginate(15)
            ->withQueryString();

        return view('staff.vacancies.index', [
            'vacancies' => $vacancies,
            'isAdmin' => $isAdmin,
            'statusTabs' => self::STATUS_TABS,
            'selectedStatus' => $selectedStatus,
            'selectedUnit' => $selectedUnit,
            'search' => $search,
            'orgUnits' => $isAdmin ? PortalCache::activeOrgUnits() : collect(),
            'summary' => [
                'total_all' => (int) ($summaryRow->total_all ?? 0),
                'live_count' => (int) ($summaryRow->live_count ?? 0),
                'published_count' => (int) ($summaryRow->published_count ?? 0),
                'inactive_count' => (int) ($summaryRow->inactive_count ?? 0),
                'live_quota' => (int) ($summaryRow->live_quota ?? 0),
            ],
        ]);
    }

    public function edit(Request $request, int $vacancy): View
    {
        abort_unless($this->isAdmin($request), 403);

        $vacancyModel = Vacancy::with(['position', 'orgUnit', 'period', 'program', 'requirements', 'documentRequirements'])
            ->findOrFail($vacancy);

        $acceptedCount = $this->acceptedCount($vacancyModel->id);
        $applicantsCount = (int) DB::table('recruitment.applications')
            ->where('vacancy_id', $vacancyModel->id)
            ->whereNotIn('stage', ['draft', 'withdrawn'])
            ->count();

        $documentTypes = PortalCache::activeDocumentTypes();
        $selectedDocIds = $vacancyModel->documentRequirements
            ->where('required', true)
            ->pluck('document_type_id')
            ->all();

        return view('staff.vacancies.edit', [
            'vacancy' => $vacancyModel,
            'acceptedCount' => $acceptedCount,
            'applicantsCount' => $applicantsCount,
            'documentTypes' => $documentTypes,
            'selectedDocIds' => $selectedDocIds,
        ]);
    }

    public function update(Request $request, int $vacancy): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);

        $vacancyModel = Vacancy::with('position')->findOrFail($vacancy);
        $acceptedCount = $this->acceptedCount($vacancyModel->id);
        $minQuota = max(1, $acceptedCount);
        $activeDocTypeIds = PortalCache::activeDocumentTypes()->pluck('id')->all();

        $data = $request->validate([
            'quota' => ['required', 'integer', 'min:' . $minQuota, 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'status' => ['required', Rule::in(['published', 'closed'])],
            'requirements' => ['nullable', 'array', 'max:10'],
            'requirements.*.label' => ['nullable', 'string', 'max:80'],
            'requirements.*.description' => ['nullable', 'string', 'max:500'],
            'document_type_ids' => ['nullable', 'array'],
            'document_type_ids.*' => ['integer', Rule::in($activeDocTypeIds)],
        ], [
            'quota.required' => 'Kuota peserta wajib diisi.',
            'quota.min' => $acceptedCount > 0
                ? "Kuota tidak boleh kurang dari jumlah peserta yang sudah diterima ({$acceptedCount})."
                : 'Kuota peserta minimal 1.',
            'quota.max' => 'Kuota peserta maksimal 100.',
            'starts_on.required' => 'Tanggal mulai pelaksanaan wajib diisi.',
            'ends_on.required' => 'Tanggal selesai pelaksanaan wajib diisi.',
            'ends_on.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'description.required' => 'Deskripsi posisi wajib diisi.',
            'description.min' => 'Deskripsi posisi minimal 10 karakter.',
            'status.in' => 'Status tayang lowongan tidak valid.',
        ]);

        DB::transaction(function () use ($request, $vacancy, $data): void {
            $locked = Vacancy::lockForUpdate()->findOrFail($vacancy);
            $newStatus = $data['status'];

            $locked->update([
                'quota' => (int) $data['quota'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'description' => trim($data['description']),
                'status' => $newStatus,
                'published_at' => $locked->published_at ?? now(),
            ]);

            $cleanRequirements = collect($data['requirements'] ?? [])
                ->map(static fn (array $row): array => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'description' => trim((string) ($row['description'] ?? '')),
                ])
                ->filter(static fn (array $row): bool => $row['label'] !== '' && $row['description'] !== '')
                ->values();

            VacancyRequirement::where('vacancy_id', $locked->id)->delete();
            foreach ($cleanRequirements as $reqRow) {
                VacancyRequirement::create([
                    'vacancy_id' => $locked->id,
                    'label' => $reqRow['label'],
                    'description' => $reqRow['description'],
                ]);
            }

            $selectedDocIds = collect($data['document_type_ids'] ?? [])
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            VacancyDocumentRequirement::where('vacancy_id', $locked->id)
                ->whereNotIn('document_type_id', $selectedDocIds === [] ? [0] : $selectedDocIds)
                ->delete();

            foreach ($selectedDocIds as $docTypeId) {
                VacancyDocumentRequirement::updateOrCreate([
                    'vacancy_id' => $locked->id,
                    'document_type_id' => $docTypeId,
                ], [
                    'required' => true,
                    'source_allowed' => 'individual',
                ]);
            }

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'vacancy',
                'resource_id' => $locked->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'vacancy.updated',
                'metadata' => json_encode([
                    'status' => $newStatus,
                    'quota' => (int) $data['quota'],
                ], JSON_UNESCAPED_UNICODE),
            ]);
        });

        PortalCache::invalidateVacancyData();

        return redirect()
            ->route('staff.vacancies.index')
            ->with('status', 'Perubahan lowongan "' . ($vacancyModel->position?->title ?? $vacancyModel->slug) . '" berhasil disimpan dan disinkronkan ke portal publik.');
    }

    public function publish(Request $request, int $vacancy): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);

        $title = DB::transaction(function () use ($request, $vacancy): string {
            $locked = Vacancy::with('position')->lockForUpdate()->findOrFail($vacancy);
            if ($locked->status === 'published') {
                throw ValidationException::withMessages(['vacancy' => 'Lowongan ini sudah berstatus tayang di portal publik.']);
            }

            $locked->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'vacancy',
                'resource_id' => $locked->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'vacancy.published',
                'metadata' => json_encode(['slug' => $locked->slug], JSON_UNESCAPED_UNICODE),
            ]);

            return $locked->position?->title ?? $locked->slug;
        });

        PortalCache::invalidateVacancyData();

        return back()->with('status', 'Lowongan "' . $title . '" kini tayang kembali di landing page dan katalog publik.');
    }

    public function close(Request $request, int $vacancy): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);

        $title = DB::transaction(function () use ($request, $vacancy): string {
            $locked = Vacancy::with('position')->lockForUpdate()->findOrFail($vacancy);
            if ($locked->status !== 'published') {
                throw ValidationException::withMessages(['vacancy' => 'Hanya lowongan yang sedang tayang yang dapat ditutup.']);
            }

            $locked->update([
                'status' => 'closed',
                'published_at' => $locked->published_at ?? now(),
            ]);

            DB::table('recruitment.audit_events')->insert([
                'resource_type' => 'vacancy',
                'resource_id' => $locked->id,
                'actor_id' => $request->user('web')->id,
                'event_type' => 'vacancy.closed',
                'metadata' => json_encode(['slug' => $locked->slug], JSON_UNESCAPED_UNICODE),
            ]);

            return $locked->position?->title ?? $locked->slug;
        });

        PortalCache::invalidateVacancyData();

        return back()->with('status', 'Lowongan "' . $title . '" telah ditutup dan tidak lagi ditampilkan di landing page publik.');
    }

    private function isAdmin(Request $request): bool
    {
        return (bool) DB::selectOne("SELECT recruitment.has_staff_scope(?, 'admin', NULL) AS allowed", [$request->user('web')->id])->allowed;
    }

    private function acceptedCount(int $vacancyId): int
    {
        return (int) DB::table('recruitment.applications as a')
            ->join('recruitment.application_reviews as r', 'r.application_id', '=', 'a.id')
            ->where('a.vacancy_id', $vacancyId)
            ->where('a.stage', 'decided')
            ->where('r.stage', 'sm')
            ->where('r.status', 'completed')
            ->where('r.outcome', 'accepted')
            ->count();
    }
}
