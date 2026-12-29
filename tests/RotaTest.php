<?php

namespace Luany\Pt\Tests;

use Luany\Core\Http\Request;
use Luany\Core\Routing\Route;
use Luany\Pt\ChaveEstrangeira;
use Luany\Pt\Rota;
use PHPUnit\Framework\TestCase;

class RotaTest extends TestCase
{
    protected function setUp(): void
    {
        Route::reset();
    }

    /** @return array<string, array<string, mixed>> uri => route */
    private function routes(): array
    {
        $byUri = [];
        foreach (Route::getRoutes() as $route) {
            $byUri[implode('|', (array) ($route['methods'] ?? $route['method'] ?? [])) . ' ' . $route['uri']] = $route;
        }
        return $byUri;
    }

    public function test_verbs_names_and_url_helper(): void
    {
        Rota::get('/', fn () => 'ok')->nome('inicio');
        Rota::post('/contacto', fn () => 'ok')->nome('contacto.enviar')->middleware('throttle');
        Rota::qualquer('/eco', fn () => 'ok');

        $this->assertContains(rota('inicio'), ['', '/'], 'the root route');
        $this->assertSame('/contacto', rota('contacto.enviar'));
        $this->assertCount(3, Route::getRoutes());
    }

    public function test_page_cache(): void
    {
        Rota::get('/produtos/{id}', fn () => 'ok')->nome('produtos.ver')->cache(3600);
        Rota::get('/menu', fn () => 'ok')->cache(ttl: 600, etiquetas: ['menu']);

        $routes = $this->routes();
        $this->assertSame(['ttl' => 3600, 'tags' => []], $routes['GET /produtos/{id}']['cache']);
        $this->assertSame(['ttl' => 600, 'tags' => ['menu']], $routes['GET /menu']['cache']);

        Rota::get('/precos', fn () => 'ok')->cache(ttl: 600, variar: ['cookie:moeda']);
        $this->assertSame(['ttl' => 600, 'tags' => [], 'vary' => ['cookie:moeda']], $this->routes()['GET /precos']['cache']);
    }

    public function test_nested_resource_parameter(): void
    {
        Rota::recurso('artigos/{id}/comentarios', 'App\\Controllers\\ComentarioControlador', ['apenas' => ['show'], 'parametro' => 'comentario']);
        $this->assertSame(['/artigos/{id}/comentarios/{comentario}'], array_column(Route::getRoutes(), 'uri'));
    }

    public function test_resources_with_portuguese_options(): void
    {
        Rota::recurso('produtos', 'App\\Controllers\\ProdutoControlador', ['apenas' => ['index', 'show']]);
        Rota::recursoApi('categorias', 'App\\Controllers\\CategoriaControlador', ['exceto' => ['destroy']]);

        $uris = array_column(Route::getRoutes(), 'uri');
        $this->assertContains('/produtos', $uris);
        $this->assertNotContains('/produtos/create', $uris);
        $this->assertNotContains('/categorias/create', $uris);
        $this->assertCount(2 + 5, Route::getRoutes(), 'index+show; api: index, store, show, update (PUT and PATCH)');
    }

    public function test_resource_with_portuguese_paths(): void
    {
        $pt = ['caminhos' => ['create' => 'criar', 'edit' => 'editar']];
        Rota::recurso('livros', 'App\\Controllers\\LivroControlador', $pt);
        $this->assertSame(['/livros/criar', '/livros/7/editar'], [rota('livros.create'), rota('livros.edit', ['id' => 7])]);
        $rotas = $this->routes();
        $this->assertCount(8, $rotas);
        $this->assertArrayNotHasKey('GET /livros/create', $rotas);
        foreach (['/livros/criar' => 'create', '/livros/7/editar' => 'edit', '/livros/7' => 'show', '/livros' => 'index'] as $uri => $acao) {
            $this->assertSame("livros.{$acao}", Route::router()->match(new Request('GET', $uri))['name'] ?? null, $uri);
        }

        Route::reset();
        Rota::prefixo('/admin')->grupo(fn () => Rota::recurso('artigos/{id}/notas', 'App\\C', $pt + ['parametro' => 'nota', 'exceto' => ['create', 'destroy']]));
        $this->assertArrayHasKey('GET /admin/artigos/{id}/notas/{nota}/editar', $this->routes());
        $this->assertCount(6, $this->routes(), 'index, store, show, edit, update (PUT and PATCH)');
    }

    public function test_only_and_paths(): void
    {
        Rota::recurso('livros', 'App\\C', ['apenas' => ['index', 'edit'], 'caminhos' => ['create' => 'criar', 'edit' => 'editar']]);
        $this->assertEqualsCanonicalizing(['/livros', '/livros/{id}/editar'], array_column(Route::getRoutes(), 'uri'));
        Rota::recurso('autores', 'App\\C', ['caminhos' => ['edit' => 'editar']]);
        $this->assertContains('/autores/create', array_column(Route::getRoutes(), 'uri'));
    }

    public function test_wrong_paths_are_refused(): void
    {
        foreach ([['show' => 'ver'], ['create' => 'a/b'], 'pt'] as $caminhos) {
            try {
                Rota::recurso('livros', 'App\\C', ['caminhos' => $caminhos]);
                $this->fail('refused');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('criar', $e->getMessage());
            }
        }
        $this->assertSame([], Route::getRoutes());
    }

    public function test_groups_and_prefixes(): void
    {
        Rota::prefixo('/admin')->middleware('auth')->grupo(function () {
            Rota::vista('/painel', 'admin.painel')->nome('admin.painel');
        });
        Rota::grupo(['prefixo' => '/api'], function () {
            Rota::get('/estado', fn () => 'ok')->nome('api.estado');
        });

        $this->assertSame('/admin/painel', rota('admin.painel'));
        $this->assertSame('/api/estado', rota('api.estado'));
    }

    public function test_portuguese_plural_for_constrained_tables(): void
    {
        $this->assertSame('categorias', ChaveEstrangeira::tabelaPt('categoria_id'));
        $this->assertSame('autores', ChaveEstrangeira::tabelaPt('autor_id'));
        $this->assertSame('papeis', ChaveEstrangeira::tabelaPt('papel_id'));
        $this->assertSame('itens', ChaveEstrangeira::tabelaPt('item_id'));
        $this->assertSame('cidades', ChaveEstrangeira::tabelaPt('cidade_id'));
        $this->assertSame('paises', ChaveEstrangeira::tabelaPt('pais_id'));
        $this->assertSame('cancoes', ChaveEstrangeira::tabelaPt('cancao_id'));
    }
}
