<?php

namespace App\Http\Controllers;

use App\Models\MemberProfile;
use App\Services\MemberPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberPortalController extends Controller
{
    public function __construct(
        private readonly MemberPortalService $memberPortalService,
    ) {}

    public function halaqoh(Request $request): View
    {
        $memberProfile = $this->authorizeMember($request);

        return view('member.halaqoh', $this->memberPortalService->halaqohData($request->user(), $memberProfile));
    }

    public function schedules(Request $request): View
    {
        $memberProfile = $this->authorizeMember($request);

        return view('member.schedules', $this->memberPortalService->scheduleData($request->user(), $memberProfile));
    }

    public function history(Request $request): View
    {
        $memberProfile = $this->authorizeMember($request);

        return view('member.history', $this->memberPortalService->historyData($request->user(), $memberProfile));
    }

    private function authorizeMember(Request $request): MemberProfile
    {
        Gate::authorize('viewMemberPortal', $request->user());

        return $this->memberPortalService->profileFor($request->user());
    }
}
