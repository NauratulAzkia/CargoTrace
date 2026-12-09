<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly EtaService $etaService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $kpis = $this->etaService->calculateDashboardKpis($user);
        $thresholdHours = $this->etaService->getDelayThresholdHours();

        $shipmentQuery = Shipment::query();
        if ($user->isCustomer()) {
            $shipmentQuery->forCustomer($user->id);
        }

        $allShipments = (clone $shipmentQuery)
            ->with(['origin', 'destination', 'carrier'])
            ->get();

        // Average delay duration (among delayed shipments)
        $delayedShipments = $allShipments->where('is_delayed', true);
        $avgDelayHours = $delayedShipments->count() > 0
            ? round($delayedShipments->avg('delay_minutes') / 60, 1)
            : 0.0;

        // Customs Hold Impact
        $customsExceptions = ShipmentException::query()
            ->where('type', ExceptionType::CUSTOMS_HOLD->value)
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($sq) => $sq->where('customer_id', $user->id)))
            ->with('shipment')
            ->get();

        $customsAvgDelayHours = $customsExceptions->count() > 0
            ? round($customsExceptions->avg(fn ($e) => ($e->shipment?->delay_minutes ?? 0) / 60), 1)
            : 0.0;

        // Delay Distribution buckets
        $delayDistribution = [
            'On time' => 0,
            "0-{$thresholdHours}h (tolerance)" => 0,
            "{$thresholdHours}-36h" => 0,
            '36-60h' => 0,
            '>60h' => 0,
        ];

        foreach ($allShipments as $s) {
            $eta = $s->actual_arrival ?? $s->estimated_arrival;
            if (! $eta || $eta->lte($s->expected_arrival)) {
                $delayDistribution['On time']++;
                continue;
            }
            $hours = $s->expected_arrival->diffInMinutes($eta) / 60;
            if ($hours <= $thresholdHours) {
                $delayDistribution["0-{$thresholdHours}h (tolerance)"]++;
            } elseif ($hours <= 36) {
                $delayDistribution["{$thresholdHours}-36h"]++;
            } elseif ($hours <= 60) {
                $delayDistribution['36-60h']++;
            } else {
                $delayDistribution['>60h']++;
            }
        }

        // Exception breakdown (Open vs Resolved)
        $exceptionBreakdown = [];
        foreach (ExceptionType::cases() as $type) {
            $exceptionBreakdown[$type->label()] = ['open' => 0, 'resolved' => 0];
        }

        $exceptionsRaw = ShipmentException::query()
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($sq) => $sq->where('customer_id', $user->id)))
            ->get();

        foreach ($exceptionsRaw as $exc) {
            $label = $exc->type->label();
            if ($exc->status === ExceptionStatus::RESOLVED) {
                $exceptionBreakdown[$label]['resolved']++;
            } else {
                $exceptionBreakdown[$label]['open']++;
            }
        }

        // Average delay by carrier (hours)
        $carrierDelayChart = $allShipments
            ->groupBy(fn ($s) => $s->carrier->name)
            ->map(fn ($group) => round($group->avg('delay_minutes') / 60, 1))
            ->sortDesc()
            ->toArray();

        // Lifecycle status counts
        $statusCountsRaw = (clone $shipmentQuery)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $statusChartData = [];
        foreach (ShipmentStatus::cases() as $status) {
            $statusChartData[$status->label()] = $statusCountsRaw[$status->value] ?? 0;
        }

        // Most delayed Top 5
        $mostDelayed = $allShipments
            ->where('is_delayed', true)
            ->sortByDesc('delay_minutes')
            ->take(5)
            ->values();

        return view('dashboard', compact(
            'kpis',
            'thresholdHours',
            'avgDelayHours',
            'customsExceptions',
            'customsAvgDelayHours',
            'delayDistribution',
            'exceptionBreakdown',
            'carrierDelayChart',
            'statusChartData',
            'mostDelayed'
        ));
    }
}
