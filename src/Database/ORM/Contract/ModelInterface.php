<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Contract;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\ModelState;
use Careminate\Database\ORM\Relationship\RelationDefinition;
use JsonSerializable;

/**
 * @phpstan-import-type Attributes from \Careminate\Database\ORM\AttributeBag
 */
interface ModelInterface extends JsonSerializable
{
    public static function metadata(): ModelMetadata;

    public function state(): ModelState;

    public function exists(): bool;

    public function key(): string|int|null;

    public function hasAttribute(
        string $name
    ): bool;

    public function getAttribute(
        string $name
    ): string|int|float|bool|null;

    public function setAttribute(
        string $name,
        mixed $value
    ): static;

    /**
     * @param array<string, mixed> $attributes
     */
    public function fill(
        array $attributes
    ): static;



    public function isDirty(
        ?string $name = null
    ): bool;

    /** @return array<string, mixed> */
    public function toArray(): array;

    /** @return array<string, mixed> */
    public function jsonSerialize(): array;

    /**
     * @return array<string, RelationDefinition>
     */
    public static function relationships(): array;

    public function relationLoaded(string $name): bool;

    /**
     * @return Model|list<Model>|null
     */
    public function getRelation(
        string $name
    ): Model|array|null;

    public function forgetRelation(string $name): void;

    public function clearRelations(): void;


    /**
 * @return Attributes
 */
    public function getAttributes(): array;

    /**
     * @return Attributes
     */
    public function getOriginal(): array;

    /**
     * @return Attributes
     */
    public function getDirty(): array;

}
