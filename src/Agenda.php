<?php

namespace Luany\Pt;

use Luany\Framework\Queue\Job;
use Luany\Framework\Schedule\Schedule;

/**
 * Agenda — tarefas a horas certas, em bootstrap/schedule.php (= Schedule).
 *
 *   agenda()->chamar('limpar chaves', fn () => chavesApi()->limpar())->diariamente('03:00');
 *   agenda()->tarefa(new EnviarRelatorio())->diasUteis('08:00');
 */
final class Agenda
{
    public function __construct(public readonly Schedule $agenda)
    {
    }

    /** @param callable(): mixed $trabalho */
    public function chamar(string $nome, callable $trabalho): TarefaAgendada
    {
        return new TarefaAgendada($this->agenda->call($nome, $trabalho));
    }

    /** Põe uma tarefa na fila: para o que demora, porque a agenda corre uma de cada vez. */
    public function tarefa(Job $tarefa, string $fila = 'default', ?string $nome = null): TarefaAgendada
    {
        return new TarefaAgendada($this->agenda->job($tarefa, $fila, $nome));
    }
}
