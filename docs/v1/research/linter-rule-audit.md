# Mago linter rule audit

Audit of Mago 1.66.2 linter rules against the active Laminas coding standard ruleset and the
Laminas 4 coding guide. Mago 1.66.2 contains 194 linter rules; the shipping configuration enables
50 of them after this audit.

## Corrections from the audit

| Mago rule | Level | Decision | Reason |
| --- | --- | --- | --- |
| `valid-docblock` | Help | Enabled | Checks malformed docblock syntax such as unclosed inline tags. It overlaps `laminas/allow-only-well-formed-comments` only on docblock text; the extension rule owns placement and merging, while `valid-docblock` owns syntax validation. The default Note level is promoted to Help so malformed docblocks gate the run. |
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

## Disabled candidates reviewed

| Mago rule | Level | Reason left disabled |
| --- | --- | --- |
| `no-is-null` | Note | Laminas forbids `is_null` through `Generic.PHP.ForbiddenFunctions`; `disallowed-functions` already reports it. Enabling this would duplicate the diagnostic. |
| `no-alias-function` | Note | Broader than the Laminas forbidden-function list. The explicit `disallowed-functions` list matches Laminas exactly. |
| `no-alternative-syntax` | Warning | The active PHPCS Laminas ruleset accepts colon-delimited alternative syntax with spacing, and Laminas templates use it. Leave disabled unless the team explicitly decides the braces requirement applies to all PHP files; enabling it is a stricter policy than the active ruleset. |
| `explicit-nullable-param` | Warning | Already configured as enabled, but it requires PHP 8.4 and is inactive while `php-version = "8.3.0"`. |
| `no-protected-in-final` | Help | Not part of the current Laminas mapping; candidate requires a scope decision because it also affects final classes. |

The remaining disabled rules are framework-specific integrations (Laravel, PHPUnit, Pest, PSL,
WordPress), metrics or security opinions, or rules already covered by the formatter, analyzer, or
repository extension. Of the 22 Note-level rules, 8 are now enabled, including `valid-docblock`.
The 14 disabled Note-level rules consist of one Laminas duplicate (`no-is-null`) and 13 rules
outside the Laminas standard.
