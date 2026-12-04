
# ADR-009: Constructor Autowiring

## Status

Accepted for implementation; verification pending.

## Context

Manually registering every concrete application class
creates unnecessary configuration and reduces developer
productivity.

## Alternatives

1. Require explicit registration for every dependency.
2. Automatically construct classes through get().
3. Introduce a dedicated make() autowiring method.

## Decision

Introduce make() as the explicit automatic construction API.

Preserve registration-based get() and has() behavior.

Explicit registrations and aliases take precedence
over automatic construction.

Use native PHP reflection to inspect constructors.

Automatically constructed classes are transient unless
an explicit registration defines another lifetime.

Registered values returned by make() must satisfy
the requested class or interface type.

Factory and constructor resolution share the same
circular-dependency tracking mechanism.

Resolution state is cleared after success or failure.

## Consequences

Application classes can use constructor injection
without registering every concrete dependency.

Interfaces and abstract classes require an appropriate
explicit registration.

Autowiring is restricted to supported constructor
parameter types.

Scalar, default, nullable, union, intersection,
variadic, reference and relative-name parameter
policies require separate implementation.

No reflection metadata cache or compiled container
is introduced.

## Acceptance criteria

- All existing container tests continue passing.
- Concrete classes can be constructed automatically.
- Constructor dependencies resolve recursively.
- Explicit registrations and lifetimes are respected.
- Invalid interface registrations fail clearly.
- Circular dependencies are detected.
- Failed resolution does not corrupt container state.
- All applicable quality gates pass.
