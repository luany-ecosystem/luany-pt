<?php

namespace Luany\Pt\Tests;

use Luany\Core\Http\Response;
use Luany\Framework\Application;
use Luany\Framework\Auth\AuthManager;
use Luany\Framework\Auth\Gate;
use Luany\Framework\Auth\Hasher;
use Luany\Framework\Auth\UserProvider;
use Luany\Framework\Cache\ArrayStore;
use Luany\Framework\Cache\Cache;
use Luany\Framework\Exceptions\HttpException;
use Luany\Framework\Mail\Mailer;
use Luany\Framework\Mail\Transport\ArrayTransport;
use Luany\Framework\Queue\SyncQueue;
use Luany\Framework\Schedule\Schedule;
use Luany\Framework\Storage\LocalDisk;
use Luany\Framework\Storage\Storage;
use Luany\Framework\Testing\ArraySession;
use Luany\Pt\Tarefa;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/** In processes of their own: the Application is a singleton other tests do without. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ServicosTest extends TestCase
{
    private string $pasta;
    private ArrayTransport $caixa;
    public static ?Pessoa $pessoa = null;

    protected function setUp(): void
    {
        $this->pasta = sys_get_temp_dir() . '/luany-pt-' . bin2hex(random_bytes(6));
        mkdir($this->pasta);
        $this->caixa = new ArrayTransport();
        self::$pessoa = new Pessoa(1);

        $app = new Application($this->pasta);
        $app->instance('cache', new Cache(new ArrayStore()));
        $app->instance(Cache::class, $app->make('cache'));
        $app->instance('queue', new SyncQueue(static fn (object $tarefa) => $app->call([$tarefa, 'handle'])));
        $app->instance('schedule', new Schedule(static fn (): Cache => cache(), static function (): void {}));
        $app->instance('storage', new Storage(['local' => fn () => new LocalDisk($this->pasta, '/ficheiros')]));
        $app->instance('gate', new Gate(static fn () => self::$pessoa, static fn (string $classe) => new $classe()));
        $app->instance('mailer', new Mailer($this->caixa, new \Luany\Framework\Mail\Address('loja@example.com'), static fn (string $v, array $d) => "<p>{$v} {$d['nome']}</p>", static fn (string $v) => !str_ends_with($v, '_text')));
        $app->instance(Mailer::class, $app->make('mailer'));
        $app->instance('auth', new AuthManager(new ArraySession(), new class implements UserProvider {
            public function retrieveById(int|string $id): ?object { return $id == 1 ? ServicosTest::$pessoa : null; }
            public function retrieveByCredentials(array $credentials): ?object { return null; }
            public function idOf(object $user): int|string { return $user->id; }
            public function passwordOf(object $user): string { return ''; }
            public function updatePassword(object $user, string $hash): void {}
        }, new Hasher()));
        Contar::$registo = [];
    }

    protected function tearDown(): void
    {
        foreach (glob($this->pasta . '/*/*') ?: [] as $ficheiro) {
            unlink($ficheiro);
        }
        foreach (glob($this->pasta . '/*') ?: [] as $entrada) {
            is_dir($entrada) ? rmdir($entrada) : unlink($entrada);
        }
        rmdir($this->pasta);
    }

    public function test_uma_tarefa_corre_com_os_servicos_injetados(): void
    {
        despachar(new Contar('a'));
        $this->assertSame(['a ' . Cache::class], Contar::$registo);
    }

    public function test_uma_tarefa_que_falha_chama_falhou_e_diz_quanto_esperar(): void
    {
        try {
            despachar(new Falhar());
            $this->fail('the error reaches the caller');
        } catch (\DomainException) {
        }
        $this->assertSame(['falhou: não deu'], Contar::$registo);
        $this->assertSame([7, 10], [(new Falhar())->backoff(1), (new Contar('a'))->backoff(1)]);
    }

    public function test_uma_tarefa_sem_executar_diz_o_que_falta(): void
    {
        $this->expectExceptionMessage('precisa do método executar()');
        despachar(new Vazia());
    }

    public function test_a_agenda(): void
    {
        agenda()->chamar('um', static fn () => Contar::$registo[] = 'um')->diariamente('03:00');
        agenda()->tarefa(new Contar('b'), nome: 'dois')->diasUteis('08:00')->fusoHorario('Africa/Luanda')->quando(static fn () => true)->semSobreposicao();
        agenda()->chamar('três', static fn () => null)->aCadaMinutos(15);
        agenda()->chamar('quatro', static fn () => null)->aCadaHora(5);
        agenda()->chamar('cinco', static fn () => null)->semanalmente(0, '10:30');
        agenda()->chamar('seis', static fn () => null)->mensalmente(3);
        agenda()->chamar('sete', static fn () => null)->aCadaMinuto();
        agenda()->chamar('oito', static fn () => null)->cron('1 2 3 4 *');

        $this->assertSame(
            ['0 3 * * *', '0 8 * * 1-5', '*/15 * * * *', '5 * * * *', '30 10 * * 0', '0 0 3 * *', '* * * * *', '1 2 3 4 *'],
            array_map(static fn ($t) => $t->expression(), schedule()->tasks())
        );
        $this->assertSame(3600, schedule()->tasks()[1]->lockSeconds());
        // 07:00 UTC is 08:00 in Luanda, on a Monday
        schedule()->run(new \DateTimeImmutable('2026-12-28 07:00', new \DateTimeZone('UTC')), static function (): void {});
        $this->assertSame(['b ' . Cache::class], Contar::$registo);
    }

    public function test_o_armazenamento(): void
    {
        $disco = armazenamento();
        $disco->guardar('notas/a.txt', 'olá');
        $disco->copiar('notas/a.txt', 'notas/b.txt');
        $disco->mover('notas/b.txt', 'notas/c.txt');
        $this->assertSame(['notas/a.txt', 'notas/c.txt'], $disco->ficheiros('notas'));
        $this->assertSame(['olá', 4, false], [$disco->ler('notas/c.txt'), $disco->tamanho('notas/a.txt'), $disco->existe('notas/b.txt')]);
        $this->assertSame('olá', stream_get_contents($disco->abrir('notas/a.txt')));
        $this->assertEqualsWithDelta(time(), $disco->ultimaAlteracao('notas/a.txt'), 5);
        $this->assertStringEndsWith('/ficheiros/notas/a.txt', $disco->url('notas/a.txt'));
        $this->assertInstanceOf(Response::class, $disco->resposta('notas/a.txt'));
        $this->assertStringContainsString('fatura.txt', (string) json_encode($disco->descarregar('notas/a.txt', 'fatura.txt')->getHeaders()));
        $disco->apagar('notas/a.txt', 'notas/c.txt');
        $this->assertSame([], $disco->ficheiros('notas'));
    }

    public function test_as_permissoes(): void
    {
        permissoes()->definir('ver-relatorios', static fn (Pessoa $p) => $p->id === 1)->politica(Artigo::class, ArtigoPolitica::class);
        $this->assertTrue(pode('ver-relatorios'));
        $this->assertTrue(pode('atualizar', new Artigo(1)));
        $this->assertFalse(permissoes()->permite('atualizar', new Artigo(2)));
        $this->assertTrue(permissoes()->recusa('atualizar', new Artigo(2)));
        $this->assertFalse(permissoes()->para(new Pessoa(2))->permite('ver-relatorios'));
        autorizar('atualizar', new Artigo(1));
        try {
            autorizar('atualizar', new Artigo(2));
            $this->fail('403 expected');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        permissoes()->antes(static fn () => true);
        $this->assertTrue(pode('atualizar', new Artigo(2)));
    }

    public function test_o_correio(): void
    {
        correio('ana@example.com', 'Ana')->cc('b@example.com')->cco('c@example.com')->responderPara('r@example.com')
            ->de('d@example.com')->assunto('Olá')->enviar('emails.ola', ['nome' => 'Ana']);
        correio('rui@example.com')->assunto('Texto')->enviarTexto('só texto');
        correio('eva@example.com')->assunto('Fila')->porNaFila('emails.ola', ['nome' => 'Eva']);

        $this->assertCount(3, $this->caixa->messages);
        $this->assertStringContainsString('emails.ola Ana', print_r($this->caixa->messages[0], true));
        $this->assertStringContainsString('emails.ola Eva', print_r($this->caixa->messages[2], true));
    }

    public function test_a_autenticacao_e_a_cache(): void
    {
        $this->assertTrue(autenticacao()->visitante());
        $this->assertFalse(autenticacao()->tentar(['email' => 'x', 'password' => 'y']));
        autenticacao()->entrar(new Pessoa(1));
        $this->assertTrue(autenticacao()->iniciada());
        $this->assertSame([1, self::$pessoa?->id], [autenticacao()->id(), autenticacao()->utilizador()?->id]);
        $this->assertSame('/', autenticacao()->destino());
        autenticacao()->sair();
        $this->assertNull(autenticacao()->utilizador());

        $vezes = 0;
        $ler   = static function () use (&$vezes) { return lembrar('total', 60, static function () use (&$vezes) { return ++$vezes; }); };
        $this->assertSame([1, 1], [$ler(), $ler()]);
        esquecer('total');
        $this->assertSame(2, $ler());
    }
}

final class Contar extends Tarefa
{
    /** @var list<string> */
    public static array $registo = [];

    public function __construct(private string $nome) {}

    public function executar(Cache $cache): void
    {
        self::$registo[] = $this->nome . ' ' . $cache::class;
    }
}

final class Falhar extends Tarefa
{
    public function executar(): void
    {
        throw new \DomainException('não deu');
    }

    public function esperar(int $tentativa): int
    {
        return 7;
    }

    public function falhou(\Throwable $erro): void
    {
        Contar::$registo[] = 'falhou: ' . $erro->getMessage();
    }
}

final class Vazia extends Tarefa
{
}

final class Pessoa
{
    public function __construct(public int $id) {}
}

final class Artigo
{
    public function __construct(public int $autor) {}
}

final class ArtigoPolitica
{
    public function atualizar(Pessoa $pessoa, Artigo $artigo): bool
    {
        return $pessoa->id === $artigo->autor;
    }
}
