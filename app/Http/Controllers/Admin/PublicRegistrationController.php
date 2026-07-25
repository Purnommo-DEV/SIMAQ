<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MemberGender;
use App\Enums\PublicRegistrationStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApprovePublicRegistrationRequest;
use App\Http\Requests\RejectPublicRegistrationRequest;
use App\Models\PublicRegistration;
use App\Services\PublicRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PublicRegistrationController extends Controller
{
    public function __construct(
        private readonly PublicRegistrationService $publicRegistrationService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', PublicRegistration::class);

        return view('admin.registrations.index', [
            'statuses' => PublicRegistrationStatus::cases(),
            'genders' => MemberGender::cases(),
            'groups' => $this->publicRegistrationService->groupOptions(),
            'statusCounts' => $this->publicRegistrationService->statusCounts(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', PublicRegistration::class);

        $result = $this->publicRegistrationService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']
                ->map(fn (PublicRegistration $registration, int $index) => $this->datatableRow(
                    $registration,
                    $request,
                    $index,
                ))
                ->values(),
        ]);
    }

    public function show(PublicRegistration $publicRegistration): JsonResponse
    {
        Gate::authorize('view', $publicRegistration);

        return AjaxResponse::success('Detail pendaftaran berhasil dimuat.', [
            'registration' => $this->registrationPayload(
                $publicRegistration->loadMissing('group', 'reviewer', 'user'),
            ),
        ]);
    }

    public function approve(
        ApprovePublicRegistrationRequest $request,
        PublicRegistration $publicRegistration,
    ): JsonResponse {
        $registration = $this->publicRegistrationService->approve(
            $publicRegistration,
            $request->validated(),
            $request->user(),
        );

        return AjaxResponse::success('Pendaftaran disetujui dan akun User telah diaktifkan.', [
            'registration' => $this->registrationPayload($registration),
        ]);
    }

    public function reject(
        RejectPublicRegistrationRequest $request,
        PublicRegistration $publicRegistration,
    ): JsonResponse {
        $registration = $this->publicRegistrationService->reject(
            $publicRegistration,
            $request->validated('decision_notes'),
            $request->user(),
        );

        return AjaxResponse::success('Pendaftaran berhasil ditolak.', [
            'registration' => $this->registrationPayload($registration),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(
        PublicRegistration $registration,
        Request $request,
        int $index,
    ): array {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'full_name' => e($registration->full_name),
            'username' => e($registration->username),
            'gender' => e($this->genderLabel($registration->gender)),
            'phone' => e($registration->phone),
            'group' => e($registration->group?->name ?? '-'),
            'status' => view('admin.registrations.partials.status-badge', [
                'status' => $registration->status,
            ])->render(),
            'created_at' => $registration->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('admin.registrations.partials.actions', [
                'registration' => $registration,
                'canApprove' => Gate::allows('approve', $registration),
                'canReject' => Gate::allows('reject', $registration),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationPayload(PublicRegistration $registration): array
    {
        return [
            'id' => $registration->id,
            'full_name' => $registration->full_name,
            'username' => $registration->username,
            'gender' => $registration->gender?->value,
            'gender_label' => $this->genderLabel($registration->gender),
            'phone' => $registration->phone,
            'address' => $registration->address,
            'birth_date' => $registration->birth_date?->format('Y-m-d'),
            'birth_date_label' => $registration->birth_date?->translatedFormat('d F Y'),
            'group_id' => $registration->group_id,
            'group_label' => $registration->group?->name,
            'notes' => $registration->notes,
            'status' => $registration->status?->value,
            'status_label' => $registration->status?->label(),
            'reviewer_name' => $registration->reviewer?->name,
            'reviewed_at' => $registration->reviewed_at?->format('d/m/Y H:i'),
            'user_id' => $registration->user_id,
            'user_name' => $registration->user?->name,
            'decision_notes' => $registration->decision_notes,
            'created_at' => $registration->created_at?->format('d/m/Y H:i'),
        ];
    }

    private function genderLabel(?MemberGender $gender): string
    {
        return match ($gender) {
            MemberGender::Male => 'Ikhwan',
            MemberGender::Female => 'Akhwat',
            default => '-',
        };
    }
}
