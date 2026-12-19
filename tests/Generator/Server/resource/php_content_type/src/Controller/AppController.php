<?php
/**
 * app was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * @see https://sdkgen.app
 */

declare(strict_types=1);

namespace App\Controller;

use PSX\Data\Body\Form;
use PSX\Data\Body\Json;
use PSX\Data\Body\Multipart;
use PSX\Http\Exception\NotImplementedException;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class AppController extends AppControllerBase
{
    protected function binary(StreamInterface $body): StreamInterface
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function form(Form $body): Form
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function json(Json $body): Json
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function multipart(Multipart $body): Multipart
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function text(string $body): string
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }

    protected function xml(string $body): string
    {
        // @TODO implement business logic
        throw new NotImplementedException('Not implemented');
    }
}
