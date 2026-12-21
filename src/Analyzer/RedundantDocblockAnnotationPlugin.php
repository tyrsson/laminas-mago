<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Analyzer;

use Mago\Sdk\Analyzer\AfterFileAnalysisContext;
use Mago\Sdk\Analyzer\AfterFileAnalysisHook;
use Mago\Sdk\Analyzer\FileAnalysisRequirement;
use Mago\Sdk\Analyzer\Metadata\FunctionLikeMetadata;
use Mago\Sdk\Analyzer\Metadata\PropertyMetadata;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\SourceLocation;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

use function ltrim;
use function str_starts_with;

final class RedundantDocblockAnnotationPlugin implements Plugin, AfterFileAnalysisHook
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition(
            identifier: 'laminas',
            name: 'Laminas analyzer',
            description: 'Enforces Laminas analyzer rules for docblock annotations.',
            defaultEnabled: true,
        );
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerAfterFileAnalysisHook($this);
    }

    public function getRequirements(): array
    {
        return [FileAnalysisRequirement::SourceText];
    }

    public function afterFileAnalysis(AfterFileAnalysisContext $context): void
    {
        $source   = $context->analysis->getSourceFile();
        $reported = [];

        foreach ([NodeKind::Class_, NodeKind::Interface, NodeKind::Trait, NodeKind::Enum] as $kind) {
            foreach ($source->getNodes($kind) as $node) {
                $className = $this->resolvedName($source, $node);

                if ($className === null) {
                    continue;
                }

                $class = $context->codebase->getClassLike($className);

                if ($class === null) {
                    continue;
                }

                foreach ($class->methods as $methodName) {
                    $method = $context->codebase->getDeclaringMethod($className, $methodName);

                    if ($method === null || $method->location->file !== $context->analysis->file) {
                        continue;
                    }

                    $this->checkFunctionLike($context, $method, $reported);
                }

                foreach ($class->properties as $propertyName) {
                    $property = $context->codebase->getDeclaringProperty($className, $propertyName);

                    if ($property === null) {
                        $property = $context->codebase->getDeclaringProperty($className, ltrim($propertyName, '$'));
                    }

                    $propertyLocation = $property?->nameLocation;

                    if (
                        $property === null
                        || $propertyLocation === null
                        || $propertyLocation->file !== $context->analysis->file
                    ) {
                        continue;
                    }

                    $this->checkProperty($context, $property, $reported);
                }
            }
        }

        foreach ($source->getNodes(NodeKind::Function) as $node) {
            $functionName = $this->resolvedName($source, $node);

            if ($functionName === null) {
                continue;
            }

            $function = $context->codebase->getFunction($functionName);

            if ($function === null || $function->location->file !== $context->analysis->file) {
                continue;
            }

            $this->checkFunctionLike($context, $function, $reported);
        }
    }

    private function resolvedName(SourceFile $source, Node $node): string|null
    {
        foreach ($source->getChildren($node) as $child) {
            if ($child->kind !== NodeKind::LocalIdentifier) {
                continue;
            }

            return $source->getResolvedName($child)?->name;
        }

        return null;
    }

    /**
     * @param array<string, true> $reported
     */
    private function checkFunctionLike(
        AfterFileAnalysisContext $context,
        FunctionLikeMetadata $function,
        array &$reported,
    ): void {
        foreach ($function->parameters as $parameter) {
            $declared  = $parameter->declaredType;
            $effective = $parameter->type;

            if (
                $declared === null
                || $effective === null
                || ! $effective->fromDocblock
                || ! $context->types->equals($declared->type, $effective->type)
                || ! $this->markReported($effective->location, $reported)
            ) {
                continue;
            }

            $issue = Issue::at(
                'Redundant @param annotation for parameter ' . $parameter->name . '.',
                $effective->location,
                'This docblock type duplicates the native parameter type.',
            )
                ->withSecondaryLocation(
                    $declared->location,
                    'Native parameter type is already ' . (string) $declared->type . '.',
                )
                ->withHelp('Remove the redundant @param annotation or make it more specific.');

            $context->report(Level::Warning, 'redundant-docblock-annotation', $issue);
        }

        $declaredReturn = $function->declaredReturnType;
        $return         = $function->returnType;

        if (
            $declaredReturn === null
            || $return === null
            || ! $return->fromDocblock
            || ! $context->types->equals($declaredReturn->type, $return->type)
            || ! $this->markReported($return->location, $reported)
        ) {
            return;
        }

        $issue = Issue::at(
            'Redundant @return annotation.',
            $return->location,
            'This docblock type duplicates the native return type.',
        )
            ->withSecondaryLocation(
                $declaredReturn->location,
                'Native return type is already ' . (string) $declaredReturn->type . '.',
            )
            ->withHelp('Remove the redundant @return annotation or make it more specific.');

        $context->report(Level::Warning, 'redundant-docblock-annotation', $issue);
    }

    /**
     * @param array<string, true> $reported
     */
    private function checkProperty(
        AfterFileAnalysisContext $context,
        PropertyMetadata $property,
        array &$reported,
    ): void {
        $declared  = $property->declaredType;
        $effective = $property->type;

        if (
            $declared === null
            || $effective === null
            || ! $effective->fromDocblock
            || ! $context->types->equals($declared->type, $effective->type)
            || ! $this->markReported($effective->location, $reported)
        ) {
            return;
        }

        $name = str_starts_with($property->name, '$') ? $property->name : '$' . $property->name;

        $issue = Issue::at(
            'Redundant @var annotation for property ' . $name . '.',
            $effective->location,
            'This docblock type duplicates the native property type.',
        )
            ->withSecondaryLocation(
                $declared->location,
                'Native property type is already ' . (string) $declared->type . '.',
            )
            ->withHelp('Remove the redundant @var annotation or make it more specific.');

        $context->report(Level::Warning, 'redundant-docblock-annotation', $issue);
    }

    /**
     * @param array<string, true> $reported
     */
    private function markReported(SourceLocation $location, array &$reported): bool
    {
        $key = ($location->file ?? '') . ':' . $location->span->start . ':' . $location->span->end;

        if (isset($reported[$key])) {
            return false;
        }

        $reported[$key] = true;

        return true;
    }
}
