<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Stylist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StylistServiceSeeder extends Seeder
{
    public function run(): void
    {
        $stylistIds = Stylist::query()->pluck('stylist_id');
        $serviceIds = Service::query()->pluck('service_id');

        foreach ($stylistIds as $stylistId) {
            foreach ($serviceIds as $serviceId) {
                DB::table('stylist_services')->upsert(
                    [
                        'stylist_id' => $stylistId,
                        'service_id' => $serviceId,
                    ],
                    ['stylist_id', 'service_id'],
                    []
                );
            }
        }
    }
}