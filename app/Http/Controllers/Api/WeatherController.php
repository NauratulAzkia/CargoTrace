<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExternalWeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WeatherController extends Controller
{
    public function __construct(
        private readonly ExternalWeatherService $weatherService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->weatherService->getCurrentWeather(
            (float) $validated['lat'],
            (float) $validated['lon']
        );

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['message'] ?? 'Weather service unavailable.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json($result, Response::HTTP_OK);
    }
}
