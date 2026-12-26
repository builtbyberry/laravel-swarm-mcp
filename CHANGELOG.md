# Changelog

## v0.6.0 - 2026-12-25

Requires Laravel Swarm v0.26 or later.

### Removed

- Drop support for Laravel Swarm 0.19 to 0.25. Every `laravel/ai` release those versions accept is blocked by a security advisory, so Composer no longer resolves a new install of them by default. Laravel Swarm 0.26 to 0.30 is still supported. Applications on an older version can stay on v0.5 of this package until they upgrade core.

### Changed

- By default, Composer no longer resolves to `laravel/ai` 0.11.2 and earlier, or 1.0.0 through 1.2.3, because of security advisories. The compatibility lanes now use the lowest releases it still resolves to: `laravel/ai` 0.11.3 with core 0.26, and 1.3.0 with core 0.27 to 0.29.
- The `published-0.25` and `core-0.20` to `core-0.23` lanes are removed, and the `lowest` lane now resolves core 0.26.

No runtime, schema or configuration change in this package.

## v0.5.0 - 2026-12-25

Compatibility with Laravel Swarm v0.30.0.

### Added

- Allow Laravel Swarm `^0.30`, keeping the existing `^0.19` through `^0.29` ranges. Core 0.30 requires `laravel/ai` `^1.3.0` and Laravel 13.46.0 or later.
- Test against the published core v0.30.0 on PHP 8.4 and 8.5, with the lowest and the current dependencies it accepts (`published-0.30-minimum` and `published-0.30-current`). The dependency guard rejects core v0.29, `laravel/ai` below 1.3.0 and Laravel below 13.46.0 on these lanes.

No runtime, schema or configuration change in this package.

## v0.4.0 - 2026-12-11

### Added

- Add Laravel Swarm `^0.29` compatibility (durable real-time dispatch and relay cost) while retaining `^0.19` through `^0.28`. Core 0.29 requires Laravel 13.46.0 or later in the 13.x line.
- Add PHP 8.4/8.5 minimum/current `native1-029` lanes pinning the frozen v0.29 core candidate (`4bb1dc3`) with native AI 1.x and MCP `^1.2.1`, alongside the twenty retained runtime lanes (twenty-four overall). The guards reject a v0.28 core or Laravel below 13.46.0 on the v0.29 lanes.

### Changed

- Require `laravel/mcp ^1.2.1` for fixes to OAuth redirects (PKSA-5q4v-xk3h-245g), OAuth discovery SSRF and credential exposure (PKSA-88pq-9bwm-q4nh), and redirect-based SSRF (PKSA-dy2g-9q4m-kp74).

## v0.3.0 - 2026-10-06

### Added

- Add Laravel Swarm `^0.28` compatibility (native Laravel AI feature access) while retaining `^0.19` through `^0.27`.
- Add PHP 8.4/8.5 minimum/current `native1-028` lanes pinning the frozen v0.28 core candidate (`269f749`) with native AI 1.x and MCP `^1.0`, alongside the sixteen retained runtime lanes (twenty overall). Adds a discriminating control that rejects a v0.27 core on the v0.28 lane.

### Changed

- No runtime, MCP-contract, or schema change; additive dependency-compatibility only.

## v0.2.0 - 2026-09-24

### Added

- Add Laravel Swarm `^0.27` compatibility while retaining `^0.19` through `^0.26`.
- Add PHP 8.4/8.5 minimum/current core 0.27 + AI 1.x candidate lanes alongside
  the twelve retained runtime lanes. Check official MCP 1.x source/archive
  provenance and exact AI/MCP minimum references; retain core 0.26 candidate proof.
- Exercise authenticated native discovery, two fixed resources and four resource
  templates, empty tool/prompt lists, all six persisted resource reads, degraded
  fields and unchanged rows, native error envelopes, protocol metadata/header
  validation, and guest rejection before a display read.

### Changed

- **Dependency break:** require official `laravel/mcp ^1.0` instead of `^0.8`.
  Follow native MCP 1.x protocol and error semantics without rewriting the server
  or adding control tools. Existing resource handlers, URIs and application-owned
  authorization remain unchanged. See [UPGRADING.md](UPGRADING.md).
- Candidate dependency overrides remain temporary test fixtures. These checks do
  not establish published installation; the post-publication Packagist-only
  proof is separate. See [compatibility evidence](docs/native-mcp-1-compatibility.md).

## v0.1.2 - 2026-09-21

- Add Laravel Swarm `^0.26` compatibility while retaining `^0.19` through `^0.25`.
- Retain published and historical dependency coverage and add PHP 8.4/8.5 lanes
  for the pinned core candidate with minimum and current stable Laravel AI
  `^0.11.2`. Verify installed and locked package versions and official immutable
  source/archive references, with negative controls for invalid evidence.
- Require the resolved Laravel AI version to satisfy the core package's actual
  AI contract, with matching lock/installed requirements and negative controls
  for missing, mismatched, and unsatisfied contracts (review MCP-R1).
- Exercise successful encrypted run and step reads through the read-only MCP
  resource, alongside the existing poison-row and authenticated-transport tests.
- Candidate CI uses temporary package metadata instead of waiting for a published
  core tag. This proves candidate compatibility only; fresh Packagist-only
  installation evidence remains required after publication. Runtime behavior is
  unchanged.

## v0.1.1 - 2026-09-03

Compatibility release. Supports PHP `^8.4` and Laravel Swarm `^0.19` through
`^0.25`, with CI covering PHP 8.4 and 8.5 against latest and lowest dependency
sets. The read-only MCP resource behavior is unchanged.

## v0.1.0 - 2026-07-11

Initial release. A read-only [Model Context Protocol](https://modelcontextprotocol.io)
server for Laravel Swarm, built on the official `laravel/mcp` package. It exposes
a swarm's run history, durable-run state, and audit-outbox health as MCP
**Resources**, so any MCP-compatible AI client can observe swarm runs. Resources-only
by design — the server registers zero Tools; operator control is a deliberately
deferred later minor.

### Added

- **`SwarmObservabilityServer`** — a `laravel/mcp` server exposing six read-only
  Resources over Swarm's `v0.19` public display contracts, registered over the
  default stdio transport (`php artisan mcp:start laravel-swarm`). It registers
  **zero Tools and zero Prompts** — a fail-safe, observe-only surface.
- **Run-history Resources** — `swarm://runs` (a decryption-free list projection)
  and `swarm://runs/{runId}` (a single run with its steps) over
  `ReadableRunHistoryStore`.
- **Durable-run Resource** — `swarm://durable-runs/{runId}` over
  `InspectsDurableRuns`, returning assembled durable state: waits, signals,
  progress, child runs, branches, and hierarchical outputs.
- **Audit-outbox Resources** — `swarm://audit-outbox/health`,
  `swarm://audit-outbox/queue/{state}` (`pending` | `dead-lettered`), and
  `swarm://audit-outbox/records/{id}` over `ReadableAuditOutbox` — pure SELECTs
  that never drain the outbox.
- **Display-safe reads** — every Resource resolves the bound public contract
  (never the `@internal` `SwarmPersistenceCipher`); sealed fields degrade per
  field with an `*_available: false` flag rather than leaking `sw0:` ciphertext
  or failing on a rotated `APP_KEY`.
- **Transports** — stdio (default, host trust) and an opt-in HTTP (Streamable)
  transport guarded by configurable authentication middleware (`auth:sanctum`
  by default).
- **Configuration** — `config/swarm-mcp.php` (server, transports, authentication,
  per-resource toggles), publishable with `php artisan vendor:publish --tag=swarm-mcp-config`.
- **Tooling** — a Pest suite of real-contract tests (seeded rows across all three
  seams, the poison/rotated-key degrade path, and HTTP unauthenticated
  rejection), PHPStan level 8, Pint, and GitHub Actions CI (prefer-stable +
  prefer-lowest) with branch-naming enforcement.

Requires PHP `^8.5`, `builtbyberry/laravel-swarm` `^0.19`, and `laravel/mcp` `^0.8`.
