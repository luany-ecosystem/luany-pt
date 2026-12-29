<?php

namespace Luany\Pt;

use Luany\Framework\Schedule\Task;

/** Uma entrada da agenda: quando corre e em que condições (= Task). */
final class TarefaAgendada
{
    public function __construct(public readonly Task $tarefa)
    {
    }

    /** minuto hora dia mês dia-da-semana, como em '0 8 * * 1-5'. */
    public function cron(string $expressao): self
    {
        $this->tarefa->cron($expressao);
        return $this;
    }

    public function aCadaMinuto(): self
    {
        $this->tarefa->everyMinute();
        return $this;
    }

    public function aCadaMinutos(int $minutos): self
    {
        $this->tarefa->everyMinutes($minutos);
        return $this;
    }

    public function aCadaHora(int $minuto = 0): self
    {
        $this->tarefa->hourly($minuto);
        return $this;
    }

    public function diariamente(string $hora = '00:00'): self
    {
        $this->tarefa->daily($hora);
        return $this;
    }

    /** De segunda a sexta. */
    public function diasUteis(string $hora = '00:00'): self
    {
        $this->tarefa->weekdays($hora);
        return $this;
    }

    /** @param int $dia 0 é domingo, 1 é segunda-feira */
    public function semanalmente(int $dia = 1, string $hora = '00:00'): self
    {
        $this->tarefa->weekly($dia, $hora);
        return $this;
    }

    public function mensalmente(int $dia = 1, string $hora = '00:00'): self
    {
        $this->tarefa->monthly($dia, $hora);
        return $this;
    }

    public function fusoHorario(string $fuso): self
    {
        $this->tarefa->timezone($fuso);
        return $this;
    }

    /** Só corre se a condição devolver true. */
    public function quando(callable $condicao): self
    {
        $this->tarefa->when($condicao);
        return $this;
    }

    /** Não começa enquanto a anterior não acabar, durante $segundos no máximo. */
    public function semSobreposicao(int $segundos = 3600): self
    {
        $this->tarefa->withoutOverlapping($segundos);
        return $this;
    }
}
