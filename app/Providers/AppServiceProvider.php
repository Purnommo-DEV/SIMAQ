<?php

namespace App\Providers;

use App\Models\AttendanceSession;
use App\Models\Faq;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\IslamicQuote;
use App\Models\LearningJournal;
use App\Models\PublicRegistration;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use App\Policies\AttendanceSessionPolicy;
use App\Policies\FaqPolicy;
use App\Policies\GroupMemberPolicy;
use App\Policies\GroupPolicy;
use App\Policies\IslamicQuotePolicy;
use App\Policies\LearningJournalPolicy;
use App\Policies\PublicRegistrationPolicy;
use App\Policies\RolePolicy;
use App\Policies\SchedulePolicy;
use App\Policies\TeacherPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // if (app()->environment('local')) {
        //     URL::forceScheme('https');
        // }
        Gate::define('viewReports', fn ($user) => $user->can('laporan.view'));

        Gate::policy(AttendanceSession::class, AttendanceSessionPolicy::class);
        Gate::policy(Faq::class, FaqPolicy::class);
        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(GroupMember::class, GroupMemberPolicy::class);
        Gate::policy(IslamicQuote::class, IslamicQuotePolicy::class);
        Gate::policy(LearningJournal::class, LearningJournalPolicy::class);
        Gate::policy(PublicRegistration::class, PublicRegistrationPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Schedule::class, SchedulePolicy::class);
        Gate::policy(Teacher::class, TeacherPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
