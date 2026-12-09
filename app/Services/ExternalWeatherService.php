<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalWeatherService
{
    private const BASE_URL = 'https://api.open-meteo.com/v1/forecast';

    /**
     * Fetch current weather conditions from Open-Meteo API with timeout, retry, and risk assessment.
     *
     * @return array{ok: bool, temperature_c?: float, wind_speed_kmh?: float, wind_gusts_kmh?: float, condition?: string, risk_level?: string, source?: string, message?: string}
     */
    public function getCurrentWeather(float $latitude, float $longitude): array
    {
        $cacheKey = sprintf('cargotrace:weather:v2:%.3f:%.3f', $latitude, $longitude);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($latitude, $longitude): array {
            try {
                $response = Http::timeout(5)
                    ->retry(2, 200)
                    ->acceptJson()
                    ->get(self::BASE_URL, [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'current' => 'temperature_2m,wind_speed_10m,wind_gusts_10m,weather_code',
                    ]);

                $response->throw();
                $current = $response->json('current');

                if (! is_array($current) || ! isset($current['temperature_2m'])) {
                    return [
                        'ok' => false,
                        'risk_level' => 'UNKNOWN',
                        'message' => 'Unexpected weather API response format.',
                    ];
                }

                $windSpeed = (float) ($current['wind_speed_10m'] ?? 0);
                $windGusts = (float) ($current['wind_gusts_10m'] ?? $windSpeed);
                $weatherCode = (int) ($current['weather_code'] ?? 0);
                $isSevere = $windGusts >= 62.0 || in_array($weatherCode, [95, 96, 99], true);

                return [
                    'ok' => true,
                    'temperature_c' => (float) $current['temperature_2m'],
                    'wind_speed_kmh' => $windSpeed,
                    'wind_gusts_kmh' => $windGusts,
                    'condition' => $this->mapWmoCode($weatherCode),
                    'risk_level' => $isSevere ? 'HIGH' : 'LOW',
                    'source' => 'Open-Meteo',
                ];
            } catch (ConnectionException $e) {
                Log::warning('ExternalWeatherService connection timeout/failure', ['error' => $e->getMessage()]);

                return [
                    'ok' => false,
                    'risk_level' => 'UNKNOWN',
                    'message' => 'Weather service connection timed out.',
                ];
            } catch (RequestException $e) {
                Log::warning('ExternalWeatherService HTTP error', ['status' => $e->response?->status(), 'error' => $e->getMessage()]);

                return [
                    'ok' => false,
                    'risk_level' => 'UNKNOWN',
                    'message' => 'Weather service returned an error.',
                ];
            } catch (Throwable $e) {
                Log::error('ExternalWeatherService unexpected error', ['error' => $e->getMessage()]);

                return [
                    'ok' => false,
                    'risk_level' => 'UNKNOWN',
                    'message' => 'Unable to retrieve weather data.',
                ];
            }
        });
    }

    private function mapWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            in_array($code, [1, 2], true) => 'Mainly clear',
            $code === 3 => 'Overcast',
            in_array($code, [45, 48], true) => 'Fog',
            in_array($code, [51, 53, 55, 61, 63, 65], true) => 'Rain',
            in_array($code, [71, 73, 75, 77], true) => 'Snow',
            in_array($code, [80, 81, 82], true) => 'Rain showers',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Variable conditions',
        };
    }
}
