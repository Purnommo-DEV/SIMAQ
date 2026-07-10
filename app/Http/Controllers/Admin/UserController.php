<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'statuses' => UserStatus::cases(),
            'roles' => $this->userManagementService->roleOptions(),
            'teachers' => $this->userManagementService->teacherOptions(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $result = $this->userManagementService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (User $user, int $index) => $this->datatableRow($user, $request, $index))->values(),
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userManagementService->store($request->validated());

        return AjaxResponse::success('User berhasil disimpan.', [
            'user' => $this->userPayload($user),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return AjaxResponse::success('Detail user berhasil dimuat.', [
            'user' => $this->userPayload($user->load(['role', 'teacher'])),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user = $this->userManagementService->update($user, $request->validated());

        return AjaxResponse::success('User berhasil diperbarui.', [
            'user' => $this->userPayload($user),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        $this->userManagementService->deactivate($user);

        return AjaxResponse::success('User berhasil dinonaktifkan.');
    }

    public function activate(User $user): JsonResponse
    {
        Gate::authorize('activate', $user);

        $this->userManagementService->activate($user);

        return AjaxResponse::success('User berhasil diaktifkan.');
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): JsonResponse
    {
        $this->userManagementService->resetPassword($user, $request->string('password')->toString());

        return AjaxResponse::success('Password user berhasil direset.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(User $user, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'name' => e($user->name),
            'username' => e($user->username),
            'email' => e($user->email),
            'role' => e($user->role?->name ?? '-'),
            'teacher' => e($user->teacher?->full_name ?? '-'),
            'status' => view('admin.users.partials.status-badge', ['status' => $user->status])->render(),
            'last_login_at' => $user->last_login_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('admin.users.partials.actions', [
                'user' => $user,
                'canUpdate' => Gate::allows('update', $user),
                'canDeactivate' => Gate::allows('delete', $user),
                'canActivate' => Gate::allows('activate', $user),
                'canResetPassword' => Gate::allows('resetPassword', $user),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'role_name' => $user->role?->name,
            'teacher_id' => $user->teacher_id,
            'teacher_name' => $user->teacher?->full_name,
            'status' => $user->status?->value,
            'status_label' => $user->status?->label(),
            'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
            'created_at' => $user->created_at?->format('d/m/Y H:i'),
            'updated_at' => $user->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
