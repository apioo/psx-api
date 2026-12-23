<?php
/**
 * AppService was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace App\Service;

use PSX\Data\Body\Form;
use PSX\Data\Body\Json;
use PSX\Data\Body\Multipart;
use PSX\Http\Exception\NotImplementedException;
use Psr\Http\Message\StreamInterface;

class AppService
{
    /**
     * POST /binary
     */
    public function binary(StreamInterface $body): StreamInterface
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /form
     */
    public function form(Form $body): Form
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /json
     */
    public function json(Json $body): Json
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /multipart
     */
    public function multipart(Multipart $body): Multipart
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /text
     */
    public function text(string $body): string
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    /**
     * POST /xml
     */
    public function xml(string $body): string
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
