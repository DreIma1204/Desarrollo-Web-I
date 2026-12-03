<?php

namespace App\Enums;

enum DocumentReviewStatus: string
{
    case Pendiente = 'Pendiente';
    case Aprobado = 'Aprobado';
    case Denegado = 'Denegado';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
