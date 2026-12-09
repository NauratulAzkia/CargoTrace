<?php

namespace Database\Seeders;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $operator1 = User::where('email', 'operator1@cargotrace.test')->firstOrFail();
        $operator2 = User::where('email', 'operator2@cargotrace.test')->firstOrFail();
        $cust1 = User::where('email', 'customer1@cargotrace.test')->firstOrFail();
        $cust2 = User::where('email', 'customer2@cargotrace.test')->firstOrFail();
        $cust3 = User::where('email', 'customer3@cargotrace.test')->firstOrFail();

        $maersk = Carrier::where('code', 'MAERSK')->firstOrFail();
        $msc = Carrier::where('code', 'MSC')->firstOrFail();
        $cma = Carrier::where('code', 'CMACGM')->firstOrFail();
        $dhl = Carrier::where('code', 'DHLGF')->firstOrFail();

        $jkt = Location::where('code', 'IDJKT')->firstOrFail();
        $sinPort = Location::where('code', 'SGSIN')->firstOrFail();
        $pkg = Location::where('code', 'MYPKG')->firstOrFail();
        $lch = Location::where('code', 'THLCH')->firstOrFail();
        $sinAir = Location::where('code', 'SIN')->firstOrFail();
        $jea = Location::where('code', 'AEJEA')->firstOrFail();
        $psd = Location::where('code', 'EGPSD')->firstOrFail();
        $rtm = Location::where('code', 'NLRTM')->firstOrFail();
        $ham = Location::where('code', 'DEHAM')->firstOrFail();
        $anr = Location::where('code', 'BEANR')->firstOrFail();
        $fra = Location::where('code', 'FRA')->firstOrFail();

        $now = Carbon::now();

        // 1. DELIVERED ON-TIME: Jakarta -> Rotterdam
        $s1 = Shipment::create([
            'shipment_number' => 'CT-2026-00001',
            'customer_id' => $cust1->id,
            'carrier_id' => $maersk->id,
            'origin_id' => $jkt->id,
            'destination_id' => $rtm->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 12450.00,
            'volume' => 42.50,
            'expected_departure' => $now->copy()->subDays(28),
            'expected_arrival' => $now->copy()->subDays(3),
            'estimated_arrival' => $now->copy()->subDays(3)->subHours(4),
            'actual_arrival' => $now->copy()->subDays(3)->subHours(2),
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'notes' => 'Semiconductor assemblies & industrial controllers.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s1->id,
            'sku' => 'ELC-IC-900',
            'name' => 'Industrial PCB Modules',
            'quantity' => 120,
            'unit' => 'CTN',
            'weight' => 8450.00,
            'volume' => 28.00,
            'declared_value' => 145000.00,
            'hs_code' => '8542.31',
        ]);
        ShipmentItem::create([
            'shipment_id' => $s1->id,
            'sku' => 'ELC-PWR-220',
            'name' => 'Power Supply Units',
            'quantity' => 80,
            'unit' => 'CTN',
            'weight' => 4000.00,
            'volume' => 14.50,
            'declared_value' => 64000.00,
            'hs_code' => '8504.40',
        ]);

        $this->seedTimeline($s1, $operator1, [
            [ShipmentStatus::CREATED, $jkt, $now->copy()->subDays(29), 'Shipment order registered in CargoTrace.'],
            [ShipmentStatus::BOOKED, $jkt, $now->copy()->subDays(28)->subHours(12), 'Booking confirmed with Maersk Line (Vessel: Maersk Eindhoven).'],
            [ShipmentStatus::PICKED_UP, $jkt, $now->copy()->subDays(28), 'Container gated-in at Port of Tanjung Priok.'],
            [ShipmentStatus::IN_TRANSIT, $sinPort, $now->copy()->subDays(25), 'Transshipment completed at Port of Singapore.'],
            [ShipmentStatus::IN_TRANSIT, $psd, $now->copy()->subDays(12), 'Suez Canal northbound transit cleared.'],
            [ShipmentStatus::DELIVERED, $rtm, $now->copy()->subDays(3)->subHours(2), 'Cargo cleared EU customs and delivered at Port of Rotterdam.'],
        ]);

        // 2. IN_TRANSIT + DELAYED (> 12h) + ACTIVE CUSTOMS_HOLD: Singapore -> Hamburg
        $s2 = Shipment::create([
            'shipment_number' => 'CT-2026-00002',
            'customer_id' => $cust1->id,
            'carrier_id' => $msc->id,
            'origin_id' => $sinPort->id,
            'destination_id' => $ham->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 9800.00,
            'volume' => 33.00,
            'expected_departure' => $now->copy()->subDays(18),
            'expected_arrival' => $now->copy()->addDays(2),
            'estimated_arrival' => $now->copy()->addDays(2)->addHours(30), // +30h > 12h threshold
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => true,
            'delay_minutes' => 1800,
            'notes' => 'Requires EU RoHS compliance certificate verification.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s2->id,
            'sku' => 'ELC-BAT-48V',
            'name' => 'Lithium Telecom Battery Packs',
            'quantity' => 60,
            'unit' => 'PLT',
            'weight' => 9800.00,
            'volume' => 33.00,
            'declared_value' => 210000.00,
            'hs_code' => '8507.60',
        ]);

        $this->seedTimeline($s2, $operator1, [
            [ShipmentStatus::CREATED, $sinPort, $now->copy()->subDays(20), 'Shipment created for PT Nusantara Electronics.'],
            [ShipmentStatus::BOOKED, $sinPort, $now->copy()->subDays(19), 'Space allocated on MSC Gülsün.'],
            [ShipmentStatus::PICKED_UP, $sinPort, $now->copy()->subDays(18), 'Loaded onto vessel at PSA Singapore Terminal.'],
            [ShipmentStatus::IN_TRANSIT, $psd, $now->copy()->subDays(4), 'Delayed at Port Said inspection queue pending HS 8507.60 docs.'],
        ]);

        ShipmentException::create([
            'shipment_id' => $s2->id,
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => ExceptionSeverity::HIGH,
            'status' => ExceptionStatus::INVESTIGATING,
            'description' => 'Customs hold triggered due to missing UN38.3 lithium battery test summary for HS code 8507.60.',
            'reported_by' => $operator2->id,
            'detected_at' => $now->copy()->subDays(4),
        ]);

        Notification::create([
            'user_id' => $cust1->id,
            'shipment_id' => $s2->id,
            'type' => 'EXCEPTION_RAISED',
            'title' => 'Customs Hold on CT-2026-00002',
            'message' => 'Shipment CT-2026-00002 is experiencing a 30h delay due to CUSTOMS_HOLD at Port Said Suez Hub.',
            'is_read' => false,
        ]);

        // 3. DELIVERED DELAYED (> 12h) with RESOLVED CUSTOMS_HOLD: Port Klang -> Antwerp
        $s3 = Shipment::create([
            'shipment_number' => 'CT-2026-00003',
            'customer_id' => $cust2->id,
            'carrier_id' => $cma->id,
            'origin_id' => $pkg->id,
            'destination_id' => $anr->id,
            'cargo_type' => 'PERISHABLE',
            'weight' => 18200.00,
            'volume' => 55.00,
            'expected_departure' => $now->copy()->subDays(32),
            'expected_arrival' => $now->copy()->subDays(6),
            'estimated_arrival' => $now->copy()->subDays(5)->addHours(6), // +30h
            'actual_arrival' => $now->copy()->subDays(5)->addHours(5),
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => true,
            'delay_minutes' => 1740,
            'notes' => 'Reefer container set at +4°C.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s3->id,
            'sku' => 'AGR-PALM-01',
            'name' => 'Refined Palm Kernel Fractions',
            'quantity' => 900,
            'unit' => 'CTN',
            'weight' => 18200.00,
            'volume' => 55.00,
            'declared_value' => 88500.00,
            'hs_code' => '1513.29',
        ]);

        $this->seedTimeline($s3, $operator2, [
            [ShipmentStatus::CREATED, $pkg, $now->copy()->subDays(33), 'Reefer shipment registered.'],
            [ShipmentStatus::BOOKED, $pkg, $now->copy()->subDays(32)->subHours(8), 'CMA CGM Marco Polo booking confirmed.'],
            [ShipmentStatus::PICKED_UP, $pkg, $now->copy()->subDays(32), 'Reefer container picked up at Port Klang Northport.'],
            [ShipmentStatus::IN_TRANSIT, $jea, $now->copy()->subDays(22), 'Transiting Jebel Ali Port; reefer temperature nominal.'],
            [ShipmentStatus::DELIVERED, $anr, $now->copy()->subDays(5)->addHours(5), 'Customs phytosanitary inspection cleared; delivered in Antwerp.'],
        ]);

        ShipmentException::create([
            'shipment_id' => $s3->id,
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => ExceptionSeverity::MEDIUM,
            'status' => ExceptionStatus::RESOLVED,
            'description' => 'Belgian Food Safety Agency (FASFC) random phytosanitary sampling at Antwerp.',
            'resolution_notes' => 'Phytosanitary certificate #MY-2026-8841 verified and container released.',
            'reported_by' => $operator2->id,
            'resolved_by' => $operator2->id,
            'detected_at' => $now->copy()->subDays(6),
            'resolved_at' => $now->copy()->subDays(5)->addHours(2),
        ]);

        // 4. IN_TRANSIT ON-TIME (Air Freight): Changi -> Frankfurt
        $s4 = Shipment::create([
            'shipment_number' => 'CT-2026-00004',
            'customer_id' => $cust3->id,
            'carrier_id' => $dhl->id,
            'origin_id' => $sinAir->id,
            'destination_id' => $fra->id,
            'cargo_type' => 'TEXTILES',
            'weight' => 1450.00,
            'volume' => 8.40,
            'expected_departure' => $now->copy()->subDays(2),
            'expected_arrival' => $now->copy()->addDay(),
            'estimated_arrival' => $now->copy()->addDay()->addHours(3), // +3h <= 12h threshold -> NOT delayed
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'notes' => 'High-priority seasonal apparel samples.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s4->id,
            'sku' => 'APP-WIN-2026',
            'name' => 'Technical Outerwear Collection',
            'quantity' => 50,
            'unit' => 'CTN',
            'weight' => 1450.00,
            'volume' => 8.40,
            'declared_value' => 76000.00,
            'hs_code' => '6201.40',
        ]);

        $this->seedTimeline($s4, $operator1, [
            [ShipmentStatus::CREATED, $sinAir, $now->copy()->subDays(3), 'Air waybill created.'],
            [ShipmentStatus::BOOKED, $sinAir, $now->copy()->subDays(2)->subHours(6), 'Booked on DHL Air Freight SIN-FRA.'],
            [ShipmentStatus::PICKED_UP, $sinAir, $now->copy()->subDays(2), 'Cargo accepted at Changi Airfreight Centre.'],
            [ShipmentStatus::IN_TRANSIT, $jea, $now->copy()->subDay(), 'Technical stopover at Dubai hub; on schedule.'],
        ]);

        // 5. PICKED_UP ON-TIME: Laem Chabang -> Rotterdam
        $s5 = Shipment::create([
            'shipment_number' => 'CT-2026-00005',
            'customer_id' => $cust3->id,
            'carrier_id' => $maersk->id,
            'origin_id' => $lch->id,
            'destination_id' => $rtm->id,
            'cargo_type' => 'MACHINERY',
            'weight' => 21000.00,
            'volume' => 60.00,
            'expected_departure' => $now->copy()->addHours(12),
            'expected_arrival' => $now->copy()->addDays(24),
            'estimated_arrival' => $now->copy()->addDays(24),
            'current_status' => ShipmentStatus::PICKED_UP,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'notes' => '40ft High-Cube container.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s5->id,
            'sku' => 'MCH-CNC-04',
            'name' => 'Precision CNC Milling Spindles',
            'quantity' => 12,
            'unit' => 'PLT',
            'weight' => 21000.00,
            'volume' => 60.00,
            'declared_value' => 310000.00,
            'hs_code' => '8459.61',
        ]);

        $this->seedTimeline($s5, $operator1, [
            [ShipmentStatus::CREATED, $lch, $now->copy()->subDays(2), 'Shipment registered.'],
            [ShipmentStatus::BOOKED, $lch, $now->copy()->subDay(), 'Maersk 40HC slot confirmed.'],
            [ShipmentStatus::PICKED_UP, $lch, $now->copy()->subHours(6), 'Container gated-in at Laem Chabang Terminal B4.'],
        ]);

        // 6. BOOKED: Jakarta -> Hamburg
        $s6 = Shipment::create([
            'shipment_number' => 'CT-2026-00006',
            'customer_id' => $cust2->id,
            'carrier_id' => $msc->id,
            'origin_id' => $jkt->id,
            'destination_id' => $ham->id,
            'cargo_type' => 'GENERAL',
            'weight' => 7500.00,
            'volume' => 25.00,
            'expected_departure' => $now->copy()->addDays(2),
            'expected_arrival' => $now->copy()->addDays(28),
            'estimated_arrival' => $now->copy()->addDays(28),
            'current_status' => ShipmentStatus::BOOKED,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'notes' => 'Awaiting exporter stuffing completion.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s6->id,
            'sku' => 'GEN-COF-100',
            'name' => 'Sumatra Arabica Green Beans',
            'quantity' => 125,
            'unit' => 'BAG',
            'weight' => 7500.00,
            'volume' => 25.00,
            'declared_value' => 42000.00,
            'hs_code' => '0901.11',
        ]);

        $this->seedTimeline($s6, $operator1, [
            [ShipmentStatus::CREATED, $jkt, $now->copy()->subDay(), 'Export order created.'],
            [ShipmentStatus::BOOKED, $jkt, $now->copy()->subHours(4), 'MSC vessel booking confirmed.'],
        ]);

        // 7. CREATED: Singapore -> Rotterdam
        $s7 = Shipment::create([
            'shipment_number' => 'CT-2026-00007',
            'customer_id' => $cust1->id,
            'carrier_id' => $cma->id,
            'origin_id' => $sinPort->id,
            'destination_id' => $rtm->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 5400.00,
            'volume' => 18.00,
            'expected_departure' => $now->copy()->addDays(4),
            'expected_arrival' => $now->copy()->addDays(30),
            'estimated_arrival' => $now->copy()->addDays(30),
            'current_status' => ShipmentStatus::CREATED,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'notes' => 'Draft shipment awaiting carrier booking confirmation.',
            'created_by' => $operator1->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s7->id,
            'sku' => 'ELC-SEN-55',
            'name' => 'IoT Telemetry Sensors',
            'quantity' => 200,
            'unit' => 'CTN',
            'weight' => 5400.00,
            'volume' => 18.00,
            'declared_value' => 98000.00,
            'hs_code' => '9031.80',
        ]);

        $this->seedTimeline($s7, $operator1, [
            [ShipmentStatus::CREATED, $sinPort, $now->copy()->subHours(2), 'Shipment initialized in CargoTrace.'],
        ]);

        // 8. DELIVERED ON-TIME: Singapore -> Antwerp (boosts On-Time Delivery Rate KPI)
        $s8 = Shipment::create([
            'shipment_number' => 'CT-2026-00008',
            'customer_id' => $cust3->id,
            'carrier_id' => $maersk->id,
            'origin_id' => $sinPort->id,
            'destination_id' => $anr->id,
            'cargo_type' => 'TEXTILES',
            'weight' => 11200.00,
            'volume' => 38.00,
            'expected_departure' => $now->copy()->subDays(35),
            'expected_arrival' => $now->copy()->subDays(10),
            'estimated_arrival' => $now->copy()->subDays(10),
            'actual_arrival' => $now->copy()->subDays(10)->subHours(5),
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_minutes' => 0,
            'notes' => 'Delivered ahead of schedule.',
            'created_by' => $operator2->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s8->id,
            'sku' => 'TEX-FAB-77',
            'name' => 'Organic Cotton Woven Rolls',
            'quantity' => 320,
            'unit' => 'ROL',
            'weight' => 11200.00,
            'volume' => 38.00,
            'declared_value' => 54000.00,
            'hs_code' => '5208.12',
        ]);

        $this->seedTimeline($s8, $operator2, [
            [ShipmentStatus::CREATED, $sinPort, $now->copy()->subDays(36), 'Order created.'],
            [ShipmentStatus::BOOKED, $sinPort, $now->copy()->subDays(35)->subHours(10), 'Booked on Maersk.'],
            [ShipmentStatus::PICKED_UP, $sinPort, $now->copy()->subDays(35), 'Picked up at PSA Singapore.'],
            [ShipmentStatus::IN_TRANSIT, $psd, $now->copy()->subDays(19), 'Passed Suez Canal on schedule.'],
            [ShipmentStatus::DELIVERED, $anr, $now->copy()->subDays(10)->subHours(5), 'Delivered at Port of Antwerp-Bruges.'],
        ]);

        AuditLog::create([
            'actor_id' => $operator1->id,
            'action' => 'SEED_INITIALIZED',
            'entity_type' => 'Shipment',
            'entity_id' => $s1->id,
            'old_values' => null,
            'new_values' => ['seeded_shipments' => 8, 'route' => 'Southeast Asia -> Europe'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'CargoTraceSeeder/1.0',
            'created_at' => $now,
        ]);
    }

    /**
     * @param  array<int, array{0: ShipmentStatus, 1: Location, 2: Carbon, 3: string}>  $events
     */
    private function seedTimeline(Shipment $shipment, User $actor, array $events): void
    {
        foreach ($events as [$status, $location, $eventTime, $description]) {
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $location->id,
                'status' => $status,
                'location_name' => "{$location->name}, {$location->country}",
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'description' => $description,
                'created_by' => $actor->id,
                'event_time' => $eventTime,
            ]);
        }
    }
}
