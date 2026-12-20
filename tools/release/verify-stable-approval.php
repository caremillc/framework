<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || count($argv) !== 3) {
    exit(2);
}

try {
    $commit = $argv[2];
    $raw = file_get_contents($argv[1]);
    if ($raw === false) {
        throw new RuntimeException('Approval record unavailable.');
    }
    $record = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($record) || ($record['schema'] ?? null) !== 1
        || ($record['version'] ?? null) !== '0.1.0'
        || preg_match('/\A[0-9a-f]{40}\z/', $commit) !== 1
        || ($record['commit'] ?? null) !== $commit
        || !is_string($record['rc_commit'] ?? null)
        || preg_match('/\A[0-9a-f]{40}\z/', $record['rc_commit']) !== 1
        || !is_string($record['reviewer'] ?? null)
        || trim($record['reviewer']) === ''
        || !is_string($record['evidence_reference'] ?? null)
        || trim($record['evidence_reference']) === '') {
        throw new RuntimeException('Invalid approval metadata or commit.');
    }
    foreach ([
        'rc_054', 'security_053_i', 'operations_055', 'stable_commit_review',
        'php_84_ci', 'php_85_ci', 'application_qa', 'distribution_review',
    ] as $gate) {
        if (($record['gates'][$gate] ?? null) !== true) {
            throw new RuntimeException('Unapproved gate: '.$gate);
        }
    }
    echo "Approval record matches the release commit.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Stable approval rejected: '.$exception->getMessage()."\n");
    exit(1);
}
