<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService
    ) {}

    /**
     * Append a new chronological tracking event without modifying historical events.
     *
     * @param  array<string, mixed>  $data
     */
    public function appendEvent(Shipment $shipment, array $data, User $actor, bool $allowDuringDeliveryTransition = false): TrackingEvent
    {
        if ($shipment->current_status->isTerminal() && ! $allowDuringDeliveryTransition) {
            throw new DomainRuleException(
                "Shipment {$shipment->shipment_number} is already DELIVERED. New tracking events cannot be added."
            );
        }

        $eventTime = isset($data['event_time'])
            ? Carbon::parse($data['event_time'])
            : now();

        $latestEvent = $shipment->trackingEvents()
            ->reorder('event_time', 'desc')
            ->orderByDesc('id')
            ->first();

        if ($latestEvent && $eventTime->lt($latestEvent->event_time)) {
            throw new DomainRuleException(
                "Event time ({$eventTime->toDateTimeString()}) cannot be earlier than the latest recorded event ({$latestEvent->event_time->toDateTimeString()})."
            );
        }

        $eventStatus = isset($data['status'])
            ? ($data['status'] instanceof ShipmentStatus ? $data['status'] : ShipmentStatus::from($data['status']))
            : $shipment->current_status;

        if (
            ! $allowDuringDeliveryTransition
            && $eventStatus !== $shipment->current_status
            && ! $shipment->current_status->canTransitionTo($eventStatus)
        ) {
            throw new DomainRuleException(
                "Invalid tracking event status transition from {$shipment->current_status->value} to {$eventStatus->value}."
            );
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $eventTime, $eventStatus): TrackingEvent {
            $locationName = $data['location_name'] ?? null;
            $latitude = $data['latitude'] ?? null;
            $longitude = $data['longitude'] ?? null;

            if (! empty($data['location_id'])) {
                $location = Location::find($data['location_id']);
                if ($location) {
                    $locationName = $locationName ?? "{$location->name}, {$location->country}";
                    $latitude = $latitude ?? $location->latitude;
                    $longitude = $longitude ?? $location->longitude;
                }
            }

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $data['location_id'] ?? null,
                'status' => $eventStatus,
                'location_name' => $locationName ?? 'In Transit Checkpoint',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'created_by' => $actor->id,
                'event_time' => $eventTime,
            ]);

            if (! empty($data['estimated_arrival'])) {
                $this->etaService->updateEstimatedArrival(
                    $shipment,
                    Carbon::parse($data['estimated_arrival']),
                    $actor
                );
            }

            $this->auditService->log(
                $actor,
                'TRACKING_EVENT_ADDED',
                'TrackingEvent',
                $event->id,
                null,
                [
                    'shipment_id' => $shipment->id,
                    'status' => $eventStatus->value,
                    'location_name' => $event->location_name,
                    'event_time' => $eventTime->toIso8601String(),
                ]
            );

            return $event;
        });
    }
}
