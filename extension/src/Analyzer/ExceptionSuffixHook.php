<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Analyzer;

use Mago\Sdk\Analyzer\ClassLikeAnalysisHook;
use Mago\Sdk\Analyzer\ClassLikeTarget;
use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;

use function str_ends_with;
use function strtolower;

final class ExceptionSuffixHook implements ClassLikeAnalysisHook
{
    public function getTargets(): array
    {
        return [ClassLikeTarget::descendantsOf('Throwable')];
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::TargetSubtree, FileAnalysisRequirement::SourceText];
    }

    public function analyze(NodeAnalysisContext $context): void
    {
        $isClass  = false;
        $nameNode = null;

        foreach ($context->source->getChildren($context->node) as $child) {
            if ($child->kind === NodeKind::Keyword && strtolower($context->source->getText($child)) === 'class') {
                $isClass = true;
            }

            if ($child->kind === NodeKind::LocalIdentifier && $nameNode === null) {
                $nameNode = $child;
            }
        }

        if (! $isClass || ! $nameNode instanceof Node) {
            return;
        }

        $name = $context->source->getText($nameNode);
        if (str_ends_with($name, 'Exception')) {
            return;
        }

        $context->report(
            Level::Error,
            'exception-suffix',
            Issue::new('Exception class name must have Exception suffix.', $nameNode->span)->withHelp(
                'Rename the class so its name ends with Exception.',
            ),
        );
    }
}
