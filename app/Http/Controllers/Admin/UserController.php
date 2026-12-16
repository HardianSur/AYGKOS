<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /** @var list<string> */
    private const ROLES = ['customer', 'pemilik_kost', 'admin', 'super_admin'];

    /** @var list<string> */
    private const STATUSES = ['aktif', 'nonaktif'];

    /**
     * Show the account list with role, status, and search filters.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();

        if (! $actor instanceof User) {
            abort(401);
        }

        $role = $this->filterValue($request, 'role', self::ROLES);
        $status = $this->filterValue($request, 'status', self::STATUSES);
        $search = trim($request->string('q')->toString());

        $users = User::query()
            ->with('role:id,name')
            ->when($role !== null, fn (Builder $query) => $query->whereHas(
                'role',
                fn (Builder $roleQuery) => $roleQuery->where('name', $role),
            ))
            ->when($status === 'aktif', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn (Builder $query) => $query->where('is_active', false))
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"),
            ))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user): array => $this->row($actor, $user));

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'can_create_admin' => Gate::forUser($actor)->allows('createAdmin', User::class),
            'filters' => [
                'role' => $role,
                'status' => $status,
                'q' => $search !== '' ? $search : null,
            ],
        ]);
    }

    /**
     * Create a new Admin account that can sign in immediately.
     */
    public function store(StoreAdminRequest $request): RedirectResponse
    {
        Gate::authorize('createAdmin', User::class);

        /** @var array{name: string, email: string, password: string} $data */
        $data = $request->validated();

        $user = User::create([
            'role_id' => Role::where('name', 'admin')->value('id'),
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'is_active' => true,
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Akun Admin {$user->name} dibuat. Akun baru dapat login segera.",
        ]);

        return back();
    }

    /**
     * Toggle one account's active status.
     */
    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('updateStatus', $user);

        $isActive = $request->boolean('is_active');

        $user->forceFill(['is_active' => $isActive])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $isActive
                ? "Akun {$user->name} diaktifkan kembali."
                : "Akun {$user->name} dinonaktifkan.",
        ]);

        return back();
    }

    /**
     * Read a filter value only when it is one of the accepted options.
     *
     * @param  list<string>  $allowed
     */
    private function filterValue(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->string($key)->toString();

        return in_array($value, $allowed, true) ? $value : null;
    }

    /**
     * Shape one account row for the table.
     *
     * @return array<string, mixed>
     */
    private function row(User $actor, User $user): array
    {
        $canToggle = Gate::forUser($actor)->allows('updateStatus', $user);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->name,
            'is_active' => $user->is_active,
            'created_at' => $user->created_at?->format('Y-m-d'),
            'can_toggle' => $canToggle,
            'toggle_reason' => $canToggle ? null : $this->toggleReason($actor, $user),
        ];
    }

    /**
     * A short, display-only reason that mirrors the policy denial.
     */
    private function toggleReason(User $actor, User $target): string
    {
        if ($actor->is($target)) {
            return 'Anda tidak dapat mengubah status akun sendiri.';
        }

        if ($target->isSuperAdmin()) {
            return 'Akun Super Admin tidak dapat diubah statusnya.';
        }

        return 'Hanya Super Admin yang dapat mengubah status Admin.';
    }
}
