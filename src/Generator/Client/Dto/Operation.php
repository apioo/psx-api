<?php
/*
 * PSX is an open source PHP framework to develop RESTful APIs.
 * For the current version and information visit <https://phpsx.org>
 *
 * Copyright (c) Christoph Kappestein <christoph.kappestein@gmail.com>
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace PSX\Api\Generator\Client\Dto;

/**
 * Operations
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://phpsx.org
 */
class Operation
{
    public function __construct(
        public string $methodName,
        public string $method,
        public string $path,
        public string $description,
        /** @var array<string, Argument> */ public array $arguments,
        public ?Response $return,
        /** @var array<int, Response> */ public array $throws,
        public array $pathNames,
        public array $queryNames,
        public array $queryStructNames,
        public ?string $bodyName,
        public ?string $bodyContentType,
        public ?string $bodyContentShape,
        public array $imports,
        public array $headerNames = [],
    )
    {
    }
}
