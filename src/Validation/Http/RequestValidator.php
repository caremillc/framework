<?php

declare(strict_types=1);

namespace Careminate\Validation\Http;

use Careminate\Validation\Contract\RuleInterface;
use Careminate\Validation\Contract\ValidatorInterface;
use Careminate\Validation\ErrorBag;
use Careminate\Validation\Exception\ValidationException;
use Psr\Http\Message\ServerRequestInterface;

final readonly class RequestValidator
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed>
     */
    public function body(ServerRequestInterface $request, array $rules, array $messages = []): array
    {
        $body = $request->getParsedBody();
        if ($body !== null && !is_array($body)) {
            throw new ValidationException(new ErrorBag(['_body' => ['Expected an array of input fields.']]));
        }
        return $this->validator->validateOrFail($body ?? [], $rules, $messages);
    }
}
