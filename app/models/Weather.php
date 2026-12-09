<?php
class Weather extends Model
{
    private const CACHE_TTL_SECONDS = 600;

    public function current(bool $forceRefresh = false): array
    {
        $config = require CONFIG_PATH . '/weather.php';
        $cachePath = $this->cachePath($config);
        $cached = $this->readCache($cachePath);

        if (!$forceRefresh && $cached && time() - (int) $cached['cachedAt'] < self::CACHE_TTL_SECONDS) {
            return ['success' => true, 'data' => $cached['data'], 'stale' => false];
        }

        try {
            $data = $this->fetchCurrent($config);
            $data['updatedAt'] = date(DATE_ATOM);
            $this->writeCache($cachePath, $data);
            return ['success' => true, 'data' => $data, 'stale' => false];
        } catch (Throwable $error) {
            error_log('Weather refresh failed: ' . $error->getMessage());
            if ($cached) {
                return [
                    'success' => true,
                    'data' => $cached['data'],
                    'stale' => true,
                    'message' => 'Live weather is unavailable. Showing the last successful update.',
                ];
            }
            throw new RuntimeException('Live weather is currently unavailable.', 0, $error);
        }
    }

    private function fetchCurrent(array $config): array
    {
        [$latitude, $longitude] = $this->coordinates($config);
        $forecast = $this->requestJson('https://api.open-meteo.com/v1/forecast?' . http_build_query([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
            'timezone' => 'auto',
            'forecast_days' => 1,
        ]));

        $current = $forecast['current'] ?? null;
        $daily = $forecast['daily'] ?? null;
        if (!is_array($current) || !is_array($daily) || empty($daily['time'][0])) {
            throw new RuntimeException('Weather provider returned incomplete current or forecast data.');
        }

        $currentCondition = $this->condition((int) ($current['weather_code'] ?? -1));
        $forecastCondition = $this->condition((int) ($daily['weather_code'][0] ?? -1));
        $temperature = $this->number($current['temperature_2m'] ?? null, 'current temperature');
        $humidity = $this->number($current['relative_humidity_2m'] ?? null, 'current humidity');
        $precipitation = $this->number($current['precipitation'] ?? null, 'current precipitation');
        $windSpeed = $this->number($current['wind_speed_10m'] ?? null, 'wind speed');
        $high = $this->number($daily['temperature_2m_max'][0] ?? null, 'forecast high');
        $low = $this->number($daily['temperature_2m_min'][0] ?? null, 'forecast low');
        $rainChance = $this->number($daily['precipitation_probability_max'][0] ?? null, 'precipitation probability');

        return [
            'location' => $config['location_name'],
            'current' => [
                'temperatureC' => $temperature,
                'humidity' => $humidity,
                'precipitationMm' => $precipitation,
                'windKmh' => $windSpeed,
                'condition' => $currentCondition['label'],
                'icon' => $currentCondition['icon'],
            ],
            'today' => [
                'date' => $daily['time'][0],
                'condition' => $forecastCondition['label'],
                'icon' => $forecastCondition['icon'],
                'highC' => $high,
                'lowC' => $low,
                'precipitationChance' => $rainChance,
            ],
            'advisory' => $this->advisory($temperature, $humidity, $precipitation, $windSpeed, $high, $rainChance, (int) ($daily['weather_code'][0] ?? -1)),
            'updatedAt' => null,
        ];
    }

    private function coordinates(array $config): array
    {
        $latitude = $config['latitude'];
        $longitude = $config['longitude'];
        if ($latitude !== null && $longitude !== null) {
            if (!is_finite($latitude) || $latitude < -90 || $latitude > 90 || !is_finite($longitude) || $longitude < -180 || $longitude > 180) {
                throw new RuntimeException('Configured farm coordinates are invalid.');
            }
            return [$latitude, $longitude];
        }

        $query = $this->requestJson('https://geocoding-api.open-meteo.com/v1/search?' . http_build_query([
            'name' => $config['location_query'],
            'count' => 10,
            'language' => 'en',
            'format' => 'json',
            'countryCode' => $config['country_code'],
        ]));
        $results = $query['results'] ?? [];
        if (!is_array($results)) {
            throw new RuntimeException('Weather geocoding provider returned invalid results.');
        }

        foreach ($results as $result) {
            $adminMatches = $config['admin2'] === ''
                || stripos((string) ($result['admin2'] ?? ''), $config['admin2']) !== false
                || stripos((string) ($result['admin1'] ?? ''), $config['admin2']) !== false;
            if (
                $adminMatches
                && strtoupper((string) ($result['country_code'] ?? '')) === strtoupper($config['country_code'])
                && isset($result['latitude'], $result['longitude'])
            ) {
                return [(float) $result['latitude'], (float) $result['longitude']];
            }
        }

        throw new RuntimeException('Configured farm location could not be geocoded.');
    }

    private function requestJson(string $url): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for live weather requests.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize the weather request.');
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_USERAGENT => 'CDM-Mushroom-Farm/1.0',
        ]);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new RuntimeException('Weather provider request failed: ' . $curlError);
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Weather provider returned HTTP ' . $status . '.');
        }

        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || !empty($decoded['error'])) {
            throw new RuntimeException('Weather provider returned an invalid response.');
        }
        return $decoded;
    }

    private function number($value, string $field): float
    {
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new RuntimeException('Weather provider omitted ' . $field . '.');
        }
        return (float) $value;
    }

    private function condition(int $code): array
    {
        if ($code === 0) return ['label' => 'Clear sky', 'icon' => 'sun'];
        if ($code <= 2 && $code >= 1) return ['label' => 'Partly cloudy', 'icon' => 'cloud-sun'];
        if ($code === 3) return ['label' => 'Overcast', 'icon' => 'cloud'];
        if (in_array($code, [45, 48], true)) return ['label' => 'Foggy', 'icon' => 'cloud-fog'];
        if (in_array($code, [51, 53, 55, 56, 57], true)) return ['label' => 'Drizzle', 'icon' => 'cloud-drizzle'];
        if (in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true)) return ['label' => 'Rain', 'icon' => 'cloud-rain'];
        if (in_array($code, [71, 73, 75, 77, 85, 86], true)) return ['label' => 'Snow', 'icon' => 'cloud-snow'];
        if (in_array($code, [95, 96, 99], true)) return ['label' => 'Thunderstorm', 'icon' => 'cloud-lightning'];
        return ['label' => 'Variable conditions', 'icon' => 'cloud-sun'];
    }

    private function advisory(float $temperature, float $humidity, float $precipitation, float $windSpeed, float $high, float $rainChance, int $forecastCode): array
    {
        $risks = [];
        $precautions = [];
        $activities = [];
        $rainExpected = $rainChance >= 50 || $precipitation > 0 || in_array($forecastCode, [51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82, 95, 96, 99], true);

        if ($rainExpected) {
            $risks[] = 'Rain is possible, which may affect outdoor work and expose materials to moisture.';
            $precautions[] = 'Check drainage and keep outdoor materials protected.';
            $activities[] = 'Prioritize covered or indoor tasks if rain begins.';
        }
        if ($humidity >= 80) {
            $risks[] = 'Outdoor humidity is high.';
            $precautions[] = 'Check growing-room humidity and ventilation using indoor readings.';
        }
        if ($temperature >= 30 || $high >= 32) {
            $risks[] = 'Warm conditions may increase heat exposure during outdoor work.';
            $precautions[] = 'Check growing-area temperature and ventilation; provide shade and water for outdoor work.';
        }
        if ($windSpeed >= 35) {
            $risks[] = 'Strong winds may affect exposed equipment and materials.';
            $precautions[] = 'Secure loose materials and outdoor farm equipment.';
        }
        if (!$risks) {
            return [
                'headline' => 'Favorable for planned farm activities',
                'risks' => ['No notable weather risk is indicated in today’s forecast.'],
                'precautions' => ['Continue monitoring actual growing-room temperature and humidity.'],
                'activities' => ['A good day for scheduled farm activities and outdoor maintenance.'],
            ];
        }
        return [
            'headline' => 'Weather-aware farm advisory',
            'risks' => $risks,
            'precautions' => $precautions,
            'activities' => $activities,
        ];
    }

    private function cachePath(array $config): string
    {
        $key = hash('sha256', json_encode([
            $config['location_name'],
            $config['location_query'],
            $config['country_code'],
            $config['admin2'],
            $config['latitude'],
            $config['longitude'],
        ], JSON_THROW_ON_ERROR));
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cmd-weather-' . $key . '.json';
    }

    private function readCache(string $path): ?array
    {
        if (!is_file($path)) return null;
        $contents = file_get_contents($path);
        if ($contents === false) {
            error_log('Could not read the cached weather response.');
            return null;
        }
        try {
            $cache = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            if (
                is_array($cache)
                && isset($cache['cachedAt'])
                && is_array($cache['data'] ?? null)
                && isset($cache['data']['updatedAt'])
            ) {
                return $cache;
            }
        } catch (JsonException $error) {
            error_log('Cached weather response is invalid: ' . $error->getMessage());
        }
        return null;
    }

    private function writeCache(string $path, array $data): void
    {
        $written = file_put_contents($path, json_encode([
            'cachedAt' => time(),
            'data' => $data,
        ], JSON_THROW_ON_ERROR), LOCK_EX);
        if ($written === false) {
            error_log('Could not write the weather cache; live data is still available for this request.');
        }
    }
}
