<?php

declare(strict_types=1);

namespace Careminate\Controller\Contract;

use Careminate\Routing\RouteMatch;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

interface DispatcherInterface
{
    public function dispatch(
        RouteMatch $match,
        ServerRequestInterface $request
    ): ResponseInterface;
}
