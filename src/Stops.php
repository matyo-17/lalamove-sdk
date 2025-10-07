<?php

declare(strict_types=1);

namespace Matyo17\Lalamove;

final class Stops {
    public function __construct(
        public Coordinates $coordinates,
        public string $address,
        public string $name,
        public string $phone,
        public ?string $remarks=null,
    ) {}

    public static function fromArray(array $stop): self {
        return new self(
            coordinates: new Coordinates($stop['coordinates']['lat'], $stop['coordinates']['lng']),
            address: $stop['address'],
            name: $stop['name'],
            phone: $stop['phone'],
            remarks: $stop['remarks'] ?? null,
        );
    }

    public function toArray(): array {
        $result = [
            'coordinates' => [
                'lat' => $this->coordinates->latitude,
                'lng' => $this->coordinates->longitude,
            ],
            'address' => $this->address,
            'name' => $this->name,
            'phone' => $this->phone,
        ];

        if ($this->remarks) {
            $result['remarks'] = $this->remarks;
        }

        return $result;
    }
}
