<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            // Southeast Asia Origins
            [
                'name' => 'Port of Tanjung Priok',
                'code' => 'IDJKT',
                'type' => 'PORT',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'region' => 'Southeast Asia',
                'latitude' => -6.1045000,
                'longitude' => 106.8805000,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'name' => 'Port of Singapore',
                'code' => 'SGSIN',
                'type' => 'PORT',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'region' => 'Southeast Asia',
                'latitude' => 1.2644000,
                'longitude' => 103.8220000,
                'timezone' => 'Asia/Singapore',
            ],
            [
                'name' => 'Port Klang',
                'code' => 'MYPKG',
                'type' => 'PORT',
                'city' => 'Klang',
                'country' => 'Malaysia',
                'region' => 'Southeast Asia',
                'latitude' => 3.0006000,
                'longitude' => 101.3928000,
                'timezone' => 'Asia/Kuala_Lumpur',
            ],
            [
                'name' => 'Laem Chabang Port',
                'code' => 'THLCH',
                'type' => 'PORT',
                'city' => 'Chonburi',
                'country' => 'Thailand',
                'region' => 'Southeast Asia',
                'latitude' => 13.0815000,
                'longitude' => 100.8835000,
                'timezone' => 'Asia/Bangkok',
            ],
            [
                'name' => 'Changi Airfreight Centre',
                'code' => 'SIN',
                'type' => 'AIRPORT',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'region' => 'Southeast Asia',
                'latitude' => 1.3644000,
                'longitude' => 103.9915000,
                'timezone' => 'Asia/Singapore',
            ],

            // Transit Hubs (SEA -> Europe Corridor)
            [
                'name' => 'Jebel Ali Port',
                'code' => 'AEJEA',
                'type' => 'HUB',
                'city' => 'Dubai',
                'country' => 'United Arab Emirates',
                'region' => 'Middle East',
                'latitude' => 25.0113000,
                'longitude' => 55.0612000,
                'timezone' => 'Asia/Dubai',
            ],
            [
                'name' => 'Port Said Suez Hub',
                'code' => 'EGPSD',
                'type' => 'HUB',
                'city' => 'Port Said',
                'country' => 'Egypt',
                'region' => 'North Africa',
                'latitude' => 31.2653000,
                'longitude' => 32.3019000,
                'timezone' => 'Africa/Cairo',
            ],

            // Europe Destinations
            [
                'name' => 'Port of Rotterdam',
                'code' => 'NLRTM',
                'type' => 'PORT',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'region' => 'Europe',
                'latitude' => 51.9244000,
                'longitude' => 4.4777000,
                'timezone' => 'Europe/Amsterdam',
            ],
            [
                'name' => 'Port of Hamburg',
                'code' => 'DEHAM',
                'type' => 'PORT',
                'city' => 'Hamburg',
                'country' => 'Germany',
                'region' => 'Europe',
                'latitude' => 53.5461000,
                'longitude' => 9.9661000,
                'timezone' => 'Europe/Berlin',
            ],
            [
                'name' => 'Port of Antwerp-Bruges',
                'code' => 'BEANR',
                'type' => 'PORT',
                'city' => 'Antwerp',
                'country' => 'Belgium',
                'region' => 'Europe',
                'latitude' => 51.2602000,
                'longitude' => 4.4028000,
                'timezone' => 'Europe/Brussels',
            ],
            [
                'name' => 'Frankfurt CargoCity',
                'code' => 'FRA',
                'type' => 'AIRPORT',
                'city' => 'Frankfurt',
                'country' => 'Germany',
                'region' => 'Europe',
                'latitude' => 50.0379000,
                'longitude' => 8.5622000,
                'timezone' => 'Europe/Berlin',
            ],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                ['code' => $location['code']],
                $location
            );
        }
    }
}
