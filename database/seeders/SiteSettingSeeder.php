<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'phone' => ['value' => '0707209779', 'is_public' => true],
            'whatsapp_number' => ['value' => '2250707209779', 'is_public' => true],
            'address' => ['value' => 'Abidjan, Côte d\'Ivoire', 'is_public' => true],
            'opening_hours' => ['value' => 'Lun - Sam, 8h - 18h', 'is_public' => true],
        ];

        foreach ($defaults as $key => $attributes) {
            SiteSetting::updateOrCreate(['key' => $key], $attributes);
        }
    }
}
