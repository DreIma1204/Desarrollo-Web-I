<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrador = 'Administrador';
    case Editor = 'Editor';
    case Revisor = 'Revisor';
    case Lector = 'Lector';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
