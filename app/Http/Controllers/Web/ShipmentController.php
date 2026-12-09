<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\TransitionShipmentStatusRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();
        $query = Shipment::with([
            'customer',
            'carrier',
            'origin',
            'destination',
            'exceptions' => fn ($q) => $q->unresolved(),
            'trackingEvents' => fn ($q) => $q->reorder('event_time', 'desc')->limit(1),
        ])->orderByDesc('created_at');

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

        $shipments = $query->paginate(10)->withQueryString();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $statuses = ShipmentStatus::cases();

        return view('shipments.index', compact('shipments', 'carriers', 'statuses'));
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        $customers = User::where('role', UserRole::CUSTOMER->value)->where('is_active', true)->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('region')->orderBy('name')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        try {
            $shipment = $this->shipmentService->createShipment(
                $request->validated(),
                $request->user()
            );

            return redirect()
                ->route('shipments.show', $shipment)
                ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['domain' => $e->getMessage()]);
        }
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $locations = Location::orderBy('region')->orderBy('name')->get();
        $allowedNextStatuses = $shipment->current_status->allowedNextStatuses();
        $exceptionTypes = ExceptionType::cases();
        $exceptionSeverities = ExceptionSeverity::cases();

        $mapPoints = $shipment->trackingEvents
            ->filter(fn ($event) => $event->latitude !== null && $event->longitude !== null)
            ->map(fn ($event) => [
                'status' => $event->status->value,
                'location_name' => $event->location_name,
                'lat' => (float) $event->latitude,
                'lng' => (float) $event->longitude,
                'description' => $event->description,
                'event_time' => $event->event_time->format('d M Y H:i'),
            ])
            ->values();

        return view('shipments.show', compact(
            'shipment',
            'locations',
            'allowedNextStatuses',
            'exceptionTypes',
            'exceptionSeverities',
            'mapPoints'
        ));
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'carriers'));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        try {
            $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

            return redirect()
                ->route('shipments.show', $shipment)
                ->with('success', "Shipment {$shipment->shipment_number} updated.");
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['domain' => $e->getMessage()]);
        }
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $shipment->delete();

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$number} deleted.");
    }

    public function transitionStatus(TransitionShipmentStatusRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('updateStatus', $shipment);

        try {
            $validated = $request->validated();
            $nextStatus = ShipmentStatus::from($validated['status']);

            $this->shipmentService->transitionStatus($shipment, $nextStatus, $request->user(), $validated);

            return back()->with('success', "Shipment status updated to {$nextStatus->value}.");
        } catch (DomainRuleException $e) {
            return back()->withErrors(['domain' => $e->getMessage()]);
        }
    }

    public function addTrackingEvent(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('addTracking', $shipment);

        try {
            $this->trackingService->appendEvent($shipment, $request->validated(), $request->user());

            return back()->with('success', 'Tracking event appended to timeline.');
        } catch (DomainRuleException $e) {
            return back()->withErrors(['domain' => $e->getMessage()]);
        }
    }
}
