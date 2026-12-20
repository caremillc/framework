<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(2);
}

$root = dirname(__DIR__, 2);
try {
    $manifest = json_decode((string) file_get_contents($root.'/composer.json'), true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($manifest)) {
        throw new RuntimeException('Invalid Composer manifest.');
    }
    $problems = [];
    if (($manifest['name'] ?? null) !== 'caremillc/framework') {
        $problems[] = 'Package name must be caremillc/framework.';
    }
    if (($manifest['type'] ?? null) !== 'library') {
        $problems[] = 'Package type must be library.';
    }
    if (!is_string($manifest['description'] ?? null) || trim($manifest['description']) === '') {
        $problems[] = 'Provide a package description.';
    }
    $license = $manifest['license'] ?? null;
    if ($license !== 'MIT' && !(is_array($license) && in_array('MIT', $license, true))) {
        $problems[] = 'Review the expected MIT license declaration.';
    }
    if (!is_file($root.'/LICENSE') && !is_file($root.'/LICENSE.md') && !is_file($root.'/LICENSE.txt')) {
        $problems[] = 'Reviewed license file missing.';
    }
    if (array_key_exists('version', $manifest)) {
        $problems[] = 'For this VCS library, remove the fixed version only after reviewing package version policy.';
    }
    if (!is_string($manifest['require']['php'] ?? null) || trim($manifest['require']['php']) === '') {
        $problems[] = 'Declare the supported PHP range.';
    }
    $prefix = $manifest['autoload']['psr-4']['Careminate\\'] ?? null;
    if (!in_array($prefix, ['src/', 'src'], true) && !(is_array($prefix) && (in_array('src/', $prefix, true) || in_array('src', $prefix, true)))) {
        $problems[] = 'Expected PSR-4 Careminate namespace mapping to src/.';
    }
    $tests = $manifest['autoload-dev']['psr-4']['Careminate\\Tests\\'] ?? null;
    if (!in_array($tests, ['tests/', 'tests'], true) && !(is_array($tests) && (in_array('tests/', $tests, true) || in_array('tests', $tests, true)))) {
        $problems[] = 'Expected dev PSR-4 test namespace mapping to tests/.';
    }
    if (!is_string($manifest['require-dev']['phpunit/phpunit'] ?? null)) {
        $problems[] = 'PHPUnit must be a declared development dependency.';
    }
    if (!isset($manifest['scripts']['check'])) {
        $problems[] = 'Existing composer check QA script is required.';
    }
    if ($problems !== []) {
        fwrite(STDERR, implode("\n", $problems)."\n");
        exit(1);
    }
    echo "Framework Composer package policy passed.\n";
} catch (Throwable) {
    fwrite(STDERR, "Unable to validate Composer package metadata.\n");
    exit(1);
}
