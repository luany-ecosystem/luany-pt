<?php

namespace Luany\Pt;

use Luany\Framework\Auth\ApiTokens;

/**
 * ChavesApi — chaves de acesso à API de um utilizador (= ApiTokens).
 *
 *   $chave = chavesApi()->criar($utilizador, 'Telemóvel', ['ler'], expiraEm: 86400);   // mostra-se uma vez
 */
final class ChavesApi
{
    public function __construct(public readonly ApiTokens $chaves)
    {
    }

    /**
     * @param list<string> $permissoes ['*'] é tudo o que o utilizador pode fazer
     * @param int|null     $expiraEm   segundos; null: até ser revogada
     */
    public function criar(object $utilizador, string $nome, array $permissoes = ['*'], ?int $expiraEm = null): string
    {
        return $this->chaves->create($utilizador, $nome, $permissoes, $expiraEm);
    }

    /** @return list<\Luany\Framework\Auth\ApiToken> */
    public function de(object $utilizador): array
    {
        return $this->chaves->of($utilizador);
    }

    public function revogar(object $utilizador, string $id): bool
    {
        return $this->chaves->revoke($utilizador, $id);
    }

    /** @return int quantas */
    public function revogarTodas(object $utilizador): int
    {
        return $this->chaves->revokeAll($utilizador);
    }

    /** Remove as que já expiraram. */
    public function limpar(): int
    {
        return $this->chaves->prune();
    }
}
