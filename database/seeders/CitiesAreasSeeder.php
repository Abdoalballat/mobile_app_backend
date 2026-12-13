<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\City;
use Illuminate\Database\Seeder;

// php artisan db:seed --class=CitiesAreasSeeder
class CitiesAreasSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'القاهرة'  => ['مدينة نصر', 'المعادي', 'التجمع الخامس', 'مصر الجديدة'],
            'الجيزة'   => ['الدقي', 'الهرم', 'الشيخ زايد', '6 أكتوبر'],
            'الدقهلية' => ['المنصورة', 'ميت غمر', 'السنبلاوين', 'طلخا'],
        ];

        foreach ($data as $cityName => $areas) {
            $city = City::firstOrCreate(['name' => $cityName]);

            foreach ($areas as $areaName) {
                Area::firstOrCreate(['city_id' => $city->id, 'name' => $areaName]);
            }
        }
    }
}
