<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    private const SORTABLE = ['name', 'email', 'role', 'created_at'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $sort = in_array($request->input('sort'), self::SORTABLE, true) ? $request->input('sort') : 'name';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('employee_id', 'like', $term));
            })
            ->when($request->filled('role') && UserRole::tryFrom($request->string('role')->toString()), fn ($q) => $q->where('role', $request->string('role')->toString()))
            ->when($request->input('active') === '1', fn ($q) => $q->where('is_active', true))
            ->when($request->input('active') === '0', fn ($q) => $q->where('is_active', false))
            ->orderBy($sort, $dir)
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => UserRole::options()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => UserRole::options()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User(collect($data)->only(['name', 'email', 'phone', 'employee_id', 'password'])->all());
        // Peran & status ditetapkan eksplisit oleh administrator (bukan mass-assignment).
        $user->role = UserRole::from($data['role']);
        $user->is_active = $request->boolean('is_active');
        // Akun buatan administrator dianggap sudah diverifikasi & disetujui.
        $user->approval_status = User::APPROVAL_APPROVED;
        $user->registered_via = 'admin';
        $user->email_verified_at = now();
        $user->approved_at = now();
        $user->approved_by = $request->user()->id;
        $user->save();

        $this->audit->log('user.created', $user, null, $user->only(['name', 'email', 'employee_id', 'role', 'is_active']));

        return redirect()->route('admin.users.index')->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::options()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $isSelf = $user->id === $request->user()->id;
        $newRole = UserRole::from($data['role']);
        $active = $request->boolean('is_active');

        if ($isSelf && ($newRole !== $user->role || ! $active)) {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah peran atau menonaktifkan akun Anda sendiri.');
        }

        $old = $user->only(['name', 'email', 'phone', 'employee_id', 'role', 'is_active']);

        $user->fill(collect($data)->only(['name', 'email', 'phone', 'employee_id'])->all());
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $roleChanged = $user->role !== $newRole;
        $user->role = $newRole;
        $user->is_active = $active;
        $user->save();

        // Akun nonaktif atau berganti peran: semua token API dicabut.
        if (! $active || $roleChanged || ! empty($data['password'])) {
            $user->tokens()->delete();
        }

        $new = $user->only(['name', 'email', 'phone', 'employee_id', 'role', 'is_active']);
        $this->audit->log($roleChanged ? 'user.role_changed' : 'user.updated', $user, $old, $new);

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $this->audit->log('user.updated', $user, ['is_active' => ! $user->is_active], ['is_active' => $user->is_active]);

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }
}
