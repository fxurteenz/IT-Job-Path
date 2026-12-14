<?php

namespace App\Enums;

enum JobPostingStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'ฉบับร่าง',
            self::Pending => 'รอตรวจสอบ',
            self::Approved => 'เผยแพร่แล้ว',
            self::Rejected => 'ไม่อนุมัติ',
            self::Closed => 'ปิดรับสมัคร',
        };
    }

    public function countsTowardStats(): bool
    {
        return in_array($this, [self::Approved, self::Closed], true);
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
