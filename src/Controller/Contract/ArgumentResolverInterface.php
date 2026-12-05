<?php

declare(strict_types=1);

namespace Careminate\Controller\Contract;

use Careminate\Routing\RouteMatch;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunctionAbstract;

interface ArgumentResolverInterface
{
    /**
     * @return list<mixed>
     */
    public function resolve(
        ReflectionFunctionAbstract $action,
        ServerRequestInterface $request,
        RouteMatch $match
    ): array;
}
