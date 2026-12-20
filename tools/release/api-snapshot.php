<?php

declare(strict_types=1);

use Careminate\ReleaseTools\ApiSnapshot;

require __DIR__.'/ApiSnapshot.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(2);
}
if (PHP_VERSION_ID < 80400) {
    fwrite(STDERR, "PHP 8.4+ CLI required.\n");
    exit(2);
}

$root = dirname(__DIR__, 2);
$mode = $argv[1] ?? '';
$baseline = $root.'/release/api-baseline.json';
if (!in_array($mode, ['capture', 'check'], true) || count($argv) !== 2) {
    fwrite(STDERR, "Usage: php tools/release/api-snapshot.php capture|check\n");
    exit(2);
}
try {
    require $root.'/vendor/autoload.php';
    $policy = json_decode((string) file_get_contents($root.'/release/api-surfaces.json'), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($policy) || ($policy['schema'] ?? null) !== 1
        || !is_array($policy['required_interfaces'] ?? null) || !is_array($policy['public_classes'] ?? null)) {
        throw new RuntimeException('Invalid API policy.');
    }
    $interfaces = $policy['required_interfaces'];
    $classes = $policy['public_classes'];
    $source = $root.'/src';
    // Discover additional conventionally named interfaces beyond the archived inventory.
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isLink()) {
            throw new RuntimeException('Unexpected source symlink.');
        }
        if (!$file->isFile() || !str_ends_with($file->getFilename(), 'Interface.php')) {
            continue;
        }
        $relative = substr($file->getPathname(), strlen($source) + 1, -4);
        $interfaces[] = 'Careminate\\'.str_replace(['/', '\\'], '\\', $relative);
    }
    $symbols = [];
    foreach (array_unique($interfaces) as $name) {
        if (!is_string($name) || !str_starts_with($name, 'Careminate\\') || !interface_exists($name)) {
            throw new RuntimeException('Required interface missing: '.(is_string($name) ? $name : '[invalid policy entry]'));
        }
        $symbols[] = $name;
    }
    foreach (array_unique($classes) as $name) {
        if (!is_string($name) || !str_starts_with($name, 'Careminate\\') || !class_exists($name)) {
            throw new RuntimeException('Required public class missing: '.(is_string($name) ? $name : '[invalid policy entry]'));
        }
        $symbols[] = $name;
    }
    $actual = ApiSnapshot::capture($symbols);
    if ($mode === 'capture') {
        // Stdout only: never silently overwrite the reviewed baseline.
        echo ApiSnapshot::encode($actual);
        exit(0);
    }
    if (!is_file($baseline)) {
        throw new RuntimeException('Reviewed release/api-baseline.json is missing. Capture and review it first.');
    }
    $expected = json_decode((string) file_get_contents($baseline), true, 128, JSON_THROW_ON_ERROR);
    if (!is_array($expected)) {
        throw new RuntimeException('Invalid API baseline.');
    }
    $changes = ApiSnapshot::differences($expected, $actual);
    if ($changes !== []) {
        fwrite(STDERR, implode("\n", $changes)."\nReview API changes before updating the baseline.\n");
        exit(1);
    }
    echo "API snapshot matches the reviewed baseline.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'API check failed: '.$exception->getMessage()."\n");
    exit(1);
}
