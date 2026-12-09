<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'name' => 'Maersk Line',
                'code' => 'MAERSK',
                'type' => 'SEA',
                'contact_email' => 'ops@maersk.example.com',
                'contact_phone' => '+45-3363-3363',
                'tracking_url_template' => 'https://www.maersk.com/tracking/{shipment_number}',
                'is_active' => true,
            ],
            [
                'name' => 'Mediterranean Shipping Company',
                'code' => 'MSC',
                'type' => 'SEA',
                'contact_email' => 'support@msc.example.com',
                'contact_phone' => '+41-22-703-8888',
                'tracking_url_template' => 'https://www.msc.com/track-a-shipment?agencyPath=msc&trackingNumber={shipment_number}',
                'is_active' => true,
            ],
            [
                'name' => 'CMA CGM Group',
                'code' => 'CMACGM',
                'type' => 'SEA',
                'contact_email' => 'asia-eu@cma-cgm.example.com',
                'contact_phone' => '+33-4-88-91-90-00',
                'tracking_url_template' => 'https://www.cma-cgm.com/ebusiness/tracking/search?Reference={shipment_number}',
                'is_active' => true,
            ],
            [
                'name' => 'DHL Global Forwarding',
                'code' => 'DHLGF',
                'type' => 'AIR',
                'contact_email' => 'airfreight@dhl.example.com',
                'contact_phone' => '+49-228-182-0',
                'tracking_url_template' => 'https://www.dhl.com/global-en/home/tracking.html?tracking-id={shipment_number}',
                'is_active' => true,
            ],
            [
                'name' => 'Singapore Airlines Cargo',
                'code' => 'SQCARGO',
                'type' => 'AIR',
                'contact_email' => 'cargo@singaporeair.example.com',
                'contact_phone' => '+65-6541-6688',
                'tracking_url_template' => null,
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(
                ['code' => $carrier['code']],
                $carrier
            );
        }
    }
}
