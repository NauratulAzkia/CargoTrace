<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExceptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionStatusRequest;
use App\Http\Resources\ShipmentExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {}

    public function index(Shipment $shipment): AnonymousResourceCollection
    {
        Gate::authorize('view', $shipment);

        return ShipmentExceptionResource::collection($shipment->exceptions);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageException', $shipment);

        $exception = $this->exceptionService->reportException(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return (new ShipmentExceptionResource($exception))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function updateStatus(UpdateExceptionStatusRequest $request, ShipmentException $exception): ShipmentExceptionResource
    {
        Gate::authorize('resolve', $exception);

        $validated = $request->validated();
        $newStatus = ExceptionStatus::from($validated['status']);

        $updated = $this->exceptionService->updateStatus(
            $exception,
            $newStatus,
            $request->user(),
            $validated['resolution_notes'] ?? null
        );

        return new ShipmentExceptionResource($updated);
    }
}
