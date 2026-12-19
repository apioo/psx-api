<?php
/*
 * PSX is an open source PHP framework to develop RESTful APIs.
 * For the current version and information visit <https://phpsx.org>
 *
 * Copyright 2010-2024 Christoph Kappestein <christoph.kappestein@gmail.com>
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

namespace PSX\Api\Generator\Server;

use PSX\Schema\DefinitionsInterface;
use PSX\Schema\Format;
use PSX\Schema\Generator\Normalizer\NormalizerInterface;
use PSX\Schema\Type\ArrayDefinitionType;
use PSX\Schema\Type\ArrayPropertyType;
use PSX\Schema\Type\BooleanPropertyType;
use PSX\Schema\Type\DefinitionTypeAbstract;
use PSX\Schema\Type\GenericPropertyType;
use PSX\Schema\Type\IntegerPropertyType;
use PSX\Schema\Type\MapDefinitionType;
use PSX\Schema\Type\MapPropertyType;
use PSX\Schema\Type\NumberPropertyType;
use PSX\Schema\Type\PropertyTypeAbstract;
use PSX\Schema\Type\ReferencePropertyType;
use PSX\Schema\Type\StringPropertyType;
use PSX\Schema\Type\StructDefinitionType;

/**
 * Builds Zod schemas which check at runtime what the TypeScript models describe at compile time
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://phpsx.org
 */
class ZodSchemaBuilder
{
    private const UNKNOWN = 'z.unknown()';

    /**
     * @var array<string, string> name of the schema constant of every used definition
     */
    private array $names = [];

    /**
     * @var list<string> definitions whose schema still needs to be generated
     */
    private array $queue = [];

    /**
     * @var array<string, bool> generic definitions which are currently expanded
     */
    private array $expanding = [];

    public function __construct(private readonly DefinitionsInterface $definitions, private readonly NormalizerInterface $normalizer)
    {
    }

    /**
     * Returns the expression which validates a value of this type, or null if every value is allowed
     */
    public function build(PropertyTypeAbstract $type): ?string
    {
        $expression = $this->property($type, [], false, 0);

        return $expression !== self::UNKNOWN ? $expression : null;
    }

    /**
     * Returns the declarations of all schemas which are used by the expressions which were built since the last call
     */
    public function flush(): string
    {
        $declarations = [];
        while ($this->queue !== []) {
            $typeName = array_shift($this->queue);
            $declarations[] = 'const ' . $this->names[$typeName] . ': z.ZodType = ' . $this->definition($typeName) . ';' . "\n";
        }

        $this->names = [];

        return implode("\n", $declarations);
    }

    /**
     * @param array<string, string> $templates
     */
    private function property(PropertyTypeAbstract $type, array $templates, bool $lazy, int $depth): string
    {
        if ($type instanceof StringPropertyType) {
            return match ($type->getFormat()) {
                Format::DATETIME => 'z.iso.datetime({ offset: true, local: true })',
                Format::DATE => 'z.iso.date()',
                default => 'z.string()',
            };
        } elseif ($type instanceof IntegerPropertyType) {
            return 'z.int()';
        } elseif ($type instanceof NumberPropertyType) {
            return 'z.number()';
        } elseif ($type instanceof BooleanPropertyType) {
            return 'z.boolean()';
        } elseif ($type instanceof ArrayPropertyType) {
            return 'z.array(' . $this->item($type->getSchema(), $templates, $lazy, $depth) . ')';
        } elseif ($type instanceof MapPropertyType) {
            return 'z.record(z.string(), ' . $this->item($type->getSchema(), $templates, $lazy, $depth) . ')';
        } elseif ($type instanceof ReferencePropertyType) {
            return $this->reference((string) $type->getTarget(), $type->getTemplate() ?? [], $templates, $lazy, $depth);
        } elseif ($type instanceof GenericPropertyType) {
            $target = $templates[(string) $type->getName()] ?? null;

            return $target !== null ? $this->reference($target, [], [], $lazy, $depth) : self::UNKNOWN;
        }

        return self::UNKNOWN;
    }

    /**
     * @param array<string, string> $templates
     */
    private function item(?PropertyTypeAbstract $type, array $templates, bool $lazy, int $depth): string
    {
        return $type !== null ? $this->property($type, $templates, $lazy, $depth) : self::UNKNOWN;
    }

    /**
     * @param array<string, string> $template
     * @param array<string, string> $templates templates of the surrounding definition
     */
    private function reference(string $typeName, array $template, array $templates, bool $lazy, int $depth): string
    {
        if (!$this->definitions->hasType($typeName)) {
            return self::UNKNOWN;
        }

        if ($template !== []) {
            // a generic type has no schema on its own, it is expanded at the place where it is used
            if (isset($this->expanding[$typeName])) {
                return self::UNKNOWN;
            }

            $template = array_map(fn(string $target) => $templates[$target] ?? $target, $template);

            $this->expanding[$typeName] = true;
            $result = $this->definition($typeName, $template, $depth);
            unset($this->expanding[$typeName]);

            return $result;
        }

        if (!isset($this->names[$typeName])) {
            $this->names[$typeName] = lcfirst($this->normalizer->class($typeName)) . 'Schema';
            $this->queue[] = $typeName;
        }

        // inside a schema the reference is resolved later, so that the order and recursive types do not matter
        return $lazy ? 'z.lazy(() => ' . $this->names[$typeName] . ')' : $this->names[$typeName];
    }

    /**
     * @param array<string, string> $templates
     */
    private function definition(string $typeName, array $templates = [], int $depth = 0): string
    {
        $type = $this->definitions->getType($typeName);
        if ($type instanceof MapDefinitionType) {
            return 'z.record(z.string(), ' . $this->item($type->getSchema(), $templates, true, $depth) . ')';
        } elseif ($type instanceof ArrayDefinitionType) {
            return 'z.array(' . $this->item($type->getSchema(), $templates, true, $depth) . ')';
        } elseif (!$type instanceof StructDefinitionType) {
            return self::UNKNOWN;
        }

        $discriminator = $type->getDiscriminator();
        $mapping = $type->getMapping();
        if ($discriminator === null || empty($mapping)) {
            return $this->object($type, $templates, $depth);
        }

        $padding = str_repeat('  ', $depth + 1);
        $variants = '';
        foreach ($mapping as $class => $value) {
            $variant = $this->definitions->hasType($class) ? $this->definitions->getType($class) : null;
            if ($variant instanceof StructDefinitionType) {
                $literal = [$discriminator => 'z.literal(' . $this->quote((string) $value) . ')'];
                $variants.= $padding . $this->object($variant, $templates, $depth + 1, $literal) . ',' . "\n";
            }
        }

        return 'z.union([' . "\n" . $variants . str_repeat('  ', $depth) . '])';
    }

    /**
     * @param array<string, string> $templates
     * @param array<string, string> $fixed properties which are added to the properties of the type
     */
    private function object(StructDefinitionType $type, array $templates, int $depth, array $fixed = []): string
    {
        [$properties, $templates] = $this->getProperties($type, $templates);

        $padding = str_repeat('  ', $depth + 1);
        $entries = [];
        foreach ($properties as $name => $property) {
            $expression = $this->property($property, $templates, true, $depth + 1);
            $entries[$name] = $expression . ($property->isNullable() === false ? '' : '.nullish()');
        }

        $lines = '';
        foreach (array_merge($entries, $fixed) as $name => $expression) {
            $key = preg_match('/^[a-zA-Z_$][\w$]*$/', (string) $name) === 1 ? (string) $name : $this->quote((string) $name);
            $lines.= $padding . $key . ': ' . $expression . ',' . "\n";
        }

        return $lines !== '' ? 'z.object({' . "\n" . $lines . str_repeat('  ', $depth) . '})' : 'z.object({})';
    }

    /**
     * @param array<string, string> $templates
     * @return array{array<string, PropertyTypeAbstract>, array<string, string>} all properties including the inherited ones
     */
    private function getProperties(StructDefinitionType $type, array $templates): array
    {
        $properties = [];
        $parent = $type->getParent();
        if ($parent !== null && $this->definitions->hasType((string) $parent->getTarget())) {
            $parentType = $this->definitions->getType((string) $parent->getTarget());
            if ($parentType instanceof StructDefinitionType) {
                $parentTemplates = array_map(fn(string $target) => $templates[$target] ?? $target, $parent->getTemplate() ?? []);
                [$properties, $inherited] = $this->getProperties($parentType, $parentTemplates);
                $templates = array_merge($inherited, $templates);
            }
        }

        return [array_merge($properties, $type->getProperties() ?? []), $templates];
    }

    private function quote(string $value): string
    {
        return '\'' . addcslashes($value, "'\\") . '\'';
    }
}
