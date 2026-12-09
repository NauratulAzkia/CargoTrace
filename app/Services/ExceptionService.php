<?php

namespace App\Services;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Exceptions\DomainRuleException;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService
    ) {}

    /**
     * Report a new exception/disruption on an active shipment.
     *
     * @param  array<string, mixed>  $data
     */
    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        if ($shipment->current_status->isTerminal()) {
            throw new DomainRuleException('Cannot report an exception on an already DELIVERED shipment.');
        }

        $type = $data['type'] instanceof ExceptionType
            ? $data['type']
            : ExceptionType::from($data['type']);

        $severity = $data['severity'] instanceof ExceptionSeverity
            ? $data['severity']
            : ExceptionSeverity::from($data['severity'] ?? ExceptionSeverity::MEDIUM->value);

        return DB::transaction(function () use ($shipment, $data, $actor, $type, $severity): ShipmentException {
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $type,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN,
                'description' => $data['description'],
                'reported_by' => $actor->id,
                'detected_at' => isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : now(),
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
                'EXCEPTION_RAISED',
                'ShipmentException',
                $exception->id,
                null,
                [
                    'shipment_id' => $shipment->id,
                    'type' => $type->value,
                    'severity' => $severity->value,
                ]
            );

            if ($shipment->customer) {
                $this->auditService->notify(
                    $shipment->customer,
                    'EXCEPTION_RAISED',
                    "{$type->label()} on {$shipment->shipment_number}",
                    "Severity {$severity->value}: {$exception->description}",
                    $shipment,
                    ['exception_id' => $exception->id, 'type' => $type->value]
                );
            }

            return $exception->fresh(['shipment', 'reporter']);
        });
    }

    /**
     * Update exception status (OPEN -> INVESTIGATING -> RESOLVED).
     */
    public function updateStatus(
        ShipmentException $exception,
        ExceptionStatus $newStatus,
        User $actor,
        ?string $resolutionNotes = null
    ): ShipmentException {
        if ($exception->status === ExceptionStatus::RESOLVED) {
            throw new DomainRuleException('Resolved exceptions cannot be modified.');
        }

        if ($newStatus === ExceptionStatus::RESOLVED && empty(trim((string) $resolutionNotes))) {
            throw new DomainRuleException('Resolution notes are required when resolving an exception.');
        }

        return DB::transaction(function () use ($exception, $newStatus, $actor, $resolutionNotes): ShipmentException {
            $oldStatus = $exception->status->value;
            $exception->status = $newStatus;

            if ($newStatus === ExceptionStatus::RESOLVED) {
                $exception->resolution_notes = $resolutionNotes;
                $exception->resolved_by = $actor->id;
                $exception->resolved_at = now();
            }

            $exception->save();

            $action = $newStatus === ExceptionStatus::RESOLVED ? 'EXCEPTION_RESOLVED' : 'EXCEPTION_UPDATED';

            $this->auditService->log(
                $actor,
                $action,
                'ShipmentException',
                $exception->id,
                ['status' => $oldStatus],
                ['status' => $newStatus->value, 'resolution_notes' => $exception->resolution_notes]
            );

            if ($newStatus === ExceptionStatus::RESOLVED && $exception->shipment?->customer) {
                $this->auditService->notify(
                    $exception->shipment->customer,
                    'EXCEPTION_RESOLVED',
                    "Exception Resolved: {$exception->shipment->shipment_number}",
                    "{$exception->type->label()} has been resolved: {$resolutionNotes}",
                    $exception->shipment,
                    ['exception_id' => $exception->id]
                );
            }

            return $exception->fresh(['shipment', 'reporter', 'resolver']);
        });
    }
}
