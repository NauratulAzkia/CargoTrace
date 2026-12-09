<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Location::withCount(['originShipments', 'destinationShipments'])
            ->orderBy('region')
            ->orderBy('name');

        if ($region = $request->string('region')->trim()->toString()) {
            $query->where('region', $region);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $locations = $query->get();
        $regions = Location::select('region')->distinct()->orderBy('region')->pluck('region');

        return view('locations.index', compact('locations', 'regions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:15', 'unique:locations,code'],
            'type' => ['required', 'string', 'in:PORT,AIRPORT,HUB,WAREHOUSE'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['timezone'] = $validated['timezone'] ?: 'UTC';

        Location::create($validated);

        return back()->with('success', "Location {$validated['name']} ({$validated['code']}) added.");
    }
}
