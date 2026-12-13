<?php

namespace App\Providers;

use App\Models\Recruitment\DocumentType;
use App\Models\Recruitment\Institution;
use App\Models\Recruitment\InternshipPosition;
use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentPeriod;
use App\Models\Recruitment\StaffAssignment;
use App\Models\Recruitment\Vacancy;
use App\Models\Recruitment\VacancyDocumentRequirement;
use App\Models\Recruitment\VacancyRequirement;
use App\Services\PortalCache;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.portal');
        Paginator::defaultSimpleView('vendor.pagination.simple-portal');

        // Invalidasi cache otomatis setiap kali master/referensi berubah melalui Eloquent.
        $invalidateVacancy = static fn (): null => tap(null, static fn () => PortalCache::invalidateVacancyData());
        Vacancy::saved($invalidateVacancy);
        Vacancy::deleted($invalidateVacancy);
        InternshipPosition::saved($invalidateVacancy);
        InternshipPosition::deleted($invalidateVacancy);
        VacancyRequirement::saved($invalidateVacancy);
        VacancyRequirement::deleted($invalidateVacancy);
        VacancyDocumentRequirement::saved($invalidateVacancy);
        VacancyDocumentRequirement::deleted($invalidateVacancy);
        RecruitmentPeriod::saved($invalidateVacancy);
        RecruitmentPeriod::deleted($invalidateVacancy);

        $invalidateUnits = static fn (): null => tap(null, static fn () => PortalCache::invalidateOrgUnits());
        OrgUnit::saved($invalidateUnits);
        OrgUnit::deleted($invalidateUnits);

        $invalidateDocs = static fn (): null => tap(null, static fn () => PortalCache::invalidateDocumentTypes());
        DocumentType::saved($invalidateDocs);
        DocumentType::deleted($invalidateDocs);

        $invalidateInstitutions = static fn (): null => tap(null, static fn () => PortalCache::invalidateInstitutions());
        Institution::saved($invalidateInstitutions);
        Institution::deleted($invalidateInstitutions);

        $invalidateStaff = static fn (): null => tap(null, static fn () => PortalCache::invalidateStaffData());
        StaffAssignment::saved($invalidateStaff);
        StaffAssignment::deleted($invalidateStaff);
    }
}
