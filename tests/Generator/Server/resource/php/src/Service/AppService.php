<?php
/**
 * AppService was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace App\Service;

use App\Model\Entry;
use App\Model\EntryCollection;
use App\Model\EntryCreate;
use App\Model\EntryDelete;
use App\Model\EntryMessage;
use PSX\DateTime\LocalDate;
use PSX\DateTime\OffsetDateTime;
use PSX\Http\Exception\NotImplementedException;
use PSX\Record\Record;

class AppService
{
    /**
     * GET /foo/{name}/{type}
     *
     * Returns a collection
     */
    public function get(
        string $name,
        string $type,
        ?int $startIndex,
        ?float $float,
        ?bool $boolean,
        ?LocalDate $date,
        ?OffsetDateTime $datetime,
        ?Entry $args,
    ): EntryCollection {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /foo/{name}/{type}
     */
    public function create(string $name, string $type, EntryCreate $payload): EntryMessage
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * PUT /foo/{name}/{type}
     */
    public function update(string $name, string $type, Record $payload): Record
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * DELETE /foo/{name}/{type}
     */
    public function delete(string $name, string $type, EntryDelete $payload): void
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * PATCH /foo/{name}/{type}
     */
    public function patch(string $name, string $type, array $payload): array
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
