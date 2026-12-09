<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public function __construct(
        private readonly TrackingService $trackingService,
        private readonly EtaService $etaService,
        private readonly AuditService $auditService
    ) {}

    /**
     * Create a new shipment, its cargo items, and initial CREATED tracking event.
     *
     * @param  array<string, mixed>  $data
     */
    public function createShipment(array $data, User $actor): Shipment
    {
        if ((int) $data['origin_id'] === (int) $data['destination_id']) {
            throw new DomainRuleException('Origin and destination locations must be different.');
        }

        $expectedDeparture = Carbon::parse($data['expected_departure']);
        $expectedArrival = Carbon::parse($data['expected_arrival']);

        if ($expectedArrival->lte($expectedDeparture)) {
            throw new DomainRuleException('Expected arrival must be after expected departure.');
        }

        $estimatedArrival = isset($data['estimated_arrival'])
            ? Carbon::parse($data['estimated_arrival'])
            : $expectedArrival->copy();

        return DB::transaction(function () use ($data, $actor, $expectedDeparture, $expectedArrival, $estimatedArrival): Shipment {
            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber();

            $shipment = new Shipment([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'cargo_type' => $data['cargo_type'],
                'weight' => $data['weight'],
                'volume' => $data['volume'],
                'expected_departure' => $expectedDeparture,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'current_status' => ShipmentStatus::CREATED,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $delayEval = $this->etaService->evaluateDelay($shipment, $estimatedArrival);
            $shipment->is_delayed = $delayEval['is_delayed'];
            $shipment->delay_minutes = $delayEval['delay_minutes'];
            $shipment->save();

            foreach ($data['items'] ?? [] as $itemData) {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'sku' => $itemData['sku'] ?? null,
                    'name' => $itemData['name'],
                    'description' => $itemData['description'] ?? null,
                    'quantity' => $itemData['quantity'],
                    'unit' => $itemData['unit'] ?? 'CTN',
                    'weight' => $itemData['weight'],
                    'volume' => $itemData['volume'] ?? null,
                    'declared_value' => $itemData['declared_value'] ?? null,
                    'hs_code' => $itemData['hs_code'] ?? null,
                ]);
            }

            $origin = Location::find($shipment->origin_id);

            $this->trackingService->appendEvent($shipment, [
                'location_id' => $origin?->id,
                'status' => ShipmentStatus::CREATED,
                'location_name' => $origin ? "{$origin->name}, {$origin->country}" : 'Origin Facility',
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Shipment order registered in CargoTrace.',
                'event_time' => now(),
            ], $actor);

            $this->auditService->log(
                $actor,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                null,
                $shipment->only(['shipment_number', 'customer_id', 'carrier_id', 'current_status'])
            );

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    /**
     * Update shipment metadata (blocked for terminal DELIVERED shipments).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        if ($shipment->current_status->isTerminal()) {
            throw new DomainRuleException('Delivered shipments are terminal and cannot be edited.');
        }

        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $oldValues = $shipment->only([
                'carrier_id', 'cargo_type', 'weight', 'volume',
                'expected_departure', 'expected_arrival', 'estimated_arrival', 'notes',
            ]);

            $shipment->fill(array_intersect_key($data, array_flip([
                'carrier_id', 'cargo_type', 'weight', 'volume',
                'expected_departure', 'expected_arrival', 'estimated_arrival', 'notes',
            ])));

            if ($shipment->expected_arrival->lte($shipment->expected_departure)) {
                throw new DomainRuleException('Expected arrival must be after expected departure.');
            }

            $delayEval = $this->etaService->evaluateDelay($shipment);
            $shipment->is_delayed = $delayEval['is_delayed'];
            $shipment->delay_minutes = $delayEval['delay_minutes'];
            $shipment->save();

            $this->auditService->log(
                $actor,
                'SHIPMENT_UPDATED',
                'Shipment',
                $shipment->id,
                $oldValues,
                $shipment->only(array_keys($oldValues))
            );

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /**
     * Strictly transition shipment lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED.
     *
     * @param  array<string, mixed>  $eventData
     */
    public function transitionStatus(
        Shipment $shipment,
        ShipmentStatus $nextStatus,
        User $actor,
        array $eventData = []
    ): Shipment {
        $currentStatus = $shipment->current_status;

        if ($currentStatus->isTerminal()) {
            throw new DomainRuleException(
                "Shipment {$shipment->shipment_number} is already DELIVERED (terminal state) and cannot transition."
            );
        }

        if (! $currentStatus->canTransitionTo($nextStatus)) {
            $allowed = implode(', ', array_map(fn (ShipmentStatus $s) => $s->value, $currentStatus->allowedNextStatuses()));
            throw new DomainRuleException(
                "Invalid status transition from {$currentStatus->value} to {$nextStatus->value}. Allowed next status: {$allowed}."
            );
        }

        return DB::transaction(function () use ($shipment, $currentStatus, $nextStatus, $actor, $eventData): Shipment {
            $eventTime = isset($eventData['event_time'])
                ? Carbon::parse($eventData['event_time'])
                : now();

            $this->trackingService->appendEvent($shipment, [
                'location_id' => $eventData['location_id'] ?? null,
                'status' => $nextStatus,
                'location_name' => $eventData['location_name'] ?? null,
                'latitude' => $eventData['latitude'] ?? null,
                'longitude' => $eventData['longitude'] ?? null,
                'description' => $eventData['description'] ?? "Status transitioned to {$nextStatus->label()}.",
                'event_time' => $eventTime,
                'estimated_arrival' => $eventData['estimated_arrival'] ?? null,
            ], $actor, $nextStatus === ShipmentStatus::DELIVERED);

            $shipment->refresh();
            $shipment->current_status = $nextStatus;

            if ($nextStatus === ShipmentStatus::DELIVERED) {
                $shipment->actual_arrival = $eventTime;
                $delayEval = $this->etaService->evaluateDelay($shipment, $eventTime);
                $shipment->is_delayed = $delayEval['is_delayed'];
                $shipment->delay_minutes = $delayEval['delay_minutes'];
            }

            $shipment->save();

            $this->auditService->log(
                $actor,
                'STATUS_CHANGED',
                'Shipment',
                $shipment->id,
                ['current_status' => $currentStatus->value],
                ['current_status' => $nextStatus->value]
            );

            if ($shipment->customer) {
                $this->auditService->notify(
                    $shipment->customer,
                    'STATUS_CHANGED',
                    "Shipment {$shipment->shipment_number}: {$nextStatus->label()}",
                    "Your shipment {$shipment->shipment_number} status is now {$nextStatus->value}.",
                    $shipment,
                    ['status' => $nextStatus->value]
                );
            }

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'trackingEvents']);
        });
    }

    private function generateShipmentNumber(): string
    {
        $year = now()->format('Y');
        $latestId = (int) Shipment::max('id') + 1;

        return sprintf('CT-%s-%05d', $year, $latestId);
    }
}
