<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OrganizerDefaultLevelsService;
use App\Services\SessionRevocationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);
        $query = User::query()->withCount('competitions');
        if ($search = request('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
        }
        $query->when(request('role'), fn ($q, $role) => $q->where('role', $role));
        $query->when(request('status'), fn ($q, $status) => $q->where('status', $status));
        $users = $query->latest()->paginate(15)->withQueryString();

        return view('user.index', compact('users'));
    }

    public function create()
    {
        Gate::authorize('create', User::class);

        return view('user.create');
    }

    public function store(StoreUserRequest $request, OrganizerDefaultLevelsService $defaults, AuditLogService $audit)
    {
        Gate::authorize('create', User::class);
        $data = $request->validated();
        $user = User::create($data);
        if (($data['role'] ?? null) === 'User') {
            $defaults->provisionFor($user);
        }
        $audit->record($request->user()->id, 'user.created', $user);

        return redirect()->route('users.show', $user)->with('status', 'تم إنشاء المستخدم بنجاح.');
    }

    public function show(User $user)
    {
        Gate::authorize('view', $user);
        $user->loadCount('competitions');

        return view('user.show', compact('user'));
    }

    public function edit(User $user)
    {
        Gate::authorize('update', $user);

        return view('user.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user, AuditLogService $audit, SessionRevocationService $sessions)
    {
        Gate::authorize('update', $user);
        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        DB::transaction(function () use ($user, $data, $request, $audit, $sessions): void {
            // Lock all admin rows in a consistent order before checking the last active admin.
            $admins = User::query()->where('role', 'Platform Admin')->orderBy('id')->lockForUpdate()->get();
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($current->role === 'Platform Admin' && $current->status === 'active' && $data['status'] !== 'active'
                && $admins->where('status', 'active')->count() <= 1) {
                throw ValidationException::withMessages(['status' => 'لا يمكن تعطيل آخر مدير نشط للمنصة.']);
            }
            $oldStatus = $current->status;
            $passwordChanged = array_key_exists('password', $data);
            $suspended = $oldStatus === 'active' && $data['status'] !== 'active';
            if ($current->email !== $data['email']) {
                $current->email_verified_at = null;
            }
            if ($passwordChanged || $suspended) {
                $current->remember_token = Str::random(60);
            }
            $current->fill($data)->save();
            if ($passwordChanged || $suspended) {
                $exceptSessionId = ! $suspended && (int) $request->user()->id === (int) $current->id
                    ? $request->session()->getId()
                    : null;
                $sessions->revokeFor($current, $exceptSessionId);
            }
            $action = $oldStatus === $current->status ? 'user.updated' : ($current->status === 'active' ? 'user.reactivated' : 'user.suspended');
            $audit->record($request->user()->id, $action, $current);
        });

        return redirect()->route('users.show', $user)->with('status', 'تم تحديث المستخدم بنجاح.');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);
        // Historical ownership and audit retention need an explicit policy; suspension preserves all records.
        throw ValidationException::withMessages(['user' => 'الحذف الإداري غير متاح؛ استخدم تعطيل الحساب للحفاظ على السجلات.']);
    }
}
