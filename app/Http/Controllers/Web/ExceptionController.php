<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionStatusRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = ShipmentException::with(['shipment.origin', 'shipment.destination', 'reporter', 'resolver'])
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 WHEN status = 'INVESTIGATING' THEN 1 ELSE 2 END")
            ->orderByDesc('detected_at');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($type = $request->string('type')->trim()->toString()) {
            $query->where('type', $type);
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($severity = $request->string('severity')->trim()->toString()) {
            $query->where('severity', $severity);
        }

        $exceptions = $query->paginate(12)->withQueryString();
        $types = ExceptionType::cases();
        $statuses = ExceptionStatus::cases();
        $severities = ExceptionSeverity::cases();

        return view('exceptions.index', compact('exceptions', 'types', 'statuses', 'severities'));
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageException', $shipment);

        try {
            $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

            return back()->with('success', 'Exception reported and customer notified.');
        } catch (DomainRuleException $e) {
            return back()->withErrors(['domain' => $e->getMessage()]);
        }
    }

    public function updateStatus(UpdateExceptionStatusRequest $request, ShipmentException $exception): RedirectResponse
    {
        Gate::authorize('resolve', $exception);

        try {
            $validated = $request->validated();
            $newStatus = ExceptionStatus::from($validated['status']);

            $this->exceptionService->updateStatus(
                $exception,
                $newStatus,
                $request->user(),
                $validated['resolution_notes'] ?? null
            );

            return back()->with('success', "Exception status updated to {$newStatus->value}.");
        } catch (DomainRuleException $e) {
            return back()->withErrors(['domain' => $e->getMessage()]);
        }
    }
}
