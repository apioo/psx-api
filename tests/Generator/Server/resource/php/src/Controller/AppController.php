<?php
/**
 * app was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace App\Controller;

use App\Model\Entry;
use App\Model\EntryCollection;
use App\Model\EntryCreate;
use App\Model\EntryDelete;
use App\Model\EntryMessage;
use PSX\DateTime\LocalDate;
use PSX\DateTime\LocalDateTime;
use PSX\Http\Exception\NotImplementedException;
use PSX\Record\Record;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class AppController extends AppControllerBase
{
    protected function get(
        string $name,
        string $type,
        ?int $startIndex,
        ?float $float,
        ?bool $boolean,
        ?LocalDate $date,
        ?LocalDateTime $datetime,
        ?Entry $args,
    ): EntryCollection {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function create(string $name, string $type, EntryCreate $payload): EntryMessage
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function update(string $name, string $type, Record $payload): Record
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function delete(string $name, string $type, EntryDelete $payload): EntryMessage
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function patch(string $name, string $type, array $payload): array
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
