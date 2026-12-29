<?php

namespace Luany\Pt;

use Luany\Framework\Queue\Job;

/**
 * Tarefa — trabalho a fazer fora do pedido (= Job).
 *
 *   final class EnviarFatura extends Tarefa
 *   {
 *       public int $tries = 5;   // tentativas; $timeout: segundos de cada uma
 *
 *       public function __construct(private Fatura $fatura) {}
 *
 *       public function executar(Mailer $correio): void { … }   // os serviços são injetados
 *
 *       public function falhou(\Throwable $erro): void { … }    // quando já não volta a tentar
 *   }
 *
 *   despachar(new EnviarFatura($fatura));
 *
 * Uma tarefa pode correr mais do que uma vez: repeti-la não deve fazer mal.
 * $tries e $timeout mantêm o nome inglês, porque é a fila que os lê.
 */
abstract class Tarefa extends Job
{
    /** Chama executar(), com os serviços que os parâmetros pedem. */
    final public function handle(): void
    {
        if (!method_exists($this, 'executar')) {
            throw new \LogicException(static::class . ' precisa do método executar().');
        }
        app()->call([$this, 'executar']);
    }

    /** Segundos a esperar antes de tentar outra vez, depois de $tentativa tentativas. */
    public function esperar(int $tentativa): int
    {
        return parent::backoff($tentativa);
    }

    /** Chamado uma vez, quando já não volta a tentar. */
    public function falhou(\Throwable $erro): void
    {
    }

    final public function backoff(int $attempt): int
    {
        return $this->esperar($attempt);
    }

    final public function failed(\Throwable $error): void
    {
        $this->falhou($error);
    }
}
