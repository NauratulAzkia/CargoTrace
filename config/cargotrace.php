<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CargoTrace Scenario Configuration
    |--------------------------------------------------------------------------
    | Group-specific operational parameters for global shipment visibility.
    */
    'main_route' => env('CARGOTRACE_MAIN_ROUTE', 'Southeast Asia -> Europe'),

    // Delay tolerance threshold in hours before a shipment is flagged as delayed.
    'delay_threshold_hours' => (int) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 12),

    'primary_exception_focus' => env('CARGOTRACE_PRIMARY_EXCEPTION', 'CUSTOMS_HOLD'),

    'primary_kpi' => env('CARGOTRACE_PRIMARY_KPI', 'On-time delivery rate'),
];
