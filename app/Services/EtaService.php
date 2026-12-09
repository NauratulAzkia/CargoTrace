<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EtaService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function getDelayThresholdHours(): int
    {
        return (int) config('cargotrace.delay_threshold_hours', 12);
    }

    /**
     * Compare estimated/actual arrival against expected arrival using the configured threshold.
     *
     * @return array{is_delayed: bool, delay_minutes: int, threshold_hours: int}
     */
    public function evaluateDelay(Shipment $shipment, ?Carbon $referenceArrival = null): array
    {
        $thresholdHours = $this->getDelayThresholdHours();
        $thresholdMinutes = $thresholdHours * 60;

        $arrivalToCompare = $referenceArrival
            ?? $shipment->actual_arrival
            ?? $shipment->estimated_arrival;

        if (! $arrivalToCompare || ! $shipment->expected_arrival) {
            return [
                'is_delayed' => false,
                'delay_minutes' => 0,
                'threshold_hours' => $thresholdHours,
            ];
        }

        if ($arrivalToCompare->lte($shipment->expected_arrival)) {
            return [
                'is_delayed' => false,
                'delay_minutes' => 0,
                'threshold_hours' => $thresholdHours,
            ];
        }

        $diffMinutes = (int) $shipment->expected_arrival->diffInMinutes($arrivalToCompare);
        $isDelayed = $diffMinutes > $thresholdMinutes;

        return [
            'is_delayed' => $isDelayed,
            'delay_minutes' => $isDelayed ? $diffMinutes : 0,
            'threshold_hours' => $thresholdHours,
        ];
    }

    /**
     * Update a shipment's estimated arrival and trigger delay detection & alerts if threshold is exceeded.
     */
    public function updateEstimatedArrival(Shipment $shipment, Carbon $newEstimatedArrival, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $newEstimatedArrival, $actor): Shipment {
            $oldValues = [
                'estimated_arrival' => $shipment->estimated_arrival?->toIso8601String(),
                'is_delayed' => $shipment->is_delayed,
                'delay_minutes' => $shipment->delay_minutes,
            ];

            $wasDelayed = $shipment->is_delayed;
            $shipment->estimated_arrival = $newEstimatedArrival;

            $evaluation = $this->evaluateDelay($shipment, $newEstimatedArrival);
            $shipment->is_delayed = $evaluation['is_delayed'];
            $shipment->delay_minutes = $evaluation['delay_minutes'];
            $shipment->save();

            $this->auditService->log(
                $actor,
                'ETA_UPDATED',
                'Shipment',
                $shipment->id,
                $oldValues,
                [
                    'estimated_arrival' => $shipment->estimated_arrival->toIso8601String(),
                    'is_delayed' => $shipment->is_delayed,
                    'delay_minutes' => $shipment->delay_minutes,
                ]
            );

            if (! $wasDelayed && $shipment->is_delayed && $shipment->customer) {
                $delayHours = round($shipment->delay_minutes / 60, 1);
                $this->auditService->notify(
                    $shipment->customer,
                    'DELAY_ALERT',
                    "Delay Alert: {$shipment->shipment_number}",
                    "Shipment {$shipment->shipment_number} is delayed by {$delayHours} hours (exceeds {$evaluation['threshold_hours']}h threshold).",
                    $shipment,
                    ['delay_minutes' => $shipment->delay_minutes]
                );
            }

            return $shipment->fresh();
        });
    }

    /**
     * Compute Dashboard KPIs (including On-Time Delivery Rate).
     *
     * @return array<string, int|float>
     */
    public function calculateDashboardKpis(?User $user = null): array
    {
        $query = Shipment::query();

        if ($user && $user->isCustomer()) {
            $query->forCustomer($user->id);
        }

        $totalShipments = (clone $query)->count();
        $deliveredQuery = (clone $query)->where('current_status', ShipmentStatus::DELIVERED->value);
        $deliveredCount = (clone $deliveredQuery)->count();
        $onTimeDeliveredCount = (clone $deliveredQuery)->where('is_delayed', false)->count();
        $delayedCount = (clone $query)->where('is_delayed', true)->count();
        $activeCount = (clone $query)->where('current_status', '!=', ShipmentStatus::DELIVERED->value)->count();

        $onTimeDeliveryRate = $deliveredCount > 0
            ? round(($onTimeDeliveredCount / $deliveredCount) * 100, 1)
            : 0.0;

        $exceptionQuery = ShipmentException::query()->unresolved();
        if ($user && $user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        $openExceptionsCount = (clone $exceptionQuery)->count();
        $customsHoldCount = (clone $exceptionQuery)
            ->where('type', ExceptionType::CUSTOMS_HOLD->value)
            ->count();

        return [
            'total_shipments' => $totalShipments,
            'active_shipments' => $activeCount,
            'delivered_shipments' => $deliveredCount,
            'delayed_shipments' => $delayedCount,
            'on_time_delivery_rate' => $onTimeDeliveryRate,
            'open_exceptions_count' => $openExceptionsCount,
            'customs_hold_count' => $customsHoldCount,
        ];
    }
}
