<?php

namespace Luany\Pt;

use Luany\Framework\Mail\PendingMail;

/**
 * Um email por enviar (= PendingMail).
 *
 *   correio($utilizador->email)->assunto('Bem-vindo')->enviar('emails.bem-vindo', ['nome' => $nome]);
 */
final class Mensagem
{
    public function __construct(public readonly PendingMail $mensagem)
    {
    }

    public function para(string $email, string $nome = ''): self
    {
        $this->mensagem->to($email, $nome);
        return $this;
    }

    /** Com cópia. */
    public function cc(string $email, string $nome = ''): self
    {
        $this->mensagem->cc($email, $nome);
        return $this;
    }

    /** Com cópia oculta. */
    public function cco(string $email, string $nome = ''): self
    {
        $this->mensagem->bcc($email, $nome);
        return $this;
    }

    public function responderPara(string $email, string $nome = ''): self
    {
        $this->mensagem->replyTo($email, $nome);
        return $this;
    }

    public function de(string $email, string $nome = ''): self
    {
        $this->mensagem->from($email, $nome);
        return $this;
    }

    public function assunto(string $assunto): self
    {
        $this->mensagem->subject($assunto);
        return $this;
    }

    public function anexar(string $caminho, string $nome = ''): self
    {
        $this->mensagem->attach($caminho, $nome);
        return $this;
    }

    /** @param array<string, mixed> $dados */
    public function enviar(string $vista, array $dados = []): void
    {
        $this->mensagem->send($vista, $dados);
    }

    /**
     * Como enviar(), mas é a fila que envia, e tenta outra vez se o servidor falhar.
     *
     * @param array<string, mixed> $dados
     */
    public function porNaFila(string $vista, array $dados = [], string $fila = 'default'): void
    {
        $this->mensagem->queue($vista, $dados, $fila);
    }

    public function enviarTexto(string $texto, string $html = ''): void
    {
        $this->mensagem->sendText($texto, $html);
    }
}
