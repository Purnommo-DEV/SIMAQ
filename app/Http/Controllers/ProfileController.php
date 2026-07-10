<?php

namespace App\Http\Controllers;

use App\Helpers\AjaxResponse;
use App\Http\Requests\UpdateProfilePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    public function show(): View
    {
        Gate::authorize('profile.view');

        return view('profile.show', [
            'user' => auth()->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profileService->update($request->user(), $request->validated());

        return AjaxResponse::success('Profile berhasil diperbarui.', [
            'user' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ]);
    }

    public function updatePassword(UpdateProfilePasswordRequest $request): JsonResponse
    {
        $this->profileService->updatePassword($request->user(), $request->string('password')->toString());

        return AjaxResponse::success('Password berhasil diperbarui.');
    }
}
