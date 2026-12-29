<?php

namespace Luany\Pt;

use Luany\Database\Concerns\SoftDeletes;

/**
 * Eliminação lógica (= SoftDeletes): apagar() marca a linha, não a remove.
 * A tabela precisa da coluna de $t->eliminacaoLogica().
 *
 *   class Produto extends Modelo { use EliminacaoLogica; }
 *
 *   $produto->apagar();       $produto->foiApagado();   // true
 *   $produto->restaurar();
 *   Produto::consulta()->comApagados()->obter();
 */
trait EliminacaoLogica
{
    use SoftDeletes;

    public function restaurar(): bool
    {
        return $this->restore();
    }

    /** Remove a linha da tabela. */
    public function apagarDefinitivamente(): bool
    {
        return $this->forceDelete();
    }

    public function foiApagado(): bool
    {
        return $this->trashed();
    }
}
