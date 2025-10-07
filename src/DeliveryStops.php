<?php

declare(strict_types=1);

namespace Matyo17\Lalamove;

final readonly class DeliveryStops {
    public function __construct(
        public readonly Coordinates $coordinates,
        public readonly string $address
    ) {}

    public function toArray(): array {
        return [
            'coordinates' => [
                'lat' => $this->coordinates->latitude,
                'lng' => $this->coordinates->longitude,
            ],
            'address' => $this->address,
        ];
    }
}
