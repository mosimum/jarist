<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountProvisioningService;
use App\Services\AuditLogService;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly AccountProvisioningService $accounts,
        private readonly AuditLogService $audit,
    ) {}

    public function sendOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $result = $this->otp->send($data['phone'], $request->ip());

        return ApiResponse::ok($result);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'min:4', 'max:8'],
        ]);

        $user = $this->otp->verify($data['phone'], $data['code']);

        if ($request->hasSession()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        $token = $user->createToken('pwa')->plainTextToken;

        $this->audit->record($user, 'auth.login', [
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);

        return ApiResponse::ok([
            'user' => $this->userPayload($user),
            'token' => $token,
        ]);
    }

    public function me(Request $request)
    {
        return ApiResponse::ok([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => ['nullable', 'in:fa,en'],
        ]);

        $user->update($data);

        $this->audit->record($user, 'profile.updated', [
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'after' => $data,
        ]);

        return ApiResponse::ok(['user' => $this->userPayload($user->fresh())]);
    }

    public function onboarding(Request $request)
    {
        $user = $request->user();
        $organization = $user->defaultOrganization()
            ?? $this->accounts->ensurePersonalOrganization($user);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'organization_name' => ['nullable', 'string', 'max:160'],
            'project_name' => ['required', 'string', 'max:160'],
            'project_type' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:2000'],
            'industry' => ['nullable', 'string', 'max:80'],
            'audience' => ['nullable', 'string', 'max:200'],
            'goals' => ['nullable', 'array'],
            'goals.*' => ['string', 'max:80'],
            'site_url' => ['nullable', 'url', 'max:2048'],
            'site_name' => ['nullable', 'string', 'max:160'],
            'platform' => ['nullable', 'in:wordpress,woocommerce,shopify,custom,other'],
        ]);

        $project = $this->accounts->completeOnboarding($user, $organization, $data);

        $this->audit->record($user, 'onboarding.completed', [
            'organization_id' => $organization->id,
            'project_id' => $project->id,
        ]);

        return ApiResponse::ok([
            'user' => $this->userPayload($user->fresh()),
            'organization' => $organization->fresh(),
            'project' => $project->load('sites'),
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        $request->user()?->currentAccessToken()?->delete();

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($user) {
            $this->audit->record($user, 'auth.logout', [
                'subject_type' => 'user',
                'subject_id' => $user->id,
            ]);
        }

        return ApiResponse::ok(['logged_out' => true]);
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();

        if ($request->hasSession()) {
            $request->session()->invalidate();
        }

        return ApiResponse::ok(['logged_out' => true]);
    }

    private function userPayload(User $user): array
    {
        $organizations = $user->organizations()->withPivot('role')->get();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'locale' => $user->locale,
            'is_admin' => $user->isAdmin(),
            'onboarded' => $user->isOnboarded(),
            'created_at' => $user->created_at,
            'organizations' => $organizations->map(fn ($org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'role' => $org->pivot->role,
                'credit_balance' => $org->credit_balance,
                'plan_key' => $org->plan_key,
            ]),
        ];
    }
}
