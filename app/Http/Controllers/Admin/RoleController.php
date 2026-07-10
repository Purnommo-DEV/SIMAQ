<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleCode;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use App\Services\RoleManagementService;
use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleManagementService $roleManagementService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        return view('admin.roles.index', [
            'permissionGroups' => PermissionCatalog::grouped(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $result = $this->roleManagementService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Role $role, int $index) => $this->datatableRow($role, $request, $index))->values(),
        ]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roleManagementService->store($request->validated());

        return AjaxResponse::success('Role berhasil disimpan.', [
            'role' => $this->rolePayload($role->load('permissions')),
        ]);
    }

    public function show(Role $role): JsonResponse
    {
        Gate::authorize('view', $role);

        return AjaxResponse::success('Detail role berhasil dimuat.', [
            'role' => $this->rolePayload($role->load('permissions')),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->roleManagementService->update($role, $request->validated());

        return AjaxResponse::success('Role berhasil diperbarui.', [
            'role' => $this->rolePayload($role->load('permissions')),
        ]);
    }

    public function destroy(Role $role): JsonResponse
    {
        Gate::authorize('delete', $role);

        $this->roleManagementService->destroy($role);

        return AjaxResponse::success('Role berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(Role $role, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'name' => e($role->name),
            'description' => e($role->description ?? '-'),
            'permissions_count' => (int) $role->permissions_count,
            'users_count' => (int) $role->legacy_users_count,
            'created_at' => $role->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('admin.roles.partials.actions', [
                'role' => $role,
                'canUpdate' => Gate::allows('update', $role),
                'canDelete' => Gate::allows('delete', $role)
                    && ! in_array($role->code, array_column(RoleCode::cases(), 'value'), true)
                    && (int) $role->legacy_users_count === 0,
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rolePayload(Role $role): array
    {
        return [
            'id' => $role->id,
            'code' => $role->code,
            'name' => $role->name,
            'description' => $role->description,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
            'created_at' => $role->created_at?->format('d/m/Y H:i'),
            'updated_at' => $role->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
