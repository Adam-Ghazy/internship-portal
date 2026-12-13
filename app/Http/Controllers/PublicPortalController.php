<?php

namespace App\Http\Controllers;

use App\Models\Recruitment\Vacancy;
use App\Services\PortalCache;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicPortalController extends Controller
{
    public function home(): View
    {
        return view('home', PortalCache::homeSummary());
    }

    public function vacancies(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }

        $selectedUnit = trim((string) $request->query('unit', ''));
        $selectedStatus = (string) $request->query('status', 'all');
        if (! in_array($selectedStatus, ['all', 'open', 'closed'], true)) {
            $selectedStatus = 'all';
        }

        $now = now();
        $query = Vacancy::query()
            ->select('recruitment.vacancies.*')
            ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'recruitment.vacancies.period_id')
            ->where('recruitment.vacancies.status', 'published')
            ->with(['position', 'orgUnit', 'period', 'program', 'requirements']);

        if ($selectedUnit !== '') {
            $query->whereHas('orgUnit', static function (Builder $unitQuery) use ($selectedUnit): void {
                $unitQuery->where('code', $selectedUnit);
            });
        }

        if ($selectedStatus === 'open') {
            $query->where('rp.opens_at', '<=', $now)->where('rp.closes_at', '>', $now);
        } elseif ($selectedStatus === 'closed') {
            $query->where('rp.closes_at', '<=', $now);
        }

        if ($search !== '') {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(static function (Builder $searchQuery) use ($pattern): void {
                $searchQuery->where('recruitment.vacancies.description', 'ilike', $pattern)
                    ->orWhereHas('position', static function (Builder $p) use ($pattern): void {
                        $p->where('title', 'ilike', $pattern)
                            ->orWhere('code', 'ilike', $pattern);
                    })
                    ->orWhereHas('orgUnit', static function (Builder $u) use ($pattern): void {
                        $u->where('name', 'ilike', $pattern)
                            ->orWhere('code', 'ilike', $pattern);
                    })
                    ->orWhereHas('requirements', static function (Builder $r) use ($pattern): void {
                        $r->where('description', 'ilike', $pattern)
                            ->orWhere('label', 'ilike', $pattern);
                    });
            });
        }

        $vacancies = $query
            ->orderByRaw('CASE WHEN rp.opens_at <= ? AND rp.closes_at > ? THEN 0 WHEN rp.opens_at > ? THEN 1 ELSE 2 END', [$now, $now, $now])
            ->orderByDesc('recruitment.vacancies.published_at')
            ->orderByDesc('recruitment.vacancies.id')
            ->paginate(12)
            ->withQueryString();

        $catalogStats = PortalCache::catalogStats();

        return view('vacancies.index', [
            'vacancies' => $vacancies,
            'units' => $catalogStats['units'],
            'search' => $search,
            'selectedUnit' => $selectedUnit,
            'selectedStatus' => $selectedStatus,
            'totalCount' => $catalogStats['totalCount'],
            'openCount' => $catalogStats['openCount'],
        ]);
    }

    public function selectionFlow(): View
    {
        return view('selection-flow', PortalCache::selectionFlowSummary());
    }

    public function showVacancy(Request $request, string $slug): View
    {
        $vacancy = Vacancy::where('status', 'published')
            ->where('slug', $slug)
            ->with(['position', 'orgUnit', 'period', 'program', 'requirements', 'documentRequirements.documentType'])
            ->firstOrFail();

        $existingApplication = null;
        $authUser = $request->user('web');
        if ($authUser && ! $authUser->isStaff() && $authUser->applicantProfile) {
            $existingApplication = DB::table('recruitment.applications as a')
                ->leftJoin('recruitment.application_publications as pub', 'pub.application_id', '=', 'a.id')
                ->leftJoin('recruitment.application_reviews as final_rev', 'final_rev.id', '=', 'pub.final_review_id')
                ->where('a.applicant_profile_id', $authUser->applicantProfile->id)
                ->where('a.vacancy_id', $vacancy->id)
                ->select('a.*', 'pub.published_at', 'final_rev.outcome as published_outcome')
                ->first();
        }

        return view('vacancies.show', compact('vacancy', 'existingApplication'));
    }
}
