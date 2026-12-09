<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_returns_sanctum_token_with_valid_credentials(): void
    {
        $user = User::create([
            'name' => 'Operator One',
            'email' => 'operator@cargotrace.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::OPERATOR,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'role']]);
    }

    public function test_api_login_returns_401_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'Operator One',
            'email' => 'operator@cargotrace.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::OPERATOR,
            'is_active' => true,
        ]);

        $this->postJson('/api/login', [
            'email' => 'operator@cargotrace.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_unauthenticated_api_request_returns_401(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401);
    }

    public function test_customer_cannot_create_shipment_and_receives_403(): void
    {
        $customer = User::create([
            'name' => 'Customer A',
            'email' => 'custA@cargotrace.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::CUSTOMER,
            'is_active' => true,
        ]);

        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments', [])->assertStatus(403);
    }

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $custA = User::create([
            'name' => 'Customer A',
            'email' => 'custA@cargotrace.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::CUSTOMER,
            'is_active' => true,
        ]);
        $custB = User::create([
            'name' => 'Customer B',
            'email' => 'custB@cargotrace.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::CUSTOMER,
            'is_active' => true,
        ]);

        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAERSK', 'type' => 'SEA', 'is_active' => true]);
        $origin = Location::create(['name' => 'Singapore', 'code' => 'SGSIN', 'type' => 'PORT', 'city' => 'Singapore', 'country' => 'Singapore', 'region' => 'Southeast Asia', 'latitude' => 1.26, 'longitude' => 103.82]);
        $dest = Location::create(['name' => 'Rotterdam', 'code' => 'NLRTM', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'region' => 'Europe', 'latitude' => 51.92, 'longitude' => 4.47]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-2026-90001',
            'customer_id' => $custA->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'GENERAL',
            'weight' => 1000,
            'volume' => 10,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(20),
            'current_status' => ShipmentStatus::CREATED,
        ]);

        Sanctum::actingAs($custB);
        $this->getJson("/api/shipments/{$shipment->id}")->assertStatus(403);

        Sanctum::actingAs($custA);
        $this->getJson("/api/shipments/{$shipment->id}")->assertStatus(200);
    }

    public function test_operator_cannot_delete_shipment_while_admin_can(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::ADMIN, 'is_active' => true]);
        $operator = User::create(['name' => 'Op', 'email' => 'op@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::OPERATOR, 'is_active' => true]);
        $cust = User::create(['name' => 'Cust', 'email' => 'cust@cargotrace.test', 'password' => Hash::make('password123'), 'role' => UserRole::CUSTOMER, 'is_active' => true]);

        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAERSK', 'type' => 'SEA', 'is_active' => true]);
        $origin = Location::create(['name' => 'Jakarta', 'code' => 'IDJKT', 'type' => 'PORT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'region' => 'Southeast Asia', 'latitude' => -6.10, 'longitude' => 106.88]);
        $dest = Location::create(['name' => 'Hamburg', 'code' => 'DEHAM', 'type' => 'PORT', 'city' => 'Hamburg', 'country' => 'Germany', 'region' => 'Europe', 'latitude' => 53.54, 'longitude' => 9.96]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-2026-90002',
            'customer_id' => $cust->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 500,
            'volume' => 5,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(25),
            'current_status' => ShipmentStatus::CREATED,
        ]);

        Sanctum::actingAs($operator);
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertStatus(200);
    }

    public function test_customer_web_access_is_restricted_to_shipments_exceptions_and_notifications(): void
    {
        $customer = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'siti@cargotrace.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::CUSTOMER,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->get('/shipments')->assertStatus(200);
        $this->actingAs($customer)->get('/exceptions')->assertStatus(200);
        $this->actingAs($customer)->get('/notifications')->assertStatus(200);

        $this->actingAs($customer)->get('/dashboard')->assertStatus(403);
        $this->actingAs($customer)->get('/world-map')->assertStatus(403);
        $this->actingAs($customer)->get('/carriers')->assertStatus(403);
        $this->actingAs($customer)->get('/locations')->assertStatus(403);
        $this->actingAs($customer)->get('/users')->assertStatus(403);
        $this->actingAs($customer)->get('/audit-logs')->assertStatus(403);
    }
}
