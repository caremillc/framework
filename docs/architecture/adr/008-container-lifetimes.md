
# ADR-008: Container Lifetimes and Aliases

## Status

Accepted for implementation; verification pending.

## Context

Careminate requires predictable service lifetimes
and alternative identifiers for registered services.

## Alternatives

1. Resolve every service as a transient dependency.
2. Make every service a shared singleton.
3. Support explicitly selected service lifetimes.

## Decision

Support three registration mechanisms:

- bind(): transient factory.
- singleton(): lazy shared factory.
- instance(): existing object.

Singleton results are cached after successful
resolution, including null and false values.

Failed resolutions are not cached.

Singleton caches belong to individual container
instances and are not global.

Aliases resolve to canonical service identifiers
before dependency resolution and caching.

Forward aliases are supported.

Circular aliases are rejected before registration
state is modified.

Replacing a registration clears its previous
definition and cached result.

Dependent services that have already been resolved
are not automatically reconstructed.

Registration during resolution remains prohibited.

## Consequences

Service lifetimes are explicit and predictable.

Application developers must deliberately choose
whether a service should be transient or shared.

Singleton factories must not retain inappropriate
request-specific or user-specific state.

Request-scoped services and worker lifecycle
management remain unsupported in Careminate 0.1.

## Acceptance criteria

- Existing container tests continue to pass.
- Singleton factories are evaluated lazily.
- Singleton identity is preserved.
- Null singleton results are cached.
- Failed singleton resolution can be retried.
- Replacing registrations clears cached values.
- Alias chains resolve deterministically.
- Circular aliases are rejected.
- Invalid alias registration preserves prior state.
- All applicable quality gates pass.
