<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Employer = 'employer';
    case ProgramChair = 'program_chair';
    case Instructor = 'instructor';
    case Student = 'student';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'ผู้ดูแลระบบ',
            self::Employer => 'ผู้ประกอบการ',
            self::ProgramChair => 'ประธานหลักสูตร',
            self::Instructor => 'อาจารย์ผู้สอน',
            self::Student => 'นักศึกษา',
            self::General => 'ผู้ใช้งานทั่วไป',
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
