# PHP Time API RFC Intersection

Status: Reference research, 2026-12-28

Purpose: track the PHP native time API work by Tim Duesterhus and Derick Rethans only where it
affects the current SQL temporal representation. The current scope is `TIMESTAMP` and `DATETIME`.
Other temporal types, qualifiers, and time-of-day work are deferred. Platform and driver packages
will provide their own flavors where needed.

## RFC status as of 2026-12-28

| RFC | Authors | Status | PHP version |
|---|---|---|---|
| `enum SortDirection` | Tim Duesterhus | Implemented | PHP 8.6 |
| `Duration class` | Tim Duesterhus, Derick Rethans | Implemented | PHP 8.6 |
| `Time\Instant and Time\Clock` | Tim Duesterhus, Derick Rethans | Under Discussion | Proposed for PHP 8.7 |

`SortDirection` is already polyfilled in `src/Polyfill/SortDirection.php` with the conditional
`enum_exists('SortDirection')` guard. It is the pattern for a pure, self-contained symbol.

## Intersection with TIMESTAMP and DATETIME

- `TIMESTAMP` is the SQL temporal type in current scope. The closest stable PHP value on the
  supported versions is `DateTimeImmutable`, which is already available on PHP 8.4.1 and later.
  `DateTimeImmutable` carries a timezone and microsecond precision, so it is an approximate
  payload rather than an exact match.
- `DATETIME` is a vendor type offered by drivers. The core representation does not add a separate
  semantic model for it beyond the driver flavor. A driver package may back it with the same
  `DateTimeImmutable` payload or its own value type.
- `Time\Instant` is proposed for PHP 8.7 and is not implemented. If it lands, it is a candidate
  payload for `TIMESTAMP WITH TIME ZONE` where an absolute instant is wanted. It is not required
  for the current representation.
- `Time\Duration` is not in current scope. It becomes relevant only if day-time `INTERVAL`
  representation is added later.

## Polyfill decision

`SortDirection` is safe to polyfill and already is. Do not polyfill `Time\Duration` or
`Time\Instant` in this package. They have native comparison handlers and engine integration that
a userland class cannot reproduce, and `Time\Instant` is still under discussion. Temporal value
adaptation stays at the value boundary with `DateTimeImmutable` until a native class is accepted
and actually needed.

## Related Documents

- [Type foundation architecture](architecture.md)
- [SQL:2023 type representation canonical list](../plan/sql-type-representation-canonical-list.md)
- [Duration class RFC](https://wiki.php.net/rfc/duration_class)
- [Time\Instant and Time\Clock RFC](https://wiki.php.net/rfc/time_instant_class)
- [enum SortDirection RFC](https://wiki.php.net/rfc/sort_direction_enum)
