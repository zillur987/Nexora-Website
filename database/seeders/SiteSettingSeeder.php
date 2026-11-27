<?php

namespace Database\Seeders;

use App\Services\Cms\SiteSettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(SiteSettingService $settings): void
    {
        $settings->update('general', [
            'site_name'   => 'Nexora Digital',
            'tagline'     => 'Technology that moves your business forward.',
            'footer_text' => '© ' . date('Y') . ' Nexora Digital. All rights reserved.',
        ]);

        $settings->update('contact', [
            'email'   => 'hello@nexoradigital.com',
            'phone'   => '+880 1XXX-XXXXXX',
            'address' => 'Dhaka, Bangladesh',
        ]);

        $settings->update('seo', [
            'meta_title'       => 'Nexora Digital — Software, Web & Automation Partner',
            'meta_description' => 'We build websites, custom software, mobile apps and automation that help ambitious teams grow.',
        ]);
    }
}
