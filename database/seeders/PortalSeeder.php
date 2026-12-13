<?php

namespace Database\Seeders;

use App\Models\Recruitment\ApplicantProfile;
use App\Models\Recruitment\DocumentType;
use App\Models\Recruitment\Institution;
use App\Models\Recruitment\InternshipPosition;
use App\Models\Recruitment\InternshipProgram;
use App\Models\Recruitment\InternshipRequest;
use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentPeriod;
use App\Models\Recruitment\RecruitmentUser;
use App\Models\Recruitment\StaffAssignment;
use App\Models\Recruitment\Vacancy;
use App\Models\Recruitment\VacancyDocumentRequirement;
use App\Models\Recruitment\VacancyRequirement;
use App\Services\PortalCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'Inka@2026';

    public function run(): void
    {
        DB::transaction(function (): void {
            $today = today();
            $startsOn = $today->copy()->subMonthNoOverflow();
            $endsOn = $today->copy()->addMonthsNoOverflow(2);
            $year = $today->year;

            // 1. Unit organisasi aktif
            $units = [];
            foreach ([
                'IT' => 'Teknologi Informasi',
                'ENG' => 'Engineering',
                'FIN' => 'Keuangan',
            ] as $code => $name) {
                $units[$code] = OrgUnit::updateOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'archived_at' => null]
                );
            }

            // 2. Akun Staf: 2 Admin/HR, 2 Manager per unit, 2 Senior Manager (SM) per unit
            $staffDefinitions = [
                // 2 Admin / HR (cakupan seluruh unit)
                ['admin1', 'admin1@inka.co.id', 'Rina Kusuma', 'admin', null],
                ['admin2', 'admin2@inka.co.id', 'Hendra Wijaya', 'admin', null],

                // Unit Teknologi Informasi: 2 Manager + 2 SM
                ['manager.it1', 'manager.it1@inka.co.id', 'Budi Santoso', 'manager', 'IT'],
                ['manager.it2', 'manager.it2@inka.co.id', 'Dewi Lestari', 'manager', 'IT'],
                ['sm.it1', 'sm.it1@inka.co.id', 'Irwan Setiawan', 'sm', 'IT'],
                ['sm.it2', 'sm.it2@inka.co.id', 'Ratna Wulandari', 'sm', 'IT'],

                // Unit Engineering: 2 Manager + 2 SM
                ['manager.eng1', 'manager.eng1@inka.co.id', 'Agus Prasetyo', 'manager', 'ENG'],
                ['manager.eng2', 'manager.eng2@inka.co.id', 'Fajar Nugroho', 'manager', 'ENG'],
                ['sm.eng1', 'sm.eng1@inka.co.id', 'Bambang Suryadi', 'sm', 'ENG'],
                ['sm.eng2', 'sm.eng2@inka.co.id', 'Eko Wibowo', 'sm', 'ENG'],

                // Unit Keuangan: 2 Manager + 2 SM
                ['manager.fin1', 'manager.fin1@inka.co.id', 'Siti Rahmawati', 'manager', 'FIN'],
                ['manager.fin2', 'manager.fin2@inka.co.id', 'Dian Purnama', 'manager', 'FIN'],
                ['sm.fin1', 'sm.fin1@inka.co.id', 'Tri Wahyuni', 'sm', 'FIN'],
                ['sm.fin2', 'sm.fin2@inka.co.id', 'Yusuf Hidayat', 'sm', 'FIN'],
            ];

            $staffByUsername = [];
            foreach ($staffDefinitions as [$username, $email, $name, $role, $unitCode]) {
                $staff = RecruitmentUser::updateOrCreate(
                    ['email' => $email],
                    [
                        'username' => $username,
                        'name' => $name,
                        'password' => self::DEFAULT_PASSWORD,
                        'disabled_at' => null,
                    ]
                );

                StaffAssignment::updateOrCreate(
                    [
                        'user_id' => $staff->id,
                        'role_code' => $role,
                        'org_unit_id' => $unitCode ? $units[$unitCode]->id : null,
                        'valid_to' => null,
                    ],
                    ['valid_from' => $today]
                );

                $staffByUsername[$username] = $staff;
            }

            // 3. Akun Pelamar: 3 pelamar terdaftar
            foreach ([
                ['pelamar1', 'ahmad.fauzi@pelamar.inka.co.id', 'Ahmad Fauzi'],
                ['pelamar2', 'nadia.putri@pelamar.inka.co.id', 'Nadia Putri'],
                ['pelamar3', 'dimas.pratama@pelamar.inka.co.id', 'Dimas Pratama'],
            ] as [$username, $email, $name]) {
                $applicant = RecruitmentUser::updateOrCreate(
                    ['email' => $email],
                    [
                        'username' => $username,
                        'name' => $name,
                        'password' => self::DEFAULT_PASSWORD,
                        'disabled_at' => null,
                    ]
                );

                ApplicantProfile::updateOrCreate(['user_id' => $applicant->id]);
            }

            // 4. Master data periode, program, jenis dokumen, dan institusi pendidikan
            $period = RecruitmentPeriod::updateOrCreate(
                ['code' => 'MAGANG-'.$year],
                [
                    'title' => 'Periode Magang '.$year,
                    'opens_at' => $startsOn->copy()->startOfDay(),
                    'closes_at' => $endsOn->copy()->endOfDay(),
                ]
            );

            $program = InternshipProgram::updateOrCreate(
                ['code' => 'MAGANG'],
                ['name' => 'Program Magang PT INKA (Persero)', 'archived_at' => null]
            );

            $documents = [];
            foreach ([
                'identity_card' => 'KTP',
                'transcript' => 'Transkrip Nilai',
                'cv' => 'Daftar Riwayat Hidup (CV)',
            ] as $code => $label) {
                $documents[] = DocumentType::updateOrCreate(
                    ['code' => $code],
                    ['label' => $label, 'archived_at' => null]
                );
            }

            foreach ([
                ['Politeknik Negeri Madiun', 'polytechnic'],
                ['Universitas Sebelas Maret (UNS)', 'university'],
                ['Institut Teknologi Sepuluh Nopember (ITS)', 'university'],
                ['Universitas Brawijaya', 'university'],
                ['Universitas Gadjah Mada (UGM)', 'university'],
                ['Universitas Airlangga', 'university'],
                ['Institut Teknologi Bandung (ITB)', 'university'],
                ['Universitas Indonesia (UI)', 'university'],
                ['Universitas Diponegoro (UNDIP)', 'university'],
                ['Politeknik Elektronika Negeri Surabaya (PENS)', 'polytechnic'],
            ] as [$institutionName, $institutionType]) {
                Institution::updateOrCreate(
                    ['name' => $institutionName],
                    ['institution_type' => $institutionType, 'archived_at' => null]
                );
            }

            // 5. Posisi & lowongan awal tiap unit (diajukan oleh Manager unit terkait)
            $positions = [
                [
                    'code' => 'IT-01',
                    'title' => 'Pengembangan Aplikasi Web',
                    'unit' => 'IT',
                    'requester' => 'manager.it1',
                    'major' => 'Teknik Informatika / Sistem Informasi',
                    'level' => 'D3 / D4 / S1',
                    'duration' => '3 bulan',
                    'description' => 'Membangun fitur aplikasi internal, menguji alur pengguna, dan menyusun dokumentasi teknis bersama tim Teknologi Informasi.',
                    'quota' => 4,
                ],
                [
                    'code' => 'ENG-01',
                    'title' => 'Perancangan Mekanik',
                    'unit' => 'ENG',
                    'requester' => 'manager.eng1',
                    'major' => 'Teknik Mesin / Teknik Industri',
                    'level' => 'D3 / D4 / S1',
                    'duration' => '3 bulan',
                    'description' => 'Membantu penyusunan gambar teknik komponen sarana perkeretaapian dan dokumentasi rancangan bersama tim Engineering.',
                    'quota' => 3,
                ],
                [
                    'code' => 'FIN-01',
                    'title' => 'Analisis Keuangan',
                    'unit' => 'FIN',
                    'requester' => 'manager.fin1',
                    'major' => 'Akuntansi / Manajemen Keuangan',
                    'level' => 'D3 / D4 / S1',
                    'duration' => '3 bulan',
                    'description' => 'Menata dokumen transaksi, rekonsiliasi data, dan membantu rekap administrasi pelaporan keuangan unit.',
                    'quota' => 2,
                ],
            ];

            foreach ($positions as $index => $data) {
                $position = InternshipPosition::updateOrCreate(
                    ['code' => $data['code']],
                    [
                        'title' => $data['title'],
                        'description' => $data['description'],
                        'archived_at' => null,
                    ]
                );

                $requester = $staffByUsername[$data['requester']];

                $request = InternshipRequest::updateOrCreate(
                    [
                        'requester_id' => $requester->id,
                        'position_id' => $position->id,
                        'period_id' => $period->id,
                        'org_unit_id' => $units[$data['unit']]->id,
                    ],
                    [
                        'requested_count' => $data['quota'],
                        'criteria' => $data['major'].'; '.$data['level'].'; Durasi '.$data['duration'],
                        'duties' => $data['description'],
                        'status' => 'fulfilled',
                    ]
                );

                $vacancy = Vacancy::updateOrCreate(
                    ['slug' => Str::slug($data['title'])],
                    [
                        'request_id' => $request->id,
                        'org_unit_id' => $request->org_unit_id,
                        'position_id' => $position->id,
                        'period_id' => $period->id,
                        'program_id' => $program->id,
                        'quota' => $data['quota'],
                        'starts_on' => $startsOn,
                        'ends_on' => $endsOn,
                        'description' => $data['description'],
                        'status' => 'published',
                        'published_at' => $today->copy()->subMinutes($index),
                    ]
                );

                foreach ([
                    'Jurusan' => $data['major'],
                    'Jenjang pendidikan' => $data['level'],
                    'Durasi' => $data['duration'],
                ] as $label => $description) {
                    VacancyRequirement::updateOrCreate(
                        [
                            'vacancy_id' => $vacancy->id,
                            'label' => $label,
                        ],
                        ['description' => $description]
                    );
                }

                foreach ($documents as $document) {
                    VacancyDocumentRequirement::updateOrCreate(
                        [
                            'vacancy_id' => $vacancy->id,
                            'document_type_id' => $document->id,
                        ],
                        [
                            'required' => true,
                            'source_allowed' => 'individual',
                        ]
                    );
                }
            }
        });

        PortalCache::invalidateAll();
    }
}
