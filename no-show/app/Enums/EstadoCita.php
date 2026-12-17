<?php

namespace App\Enums;

/**
 * Estados de una cita y sus transiciones permitidas (regla R1).
 * Es un "enum" de PHP 8.1: cada caso tiene un valor string que se guarda en la BD.
 */
enum EstadoCita: string
{
    case Agendada   = 'agendada';
    case Confirmada = 'confirmada';
    case Llego      = 'llego';
    case Atendida   = 'atendida';
    case Cancelada  = 'cancelada';
    case NoAsistio  = 'no_asistio';

    /** Estados a los que se puede pasar desde el estado actual (R1). */
    public function permitidos(): array
    {
        return match ($this) {
            self::Agendada   => [self::Confirmada, self::Cancelada, self::NoAsistio],
            self::Confirmada => [self::Llego, self::Cancelada, self::NoAsistio],
            self::Llego      => [self::Atendida],
            default          => [], // atendida, cancelada y no_asistio son finales
        };
    }

    /** Dice si el cambio hacia $nuevo está permitido. */
    public function puedePasarA(self $nuevo): bool
    {
        return in_array($nuevo, $this->permitidos(), true);
    }
}
