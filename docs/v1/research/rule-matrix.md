# Laminas coding standard to Mago rule matrix

Target source of truth: PER Coding Style 3.1 plus the Laminas additions in the
`laminas-coding-standard` 4 guide (open PR #93). The legacy `laminas-coding-standard` 3.1.0
ruleset (`src/LaminasCodingStandard/ruleset.xml`, PSR-12, PSR-1, Slevomat 8.x, Webimpress 1.x)
is mapped below as the migration cross-reference. The `laminas-coding-standard` package will be
deprecated in favor of the internal-tools component and `mago.toml`.
Target: Mago 1.66.2 configuration in `mago.toml`.

The matrix was checked by running the Laminas PHPCS ruleset and Mago 1.66.2 over matching
fixtures, then aligned to PER-CS 3. Mago's `default` formatter preset is PER-CS compatible. The
final `mago.toml` loads with `mago config` (exit 0) and enables 48 linter rules.
All other Mago default-on lint rules are explicitly disabled so Mago does not enforce opinions
that are absent from the Laminas standard. See `mago-gaps.md` for the actionable gap list and
behavior differences.

Status values:

- **Exact**: equivalent behavior for the rule.
- **Approximate**: same intent, with minor formatting or diagnostic differences.
- **Partial**: covers the common case but leaves part of the PHPCS rule uncovered.
- **Gap**: no Mago equivalent found in 1.66.2.

## PER-CS 3 and PSR-1 baseline

| PER-CS 3 / PHPCS check | Mago equivalent | Status and notes |
| --- | --- | --- |
| PER-CS 3 formatting (indent, braces, control structures, operators, closures, anonymous classes, method and call spacing) | `[formatter]` with `preset = "default"` and the explicit PER-CS options | Approximate. Mago uses `): ReturnType {` for broken signatures and puts broken chains and binary operators on the next line. |
| Empty class, function, method, constructor and closure bodies use same-line `{}`; empty closures MUST use same-line `{}` | `inline-empty-closure-braces = false`, `inline-empty-function-braces = false`, `inline-empty-method-braces = false`, `inline-empty-constructor-braces = false`, `inline-empty-classlike-braces = false`, `inline-empty-anonymous-class-braces = false` | Temporary divergence from PER-CS 3, which sets these options to `true`. The config keeps empty class-like, function, method, constructor, closure and anonymous class bodies multiline to match the legacy Laminas standard until the decision on carrying Laminas 3 extras into the Laminas 4 ruleset is made. `inline-empty-control-braces` stays `false`. |
| Trailing commas in every multiline list and no trailing comma in single-line lists | `trailing-comma = true` | Exact. Covers arrays, argument lists, parameter lists, closure use lists and other multiline lists. |
| New class member access without parentheses around `new`, `exit()`/`die()` parentheses, empty attribute parentheses, `fn()` and `function ()` spacing | `parentheses-around-new-in-member-access = false`, `parentheses-in-new-expression = true`, `parentheses-in-exit-and-die = true`, `parentheses-in-attribute = true`, `space-before-arrow-function-parameter-list-parenthesis = false`, `space-before-closure-parameter-list-parenthesis = true` | Exact for tested examples. |
| Attributes on one declaration ordered alphabetically and split into separate attribute blocks | `attributes-order = "alphanumeric-ascending"`, `separate-attributes = true` | Exact for multiple attributes on a declaration. |
| Nullable type style, union/intersection type operator spacing and multiline compound type splitting | `null-type-hint = "null_pipe_last"` and formatter type printing | Partial. Nullable types print with null last (`string\|null`) and operator spacing is covered. Long compound union and intersection types are not split at `\|` or `&` when over 120 columns, tracked as GAP-26. |
| `<?php` tag must always be lower case | `invalid-open-tag`, `lowercase-keyword`, parser semantics | Approximate; lowercase tag syntax is accepted by Mago, uppercase variants need dedicated fixture confirmation. |
| `elseif` should be used instead of `else if` (PER-CS 3 section 5.1) | Extension rule `laminas/elseif-keyword` | Covered by the repository extension with an autofix. |
| Property/constant visibility, no `var`, one property or constant per statement, modifier order including `readonly` and set-visibility | Extension rules `laminas/member-visibility`, `laminas/no-var-property`, `laminas/single-property-declaration`, `laminas/single-constant-declaration`; `property-name`, `constant-name`, formatter | Covered by the repository extension for visibility, `var`, and one-per-statement declarations. Formatter handles spacing and modifier order. |
| LF line endings, final newline, line width 120, trailing whitespace | `end-of-line = "lf"`, `print-width = 120`, formatter cleanup | Exact for normal code. `print-width` wraps where Mago can; it does not report unbreakable long lines. |
| No closing tag in pure PHP files | `remove-trailing-close-tag = true`, `no-closing-tag` | Exact. |
| Opening tag on its own line, header blocks separated by one blank line | `opening-tag-on-own-line`, `empty-line-after-opening-tag`, `empty-line-after-declare`, `empty-line-after-namespace`, `empty-line-after-use`, `separate-use-types` | Approximate. Formatter normalizes layout; file-level docblock ordering is not checked as a header block. |
| No content before `<?php` | `no-inline` plus parser semantics errors | Partial. Leading blank lines are reported as errors, but the formatter does not remove them. Contents before the tag trigger semantics or `no-inline` diagnostics. |
| PSR-1 PHP tags (long tag or short echo tag) | `no-short-opening-tag`, `invalid-open-tag` | Approximate. `<?=` is accepted. ASP and script tag variants are not explicitly reported by a dedicated rule. |
| PSR-1 UTF-8 without BOM | Parser semantics, `no-inline`, `no-side-effects-with-declarations` | Partial. A BOM is reported as leading inline content and declaration-order errors; there is no dedicated BOM rule and the formatter leaves it in place. |
| PSR-1 side effects versus declarations | `no-side-effects-with-declarations = true` | Exact for the tested fixture. |
| PSR-1 namespace of at least one level and one class per file | `require-namespace = true`, `single-class-per-file = true` | Exact for class files. Global function and constant files may also be flagged by `require-namespace`. |
| PSR-1 class, constant and method names | `class-name = { psr = true }`, `constant-name`, `method-name = { camel = true }` | Exact for tested cases. |
| Import statements must not start with a backslash | Extension rule `laminas/no-leading-backslash-in-import` | Covered by the repository extension. Built-in Mago 1.66.2 formatter, lint (including `--pedantic`), analyzer, guard and fix leave `use \Foo\Bar;` unchanged. |
| Compound namespace depth | None | Gap. |
| Declare statement formatting and strict types | `strict-types`, `space-around-assignment-in-declare = false`, `empty-line-after-opening-tag`, `empty-line-after-declare`, `combine-opening-tag-and-declare = false` | Exact for the Laminas layout. |
| Class declaration, extends/implements wrapping, opening and closing brace rules | Formatter brace options | Approximate. Implements list wraps one interface per line after the keyword. |
| Closing brace must not share a line with a comment or statement | Extension rules `laminas/docblocks-and-comments`, `laminas/closing-brace` | Covered by the repository extensions. The comment rule reports and moves trailing comments after closing braces above the line; the closing brace rule reports statements after class-like, function, and method closing braces. |
| `new` always uses parentheses | `parentheses-in-new-expression = true` | Exact. |
| Trait use declarations, one trait per use, blank line before remaining members | `separate-trait-use = true`, `separate-class-like-members = true`; extension rules `laminas/alphabetically-sorted-traits`, `laminas/single-trait-use` | Approximate. Formatter splits plain combined trait use statements and matches the blank line rules. Extension rules add lint-time reporting for one trait per use and cover trait ordering and grouped declarations. |
| Property visibility, no `var`, one property or constant per declaration, no underscore prefix, space after type | Extension rules `laminas/member-visibility`, `laminas/no-var-property`, `laminas/single-property-declaration`, `laminas/single-constant-declaration`; `property-name` camel case and formatter spacing | Covered by the repository extension for visibility, `var`, and one-per-statement declarations. Naming and spacing remain with `property-name` and the formatter. |
| Constant visibility | Extension rule `laminas/member-visibility` | Covered by the repository extension. |
| Method visibility, no underscore prefix, braces and spacing | Extension rule `laminas/member-visibility`; `method-name` camel case and formatter | Covered by the repository extension for visibility. Naming and spacing remain with `method-name` and the formatter. |
| Argument spacing, default argument order, multiline declarations | Formatter and `optional-param-order` | Approximate. Verified trailing commas and broken parameter lists. |
| Return type and nullable type spacing | Formatter return type and `null-type-hint = "null_pipe_last"` options | Exact for tested cases. |
| Modifier order (`abstract`/`final`, visibility, `static`) | Formatter | Approximate. Tested `static public` normalized to `public static`. |
| Method and function call spacing | Formatter | Exact for tested cases. |
| Blank line before return statements | `empty-line-before-return = true` | Matches the Laminas codebase convention. Formatter inserts the blank line where absent. |
| Control structure braces, spacing, lowercase keywords, `elseif` | `block-statement`, `lowercase-keyword`, formatter; extension rule `laminas/elseif-keyword` | Covered for `else if` by the repository extension. Built-in Mago does not report or rewrite `else if`. |
| Multiline control conditions and boolean operator placement | `line-before-binary-operator = true`, preserve options | Approximate. Mago places boolean operators at the start of continuation lines. |
| Switch and case indentation, terminating keyword indentation | Formatter; extension rule `laminas/switch-case` | Approximate. Formatter handles indentation. The repository extension covers case termination, fall-through comments, and no-braces case bodies. |
| Operator, ternary, cast and not spacing; operator placement at line start | Formatter options including `line-before-binary-operator = true`, `space-after-cast-unary-prefix-operators = true`, `space-after-logical-not-unary-prefix-operator = true` | Approximate. Cast internal whitespace such as `( int )` is preserved by Mago 1.66.2 (GAP-09). |
| Closure and anonymous class layout | Formatter closure and class options plus PER-CS inline empty brace options; extension rule `laminas/anonymous-class-parentheses` | Partial. Empty closure bodies use inline `{}`; the formatter leaves empty anonymous class `()` in place, and the repository extension rule removes it with a safe autofix (GAP-25). |
| Enum case declarations use PascalCase and stay on their own line | Extension rule `laminas/enum-case-pascal-case`; formatter for own-line placement | Covered for PascalCase by the repository extension; Mago format already puts cases on separate lines. Mago `constant-name` reports PascalCase enum constants even though PER-CS allows and recommends them (DIFF-12). |
| `list(...)` to short list syntax | None | Gap. |

## Laminas ruleset matrix

| PHPCS rule reference | Mago equivalent | Status and notes |
| --- | --- | --- |
| `PSR12` base with two control spacing exclusions | PER-CS 3 formatter settings plus mapped lints below | Approximate. See the PER-CS 3 table above; legacy PSR-12 differences are noted there. |
| `Generic.PHP.CharacterBeforePHPOpeningTag` | Parser semantics and `no-inline` | Partial. Reported but not auto-cleaned by the formatter. |
| `Generic.PHP.DisallowShortOpenTag` (echo excluded) | `no-short-opening-tag` | Exact. `<?=` is allowed. |
| `Generic.Files.InlineHTML` | `no-inline` | Exact. |
| `Generic.PHP.DeprecatedFunctions` | Analyzer `deprecated-function` warning | Approximate. Verified on `strftime()`. Coverage depends on Mago's PHP version stubs; no linter configuration is needed. |
| `Generic.PHP.BacktickOperator` | `no-shell-execute-string` | Exact. |
| `Generic.PHP.DiscourageGoto` | `no-goto` | Exact. |
| `Squiz.PHP.GlobalKeyword` | `no-global` | Approximate. Mago also flags `$GLOBALS`. |
| `Generic.PHP.SAPIUsage` | `disallowed-functions` entry for `php_sapi_name` | Exact. |
| `Generic.PHP.ForbiddenFunctions` | `disallowed-functions` with the 21 Laminas forbidden functions | Exact. Help text gives the Laminas replacement. |
| `Squiz.WhiteSpace.SemicolonSpacing` | Formatter | Exact. |
| `WebimpressCodingStandard.PHP.RedundantSemicolon` | `no-noop`; formatter removes duplicate semicolons | Covered by `no-noop` with a safe autofix. The formatter also removes duplicate semicolons. |
| `Squiz.PHP.NonExecutableCode` | Analyzer `analyze-dead-code = true` (`unevaluated-code`) | Partial. Requires the default `find-unused-expressions = true`; detects unreachable code after return. |
| `Generic.WhiteSpace.LanguageConstructSpacing` | Formatter | Exact. |
| `WebimpressCodingStandard.Formatting.RedundantParentheses` | `no-redundant-parentheses` | Approximate. Verified that redundant grouped parentheses are caught and parenthesized `new` member access is not flagged. |
| `Squiz.PHP.LowercasePHPFunctions` | Extension rule `laminas/lowercase-php-function` | Covered by the repository extension for native function calls and `use function` imports, with an autofix. |
| `SlevomatCodingStandard.TypeHints.DeclareStrictTypes` | `strict-types` and formatter declare options | Exact for layout and presence. |
| `WebimpressCodingStandard.WhiteSpace.BlankLine` | Formatter collapses runs of blank lines to one | Approximate. Verified in fixture. |
| `WebimpressCodingStandard.WhiteSpace.BraceBlankLine` | Formatter removes blank lines after opening and before closing braces | Approximate. Verified in fixture. |
| `Squiz.Strings.ConcatenationSpacing` | Formatter `space-around-concatenation-binary-operator = true` | Exact. |
| `WebimpressCodingStandard.Strings.NoConcatenationAtTheEnd` | Formatter `line-before-binary-operator = true` moves `.` to the next line start | Exact. |
| `Generic.Strings.UnnecessaryStringConcat` (multiline allowed) | `no-redundant-string-concat` | Exact. Single-line literal concatenation is flagged; multiline concatenation is left alone. |
| `WebimpressCodingStandard.NamingConventions.ValidVariableName` | `variable-name` and `property-name` camel case | Partial. Mago also flags reserved superglobals such as `$_SERVER`, which the Webimpress sniff exempts, and does not separately check interpolated strings. |
| `Generic.Arrays.DisallowLongArraySyntax` | `array-style = { style = "short" }` | Exact. |
| `Generic.Arrays.ArrayIndent` | Formatter | Exact. |
| `WebimpressCodingStandard.Arrays.TrailingArrayComma` | Formatter `trailing-comma = true` | Approximate. Adds trailing commas in multiline arrays and removes them in single-line arrays. Also adds trailing commas in other multiline structures. |
| `WebimpressCodingStandard.Arrays.Format` | Formatter | Approximate. Bracket spacing, one element per line, closing bracket line and empty array normalization are covered. |
| `WebimpressCodingStandard.Arrays.DoubleArrow` (`maxPadding = 50`) | Formatter `align-assignment-like = true` | Approximate. Key-value arrow alignment is controlled by `align-assignment-like`, not `array-table-style-alignment`. Mago avoids padding lines beyond `print-width`, so long entries split into alignment groups, and the 50 character padding cap is not configurable. |
| `SlevomatCodingStandard.PHP.ShortList` | Extension rule `laminas/short-list-syntax` | Covered by the repository extension with an autofix. |
| `WebimpressCodingStandard.WhiteSpace.Namespace` | Formatter | Exact. |
| `WebimpressCodingStandard.WhiteSpace.NamespaceSeparator` | Formatter | Exact. |
| `SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses` | Formatter `sort-uses = "alphanumeric-ascending"` | Approximate. PHPCS uses natural case-insensitive sorting; Mago uses alphanumeric ascending. |
| `WebimpressCodingStandard.Namespaces.ConstAndFunctionKeywords` | Formatter and `lowercase-keyword` | Exact. Formatter lowercases `use FUNCTION` and `use CONST`. |
| `SlevomatCodingStandard.Namespaces.UnusedUses` (`searchAnnotations = true`) | `no-redundant-use` | Approximate. Imports used only in docblock annotations are kept. Mago also flags imports from the current namespace as redundant, which PHPCS does not report. |
| `SlevomatCodingStandard.Namespaces.UseDoesNotStartWithBackslash` | Extension rule `laminas/no-leading-backslash-in-import` | Covered by the repository extension with an autofix. Built-in Mago 1.66.2 has no rule for this. |
| `SlevomatCodingStandard.Namespaces.DisallowGroupUse` | Formatter `expand-use-groups = true` | Exact. Verified on group use. |
| `SlevomatCodingStandard.Namespaces.MultipleUsesPerLine` | Formatter split each import | Exact. Verified on `use Foo\A, Foo\B;`. |
| `SlevomatCodingStandard.Namespaces.NamespaceSpacing` | Formatter `empty-line-after-namespace`, `empty-line-after-use`, `separate-use-types` | Approximate. Blank lines between namespace, use groups and code are normalized. |
| `SlevomatCodingStandard.Namespaces.UselessAlias` | Extension rule `laminas/no-useless-alias` | Covered by the repository extension with an autofix. |
| `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly` | `ambiguous-function-call`, `ambiguous-constant-access`, `no-fully-qualified-global-class-like`, `no-fully-qualified-global-constant`, `no-fully-qualified-global-function = { namespaced = true }`, `no-redundant-use`; extension rule `laminas/no-fully-qualified-docblock-class-like` | Approximate. `no-fully-qualified-global-class-like` targets attributes, extends, implements, type hints (including catch types), trait use, instantiation, static method calls, static property access, class constant access and the right-hand side of `instanceof`. It does not target `use` import declarations. Fully qualified class-like references inside docblock annotation types are covered by the repository extension with a safe autofix that reuses imports and aliases, adds missing class imports, and respects colliding class references. |
| `Generic.Classes.DuplicateClassName` | Analyzer `duplicate-definition` error | Exact for duplicate class-like definitions across analyzed files. Verified with two files defining the same class. |
| `Squiz.Classes.ClassFileName` | `file-name` and `single-class-per-file` | Exact for class filename matching. |
| `Generic.NamingConventions.ConstructorName` | `no-legacy-constructor` | Exact. |
| `WebimpressCodingStandard.NamingConventions.AbstractClass` | `class-name = { psr = true }` | Exact. Verified abstract class prefix enforcement. |
| `WebimpressCodingStandard.NamingConventions.Exception` | None | Gap. `class-name` does not check Throwable subclasses for the `Exception` suffix. |
| `WebimpressCodingStandard.NamingConventions.Interface` | `interface-name = { psr = true }` | Exact. Verified `*Interface` suffix and case. |
| `WebimpressCodingStandard.NamingConventions.Trait` | `trait-name = { psr = true }` | Exact. Verified `*Trait` suffix and case. |
| `WebimpressCodingStandard.PHP.CorrectClassNameCase` | Analyzer `check-name-casing = true` | Exact. Emits `incorrect-class-like-casing`. |
| `Squiz.Classes.SelfMemberReference` | `prefer-self`; formatter lowercases and joins `SELF ::` to `self::` | Covered. `prefer-self` reports class-name static self references; the formatter handles case and spacing. |
| `SlevomatCodingStandard.Classes.ModernClassNameReference` | `no-literal-namespace-string` covers string class names only | Partial. `__CLASS__`, `get_class()` and related calls are not covered. |
| `WebimpressCodingStandard.Formatting.StringClassReference` | `no-literal-namespace-string` | Approximate. Mago flags FQCN-shaped strings without checking that the class exists; PHPCS checks existence via reflection. |
| `WebimpressCodingStandard.Formatting.DoubleColon` | Formatter | Exact. |
| `WebimpressCodingStandard.Classes.AlphabeticallySortedTraits` | Extension rule `laminas/alphabetically-sorted-traits` | Covered by the repository extension for classes, traits, and anonymous classes, with a safe autofix. Also requires all trait use statements to be declared together. |
| `PSR12.Traits.UseDeclaration` (`MultipleImport`) | Extension rule `laminas/single-trait-use`; formatter `separate-trait-use` | Covered by the repository extension for trait use statements without an adaptation block, with a safe autofix. The formatter also splits plain combined statements when run. |
| `WebimpressCodingStandard.Classes.NoNullValues` | `no-null-property-init` | Partial. Flags redundant `= null` on untyped properties; does not cover the invalid non-nullable typed default case. |
| `WebimpressCodingStandard.Methods.LineAfter` | Formatter `empty-line-after-method = true` | Exact. |
| `Squiz.Scope.StaticThisUsage` | Analyzer reports undefined variable `$this` in static methods | Approximate. Diagnostic differs, but the misuse is reported. |
| `SlevomatCodingStandard.Variables.UselessVariable` | `inline-variable-return` | Approximate. Covers the common assign-then-return pattern. |
| `WebimpressCodingStandard.WhiteSpace.CommaSpacing` | Formatter | Exact. |
| `WebimpressCodingStandard.Formatting.NoSpaceAfterSplat` | Formatter | Exact. |
| `WebimpressCodingStandard.Formatting.Reference` | Formatter `space-after-reference-unary-prefix-operator = false` | Approximate. Spacing is covered; removing a redundant reference before `new` is not checked. |
| `SlevomatCodingStandard.TypeHints.NullableTypeForNullDefaultValue` | `explicit-nullable-param` | Exact. Verified `int $x = null` is reported. |
| `Generic.CodeAnalysis.UnnecessaryFinalModifier` | `no-redundant-final` | Exact. |
| `WebimpressCodingStandard.ControlStructures.BreakAndContinue` | Extension rule `laminas/no-redundant-break-continue-argument`; formatter normalizes `break 2;` spacing | Covered by the repository extension for redundant `break 1;` and `continue 1;` with an autofix. |
| `Generic.CodeAnalysis.EmptyStatement` (catch excluded) | `no-empty-loop` for loops; Extension rule `laminas/no-empty-statement` for `if`, `elseif`, `else`, `switch`, `match`, `try`, and `finally` | Covered by `no-empty-loop` for loops and the repository extension for non-loop control structures. Empty catch is correctly allowed because `no-empty-catch-clause` is disabled. |
| `WebimpressCodingStandard.ControlStructures.ContinueInSwitch` | `switch-continue-to-break` | Exact. |
| `SlevomatCodingStandard.Exceptions.DeadCatch` | Analyzer `check-dead-catch = true` with `check-throws = true` | Approximate. `check-throws` is required for the detection to run and also enforces documented throws (extra to PHPCS). Mago also flags subclass ordering such as `catch (Exception)` before `catch (RuntimeException)`. |
| `Generic.Formatting.MultipleStatementAlignment` | Formatter `align-assignment-like = true` | Approximate. Alignment groups can differ, for example around multiline assignments. |
| `Squiz.WhiteSpace.OperatorSpacing`, `LogicalOperatorSpacing`, `ObjectOperatorSpacing` | Formatter | Exact. |
| `SlevomatCodingStandard.Operators.DisallowEqualOperators` | `identity-comparison` | Exact. |
| `SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator` | Extension rule `laminas/require-null-coalesce-operator` | Covered by the repository extension for `isset` ternaries, null comparison ternaries, yoda comparisons, and cast-wrapped `isset`, with a safe autofix. |
| `SlevomatCodingStandard.Operators.RequireCombinedAssignmentOperator` | `use-compound-assignment` | Exact. |
| `Squiz.Operators.ValidLogicalOperators` | Extension rule `laminas/no-logical-and-or` | Covered by the repository extension. Reports `and` and `or`; no autofix is provided because `&&` and `\|\|` have different precedence. |
| `Generic.Formatting.SpaceAfterCast` | Formatter `space-after-cast-unary-prefix-operators = true` | Exact for `(int)$x`. |
| `Generic.Formatting.SpaceAfterNot` | Formatter `space-after-logical-not-unary-prefix-operator = true` | Exact. |
| `Squiz.WhiteSpace.CastSpacing` (PSR baseline) | Extension rule `laminas/no-whitespace-in-cast` | Covered by the repository extension with an autofix. Built-in Mago 1.66.2 preserves `( int )`. |
| `SlevomatCodingStandard.Functions.UnusedInheritedVariablePassedToClosure` | `no-unused-closure-capture` | Exact. |
| `PEAR.Commenting.InlineComment` | `no-hash-comment`, `no-hash-emoji`; formatter converts `#` to `//` | Approximate. Hash and emoji-hash comments are reported, and hash comments are normalized. |
| `SlevomatCodingStandard.Commenting.EmptyComment` | `no-empty-comment` | Exact. |
| `SlevomatCodingStandard.Commenting.DisallowCommentAfterCode` | Extension rule `laminas/docblocks-and-comments` | Covered by the repository extension with a safe autofix. Trailing comments are moved above the code, or merged into an adjacent docblock. Standalone `//` comments adjacent to a docblock are also merged into the docblock. It coexists with `valid-docblock`, which validates the resulting docblock syntax. |
| `Squiz.Commenting.FunctionComment` (most messages excluded) | `valid-docblock` | Partial. `valid-docblock` is enabled and checks malformed inline docblock syntax such as unclosed `{@see}` tags. It does not cover the Laminas FunctionComment tag and type rules, and it reports at Note level. It overlaps `laminas/docblocks-and-comments` only on docblock text; that rule owns placement, comment merging, annotation group normalization and one-line property docblocks. |
| `SlevomatCodingStandard.Classes.PropertyDeclaration` | Extension rules `laminas/member-visibility`, `laminas/no-var-property`, `laminas/single-property-declaration`; formatter property spacing and modifier normalization | Covered by the repository extension for declaration rules and the formatter for spacing. |
| `SlevomatCodingStandard.TypeHints.PropertyTypeHint` (native type and traversable messages excluded) | Analyzer `missing-property-type` with `check-missing-type-hints = true`, `docblock-type-mismatch`; extension analyzer plugin `laminas/redundant-docblock-annotation`; formatter spacing | Covered by the analyzer and the repository extension for missing type hints, docblock type mismatches, and useless property `@var` annotations that duplicate the native property type (GAP-15). Refinements such as `non-empty-string`, generics and array shapes are preserved. |
| `SlevomatCodingStandard.TypeHints.ParameterTypeHintSpacing` | Formatter | Exact. |
| `SlevomatCodingStandard.TypeHints.ParameterTypeHint` (native type and traversable messages excluded) | Analyzer `docblock-type-mismatch`, `docblock-parameter-narrowing`; extension analyzer plugin `laminas/redundant-docblock-annotation`; formatter spacing | Covered by the analyzer and the repository extension for type mismatches, narrowing, and useless `@param` annotations that duplicate the native parameter type (GAP-15). Refinements such as `non-empty-string`, generics and array shapes are preserved. |
| `SlevomatCodingStandard.TypeHints.ReturnTypeHintSpacing` | Formatter | Exact. |
| `SlevomatCodingStandard.TypeHints.ReturnTypeHint` (native type and traversable messages excluded) | Analyzer `docblock-type-mismatch`; extension analyzer plugin `laminas/redundant-docblock-annotation`; formatter spacing | Covered by the analyzer and the repository extension for type mismatches and useless `@return` annotations that duplicate the native return type (GAP-15). Refinements such as `non-empty-string`, generics and array shapes are preserved. |
| `Squiz.Commenting.DocCommentAlignment` (SpaceAfterStar excluded) | Formatter aligns docblock asterisks and indentation | Approximate. Verified misaligned docblocks are normalized. |
| `SlevomatCodingStandard.Commenting.DocCommentSpacing` | Extension rule `laminas/docblocks-and-comments` | Covered by the repository extension with a safe autofix. Enforces the Laminas annotation groups, blank lines between groups, description spacing and docblock edge spacing. Follows the v4 guide group order. The legacy ruleset's literal `@param\`, `@return\` and `@throws\` entries are namespace-prefix patterns that never match the plain tags, so PHPCS leaves those tags outside the group order; the extension uses the intended plain tags instead. |
| `SlevomatCodingStandard.Commenting.ForbiddenAnnotations` | Extension rule `laminas/no-forbidden-docblock-annotations` | Covered by the repository extension with a safe autofix. Reports the Laminas forbidden PHPDoc and PHPUnit annotations, removes them, and removes docblocks left empty by the removal. |
| `SlevomatCodingStandard.Commenting.ForbiddenComments` | Extension rule `laminas/forbidden-comments` | Covered by the repository extension. Matches the five Laminas forbidden comment patterns against docblock descriptions, single-line comments, hash comments, and block comments. |
| `SlevomatCodingStandard.Commenting.InlineDocCommentDeclaration` | Extension rule `laminas/inline-doc-comment-declaration` | Covered by the repository extension. Validates inline `@var` format and autofixes reversed `$variable type` declarations, reports `/* */` inline comment types with a fix to `/** */`, and checks that the named variable is adjacent and assigned, including `foreach`, `while`, `list`, array destructuring, closures, arrow functions, and `static` declarations. |
| `SlevomatCodingStandard.Commenting.RequireOneLinePropertyDocComment` | Extension rule `laminas/docblocks-and-comments` | Covered by the repository extension with a safe autofix. Collapses multi-line property docblocks whose only content is one annotation line, skips descriptions and compound docblocks, and leaves constants, methods, and local variables alone. |
| `WebimpressCodingStandard.Commenting.TagCase` | Extension rule `laminas/docblock-tag-case` | Covered by the repository extension with a safe autofix for PHPDoc and PHPUnit tag case. |
| `WebimpressCodingStandard.Commenting.Placement` | Formatter adds spacing before inline comments and normalizes simple comment placement | Partial. Verified space before a trailing comment is added; full placement cases are not enforced. |
| `WebimpressCodingStandard.Commenting.NoInlineCommentAfterCurlyClose` | Extension rule `laminas/docblocks-and-comments` | Covered by the repository extension with a safe autofix that moves trailing comments after closing braces above the line. |
| `WebimpressCodingStandard.Formatting.Heredoc` | Formatter removes whitespace after `<<<` and indents the body | Not a gap under PER-CS 3 / Laminas 4. PR #93 drops the uppercase heredoc label rule; PER-CS 3 section 10 only requires correct start-line placement and indentation. |

## Known Mago behavior differences

These are the main places where Mago is stricter or weaker than the Laminas PHPCS ruleset:

- `variable-name` flags reserved superglobals such as `$_SERVER`; the Webimpress sniff exempts them.
- `no-redundant-use` flags imports from the current namespace; Slevomat `UnusedUses` does not.
- `class-name` with `psr = true` enforces the `Abstract` prefix and class case, but does not enforce the
  `Exception` suffix on Throwable subclasses.
- `no-global` also flags `$GLOBALS`, while the PHPCS rule checks the `global` keyword.
- `no-fully-qualified-global-class-like` covers fully qualified class-like references in attributes,
  extends, implements, type hints (including catch types), trait use, instantiation, static calls,
  static properties, class constants and `instanceof`, but not `use` import declarations or
  fully qualified class-like references inside docblock annotation types. The repository extension
  rule `laminas/no-fully-qualified-docblock-class-like` covers those docblock annotations.
- Mago formatter does not add missing visibility, remove `var`, split multi-property declarations, fix
  `else if`, convert `list()`, remove `break 1`, lowercase native function calls, remove useless
  aliases, remove empty anonymous class `()`, or split long compound
  union and intersection types across lines. Repository extension rules cover stripping a leading
  backslash from `use` statements, member visibility, the `var` keyword, multi-property or
  multi-constant declarations, the `elseif` keyword, short list syntax, redundant `break 1` or
  `continue 1` arguments, cast internal whitespace, useless import aliases, lowercase native
  function calls, alternative logical operators, empty non-loop control structures,
  grouped and alphabetically sorted trait use statements, splitting multiple traits imported in one use
  statement, replacing `isset` or null comparison ternaries with the null coalesce operator,
  normalizing trailing and docblock-adjacent comments, docblock annotation groups, and forbidden
  docblock annotations, collapsing one-line property docblocks, requiring PascalCase enum case
  names,   enforcing canonical PHPDoc and PHPUnit tag case, rejecting forbidden comment phrases,
  removing empty anonymous class parentheses, checking inline doc comment declarations, checking
  switch case termination, fall-through comments, and braced case bodies, and rejecting statements
  after class-like, function, and method closing braces.
- `constant-name` reports PascalCase enum constants even though PER-CS 3 allows and recommends
  PascalCase constants in enums.
- Mago does not implement the remaining Laminas docblock annotation rule: useless type tags. The
  repository extension rules `laminas/forbidden-comments` and
  `laminas/inline-doc-comment-declaration` cover forbidden comment phrases and inline doc comment
  declarations.
- `check-throws` was enabled because `check-dead-catch` does not report dead catches without it. It
  also reports undocumented thrown types, which is stricter than the PHPCS configuration. The
  `find-unused-definitions` and `memoize-properties` analyzer defaults were disabled to avoid unrelated
  analyzer opinions; the Laminas 4 guide adds an unused-private-members rule that needs to be verified
  against `find-unused-definitions` before re-enabling.
- The Webware guard rule set was not copied. It encodes Webware ecosystem architecture rules, not the
  Laminas coding standard. Laminas naming rules that guard could not express conditionally are handled
  by the linter naming and analyzer options above.

## Differences from the webware-tools starting config

- Removed Webware-only lint defaults such as `literal-named-argument`, complexity metrics (`halstead`,
  `kan-defect`, `cyclomatic-complexity`), `no-else-clause`, `no-empty`, `no-isset`, modern PHP
  suggestions (`prefer-arrow-function`, `prefer-first-class-callable`, `prefer-static-closure`),
  `yoda-conditions`, `no-parameter-shadowing` and `no-array-accumulation-in-loop`.
  `no-side-effects-with-declarations` is kept because PSR-1 requires it. The PHPUnit integration
  was not enabled.
- Disabled every remaining Mago default that has no Laminas PHPCS counterpart.
- Removed formatter options that were Webware choices rather than Laminas rules:
  `sort-class-methods`, `always-break-named-arguments-list`, `align-named-arguments` and the
  `method-chain-breaking-style = "same_line"` override (Laminas code uses next-line chains).
- Kept `inline-empty-closure-braces`, `inline-empty-function-braces`, `inline-empty-method-braces`,
  `inline-empty-constructor-braces`, `inline-empty-classlike-braces` and
  `inline-empty-anonymous-class-braces` set to `false` for the legacy Laminas multiline empty
  bodies, with `inline-empty-control-braces` also `false`. PER-CS 3 sets the six body options to
  `true`; this is a temporary divergence until Laminas decides which Laminas 3 extras carry into the
  Laminas 4 ruleset.
- Set `end-of-line = "lf"` and kept `space-after-logical-not-unary-prefix-operator = true`,
  `align-assignment-like = true` and `trailing-comma = true` to match the Laminas additions and
  PER-CS 3 rules. Set `array-table-style-alignment = false` because table column padding in list
  arrays is not required by the Laminas standard and only adds diff churn.
- Replaced the Webware guard and analyzer doctrine with the targeted analyzer checks listed in the
  matrix above.
