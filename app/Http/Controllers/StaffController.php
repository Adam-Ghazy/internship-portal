<?php

namespace App\Http\Controllers;

use App\Models\Recruitment\Application;
use App\Models\Recruitment\StaffAssignment;
use App\Services\PortalCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    private const STAGES = [
        'submitted' => 'Menunggu penyaringan',
        'needs_revision' => 'Perlu revisi',
        'administrative_review' => 'Pemeriksaan berkas',
        'manager_review' => 'Review Manager',
        'sm_review' => 'Approval SM',
        'decided' => 'Sudah diputuskan',
        'withdrawn' => 'Ditarik',
    ];

    public function dashboard(Request $request)
    {
        $user = $request->user('web');
        $isAdmin = $this->isAdmin($request);
        $assignments = $user
            ->activeStaffAssignments()
            ->with('orgUnit')
            ->orderBy('role_code')
            ->get();
        $unitIds = $assignments->pluck('org_unit_id')->filter()->unique()->values()->all();
        $stageLabels = $this->actionableStageLabels($assignments, $isAdmin);

        $actionableQuery = $this->actionableApplications($request, $isAdmin);
        $counts = (clone $actionableQuery)
            ->selectRaw('stage, count(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage');

        $pendingApplications = (clone $actionableQuery)
            ->with(['vacancy.position', 'vacancy.orgUnit', 'applicant', 'currentSubmission'])
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $vacancies = collect();
        $totalVacanciesCount = 0;
        $openVacanciesCount = 0;
        $totalQuota = 0;
        $totalApplicants = 0;
        $totalAccepted = 0;

        if ($isAdmin || $unitIds !== []) {
            $now = now();
            $vacancyScope = DB::table('recruitment.vacancies as v')
                ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
                ->where('v.status', 'published');
            if (! $isAdmin) {
                $vacancyScope->whereIn('v.org_unit_id', $unitIds);
            }

            $vacancyAgg = (clone $vacancyScope)
                ->selectRaw('COUNT(*) as total_vacancies')
                ->selectRaw('COUNT(*) FILTER (WHERE rp.opens_at <= ? AND rp.closes_at > ?) as open_vacancies', [$now, $now])
                ->selectRaw('COALESCE(SUM(v.quota) FILTER (WHERE rp.opens_at <= ? AND rp.closes_at > ?), 0) as open_quota', [$now, $now])
                ->selectRaw('COALESCE(SUM(v.quota), 0) as total_quota')
                ->first();

            $totalVacanciesCount = (int) ($vacancyAgg->total_vacancies ?? 0);
            $openVacanciesCount = (int) ($vacancyAgg->open_vacancies ?? 0);
            $totalQuota = (int) ($vacancyAgg->open_quota ?? $vacancyAgg->total_quota ?? 0);

            if ($totalVacanciesCount > 0) {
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

                $totalsSub = DB::table('recruitment.vacancies as v')
                    ->leftJoinSub($appCountsSub, 'ac', 'ac.vacancy_id', '=', 'v.id')
                    ->leftJoinSub($acceptedCountsSub, 'acc', 'acc.vacancy_id', '=', 'v.id')
                    ->where('v.status', 'published');

                if (! $isAdmin) {
                    $totalsSub->whereIn('v.org_unit_id', $unitIds);
                }

                $totalsRow = $totalsSub
                    ->selectRaw('COALESCE(SUM(ac.applicants_count), 0) as total_applicants, COALESCE(SUM(acc.accepted_count), 0) as total_accepted')
                    ->first();

                $totalApplicants = (int) ($totalsRow->total_applicants ?? 0);
                $totalAccepted = (int) ($totalsRow->total_accepted ?? 0);

                $vacanciesQuery = DB::table('recruitment.vacancies as v')
                    ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
                    ->join('recruitment.org_units as u', 'u.id', '=', 'v.org_unit_id')
                    ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
                    ->leftJoinSub($appCountsSub, 'ac', 'ac.vacancy_id', '=', 'v.id')
                    ->leftJoinSub($acceptedCountsSub, 'acc', 'acc.vacancy_id', '=', 'v.id')
                    ->where('v.status', 'published')
                    ->select([
                        'v.id',
                        'v.slug',
                        'v.status',
                        'v.quota',
                        'v.starts_on',
                        'v.ends_on',
                        'p.title as position_title',
                        'u.name as unit_name',
                        'rp.title as period_title',
                        'rp.opens_at',
                        'rp.closes_at',
                    ])
                    ->selectRaw('COALESCE(ac.applicants_count, 0) AS applicants_count')
                    ->selectRaw('COALESCE(acc.accepted_count, 0) AS accepted_count')
                    ->orderByRaw('CASE WHEN rp.opens_at <= ? AND rp.closes_at > ? THEN 0 WHEN rp.opens_at > ? THEN 1 ELSE 2 END', [$now, $now, $now])
                    ->orderByDesc('v.published_at')
                    ->orderByDesc('v.id')
                    ->limit(8);

                if (! $isAdmin) {
                    $vacanciesQuery->whereIn('v.org_unit_id', $unitIds);
                }

                $vacancies = $vacanciesQuery->get();
            }
        }

        $activePeriod = PortalCache::activePeriod();

        $completedReviewsCount = 0;
        $inReviewCount = 0;
        $activeStaffCount = 0;
        $recentReviews = collect();
        $recentEvents = collect();

        if ($isAdmin) {
            $inReviewCount = DB::table('recruitment.applications')
                ->whereIn('stage', ['manager_review', 'sm_review'])
                ->count();

            $activeStaffCount = PortalCache::activeStaffCount();

            $recentEvents = DB::table('recruitment.application_events as e')
                ->join('recruitment.applications as a', 'a.id', '=', 'e.application_id')
                ->join('recruitment.vacancies as v', 'v.id', '=', 'a.vacancy_id')
                ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
                ->leftJoin('recruitment.users as u', 'u.id', '=', 'e.actor_id')
                ->select('e.event_type', 'e.occurred_at', 'a.id as application_id', 'a.public_reference', 'p.title as position_title', 'u.name as actor_name')
                ->orderByDesc('e.occurred_at')
                ->orderByDesc('e.id')
                ->limit(6)
                ->get();
        } else {
            $completedReviewsCount = DB::table('recruitment.application_reviews')
                ->where('assignee_id', $user->id)
                ->where('status', 'completed')
                ->count();

            $recentReviews = DB::table('recruitment.application_reviews as r')
                ->join('recruitment.applications as a', 'a.id', '=', 'r.application_id')
                ->join('recruitment.vacancies as v', 'v.id', '=', 'a.vacancy_id')
                ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
                ->join('recruitment.users as applicant', 'applicant.id', '=', 'a.applicant_user_id')
                ->where('r.assignee_id', $user->id)
                ->where('r.status', 'completed')
                ->select('r.outcome', 'r.acted_at', 'a.id as application_id', 'a.public_reference', 'p.title as position_title', 'applicant.name as candidate_name')
                ->orderByDesc('r.acted_at')
                ->orderByDesc('r.id')
                ->limit(5)
                ->get();
        }

        $roleCodes = $assignments->pluck('role_code')->unique()->values()->all();
        $isManager = in_array('manager', $roleCodes, true);
        $isSmOnly = ! $isAdmin && ! $isManager && in_array('sm', $roleCodes, true);

        $pendingRequestsCount = 0;
        if ($isAdmin) {
            $pendingRequestsCount = DB::table('recruitment.internship_requests')
                ->where('status', 'submitted')
                ->count();
        } elseif ($isManager && $unitIds !== []) {
            $pendingRequestsCount = DB::table('recruitment.internship_requests')
                ->whereIn('org_unit_id', $unitIds)
                ->whereIn('status', ['submitted', 'processing'])
                ->count();
        }

        return view('staff.dashboard', [
            'counts' => $counts,
            'stageLabels' => $stageLabels,
            'isAdmin' => $isAdmin,
            'isManager' => $isManager,
            'isSmOnly' => $isSmOnly,
            'pendingRequestsCount' => $pendingRequestsCount,
            'assignments' => $assignments,
            'pendingApplications' => $pendingApplications,
            'vacancies' => $vacancies,
            'totalVacanciesCount' => $totalVacanciesCount,
            'openVacanciesCount' => $openVacanciesCount,
            'totalApplicants' => $totalApplicants,
            'activePeriod' => $activePeriod,
            'totalQuota' => $totalQuota,
            'totalAccepted' => $totalAccepted,
            'completedReviewsCount' => $completedReviewsCount,
            'inReviewCount' => $inReviewCount,
            'activeStaffCount' => $activeStaffCount,
            'recentReviews' => $recentReviews,
            'recentEvents' => $recentEvents,
        ]);
    }

    public function index(Request $request)
    {
        $isAdmin = $this->isAdmin($request);
        $activeAssignments = $request->user('web')
            ->activeStaffAssignments()
            ->with('orgUnit')
            ->orderBy('role_code')
            ->get();
        $roleCodes = $activeAssignments->pluck('role_code')->unique()->values()->all();
        $isManager = in_array('manager', $roleCodes, true);
        $isSmOnly = ! $isAdmin && ! $isManager && in_array('sm', $roleCodes, true);

        $filterTabs = $isAdmin
            ? [
                'submitted' => 'Menunggu penyaringan',
                'needs_revision' => 'Perlu revisi',
                'manager_review' => 'Review Manager',
                'sm_review' => 'Approval SM',
                'decided' => 'Siap diumumkan',
                'published' => 'Sudah diumumkan',
                'all' => 'Semua lamaran',
            ]
            : [
                'completed' => 'Riwayat selesai',
            ];

        $data = $request->validate([
            'stage' => ['nullable', Rule::in(array_keys($filterTabs))],
            'unit' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $stage = $data['stage'] ?? null;
        $selectedUnit = isset($data['unit']) ? (int) $data['unit'] : null;
        $search = trim((string) ($data['q'] ?? ''));

        if ($isAdmin) {
            if ($stage === null) {
                $query = $this->actionableApplications($request, true);
            } else {
                $query = $this->visibleApplications($request)->where('stage', '<>', 'draft');
                if ($stage === 'decided') {
                    $query->where('stage', 'decided')->whereNotExists(function ($publication) {
                        $publication->selectRaw('1')
                            ->from('recruitment.application_publications as p')
                            ->whereColumn('p.application_id', 'recruitment.applications.id');
                    });
                } elseif ($stage === 'published') {
                    $query->where('stage', 'decided')->whereExists(function ($publication) {
                        $publication->selectRaw('1')
                            ->from('recruitment.application_publications as p')
                            ->whereColumn('p.application_id', 'recruitment.applications.id');
                    });
                } elseif ($stage !== 'all') {
                    $query->where('stage', $stage);
                }
            }

            if ($selectedUnit) {
                $query->whereHas('vacancy', fn (Builder $v) => $v->where('org_unit_id', $selectedUnit));
            }
        } else {
            if ($stage === 'completed') {
                $query = $this->visibleApplications($request)->whereHas('reviews', function (Builder $review) use ($request): void {
                    $review->where('assignee_id', $request->user()->id)
                        ->where('status', 'completed');
                });
            } else {
                $query = $this->actionableApplications($request, false);
            }
        }

        if ($search !== '') {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(function (Builder $q) use ($pattern): void {
                $q->where('public_reference', 'ilike', $pattern)
                    ->orWhereHas('applicant', fn (Builder $u) => $u->where('name', 'ilike', $pattern)->orWhere('email', 'ilike', $pattern))
                    ->orWhereHas('vacancy.position', fn (Builder $p) => $p->where('title', 'ilike', $pattern));
            });
        }

        $applications = $query->with(['vacancy.position', 'vacancy.orgUnit', 'applicant', 'currentSubmission'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $applicationIds = $applications->pluck('id')->all();
        $publishedIds = $applicationIds !== []
            ? DB::table('recruitment.application_publications')
                ->whereIn('application_id', $applicationIds)
                ->pluck('application_id')
                ->flip()
                ->all()
            : [];

        $submittedUnitIds = $isAdmin
            ? $applications
                ->filter(fn (Application $item): bool => $item->stage === 'submitted')
                ->pluck('vacancy.org_unit_id')
                ->filter()
                ->unique()
                ->values()
                ->all()
            : [];

        $assignments = ($isAdmin && $submittedUnitIds !== [])
            ? $this->eligibleAssignments()->whereIn('org_unit_id', $submittedUnitIds)
                ->with('user')->get()->groupBy('org_unit_id')
            : collect();

        $orgUnits = $isAdmin
            ? PortalCache::activeOrgUnits()
            : collect();

        $stageLabels = self::STAGES;
        $stageLabels['decided'] = 'Siap diumumkan';

        return view('staff.index', compact(
            'applications',
            'assignments',
            'activeAssignments',
            'isAdmin',
            'isManager',
            'isSmOnly',
            'stage',
            'filterTabs',
            'stageLabels',
            'publishedIds',
            'orgUnits',
            'selectedUnit',
            'search'
        ));
    }

    public function show(Request $request, int $application)
    {
        $application = $this->visibleApplications($request)->with([
            'vacancy.position', 'vacancy.orgUnit', 'applicant', 'currentSubmission',
        ])->findOrFail($application);
        $submission = $application->currentSubmission;
        $documents = $this->documents($application)->get();
        $reviews = DB::table('recruitment.application_reviews as r')
            ->join('recruitment.users as u', 'u.id', '=', 'r.assignee_id')
            ->where('r.application_id', $application->id)->select('r.*', 'u.name as reviewer_name')->orderBy('r.id')->get();
        $events = DB::table('recruitment.application_events as e')
            ->leftJoin('recruitment.users as u', 'u.id', '=', 'e.actor_id')
            ->where('e.application_id', $application->id)->select('e.*', 'u.name as actor_name')
            ->orderBy('e.occurred_at')->orderBy('e.id')->get()
            ->map(function ($event) {
                $event->meta = is_string($event->metadata) ? (json_decode($event->metadata, true) ?: []) : (array) ($event->metadata ?? []);

                return $event;
            });

        $staffNotes = collect();
        foreach ($events as $event) {
            $noteText = trim((string) ($event->meta['note'] ?? ''));
            if ($noteText !== '' && in_array($event->event_type, ['review.assigned', 'revision.requested', 'staff.note'], true)) {
                $staffNotes->push((object) [
                    'author' => $event->actor_name ?? 'Staf',
                    'role' => $event->meta['role'] ?? (in_array($event->event_type, ['review.assigned', 'revision.requested'], true) ? 'Admin / HR' : 'Staf'),
                    'context' => match ($event->event_type) {
                        'review.assigned' => 'Catatan penyaringan SDM',
                        'revision.requested' => 'Alasan permintaan revisi',
                        default => 'Catatan internal',
                    },
                    'body' => $noteText,
                    'timestamp' => $event->occurred_at,
                ]);
            }
        }
        foreach ($reviews as $rev) {
            if ($rev->status === 'completed' && filled($rev->note_internal)) {
                $staffNotes->push((object) [
                    'author' => $rev->reviewer_name ?? 'Peninjau',
                    'role' => $rev->stage === 'manager' ? 'Manager' : 'Senior Manager',
                    'context' => $rev->stage === 'manager' ? 'Catatan rekomendasi Manager' : 'Catatan approval Senior Manager',
                    'body' => $rev->note_internal,
                    'timestamp' => $rev->acted_at ?? $rev->created_at,
                ]);
            }
        }
        $staffNotes = $staffNotes->sortBy('timestamp')->values();

        $managerReview = $reviews
            ->filter(fn ($rev) => $rev->stage === 'manager' && $rev->status === 'completed' && (int) $rev->based_on_submission_id === (int) $application->current_submission_id)
            ->last()
            ?? $reviews->filter(fn ($rev) => $rev->stage === 'manager' && $rev->status === 'completed')->last();

        $finalSmReview = $reviews
            ->filter(fn ($rev) => $rev->stage === 'sm' && $rev->status === 'completed')
            ->last();

        $openRevision = $application->stage === 'needs_revision'
            ? DB::table('recruitment.application_revision_requests')
                ->where('application_id', $application->id)
                ->where('status', 'open')
                ->first()
            : null;

        $pendingReview = $this->pendingForActor($application->reviews()->getQuery(), $request)->first();
        $publication = DB::table('recruitment.application_publications')->where('application_id', $application->id)->first();
        $isAdmin = $this->isAdmin($request);
        $roleCodes = $request->user('web')->activeStaffAssignments()->pluck('role_code')->unique()->values()->all();
        $isSmOnly = ! $isAdmin && ! in_array('manager', $roleCodes, true) && in_array('sm', $roleCodes, true);
        $assignments = $isAdmin ? $this->eligibleAssignments()->where('org_unit_id', $application->vacancy->org_unit_id)
            ->with('user')->get()->groupBy('org_unit_id') : collect();

        $stageLabels = self::STAGES;
        if ($publication) {
            $stageLabels['decided'] = 'Sudah diumumkan';
        } elseif ($application->stage === 'decided') {
            $stageLabels['decided'] = 'Siap diumumkan';
        }

        return view('staff.show', compact(
            'application',
            'submission',
            'documents',
            'reviews',
            'events',
            'staffNotes',
            'managerReview',
            'finalSmReview',
            'openRevision',
            'pendingReview',
            'publication',
            'isAdmin',
            'isSmOnly',
            'assignments',
            'stageLabels'
        ));
    }

    public function assign(Request $request, int $application)
    {
        abort_unless($this->isAdmin($request), 403);
        $data = $request->validate([
            'manager_assignment_id' => ['required', 'integer'],
            'sm_assignment_id' => ['required', 'integer', 'different:manager_assignment_id'],
            'screening_note' => ['nullable', 'string', 'max:5000'],
        ], [
            'manager_assignment_id.required' => 'Pilih Manager penilai.',
            'sm_assignment_id.required' => 'Pilih Senior Manager pemberi approval.',
            'integer' => 'Penugasan peninjau tidak valid.',
            'different' => 'Manager dan Senior Manager harus orang yang berbeda.',
            'screening_note.max' => 'Catatan administrasi maksimal 5.000 karakter.',
        ]);

        $screeningNote = trim((string) ($data['screening_note'] ?? ''));

        $forwardContext = DB::transaction(function () use ($request, $application, $data, $screeningNote): array {
            $application = $this->lockApplication($request, $application);
            if ($application->stage !== 'submitted' || ! $application->current_submission_id) {
                throw ValidationException::withMessages(['assignment' => 'Lamaran tidak lagi menunggu penyaringan. Muat ulang daftar.']);
            }
            $selected = [];
            foreach (['manager', 'sm'] as $role) {
                $selected[$role] = $this->eligibleAssignments()->whereKey($data[$role.'_assignment_id'])
                    ->where('role_code', $role)->where('org_unit_id', $application->vacancy->org_unit_id)
                    ->with('user')
                    ->sharedLock()->first();
                if (! $selected[$role]) {
                    throw ValidationException::withMessages([$role.'_assignment_id' => 'Pilih peninjau dengan penugasan aktif di unit lamaran ini.']);
                }
            }
            if ($selected['manager']->user_id === $selected['sm']->user_id) {
                throw ValidationException::withMessages(['sm_assignment_id' => 'Manager dan Senior Manager harus orang yang berbeda.']);
            }
            foreach ($selected as $role => $assignment) {
                $nextRev = (int) DB::table('recruitment.application_reviews')
                    ->where('application_id', $application->id)
                    ->where('stage', $role)
                    ->max('revision_no') + 1;

                DB::table('recruitment.application_reviews')->insert([
                    'application_id' => $application->id, 'vacancy_id' => $application->vacancy_id,
                    'org_unit_id' => $application->vacancy->org_unit_id, 'stage' => $role,
                    'assignee_id' => $assignment->user_id, 'staff_assignment_id' => $assignment->id,
                    'revision_no' => $nextRev, 'status' => $role === 'manager' ? 'pending' : 'blocked',
                    'based_on_submission_id' => $application->current_submission_id,
                    'assigned_by' => $request->user()->id,
                ]);
            }
            DB::table('recruitment.applications')->where('id', $application->id)
                ->update(['stage' => 'manager_review', 'updated_at' => now()]);

            $metadata = [
                'role' => 'Admin / HR',
                'manager_name' => $selected['manager']->user?->name,
                'sm_name' => $selected['sm']->user?->name,
            ];
            if ($screeningNote !== '') {
                $metadata['note'] = $screeningNote;
            }

            DB::table('recruitment.application_events')->insert([
                'application_id' => $application->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'review.assigned',
                'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
            ]);

            $application->load(['vacancy.position', 'vacancy.orgUnit', 'applicant']);

            return [
                'application' => $application,
                'manager' => $selected['manager']->user,
            ];
        });

        $this->notifyForwardToManager($forwardContext['application'], $forwardContext['manager'], $request->user('web')->name, $screeningNote);

        return redirect()->route('staff.show', $application)->with('status', 'Lolos administrasi. Lamaran telah diteruskan ke Manager untuk penilaian.');
    }

    public function requestRevision(Request $request, int $application)
    {
        abort_unless($this->isAdmin($request), 403);
        $data = $request->validate([
            'revision_reason' => ['required', 'string', 'min:10', 'max:2000'],
            'due_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ], [
            'revision_reason.required' => 'Tuliskan alasan atau instruksi perbaikan untuk pelamar.',
            'revision_reason.min' => 'Alasan perbaikan minimal 10 karakter agar jelas bagi pelamar.',
            'revision_reason.max' => 'Alasan perbaikan maksimal 2.000 karakter.',
            'due_days.integer' => 'Batas waktu perbaikan tidak valid.',
            'due_days.min' => 'Batas waktu perbaikan minimal 1 hari.',
            'due_days.max' => 'Batas waktu perbaikan maksimal 30 hari.',
        ]);

        $reason = trim($data['revision_reason']);
        $dueDays = (int) ($data['due_days'] ?? 7);

        $context = DB::transaction(function () use ($request, $application, $reason, $dueDays): array {
            $target = $this->lockApplication($request, $application);
            if ($target->stage !== 'submitted' || ! $target->current_submission_id) {
                throw ValidationException::withMessages(['revision_reason' => 'Permintaan revisi hanya dapat dilakukan pada lamaran yang menunggu penyaringan administrasi.']);
            }

            $now = now();
            $dueAt = $now->copy()->addDays($dueDays);

            DB::table('recruitment.application_revision_requests')
                ->where('application_id', $target->id)
                ->where('status', 'open')
                ->update(['status' => 'cancelled', 'cancelled_at' => $now]);

            DB::table('recruitment.application_revision_requests')->insert([
                'application_id' => $target->id,
                'requested_by' => $request->user()->id,
                'fields_requested' => json_encode(['profile', 'documents'], JSON_THROW_ON_ERROR),
                'reason' => $reason,
                'created_at' => $now,
                'due_at' => $dueAt,
                'status' => 'open',
            ]);

            DB::table('recruitment.applications')
                ->where('id', $target->id)
                ->update(['stage' => 'needs_revision', 'updated_at' => $now]);

            DB::table('recruitment.application_events')->insert([
                'application_id' => $target->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'revision.requested',
                'metadata' => json_encode([
                    'role' => 'Admin / HR',
                    'note' => $reason,
                    'due_at' => $dueAt->toIso8601String(),
                ], JSON_UNESCAPED_UNICODE),
            ]);

            $target->load(['vacancy.position', 'applicant']);

            return ['application' => $target, 'due_at' => $dueAt];
        });

        $this->notifyApplicantOfRevision($context['application'], $reason, $context['due_at']);

        return redirect()->route('staff.show', $application)->with('status', 'Permintaan revisi telah dikirim ke pelamar. Status lamaran kini Perlu revisi.');
    }

    public function review(Request $request, int $application)
    {
        $completedStage = null;
        $outcomeValue = null;
        $noteValue = '';

        $this->databaseAction(function () use ($request, $application, &$completedStage, &$outcomeValue, &$noteValue) {
            $application = $this->lockApplication($request, $application);
            $review = $this->pendingForActor($application->reviews()->getQuery(), $request)->lockForUpdate()->first();
            if (! $review) {
                throw ValidationException::withMessages(['review' => 'Tidak ada penilaian aktif untuk Anda. Muat ulang halaman.']);
            }
            $outcomes = $review->stage === 'manager' ? ['recommended', 'not_recommended'] : ['accepted', 'rejected'];
            $data = $request->validate([
                'outcome' => ['required', Rule::in($outcomes)],
                'note_internal' => ['required', 'string', 'max:5000'],
            ], [
                'outcome.required' => 'Pilih hasil penilaian.', 'outcome.in' => 'Hasil penilaian tidak sesuai peran Anda.',
                'note_internal.required' => 'Catatan internal wajib diisi.',
                'note_internal.string' => 'Catatan harus berupa teks.', 'note_internal.max' => 'Catatan maksimal 5.000 karakter.',
            ]);
            $completedStage = $review->stage;
            $outcomeValue = $data['outcome'];
            $noteValue = trim($data['note_internal']);

            DB::select('SELECT recruitment.complete_review(?, ?, ?, ?)', [
                $review->id, $request->user()->id, $data['outcome'], $noteValue,
            ]);
        });

        if ($completedStage === 'manager') {
            $this->notifyForwardToSm($application, $request->user('web')->name, (string) $outcomeValue, $noteValue);
            $message = 'Rekomendasi tersimpan dan telah diteruskan ke Senior Manager untuk approval.';
        } else {
            $this->notifyAdminsOfSmDecision($application, $request->user('web')->name, (string) $outcomeValue, $noteValue);
            $message = 'Keputusan approval Senior Manager berhasil disimpan. Menunggu publikasi oleh SDM.';
        }

        return redirect()->route('staff.show', $application)->with('status', $message);
    }

    public function addNote(Request $request, int $application)
    {
        $data = $request->validate([
            'staff_note' => ['required', 'string', 'min:2', 'max:5000'],
        ], [
            'staff_note.required' => 'Isi catatan internal terlebih dahulu.',
            'staff_note.min' => 'Catatan internal minimal 2 karakter.',
            'staff_note.max' => 'Catatan internal maksimal 5.000 karakter.',
        ]);

        $target = $this->visibleApplications($request)->findOrFail($application);
        $user = $request->user('web');
        $roleLabel = $this->isAdmin($request)
            ? 'Admin / HR'
            : ($user->hasRole('sm') && ! $user->hasRole('manager') ? 'Senior Manager' : 'Manager');

        DB::table('recruitment.application_events')->insert([
            'application_id' => $target->id,
            'actor_id' => $user->id,
            'event_type' => 'staff.note',
            'metadata' => json_encode([
                'note' => trim($data['staff_note']),
                'role' => $roleLabel,
            ], JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->route('staff.show', $target->id)->with('status', 'Catatan internal berhasil ditambahkan.');
    }

    public function publish(Request $request, int $application)
    {
        abort_unless($this->isAdmin($request), 403);
        $data = $request->validate(['public_message' => ['required', 'string', 'min:10', 'max:5000']], [
            'public_message.required' => 'Pesan keputusan wajib diisi.', 'public_message.string' => 'Pesan keputusan harus berupa teks.',
            'public_message.min' => 'Pesan keputusan minimal 10 karakter.', 'public_message.max' => 'Pesan keputusan maksimal 5.000 karakter.',
        ]);
        $this->databaseAction(function () use ($request, $application, $data) {
            $application = $this->lockApplication($request, $application);
            if ($application->stage !== 'decided') {
                throw ValidationException::withMessages(['public_message' => 'Approval Senior Manager belum selesai. Publikasi belum dapat dilakukan.']);
            }
            DB::select('SELECT recruitment.publish_decision(?, ?, ?)', [$application->id, $request->user()->id, trim($data['public_message'])]);
        });

        return redirect()->route('staff.show', $application)->with('status', 'Keputusan berhasil dipublikasikan kepada pelamar.');
    }

    public function download(Request $request, int $application, int $document)
    {
        $application = $this->visibleApplications($request)->findOrFail($application);
        $file = $this->documents($application)->where('d.id', $document)->first();
        abort_unless($file && $file->scan_status === 'clean', 404);
        abort_unless(Storage::disk($file->disk)->exists($file->object_key), 404);

        return Storage::disk($file->disk)->download($file->object_key, basename($file->object_key), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    private function actionableApplications(Request $request, bool $isAdmin): Builder
    {
        return $this->visibleApplications($request)->where(function (Builder $query) use ($request, $isAdmin) {
            if ($isAdmin) {
                $query->where('stage', 'submitted')
                    ->orWhere(function (Builder $decided) {
                        $decided->where('stage', 'decided')->whereNotExists(function ($publication) {
                            $publication->selectRaw('1')
                                ->from('recruitment.application_publications as p')
                                ->whereColumn('p.application_id', 'recruitment.applications.id');
                        });
                    })
                    ->orWhereHas('reviews', fn (Builder $review) => $this->pendingForActor($review, $request));
            } else {
                $query->whereHas('reviews', fn (Builder $review) => $this->pendingForActor($review, $request));
            }
        });
    }

    private function actionableStageLabels($activeAssignments, bool $isAdmin): array
    {
        $roles = $activeAssignments->pluck('role_code')->all();
        $labels = self::STAGES;
        $labels['decided'] = 'Siap diumumkan';

        return array_filter($labels, fn (string $label, string $stage): bool => match ($stage) {
            'submitted', 'decided' => $isAdmin,
            'manager_review' => in_array('manager', $roles, true),
            'sm_review' => in_array('sm', $roles, true),
            default => false,
        }, ARRAY_FILTER_USE_BOTH);
    }

    private function isAdmin(Request $request): bool
    {
        return (bool) DB::selectOne("SELECT recruitment.has_staff_scope(?, 'admin', NULL) AS allowed", [$request->user()->id])->allowed;
    }

    private function visibleApplications(Request $request): Builder
    {
        $query = Application::query();
        if (! $this->isAdmin($request)) {
            $query->whereHas('vacancy', fn (Builder $vacancy) => $vacancy->whereRaw(
                "(recruitment.has_staff_scope(?, 'manager', org_unit_id) OR recruitment.has_staff_scope(?, 'sm', org_unit_id))",
                [$request->user()->id, $request->user()->id]
            ))->whereHas('reviews', fn (Builder $review) => $review->where('assignee_id', $request->user()->id)
                ->whereRaw('recruitment.has_staff_scope(?, stage, org_unit_id)', [$request->user()->id]));
        }

        return $query;
    }

    private function pendingForActor(Builder $query, Request $request): Builder
    {
        return $query->where('assignee_id', $request->user()->id)->where('status', 'pending')
            ->whereRaw('recruitment.has_staff_scope(?, recruitment.application_reviews.stage, recruitment.application_reviews.org_unit_id)', [$request->user()->id])
            ->whereExists(function ($assignment) {
                $assignment->selectRaw('1')->from('recruitment.staff_assignments as s')
                    ->whereColumn('s.id', 'recruitment.application_reviews.staff_assignment_id')
                    ->whereRaw('s.valid_from <= CURRENT_TIMESTAMP AND (s.valid_to IS NULL OR CURRENT_TIMESTAMP < s.valid_to)');
            })->whereExists(function ($application) {
                $application->selectRaw('1')->from('recruitment.applications as a')
                    ->whereColumn('a.id', 'recruitment.application_reviews.application_id')
                    ->whereColumn('a.current_submission_id', 'recruitment.application_reviews.based_on_submission_id')
                    ->whereRaw("a.stage = CASE recruitment.application_reviews.stage WHEN 'manager' THEN 'manager_review' ELSE 'sm_review' END");
            });
    }

    private function eligibleAssignments(): Builder
    {
        return StaffAssignment::query()->whereIn('role_code', ['manager', 'sm'])
            ->whereRaw('valid_from <= CURRENT_TIMESTAMP AND (valid_to IS NULL OR CURRENT_TIMESTAMP < valid_to)')
            ->whereRaw('recruitment.has_staff_scope(user_id, role_code, org_unit_id)');
    }

    private function lockApplication(Request $request, int $id): Application
    {
        $application = $this->visibleApplications($request)->findOrFail($id);
        // Match complete_review/publish_decision: vacancy, application, then review.
        $vacancy = $application->vacancy()->lockForUpdate()->firstOrFail();
        $application = $this->visibleApplications($request)->lockForUpdate()->findOrFail($id);
        $application->setRelation('vacancy', $vacancy);

        return $application;
    }

    private function documents(Application $application)
    {
        return DB::table('recruitment.application_documents as d')
            ->join('recruitment.stored_files as f', 'f.id', '=', 'd.stored_file_id')
            ->join('recruitment.document_types as t', 't.id', '=', 'd.document_type_id')
            ->where('d.submission_id', $application->current_submission_id)
            ->select('d.id', 't.label', 'f.disk', 'f.object_key', 'f.byte_size', 'f.mime', 'f.scan_status');
    }

    private function databaseAction(callable $action): void
    {
        try {
            DB::transaction($action);
        } catch (QueryException $exception) {
            // Translate only known business rejections; unexpected SQL failures remain visible to error reporting.
            $messages = [
                'quota exhausted' => 'Kuota posisi sudah penuh. Lamaran tidak dapat diterima.',
                'reviewer authorization denied' => 'Penugasan review Anda tidak lagi aktif.',
                'invalid review state' => 'Review sudah berubah. Muat ulang halaman sebelum melanjutkan.',
                'invalid manager transition' => 'Lamaran tidak lagi berada pada tahap review manager.',
                'Manager before SM required' => 'Review manager harus selesai sebelum keputusan SM.',
            ];
            foreach ($messages as $databaseMessage => $message) {
                if (str_contains($exception->getMessage(), $databaseMessage)) {
                    throw ValidationException::withMessages(['review' => $message]);
                }
            }
            throw $exception;
        }
    }

    private function notifyApplicantOfRevision(Application $application, string $reason, $dueAt): void
    {
        try {
            $email = $application->applicant?->email;
            if (! $email) {
                return;
            }
            $lines = [
                'Tim SDM meminta perbaikan pada lamaran magang Anda.',
                '',
                'Posisi: ' . ($application->vacancy?->position?->title ?? '-'),
                'Referensi: ' . ($application->public_reference ?? '-'),
                'Catatan perbaikan: ' . $reason,
                'Batas waktu perbaikan: ' . $dueAt->locale('id')->translatedFormat('d M Y, H:i'),
                '',
                'Perbarui lamaran Anda di: ' . route('applications.index'),
            ];
            Mail::raw(implode("\n", $lines), function ($message) use ($email, $application): void {
                $message->to($email)
                    ->subject('[Ruang Magang] Permintaan perbaikan berkas (' . ($application->public_reference ?? 'Lamaran') . ')');
            });
        } catch (\Throwable) {
            // Best-effort notification.
        }
    }

    private function notifyForwardToManager(Application $application, $manager, string $actorName, string $screeningNote): void
    {
        try {
            if (! $manager?->email) {
                return;
            }
            $lines = [
                'Kandidat telah lolos seleksi administrasi oleh SDM (' . $actorName . ') dan diteruskan kepada Anda untuk penilaian & rekomendasi.',
                '',
                'Kandidat: ' . ($application->applicant?->name ?? '-'),
                'Posisi: ' . ($application->vacancy?->position?->title ?? '-'),
                'Unit: ' . ($application->vacancy?->orgUnit?->name ?? '-'),
                'Referensi: ' . ($application->public_reference ?? '-'),
            ];
            if ($screeningNote !== '') {
                $lines[] = 'Catatan SDM: ' . $screeningNote;
            }
            $lines[] = '';
            $lines[] = 'Tinjau kandidat: ' . route('staff.show', $application->id);

            Mail::raw(implode("\n", $lines), function ($message) use ($manager, $application): void {
                $message->to($manager->email)
                    ->subject('[Ruang Magang] Lolos administrasi — perlu penilaian Manager (' . ($application->public_reference ?? 'Lamaran') . ')');
            });
        } catch (\Throwable) {
            // Best-effort notification.
        }
    }

    private function notifyForwardToSm(int $applicationId, string $managerName, string $outcome, string $note): void
    {
        try {
            $smReview = DB::table('recruitment.application_reviews as r')
                ->join('recruitment.users as u', 'u.id', '=', 'r.assignee_id')
                ->join('recruitment.applications as a', 'a.id', '=', 'r.application_id')
                ->join('recruitment.users as applicant', 'applicant.id', '=', 'a.applicant_user_id')
                ->join('recruitment.vacancies as v', 'v.id', '=', 'a.vacancy_id')
                ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
                ->where('r.application_id', $applicationId)
                ->where('r.stage', 'sm')
                ->where('r.status', 'pending')
                ->select('u.email', 'applicant.name as candidate_name', 'p.title as position_title', 'a.public_reference')
                ->first();

            if (! $smReview?->email) {
                return;
            }

            $outcomeLabel = $outcome === 'recommended' ? 'Direkomendasikan' : 'Tidak direkomendasikan';
            $body = implode("\n", [
                'Manager (' . $managerName . ') telah meneruskan hasil penilaian dan meminta approval Senior Manager.',
                '',
                'Kandidat: ' . $smReview->candidate_name,
                'Posisi: ' . $smReview->position_title,
                'Referensi: ' . ($smReview->public_reference ?? '-'),
                'Rekomendasi Manager: ' . $outcomeLabel,
                'Catatan Manager: ' . $note,
                '',
                'Buka halaman approval: ' . route('staff.show', $applicationId),
            ]);

            Mail::raw($body, function ($message) use ($smReview): void {
                $message->to($smReview->email)
                    ->subject('[Ruang Magang] Permintaan approval SM — ' . $smReview->candidate_name);
            });
        } catch (\Throwable) {
            // Best-effort notification.
        }
    }

    private function notifyAdminsOfSmDecision(int $applicationId, string $smName, string $outcome, string $note): void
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

            $info = DB::table('recruitment.applications as a')
                ->join('recruitment.users as applicant', 'applicant.id', '=', 'a.applicant_user_id')
                ->join('recruitment.vacancies as v', 'v.id', '=', 'a.vacancy_id')
                ->join('recruitment.internship_positions as p', 'p.id', '=', 'v.position_id')
                ->where('a.id', $applicationId)
                ->select('applicant.name as candidate_name', 'p.title as position_title', 'a.public_reference')
                ->first();

            $outcomeLabel = $outcome === 'accepted' ? 'Disetujui (Diterima)' : 'Ditolak (Tidak diterima)';
            $body = implode("\n", [
                'Senior Manager (' . $smName . ') telah memberikan keputusan approval akhir.',
                '',
                'Kandidat: ' . ($info?->candidate_name ?? '-'),
                'Posisi: ' . ($info?->position_title ?? '-'),
                'Referensi: ' . ($info?->public_reference ?? '-'),
                'Keputusan SM: ' . $outcomeLabel,
                'Catatan SM: ' . $note,
                '',
                'Publikasikan keputusan kepada pelamar: ' . route('staff.show', $applicationId),
            ]);

            Mail::raw($body, function ($message) use ($adminEmails, $info): void {
                $message->to($adminEmails)
                    ->subject('[Ruang Magang] Keputusan approval SM siap diumumkan — ' . ($info?->candidate_name ?? 'Lamaran'));
            });
        } catch (\Throwable) {
            // Best-effort notification.
        }
    }
}
