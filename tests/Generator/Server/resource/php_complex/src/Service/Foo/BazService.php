<?php
/**
 * BazService was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace My\App\Service\Foo;

use My\App\Model\EntryCollection;
use My\App\Model\EntryCreate;
use My\App\Model\EntryMessage;
use PSX\Http\Exception\NotImplementedException;

class BazService
{
    /**
     * GET /bar/{year}
     *
     * Returns a collection
     */
    public function get(string $year): EntryCollection
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /bar/{year}
     */
    public function create(EntryCreate $payload): EntryMessage
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
