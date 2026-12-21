<?php

declare(strict_types=1);

namespace Laminas\MagoExtension;

use Laminas\MagoExtension\Analyzer\RedundantDocblockAnnotationPlugin;
use Laminas\MagoExtension\Linter\Rules\AlphabeticallySortedTraitsRule;
use Laminas\MagoExtension\Linter\Rules\AnonymousClassParenthesesRule;
use Laminas\MagoExtension\Linter\Rules\ClosingBraceRule;
use Laminas\MagoExtension\Linter\Rules\DocblocksAndCommentsRule;
use Laminas\MagoExtension\Linter\Rules\DocblockTagCaseRule;
use Laminas\MagoExtension\Linter\Rules\ElseIfKeywordRule;
use Laminas\MagoExtension\Linter\Rules\EnumCasePascalCaseRule;
use Laminas\MagoExtension\Linter\Rules\ForbiddenCommentsRule;
use Laminas\MagoExtension\Linter\Rules\InlineDocCommentDeclarationRule;
use Laminas\MagoExtension\Linter\Rules\LowercasePhpFunctionRule;
use Laminas\MagoExtension\Linter\Rules\MemberVisibilityRule;
use Laminas\MagoExtension\Linter\Rules\NoEmptyStatementRule;
use Laminas\MagoExtension\Linter\Rules\NoForbiddenDocblockAnnotationsRule;
use Laminas\MagoExtension\Linter\Rules\NoFullyQualifiedDocblockClassLikeRule;
use Laminas\MagoExtension\Linter\Rules\NoLeadingBackslashInImportRule;
use Laminas\MagoExtension\Linter\Rules\NoLogicalAndOrRule;
use Laminas\MagoExtension\Linter\Rules\NoRedundantBreakContinueArgumentRule;
use Laminas\MagoExtension\Linter\Rules\NoUselessAliasRule;
use Laminas\MagoExtension\Linter\Rules\NoVarPropertyRule;
use Laminas\MagoExtension\Linter\Rules\NoWhitespaceInCastRule;
use Laminas\MagoExtension\Linter\Rules\RequireNullCoalesceOperatorRule;
use Laminas\MagoExtension\Linter\Rules\ShortListSyntaxRule;
use Laminas\MagoExtension\Linter\Rules\SingleConstantDeclarationRule;
use Laminas\MagoExtension\Linter\Rules\SinglePropertyDeclarationRule;
use Laminas\MagoExtension\Linter\Rules\SingleTraitUseRule;
use Laminas\MagoExtension\Linter\Rules\SwitchCaseRule;
use Mago\Sdk\Extension;

final class LaminasExtension
{
    private function __construct()
    {
    }

    public static function create(): Extension
    {
        return new Extension(
            identifier: 'laminas/mago-extension',
            name: 'Laminas Mago extension',
            version: '0.1.0',
            linterRules: [
                new NoLeadingBackslashInImportRule(),
                new MemberVisibilityRule(),
                new NoVarPropertyRule(),
                new SinglePropertyDeclarationRule(),
                new SingleConstantDeclarationRule(),
                new ElseIfKeywordRule(),
                new ShortListSyntaxRule(),
                new NoRedundantBreakContinueArgumentRule(),
                new NoWhitespaceInCastRule(),
                new NoUselessAliasRule(),
                new LowercasePhpFunctionRule(),
                new NoLogicalAndOrRule(),
                new NoEmptyStatementRule(),
                new AlphabeticallySortedTraitsRule(),
                new SingleTraitUseRule(),
                new RequireNullCoalesceOperatorRule(),
                new DocblocksAndCommentsRule(),
                new EnumCasePascalCaseRule(),
                new DocblockTagCaseRule(),
                new NoForbiddenDocblockAnnotationsRule(),
                new NoFullyQualifiedDocblockClassLikeRule(),
                new SwitchCaseRule(),
                new ClosingBraceRule(),
                new ForbiddenCommentsRule(),
                new AnonymousClassParenthesesRule(),
                new InlineDocCommentDeclarationRule(),
            ],
            analyzerPlugins: [
                new RedundantDocblockAnnotationPlugin(),
            ],
        );
    }
}
