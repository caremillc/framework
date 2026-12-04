<?php

declare(strict_types=1);

namespace Careminate\Routing\Exception;

use RuntimeException;

final class MethodNotAllowedException extends RuntimeException
{
    /**
     * @param list<string> $allowedMethods
     */
    public function __construct(
        private readonly array $allowedMethods
    ) {
        parent::__construct(
            'The requested HTTP method is not allowed.',
            405
        );
    }

    /**
     * @return list<string>
     */
    public function allowedMethods(): array
    {
        return $this->allowedMethods;
    }
}
