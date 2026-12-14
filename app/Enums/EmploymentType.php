<?php

namespace App\Enums;

enum EmploymentType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contract = 'contract';
    case Internship = 'internship';
    case Cooperative = 'cooperative';

    public function label(): string
    {
        return match ($this) {
            self::FullTime => 'งานประจำ (Full-time)',
            self::PartTime => 'พาร์ทไทม์ (Part-time)',
            self::Contract => 'สัญญาจ้าง (Contract)',
            self::Internship => 'ฝึกงาน (Internship)',
            self::Cooperative => 'สหกิจศึกษา (Co-op)',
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
