<?php

declare(strict_types=1);

namespace Careminate\Authentication;

use Careminate\Authentication\Contract\UserProviderInterface;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\Schema\Identifier;
use RuntimeException;

final readonly class OrmUserProvider implements UserProviderInterface
{
    /** @param class-string<Model> $model */
    public function __construct(private ModelManager $models, private string $model, private string $loginColumn = 'email', private string $hashColumn = 'password_hash', private string $enabledColumn = 'active')
    {
        Identifier::validate($loginColumn);
        Identifier::validate($hashColumn);
        Identifier::validate($enabledColumn);
    }
    public function retrieveByLogin(string $login): ?CredentialRecord
    {
        $user = $this->models->query($this->model)->where($this->loginColumn, '=', $login)->first();
        if ($user === null || $user->getAttribute($this->enabledColumn) !== true) {
            return null;
        }
        $key = $user->key();
        $hash = $user->getAttribute($this->hashColumn);
        if ($key === null || !is_string($hash) || $hash === '') {
            throw new RuntimeException('Invalid authentication record.');
        }
        return new CredentialRecord(new Identity($key), $hash);
    }
}
