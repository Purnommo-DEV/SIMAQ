<?php

namespace App\Http\Controllers\Master;

use App\Enums\UserStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKeanggotaanHalaqohRequest;
use App\Http\Requests\SyncKeanggotaanHalaqohRequest;
use App\Http\Requests\UpdateKeanggotaanHalaqohRequest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Services\KeanggotaanHalaqohService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KeanggotaanHalaqohController extends Controller
{
    public function __construct(
        private readonly KeanggotaanHalaqohService $keanggotaanHalaqohService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', GroupMember::class);
        $memberCandidates = $this->keanggotaanHalaqohService->memberCandidates();

        return view('keanggotaan-halaqoh.index', [
            'statuses' => UserStatus::cases(),
            'memberCandidates' => $memberCandidates,
            'memberUsers' => $memberCandidates,
            'groups' => Group::query()->with(['teacher:id,full_name', 'teacherUser:id,name'])->active()->orderBy('name')->get(['id', 'teacher_id', 'teacher_user_id', 'name']),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', GroupMember::class);

        $result = $this->keanggotaanHalaqohService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (GroupMember $groupMember, int $index) => $this->datatableRow($groupMember, $request, $index))->values(),
        ]);
    }

    public function managerData(Group $group): JsonResponse
    {
        Gate::authorize('viewAny', GroupMember::class);

        return AjaxResponse::success('Kandidat anggota halaqoh berhasil dimuat.', [
            'membership_manager' => $this->keanggotaanHalaqohService->membershipManagerData($group),
        ]);
    }

    public function synchronize(SyncKeanggotaanHalaqohRequest $request, Group $group): JsonResponse
    {
        $data = $this->keanggotaanHalaqohService->synchronize(
            $group,
            $request->validated(),
            $request->user()->can('create', GroupMember::class),
            $request->user()->can('keanggotaan.delete'),
        );

        return AjaxResponse::success('Anggota Halaqoh berhasil diperbarui.', [
            'membership_manager' => $data,
        ]);
    }

    public function store(StoreKeanggotaanHalaqohRequest $request): JsonResponse
    {
        $groupMember = $this->keanggotaanHalaqohService->store($request->validated());

        return AjaxResponse::success('Keanggotaan halaqoh berhasil disimpan.', [
            'membership' => $this->membershipPayload($groupMember),
        ]);
    }

    public function show(GroupMember $groupMember): JsonResponse
    {
        Gate::authorize('view', $groupMember);

        return AjaxResponse::success('Detail keanggotaan halaqoh berhasil dimuat.', [
            'membership' => $this->membershipPayload($groupMember->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser')),
        ]);
    }

    public function update(UpdateKeanggotaanHalaqohRequest $request, GroupMember $groupMember): JsonResponse
    {
        $groupMember = $this->keanggotaanHalaqohService->update($groupMember, $request->validated());

        return AjaxResponse::success('Keanggotaan halaqoh berhasil diperbarui.', [
            'membership' => $this->membershipPayload($groupMember),
        ]);
    }

    public function destroy(GroupMember $groupMember): JsonResponse
    {
        Gate::authorize('delete', $groupMember);

        $this->keanggotaanHalaqohService->destroy($groupMember);

        return AjaxResponse::success('Keanggotaan halaqoh berhasil dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(GroupMember $groupMember, Request $request, int $index): array
    {
        $member = $groupMember->memberProfile?->accountUsers->first();
        $memberLabel = $member?->name ?? $groupMember->memberProfile?->full_name ?? '-';

        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'member' => e($memberLabel),
            'participant' => e($memberLabel),
            'group' => e($groupMember->group?->name ?? '-'),
            'teacher' => e($groupMember->group?->teacherLabel() ?? '-'),
            'joined_at' => $groupMember->joined_at?->format('d/m/Y') ?? '-',
            'left_at' => $groupMember->left_at?->format('d/m/Y') ?? '-',
            'status' => view('keanggotaan-halaqoh.partials.status-badge', ['status' => $groupMember->status])->render(),
            'created_at' => $groupMember->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('keanggotaan-halaqoh.partials.actions', [
                'membership' => $groupMember,
                'canUpdate' => Gate::allows('update', $groupMember),
                'canDelete' => Gate::allows('delete', $groupMember),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function membershipPayload(GroupMember $groupMember): array
    {
        $member = $groupMember->memberProfile?->accountUsers->first();
        $memberLabel = $member?->name ?? $groupMember->memberProfile?->full_name;

        return [
            'id' => $groupMember->id,
            'user_id' => $member?->id,
            'member_profile_id' => $groupMember->participant_id,
            'member_label' => $memberLabel,
            'participant_id' => $groupMember->participant_id,
            'participant_label' => $memberLabel,
            'group_id' => $groupMember->group_id,
            'group_label' => $groupMember->group?->name,
            'teacher_label' => $groupMember->group?->teacherLabel(),
            'joined_at' => $groupMember->joined_at?->format('Y-m-d'),
            'joined_at_label' => $groupMember->joined_at?->format('d/m/Y'),
            'left_at' => $groupMember->left_at?->format('Y-m-d'),
            'left_at_label' => $groupMember->left_at?->format('d/m/Y'),
            'status' => $groupMember->status?->value,
            'status_label' => $groupMember->status?->label(),
            'created_at' => $groupMember->created_at?->format('d/m/Y H:i'),
            'updated_at' => $groupMember->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
