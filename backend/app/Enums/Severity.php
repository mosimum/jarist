<?php

namespace App\Enums;

enum Severity: string
{
    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'بحرانی',
            self::High => 'زیاد',
            self::Medium => 'متوسط',
            self::Low => 'کم',
            self::Info => 'اطلاع',
        };
    }
}
