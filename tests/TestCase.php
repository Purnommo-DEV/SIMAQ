<?php

namespace Tests;

use App\Enums\UserStatus;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        if (PHP_SAPI === 'cgi-fcgi') {
            $this->withoutMiddleware([
                ValidateCsrfToken::class,
                VerifyCsrfToken::class,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $profileAttributes
     * @param  array<string, mixed>  $userAttributes
     * @return array{0:User,1:MemberProfile}
     */
    protected function createMember(array $profileAttributes = [], array $userAttributes = []): array
    {
        $name = $userAttributes['name']
            ?? $profileAttributes['full_name']
            ?? fake()->name();
        unset($profileAttributes['full_name']);

        $user = User::factory()
            ->asMember($profileAttributes)
            ->create([
                ...$userAttributes,
                'name' => $name,
            ]);
        $memberProfile = $user->memberProfiles()
            ->wherePivot('status', UserStatus::Active->value)
            ->firstOrFail();

        return [$user, $memberProfile];
    }

    /**
     * @param  array<string, mixed>  $profileAttributes
     * @param  array<string, mixed>  $userAttributes
     */
    protected function createMemberProfile(array $profileAttributes = [], array $userAttributes = []): MemberProfile
    {
        return $this->createMember($profileAttributes, $userAttributes)[1];
    }
}
