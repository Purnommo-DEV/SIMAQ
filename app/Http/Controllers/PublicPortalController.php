<?php

namespace App\Http\Controllers;

use App\Enums\MemberGender;
use App\Helpers\AjaxResponse;
use App\Http\Requests\CheckPublicUsernameRequest;
use App\Http\Requests\StorePublicRegistrationRequest;
use App\Services\PublicPortalService;
use App\Services\PublicRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function __construct(
        private readonly PublicPortalService $publicPortalService,
        private readonly PublicRegistrationService $publicRegistrationService,
    ) {}

    public function home(): View
    {
        return view('public.home', $this->publicPortalService->landingData());
    }

    public function schedules(): View
    {
        return view('public.schedules', [
            'halaqohSchedules' => $this->publicPortalService->halaqohSchedules(),
        ]);
    }

    public function registration(): View
    {
        return view('public.registration', [
            'groups' => $this->publicPortalService->registrationGroups(),
            'genders' => MemberGender::cases(),
        ]);
    }

    public function storeRegistration(StorePublicRegistrationRequest $request): JsonResponse
    {
        $registration = $this->publicRegistrationService->store($request->validated());

        return AjaxResponse::success('Registrasi berhasil. Akun Anda sudah aktif.', [
            'registration' => [
                'id' => $registration->id,
                'full_name' => $registration->full_name,
                'username' => $registration->username,
                'group_names' => $registration->selectedGroups
                    ->pluck('name')
                    ->values()
                    ->all(),
                'status' => $registration->status?->label(),
            ],
            'login_url' => route('login'),
        ]);
    }

    public function usernameAvailability(CheckPublicUsernameRequest $request): JsonResponse
    {
        $available = $this->publicRegistrationService->usernameAvailable(
            (string) $request->validated('username'),
        );

        return AjaxResponse::success(
            $available ? 'Username tersedia.' : 'Username sudah digunakan.',
            ['available' => $available],
        );
    }

    public function faq(): View
    {
        return view('public.faq', [
            'faqItems' => $this->publicPortalService->activeFaqs(),
        ]);
    }
}
