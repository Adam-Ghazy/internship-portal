<?php

namespace Tests\Feature;

use App\Models\Recruitment\RecruitmentUser;
use Database\Seeders\PortalSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPresentationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PortalSeeder::class);
    }

    public function test_every_role_has_equivalent_mobile_and_desktop_navigation(): void
    {
        foreach (['admin', 'managerSDM', 'smSDM', 'bagas'] as $username) {
            $user = RecruitmentUser::where('username', $username)->firstOrFail();
            $page = $this->withSession(['password_hash_web' => $user->getAuthPassword()])
                ->actingAs($user, 'web')->get(route('dashboard'))->assertOk();
            $dom = new \DOMDocument;
            @$dom->loadHTML($page->getContent());
            $xpath = new \DOMXPath($dom);
            $links = [];
            foreach (['Navigasi utama', 'Navigasi mobile'] as $name) {
                $links[$name] = [];
                foreach ($xpath->query('//nav[@aria-label="'.$name.'"]//a') as $link) {
                    $links[$name][] = $link->getAttribute('href');
                }
            }
            $this->assertNotEmpty($links['Navigasi mobile']);
            $this->assertSame($links['Navigasi utama'], $links['Navigasi mobile']);
        }
    }

    public function test_staff_monitoring_does_not_link_counts_to_a_different_inbox_scope(): void
    {
        $admin = RecruitmentUser::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin, 'web')->get(route('staff.dashboard'))->assertOk()
            ->assertSee('bukan jumlah tugas')
            ->assertDontSee('stage=submitted', false)
            ->assertDontSee('stage=decided', false);
    }

    public function test_multi_role_context_keeps_all_active_role_labels(): void
    {
        $admin = RecruitmentUser::where('username', 'admin')->firstOrFail();
        $unit = DB::table('recruitment.org_units')->where('code', 'IT')->value('id');
        DB::table('recruitment.staff_assignments')->insert([
            'user_id' => $admin->id, 'role_code' => 'manager', 'org_unit_id' => $unit, 'valid_from' => now(),
        ]);
        $this->actingAs($admin, 'web')->get(route('dashboard'))->assertOk()
            ->assertSee('Admin / HR · Manager');
    }

    public function test_decided_card_does_not_claim_publication_without_a_publication_indicator(): void
    {
        $application = (object) [
            'id' => 1, 'stage' => 'decided', 'public_reference' => 'UI-TEST',
            'position_title' => 'Posisi uji', 'unit_name' => 'Unit uji', 'period_title' => 'Periode uji', 'slug' => 'uji',
        ];
        $html = view('applications._card', compact('application'))->render();
        $this->assertStringNotContainsString('Pengumuman tersedia', $html);
        $this->assertStringContainsString('Hasil hanya tampil setelah dipublikasikan', $html);
    }
}
