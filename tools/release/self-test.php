<?php

declare(strict_types=1);

namespace Careminate\ReleaseTools;

use RuntimeException;

require __DIR__.'/ApiSnapshot.php';

interface SnapshotFixture
{
    public function find(int|string $id, ?string $scope = null): ?string;
}

final class SnapshotImplementation implements SnapshotFixture
{
    public const int REVISION = 1;

    public function __construct(public readonly string $name = 'fixture')
    {
    }

    public function find(string|int $id, ?string $scope = null): ?string
    {
        return $scope;
    }
}

function requireCondition(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$first = ApiSnapshot::capture([SnapshotFixture::class, SnapshotImplementation::class]);
$second = ApiSnapshot::capture([SnapshotImplementation::class, SnapshotFixture::class]);
requireCondition($first === $second, 'Capture order should be deterministic.');
$decoded = json_decode(ApiSnapshot::encode($first), true, 128, JSON_THROW_ON_ERROR);
requireCondition(is_array($decoded) && ApiSnapshot::differences($decoded, $second) === [], 'Round trip must match.');
$changed = $second;
$changed['symbols'][SnapshotFixture::class]['methods']['find']['parameters'][0]['name'] = 'other';
requireCondition(ApiSnapshot::differences($first, $changed) === ['Changed: '.SnapshotFixture::class], 'Named parameter drift not found.');
$removed = $second;
unset($removed['symbols'][SnapshotFixture::class]);
requireCondition(ApiSnapshot::differences($first, $removed) === ['Removed: '.SnapshotFixture::class], 'Removed interface not found.');
requireCondition(ApiSnapshot::differences($removed, $first) === ['Added: '.SnapshotFixture::class], 'Added interface not found.');
requireCondition($first['symbols'][SnapshotImplementation::class]['constants']['REVISION']['value'] === 1, 'Public constant missing.');
requireCondition($first['symbols'][SnapshotImplementation::class]['properties']['name']['readonly'] === true, 'Public property missing.');
echo "Release API tooling self-test passed.\n";
