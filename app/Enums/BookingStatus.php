<?php

namespace App\Enums;

enum BookingStatus: string
{
  case PENDING = 'pending';
  case CONFIRMED = 'confirmed';
  case IN_PROGRESS = 'in_progress';
  case COMPLETED = 'completed';
  case CANCELLED = 'cancelled';
  case RESCHEDULED = 'rescheduled';
  case NO_SHOW = 'no_show';

  public const TRANSLATIONS = [
    self::PENDING->value => [
      'en' => 'Pending',
      'fr' => 'En attente',
      'ar' => 'قيد الانتظار',
    ],
    self::CONFIRMED->value => [
      'en' => 'Confirmed',
      'fr' => 'Confirmé',
      'ar' => 'مؤكد',
    ],
    self::IN_PROGRESS->value => [
      'en' => 'In Progress',
      'fr' => 'En cours',
      'ar' => 'جاري الموعد',
    ],
    self::COMPLETED->value => [
      'en' => 'Completed',
      'fr' => 'Terminé',
      'ar' => 'مكتمل',
    ],
    self::CANCELLED->value => [
      'en' => 'Cancelled',
      'fr' => 'Annulé',
      'ar' => 'ملغى',
    ],
    self::RESCHEDULED->value => [
      'en' => 'Rescheduled',
      'fr' => 'Reporté',
      'ar' => 'مؤجل',
    ],
    self::NO_SHOW->value => [
      'en' => 'No Show',
      'fr' => 'Absent',
      'ar' => 'لم يحضر',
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
