<?php

namespace App\Http\Controllers;

use App\Enums\ParticipantGender;
use App\Helpers\AjaxResponse;
use App\Http\Requests\LookupPublicLearningHistoryRequest;
use App\Http\Requests\StorePublicRegistrationRequest;
use App\Services\PublicPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function __construct(
        private readonly PublicPortalService $publicPortalService,
    ) {}

    public function home(): View
    {
        return view('public.home', $this->publicPortalService->landingData());
    }

    public function schedules(): View
    {
        return view('public.schedules', [
            'scheduleGroups' => $this->publicPortalService->scheduleGroups(),
        ]);
    }

    public function halaqoh(): View
    {
        return view('public.halaqoh', [
            'halaqohGroups' => $this->publicPortalService->halaqohDirectory(),
        ]);
    }

    public function registration(): View
    {
        return view('public.registration', [
            'groups' => $this->publicPortalService->registrationGroups(),
            'genders' => ParticipantGender::cases(),
        ]);
    }

    public function storeRegistration(StorePublicRegistrationRequest $request): JsonResponse
    {
        $registration = $this->publicPortalService->register($request->validated());

        return AjaxResponse::success('Pendaftaran berhasil disimpan.', [
            'registration' => $registration,
        ]);
    }

    public function history(): View
    {
        return view('public.history');
    }

    public function lookupHistory(LookupPublicLearningHistoryRequest $request): JsonResponse
    {
        return AjaxResponse::success('Riwayat belajar berhasil ditemukan.', [
            'history' => $this->publicPortalService->lookupLearningHistory($request->validated()),
        ]);
    }

    public function faq(): View
    {
        return view('public.faq', [
            'faqItems' => $this->publicPortalService->activeFaqs(),
        ]);
    }
}
