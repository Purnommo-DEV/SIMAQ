<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Services\ParticipantPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ParticipantPortalController extends Controller
{
    public function __construct(
        private readonly ParticipantPortalService $participantPortalService,
    ) {}

    public function halaqoh(Request $request): View
    {
        $participant = $this->authorizeParticipant($request);

        return view('participant.halaqoh', $this->participantPortalService->halaqohData($request->user(), $participant));
    }

    public function schedules(Request $request): View
    {
        $participant = $this->authorizeParticipant($request);

        return view('participant.schedules', $this->participantPortalService->scheduleData($request->user(), $participant));
    }

    public function history(Request $request): View
    {
        $participant = $this->authorizeParticipant($request);

        return view('participant.history', $this->participantPortalService->historyData($request->user(), $participant));
    }

    private function authorizeParticipant(Request $request): Participant
    {
        Gate::authorize('viewParticipantPortal', $request->user());

        $participant = $this->participantPortalService->profileFor($request->user());
        Gate::authorize('viewOwn', $participant);

        return $participant;
    }
}
