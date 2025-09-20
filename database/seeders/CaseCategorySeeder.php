<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CaseCategory;

class CaseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Perdata',
                'description' => 'Kasus hukum yang berkaitan dengan hak dan kewajiban perorangan atau badan hukum',
                'sort_order' => 1,
            ],
            [
                'name' => 'Pidana',
                'description' => 'Kasus hukum yang berkaitan dengan tindak pidana dan pelanggaran hukum',
                'sort_order' => 2,
            ],
            [
                'name' => 'Perburuhan',
                'description' => 'Kasus hukum yang berkaitan dengan hubungan kerja dan hak-hak pekerja',
                'sort_order' => 3,
            ],
            [
                'name' => 'Keluarga',
                'description' => 'Kasus hukum yang berkaitan dengan perkawinan, perceraian, dan hak asuh anak',
                'sort_order' => 4,
            ],
            [
                'name' => 'Konsumen',
                'description' => 'Kasus hukum yang berkaitan dengan perlindungan konsumen dan transaksi jual beli',
                'sort_order' => 5,
            ],
            [
                'name' => 'Perusahaan',
                'description' => 'Kasus hukum yang berkaitan dengan badan usaha, kontrak bisnis, dan investasi',
                'sort_order' => 6,
            ],
            [
                'name' => 'Properti',
                'description' => 'Kasus hukum yang berkaitan dengan tanah, bangunan, dan hak milik',
                'sort_order' => 7,
            ],
            [
                'name' => 'Lainnya',
                'description' => 'Kasus hukum lainnya yang tidak termasuk dalam kategori di atas',
                'sort_order' => 8,
            ],
        ];

        foreach ($categories as $category) {
            CaseCategory::create($category);
        }
    }
}
