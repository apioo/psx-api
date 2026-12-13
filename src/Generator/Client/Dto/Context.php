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

use PSX\Api\SpecificationInterface;

/**
 * Information about the complete generation process, which is passed to the hooks of a client generator. All files are
 * indexed by their identifier i.e. the class name, the content is the code without any file header
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://phpsx.org
 */
class Context
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $declarations = [];

    /**
     * @param array<string, string> $files identifier => code
     * @param array<string, string> $externalTypes type name => mapping value of the namespace
     */
    public function __construct(
        public readonly SpecificationInterface $specification,
        public readonly array $files,
        public readonly array $externalTypes,
    ) {
    }

    /**
     * Returns all names which are declared at the generated files. The pattern must contain one capturing group which
     * matches the name of the declaration
     *
     * @return array<string, string> identifier => name, sorted by identifier
     */
    public function findDeclarations(string $pattern): array
    {
        if (!isset($this->declarations[$pattern])) {
            $result = [];
            foreach ($this->files as $identifier => $code) {
                if (preg_match($pattern, $code, $matches)) {
                    $result[$identifier] = $matches[1];
                }
            }

            ksort($result);

            $this->declarations[$pattern] = $result;
        }

        return $this->declarations[$pattern];
    }
}
