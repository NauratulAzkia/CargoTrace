<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorldMapController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Shipment::with([
            'origin',
            'destination',
            'carrier',
            'trackingEvents' => fn ($q) => $q->reorder('event_time', 'asc')->orderBy('id', 'asc'),
        ]);

        if ($user->isCustomer()) {
            $query->forCustomer($user->id);
        }

        $shipments = $query->orderByDesc('is_delayed')->orderByDesc('updated_at')->get();

        $mapShipments = $shipments->map(function (Shipment $s) {
            $lastEvent = $s->trackingEvents->last();

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'status' => $s->current_status->value,
                'is_delayed' => $s->is_delayed,
                'delay_hours' => round($s->delay_minutes / 60, 1),
                'carrier' => $s->carrier->code,
                'origin' => [
                    'code' => $s->origin->code,
                    'name' => $s->origin->name,
                    'lat' => (float) $s->origin->latitude,
                    'lng' => (float) $s->origin->longitude,
                ],
                'destination' => [
                    'code' => $s->destination->code,
                    'name' => $s->destination->name,
                    'lat' => (float) $s->destination->latitude,
                    'lng' => (float) $s->destination->longitude,
                ],
                'current' => [
                    'lat' => (float) ($lastEvent?->latitude ?? $s->origin->latitude),
                    'lng' => (float) ($lastEvent?->longitude ?? $s->origin->longitude),
                    'location_name' => $lastEvent?->location_name ?? $s->origin->name,
                ],
                'url' => route('shipments.show', $s),
            ];
        })->values();

        return view('world-map', compact('shipments', 'mapShipments'));
    }
}
