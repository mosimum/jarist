<x-filament-panels::page>
    <form wire:submit="save" class="grid gap-6">
        <x-filament::section heading="زرین‌پال" description="کلید فقط در سرور ذخیره و رمزنگاری می‌شود.">
            <div class="grid gap-4">
                <div>
                    <label class="fi-fo-field-wrp-label">Merchant ID</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="zarinpal_merchant_id" dir="ltr" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" />
                    </x-filament::input.wrapper>
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="zarinpal_sandbox" />
                    <span>حالت Sandbox</span>
                </label>
            </div>
        </x-filament::section>

        <x-filament::section heading="پیامک — Faraz SMS" description="برای OTP و اعلان‌های ضروری.">
            <div class="grid gap-4">
                <div>
                    <label class="fi-fo-field-wrp-label">درایور</label>
                    <x-filament::input.wrapper>
                        <select wire:model="sms_driver" class="fi-input block w-full">
                            <option value="log">Log (فقط توسعه)</option>
                            <option value="faraz">Faraz SMS</option>
                        </select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label">API Key</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" wire:model="sms_faraz_api_key" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label">شماره خط</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="sms_faraz_line_number" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label">کد الگوی OTP</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="sms_faraz_otp_pattern" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="گوگل" description="PageSpeed Insights و Search Console (OAuth).">
            <div class="grid gap-4">
                <div>
                    <label class="fi-fo-field-wrp-label">PageSpeed API Key</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" wire:model="google_pagespeed_api_key" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label">OAuth Client ID</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="google_client_id" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <label class="fi-fo-field-wrp-label">OAuth Client Secret</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" wire:model="google_client_secret" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </x-filament::section>

        <div>
            <x-filament::button type="submit">ذخیرهٔ تنظیمات</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
