<?php

namespace Luany\Pt;

use Luany\Framework\Auth\Gate;

/**
 * Permissoes — quem pode fazer o quê (= Gate).
 *
 *   permissoes()->definir('ver-relatorios', fn (Utilizador $u) => $u->perfil === 'gestor');
 *   permissoes()->politica(Produto::class, ProdutoPolitica::class);
 *
 *   pode('ver-relatorios');
 *   autorizar('atualizar', $produto);   // ProdutoPolitica::atualizar($u, $produto); 403 se não puder
 *
 * Sem politica(), a política de App\Models\Produto é App\Policies\ProdutoPolicy.
 */
final class Permissoes
{
    public function __construct(public readonly Gate $permissoes)
    {
    }

    /** @param callable $regra recebe o utilizador e o que foi dado a pode() */
    public function definir(string $permissao, callable $regra): self
    {
        $this->permissoes->define($permissao, $regra);
        return $this;
    }

    /**
     * @param class-string        $modelo
     * @param class-string|object $politica
     */
    public function politica(string $modelo, string|object $politica): self
    {
        $this->permissoes->policy($modelo, $politica);
        return $this;
    }

    /** Antes de cada regra: true permite, false recusa, null deixa a decisão à regra. */
    public function antes(callable $regra): self
    {
        $this->permissoes->before($regra);
        return $this;
    }

    public function permite(string $permissao, mixed ...$argumentos): bool
    {
        return $this->permissoes->allows($permissao, ...$argumentos);
    }

    public function recusa(string $permissao, mixed ...$argumentos): bool
    {
        return $this->permissoes->denies($permissao, ...$argumentos);
    }

    public function autorizar(string $permissao, mixed ...$argumentos): void
    {
        $this->permissoes->authorize($permissao, ...$argumentos);
    }

    /** As permissões de outro utilizador. */
    public function para(?object $utilizador): self
    {
        return new self($this->permissoes->forUser($utilizador));
    }
}
