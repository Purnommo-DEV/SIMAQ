<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\ParticipantPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly ParticipantPortalService $participantPortalService,
    ) {}

    public function index(Request $request): View
    {
        if ($request->user()->isParticipant()) {
            Gate::authorize('viewParticipantPortal', $request->user());

            $participant = $this->participantPortalService->profileFor($request->user());
            Gate::authorize('viewOwn', $participant);

            return view('participant.dashboard', $this->participantPortalService->dashboardData($request->user(), $participant));
        }

        return view('dashboard.index', $this->dashboardService->foundationData($request->user()));
    }
}
