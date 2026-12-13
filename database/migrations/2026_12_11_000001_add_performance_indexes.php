<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Indeks untuk mempercepat pagination, filter tab antrean, dashboard, dan pengecekan hak akses pada skala >100 - >100.000 data.
        DB::statement('CREATE INDEX IF NOT EXISTS applications_stage_updated_idx ON recruitment.applications (stage, updated_at DESC, id DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS applications_applicant_updated_idx ON recruitment.applications (applicant_profile_id, updated_at DESC, id DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS applications_vacancy_stage_idx ON recruitment.applications (vacancy_id, stage)');
        DB::statement('CREATE INDEX IF NOT EXISTS vacancies_status_published_idx ON recruitment.vacancies (status, published_at DESC, id DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS vacancies_unit_status_idx ON recruitment.vacancies (org_unit_id, status)');
        DB::statement('CREATE INDEX IF NOT EXISTS internship_requests_status_created_idx ON recruitment.internship_requests (status, created_at DESC, id DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS internship_requests_unit_status_idx ON recruitment.internship_requests (org_unit_id, status, created_at DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS staff_assignments_scope_idx ON recruitment.staff_assignments (user_id, role_code, valid_from, valid_to)');
        DB::statement('CREATE INDEX IF NOT EXISTS staff_assignments_unit_role_idx ON recruitment.staff_assignments (org_unit_id, role_code, valid_from, valid_to)');
        DB::statement('CREATE INDEX IF NOT EXISTS application_events_occurred_idx ON recruitment.application_events (occurred_at DESC, id DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS application_reviews_vacancy_outcome_idx ON recruitment.application_reviews (vacancy_id, stage, status, outcome)');
        DB::statement('CREATE INDEX IF NOT EXISTS application_revisions_app_status_idx ON recruitment.application_revision_requests (application_id, status)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS recruitment.application_revisions_app_status_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.application_reviews_vacancy_outcome_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.application_events_occurred_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.staff_assignments_unit_role_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.staff_assignments_scope_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.internship_requests_unit_status_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.internship_requests_status_created_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.vacancies_unit_status_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.vacancies_status_published_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.applications_vacancy_stage_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.applications_applicant_updated_idx');
        DB::statement('DROP INDEX IF EXISTS recruitment.applications_stage_updated_idx');
    }
};
