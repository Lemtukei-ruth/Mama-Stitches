<?php

namespace App\Enums;

enum ArtisanStage: string
{
    case Learner = 'learner';
    case Trainee = 'trainee';
    case Artisan = 'artisan';
    case Supplier = 'supplier';

    public function label(): string
    {
        return match ($this) {
            self::Learner => 'Learner',
            self::Trainee => 'Trainee',
            self::Artisan => 'Artisan',
            self::Supplier => 'Supplier',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Learner => 'text-bg-secondary',
            self::Trainee => 'text-bg-info',
            self::Artisan => 'text-bg-primary',
            self::Supplier => 'text-bg-success',
        };
    }
}
