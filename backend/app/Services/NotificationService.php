<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\User;
use App\Models\UserNotification;

class NotificationService
{
    public function __construct(private readonly SmsService $sms) {}

    public function notifyUser(User $user, string $type, string $title, ?string $body = null, ?string $actionUrl = null, ?string $organizationId = null): void
    {
        UserNotification::create([
            'user_id' => $user->id,
            'organization_id' => $organizationId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
        ]);
    }

    public function notifyOrganization(string $organizationId, string $type, string $title, ?string $body = null, ?string $actionUrl = null): void
    {
        Membership::query()
            ->where('organization_id', $organizationId)
            ->whereIn('role', ['owner', 'admin'])
            ->with('user')
            ->each(function (Membership $membership) use ($organizationId, $type, $title, $body, $actionUrl) {
                if (! $membership->user) {
                    return;
                }

                $this->notifyUser($membership->user, $type, $title, $body, $actionUrl, $organizationId);
            });
    }

    public function alertSms(string $phone, string $message): void
    {
        $this->sms->sendAlert($phone, $message);
    }
}
