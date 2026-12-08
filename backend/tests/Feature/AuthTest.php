<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_can_be_sent_and_stored_hashed(): void
    {
        $response = $this->postJson('/api/v1/auth/otp/send', ['phone' => '09121112233']);

        $response->assertOk()->assertJsonPath('data.sent', true);

        $otp = OtpCode::first();
        $this->assertNotNull($otp);
        $this->assertNotSame('12345', $otp->code_hash);
    }

    public function test_valid_otp_creates_user_and_organization(): void
    {
        $phone = '09121112233';

        OtpCode::create([
            'phone' => $phone,
            'purpose' => 'login',
            'code_hash' => Hash::make('54321'),
            'expires_at' => now()->addMinutes(2),
        ]);

        $response = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $phone,
            'code' => '54321',
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['user', 'token']]);

        $user = User::where('phone', $phone)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->defaultOrganization());
        $this->assertSame(100, $user->defaultOrganization()->credit_balance);
    }

    public function test_wrong_otp_is_rejected(): void
    {
        $phone = '09121112233';

        OtpCode::create([
            'phone' => $phone,
            'purpose' => 'login',
            'code_hash' => Hash::make('54321'),
            'expires_at' => now()->addMinutes(2),
        ]);

        $response = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $phone,
            'code' => '11111',
        ]);

        $response->assertStatus(422);
        $this->assertNull(User::where('phone', $phone)->first());
    }
}
