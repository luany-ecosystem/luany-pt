# luany/pt — Luany em Português

> **Só para o Luany 1.x.** Este pacote funciona com o Luany 1.x e está completo: recebe correções, mas não novas funcionalidades. O Luany 2.0 tem a API só em inglês. Um projeto que usa `luany/pt` fica na 1.x.

A API do framework [Luany](https://docs.luany.dev) em português: modelos, consultas, migrations, rotas e helpers.

```bash
composer require luany/pt
```

Quem não instala o pacote não vê nada em português. Com ele, as classes inglesas continuam disponíveis e podem misturar-se com as portuguesas.

## Modelos e consultas

```php
use Luany\Database\Relations\BelongsTo;
use Luany\Pt\Consulta;
use Luany\Pt\Modelo;

class Produto extends Modelo
{
    protected string $tabela       = 'produtos';
    protected array  $preenchiveis = ['nome', 'preco', 'categoria_id'];
    protected array  $ocultos      = ['custo'];
    protected array  $conversoes   = ['ativo' => 'bool'];
    protected ?bool  $datasAutomaticas = true;

    public function categoria(): BelongsTo
    {
        return $this->pertenceA(Categoria::class);
    }

    public function escopoAtivos(Consulta $c): void
    {
        $c->onde('ativo', '=', 1);
    }
}

$produto = Produto::encontrar(1);
$lista   = Produto::ativos()
    ->onde('preco', '<', 10)
    ->ordenarPor('nome')
    ->com('categoria')
    ->paginar(20);

$novo = Produto::criar(['nome' => 'Café', 'preco' => 2]);
$novo->atualizar(['preco' => 2.5]);
$novo->apagar();
```

`Modelo` é uma subclasse de `Model` e `Consulta` de `ModelQuery`: um `Produto` é um `Model` em tudo (relações, eventos, eager loading) e toda a cadeia de uma consulta continua a ser uma `Consulta`, mesmo com métodos ingleses pelo meio.

| Modelo | | Consulta | |
|---|---|---|---|
| `encontrar`, `encontrarOuFalhar` | find | `onde`, `ouOnde` | where |
| `todos`, `contar` | all, count | `ordenarPor`, `limite` | orderBy, limit |
| `onde`, `primeiroOnde` | where (SQL), firstWhere | `com`, `comContagem` | with, withCount |
| `criar`, `primeiroOuNovo`, `primeiroOuCriar`, `atualizarOuCriar` | create… | `ondeTem`, `tem` | whereHas, has |
| `guardar`, `atualizar`, `apagar`, `recarregar`, `preencher` | save, update, delete, refresh, fill | `obter`, `primeiro`, `primeiroOuFalhar` | get, first… |
| `paraArray`, `paraJson`, `existe`, `chavePrimaria`, `foiAlterado` | toArray… | `paginar`, `extrair`, `contar`, `emBlocos` | paginate, pluck, count, chunk |
| `temUm`, `temMuitos`, `pertenceA`, `pertenceAMuitos` | relações | `escopoX()` | scopeX() |

Mais em `Consulta`:

| | |
|---|---|
| Condições | `ondeEm`, `ondeNaoEm`, `ondeEntre`, `ondeNaoEntre`, `ondeNulo`, `ondeNaoNulo`, `ondeColuna`, `ondeSql`, `ondeGrupo`, `quando` |
| Relações | `ondeNaoTem`, `ouOndeTem`, `naoTem` |
| Junções e grupos | `juntar`, `juntarEsquerda`, `agruparPor`, `tendo`, `tendoSql`, `selecionar`, `selecionarSql`, `distintos` |
| Ordem | `ordenarPorDesc`, `ordenarPorSql`, `saltar` |
| Totais | `somar`, `media`, `minimo`, `maximo`, `existe` |
| Muitas linhas | `emBlocosPorId`, `percorrer` |
| Alterar | `atualizar`, `apagar`, `aumentar`, `diminuir`, `inserirOuAtualizar` |
| Bloquear, numa transação | `bloquearParaAlterar`, `bloquearParaLer` |

```php
Livro::consulta()
    ->quando($pedido->query('autor'), fn (Consulta $c, $autor) => $c->onde('autor_id', $autor))
    ->ondeGrupo(fn (Consulta $c) => $c->onde('paginas', '<', 200)->ouOnde('gratuito', true))
    ->ordenarPorDesc('created_at')
    ->paginar(20);
```

Eventos: `Livro::antesDeGuardar(fn (Livro $l) => …)`, com `antesDe` e `depoisDe` para `Criar`, `Atualizar`, `Guardar`, `Apagar` e `Restaurar`. Uma função `antesDe…` que devolve `false` impede a operação.

Eliminação lógica: `use EliminacaoLogica;` no modelo dá `restaurar()`, `foiApagado()` e `apagarDefinitivamente()`, e `comApagados()` e `soApagados()` nas consultas.

## Migrations

```php
use Luany\Pt\Esquema;
use Luany\Pt\Tabela;

return new class {
    public function up(\PDO $pdo): void
    {
        Esquema::para($pdo)->criar('produtos', function (Tabela $t) {
            $t->id();
            $t->chaveEstrangeira('categoria_id')->restrita()->apagarEmCascata();  // → categorias(id)
            $t->texto('nome');
            $t->decimal('preco')->padrao(0);
            $t->booleano('ativo')->padrao(true);
            $t->textoLongo('descricao')->anulavel();
            $t->marcasTempo();
        });
    }

    public function down(\PDO $pdo): void
    {
        Esquema::para($pdo)->apagarSeExistir('produtos');
    }
};
```

Colunas: `texto`, `textoLongo`, `textoExtenso`, `inteiro`, `inteiroGrande`, `decimal`, `booleano`, `data`, `dataHora`, `hora`, `marcaTempo`, `marcasTempo`, `eliminacaoLogica`, `json`, `uuid`, `enum`. Modificadores: `anulavel`, `padrao`, `unico`, `indice`, `semSinal`, `primaria`. `restrita()` usa o plural português (`categoria_id` → `categorias`, `autor_id` → `autores`).

## Rotas

```php
use Luany\Pt\Rota;

Rota::get('/', [InicioControlador::class, 'index'])->nome('inicio');
Rota::get('/produtos/{produto}', [ProdutoControlador::class, 'show'])->cache(3600); // cache automática da página
Rota::recurso('produtos', ProdutoControlador::class, ['exceto' => ['destroy']]);
Rota::prefixo('/admin')->middleware(Autenticado::class)->grupo(function () {
    Rota::vista('/painel', 'admin.painel')->nome('admin.painel');
});
```

Os endereços dos formulários de um recurso são `/produtos/create` e `/produtos/{id}/edit`. Para os ter em português:

```php
Rota::recurso('produtos', ProdutoControlador::class, ['caminhos' => ['create' => 'criar', 'edit' => 'editar']]);
rota('produtos.create');   // /produtos/criar
```

Os verbos HTTP não se traduzem. Também: `qualquer`, `recursoApi`, `grupo`, `vincular`, `modelo`.

## Tarefas e agenda

```php
use Luany\Pt\Tarefa;

final class EnviarFatura extends Tarefa
{
    public int $tries = 5;

    public function __construct(private Fatura $fatura) {}

    public function executar(): void
    {
        correio($this->fatura->email)->assunto('A sua fatura')->enviar('emails.fatura', ['fatura' => $this->fatura]);
    }

    public function falhou(\Throwable $erro): void { /* já não volta a tentar */ }
}

despachar(new EnviarFatura($fatura));

// bootstrap/schedule.php
agenda()->tarefa(new EnviarRelatorio())->diasUteis('08:00');
agenda()->chamar('limpar chaves', fn () => chavesApi()->limpar())->diariamente('03:00');
```

`executar()` recebe os serviços que os parâmetros pedirem. `$tries` (tentativas) e `$timeout` (segundos de cada uma) mantêm o nome inglês, porque é a fila que os lê.

## Ficheiros, permissões e autenticação

```php
$caminho = armazenamento('public')->guardarEnviado('avatares', $pedido->file('avatar'));
return armazenamento()->descarregar('faturas/2026-001.pdf', 'fatura.pdf');

permissoes()->definir('ver-relatorios', fn (Utilizador $u) => $u->perfil === 'gestor');
if (pode('ver-relatorios')) { … }
autorizar('atualizar', $produto);          // 403 se não puder

$chave = chavesApi()->criar($utilizador, 'Telemóvel', ['ler']);

autenticacao()->tentar(['email' => $email, 'password' => $senha]);
autenticacao()->utilizador();
```

## Helpers

`vista()`, `redirecionar()`, `resposta()`, `validar()`, `rota()`, `configuracao()`, `sessao()`, `valorAnterior()`, `abortar()`, `traduzir()`, `registo()` (ou `registro()`), `data()` (datas no locale da aplicação: `data($artigo->created_at, 'long')` → `23 de novembro de 2026`; estilos `short`, `medium`, `long`, `full`, `time`, `datetime`). Também: `lembrar()` e `esquecer()` (cache), `aviso()` e `obterAviso()` (mensagem para a página seguinte), `idioma()`. Iguais: `url()`, `e()`, `env()`, `asset()`.

## Com o resto do "Luany em Português"

- **Vistas:** `LUANY_SYNTAX=pt` → `@se`, `@paracada`, `@secao`… (luany/lte 1.4).
- **Mensagens da CLI:** `LUANY_DEV_LANGUAGE=pt` (luany/cli 1.11).
- A tabela de nomes está em `resources/aliases.pt.json`; um teste garante que cada nome existe nas duas línguas.

---

**English:** `luany/pt` adds Portuguese names for the Luany API — `Modelo` (Model), `Consulta` (ModelQuery), `Esquema`/`Tabela` (Schema/Blueprint), `Rota` (Route) and helpers. They are subclasses or thin facades: English names keep working and the two can be mixed.

## License

MIT
