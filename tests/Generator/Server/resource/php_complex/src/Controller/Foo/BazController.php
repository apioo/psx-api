<?php
/**
 * baz was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace My\App\Controller\Foo;

use My\App\Model\EntryCollection;
use My\App\Model\EntryCreate;
use My\App\Model\EntryMessage;
use PSX\Http\Exception\NotImplementedException;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class BazController extends BazControllerBase
{
    protected function get(string $year): EntryCollection
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function create(EntryCreate $payload): EntryMessage
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
