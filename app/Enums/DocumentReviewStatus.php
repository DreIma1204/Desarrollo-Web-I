<?php

namespace App\Enums;

enum DocumentReviewStatus: string
{
    case Pendiente = 'Pendiente';
    case Revisada = 'Revisada';
    case ConObservaciones = 'Con observaciones';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
