# Mago linter rule audit

Audit of Mago 1.66.2 linter rules against the active Laminas coding standard ruleset and the
Laminas 4 coding guide. Mago 1.66.2 contains 194 linter rules; the shipping configuration enables
63 of them after this audit.

## Corrections from the audit

| Mago rule | Level | Decision | Reason |
| --- | --- | --- | --- |
| `valid-docblock` | Help | Enabled | Checks malformed docblock syntax such as unclosed inline tags. It overlaps `laminas/docblocks-and-comments` only on docblock text; the extension rule owns placement, merging, annotation group normalization and one-line property docblocks, while `valid-docblock` owns syntax validation. The default Note level is promoted to Help so malformed docblocks gate the run. |
| `prefer-self` | Help | Enabled | Covers the class-name-to-`self::` part of `Squiz.Classes.SelfMemberReference`. Formatter rules cover the `SELF ::` case and spacing. |
| `no-noop` | Help | Enabled | Covers `WebimpressCodingStandard.PHP.RedundantSemicolon`, including duplicate semicolons and semicolons after scopes. The formatter also removes duplicate semicolons. |

### `valid-docblock` overlap verification

`test/Unit/CommentRuleOverlapTest.php` runs the comment autofix with the shipped configuration on
`test/overlap/docblock.php`. The extension merges the trailing property comment into the first
docblock, while `valid-docblock` continues to report the unclosed inline tag in the second
docblock. The extension rule is clean after the fix, and `valid-docblock` has no autofix that
competes with the docblock edit.

`valid-docblock` defaults to Note level and is configured at Help, so it fails the run when it
reports under `minimum-fail-level = "Help"`.

The other enabled built-in rules that default to Note are also promoted to Help so they gate the
run: `array-style`, `block-statement`, `no-trailing-space`, `no-goto`, `no-empty-loop`,
`no-empty-comment`, and `invalid-open-tag`. Note is reserved for advisory SHOULD-level rules, which
report without failing under the Help threshold.

## Comment and docblock rule inventory

Mago 1.66.2 ships eight built-in linter rules whose purpose is comment or docblock handling. All
other comment-like rules belong to framework integrations or the analyzer.

| Rule | Mago default | Current config | Behavior and decision |
| --- | --- | --- | --- |
| `missing-docs` | Help, disabled | Disabled | Checks docblock presence only. Defaults require docblocks on functions, enum cases, constants, statics, methods, and properties; classes, interfaces, traits, and enums are off by default. Optional per-kind regex exclusions exist. An empty `/** */` counts as present and `//` does not. Leave disabled because Laminas says docblocks SHOULD only be used when necessary and legacy excludes `FunctionComment.Missing`. |
| `valid-docblock` | Note, enabled | Enabled at Help | Runs the PHPDoc parser over every docblock and reports syntax errors only, such as unclosed inline tags, truncated tags, or incomplete generic types. It does not report missing docblocks, duplicate tags, annotation group order or spacing, tag case, forbidden annotations, or native type mismatches. |
| `no-empty-comment` | Note, enabled | Enabled at Help | Detects empty `//`, `#`, and `/** */` comments. Promoted to Help so it fails a run. |
| `no-hash-comment` | Warning, enabled | Enabled at Warning | Detects shell-style `#` comments. Already enabled and fails a run under the Help threshold. |
| `no-hash-emoji` | Warning, enabled | Enabled at Warning | Detects the emoji hash sequence used in place of `#`. Enabled because Laminas forbids `#` comments and emoji attributes are not valid PHP. |
| `no-trailing-space` | Note, enabled | Enabled at Help | Detects trailing spaces and tabs on comment lines only. Promoted to Help so it fails a run. |
| `tagged-fixme` | Warning, enabled | Disabled | Requires FIXME comments to include a user or issue reference such as `FIXME(@user)` or `FIXME(#123)`. Laminas has no FIXME tagging policy, so leave disabled unless the team adopts one. |
| `tagged-todo` | Warning, enabled | Disabled | Requires TODO comments to include a user or issue reference. Laminas has no TODO tagging policy, so leave disabled unless the team adopts one. |

### `missing-docs` verification

Probes with `missing-docs` enabled confirmed:

- Missing docblocks were reported for a plain function, a function with only a `//` comment, a
  top-level constant, a class constant, a static property, an instance property, a method, and an
  enum case.
- No issue was reported for declarations with `/** */`, including an empty docblock, or for
  declarations whose docblock had malformed inline tags; `valid-docblock` reported the malformed
  syntax separately.
- Class, interface, trait, and enum declarations were not reported with the default flags because
  those switches are off by default.
- A `static $variable` inside a method body was not reported; the rule walks top-level and
  class-member declarations only.

### `valid-docblock` verification

Probes with both rules enabled confirmed `valid-docblock` reports PHPDoc syntax errors only. It
reported an unclosed `{@see ...}` inline tag, a bare `@param` tag, and an incomplete
`array<` generic type. It did not report unknown tags, `@author`, wrong tag case, duplicate tags,
annotation group order or spacing, missing variable names in `@param int`, or type mismatches
against native declarations.

## Security and safety rules

Mago rules in the `Security` and `Safety` categories, plus the `no-ini-set` hardening rule from
Best Practices, are enabled even when the Laminas PHPCS ruleset has no equivalent sniff. Default
levels apply except where noted.

| Rule | Level | Default enabled | Behavior |
| --- | --- | --- | --- |
| `no-debug-symbols` | Help | Yes | Flags debug calls such as `var_dump`, `print_r`, and `dd`. Promoted from Note to Help so a debug call fails the run. |
| `no-error-control-operator` | Error | Yes | Flags `@` error suppression. |
| `no-eval` | Error | Yes | Flags `eval`. |
| `no-ffi` | Error | Yes | Flags FFI usage. |
| `no-ini-set` | Warning | Yes | Flags `ini_set`. |
| `no-insecure-comparison` | Error | Yes | Flags non-constant-time comparison of password or token values. |
| `no-literal-password` | Error | Yes | Flags literal assignment of password or secret values. |
| `no-request-variable` | Error | Yes | Flags `$_REQUEST`. |
| `no-unsafe-finally` | Error | Yes | Flags control-flow statements inside `finally`. |
| `require-preg-quote-delimiter` | Warning | Yes | Requires `preg_quote()` to receive its delimiter argument. |
| `sensitive-parameter` | Error | Yes | Requires `#[SensitiveParameter]` on sensitive parameters. |
| `tainted-data-to-sink` | Error | Yes | Flags user data passed directly to output or sink functions. |

`no-global`, `no-shell-execute-string`, and `no-short-opening-tag` were already enabled.
`disallowed-functions` is enabled with the Laminas function list.

Still disabled:

- `disallowed-type-instantiation`: config-driven with no types configured; enable when a project
  has architectural instantiation bans.
- Integration-gated rules not active under the Laminas integration: `no-request-all`,
  `no-service-state-mutation`, `no-db-schema-change`, `nonce-verification`,
  `no-roles-as-capabilities`, `no-unescaped-output`, `prepared-sql`, and
  `validated-sanitized-input`.

## Disabled candidates reviewed

| Mago rule | Level | Reason left disabled |
| --- | --- | --- |
| `no-is-null` | Note | Laminas forbids `is_null` through `Generic.PHP.ForbiddenFunctions`; `disallowed-functions` already reports it. Enabling this would duplicate the diagnostic. |
| `no-alias-function` | Note | Broader than the Laminas forbidden-function list. The explicit `disallowed-functions` list matches Laminas exactly. |
| `no-alternative-syntax` | Warning | The active PHPCS Laminas ruleset accepts colon-delimited alternative syntax with spacing, and Laminas templates use it. Leave disabled unless the team explicitly decides the braces requirement applies to all PHP files; enabling it is a stricter policy than the active ruleset. |
| `explicit-nullable-param` | Warning | Already configured as enabled, but it requires PHP 8.4 and is inactive while `php-version = "8.3.0"`. |
| `no-protected-in-final` | Help | Not part of the current Laminas mapping; candidate requires a scope decision because it also affects final classes. |

The remaining disabled rules are framework-specific integrations (Laravel, PHPUnit, Pest, PSL,
WordPress), metrics or opinionated style rules outside the Laminas standard, rules already covered
by the formatter, analyzer, or repository extension, and the comment rules deliberately left off
above (`missing-docs`, `tagged-fixme`, and `tagged-todo`). Of the 22 Note-level rules, 8 are now
enabled, including `valid-docblock`. The 14 disabled Note-level rules consist of one Laminas
duplicate (`no-is-null`) and 13 rules outside the Laminas standard.
