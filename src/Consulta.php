<?php

namespace Luany\Pt;

use Luany\Database\Model;
use Luany\Database\ModelQuery;
use Luany\Database\PaginationResult;
use Luany\Database\QueryBuilder;

/**
 * Consulta — a ModelQuery com nomes em português.
 *
 *   Produto::consulta()
 *       ->onde('ativo', '=', 1)
 *       ->ondeTem('categoria')
 *       ->ordenarPor('nome')
 *       ->com('categoria')
 *       ->paginar(20);
 *
 * Os métodos ingleses continuam disponíveis e devolvem a mesma Consulta.
 * Scopes: escopoAtivos(Consulta $c) no modelo → ->ativos().
 *
 * @template TModel of Model
 * @extends ModelQuery<TModel>
 */
class Consulta extends ModelQuery
{
    /** onde('preco', '<', 10), ou onde('id', 5) para "=". */
    public function onde(string $coluna, mixed $operador, mixed $valor = null): static
    {
        return $this->encadear('where', func_num_args() === 2 ? [$coluna, $operador] : [$coluna, $operador, $valor]);
    }

    public function ouOnde(string $coluna, mixed $operador, mixed $valor = null): static
    {
        return $this->encadear('orWhere', func_num_args() === 2 ? [$coluna, $operador] : [$coluna, $operador, $valor]);
    }

    public function ordenarPor(string $coluna, string $direcao = 'ASC'): static
    {
        return $this->encadear('orderBy', [$coluna, $direcao]);
    }

    public function limite(int $limite): static
    {
        return $this->encadear('limit', [$limite]);
    }

    /** @param string|array<int|string, mixed> ...$relacoes */
    public function com(string|array ...$relacoes): static
    {
        return $this->with(...$relacoes);
    }

    /** @param (\Closure(Consulta<Model>): mixed)|null $restricao */
    public function ondeTem(string $relacao, ?\Closure $restricao = null, string $operador = '>=', int $quantidade = 1): static
    {
        return $this->whereHas($relacao, $restricao, $operador, $quantidade);
    }

    public function tem(string $relacao, string $operador = '>=', int $quantidade = 1): static
    {
        return $this->has($relacao, $operador, $quantidade);
    }

    /** @param string|array<int|string, mixed> ...$relacoes */
    public function comContagem(string|array ...$relacoes): static
    {
        return $this->withCount(...$relacoes);
    }

    /** @return array<int, TModel> */
    public function obter(): array
    {
        return $this->get();
    }

    /** @return ?TModel */
    public function primeiro(): ?Model
    {
        return $this->first();
    }

    /** @return TModel */
    public function primeiroOuFalhar(): Model
    {
        return $this->firstOrFail();
    }

    public function paginar(int $porPagina = 15, int $pagina = 1): PaginationResult
    {
        return $this->paginate($porPagina, $pagina);
    }

    /** @return array<int|string, mixed> */
    public function extrair(string $coluna, ?string $chave = null): array
    {
        return $this->pluck($coluna, $chave);
    }

    public function contar(): int
    {
        return (int) $this->count();
    }

    /** @param callable(array<int, TModel>, int): (bool|null|void) $funcao */
    public function emBlocos(int $tamanho, callable $funcao): bool
    {
        return $this->chunk($tamanho, $funcao);
    }

    // ── Mais condições, junções e ordem ─────────────────────────────────────

    /** @param array<int, mixed> $valores */
    public function ondeEm(string $coluna, array $valores): static
    {
        return $this->encadear('whereIn', [$coluna, $valores]);
    }

    /** @param array<int, mixed> $valores */
    public function ondeNaoEm(string $coluna, array $valores): static
    {
        return $this->encadear('whereNotIn', [$coluna, $valores]);
    }

    /** @param array<int, mixed> $valores */
    public function ouOndeEm(string $coluna, array $valores): static
    {
        return $this->encadear('orWhereIn', [$coluna, $valores]);
    }

    /** @param array{0: mixed, 1: mixed} $intervalo */
    public function ondeEntre(string $coluna, array $intervalo): static
    {
        return $this->encadear('whereBetween', [$coluna, $intervalo]);
    }

    /** @param array{0: mixed, 1: mixed} $intervalo */
    public function ondeNaoEntre(string $coluna, array $intervalo): static
    {
        return $this->encadear('whereNotBetween', [$coluna, $intervalo]);
    }

    public function ondeNulo(string $coluna): static
    {
        return $this->encadear('whereNull', [$coluna]);
    }

    public function ondeNaoNulo(string $coluna): static
    {
        return $this->encadear('whereNotNull', [$coluna]);
    }

    public function ondeColuna(string $primeira, string $operador, string $segunda): static
    {
        return $this->encadear('whereColumn', [$primeira, $operador, $segunda]);
    }

    /** @param array<int, mixed> $valores */
    public function ondeSql(string $sql, array $valores = []): static
    {
        return $this->encadear('whereRaw', [$sql, $valores]);
    }

    /** @param array<int, mixed> $valores */
    public function ouOndeSql(string $sql, array $valores = []): static
    {
        return $this->encadear('orWhereRaw', [$sql, $valores]);
    }

    public function selecionar(string ...$colunas): static
    {
        return $this->encadear('select', array_values($colunas));
    }

    /** @param array<int, mixed> $valores */
    public function selecionarSql(string $expressao, array $valores = []): static
    {
        return $this->encadear('selectRaw', [$expressao, $valores]);
    }

    public function distintos(): static
    {
        return $this->encadear('distinct', []);
    }

    public function juntar(string $tabela, string $primeira, string $operador, string $segunda): static
    {
        return $this->encadear('join', [$tabela, $primeira, $operador, $segunda]);
    }

    public function juntarEsquerda(string $tabela, string $primeira, string $operador, string $segunda): static
    {
        return $this->encadear('leftJoin', [$tabela, $primeira, $operador, $segunda]);
    }

    public function agruparPor(string ...$colunas): static
    {
        return $this->encadear('groupBy', array_values($colunas));
    }

    public function tendo(string $coluna, string $operador, mixed $valor): static
    {
        return $this->encadear('having', [$coluna, $operador, $valor]);
    }

    /** @param array<int, mixed> $valores */
    public function tendoSql(string $sql, array $valores = []): static
    {
        return $this->encadear('havingRaw', [$sql, $valores]);
    }

    public function ordenarPorDesc(string $coluna): static
    {
        return $this->encadear('orderByDesc', [$coluna]);
    }

    public function ordenarPorSql(string $expressao): static
    {
        return $this->encadear('orderByRaw', [$expressao]);
    }

    public function saltar(int $quantidade): static
    {
        return $this->encadear('offset', [$quantidade]);
    }

    /** Até ao fim da transação, mais ninguém altera nem bloqueia as linhas lidas. Precisa de uma transação. */
    public function bloquearParaAlterar(): static
    {
        return $this->encadear('lockForUpdate', []);
    }

    /** Os outros podem ler as linhas, mas não alterá-las. Precisa de uma transação. */
    public function bloquearParaLer(): static
    {
        return $this->encadear('sharedLock', []);
    }

    public function semEscopo(string $nome): static
    {
        return $this->encadear('withoutScope', [$nome]);
    }

    /**
     * Condições entre parênteses:
     *   ->onde('ativo', 1)->ondeGrupo(fn (Consulta $c) => $c->onde('a', 1)->ouOnde('b', 2))
     *
     * @param \Closure(Consulta<TModel>): mixed $condicoes
     */
    public function ondeGrupo(\Closure $condicoes): static
    {
        return $this->encadear('whereNested', [$this->noGrupo($condicoes)]);
    }

    /** @param \Closure(Consulta<TModel>): mixed $condicoes */
    public function ouOndeGrupo(\Closure $condicoes): static
    {
        return $this->encadear('orWhereNested', [$this->noGrupo($condicoes)]);
    }

    /**
     * @param \Closure(Consulta<TModel>): mixed $condicoes
     * @return \Closure(QueryBuilder): mixed
     */
    private function noGrupo(\Closure $condicoes): \Closure
    {
        return fn (QueryBuilder $grupo) => $condicoes(new self($this->getModel(), $grupo));
    }

    /**
     * Só aplica as condições se houver valor (null, false, '' e [] não contam):
     *   ->quando($pedido->query('cidade'), fn (Consulta $c, $cidade) => $c->onde('cidade', $cidade))
     *
     * @param callable(static, mixed): mixed        $aplicar
     * @param (callable(static, mixed): mixed)|null $senao
     */
    public function quando(mixed $valor, callable $aplicar, ?callable $senao = null): static
    {
        return $this->when($valor, $aplicar, $senao);
    }

    /** @param (\Closure(Consulta<Model>): mixed)|null $restricao */
    public function ouOndeTem(string $relacao, ?\Closure $restricao = null, string $operador = '>=', int $quantidade = 1): static
    {
        return $this->orWhereHas($relacao, $restricao, $operador, $quantidade);
    }

    /** @param (\Closure(Consulta<Model>): mixed)|null $restricao */
    public function ondeNaoTem(string $relacao, ?\Closure $restricao = null): static
    {
        return $this->whereDoesntHave($relacao, $restricao);
    }

    public function naoTem(string $relacao): static
    {
        return $this->doesntHave($relacao);
    }

    /** Inclui os que têm eliminação lógica. */
    public function comApagados(): static
    {
        return $this->withTrashed();
    }

    public function soApagados(): static
    {
        return $this->onlyTrashed();
    }

    // ── Ler ─────────────────────────────────────────────────────────────────

    /** @return ?TModel */
    public function encontrar(int|string $id): ?Model
    {
        return $this->find($id);
    }

    /** @return TModel */
    public function encontrarOuFalhar(int|string $id): Model
    {
        return $this->findOrFail($id);
    }

    public function existe(): bool
    {
        return (bool) $this->exists();
    }

    public function somar(string $coluna): int|float|null
    {
        return $this->sum($coluna);
    }

    public function media(string $coluna): ?float
    {
        return $this->avg($coluna);
    }

    public function minimo(string $coluna): mixed
    {
        return $this->min($coluna);
    }

    public function maximo(string $coluna): mixed
    {
        return $this->max($coluna);
    }

    /**
     * Em blocos pela chave primária: seguro quando a função altera ou apaga.
     *
     * @param callable(array<int, TModel>, int): (bool|null|void) $funcao
     */
    public function emBlocosPorId(int $tamanho, callable $funcao, ?string $coluna = null): bool
    {
        return $this->chunkById($tamanho, $funcao, $coluna);
    }

    /**
     * Um modelo de cada vez.
     *
     * @param bool $emFluxo lê as linhas à medida que chegam, noutra ligação (fora de transações)
     * @return \Generator<int, TModel>
     */
    public function percorrer(bool $emFluxo = false): \Generator
    {
        return $this->cursor($emFluxo);
    }

    // ── Alterar (todas as linhas que a consulta encontra) ───────────────────

    /**
     * @param array<string, mixed> $dados
     * @return int quantas linhas
     */
    public function atualizar(array $dados): int
    {
        return $this->update($dados);
    }

    /** Quantas linhas apagou. Com eliminação lógica, marca-as. */
    public function apagar(): int
    {
        return $this->delete();
    }

    public function apagarDefinitivamente(): int
    {
        return $this->forceDelete();
    }

    /**
     * Soma na base de dados, sem perder alterações simultâneas.
     *
     * @param array<string, mixed> $extra outras colunas a alterar ao mesmo tempo
     */
    public function aumentar(string $coluna, int|float|string $valor = 1, array $extra = []): int
    {
        return $this->increment($coluna, $valor, $extra);
    }

    /** @param array<string, mixed> $extra */
    public function diminuir(string $coluna, int|float|string $valor = 1, array $extra = []): int
    {
        return $this->decrement($coluna, $valor, $extra);
    }

    /**
     * Insere as linhas ou, se já existirem, atualiza-as, numa só instrução.
     *
     * @param array<int, array<string, mixed>>|array<string, mixed> $linhas
     * @param array<int, string>      $unicas    colunas de uma chave primária ou de um índice único
     * @param array<int, string>|null $atualizar as colunas a alterar (todas menos $unicas)
     */
    public function inserirOuAtualizar(array $linhas, array $unicas, ?array $atualizar = null): int
    {
        return $this->upsert($linhas, $unicas, $atualizar);
    }

    /**
     * Chama um método do QueryBuilder (via ModelQuery::__call, que guarda a
     * consulta alterada) e devolve esta Consulta.
     *
     * @param array<int, mixed> $argumentos
     */
    private function encadear(string $metodo, array $argumentos): static
    {
        parent::__call($metodo, $argumentos);

        return $this;
    }

    /**
     * Scopes em português: escopoAtivos() no modelo responde a ->ativos().
     *
     * @param array<int, mixed> $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        $model  = $this->getModel();
        $escopo = 'escopo' . ucfirst($method);

        if (method_exists($model, $escopo)) {
            (new $model())->{$escopo}($this, ...$arguments);
            return $this;
        }

        return parent::__call($method, $arguments);
    }
}
