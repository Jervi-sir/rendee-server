<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case PATIENT = 'patient';
    case PARTNER = 'partner';

    public const TRANSLATIONS = [
        self::ADMIN->value => [
            'en' => 'Admin',
            'fr' => 'Administrateur',
            'ar' => 'مسؤول',
        ],
        self::PATIENT->value => [
            'en' => 'Patient',
            'fr' => 'Patient',
            'ar' => 'مريض',
        ],
        self::PARTNER->value => [
            'en' => 'Partner',
            'fr' => 'Partenaire',
            'ar' => 'شريك',
        ],
    ];

    public function translations(): array
    {
        return self::TRANSLATIONS[$this->value];
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::TRANSLATIONS[$this->value][$locale]
            ?? self::TRANSLATIONS[$this->value]['en'];
    }

    public function toArray(): array
    {
        return [
            'code' => $this->value,
            ...$this->translations(),
        ];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
