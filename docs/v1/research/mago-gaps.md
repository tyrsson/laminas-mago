# Mago gaps against the Laminas coding standard

Living list of gaps found while translating the Laminas coding style to Mago 1.66.2.

Target baseline:

- PER Coding Style 3.1 plus the Laminas additions in the `laminas-coding-standard` 4 guide
  (open PR #93). The `laminas-coding-standard` package is being deprecated in favor of the new
  internal-tools component and `mago.toml`.
- `mago.toml` in this directory, derived from `webware-tools/mago.toml`
- Mago 1.66.2 `lint`, `lint --pedantic`, `analyze`, `guard`, `format --check` and `fix`

The legacy `laminas-coding-standard` 3.1.0 ruleset (PSR-12, PSR-1, Slevomat 8.x, Webimpress 1.x)
is still used as the migration reference in `rule-matrix.md`. Where PER-CS 3 changed a
rule, the target behavior below follows PER-CS 3 / Laminas 4.

Each confirmed gap below was reproduced with a fixture. Suggested paths are either upstream
rules/options or self-contained extensions. See `rule-matrix.md` for the full PHPCS-to-Mago
mapping, including covered rules.

## Verification method

A rule is only listed as a gap after checking every Mago tool surface:

- `mago lint` with the Laminas `mago.toml`
- `mago lint --pedantic` to include lint rules disabled by the config
- `mago analyze`
- `mago guard` with the Laminas `mago.toml` and with `webware-tools/mago.toml`
- `mago format --check` and `format --dry-run`
- `mago fix` at the safe level only

Every check must run with a minimum failure level that fails on the findings being verified. Mago
reports lower-level findings without failing when its default `Error` threshold is active, so a gap
can look covered while CI stays green. `mago.toml` sets `minimum-fail-level = "Help"` for the
linter, analyzer and guard. The enabled built-in linter rules that default to Note are configured at
`Help` so every enabled linter rule fails the run. Note is the advisory tier for SHOULD-level rules:
under the Help threshold those rules report without failing CI. The `webware-tools/mago.toml` guard
section does not set a level, so verification runs against that file must pass
`--minimum-fail-level=help` to the guard command. The CLI flag value is lowercase while the config
values are `Help` and `Note`.

Baseline verification pass for GAP-01 through GAP-22 before the repository extension rules were added
(GAP-01 and GAP-02 are now covered by extension rules):

- Configured `mago lint`: no issues across the gap fixtures
- `mago analyze`: no issues across the gap fixtures
- `mago guard`: no issues with either config at any severity, so the threshold did not change the
  verdict. The Laminas config now sets the guard threshold to `Help` for future guard rules.
- `mago format --check`: only the leading-import fixture needed formatting, and the diff only
  inserted blank lines between class, function and const use groups. Leading backslashes remained.
  Every other gap fixture was already formatted and stayed unchanged.
- `mago fix`: only formatted the leading-import fixture; no gap behavior was fixed.
- `mago lint --pedantic`: produced 12 findings across 8 fixtures, all from unrelated rules:
  `no-boolean-flag-parameter`, `no-else-clause`, `no-isset`, `psl-datetime` and
  `psl-string-functions`. None of these covers a listed gap.

GAP-23 from the old PSR-12 baseline was closed by the move to PER-CS 3 / Laminas 4. The new
PER-CS 3 gaps found in the alignment probe are listed separately below and must complete the same
full tool verification before being treated as closed or reported.

When a new candidate gap is found, add a fixture, run these surfaces, and only then add it to the
confirmed table below.

## Confirmed gaps

| ID | Priority | Gap | Laminas / PHPCS rule | Mago 1.66.2 result | Suggested path |
| --- | --- | --- | --- | --- | --- |
| GAP-01 | High | Leading backslash on imports is not reported or removed: `use \Vendor\Package\Foo;`, `use function \strlen;`, `use const \PHP_VERSION;` | `PSR12.Files.ImportStatement`, `SlevomatCodingStandard.Namespaces.UseDoesNotStartWithBackslash` | Built-in Mago 1.66.2 lint (including `--pedantic`), analyze, guard, format and fix leave `use \Foo\Bar;` unchanged. Covered by repository extension rule `laminas/no-leading-backslash-in-import`, including an autofix | Implemented in extension; upstream rule optional |
| GAP-02 | High | Missing visibility on constants, properties and methods; `var` keyword; more than one property or constant declared per statement | PER-CS 3 sections 4.3 and 4.4; `PSR12.Properties.ConstantVisibility`, `PSR2.Classes.PropertyDeclaration`, `Squiz.Scope.MethodScope` | Built-in Mago 1.66.2 lint and analyze report nothing for `const X = 1;`, `var $x;`, `public $a = 1, $b = 2;` or `function foo() {}`. Covered by repository extension rules `laminas/member-visibility`, `laminas/no-var-property`, `laminas/single-property-declaration`, and `laminas/single-constant-declaration` | Implemented in extension; upstream rules optional |
| GAP-03 | High | Exception classes extending Throwable are not required to have the `Exception` suffix | `WebimpressCodingStandard.NamingConventions.Exception` | `class-name = { psr = true }` catches class case and `Abstract` prefix, but `class MyError extends RuntimeException` is not reported | Planned for StructArmed instead of Mago runs; no extension rule planned |
| GAP-04 | Medium | `else if` is not reported or rewritten to `elseif` | `PSR2.ControlStructures.ElseIfDeclaration` (PHPCS warning) | Built-in Mago 1.66.2 lint and format leave `else if` unchanged. Covered by repository extension rule `laminas/elseif-keyword` with autofix | Implemented in extension; upstream fixer optional |
| GAP-05 | Medium | `list(...)` is not reported or rewritten to short list syntax `[...]` | `SlevomatCodingStandard.PHP.ShortList` | Built-in Mago 1.66.2 lint and format leave `list($a, $b) = [1, 2];` unchanged. Covered by repository extension rule `laminas/short-list-syntax` with autofix | Implemented in extension; upstream fixer optional |
| GAP-06 | Medium | Native PHP function calls are not required to be lowercase when the call is otherwise resolved | `Squiz.PHP.LowercasePHPFunctions` | Built-in Mago 1.66.2 lint and analyze report nothing for `STRLEN('abc')`, and format does not lowercase it. Covered by repository extension rule `laminas/lowercase-php-function` with an autofix | Implemented in extension; upstream rule optional |
| GAP-07 | Medium | Redundant `break 1;` and `continue 1;` arguments are not reported or removed | `WebimpressCodingStandard.ControlStructures.BreakAndContinue` | Built-in Mago 1.66.2 lint and format leave `break 1;` and `continue 1;` unchanged. Covered by repository extension rule `laminas/no-redundant-break-continue-argument` with autofix | Implemented in extension; upstream fixer optional |
| GAP-08 | Medium | Useless import aliases are not reported: `use DateTime as DateTime;` | `SlevomatCodingStandard.Namespaces.UselessAlias` | Built-in Mago 1.66.2 `no-redundant-use` does not report a used alias where the alias equals the imported symbol name. Covered by repository extension rule `laminas/no-useless-alias` with an autofix | Implemented in extension; upstream rule optional |
| GAP-09 | Medium | Whitespace inside cast parentheses is not normalized: `( int ) $value` | PER-CS 3 section 6.1; `Squiz.WhiteSpace.CastSpacing` | Built-in Mago 1.66.2 lint reports nothing and format preserves `( int )`. Covered by repository extension rule `laminas/no-whitespace-in-cast` with autofix | Implemented in extension; upstream fixer optional |
| GAP-10 | Medium | Trait `use` statements are not sorted alphabetically or declared together | `WebimpressCodingStandard.Classes.AlphabeticallySortedTraits` | Built-in Mago 1.66.2 lint, analyze and format leave `use ZTrait;` followed by `use ATrait;` unchanged and accept trait uses interspersed with other class members. Covered by repository extension rule `laminas/alphabetically-sorted-traits`, which groups and sorts them with a safe autofix | Implemented in extension; upstream rule optional |
| GAP-11 | Medium | Docblock annotation group ordering and spacing are not enforced | `SlevomatCodingStandard.Commenting.DocCommentSpacing`; Laminas 4 guide MUST-level annotation group order | Formatter aligns docblock stars but preserves incorrect blank lines and group order, for example a blank line inside the `@param`/`@return`/`@throws` group or `@internal` after `@throws`. Covered by repository extension rule `laminas/docblocks-and-comments`, which normalizes annotation group order and spacing with a safe autofix | Implemented in extension; upstream rule optional |
| GAP-12 | Medium | Forbidden docblock annotations are not reported | `SlevomatCodingStandard.Commenting.ForbiddenAnnotations` | Built-in Mago 1.66.2 `valid-docblock` checks syntax only, analyzer `invalid-docblock` checks invalid `@var` types, and `missing-api-or-internal` requires `@api` or `@internal`. None of the Mago tools reports forbidden tag names. Covered by repository extension rule `laminas/no-forbidden-docblock-annotations` with a safe autofix that removes forbidden annotations and empty docblocks | Implemented in extension; upstream configurable lint rule optional |
| GAP-13 | Medium | PHPDoc and PHPUnit tag case is not checked | `WebimpressCodingStandard.Commenting.TagCase` | `@Param` and `@INHERITDOC` pass lint and analyze and format preserves their case. Covered by repository extension rule `laminas/docblock-tag-case` with an autofix | Implemented in extension; upstream rule optional |
| GAP-14 | Medium | Multi-line property docblocks with single-line content are not collapsed to one line | `SlevomatCodingStandard.Commenting.RequireOneLinePropertyDocComment` | A multi-line `/** @var string */` property docblock passes lint and analyze and format leaves it multi-line. Covered by repository extension rule `laminas/docblocks-and-comments`, which collapses property docblocks with a single annotation line and no description using a safe autofix | Implemented in extension; upstream formatter or lint fixer optional |
| GAP-15 | Medium | Useless `@param`, `@return` and property `@var` annotations duplicating native types are not reported | `SlevomatCodingStandard.TypeHints.ParameterTypeHint`, `ReturnTypeHint`, `PropertyTypeHint` (remaining checks) | Built-in analyzer `redundant-docblock-type` reports redundant inline `@var` assertions on variables and expressions, not declaration docblocks. `docblock-parameter-narrowing` reports `@param` types that drop part of a native union, not identical annotations. Matching `@param int $value`, `@return int` and property `@var string` on native typed declarations remain unreported by built-in Mago. Covered by repository extension analyzer plugin `laminas/redundant-docblock-annotation`, which reports redundant declaration annotations at Warning level while preserving refinements, generics, array shapes, untyped declarations, promoted parameters and inherited docblocks | Implemented as extension analyzer plugin `laminas/redundant-docblock-annotation`; upstream analyzer rule optional |
| GAP-16 | Medium | Fully qualified class names inside docblock annotations are not reported: `@param \RuntimeException $e` | `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly` with `searchAnnotations = true` | Fully qualified references in PHP code are caught, but a fully qualified type in a docblock annotation passes lint and analyze. Covered by repository extension rule `laminas/no-fully-qualified-docblock-class-like`, which reports fully qualified class-like references in PHPDoc type expressions and has a safe autofix that reuses existing imports and aliases, adds missing class imports, shortens current-namespace references, removes the leading backslash when no namespace applies, and preserves colliding class references | Implemented in extension; upstream docblock analyzer support optional |
| GAP-17 | Medium | Empty `if` statements (and other non-loop empty statements) are not reported | `Generic.CodeAnalysis.EmptyStatement` with catch excluded | Built-in Mago 1.66.2 lint reports nothing for `if ($flag) { }`, empty `switch`, `match`, `try`, or `finally`, while `no-empty-loop` covers empty loops. Covered by repository extension rule `laminas/no-empty-statement` for non-loop control structures | Implemented in extension; upstream rule optional |
| GAP-18 | Medium | Intentional switch fall-through without a comment, missing terminating statement in a non-empty case (including the final case), or braces around a case body are not reported | PER-CS 3.1 section 5.2; `PSR2.ControlStructures.SwitchDeclaration` | Non-empty `case` body falling into the next case without a `// no break` comment passes lint and analyze, and missing case terminators or braces around case bodies are not reported. Covered by repository extension rule `laminas/switch-case`, which reports missing terminators in all non-empty cases including the final case, missing deliberate fall-through comments, and braced case bodies while recognizing terminating branches through nested `if`, `try`, and `switch` structures | Implemented in extension; upstream lint rule optional |
| GAP-19 | Medium | Closing brace followed by a comment or statement on the same line is not reported or moved | `PSR12.Classes.ClosingBrace`, `WebimpressCodingStandard.Commenting.NoInlineCommentAfterCurlyClose` | Built-in Mago lint, analyze, and format leave `} // trailing comment` in place. Trailing comments after closing braces are reported and moved above the line by repository extension rule `laminas/docblocks-and-comments`. Same-line statements after class, interface, trait, enum, function, and method closing braces are covered by repository extension rule `laminas/closing-brace` | Implemented in extension; upstream lint/formatter rule optional |
| GAP-20 | Medium | `isset($x) ? $x : $default` is not simplified to `$x ?? $default` | `SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator` | Built-in Mago 1.66.2 lint and analyze report nothing for the ternary patterns, and `prefer-null-coalescing-assignment` handles a different `??=` pattern. Covered by repository extension rule `laminas/require-null-coalesce-operator` with a safe autofix | Implemented in extension; upstream rule optional |
| GAP-21 | Medium | `and` and `or` are not reported or rewritten to `&&` and `\|\|` | `Squiz.Operators.ValidLogicalOperators` | Built-in Mago 1.66.2 lint does not report `and` in a fixture expression. Analyze only reports unrelated precedence/unused-statement effects; format adds parentheses instead of replacing the operator. Covered by repository extension rule `laminas/no-logical-and-or` | Implemented in extension; upstream rule optional |
| GAP-22 | Low | Forbidden comment phrases are not reported: `// constructor.`, `// Created by John Doe.` | `SlevomatCodingStandard.Commenting.ForbiddenComments` | Lint and analyze report nothing for the configured Webimpress/Laminas patterns. Covered by repository extension rule `laminas/forbidden-comments`, which matches the five Laminas patterns against docblock descriptions, single-line comments, hash comments, and block comments | Implemented in extension; upstream configurable lint rule optional |
| GAP-27 | Medium | Multiple traits imported in a single use statement are not reported: `use TraitZ, TraitA;` | `PSR12.Traits.UseDeclaration.MultipleImport` | Built-in Mago 1.66.2 lint (including `--pedantic`) reports nothing for `use TraitZ, TraitA;`, while format splits the statement when run. Covered by repository extension rule `laminas/single-trait-use` with a safe autofix | Implemented in extension; upstream rule optional |
| GAP-28 | Medium | Trailing comments are not reported or moved, and standalone `//` comments next to a docblock are not merged into it | `SlevomatCodingStandard.Commenting.DisallowCommentAfterCode`; Laminas comment grouping rules | Built-in Mago 1.66.2 lint, analyze and format accept trailing line comments, block comments and doc comments after code, and do not merge line comments into adjacent docblocks. Covered by repository extension rule `laminas/docblocks-and-comments` with a safe autofix | Implemented in extension; upstream rule optional |

## PER-CS 3 alignment gaps

These requirements come from PER Coding Style 3.0 / 3.1 and the Laminas 4 guide in PR #93.
They were not part of the legacy Laminas 3 PSR-12 ruleset.

| ID | Priority | Gap | Standard source | Mago 1.66.2 result | Suggested path |
| --- | --- | --- | --- | --- | --- |
| GAP-24 | Medium | Enum case declarations are not required to use PascalCase | PER-CS 3 section 9; Laminas 4 guide | `case hearts = 'H';` passes lint, analyze and format unchanged. Covered by repository extension rule `laminas/enum-case-pascal-case`, which reports only; renaming an enum case can break references so no autofix is emitted. Mago format already places cases on their own lines | Implemented in extension; upstream rule optional |
| GAP-25 | Medium | Anonymous class with no arguments keeps empty `()` instead of omitting it | PER-CS 3 section 8; Laminas 4 guide | Formatter normalizes `new class () {}` to `new class() {}`, keeps `new class() {}`, and leaves `new class {}` without adding `()`. Covered by repository extension rule `laminas/anonymous-class-parentheses` with a safe autofix that removes the empty parentheses and normalizes the surrounding spacing | Implemented in extension; upstream formatter rule optional |
| GAP-26 | Medium | Long compound union and intersection types are not split across lines at the type operator | PER-CS 3 section 2.5; Laminas 4 guide | Formatter leaves a long `ReflectionObject\|ReflectionClass\|...\|null` declaration over the 120-column soft limit on one line instead of splitting at `\|` / `&` | Upstream formatter |
| GAP-29 | Medium | Inline `@var` doc comments are not validated | `SlevomatCodingStandard.Commenting.InlineDocCommentDeclaration` | Built-in Mago 1.66.2 lint, analyze, and format accept invalid inline `@var` formats, `/* @var */` comments, missing variables, and non-assignment variables. Covered by repository extension rule `laminas/inline-doc-comment-declaration`, including safe autofixes for reversed declarations and `/* */` comment types | Implemented in extension; upstream rule optional |

## Closed by PER-CS 3 / Laminas 4 alignment

- GAP-23, uppercase heredoc and nowdoc labels, is no longer a gap. The Laminas 4 guide in PR #93
  drops the additional Laminas rule requiring uppercase heredoc labels, and PER-CS 3 section 10 only
  requires correct start-line placement and scope indentation. Mago still does not uppercase labels;
  keep GAP-23 only if targeting the legacy Laminas 3 PSR-12 standard.

## Gaps needing fixture confirmation

These are listed in the rule matrix as uncovered or partially covered, but still need a focused
reproduction before adding them to the confirmed list:

- Residual checks from `Squiz.Commenting.FunctionComment` that were not excluded by the Laminas ruleset
- `SlevomatCodingStandard.TypeHints.PropertyTypeHint` non-nullable typed property with `= null`
- `WebimpressCodingStandard.Formatting.Reference` redundant reference operator before `new`
- `WebimpressCodingStandard.Commenting.Placement` non-inline placement cases
- `PSR12.Namespaces.CompoundNamespaceDepth`
- `PSR1` alternative PHP tag syntax beyond `<?` and `<?=`
- `PSR12.Files.FileHeader` ordering of a file-level docblock relative to `declare`

PER-CS 3 additions still needing focused full-surface verification:

- `clone()` parentheses (PER-CS 3.1 section 4.7) and pipe operator spacing and line breaking
  (PER-CS 3.1 sections 6.2 and 6.4) are deferred: both are PHP 8.5-only syntax and the
  configuration targets PHP 8.3, so Laminas code will not use them yet.
- Anonymous class attributes starting on the line after `new` (PER-CS 3.1 section 8)
- Attribute blocks split into separate blocks when the list is multiline (PER-CS 3 section 12.3)
- Non-public enum methods and constants requiring `private` instead of `protected` (PER-CS 3
  section 9); Mago `no-protected-in-final` is a candidate but also checks final classes
- Unused private methods, constants and properties must be removed (new Laminas 4 additional rule in
  PR #93); Mago analyzer `find-unused-definitions` is disabled in the current config and may cover it
- Unused-space and empty-body inline formatting changes are covered by the current formatter config,
  but still need to be added to the rule matrix tables

## Behavior differences to track separately

These are not missing rules. Mago already reports or formats them, but differs from the Laminas
PHPCS configuration or adds strictness that may need an upstream discussion.

| ID | Difference | Details |
| --- | --- | --- |
| DIFF-01 | `variable-name` flags reserved superglobals | Mago reports `$_SERVER`, `$_GET` and similar names as non-camel-case. The Webimpress sniff exempts reserved superglobals. Candidate upstream issue or config exclude mechanism |
| DIFF-02 | `no-redundant-use` flags same-namespace imports | `use Foo\Local;` inside `namespace Foo;` is reported as redundant. Slevomat `UnusedUses` only checks imports from other namespaces |
| DIFF-03 | `no-global` also flags `$GLOBALS` | The PHPCS rule only checks the `global` keyword |
| DIFF-04 | `no-literal-namespace-string` does not verify class existence | Mago flags FQCN-shaped strings directly. Webimpress `StringClassReference` checks `class_exists`, `interface_exists` or `trait_exists` first |
| DIFF-05 | `no-null-property-init` only covers untyped properties | It reports untyped `public $x = null;` but not a non-nullable typed property defaulting to null, which PHP itself rejects |
| DIFF-06 | Double arrow alignment lacks Laminas padding limits | `array-table-style-alignment = false` removes list-array column churn; key-value arrow alignment comes from `align-assignment-like`, which has no `maxPadding = 50` option or the Webimpress group reset behavior and avoids padding past `print-width` |
| DIFF-07 | Use sorting semantics differ | Mago uses `alphanumeric-ascending`; Slevomat `AlphabeticallySortedUses` uses natural, case-insensitive ordering |
| DIFF-08 | Assignment alignment grouping can differ | Mago `align-assignment-like` can split groups around multiline assignments or properties where PHPCS aligns the full consecutive block |
| DIFF-09 | Dead-catch analyzer requires `check-throws` | `check-dead-catch` does not report without `check-throws`. Enabling `check-throws` also enforces documented thrown types, which is stricter than PHPCS |
| DIFF-10 | Dead-code analyzer depends on unused-expression analysis | `analyze-dead-code` requires `find-unused-expressions = true`; disabling that hides `unevaluated-code` findings |
| DIFF-11 | `no-redundant-parentheses` coverage is heuristic | Verified on basic cases, but the exact redundant-parenthesis set may differ from Webimpress `RedundantParentheses` |
| DIFF-12 | `constant-name` rejects PascalCase enum constants | PER-CS 3 section 9 allows enum constants in PascalCase or UPPER_CASE and recommends PascalCase; Mago `constant-name` reports `public const Wild` as not constant case. Candidate upstream enum-constant exception |

## Covered items that were initially suspected as gaps

These were confirmed covered by another Mago tool and removed from the gap list:

- Fully qualified class-like references, including attributes, extends, implements, type hints
  (including catch types), trait use, instantiation, static calls, static properties, class constants
  and `instanceof`: `no-fully-qualified-global-class-like`
- Duplicate class names across files: analyzer `duplicate-definition`
- Deprecated function calls: analyzer `deprecated-function` (stub-dependent)
- Non-executable code after return: analyzer `analyze-dead-code`
- Invalid class reference casing: analyzer `check-name-casing`
- Static `$this` usage: analyzer undefined-variable report
- UTF-8 BOM before `<?php`: parser semantics, `no-inline` and side-effect diagnostics
