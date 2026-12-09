<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Carrier::withCount('shipments')->orderBy('name');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $carriers = $query->get();

        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'type' => ['required', 'string', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = true;

        Carrier::create($validated);

        return back()->with('success', "Carrier {$validated['name']} added.");
    }

    public function toggle(Carrier $carrier): RedirectResponse
    {
        $carrier->update(['is_active' => ! $carrier->is_active]);

        return back()->with('success', "Carrier {$carrier->name} status updated.");
    }
}
