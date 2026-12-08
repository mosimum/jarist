<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithOrg(string $phone): array
    {
        $user = User::create(['phone' => $phone, 'name' => 'Test', 'status' => 'active']);
        $org = Organization::create(['name' => 'Org '.$phone, 'owner_id' => $user->id]);
        Membership::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => 'owner']);

        return [$user, $org];
    }

    public function test_user_cannot_access_other_organization_project(): void
    {
        [$userA, $orgA] = $this->userWithOrg('09120000001');
        [$userB, $orgB] = $this->userWithOrg('09120000002');

        $projectB = Project::create([
            'organization_id' => $orgB->id,
            'name' => 'Secret Project',
            'type' => 'business',
            'created_by' => $userB->id,
        ]);

        Sanctum::actingAs($userA);

        $this->getJson('/api/v1/projects/'.$projectB->id)->assertStatus(404);
        $this->getJson('/api/v1/projects/'.$projectB->id.'/seo/overview')->assertStatus(404);
    }

    public function test_user_cannot_access_other_organization_invoice(): void
    {
        [$userA] = $this->userWithOrg('09120000001');
        [, $orgB] = $this->userWithOrg('09120000002');

        $invoice = Invoice::create([
            'organization_id' => $orgB->id,
            'number' => 'JR-TEST-1',
            'title' => 'Secret Invoice',
            'amount_toman' => 100000,
            'total_toman' => 100000,
            'status' => 'open',
            'source' => 'topup',
        ]);

        Sanctum::actingAs($userA);

        $this->getJson('/api/v1/invoices/'.$invoice->id)->assertStatus(404);
        $this->postJson('/api/v1/invoices/'.$invoice->id.'/pay')->assertStatus(404);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/projects')->assertStatus(401);
        $this->getJson('/api/v1/wallet')->assertStatus(401);
    }
}
