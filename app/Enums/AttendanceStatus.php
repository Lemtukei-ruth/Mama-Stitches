<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Registered = 'registered';
    case Present = 'present';
    case Absent = 'absent';
    case Excused = 'excused';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
