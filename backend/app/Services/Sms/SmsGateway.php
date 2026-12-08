<?php

namespace App\Services\Sms;

interface SmsGateway
{
    /**
     * @return array{ok: bool, id: ?string, error: ?string}
     */
    public function send(string $phone, string $message): array;

    /**
     * @param  list<string>  $values
     * @return array{ok: bool, id: ?string, error: ?string}
     */
    public function sendPattern(string $phone, string $patternCode, array $values): array;

    public function name(): string;
}
