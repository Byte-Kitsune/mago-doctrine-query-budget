# Changelog

## 1.3.0 — 2027-01-01

- **Requires Mago 1.70 or later** (`^1.70`, previously `^1.50`). Tested with 1.70.0 and 1.74.1.
- **The analysis is more than twice as fast** (19.1 s → 7.7 s on a synthetic 3,600-file project, where Mago alone takes 1.3 s), and the engine needs 1 GB instead of 5 GB of memory there. Reports are unchanged:
  - Syntax trees use a compact shared representation.
  - Host type queries are batched per evaluated method first and per file after that, including variables passed as arguments. The types of closures are no longer requested because they are never objects.
  - Sources are released after indexing instead of being kept until the analysis ends.
- Fix the extension stopping in `mago language-server`: every edit kept a native budget session, and after 16 edits in one worker the engine refused the next one and Mago switched the analyzer plugins off. Sessions are now released with the analysis that owns them.
- Partial applications are modeled: creating `f(?, $a)` evaluates the receiver and bound arguments once and runs no query; calling or piping into it charges the target. A `...` placeholder mixed with other arguments stays incomplete when invoked.
- Shared engine 0.5.0 (assets from Architecture Graph v1.5.0), built on the Mago 1.74.1 parser. It uses its own cache directory; update all companion packages together (Architecture Graph 1.5.0, Doctrine Query Budget 1.3.0, Symfony Wiring 1.4.0).
- The native parser accepts PHP 8.6 partial application placeholders (`f(?, $a)`, `f(name: ?)`). Such a file was reported as incomplete before. The same holds for `clone(object: $a)`, non-ASCII heredoc labels and other syntax that Mago fixed up to 1.74.1.
- **No macOS binaries any more.** On a Mac, build the engine once with `bin/install-native.php --build` (needs Rust); all three extensions use the result. This also works on Linux. The error for a missing binary names the command.
- Checks, builds and releases run locally with `tools/check.sh`, `tools/build-engine.sh` and `tools/release.sh`; the GitHub Actions workflows are removed. `tools/docker.sh` runs them in a container, so only Docker has to be installed.
- GNU Linux binaries need glibc 2.28 or later, whatever machine builds them.

## 1.2.2 — 2026-12-15

- Shared engine 0.4.2 (assets from Architecture Graph v1.4.5). It installs into its own cache directory, so cached 0.4.1 binaries are replaced; update all companion packages together (Architecture Graph 1.4.5, Doctrine Query Budget 1.2.2, Symfony Wiring 1.3.2).
- Native engine: buffer responses instead of writing them through the 1 KiB line buffer, and stop deep-copying results into the response envelope (syntax trees reach PHP about three times faster). Building PHP syntax nodes from the engine is about three times faster (per-class prototypes are cloned instead of reflected per node).
- Native engine: evaluate each shared service method once per analysis instead of once per entrypoint. Context-free method and function estimates are reused across entrypoints; results that depend on the call stack (recursion, depth or work limits), on callables, generators or composite arguments are evaluated again. Reports are unchanged; on a synthetic project with 1,000 controller actions over six service layers the analysis drops from 375 s to 12 s.
- Native engine: cache Mago expression types per analysis session instead of per entrypoint (972k → 17k PHP round-trips on that project) and resolve parent classes and interfaces through a case-insensitive index instead of a linear scan.
- Native engine: never ask the host for the object type of literals, arrays, `true`/`false`/`null`, scalar casts, concatenations, `isset`/`empty` and negations; these values cannot be objects. On a 5,320-file project this removes three quarters of the host type queries.
- Native engine: answer the remaining host type queries of a file in one batch (`getMultipleExpressionTypes`) for function calls and closures, and index sources in batches whose syntax trees are parsed in parallel on up to eight cores. Parse failures keep their file order and exception class.
- Native engine: build syntax trees by moving subtrees instead of re-serializing every nested node, and copy only the parameter list of a callee when binding arguments. Engine indexing is about a third faster; emitted syntax trees are byte-identical.

## 1.2.1 — 2026-12-08

- Shared engine 0.4.1 (assets from Architecture Graph v1.4.1): the native syntax frontend now emits enums, `match`, `for`/`switch`, `echo` and language constructs, casts, all operators, interpolated strings/heredocs, anonymous classes, list destructuring and more. Engine 0.4.0 rejected such files as "PHP parse failed".
- Multi-catch no longer crashes php-parser's `NameResolver`; a source that is not valid UTF-8 is rejected for that file only instead of breaking the shared engine session.
- Query budget: evaluate every `match` arm, count `echo` expressions, invalidate list-destructured variables and treat `exit` as a terminating branch.
- Engine 0.4.1 installs into its own cache directory, so cached 0.4.0 binaries are replaced. Update all companion packages together (Architecture Graph 1.4.1, Doctrine Query Budget 1.2.1, Symfony Wiring 1.3.1).
- Add `tests/native-ast-parity.php`, which compares the native AST with php-parser, to CI.

## 1.2.0 — 2026-11-09

- Publish the 1.2.0-RC1 functionality as a stable release: callback and query-effect tracing, framework hook budgets and shared engine 0.4.0.
- Engine 0.4.0 binaries are installed from the stable Architecture Graph v1.4.0 assets after checksum verification; update all engine-0.4.0 adapters together in a shared worker.

## 1.2.0-RC1 — pending project validation

- Trace source-visible string/array/first-class callables, closures, arrows, invokable objects, simple callback factories, named/default arguments and PHP 8.5 pipes/constant-expression callables.
- Model common array callback consumers with literal cardinalities and scalar builtin proofs. Preserve PHP evaluation order, captured values and uncertainty after mutable/reference bindings.
- Follow Symfony cache and Doctrine transaction callbacks conservatively; expand typed Doctrine ancestry, factory and modern DBAL execution recognition.
- Keep unrelated query classes ordinary source calls. Opaque external calls remain incomplete, without suppressing subsequent Doctrine executions; ORM lifecycle effects remain uncertain.
- Expand comparator, regex, recursive walk, iterator/generator, Closure/reflection and deferred registration contracts with 45 additional neutral consumer cases.
- Discover framework/magic hook candidates and report per-invocation budgets, independently of file naming and activation. Reuse compact native declaration metadata; expose explicit configured targets.
- Reject promoted property hooks explicitly instead of silently discarding their bodies.
- Add 60 neutral regression entrypoints and exact PHP/Rust report parity. Select shared engine 0.4.0 in a separate cache. Candidate builds require an explicit engine override until release assets are published.

## 1.1.2 — 2026-10-13

- Add statically linked Linux musl binaries and SHA-256 checksums for x86_64 and aarch64/arm64.
- Automatically detect the loaded libc; use separate musl cache paths and a static musl fallback when libc is unknown.
- Validate ELF architecture and absence of dynamic loader/shared-library dependencies; execute fixture parity tests natively and PHP runtime checks in Alpine for both architectures.
- Preserve engine 0.3.0 and use Architecture Graph 1.3.2 as the shared asset source.

## 1.1.1 — 2026-10-13

- Add Linux aarch64/arm64 release binaries and SHA-256 checksums, with automatic shared-cache installation.
- Build and run the complete extension fixture suite on native Linux ARM runners with minimum and latest supported Mago; validate uploaded executable architecture.
- Preserve engine 0.3.0 and existing analysis behavior; use the stable Architecture Graph 1.3.1 assets for shared downloads.

## 1.1.0 — 2026-10-13

- Publish the tested RC3 functionality as a stable release with Rust engine 0.3.0 as the default computational backend.
- Download verified Linux x86_64 and macOS arm64/x86_64 engine assets from the stable Architecture Graph 1.3.0 release.
- Preserve corrected callable binding, real recursion checks, conservative higher-order query bounds and opt-in native tracing.

## 1.1.0-RC3 — pending validation

- Fix false query-budget recursion and query counts caused by executing first-class callable targets during binding. Preserve binding-expression effects, actual recursive-call detection and incomplete higher-order bounds.
- Use engine 0.3.0 and its separate cache so the corrected evaluator is selected; synchronize the shared kernel across all three extensions.

- Add twelve neutral typed forwarding controllers with same-named methods, shared timers, branching delegation and a real cycle control; assert exact PHP/Rust report parity.
- Retain native recursion paths in an operator-selected trace file because Mago captures worker stderr internally.
- The first-class callable pattern is reproduced and corrected; full parity on the external project, including its three other incomplete differences, still needs a rerun.

## 1.1.0-RC2 — pending validation

- Make Rust the default computational backend; require a compatible engine and remove automatic PHP grammar fallback.
- Install verified platform assets into one shared cache and provide offline/preinstall controls.
- Test Linux and both macOS architectures, default selection and complete reference-report parity.
- Add opt-in recursion traces and neutral delegation regressions; project-specific parity investigation remains pending.

## 1.1.0-RC1 — 2026-10-12

- Add an opt-in shared Rust computational backend selected by `MAGO_NATIVE_ENGINE`, retaining the version-matched PHP SDK adapter.
- Verify native strict mode and complete fixture-report parity in CI against the minimum and latest supported Mago versions.
- See `NATIVE_BACKEND.md` for migrated components, bounded transport, compatibility fallback and platform status.

## 1.0.1 — 2026-10-12

- Allow Mago >=1.50.0,<2.0.0 instead of restricting dependencies to the 1.50 minor series.
- Use a major-version pin in executable Mago configurations and test the supported API floor plus latest compatible 1.x in CI.

## 1.0.0 — 2026-10-12

- Give the complete 20,000-source inspection benchmark a 180-second worker deadline on shared CI runners; ordinary extension configuration is unchanged.
- Publish the existing analyzer and inspection APIs as the first stable release.
- Set extension and analysis-attestation version metadata to `1.0.0`.
- Update installation instructions to use the stable package version.
- Preserve conservative analysis, explicit incomplete evidence, and existing bounds.

## 0.1.0-beta.15

- Add `QueryBudgetExtension::inspectSnapshot` for up to 50,000 exact source selectors, constructing the complete project model once instead of once per 2,000-file batch. Keep existing batch, source-size and evaluation limits unchanged.
- Isolate file-local inspection failures in the new snapshot API and index parse failures by normalized path. Preserve class/constructor bindings, transitive context, method-local limits and legacy API behavior.
- Verify 17,000- and 20,000-file report equivalence; provide a repeatable native benchmark and CI coverage for snapshot bounds and failed-file isolation.

## 0.1.0-beta.14

- Add a bounded, static `inspectThresholds` API for PHP extension configuration. Resolve named/positional threshold arguments and simple literal assignments/constants without evaluating configuration; preserve the extension defaults and report dynamic, conditional or deferred configurations explicitly unresolved.
- Treat PHP constant names as case sensitive, keep incomplete-issue limits separate from query color boundaries, and verify configuration inspection never executes source code.

## 0.1.0-beta.13

- Add `QueryBudgetExtension::inspectFiles` for bounded project indexing. A batch constructs the full project model once and returns the existing per-file schema, preserving constructor bindings, transitive calls and each method's evaluation limits.
- Keep `inspectFile` compatible and verify batch equivalence for private methods, abstract implementations, cycles, missing source files and compiled constructor overrides.

## 0.1.0-beta.12

- Add `QueryBudgetExtension::inspectFile()` for read-only inspection of arbitrary PHP classes and exact methods from a complete Mago snapshot.
- Return zero and below-threshold estimates for private methods, constructors and services independently of controller/command diagnostic selectors.
- Preserve unknown calls, abstract implementations, recursive paths and missing targets explicitly; do not aggregate unrelated method estimates into a file total.
