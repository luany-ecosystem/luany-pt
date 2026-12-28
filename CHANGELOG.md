# Changelog — luany/pt

All notable changes to this package are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
Versioning follows [Semantic Versioning](https://semver.org/).

---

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
