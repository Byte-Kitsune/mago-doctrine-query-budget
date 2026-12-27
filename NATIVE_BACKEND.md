# Native Rust backend

Rust is the default computational backend for all three extensions. PHP retains the version-matched Mago SDK adapter, policy/configuration loaders, binding proofs and reporting; Symfony container export still executes in PHP.

The engine is resolved from MAGO_NATIVE_ENGINE, a local native/bin or native/target/release build, then the shared user cache. When missing, the platform-specific release asset is installed once after SHA-256 verification. Release binaries exist for Linux x86_64 and arm64; `aarch64` and `arm64` hosts both use the `arm64` asset. There are no macOS binaries, because linking them needs a Mac: [build the engine once](#installation-and-offline-use) there. The GNU Linux binaries need glibc 2.28 or later. The `linux-x86_64-musl` and `linux-arm64-musl` assets are statically linked, with no dynamic loader or shared-library dependency. The x86_64 binaries pass the full test suite before each release, and the musl one also runs in Alpine when Docker is available; the arm64 binaries are cross-compiled and only their file format is verified. All extensions reuse the same engine version. Rust compilation is not needed for release binaries.

## Linux libc selection

The installer reads the running PHP process's loaded libraries from `/proc/self/maps` to distinguish glibc from musl without running shell commands. Alpine/musl selects the static `-musl` asset. If libc cannot be identified (for example, restricted procfs or static PHP), the portable static musl asset is selected. GNU and musl engines use separate cache directories; a previously cached GNU executable is not reused on musl. The engine protocol version is 0.5.0-rc.1.

## Installation and offline use

The first analysis installs the engine. To preinstall explicitly:

```sh
php vendor/byte-kitsune/mago-architecture-graph/bin/install-native.php
```

Equivalent installers are provided by the other packages. Set XDG_CACHE_HOME to choose the shared cache. Set MAGO_NATIVE_DOWNLOAD=0 to disable downloads after preinstallation. An unavailable or incompatible engine produces an error; it never selects the PHP backend automatically.

To compile the engine on your own machine (Linux or macOS) instead of downloading it:

```sh
php vendor/byte-kitsune/mago-doctrine-query-budget/bin/install-native.php --build
```

This needs [Rust](https://rustup.rs) and Git access to github.com for the Mago parser, takes a few minutes and installs into the same shared cache, so all three extensions use it. Repeat it after an update that changes the engine version.

For development, build in the checkout and select the result explicitly:

```sh
cargo +1.100.0 build --release --locked --manifest-path native/Cargo.toml
export MAGO_NATIVE_ENGINE=/absolute/path/to/native/target/release/mago-extension-engine
mago analyze
```

`tools/build-engine.sh OUTPUT_DIR [PLATFORM...]` builds the release binaries on Linux.

Source builds use Rust 1.100.0 because the pinned Mago parser dependency declares that requirement. The host SDK continues to support Mago >=1.70,<2.0. Older binaries must be replaced with engine 0.5.0-rc.1.

## Parsing and diagnostics

The default parser performs no PHP grammar fallback. Unsupported syntax is reported as incomplete/error evidence rather than being treated as a successful empty analysis.

For diagnosis only, MAGO_EXTENSION_BACKEND=php selects the retained reference implementation. tests/native-parity.py compares complete reports under both backends. This reference path is not an automatic production fallback.

MAGO_NATIVE_TRACE=1 writes native recursion call paths to stderr without changing the normal report. Mago captures worker stderr internally; it is not normally shown after a successful worker request. To retain these paths, also set MAGO_NATIVE_TRACE_FILE to an absolute writable regular-file path:

```sh
MAGO_NATIVE_TRACE=1 MAGO_NATIVE_TRACE_FILE=/tmp/mago-native-recursion.jsonl mago analyze
```

The file is append-only and contains `native-recursion-trace: ` followed by a JSON array of fully qualified `class::method` identifiers. It captures Rust stderr (including native errors) and does not alter the binary SDK protocol. The final repeated identifier closes the detected cycle; repeated method names in different classes do not form a cycle. Paths can contain project class names; leave tracing disabled unless diagnosing a finding.

Bounded transport, source caches and project sessions remain command-local. Analyzed source is immutable data and never selects or executes the engine binary.

## Production parity status

Neutral regressions cover typed delegation, first-class callable creation, deferred arrow-function bodies, binding-expression effects and real direct cycles. The reported first-class callable pattern is reproduced and corrected. Full production parity and the three other incomplete differences still require a rerun; fixture parity alone does not establish production parity.

## First-class callables

`$this->mapNode(...)`, `Type::mapNode(...)` and `mapNode(...)` create callables; the analyzer does not execute their target bodies at creation. Receiver and dynamic-name expressions are still evaluated, including their query side effects. Direct recursive calls remain detectable.

Higher-order callback execution is modeled for supported consumers and source-visible callable values. Literal cardinalities can produce finite bounds; dynamic multiplicity and unsupported binding/effect paths remain incomplete. The [README](README.md#callback-and-query-effects-12) documents the supported forms and conservative limits. The neutral callback corpus includes evaluation-order and mutable-binding regressions and compares complete PHP/Rust reports.

## Engine 0.4.x

Engine 0.5.0-rc.1 uses an independent cache and is downloaded from the Architecture Graph v1.5.0-RC1 release assets after checksum verification; `MAGO_NATIVE_ENGINE` remains an explicit override. When combining extensions in one worker, use the engine-0.5.0-rc.1 releases of all companion packages (Architecture Graph 1.5.0-RC1, Doctrine Query Budget 1.3.0-RC1, Symfony Wiring 1.4.0-RC1): the PHP adapter namespace is shared, so mixed adapter generations are unsupported.

Framework hook discovery uses compact declarations from the existing Rust project session. Ordinary method bodies are omitted from exported hook metadata; subscriber registration expressions are retained. See CALLBACK_COVERAGE.md for the contract matrix, per-invocation hook scope and explicit property-hook/parser limits.
