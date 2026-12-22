<?php

declare(strict_types=1);

namespace Careminate\Testing;

use Careminate\Foundation\Application;
use Careminate\Testing\Contract\ApplicationFactoryInterface;
use Closure;
use LogicException;
use WeakMap;

final class TestApplicationFactory implements ApplicationFactoryInterface
{
    /** @var WeakMap<Application, bool> */
    private WeakMap $seen;
    /** @param Closure(): Application $factory */
    public function __construct(private readonly Closure $factory)
    {
        $this->seen = new WeakMap();
    }
    public function create(): Application
    {
        $app = ($this->factory)();
        if ($app->isBooted() || isset($this->seen[$app])) {
            throw new LogicException('A fresh unbooted test application is required.');
        }
        $this->seen[$app] = true;
        return $app;
    }
}
