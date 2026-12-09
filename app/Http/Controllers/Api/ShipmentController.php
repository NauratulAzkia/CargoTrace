<?php

namespace App\Http\Controllers\Api;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\TransitionShipmentStatusRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination'])
            ->orderByDesc('created_at');

        if ($user->isCustomer()) {
            $query->forCustomer($user->id);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('shipment_number', 'like', "%{$search}%");
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('current_status', $status);
        }

        if ($request->filled('delayed')) {
            $query->where('is_delayed', $request->boolean('delayed'));
        }

        if ($carrierId = $request->integer('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return ShipmentResource::collection($query->paginate($perPage));
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment(
            $request->validated(),
            $request->user()
        );

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Shipment $shipment): ShipmentResource
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'exceptions',
        ]);

        return new ShipmentResource($shipment);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        Gate::authorize('update', $shipment);

        $updated = $this->shipmentService->updateShipment(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return new ShipmentResource($updated);
    }

    public function destroy(Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $shipment->delete();

        return response()->json([
            'message' => 'Shipment deleted successfully.',
        ], Response::HTTP_OK);
    }

    public function transitionStatus(TransitionShipmentStatusRequest $request, Shipment $shipment): ShipmentResource
    {
        Gate::authorize('updateStatus', $shipment);

        $validated = $request->validated();
        $nextStatus = ShipmentStatus::from($validated['status']);

        $updated = $this->shipmentService->transitionStatus(
            $shipment,
            $nextStatus,
            $request->user(),
            $validated
        );

        return new ShipmentResource($updated);
    }
}
