<?php

declare(strict_types=1);

namespace Matyo17\Lalamove;

final class Coordinates {
    public readonly string $latitude;
    public readonly string $longitude;

    public function __construct(
        string $latitude, string $longitude
    ) {
        $this->latitude = substr($latitude, 0, 15);
        $this->longitude = substr($longitude, 0, 15);
    }

    public static function fromString(string $string): self {
        [$latitude, $longitude] = array_map('trim', explode(',', $string));

        return new self(
            latitude: $latitude,
            longitude: $longitude,
        );
    }

    public function toArray(): array {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
