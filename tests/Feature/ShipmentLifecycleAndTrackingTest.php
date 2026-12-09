<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentLifecycleAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $customer;
    private Carrier $carrier;
    private Location $origin;
    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create(['name' => 'Op', 'email' => 'op@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::OPERATOR, 'is_active' => true]);
        $this->customer = User::create(['name' => 'Cust', 'email' => 'cust@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::CUSTOMER, 'is_active' => true]);
        $this->carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAERSK', 'type' => 'SEA', 'is_active' => true]);
        $this->origin = Location::create(['name' => 'Singapore', 'code' => 'SGSIN', 'type' => 'PORT', 'city' => 'Singapore', 'country' => 'Singapore', 'region' => 'Southeast Asia', 'latitude' => 1.26, 'longitude' => 103.82]);
        $this->destination = Location::create(['name' => 'Rotterdam', 'code' => 'NLRTM', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'region' => 'Europe', 'latitude' => 51.92, 'longitude' => 4.47]);
    }

    public function test_operator_can_create_shipment_with_initial_created_event(): void
    {
        Sanctum::actingAs($this->operator);

        $response = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 1500,
            'volume' => 12,
            'expected_departure' => now()->addDay()->toIso8601String(),
            'expected_arrival' => now()->addDays(21)->toIso8601String(),
            'items' => [
                ['name' => 'PCB Modules', 'quantity' => 50, 'unit' => 'CTN', 'weight' => 1500, 'hs_code' => '8542.31'],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.current_status', 'CREATED')
            ->assertJsonCount(1, 'data.tracking_events');
    }

    public function test_strict_forward_lifecycle_transitions_succeed_until_delivered(): void
    {
        Sanctum::actingAs($this->operator);

        $createRes = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL',
            'weight' => 500,
            'volume' => 5,
            'expected_departure' => now()->addHour()->toIso8601String(),
            'expected_arrival' => now()->addDays(20)->toIso8601String(),
            'items' => [
                ['name' => 'Sample Goods', 'quantity' => 10, 'unit' => 'CTN', 'weight' => 500],
            ],
        ]);

        $shipmentId = $createRes->json('data.id');

        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $idx => $status) {
            $this->postJson("/api/shipments/{$shipmentId}/status", [
                'status' => $status,
                'description' => "Transitioned to {$status}",
                'event_time' => now()->addMinutes($idx + 1)->toIso8601String(),
            ])->assertStatus(200)
                ->assertJsonPath('data.current_status', $status);
        }

        // Terminal DELIVERED shipment cannot transition further
        $this->postJson("/api/shipments/{$shipmentId}/status", [
            'status' => 'IN_TRANSIT',
            'description' => 'Attempt rollback',
        ])->assertStatus(422);
    }

    public function test_skipping_status_returns_422(): void
    {
        Sanctum::actingAs($this->operator);

        $createRes = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL',
            'weight' => 500,
            'volume' => 5,
            'expected_departure' => now()->addHour()->toIso8601String(),
            'expected_arrival' => now()->addDays(20)->toIso8601String(),
            'items' => [
                ['name' => 'Sample Goods', 'quantity' => 10, 'unit' => 'CTN', 'weight' => 500],
            ],
        ]);

        $shipmentId = $createRes->json('data.id');

        // Cannot jump directly from CREATED to IN_TRANSIT
        $this->postJson("/api/shipments/{$shipmentId}/status", [
            'status' => 'IN_TRANSIT',
            'description' => 'Illegal skip',
        ])->assertStatus(422);
    }

    public function test_chronological_tracking_event_rejects_earlier_timestamp(): void
    {
        Sanctum::actingAs($this->operator);

        $createRes = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL',
            'weight' => 500,
            'volume' => 5,
            'expected_departure' => now()->addHour()->toIso8601String(),
            'expected_arrival' => now()->addDays(20)->toIso8601String(),
            'items' => [
                ['name' => 'Sample Goods', 'quantity' => 10, 'unit' => 'CTN', 'weight' => 500],
            ],
        ]);

        $shipmentId = $createRes->json('data.id');

        $this->postJson("/api/shipments/{$shipmentId}/tracking", [
            'location_name' => 'Invalid Past Checkpoint',
            'description' => 'Backdated event',
            'event_time' => now()->subDays(5)->toIso8601String(),
        ])->assertStatus(422);
    }
}
