<?php

namespace Luany\Pt;

use Luany\Core\Routing\RouteRegistrar;

/**
 * Uma rota acabada de registar: ->nome('produtos.index')->middleware(...)->cache(3600).
 */
final class RotaDefinida
{
    public function __construct(public readonly RouteRegistrar $rota)
    {
    }

    public function nome(string $nome): self
    {
        $this->rota->name($nome);
        return $this;
    }

    public function middleware(mixed $middleware): self
    {
        $this->rota->middleware($middleware);
        return $this;
    }

    /**
     * Cache automática da página (luany/framework 1.17): guardada à primeira
     * visita e servida da cache até os dados que mostra mudarem.
     *
     *   Rota::get('/produtos/{id}', ...)->cache(3600);
     *   Rota::get('/menu', ...)->cache(ttl: 600, etiquetas: ['menu']); // page_cache()->forget('menu')
     *
     * @param int                $ttl       segundos de validade máxima (rede de segurança), pelo menos 1
     * @param array<int, string> $etiquetas etiquetas próprias, para dados que a base de dados não vê
     * @param array<int, string> $variar    uma página para cada valor: 'cookie:moeda', 'header:X-Pais'
     */
    public function cache(int $ttl, array $etiquetas = [], array $variar = []): self
    {
        $this->rota->cache($ttl, $etiquetas, $variar);
        return $this;
    }

    /** Nome inglês, para quem mistura. */
    public function name(string $name): self
    {
        return $this->nome($name);
    }
}
