<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountProvisioningService
{
    public const TRIAL_CREDITS = 100;

    public function __construct(private readonly CreditService $credits) {}

    public function register(string $phone): User
    {
        return DB::transaction(function () use ($phone) {
            $user = User::create([
                'phone' => $phone,
                'name' => null,
                'status' => 'active',
                'locale' => 'fa',
            ]);

            $organization = Organization::create([
                'name' => 'حساب من',
                'owner_id' => $user->id,
                'type' => 'personal',
                'status' => 'active',
            ]);

            Membership::create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'role' => 'owner',
            ]);

            $this->credits->grant(
                $organization,
                self::TRIAL_CREDITS,
                'اعتبار هدیهٔ شروع',
                'welcome:'.$organization->id,
                ['type' => 'welcome'],
                $user,
            );

            return $user;
        });
    }

    public function completeOnboarding(User $user, Organization $organization, array $data): Project
    {
        return DB::transaction(function () use ($user, $organization, $data) {
            $project = Project::create([
                'organization_id' => $organization->id,
                'name' => $data['project_name'] ?? $data['business_name'] ?? 'پروژهٔ من',
                'type' => $data['project_type'] ?? 'business',
                'description' => $data['description'] ?? null,
                'industry' => $data['industry'] ?? null,
                'audience' => $data['audience'] ?? null,
                'goals' => $data['goals'] ?? [],
                'created_by' => $user->id,
                'status' => 'active',
            ]);

            if (! empty($data['site_url'])) {
                $project->sites()->create([
                    'organization_id' => $organization->id,
                    'name' => $data['site_name'] ?? $project->name,
                    'url' => $data['site_url'],
                    'platform' => $data['platform'] ?? 'wordpress',
                    'status' => 'pending',
                ]);
            }

            $user->update([
                'name' => $data['name'] ?? $user->name,
                'onboarding_completed_at' => now(),
            ]);

            if (! empty($data['organization_name'])) {
                $organization->update(['name' => $data['organization_name']]);
            }

            return $project;
        });
    }

    public function ensurePersonalOrganization(User $user): Organization
    {
        $organization = $user->defaultOrganization();

        if ($organization) {
            return $organization;
        }

        return DB::transaction(function () use ($user) {
            $organization = Organization::create([
                'name' => $user->name ?: 'حساب من',
                'owner_id' => $user->id,
                'type' => 'personal',
                'status' => 'active',
            ]);

            Membership::create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'role' => 'owner',
            ]);

            return $organization;
        });
    }
}
