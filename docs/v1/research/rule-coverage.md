# Extension rule coverage

This manifest maps every linter rule shipped by the `laminas/mago-extension` package to the
Laminas or PHPCS rule it replaces, its lint corpus coverage in `test/corpus/src`, and its
autofix snapshots in `test/autofix` where a safe autofix exists.

The `examples/` directory is a curated, formatter-clean showcase checked by the root Mago gates.
It is not intended to mirror every edge case. The corpus and autofix fixtures are the exhaustive
behavior references. `test/Unit/RuleCoverageTest.php` verifies this table stays synchronized with
the registered extension rules and fixture files. `test/format` holds formatter input and expected
pairs exercised against the shipped root `mago.toml` by `test/Unit/FormatTest.php`.

| Rule code | Laminas / PHPCS standard reference | Corpus fixture(s) | Autofix fixture(s) |
| --- | --- | --- | --- |
| `laminas/docblocks-and-comments` | `SlevomatCodingStandard.Commenting.DisallowCommentAfterCode`; `SlevomatCodingStandard.Commenting.DocCommentSpacing`; `SlevomatCodingStandard.Commenting.RequireOneLinePropertyDocComment`; Laminas docblock grouping | `test/corpus/src/DocblocksAndCommentsCase.php`, `test/corpus/src/DocblockAnnotationGroupsCase.php`, `test/corpus/src/OneLinePropertyDocblockCase.php` | `test/autofix/docblocks-and-comments` |
| `laminas/alphabetically-sorted-traits` | `WebimpressCodingStandard.Classes.AlphabeticallySortedTraits`; `PSR12.Traits.UseDeclaration` | `test/corpus/src/AlphabeticallySortedTraitsCase.php` | `test/autofix/alphabetically-sorted-traits` |
| `laminas/docblock-tag-case` | `WebimpressCodingStandard.Commenting.TagCase` | `test/corpus/src/DocblockTagCase.php` | `test/autofix/docblock-tag-case` |
| `laminas/no-forbidden-docblock-annotations` | `SlevomatCodingStandard.Commenting.ForbiddenAnnotations` | `test/corpus/src/ForbiddenDocblockAnnotationsCase.php` | `test/autofix/no-forbidden-docblock-annotations` |
| `laminas/no-fully-qualified-docblock-class-like` | `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly` (`searchAnnotations = true`) | `test/corpus/src/FullyQualifiedDocblockClassLikeCase.php` | `test/autofix/no-fully-qualified-docblock-class-like` |
| `laminas/elseif-keyword` | `PSR2.ControlStructures.ElseIfDeclaration` | `test/corpus/src/ElseIfCase.php` | `test/autofix/elseif-keyword` |
| `laminas/enum-case-pascal-case` | `PER-CS 3 section 9`; Laminas 4 guide | `test/corpus/src/EnumCaseCase.php` | none |
| `laminas/lowercase-php-function` | `Squiz.PHP.LowercasePHPFunctions` | `test/corpus/src/LowercasePhpFunctionCase.php`, `test/corpus/src/LowercasePhpFunctionImportsCase.php`, `test/corpus/src/LowercasePhpFunctionMultiImportCase.php` | `test/autofix/lowercase-php-function` |
| `laminas/member-visibility` | `PER-CS 3 sections 4.3 to 4.5`; `PSR12.Properties.ConstantVisibility`; `Squiz.Scope.MethodScope` | `test/corpus/src/Declarations.php`, `test/corpus/src/InterfaceDeclarations.php`, `test/corpus/src/TraitDeclarations.php` | none |
| `laminas/no-empty-statement` | `Generic.CodeAnalysis.EmptyStatement` | `test/corpus/src/NoEmptyStatementCase.php` | none |
| `laminas/no-leading-backslash-in-import` | `SlevomatCodingStandard.Namespaces.UseDoesNotStartWithBackslash`; `PSR12.Files.ImportStatement` | `test/corpus/src/LeadingBackslashImports.php`, `test/corpus/src/LowercasePhpFunctionImportsCase.php` | `test/autofix/no-leading-backslash-in-import` |
| `laminas/no-logical-and-or` | `Squiz.Operators.ValidLogicalOperators` | `test/corpus/src/LogicalOperatorCase.php` | none |
| `laminas/no-redundant-break-continue-argument` | `WebimpressCodingStandard.ControlStructures.BreakAndContinue` | `test/corpus/src/BreakContinueCase.php` | `test/autofix/no-redundant-break-continue-argument` |
| `laminas/no-useless-alias` | `SlevomatCodingStandard.Namespaces.UselessAlias` | `test/corpus/src/NoUselessAliasCase.php` | `test/autofix/no-useless-alias` |
| `laminas/no-var-property` | `PER-CS 3 sections 4.3 and 4.4`; `PSR2.Classes.PropertyDeclaration` | `test/corpus/src/Declarations.php` | `test/autofix/no-var-property` |
| `laminas/no-whitespace-in-cast` | `PER-CS 3 section 6.1`; `Squiz.WhiteSpace.CastSpacing` | `test/corpus/src/CastSpacingCase.php` | `test/autofix/no-whitespace-in-cast` |
| `laminas/require-null-coalesce-operator` | `SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator` | `test/corpus/src/RequireNullCoalesceCase.php` | `test/autofix/require-null-coalesce-operator` |
| `laminas/short-list-syntax` | `SlevomatCodingStandard.PHP.ShortList` | `test/corpus/src/ShortListCase.php` | `test/autofix/short-list-syntax` |
| `laminas/single-constant-declaration` | `PER-CS 3 sections 4.3 and 4.4`; Laminas one-constant-per-declaration | `test/corpus/src/Declarations.php` | none |
| `laminas/single-property-declaration` | `PER-CS 3 sections 4.3 and 4.4`; `PSR2.Classes.PropertyDeclaration` | `test/corpus/src/Declarations.php` | none |
| `laminas/single-trait-use` | `PSR12.Traits.UseDeclaration` (`MultipleImport`) | `test/corpus/src/SingleTraitUseCase.php` | `test/autofix/single-trait-use` |
| `laminas/switch-case` | `PER-CS 3.1 section 5.2`; `PSR2.ControlStructures.SwitchDeclaration` | `test/corpus/src/SwitchCaseCase.php` | none |
| `laminas/closing-brace` | `PSR12.Classes.ClosingBrace` | `test/corpus/src/ClosingBraceCase.php` | none |
| `laminas/forbidden-comments` | `SlevomatCodingStandard.Commenting.ForbiddenComments` | `test/corpus/src/ForbiddenCommentsCase.php` | none |
| `laminas/anonymous-class-parentheses` | PER-CS 3 section 8; Laminas 4 guide | `test/corpus/src/AnonymousClassParenthesesCase.php` | `test/autofix/anonymous-class-parentheses` |
| `laminas/inline-doc-comment-declaration` | `SlevomatCodingStandard.Commenting.InlineDocCommentDeclaration` | `test/corpus/src/InlineDocCommentDeclarationCase.php` | `test/autofix/inline-doc-comment-declaration` |

## Analyzer plugin coverage

The extension also ships the analyzer plugin `laminas`, implemented by
`Laminas\MagoExtension\Analyzer\RedundantDocblockAnnotationPlugin`. Analyzer plugin issue codes are
prefixed with the plugin identifier. The fixtures in `test/analyzer` are exercised by
`test/Unit/RedundantDocblockAnnotationTest.php`.

| Analyzer issue code | Laminas / PHPCS standard reference | Fixtures and tests |
| --- | --- | --- |
| `laminas/redundant-docblock-annotation` | `SlevomatCodingStandard.TypeHints.ParameterTypeHint`, `ReturnTypeHint`, `PropertyTypeHint` (`UselessAnnotation`) | `test/analyzer/redundant-docblock-annotation.php`, `test/analyzer/clean-docblocks.php`, `test/Unit/RedundantDocblockAnnotationTest.php` |
