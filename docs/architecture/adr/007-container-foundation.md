
# ADR-007: Container Foundation

## Status

Accepted for implementation; verification pending.

## Context

Careminate requires predictable dependency resolution
without coupling its components to a third-party
dependency injection implementation.

## Alternatives

1. Implement an entirely custom container contract.
2. Adopt an existing complete dependency injection container.
3. Implement a focused container using PSR-11 interfaces.

## Decision

Implement a focused container using the official
psr/container package.

The initial implementation supports:

- Explicit factory registration.
- Existing object registration.
- Transient factory resolution.
- PSR-11 retrieval and detection.
- Circular factory dependency detection.
- Resolution exceptions with preserved causes.

Identifiers are case-sensitive and must not be empty.

Duplicate registrations replace previous registrations.

Registration during dependency resolution is prohibited.

Resolution state must be cleaned up after every
successful or failed factory invocation.

## Consequences

Careminate owns the implementation and maintenance
of dependency resolution.

Application services should receive dependencies
through constructor injection rather than using
the container as a global service locator.

Singleton factories, aliases, constructor autowiring,
advanced parameter resolution, and scoped services
are not implemented in this increment.

## Acceptance criteria

- All container unit tests pass.
- PHPStan level 10 passes.
- Coding standards and syntax checks pass.
- PSR-11 exception contracts are verified.
- Failed resolutions do not corrupt container state.
