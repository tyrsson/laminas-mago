<?php

declare(strict_types=1);

namespace Laminas\Example;

use DateTimeImmutable;
use JsonSerializable;
use Override;
use RuntimeException;
use SensitiveParameter;
use Stringable;

use function count;
use function hash;
use function implode;
use function sprintf;
use function strlen;
use function strtoupper;

use const PHP_VERSION;

/**
 * Example class exercising the enabled coding standard rules.
 */
final class AllRulesExample extends AbstractAllRulesExample implements JsonSerializable, Stringable
{
    use AllRulesBehaviorTrait;
    use AllRulesFormattingTrait;

    public const string DEFAULT_LABEL = 'example';

    public const array LABEL_MAP = ['first' => 1, 'second' => 2];

    public string $name;

    public string|null $optionalLabel;

    public int $counter = 0;

    public mixed $legacyValue;

    protected string $protectedValue = 'protected';

    private int $privateCounter = 0;

    public function __construct(string $name, string|null $optionalLabel = null)
    {
        $this->name          = $name;
        $this->optionalLabel = $optionalLabel;
    }

    /**
     * @param list<int> $items
     */
    public function render(array $items, bool $uppercase = false): string
    {
        $parts = [];
        $total = 0;

        foreach ($items as $item) {
            if ($item === 0) {
                continue;
            }

            $total   += $item;
            $parts[] = (string) $item;
        }

        $label = $this->optionalLabel ?? self::DEFAULT_LABEL;

        if ($uppercase) {
            $label = strtoupper($label);
        }

        $prefix    = sprintf('%s %s: ', $this->traitGreeting(), $this->name);
        $decorator = function (string $value) use ($prefix): string {
            return $prefix . $value;
        };

        return $decorator(sprintf(
            '%s %s [%d] (%d)',
            $this->formatLabel($label),
            implode(', ', $parts),
            count($items),
            $total,
        ));
    }

    public function labelFor(int $code): string
    {
        $label = 'other';

        switch ($code) {
            case 1:
                $label = 'one';
                break;
            case 2:
                $label = 'two';
                break;
            default:
                $label = 'other';
                break;
        }

        return $label;
    }

    public function dateClass(): string
    {
        return DateTimeImmutable::class;
    }

    public function version(): string
    {
        return PHP_VERSION;
    }

    public function statusLabel(AllRulesStatus $status): string
    {
        return $status->label();
    }

    public function abstractMethod(): string
    {
        return 'implemented';
    }

    public function visibilityExample(): string
    {
        return $this->protectedHelper() . (string) $this->privateHelper();
    }

    protected function protectedHelper(): string
    {
        return $this->protectedValue;
    }

    private function privateHelper(): int
    {
        $this->privateCounter += 1;

        return $this->privateCounter;
    }

    public function describeValue(string $label, int $total): string
    {
        if ($total > 0) {
            $description =
                $this->name
                . ' has status '
                . $label
                . ' and total '
                . (string) $total;

            return $this->formatLabel($description);
        } elseif ($label !== '') {
            $description =
                $this->name
                . ' has status '
                . $label;

            return $this->formatLabel($description);
        } else {
            return $this->formatLabel($this->name);
        }
    }

    public function renderDocument(string $name): string
    {
        $heredoc = <<<HEREDOC
            Hello {$name}!
            This content uses heredoc interpolation.
            HEREDOC;

        $nowdoc = <<<'NOWDOC'
            This content uses nowdoc and does not interpolate {$name}.
            NOWDOC;

        return $heredoc . $nowdoc;
    }

    public function shouldInclude(int $value, bool $strict, bool $force = false): bool
    {
        if (
            $value > 0
            && $strict
            || $force
        ) {
            return true;
        } elseif (
            $value < 0
            && $strict
        ) {
            return true;
        } else {
            return false;
        }
    }

    public function isRuntimeFailure(mixed $value): bool
    {
        return $value instanceof RuntimeException;
    }

    /**
     * @throws RuntimeException
     */
    public function requirePositive(int $value): int
    {
        if ($value <= 0) {
            throw new RuntimeException('Value must be positive.');
        }

        return $value;
    }

    public function safePositive(int $value): int
    {
        try {
            return $this->requirePositive($value);
        } catch (RuntimeException $exception) {
            return strlen($exception->getMessage());
        }
    }

    public function hashSecret(string $message, #[SensitiveParameter()] string $secret): string
    {
        return hash('sha256', $message . $secret);
    }

    public function nextCounter(): int
    {
        $this->counter += 1;

        return $this->counter;
    }

    public function setLegacyValue(mixed $value): void
    {
        $this->legacyValue = $value;
    }

    /**
     * @return array{
     *     name: string,
     *     label: string,
     *     map: array{first: int, second: int},
     *     summary: string,
     *     document: string,
     *     final: string,
     * }
     */
    #[Override()]
    public function jsonSerialize(): array
    {
        return [
            'name'     => $this->name,
            'label'    => $this->optionalLabel ?? self::DEFAULT_LABEL,
            'map'      => self::LABEL_MAP,
            'summary'  => $this->describeValue($this->optionalLabel ?? self::DEFAULT_LABEL, $this->counter),
            'document' => $this->renderDocument($this->name),
            'final'    => $this->finalMethod(),
        ];
    }

    #[Override()]
    public function __toString(): string
    {
        return $this->name;
    }
}
