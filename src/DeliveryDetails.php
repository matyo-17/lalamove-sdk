<?php

declare(strict_types=1);

namespace Matyo17\Lalamove;

final readonly class DeliveryDetails {
    public function __construct(
        public readonly string $stop_id,
        public readonly string $name,
        public readonly string $phone,
        public readonly ?string $remarks=null,
    ) {}

    public function toArray(): array {
        $result = [
            'stopId' => $this->stop_id,
            'name' => $this->name,
            'phone' => $this->phone,
        ];

        if ($this->remarks) {
            $result['remarks'] = $this->remarks;
        }

        return $result;
    }
}
