<?php

namespace App\Enums;

enum AssessmentOutcome: string
{
    case Competent = 'competent';
    case Developing = 'developing';
    case NotYetCompetent = 'not_yet_competent';

    public function label(): string
    {
        return match ($this) {
            self::Competent => 'Competent',
            self::Developing => 'Developing',
            self::NotYetCompetent => 'Not Yet Competent',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Competent => 'text-bg-success',
            self::Developing => 'text-bg-warning',
            self::NotYetCompetent => 'text-bg-danger',
        };
    }
}
