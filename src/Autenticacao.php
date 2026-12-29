<?php

namespace Luany\Pt;

use Luany\Framework\Auth\AuthManager;

/**
 * Autenticacao — quem está a usar a aplicação (= AuthManager).
 *
 *   if (!autenticacao()->tentar(['email' => $email, 'password' => $senha])) { … }
 *   autenticacao()->utilizador();
 */
final class Autenticacao
{
    public function __construct(public readonly AuthManager $autenticacao)
    {
    }

    /** @param array<string, mixed> $credenciais */
    public function tentar(#[\SensitiveParameter] array $credenciais): bool
    {
        return $this->autenticacao->attempt($credenciais);
    }

    public function entrar(object $utilizador): void
    {
        $this->autenticacao->login($utilizador);
    }

    public function sair(): void
    {
        $this->autenticacao->logout();
    }

    public function utilizador(): ?object
    {
        return $this->autenticacao->user();
    }

    public function id(): int|string|null
    {
        return $this->autenticacao->id();
    }

    /** Há uma sessão iniciada? */
    public function iniciada(): bool
    {
        return $this->autenticacao->check();
    }

    public function visitante(): bool
    {
        return $this->autenticacao->guest();
    }

    /** O endereço pedido antes de entrar. */
    public function destino(string $padrao = '/'): string
    {
        return $this->autenticacao->intended($padrao);
    }
}
