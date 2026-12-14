<?php

namespace App\Enums;

enum WorkMode: string
{
    case Onsite = 'onsite';
    case Hybrid = 'hybrid';
    case Remote = 'remote';

    public function label(): string
    {
        return match ($this) {
            self::Onsite => 'ทำงานที่สำนักงาน (On-site)',
            self::Hybrid => 'ไฮบริด (Hybrid)',
            self::Remote => 'ทำงานทางไกล (Remote)',
        };
    }

    /**
     * @return array{value: string, label: string}
     */
    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
        ];
    }
}
