<?php

declare(strict_types=1);

namespace Matyo17\Lalamove\Enums;

enum ChangeDriverReason: string {
    case DRIVER_LATE = 'DRIVER_LATE';
    case DRIVER_ASKED_CHANGE = 'DRIVER_ASKED_CHANGE';
    case DRIVER_UNRESPONSIVE = 'DRIVER_UNRESPONSIVE';
    case DRIVER_RUDE = 'DRIVER_RUDE';
}
