<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtaDelayAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $customer;
    private Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create(['name' => 'Op', 'email' => 'op@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::OPERATOR, 'is_active' => true]);
        $this->customer = User::create(['name' => 'Cust', 'email' => 'cust@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::CUSTOMER, 'is_active' => true]);
        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAERSK', 'type' => 'SEA', 'is_active' => true]);
        $origin = Location::create(['name' => 'Singapore', 'code' => 'SGSIN', 'type' => 'PORT', 'city' => 'Singapore', 'country' => 'Singapore', 'region' => 'Southeast Asia', 'latitude' => 1.26, 'longitude' => 103.82]);
        $dest = Location::create(['name' => 'Rotterdam', 'code' => 'NLRTM', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'region' => 'Europe', 'latitude' => 51.92, 'longitude' => 4.47]);

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-2026-88001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 2000,
            'volume' => 15,
            'expected_departure' => now()->subDays(5),
            'expected_arrival' => now()->addDays(10),
            'estimated_arrival' => now()->addDays(10),
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);
    }

    public function test_eta_within_12_hour_threshold_does_not_flag_delayed(): void
    {
        $etaService = app(EtaService::class);
        $updated = $etaService->updateEstimatedArrival(
            $this->shipment,
            $this->shipment->expected_arrival->copy()->addHours(10),
            $this->operator
        );

        $this->assertFalse($updated->is_delayed);
        $this->assertSame(0, $updated->delay_minutes);
    }

    public function test_eta_exceeding_12_hour_threshold_flags_delayed_and_notifies_customer(): void
    {
        $etaService = app(EtaService::class);
        $updated = $etaService->updateEstimatedArrival(
            $this->shipment,
            $this->shipment->expected_arrival->copy()->addHours(18),
            $this->operator
        );

        $this->assertTrue($updated->is_delayed);
        $this->assertSame(18 * 60, $updated->delay_minutes);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'shipment_id' => $this->shipment->id,
            'type' => 'DELAY_ALERT',
        ]);
    }

    public function test_operator_can_report_and_resolve_customs_hold_exception(): void
    {
        Sanctum::actingAs($this->operator);

        $createRes = $this->postJson("/api/shipments/{$this->shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Missing commercial invoice signature.',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.type', 'CUSTOMS_HOLD')
            ->assertJsonPath('data.status', 'OPEN');

        $exceptionId = $createRes->json('data.id');

        // Resolving without notes fails validation (422)
        $this->patchJson("/api/exceptions/{$exceptionId}/status", [
            'status' => 'RESOLVED',
        ])->assertStatus(422);

        // Resolving with notes succeeds (200)
        $this->patchJson("/api/exceptions/{$exceptionId}/status", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Signed commercial invoice uploaded and cleared.',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'RESOLVED');
    }

    public function test_weather_api_endpoint_handles_external_http_response(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 14.5,
                    'wind_speed_10m' => 18.2,
                    'weather_code' => 2,
                ],
            ], 200),
        ]);

        Sanctum::actingAs($this->operator);

        $this->getJson('/api/weather?lat=51.92&lon=4.47')
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'temperature_c' => 14.5,
                'wind_speed_kmh' => 18.2,
                'condition' => 'Mainly clear',
                'risk_level' => 'LOW',
                'source' => 'Open-Meteo',
            ]);
    }
}
