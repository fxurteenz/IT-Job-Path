<?php

namespace App\Enums;

enum SkillLevel: int
{
    case Awareness = 1;
    case Basic = 2;
    case Intermediate = 3;
    case Advanced = 4;
    case Expert = 5;

    public function label(): string
    {
        return match ($this) {
            self::Awareness => 'ระดับ 1: พื้นฐานความรู้ (Awareness)',
            self::Basic => 'ระดับ 2: ปฏิบัติงานเบื้องต้น (Basic)',
            self::Intermediate => 'ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)',
            self::Advanced => 'ระดับ 4: ชำนาญการ (Advanced)',
            self::Expert => 'ระดับ 5: เชี่ยวชาญพิเศษ (Expert)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Awareness => 'พื้นฐานความรู้',
            self::Basic => 'ปฏิบัติงานเบื้องต้น',
            self::Intermediate => 'ปฏิบัติงานได้ด้วยตนเอง',
            self::Advanced => 'ชำนาญการ',
            self::Expert => 'เชี่ยวชาญพิเศษ',
        };
    }

    /**
     * @return array{value: int, label: string}
     */
    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
        ];
    }
}
