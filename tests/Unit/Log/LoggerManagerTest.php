<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Config\Repository;
use Careminate\Log\Contract\LoggerManagerInterface;
use Careminate\Log\Exception\LoggingException;
use Careminate\Log\Logger;
use Careminate\Log\LoggerManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class LoggerManagerTest extends TestCase
{
    private Repository $config;

    private LoggerManager $manager;

    protected function setUp(): void
    {
        $this->config = new Repository();

        $this->manager = new LoggerManager(
            $this->config
        );
    }

    public function testImplementsManagerContract(): void
    {
        self::assertInstanceOf(
            LoggerManagerInterface::class,
            $this->manager
        );
    }

    public function testProvidesDefaultErrorLogChannel(): void
    {
        self::assertInstanceOf(
            Logger::class,
            $this->manager->channel()
        );
    }

    public function testCachesResolvedChannel(): void
    {
        self::assertSame(
            $this->manager->channel('errorlog'),
            $this->manager->channel('errorlog')
        );
    }

    public function testResolvesConfiguredDefaultChannel(): void
    {
        $this->config->set(
            'logging.default',
            'null'
        );

        $this->config->set(
            'logging.channels.null',
            ['driver' => 'null']
        );

        self::assertInstanceOf(
            NullLogger::class,
            $this->manager->channel()
        );

        self::assertSame(
            $this->manager->channel(),
            $this->manager->channel('null')
        );
    }

    public function testResolvesMultipleHandlers(): void
    {
        $this->config->set(
            'logging.channels.application',
            [
                'handlers' => [
                    [
                        'driver' => 'errorlog',
                        'level' => 'error',
                        'formatter' => 'line',
                    ],
                    [
                        'driver' => 'errorlog',
                        'level' => 'critical',
                        'formatter' => 'json',
                    ],
                ],
            ]
        );

        $logger = $this->manager->channel(
            'application'
        );

        // Both handlers ignore this severity.
        $logger->debug('Ignored.');

        self::assertInstanceOf(
            Logger::class,
            $logger
        );
    }

    public function testRejectsUnknownChannel(): void
    {
        $this->expectException(
            LoggingException::class
        );

        $this->manager->channel('missing');
    }

    public function testRejectsUnknownDriver(): void
    {
        $this->config->set(
            'logging.channels.invalid',
            ['driver' => 'unknown']
        );

        $this->expectException(
            LoggingException::class
        );

        $this->manager->channel('invalid');
    }

    public function testRejectsUnknownFormatter(): void
    {
        $this->config->set(
            'logging.channels.invalid',
            [
                'driver' => 'errorlog',
                'formatter' => 'unknown',
            ]
        );

        $this->expectException(
            LoggingException::class
        );

        $this->manager->channel('invalid');
    }

    public function testRejectsMissingFilePath(): void
    {
        $this->config->set(
            'logging.channels.invalid',
            ['driver' => 'file']
        );

        $this->expectException(
            LoggingException::class
        );

        $this->manager->channel('invalid');
    }
}
