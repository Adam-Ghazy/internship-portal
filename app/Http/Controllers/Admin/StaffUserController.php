<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Recruitment\OrgUnit;
use App\Models\Recruitment\RecruitmentUser;
use App\Models\Recruitment\StaffAssignment;
use App\Services\PortalCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffUserController extends Controller
{
    private const ROLES = ['admin', 'manager', 'sm'];

    private const ROLE_LABELS = [
        'admin' => 'Admin / HR',
        'manager' => 'Manager',
        'sm' => 'Senior Manager',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(self::ROLES)],
            'unit' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['active', 'disabled'])],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $selectedRole = $filters['role'] ?? null;
        $selectedUnit = isset($filters['unit']) ? (int) $filters['unit'] : null;
        $selectedStatus = $filters['status'] ?? null;

        $query = RecruitmentUser::query()
            ->whereHas('staffAssignments')
            ->with(['staffAssignments' => fn ($assignments) => $assignments->orderByRaw('valid_to IS NOT NULL, valid_from DESC')->with('orgUnit')]);

        if ($search !== '') {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(function ($q) use ($pattern): void {
                $q->where('name', 'ilike', $pattern)
                    ->orWhere('email', 'ilike', $pattern)
                    ->orWhere('username', 'ilike', $pattern);
            });
        }

        if ($selectedRole) {
            $query->whereHas('staffAssignments', fn ($a) => $a->where('role_code', $selectedRole)
                ->whereRaw('valid_from <= CURRENT_TIMESTAMP AND (valid_to IS NULL OR CURRENT_TIMESTAMP < valid_to)'));
        }

        if ($selectedUnit) {
            $query->whereHas('staffAssignments', fn ($a) => $a->where('org_unit_id', $selectedUnit)
                ->whereRaw('valid_from <= CURRENT_TIMESTAMP AND (valid_to IS NULL OR CURRENT_TIMESTAMP < valid_to)'));
        }

        if ($selectedStatus === 'active') {
            $query->whereNull('disabled_at');
        } elseif ($selectedStatus === 'disabled') {
            $query->whereNotNull('disabled_at');
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.staff.index', [
            'users' => $users,
            'roleLabels' => self::ROLE_LABELS,
            'orgUnits' => $this->orgUnits(),
            'search' => $search,
            'selectedRole' => $selectedRole,
            'selectedUnit' => $selectedUnit,
            'selectedStatus' => $selectedStatus,
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.create', ['orgUnits' => $this->orgUnits(), 'roleLabels' => self::ROLE_LABELS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        DB::transaction(function () use ($data) {
            $user = RecruitmentUser::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'username' => $data['username'],
                'password' => $data['password'],
            ]);

            StaffAssignment::create([
                'user_id' => $user->id,
                'role_code' => $data['role_code'],
                'org_unit_id' => $data['role_code'] === 'admin' ? null : $data['org_unit_id'],
                'valid_from' => $data['valid_from'],
                'valid_to' => $data['valid_to'] ?? null,
            ]);
        });

        PortalCache::invalidateStaffData();

        return redirect()->route('staff.users.index')->with('status', 'Akun staf baru berhasil dibuat.');
    }

    public function edit(RecruitmentUser $user): View
    {
        abort_unless($user->staffAssignments()->exists(), 404);

        $assignment = $user->staffAssignments()
            ->orderByRaw('valid_to IS NOT NULL, valid_from DESC')
            ->first();

        return view('admin.staff.edit', [
            'user' => $user,
            'assignment' => $assignment,
            'orgUnits' => $this->orgUnits(),
            'roleLabels' => self::ROLE_LABELS,
        ]);
    }

    public function update(Request $request, RecruitmentUser $user): RedirectResponse
    {
        abort_unless($user->staffAssignments()->exists(), 404);

        $data = $this->validateData($request, $user);

        if ($user->id === $request->user()->id) {
            if ($data['disabled'] ?? false) {
                throw ValidationException::withMessages(['disabled' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            }
            if ($data['role_code'] !== 'admin') {
                throw ValidationException::withMessages(['role_code' => 'Anda tidak dapat mengubah peran akun sendiri dari admin.']);
            }
        }

        DB::transaction(function () use ($user, $data) {
            $user->update([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'username' => $data['username'],
                'disabled_at' => ($data['disabled'] ?? false) ? ($user->disabled_at ?? now()) : null,
            ]);

            if (filled($data['password'] ?? null)) {
                $user->update(['password' => $data['password']]);
            }

            $newRole = $data['role_code'];
            $newUnit = $newRole === 'admin' ? null : (int) $data['org_unit_id'];

            $assignmentData = [
                'role_code' => $newRole,
                'org_unit_id' => $newUnit,
                'valid_from' => $data['valid_from'],
                'valid_to' => $data['valid_to'] ?? null,
            ];

            $assignment = ($data['assignment_id'] ?? null)
                ? StaffAssignment::where('user_id', $user->id)->whereKey($data['assignment_id'])->first()
                : null;

            if ($assignment) {
                $scopeChanged = $assignment->role_code !== $newRole
                    || (int) ($assignment->org_unit_id ?? 0) !== (int) ($newUnit ?? 0);

                $isReferencedByReviews = $scopeChanged && DB::table('recruitment.application_reviews')
                    ->where('staff_assignment_id', $assignment->id)
                    ->exists();

                if ($isReferencedByReviews) {
                    $closeAt = now();
                    if ($assignment->valid_from && $closeAt->lessThanOrEqualTo($assignment->valid_from)) {
                        $closeAt = $assignment->valid_from->copy()->addSecond();
                    }
                    $assignment->update(['valid_to' => $closeAt]);
                    StaffAssignment::create(['user_id' => $user->id] + $assignmentData);
                } else {
                    $assignment->update($assignmentData);
                }
            } else {
                StaffAssignment::create(['user_id' => $user->id] + $assignmentData);
            }
        });

        PortalCache::invalidateStaffData();

        return redirect()->route('staff.users.index')->with('status', 'Data akun staf berhasil diperbarui.');
    }

    public function toggle(Request $request, RecruitmentUser $user): RedirectResponse
    {
        abort_unless($user->staffAssignments()->exists(), 404);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['disabled' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $user->update(['disabled_at' => $user->disabled_at === null ? now() : null]);
        PortalCache::invalidateStaffData();

        return back()->with('status', $user->disabled_at === null ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.');
    }

    private function validateData(Request $request, ?RecruitmentUser $user = null): array
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => trim($request->input('username'))]);
        }

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $emailRule = Rule::unique(RecruitmentUser::class, 'email');
        $usernameRule = Rule::unique(RecruitmentUser::class, 'username');
        if ($user !== null) {
            $emailRule = $emailRule->ignore($user->id);
            $usernameRule = $usernameRule->ignore($user->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254', $emailRule],
            'username' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9._-]+$/', $usernameRule],
            'password' => $user === null
                ? ['required', 'string', 'min:8', 'max:72', 'confirmed']
                : ['nullable', 'string', 'min:8', 'max:72', 'confirmed'],
            'role_code' => ['required', Rule::in(self::ROLES)],
            'org_unit_id' => ['required_if:role_code,manager,sm', 'nullable', 'integer', Rule::exists(OrgUnit::class, 'id')->whereNull('archived_at')],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after:valid_from'],
            'disabled' => ['nullable', 'boolean'],
            'assignment_id' => ['nullable', 'integer', Rule::exists(StaffAssignment::class, 'id')],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 160 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 254 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 64 karakter.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Kata sandi wajib diisi untuk akun baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role_code.required' => 'Pilih peran staf.',
            'role_code.in' => 'Peran staf tidak valid.',
            'org_unit_id.required_if' => 'Pilih unit organisasi untuk peran Manager atau Senior Manager.',
            'org_unit_id.exists' => 'Unit organisasi tidak valid.',
            'valid_from.required' => 'Tanggal mulai aktif wajib diisi.',
            'valid_from.date' => 'Tanggal mulai aktif tidak valid.',
            'valid_to.date' => 'Tanggal berakhir aktif tidak valid.',
            'valid_to.after' => 'Tanggal berakhir harus setelah tanggal mulai.',
            'assignment_id.exists' => 'Penugasan tidak valid.',
        ]);
    }

    private function orgUnits()
    {
        return PortalCache::activeOrgUnits();
    }
}
