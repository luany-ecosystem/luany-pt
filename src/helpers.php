<?php

/*
 * Helpers em português (luany/pt). Cada um chama o helper inglês do
 * luany/framework; url(), e(), env(), asset() e flash não mudam de nome.
 */

use Luany\Core\Http\Response;

if (!function_exists('vista')) {
    /** @param array<string, mixed> $dados */
    function vista(string $nome, array $dados = []): string
    {
        return view($nome, $dados);
    }
}

if (!function_exists('redirecionar')) {
    function redirecionar(string $url, int $estado = 302): Response
    {
        return redirect($url, $estado);
    }
}

if (!function_exists('resposta')) {
    function resposta(string $corpo = '', int $estado = 200): Response
    {
        return response($corpo, $estado);
    }
}

if (!function_exists('validar')) {
    /**
     * @param array<string, mixed>  $dados
     * @param array<string, string|array<int, string>> $regras
     * @return array<string, mixed>
     */
    function validar(array $dados, array $regras, string $redirecionarPara = ''): array
    {
        return validate($dados, $regras, $redirecionarPara);
    }
}

if (!function_exists('rota')) {
    /** @param array<string, mixed> $parametros */
    function rota(string $nome, array $parametros = []): string
    {
        return route($nome, $parametros);
    }
}

if (!function_exists('configuracao')) {
    /** @param string|array<string, mixed>|null $chave */
    function configuracao(string|array|null $chave = null, mixed $padrao = null): mixed
    {
        return config($chave, $padrao);
    }
}

if (!function_exists('sessao')) {
    function sessao(?string $chave = null, mixed $padrao = null): mixed
    {
        return session($chave, $padrao);
    }
}

if (!function_exists('valorAnterior')) {
    function valorAnterior(string $chave, mixed $padrao = null): mixed
    {
        return old($chave, $padrao);
    }
}

if (!function_exists('abortar')) {
    /** @param array<string, string> $cabecalhos */
    function abortar(int $codigo, string $mensagem = '', array $cabecalhos = []): never
    {
        abort($codigo, $mensagem, $cabecalhos);
    }
}

if (!function_exists('traduzir')) {
    /** @param array<string, mixed> $substituir */
    function traduzir(string $chave, array $substituir = []): string
    {
        return __($chave, $substituir);
    }
}

if (!function_exists('registo')) {
    /** @param array<string, mixed> $contexto */
    function registo(string|\Stringable|null $mensagem = null, array $contexto = [], string $nivel = 'debug'): ?\Psr\Log\LoggerInterface
    {
        return logger($mensagem, $contexto, $nivel);
    }
}

if (!function_exists('registro')) {
    /**
     * Variante de registo() (pt-BR).
     *
     * @param array<string, mixed> $contexto
     */
    function registro(string|\Stringable|null $mensagem = null, array $contexto = [], string $nivel = 'debug'): ?\Psr\Log\LoggerInterface
    {
        return logger($mensagem, $contexto, $nivel);
    }
}

if (!function_exists('data')) {
    /**
     * Uma data no locale da aplicação (= format_date()):
     *   data($artigo->created_at);          // 23/11/2026
     *   data($artigo->created_at, 'long');  // 23 de novembro de 2026
     * Estilos: short, medium, long, full, time, datetime.
     */
    function data(\DateTimeInterface|string|int|null $valor, string $estilo = 'short'): string
    {
        return format_date($valor, $estilo);
    }
}

if (!function_exists('lembrar')) {
    /**
     * Um valor da cache; calcula-o e guarda-o se não estiver lá.
     *   lembrar('totais', 600, fn () => Venda::consulta()->somar('valor'));
     *
     * @param \Closure(): mixed $calcular
     * @param bool              $vigiar   esquece-o quando os dados que leu mudarem
     */
    function lembrar(string $chave, null|int|\DateInterval $validade, \Closure $calcular, bool $vigiar = false): mixed
    {
        return cache()->remember($chave, $validade, $calcular, $vigiar);
    }
}

if (!function_exists('esquecer')) {
    function esquecer(string $chave): bool
    {
        return cache()->forget($chave);
    }
}

if (!function_exists('despachar')) {
    /** @param int $espera segundos antes de poder correr */
    function despachar(\Luany\Framework\Queue\Job $tarefa, int $espera = 0, string $fila = 'default'): string
    {
        return dispatch($tarefa, $espera, $fila);
    }
}

if (!function_exists('agenda')) {
    function agenda(): \Luany\Pt\Agenda
    {
        return new \Luany\Pt\Agenda(schedule());
    }
}

if (!function_exists('armazenamento')) {
    function armazenamento(?string $disco = null): \Luany\Pt\Disco
    {
        return new \Luany\Pt\Disco(storage($disco));
    }
}

if (!function_exists('correio')) {
    function correio(string $email, string $nome = ''): \Luany\Pt\Mensagem
    {
        return new \Luany\Pt\Mensagem(mailer()->to($email, $nome));
    }
}

if (!function_exists('autenticacao')) {
    function autenticacao(): \Luany\Pt\Autenticacao
    {
        return new \Luany\Pt\Autenticacao(auth());
    }
}

if (!function_exists('permissoes')) {
    function permissoes(): \Luany\Pt\Permissoes
    {
        return new \Luany\Pt\Permissoes(gate());
    }
}

if (!function_exists('pode')) {
    function pode(string $permissao, mixed ...$argumentos): bool
    {
        return can($permissao, ...$argumentos);
    }
}

if (!function_exists('autorizar')) {
    /** 403 se o utilizador não puder. */
    function autorizar(string $permissao, mixed ...$argumentos): void
    {
        authorize($permissao, ...$argumentos);
    }
}

if (!function_exists('chavesApi')) {
    function chavesApi(): \Luany\Pt\ChavesApi
    {
        return new \Luany\Pt\ChavesApi(apiTokens());
    }
}

if (!function_exists('aviso')) {
    /** Uma mensagem para a página seguinte: aviso('success', 'Produto criado.'). */
    function aviso(string $tipo, string $mensagem): void
    {
        flash($tipo, $mensagem);
    }
}

if (!function_exists('obterAviso')) {
    /** @return array{type: string, message: string}|null */
    function obterAviso(): ?array
    {
        return get_flash();
    }
}

if (!function_exists('idioma')) {
    function idioma(): string
    {
        return locale();
    }
}
