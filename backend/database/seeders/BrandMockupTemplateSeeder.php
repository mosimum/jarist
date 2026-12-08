<?php

namespace Database\Seeders;

use App\Models\BrandMockupTemplate;
use Illuminate\Database\Seeder;

class BrandMockupTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'کارت ویزیت روی میز',
                'type' => 'card',
                'base_path' => 'brand-mockups/base/cards.jpg',
                'corners' => [[430, 570], [820, 570], [820, 760], [430, 760]],
                'opacity' => 95,
                'sort' => 10,
                'source_url' => 'https://www.pexels.com/photo/blank-business-cards-on-table-6373880/',
                'license' => 'Pexels Free',
            ],
            [
                'name' => 'ست اداری روی میز',
                'type' => 'stationery',
                'base_path' => 'brand-mockups/base/stationery.jpg',
                'corners' => [[520, 600], [850, 600], [850, 780], [520, 780]],
                'opacity' => 95,
                'sort' => 20,
                'source_url' => 'https://www.pexels.com/photo/paper-sheets-and-pen-5420976/',
                'license' => 'Pexels Free',
            ],
            [
                'name' => 'لیوان سرامیکی',
                'type' => 'cup',
                'base_path' => 'brand-mockups/base/mugs.jpg',
                'corners' => [[480, 470], [660, 470], [670, 690], [470, 690]],
                'opacity' => 90,
                'sort' => 30,
                'source_url' => 'https://www.pexels.com/photo/two-ceramic-mugs-on-white-surface-6312175/',
                'license' => 'Pexels Free',
            ],
            [
                'name' => 'پرچم برند',
                'type' => 'flag',
                'base_path' => 'brand-mockups/base/flag.jpg',
                'corners' => [[500, 200], [700, 190], [715, 345], [495, 355]],
                'opacity' => 92,
                'sort' => 40,
                'source_url' => 'https://www.mockupworld.co/free/small-flag-mockup',
                'license' => 'MockupWorld Free',
            ],
            [
                'name' => 'ساک و بسته‌بندی',
                'type' => 'tote',
                'base_path' => 'brand-mockups/base/tote.jpg',
                'corners' => [[420, 560], [720, 560], [720, 780], [420, 780]],
                'opacity' => 90,
                'sort' => 50,
                'source_url' => 'https://www.pexels.com/photo/paper-cup-and-bag-on-white-surface-12039607/',
                'license' => 'Pexels Free',
            ],
        ];

        foreach ($templates as $template) {
            BrandMockupTemplate::updateOrCreate(
                ['name' => $template['name']],
                $template + ['blend_mode' => 'multiply', 'is_active' => true]
            );
        }
    }
}
