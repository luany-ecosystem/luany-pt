<?php

namespace Luany\Pt;

use Luany\Core\Http\FileResponse;
use Luany\Framework\Storage\Disk;

/**
 * Disco — ficheiros da aplicação (= Disk), locais ou num serviço S3.
 *
 *   $caminho = armazenamento('public')->guardarEnviado('avatares', $pedido->file('avatar'));
 *   armazenamento()->descarregar('faturas/2026-001.pdf', 'fatura.pdf');
 */
final class Disco
{
    public function __construct(public readonly Disk $disco)
    {
    }

    /** @param string|resource $conteudo */
    public function guardar(string $caminho, mixed $conteudo): void
    {
        $this->disco->put($caminho, $conteudo);
    }

    /**
     * Guarda um ficheiro enviado e devolve o caminho. Valide-o primeiro.
     *
     * @param array<string, mixed>|null $enviado
     */
    public function guardarEnviado(string $pasta, ?array $enviado, ?string $nome = null): string
    {
        return $this->disco->putUpload($pasta, $enviado, $nome);
    }

    public function ler(string $caminho): string
    {
        return $this->disco->get($caminho);
    }

    /** @return resource */
    public function abrir(string $caminho)
    {
        return $this->disco->stream($caminho);
    }

    public function existe(string $caminho): bool
    {
        return $this->disco->exists($caminho);
    }

    public function apagar(string ...$caminhos): void
    {
        $this->disco->delete(...$caminhos);
    }

    public function copiar(string $de, string $para): void
    {
        $this->disco->copy($de, $para);
    }

    public function mover(string $de, string $para): void
    {
        $this->disco->move($de, $para);
    }

    /** Em bytes. */
    public function tamanho(string $caminho): int
    {
        return $this->disco->size($caminho);
    }

    public function ultimaAlteracao(string $caminho): int
    {
        return $this->disco->lastModified($caminho);
    }

    /** @return list<string> */
    public function ficheiros(string $pasta = '', bool $subpastas = false): array
    {
        return $this->disco->files($pasta, $subpastas);
    }

    public function url(string $caminho): string
    {
        return $this->disco->url($caminho);
    }

    public function urlTemporario(string $caminho, int $segundos, ?string $descarregarComo = null): string
    {
        return $this->disco->temporaryUrl($caminho, $segundos, $descarregarComo);
    }

    /** @param array<string, string> $cabecalhos */
    public function resposta(string $caminho, array $cabecalhos = []): FileResponse
    {
        return $this->disco->response($caminho, $cabecalhos);
    }

    public function descarregar(string $caminho, ?string $nome = null): FileResponse
    {
        return $this->disco->download($caminho, $nome);
    }
}
