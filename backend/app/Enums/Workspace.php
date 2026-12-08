<?php

namespace App\Enums;

enum Workspace: string
{
    case Seo = 'seo';
    case Optimize = 'optimize';
    case Care = 'care';
    case Content = 'content';
    case Branding = 'branding';
    case Web = 'web';
    case Marketing = 'marketing';
    case Workflow = 'workflow';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Seo => 'سئو سایت',
            self::Optimize => 'بهینه‌سازی سایت',
            self::Care => 'پشتیبانی سایت',
            self::Content => 'تولید محتوا',
            self::Branding => 'برندینگ',
            self::Web => 'طراحی سایت',
            self::Marketing => 'مارکتینگ',
            self::Workflow => 'ساخت ورک‌فلو',
            self::General => 'گفت‌وگوی عمومی',
        };
    }

    public function requiresProject(): bool
    {
        return in_array($this, [self::Seo, self::Optimize, self::Care, self::Web, self::Marketing], true);
    }

    public function requiresSite(): bool
    {
        return in_array($this, [self::Seo, self::Optimize, self::Care], true);
    }
}
