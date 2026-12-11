<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\Schema\Identifier;

/**
 * @phpstan-type AttributeValue string|int|float|bool|null
 * @phpstan-type Attributes array<string, AttributeValue>
 */
final class AttributeBag
{
    /**
     * @var Attributes
     */
    private array $attributes = [];

    /**
     * @var Attributes
     */
    private array $original = [];

    public function has(
        string $name
    ): bool {
        return array_key_exists(
            $name,
            $this->attributes
        );
    }

    public function get(
        string $name
    ): string|int|float|bool|null {
        return $this->attributes[$name] ?? null;
    }

    public function set(
        string $name,
        string|int|float|bool|null $value
    ): void {
        Identifier::validate($name);

        $this->attributes[$name] =
            AttributeCaster::cast($value);
    }

    /**
 * @return Attributes
 */
    public function all(): array
    {
        return $this->attributes;
    }

    /**
 * @return Attributes
 */
    public function original(): array
    {
        return $this->original;
    }

    /**
 * @return Attributes
 */
    public function dirty(): array
    {
        $dirty = [];

        foreach ($this->attributes as $name => $value) {
            if (
                !array_key_exists($name, $this->original)
                || $this->original[$name] !== $value
            ) {
                $dirty[$name] = $value;
            }
        }

        return $dirty;
    }

    public function isDirty(
        ?string $name = null
    ): bool {
        $dirty = $this->dirty();

        if ($name === null) {
            return $dirty !== [];
        }

        return array_key_exists(
            $name,
            $dirty
        );
    }

    public function syncOriginal(): void
    {
        $this->original = $this->attributes;
    }

    /**
     * @param Attributes $attributes
     */
    public function replace(
        array $attributes
    ): void {
        $replacement = [];

        foreach ($attributes as $name => $value) {
            Identifier::validate($name);

            $replacement[$name] =
                AttributeCaster::cast($value);
        }

        $this->attributes = $replacement;

        $this->syncOriginal();
    }
}
