<?php

namespace App\Services;

use App\Models\Recruitment\DocumentType;
use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentPeriod;
use App\Models\Recruitment\Vacancy;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Layanan cache terpusat untuk data referensi dan ringkasan publik yang jarang berubah.
 *
 * Prinsip keamanan data:
 * - Hanya menyimpan data referensi & statistik publik/agregat (bukan data sensitif per-pelamar atau status lamaran real-time).
 * - Selalu memiliki TTL moderat dan invalidasi eksplisit saat terjadi mutasi.
 * - Tahan terhadap kegagalan cache store (fallback otomatis ke DB agar web tetap stabil).
 */
final class PortalCache
{
    private const KEY_ORG_UNITS = 'portal:v1:org_units:active';
    private const KEY_INSTITUTIONS = 'portal:v1:institutions:active';
    private const KEY_DOCUMENT_TYPES = 'portal:v1:document_types:active';
    private const KEY_ACTIVE_PERIOD = 'portal:v1:period:active';
    private const KEY_HOME_SUMMARY = 'portal:v1:public:home_summary';
    private const KEY_CATALOG_STATS = 'portal:v1:public:catalog_stats';
    private const KEY_SELECTION_FLOW = 'portal:v1:public:selection_flow';
    private const KEY_ACTIVE_STAFF_COUNT = 'portal:v1:staff:active_count';

    public static function activeOrgUnits(): Collection
    {
        return self::remember(self::KEY_ORG_UNITS, 1800, static function (): Collection {
            return OrgUnit::whereNull('archived_at')
                ->orderBy('name')
                ->get();
        });
    }

    public static function activeInstitutions(): Collection
    {
        return self::remember(self::KEY_INSTITUTIONS, 1800, static function (): Collection {
            return DB::table('recruitment.institutions')
                ->whereNull('archived_at')
                ->orderBy('name')
                ->get();
        });
    }

    public static function activeDocumentTypes(): Collection
    {
        return self::remember(self::KEY_DOCUMENT_TYPES, 1800, static function (): Collection {
            return DocumentType::whereNull('archived_at')
                ->orderBy('id')
                ->get();
        });
    }

    public static function activePeriod(): ?RecruitmentPeriod
    {
        return self::remember(self::KEY_ACTIVE_PERIOD, 600, static function (): ?RecruitmentPeriod {
            return RecruitmentPeriod::query()
                ->where('closes_at', '>', now())
                ->orderBy('opens_at')
                ->first()
                ?? RecruitmentPeriod::query()->orderByDesc('closes_at')->first();
        });
    }

    /**
     * Ringkasan untuk halaman utama (maksimal 6 lowongan terbaru + angka statistik agregat SQL).
     *
     * @return array{
     *   vacancies: Collection<int, Vacancy>,
     *   totalPublishedCount: int,
     *   openVacanciesCount: int,
     *   activeUnitsCount: int,
     *   totalQuota: int
     * }
     */
    public static function homeSummary(): array
    {
        return self::remember(self::KEY_HOME_SUMMARY, 300, static function (): array {
            $now = now();

            $stats = DB::table('recruitment.vacancies as v')
                ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
                ->where('v.status', 'published')
                ->selectRaw('COUNT(*) as total_published')
                ->selectRaw('COUNT(*) FILTER (WHERE rp.opens_at <= ? AND rp.closes_at > ?) as open_count', [$now, $now])
                ->selectRaw('COALESCE(SUM(v.quota) FILTER (WHERE rp.opens_at <= ? AND rp.closes_at > ?), 0) as open_quota', [$now, $now])
                ->selectRaw('COUNT(DISTINCT v.org_unit_id) FILTER (WHERE rp.opens_at <= ? AND rp.closes_at > ?) as open_units', [$now, $now])
                ->first();

            // Prioritaskan lowongan yang sedang dibuka, lalu segera dibuka, lalu ditutup; urutkan dari publikasi terbaru (maks. 6 kartu).
            $vacancies = Vacancy::query()
                ->select('recruitment.vacancies.*')
                ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'recruitment.vacancies.period_id')
                ->where('recruitment.vacancies.status', 'published')
                ->with(['position', 'orgUnit', 'period', 'program', 'requirements'])
                ->orderByRaw('CASE WHEN rp.opens_at <= ? AND rp.closes_at > ? THEN 0 WHEN rp.opens_at > ? THEN 1 ELSE 2 END', [$now, $now, $now])
                ->orderByDesc('recruitment.vacancies.published_at')
                ->orderByDesc('recruitment.vacancies.id')
                ->limit(6)
                ->get();

            return [
                'vacancies' => $vacancies,
                'totalPublishedCount' => (int) ($stats->total_published ?? 0),
                'openVacanciesCount' => (int) ($stats->open_count ?? 0),
                'activeUnitsCount' => (int) ($stats->open_units ?? 0),
                'totalQuota' => (int) ($stats->open_quota ?? 0),
            ];
        });
    }

    /**
     * Statistik & daftar unit untuk katalog /posisi agar tidak perlu menarik semua baris lowongan.
     *
     * @return array{totalCount: int, openCount: int, units: Collection<int, OrgUnit>}
     */
    public static function catalogStats(): array
    {
        return self::remember(self::KEY_CATALOG_STATS, 300, static function (): array {
            $now = now();

            $stats = DB::table('recruitment.vacancies as v')
                ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
                ->where('v.status', 'published')
                ->selectRaw('COUNT(*) as total_count')
                ->selectRaw('COUNT(*) FILTER (WHERE rp.opens_at <= ? AND rp.closes_at > ?) as open_count', [$now, $now])
                ->first();

            $units = OrgUnit::query()
                ->whereNull('archived_at')
                ->whereIn('id', function ($sub): void {
                    $sub->select('org_unit_id')
                        ->from('recruitment.vacancies')
                        ->where('status', 'published')
                        ->distinct();
                })
                ->orderBy('name')
                ->get();

            return [
                'totalCount' => (int) ($stats->total_count ?? 0),
                'openCount' => (int) ($stats->open_count ?? 0),
                'units' => $units,
            ];
        });
    }

    /**
     * Ringkasan halaman /alur-seleksi berbasis DB yang di-cache.
     *
     * @return array{openVacanciesCount: int, requiredDocuments: Collection<int, string>, orgUnits: Collection<int, string>}
     */
    public static function selectionFlowSummary(): array
    {
        return self::remember(self::KEY_SELECTION_FLOW, 600, static function (): array {
            $now = now();

            $openVacanciesCount = (int) DB::table('recruitment.vacancies as v')
                ->join('recruitment.recruitment_periods as rp', 'rp.id', '=', 'v.period_id')
                ->where('v.status', 'published')
                ->where('rp.opens_at', '<=', $now)
                ->where('rp.closes_at', '>', $now)
                ->count();

            $requiredDocuments = DB::table('recruitment.vacancy_document_requirements as vdr')
                ->join('recruitment.vacancies as v', 'v.id', '=', 'vdr.vacancy_id')
                ->join('recruitment.document_types as dt', 'dt.id', '=', 'vdr.document_type_id')
                ->where('v.status', 'published')
                ->where('vdr.required', true)
                ->whereNull('dt.archived_at')
                ->select('dt.id', 'dt.label')
                ->distinct()
                ->orderBy('dt.id')
                ->pluck('label');

            if ($requiredDocuments->isEmpty()) {
                $requiredDocuments = self::activeDocumentTypes()->pluck('label');
            }

            $orgUnits = self::activeOrgUnits()->pluck('name');

            return [
                'openVacanciesCount' => $openVacanciesCount,
                'requiredDocuments' => $requiredDocuments,
                'orgUnits' => $orgUnits,
            ];
        });
    }

    public static function activeStaffCount(): int
    {
        return (int) self::remember(self::KEY_ACTIVE_STAFF_COUNT, 300, static function (): int {
            return (int) DB::table('recruitment.users as u')
                ->whereNull('u.disabled_at')
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('recruitment.staff_assignments as s')
                        ->whereColumn('s.user_id', 'u.id')
                        ->whereRaw('s.valid_from <= CURRENT_TIMESTAMP AND (s.valid_to IS NULL OR CURRENT_TIMESTAMP < s.valid_to)');
                })
                ->count();
        });
    }

    public static function invalidateVacancyData(): void
    {
        self::forgetMany([
            self::KEY_HOME_SUMMARY,
            self::KEY_CATALOG_STATS,
            self::KEY_SELECTION_FLOW,
            self::KEY_ACTIVE_PERIOD,
        ]);
    }

    public static function invalidateOrgUnits(): void
    {
        self::forgetMany([
            self::KEY_ORG_UNITS,
            self::KEY_HOME_SUMMARY,
            self::KEY_CATALOG_STATS,
            self::KEY_SELECTION_FLOW,
        ]);
    }

    public static function invalidateInstitutions(): void
    {
        self::forgetMany([self::KEY_INSTITUTIONS]);
    }

    public static function invalidateDocumentTypes(): void
    {
        self::forgetMany([
            self::KEY_DOCUMENT_TYPES,
            self::KEY_SELECTION_FLOW,
        ]);
    }

    public static function invalidateStaffData(): void
    {
        self::forgetMany([self::KEY_ACTIVE_STAFF_COUNT]);
    }

    public static function invalidateAll(): void
    {
        self::forgetMany([
            self::KEY_ORG_UNITS,
            self::KEY_INSTITUTIONS,
            self::KEY_DOCUMENT_TYPES,
            self::KEY_ACTIVE_PERIOD,
            self::KEY_HOME_SUMMARY,
            self::KEY_CATALOG_STATS,
            self::KEY_SELECTION_FLOW,
            self::KEY_ACTIVE_STAFF_COUNT,
        ]);
    }

    private static function remember(string $key, int $ttlSeconds, Closure $resolver): mixed
    {
        // Cegah kebocoran data transaksi yang belum di-commit ke persistent cache store (file/redis/db).
        if (DB::transactionLevel() > 0 && config('cache.default') !== 'array') {
            return $resolver();
        }

        try {
            return Cache::remember($key, $ttlSeconds, $resolver);
        } catch (Throwable $exception) {
            Log::warning('PortalCache read fallback triggered.', [
                'key' => $key,
                'error' => $exception->getMessage(),
            ]);

            return $resolver();
        }
    }

    /**
     * @param array<int, string> $keys
     */
    private static function forgetMany(array $keys): void
    {
        foreach ($keys as $key) {
            try {
                Cache::forget($key);
            } catch (Throwable $exception) {
                Log::warning('PortalCache forget failed.', [
                    'key' => $key,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
