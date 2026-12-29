<?php

namespace Luany\Pt\Tests;

use Luany\Database\Connection;
use Luany\Database\Model;
use Luany\Database\Relations\BelongsTo;
use Luany\Database\Relations\HasMany;
use Luany\Pt\Consulta;
use Luany\Pt\EliminacaoLogica;
use Luany\Pt\Esquema;
use Luany\Pt\Modelo;
use Luany\Pt\Tabela;
use PHPUnit\Framework\TestCase;

final class ConsultaTest extends TestCase
{
    protected function setUp(): void
    {
        $pdo = new \PDO('sqlite::memory:', null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]);
        Model::setConnection(Connection::fromPdo($pdo));
        $esquema = Esquema::para($pdo);
        $esquema->criar('autores', function (Tabela $t) {
            $t->id();
            $t->texto('nome');
        });
        $esquema->criar('livros', function (Tabela $t) {
            $t->id();
            $t->inteiro('autor_id')->anulavel();
            $t->texto('titulo')->unico();
            $t->inteiro('paginas');
            $t->eliminacaoLogica();
        });
        foreach (['Pepetela', 'Ondjaki', 'Sem livros'] as $nome) {
            Autor::criar(['nome' => $nome]);
        }
        foreach ([[1, 'Mayombe', 250], [1, 'Predadores', 380], [2, 'Bom Dia Camaradas', 140], [null, 'Anónimo', 90]] as [$autor, $titulo, $paginas]) {
            Livro::criar(['autor_id' => $autor, 'titulo' => $titulo, 'paginas' => $paginas]);
        }
    }

    protected function tearDown(): void
    {
        Livro::flushEventListeners();
    }

    /**
     * @param Consulta<Livro> $c
     * @return list<int>
     */
    private function ids(Consulta $c): array
    {
        return array_map('intval', array_values($c->ordenarPor('livros.id')->extrair('id')));
    }

    public function test_condicoes(): void
    {
        $q = static fn (): Consulta => Livro::consulta();
        $this->assertSame([1, 2], $this->ids($q()->onde('autor_id', 1)));
        $this->assertSame([4], $this->ids($q()->onde('autor_id', null)));
        $this->assertSame([1, 2, 3], $this->ids($q()->onde('autor_id', 1)->ouOnde('autor_id', 2)));
        $this->assertSame([1, 3], $this->ids($q()->ondeEm('id', [1, 3])));
        $this->assertSame([2, 4], $this->ids($q()->ondeNaoEm('id', [1, 3])));
        $this->assertSame([1, 4], $this->ids($q()->onde('id', 1)->ouOndeEm('id', [4])));
        $this->assertSame([1, 3], $this->ids($q()->ondeEntre('paginas', [100, 300])));
        $this->assertSame([2, 4], $this->ids($q()->ondeNaoEntre('paginas', [100, 300])));
        $this->assertSame([4], $this->ids($q()->ondeNulo('autor_id')));
        $this->assertSame([1, 2, 3], $this->ids($q()->ondeNaoNulo('autor_id')));
        $this->assertSame([1], $this->ids($q()->ondeColuna('id', '=', 'autor_id')));
        $this->assertSame([2, 4], $this->ids($q()->ondeSql('paginas > ?', [300])->ouOndeSql('paginas < ?', [100])));
        $this->assertSame([1, 3], $this->ids($q()->quando('', fn (Consulta $c) => $c->onde('id', 9))->quando(300, fn (Consulta $c, $n) => $c->ondeEntre('paginas', [100, $n]))));
        $this->assertSame([4], $this->ids($q()->quando(null, fn (Consulta $c) => $c, fn (Consulta $c) => $c->onde('id', 4))));
    }

    public function test_grupos(): void
    {
        $this->assertSame([1], $this->ids(Livro::consulta()->onde('autor_id', 1)->ondeGrupo(fn (Consulta $c) => $c->onde('id', 1)->ouOnde('id', 3))));
        $this->assertSame([3, 1], [
            Livro::consulta()->onde('id', 9)->ouOndeGrupo(fn (Consulta $c) => $c->onde('paginas', '<', 200)->ondeNaoNulo('autor_id'))->primeiro()?->id,
            Livro::consulta()->onde('autor_id', 1)->ondeGrupo(fn (Consulta $c) => $c->curtos()->ouOnde('id', 2))->contar(),
        ]);
        $this->assertSame([1, 2, 4], $this->ids(Livro::consulta()->ondeGrupo(fn (Consulta $c) => $c->ondeTem('autor', fn (Consulta $a) => $a->onde('nome', 'Pepetela'))->ouOnde('id', 4))));
    }

    public function test_relacoes(): void
    {
        $this->assertSame(['Sem livros'], array_values(Autor::consulta()->naoTem('livros')->extrair('nome')));
        $this->assertSame(['Ondjaki', 'Sem livros'], array_values(Autor::consulta()->ondeNaoTem('livros', fn (Consulta $c) => $c->onde('paginas', '>', 200))->extrair('nome')));
        $this->assertSame(['Ondjaki', 'Sem livros'], array_values(Autor::consulta()->onde('id', 3)->ouOndeTem('livros', fn (Consulta $c) => $c->onde('paginas', '<', 200))->ordenarPor('id')->extrair('nome')));
    }

    public function test_juncoes_grupos_e_totais(): void
    {
        $linhas = Livro::consulta()->juntar('autores', 'autores.id', '=', 'livros.autor_id')
            ->selecionar('autores.nome')->selecionarSql('COUNT(*) AS total')
            ->agruparPor('autores.nome')->tendoSql('COUNT(*) > ?', [1])->obter();
        $this->assertSame([['Pepetela', 2]], array_map(fn ($l) => [$l->nome, (int) $l->total], $linhas));
        $this->assertSame(4, Livro::consulta()->juntarEsquerda('autores', 'autores.id', '=', 'livros.autor_id')->contar());
        $this->assertCount(1, Livro::consulta()->selecionar('autor_id')->agruparPor('autor_id')->tendo('autor_id', '>', 1)->obter());
        $this->assertCount(3, Livro::consulta()->selecionar('autor_id')->distintos()->obter());

        $this->assertEquals([860, 215.0, 90, 380], [Livro::consulta()->somar('paginas'), Livro::consulta()->media('paginas'), Livro::consulta()->minimo('paginas'), Livro::consulta()->maximo('paginas')]);
        $this->assertSame([true, false], [Livro::consulta()->existe(), Livro::consulta()->onde('id', 9)->existe()]);
    }

    public function test_ordem_e_leitura(): void
    {
        $this->assertSame([2, 1], array_map(fn (Livro $l) => (int) $l->id, Livro::consulta()->ordenarPorDesc('paginas')->limite(2)->obter()));
        $this->assertSame(1, (int) Livro::consulta()->ordenarPorSql('paginas DESC')->saltar(1)->limite(1)->primeiro()?->id);
        $this->assertSame('Mayombe', Livro::consulta()->encontrar(1)?->titulo);
        $this->assertSame('Mayombe', Livro::consulta()->encontrarOuFalhar(1)->titulo);
        $this->assertSame(4, count(iterator_to_array(Livro::consulta()->percorrer(), false)));
        $vistos = 0;
        Livro::consulta()->emBlocosPorId(3, function (array $livros) use (&$vistos) { $vistos += count($livros); });
        $this->assertSame(4, $vistos);
        Livro::getConnection()->transaction(function () {
            $this->assertSame([1, 2, 3, 4], $this->ids(Livro::consulta()->bloquearParaAlterar()));
            $this->assertSame([1, 2, 3, 4], $this->ids(Livro::consulta()->bloquearParaLer()));
        });
    }

    public function test_alterar(): void
    {
        $this->assertSame(2, Livro::consulta()->onde('autor_id', 1)->atualizar(['paginas' => 10]));
        $this->assertSame(1, Livro::consulta()->onde('id', 1)->aumentar('paginas', 5));
        $this->assertSame(1, Livro::consulta()->onde('id', 1)->diminuir('paginas', 2));
        $livro = Livro::encontrarOuFalhar(1);
        $this->assertSame(13, (int) $livro->paginas);
        $livro->aumentar('paginas');
        $livro->diminuir('paginas', 4);
        $this->assertSame(10, (int) Livro::encontrarOuFalhar(1)->paginas);

        Livro::consulta()->inserirOuAtualizar([['titulo' => 'Mayombe', 'paginas' => 1], ['titulo' => 'Novo', 'paginas' => 2]], ['titulo'], ['paginas']);
        $this->assertSame([5, 1], [Livro::contar(), (int) Livro::encontrarOuFalhar(1)->paginas]);
    }

    public function test_eliminacao_logica(): void
    {
        $livro = Livro::encontrarOuFalhar(1);
        $this->assertTrue($livro->apagar());
        $this->assertTrue($livro->foiApagado());
        $this->assertSame([2, 3, 4], $this->ids(Livro::consulta()));
        $this->assertSame([1, 2, 3, 4], $this->ids(Livro::consulta()->comApagados()));
        $this->assertSame([1, 2, 3, 4], $this->ids(Livro::consulta()->semEscopo(Consulta::SOFT_DELETES)));
        $this->assertSame([1], $this->ids(Livro::consulta()->soApagados()));
        $this->assertTrue($livro->restaurar());
        $this->assertSame(4, Livro::contar());

        $this->assertSame(1, Livro::consulta()->onde('id', 2)->apagar());
        $this->assertSame(1, Livro::consulta()->comApagados()->onde('id', 2)->apagarDefinitivamente());
        $this->assertTrue($livro->apagarDefinitivamente());
        $this->assertSame([3, 4], $this->ids(Livro::consulta()->comApagados()));
    }

    public function test_eventos(): void
    {
        $registo = [];
        foreach (['antesDeCriar', 'depoisDeCriar', 'antesDeAtualizar', 'depoisDeAtualizar', 'antesDeGuardar', 'depoisDeGuardar', 'antesDeApagar', 'depoisDeApagar', 'antesDeRestaurar', 'depoisDeRestaurar'] as $evento) {
            Livro::{$evento}(function () use (&$registo, $evento) { $registo[] = $evento; });
        }
        $livro = Livro::criar(['titulo' => 'X', 'paginas' => 1]);
        $criar = $registo;
        $registo = [];
        $livro->atualizar(['paginas' => 2]);
        $livro->apagar();
        $livro->restaurar();
        sort($criar);
        $this->assertSame(['antesDeCriar', 'antesDeGuardar', 'depoisDeCriar', 'depoisDeGuardar'], $criar);
        foreach (['antesDeAtualizar', 'depoisDeAtualizar', 'antesDeApagar', 'depoisDeApagar', 'antesDeRestaurar', 'depoisDeRestaurar'] as $evento) {
            $this->assertContains($evento, $registo);
        }

        Livro::observar(new class {
            public function deleting(): bool { return false; }
        });
        $this->assertFalse($livro->apagar());
    }
}

/** @property string $nome */
final class Autor extends Modelo
{
    protected string $tabela       = 'autores';
    protected array  $preenchiveis = ['nome'];
    protected ?bool  $datasAutomaticas = false;

    public function livros(): HasMany
    {
        return $this->temMuitos(Livro::class, 'autor_id');
    }
}

final class Livro extends Modelo
{
    use EliminacaoLogica;

    protected string $tabela       = 'livros';
    protected array  $preenchiveis = ['autor_id', 'titulo', 'paginas'];
    protected ?bool  $datasAutomaticas = false;

    public function autor(): BelongsTo
    {
        return $this->pertenceA(Autor::class, 'autor_id');
    }

    public function escopoCurtos(Consulta $c): void
    {
        $c->onde('paginas', '<', 200);
    }
}
