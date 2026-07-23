<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\MemberPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly MemberPortalService $memberPortalService,
    ) {}

    public function index(Request $request): View
    {
        if ($request->user()->isMember()) {
            Gate::authorize('viewMemberPortal', $request->user());
            $memberProfile = $this->memberPortalService->profileFor($request->user());

            return view('member.dashboard', $this->memberPortalService->dashboardData($request->user(), $memberProfile));
        }

        return view('dashboard.index', $this->dashboardService->foundationData($request->user()));
    }
}
