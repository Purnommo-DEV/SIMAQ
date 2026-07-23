<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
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
            'participants' => $this->userManagementService->participantOptions(),
            'genders' => ParticipantGender::cases(),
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
            'data' => $result['data']->map(fn (User $user) => $this->datatableRow($user))->values(),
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
            'user' => $this->userPayload($user->load(['role', 'teacher', 'participantProfiles'])),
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
    private function datatableRow(User $user): array
    {
        return [
            'photo' => view('admin.users.partials.avatar', ['user' => $user])->render(),
            'name' => view('admin.users.partials.identity', ['user' => $user])->render(),
            'username' => e($user->username),
            'email' => e($user->email),
            'role' => view('admin.users.partials.role-badge', ['role' => $user->role])->render(),
            'status' => view('admin.users.partials.status-badge', ['status' => $user->status])->render(),
            'phone' => e($this->phoneFor($user)),
            'created_at' => $user->created_at?->translatedFormat('d M Y') ?? '-',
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
        $participant = $this->userManagementService->participantProfile($user);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'role_code' => $user->role?->code,
            'role_name' => RoleCode::tryFrom($user->role?->code ?? '')?->managementLabel() ?? $user->role?->name,
            'teacher_id' => $user->teacher_id,
            'teacher_name' => $user->teacher?->full_name,
            'participant_id' => $participant?->id,
            'participant_name' => $participant?->full_name,
            'phone' => $participant?->phone ?? $user->teacher?->phone,
            'gender' => $participant?->gender?->value,
            'gender_label' => $participant?->gender?->label(),
            'address' => $participant?->address,
            'status' => $user->status?->value,
            'status_label' => $user->status?->label(),
            'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
            'created_at' => $user->created_at?->format('d/m/Y H:i'),
            'updated_at' => $user->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function phoneFor(User $user): string
    {
        if ($user->isParticipant()) {
            return $user->participantProfiles->first()?->phone ?: '-';
        }

        if ($user->isTeacher()) {
            return $user->teacher?->phone ?: '-';
        }

        return '-';
    }
}
