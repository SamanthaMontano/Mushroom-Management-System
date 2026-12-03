<?php
$locationQuery = getenv('FARM_LOCATION_QUERY') ?: 'Valladolid';
$countryCode = getenv('FARM_LOCATION_COUNTRY_CODE') ?: 'PH';
$configuredAdmin2 = getenv('FARM_LOCATION_ADMIN2');
$admin2 = $configuredAdmin2 !== false
    ? $configuredAdmin2
    : (strcasecmp($locationQuery, 'Valladolid') === 0 ? 'Negros Occidental' : '');
$latitude = getenv('FARM_LATITUDE');
$longitude = getenv('FARM_LONGITUDE');
$hasLatitude = $latitude !== false && $latitude !== '';
$hasLongitude = $longitude !== false && $longitude !== '';

if ($hasLatitude !== $hasLongitude) {
    throw new RuntimeException('Configure both FARM_LATITUDE and FARM_LONGITUDE, or neither.');
}
if ($hasLatitude && (!is_numeric($latitude) || !is_numeric($longitude))) {
    throw new RuntimeException('Farm coordinates must be numeric.');
}

$locationName = getenv('FARM_LOCATION_NAME');
if ($locationName === false || $locationName === '') {
    $locationName = $hasLatitude
        ? 'Configured farm location'
        : (strcasecmp($locationQuery, 'Valladolid') === 0 && strtoupper($countryCode) === 'PH'
            ? 'Valladolid, Negros Occidental, Philippines'
            : $locationQuery . ($admin2 !== '' ? ', ' . $admin2 : ''));
}

return [
    'location_name' => $locationName,
    'location_query' => $locationQuery,
    'country_code' => $countryCode,
    'admin2' => $admin2,
    'latitude' => $hasLatitude ? (float) $latitude : null,
    'longitude' => $hasLongitude ? (float) $longitude : null,
];
