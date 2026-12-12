# vivace-project/exporter

> [!IMPORTANT]
> **Read-only repository.** This is an automatic split of `packages/exporter` from
> [vivace-project/core](https://github.com/vivace-project/core). Please open issues
> and pull requests there.

Lightweight library to export data as CSV, JSON, XML, XLS, XLSX, ODS or sitemap, with Symfony integration.

`vivace-project/exporter` is part of [Vivace](https://vivace-project.org/), a lean, independent open-source ecosystem for Symfony, built from selected Sonata components and maintained for the long term. It is developed in the monorepo [vivace-project/core](https://github.com/vivace-project/core), in the directory `packages/exporter`.

## Installation

```bash
composer require vivace-project/exporter
```

## Documentation

Read the documentation at [docs.vivace-project.org](https://docs.vivace-project.org/exporter/) or in
[`doc/`](doc/index.rst).

## Contributing and security

Issues and pull requests belong in [vivace-project/core](https://github.com/vivace-project/core), see [CONTRIBUTING.md](CONTRIBUTING.md). Please report security issues privately, see [.github/SECURITY.md](.github/SECURITY.md).

## Origin

`vivace-project/exporter` is derived from the Sonata Project package [`sonata-project/exporter`](https://github.com/sonata-project/exporter). The first commit of [vivace-project/core](https://github.com/vivace-project/core) contains it at the commit below byte for byte; every later change is a regular, reviewable commit. The complete history of the original repository is archived in [vivace-project/sonata-archive](https://github.com/vivace-project/sonata-archive) under the refs `exporter/*`.

| Original package | Version | Commit | Tree |
|---|---|---|---|
| [`sonata-project/exporter`](https://github.com/sonata-project/exporter) | `3.x` | `da67903128aa600f90ea23df5530fe4f206d5243` | `29c3f257e0fb60f4cf3ff450ccc7fed7a5d3fefb` |

In a clone of vivace-project/core, `git rev-parse "$(git rev-list --max-parents=0 HEAD):packages/exporter"` prints the tree above.

## License

Released under the MIT License, see [LICENSE](LICENSE): Copyright (c) 2026 [Byteworks GmbH](https://byteworks.ch) for Vivace's own contributions and Copyright (c) 2010 Thomas Rabaix for the code that originates from the Sonata Project.
