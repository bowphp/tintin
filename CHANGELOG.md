# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 3.2.0 - 2026-12-26

### Highlights

**New `%switch` directive**

```t
%switch($order->status)
  %case("paid")
    <span>Paid</span>
    %stop
  %default
    <span>Pending</span>
%endswitch
```
`%stop` ends a case. Without it, the next case runs, as in PHP. You can indent freely, and switches work nested and inside `%loop`.

**Upgrade notes**

- PHP 8.2 or later is now required. Projects on PHP 8.1 stay on 3.1.x.
- `switch`, `case`, `default` and `endswitch` are reserved, so they can no longer be registered as custom directives.

### What's Changed

* Add %switch directive, drop PHP 8.1 by @papac in https://github.com/bowphp/tintin/pull/95

**Full Changelog**: https://github.com/bowphp/tintin/compare/3.1.20...3.2.0

## 3.1.8 - 2026-10-03

### What's Changed

* Sec: many security issues fix by @papac in https://github.com/bowphp/tintin/pull/90

**Full Changelog**: https://github.com/bowphp/tintin/compare/3.1.7...3.1.8

## \[Unreleased\]

### Added

* Add the `%switch` / `%case` / `%default` / `%endswitch` directives, compiled to PHP's alternative `switch` syntax. End a case with `%stop` (`break`); without it the next case runs, as in PHP. The first `%case` or `%default` is merged into the switch tag, so indentation between `%switch` and the first case does not break PHP. Switches can be nested and placed inside loops. The four names are reserved and cannot be registered as custom directives.
* Add the `%empty` loop branch: a bare `%empty` (no parentheses) between `%loop` and `%endloop` renders its content when the iterable is empty, like Blade's `@forelse` / `@empty`. `%empty($x)` with parentheses remains the conditional helper. Nested loops each get their own empty flag, and a `%loop` without `%empty` still compiles to a plain `foreach`.

### Changed

* Require PHP 8.2 or later: PHP 8.1 is no longer supported or tested in CI.

### Fixed

* Fix greedy condition in `%stop(...)` and `%jump(...)`: when another `(...)` followed on the same line, the condition extended to the last `)` and produced broken PHP. The breaker directives now use the same balanced-paren matcher as the loop heads.
* Fix greedy `condition_pattern` that produced broken PHP when an `%if`, `%unless`, `%isset`, `%loop`, `%while`, or `%for` directive sat on a single line with a `{{ }}` echo in its body (the head would extend past the real `)` and swallow the echo's closing paren). Replaced `(.*)` with a recursive balanced-paren matcher in `Compiler::$condition_pattern`.

## 3.1.5 - 2025-12-21

### What's Changed

* feat: add english translate by @papac in https://github.com/bowphp/tintin/pull/83
* Fix stack building where error when it made deep compilation by @papac in https://github.com/bowphp/tintin/pull/84

**Full Changelog**: https://github.com/bowphp/tintin/compare/3.1.4...3.1.5

## 3.0.0 - 2023-05-11

Change the core language

- We use now the % symbol to identify tintin directives
- Add the new directive like `%import` or `%macro`

## Pre-3.0.0 notes

- Change the template lexique from # to %
- Remove the default configuration
- Code formatting
- Refactoring of the code base
- Add the %auth and %endauth tags
- Add the %guest and %endguest tags
- Add the %flash tags for show the flash message
- Add the %auth and %endauth tags
- Add the `getEngine` method for Bow Framework integration
