<?php

namespace App\Support;

use App\Modules\Content\Services\SiteSettingService;

class WhatsappLinkBuilder
{
    public function __construct(private readonly SiteSettingService $settings) {}

    public function build(string $message): string
    {
        $number = preg_replace('/\D/', '', $this->settings->get('whatsapp_number', ''));

        return sprintf('https://wa.me/%s?text=%s', $number, rawurlencode($message));
    }
}
