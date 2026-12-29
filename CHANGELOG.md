# Changelog — luany/pt

All notable changes to this package are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
Versioning follows [Semantic Versioning](https://semver.org/).

---

## [1.4.0] — 2026-12-29

### Added
- Portuguese addresses for the forms of a resource: `Rota::recurso('livros', LivroControlador::class, ['caminhos' => ['create' => 'criar', 'edit' => 'editar']])` gives `/livros/criar` and `/livros/{id}/editar`. The methods of the controller and the names of the routes stay the same, and so do the addresses of a resource without the option.

## [1.3.0] — 2026-12-29

### Added
- **Queries:** `ondeEm`, `ondeNaoEm`, `ondeEntre`, `ondeNulo`, `ondeNaoNulo`, `ondeColuna`, `ondeSql`, `ondeGrupo`, `ondeNaoTem`, `naoTem`, `quando`, `juntar`, `juntarEsquerda`, `agruparPor`, `tendo`, `selecionar`, `distintos`, `ordenarPorDesc`, `saltar`, `somar`, `media`, `minimo`, `maximo`, `existe`, `emBlocosPorId`, `percorrer`, `bloquearParaAlterar`, `bloquearParaLer`, `atualizar`, `apagar`, `aumentar`, `diminuir`, `inserirOuAtualizar`, `comApagados`, `soApagados` and their variants. The full list is in `resources/aliases.pt.json`.
- `onde('id', 5)` and `ouOnde('id', 5)`: two arguments mean `=`.
- **Models:** `aumentar`, `diminuir`, `observar` and the events (`antesDeCriar`, `depoisDeCriar`…). `EliminacaoLogica` is the SoftDeletes trait with `restaurar`, `apagarDefinitivamente` and `foiApagado`.
- **Queue:** `Tarefa` (Job) with `executar`, `esperar` and `falhou`; `despachar()`.
- **Schedule:** `agenda()->chamar(...)->diariamente('03:00')`.
- **Files:** `armazenamento()->guardar(...)`.
- **Authorization:** `pode()`, `autorizar()`, `permissoes()`, `chavesApi()`; `autenticacao()`.
- **Mail:** `correio($email)->assunto(...)->enviar(...)`.
- Helpers `lembrar()`, `esquecer()`, `aviso()`, `obterAviso()` and `idioma()`.

### Changed
- The helpers above are new global functions. If your project has a function of its own with one of these names, declared without `function_exists()`, rename it before updating. The same goes for model methods with the names above and other parameters. A scope with the name of a new query method (`escopoSomar`, `escopoExiste`…) is no longer called: the new method runs instead, sometimes without an error, so rename those scopes too.
- Requires luany/core 1.7, luany/database 1.16 and luany/framework 1.22.

## [1.2.0] — 2026-12-28

### Added
- `->cache(ttl: 600, variar: ['cookie:moeda', 'header:X-Pais'])` keeps one page for each value of a cookie, a header or a request attribute (`attribute:moeda`).
- `Rota::recurso(..., ['parametro' => 'comentario'])` for nested resources.

### Changed
- Requires luany/core 1.6 and luany/framework 1.18 (earlier versions would ignore `variar`).

## [1.1.0] — 2026-12-27

### Added
- `->cache($ttl, $etiquetas)` on routes — luany/framework 1.17's automatic page cache: the page is stored on the first visit and served from the cache until the data it shows changes. `etiquetas` are tags of your own, for data the database cannot see. Requires luany/core 1.5.

## [1.0.2] — 2026-11-24

### Added
- `data($valor, $estilo)` — alias of luany/framework's `format_date()` (dates in the app's locale; styles `short`, `medium`, `long`, `full`, `time`, `datetime`). Requires luany/framework 1.14.

## [1.0.1] — 2026-11-23

### Fixed
- `restrita()` plural: `pais_id` → `paises` (was `pais`), `cancao_id` → `cancoes`. Same rule as luany/cli's Portuguese generators.

## [1.0.0] — 2026-11-22

### Added
- First release ("Luany em Português", layer L2):
  - `Modelo` (subclass of `Model`): Portuguese finders, writes and relations; properties `$tabela`, `$preenchiveis`, `$ocultos`, `$conversoes`, `$datasAutomaticas`; scopes `escopoX()`.
  - `Consulta` (subclass of `ModelQuery`): `Modelo::query()` returns it, so every chain — including relation constraints — stays a `Consulta`.
  - `Esquema` / `Tabela` / `Coluna` / `ChaveEstrangeira` / `Restricao` (subclasses of the schema builder): Portuguese columns and modifiers; `restrita()` uses the Portuguese plural.
  - `Rota` (facade over `Route`) with `RotaDefinida::nome()` and `GrupoRotas`; Portuguese resource and group options.
  - Helpers: `vista`, `redirecionar`, `resposta`, `validar`, `rota`, `configuracao`, `sessao`, `valorAnterior`, `abortar`, `traduzir`, `registo`/`registro`.
  - `resources/aliases.pt.json`: the name table, checked by tests against both APIs.
