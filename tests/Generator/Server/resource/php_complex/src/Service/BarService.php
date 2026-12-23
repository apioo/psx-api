<?php
/**
 * BarService was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace My\App\Service;

use My\App\Model\EntryCollection;
use My\App\Model\EntryCreate;
use My\App\Model\EntryMessage;
use PSX\Http\Exception\NotImplementedException;

class BarService
{
    /**
     * GET /bar/{foo}
     *
     * Returns a collection
     */
    public function find(string $foo): EntryCollection
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /bar/{foo}
     */
    public function put(EntryCreate $payload): EntryMessage
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
