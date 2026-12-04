<?php
function get_weather(string $city): array
{
    $weather_data = [
        "delhi" => "35°C, Sunny",
        "mumbai" => "30°C, Humid",
        "kolkata" => "32°C, Cloudy",
        "patna" => "34°C, Partly Cloudy",
    ];
    return [
        "city" => $city,
        "weather" => $weather_data[strtolower($city)]
            ?? "Weather data not available"
    ];
}