<?php

namespace App\Http\Controllers\Dashboard;

use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StartScheduledMeetingRequest;
use App\Models\Schedule;
use App\Services\DashboardService;
use App\Services\JadwalHalaqohService;
use App\Services\MemberPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly MemberPortalService $memberPortalService,
        private readonly JadwalHalaqohService $jadwalHalaqohService,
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

    public function startMeeting(StartScheduledMeetingRequest $request, Schedule $schedule): JsonResponse
    {
        $occurrence = $this->jadwalHalaqohService->startMeeting($schedule, $request->user());

        return AjaxResponse::success('Pertemuan siap dimulai.', [
            'meeting' => [
                'schedule_id' => $occurrence->id,
                'group_id' => $occurrence->group_id,
                'meeting_date' => $occurrence->schedule_date?->format('Y-m-d'),
                'next_url' => route('absensi.index', [
                    'group_id' => $occurrence->group_id,
                    'meeting_date' => $occurrence->schedule_date?->format('Y-m-d'),
                ]),
            ],
        ]);
    }
}
