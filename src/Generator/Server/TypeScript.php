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

namespace PSX\Api\Generator\Server;

use PSX\Api\Generator\Server\Dto\File;
use PSX\Api\Operation\ArgumentInterface;
use PSX\Api\OperationInterface;
use PSX\Api\SpecificationInterface;
use PSX\Schema\ContentType;
use PSX\Schema\DefinitionsInterface;
use PSX\Schema\Generator;
use PSX\Schema\Generator\Code\Chunks;
use PSX\Schema\GeneratorInterface as SchemaGeneratorInterface;
use PSX\Schema\Type\BooleanPropertyType;
use PSX\Schema\Type\IntegerPropertyType;
use PSX\Schema\Type\NumberPropertyType;
use PSX\Schema\Type\PropertyTypeAbstract;
use PSX\Schema\Type\ReferencePropertyType;
use PSX\Schema\Type\StringPropertyType;
use PSX\Schema\Type\StructDefinitionType;

/**
 * TypeScript
 *
 * The generated server is a NestJS application. Every controller is always generated and contains the routes and the
 * mapping of all arguments, it gets a service injected and delegates every operation to a method of it. The service
 * lives in the "service" folder beside the "controller" folder, it is only scaffolded and contains your business logic.
 * The models are interfaces, request bodies are validated at runtime by the Zod schemas of the controller.
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://phpsx.org
 */
class TypeScript extends ServerAbstract
{
    private const MAX_WIDTH = 120;

    /**
     * Names which can not be used for a parameter in strict mode
     */
    private const RESERVED_NAMES = [
        'arguments', 'eval', 'implements', 'interface', 'let', 'package', 'private', 'protected', 'public', 'static',
        'yield',
    ];

    /**
     * Files of the project which you probably want to adjust
     */
    private const PROJECT_FILES = [
        '.gitignore',
        'nest-cli.json',
        'package.json',
        'src/app.module.ts',
        'src/main.ts',
        'test/app.e2e-spec.ts',
        'tsconfig.build.json',
        'tsconfig.json',
        'vitest.config.ts',
    ];

    /**
     * @var list<array{decorator: string, name: string, type: string}> parameters of the current route method
     */
    private array $parameters = [];

    /**
     * @var list<array{name: string, type: string, value: string|array}> arguments which the current method receives
     */
    private array $arguments = [];

    /**
     * @var string|null condition which detects a request body of the wrong content type in the current method
     */
    private ?string $guard = null;

    /**
     * @var list<array> methods of the current controller
     */
    private array $methods = [];

    /**
     * @var list<array{path: list<string>, name: string, content: string}> generated files, which are added next to the controller files
     */
    private array $generatedFiles = [];

    /**
     * @var array<string, string> import path of every controller class
     */
    private array $controllers = [];

    /**
     * @var array<string, string> import path of every service class
     */
    private array $services = [];

    /**
     * @var list<string> files which contain user code
     */
    private array $scaffoldFiles = [];

    private ?ZodSchemaBuilder $schemas = null;

    private bool $generatesModels = false;

    private ?DefinitionsInterface $definitions = null;

    public function generate(SpecificationInterface $specification): Chunks|string
    {
        $this->definitions = $specification->getDefinitions();
        $this->schemas = new ZodSchemaBuilder($this->definitions, $this->normalizer);
        $this->resetMethod();
        $this->methods = [];
        $this->generatedFiles = [];
        $this->controllers = [];
        $this->services = [];
        $this->scaffoldFiles = [];

        $chunks = parent::generate($specification);
        if (!$chunks instanceof Chunks) {
            return $chunks;
        }

        $this->appendGeneratedFiles($chunks);

        array_push($this->scaffoldFiles, ...self::PROJECT_FILES);

        return $chunks;
    }

    /**
     * Returns the files of the last generated server which contain user code, i.e. the services with the business
     * logic and the project files. These files are only a scaffold, so the
     * code which writes the result must not overwrite them if they already exist, otherwise a regeneration would discard
     * your changes. All other files are always generated from the specification and are safe to overwrite.
     *
     * @return list<string> paths relative to the root of the generated server
     */
    public function getScaffoldFiles(): array
    {
        $files = $this->scaffoldFiles;
        sort($files);

        return $files;
    }

    protected function generateSchema(DefinitionsInterface $definitions, Chunks $chunks): void
    {
        $this->generatesModels = true;
        try {
            parent::generateSchema($definitions, $chunks);
        } finally {
            $this->generatesModels = false;
        }
    }

    protected function newGenerator(): SchemaGeneratorInterface
    {
        return new Generator\TypeScript();
    }

    protected function getControllerPath(): string
    {
        return 'src/controller';
    }

    protected function getModelPath(): string
    {
        return 'src/dto';
    }

    protected function getFileExtension(): string
    {
        return 'ts';
    }

    protected function getFileContent(string $code, string $identifier): string
    {
        if ($this->generatesModels) {
            // ES modules require the file extension at relative imports
            $code = (string) preg_replace('#^(import .* from "\./[^"]+)";#m', '$1.js";', $code);

            return $this->generatedComment($identifier) . "\n" . $code;
        }

        return $this->generatedComment($identifier) . "\n" . $code;
    }

    private function scaffoldComment(string $identifier): string
    {
        $comment = '/**' . "\n";
        $comment.= ' * ' . $identifier . ' was scaffolded by SDKgen, add your business logic to the methods.' . "\n";
        $comment.= ' * A regeneration must not overwrite this file.' . "\n";
        $comment.= ' * {@link https://sdkgen.app}' . "\n";
        $comment.= ' */' . "\n";

        return $comment;
    }

    protected function buildControllerFileName(string $name): string
    {
        return $this->kebabCase($name) . '.controller';
    }

    protected function buildFolderName(string $name): string
    {
        return $this->kebabCase($name);
    }

    protected function generateHeader(File $file, array $imports): string
    {
        $names = [$file->getName()];
        $folders = [];
        $folder = $file->getFolder();
        while ($folder !== null && $folder->getName() !== '.') {
            array_unshift($names, $folder->getName());
            array_unshift($folders, $this->buildFolderName($folder->getName()));
            $folder = $folder->getParent();
        }

        // the folders are part of the class name, so that every controller has a unique name
        $name = implode('', array_map(fn(string $name) => $this->normalizer->class($name), $names));
        $class = $name . 'Controller';
        $serviceClass = $name . 'Service';
        $fileName = $this->buildControllerFileName($file->getName());
        $serviceFileName = $this->kebabCase($file->getName()) . '.service';
        $dtoPath = str_repeat('../', count($folders) + 1) . 'dto';
        $path = array_merge(['src', 'controller'], $folders);
        $servicePath = array_merge(['src', 'service'], $folders);

        $actions = [];
        $implementations = [];
        foreach ($this->methods as $method) {
            $actions[] = $method['action'];

            $implementation = $method['comment'];
            $implementation.= $this->generateSignature('async ' . $method['name'], $method['parameters'], 'Promise<' . $method['type'] . '>') . ' {' . "\n";
            $implementation.= '    // @TODO implement business logic' . "\n";
            $implementation.= '    throw new NotImplementedException();' . "\n";
            $implementation.= '  }' . "\n";
            $implementations[] = $implementation;
        }

        $service = '@Injectable()' . "\n" . 'export class ' . $serviceClass . ' {' . "\n" . implode("\n", $implementations) . '}' . "\n";

        $this->generatedFiles[] = [
            'path' => $servicePath,
            'name' => $serviceFileName . '.ts',
            'content' => $this->scaffoldComment($serviceFileName) . "\n" . $this->generateImports($service, $imports, $dtoPath) . $service,
        ];

        $this->services[$serviceClass] = './' . implode('/', array_merge($folders, [$serviceFileName])) . '.js';
        $this->scaffoldFiles[] = implode('/', $servicePath) . '/' . $serviceFileName . '.ts';

        $controller = '@Controller()' . "\n" . 'export class ' . $class . ' {' . "\n";
        $controller.= '  constructor(private readonly service: ' . $serviceClass . ') {}' . "\n\n";
        $controller.= implode("\n", $actions) . '}' . "\n";
        // the schemas are declared above the class since the decorators of the class use them
        $schemas = $this->schemas?->flush() ?? '';
        if ($schemas !== '') {
            $controller = $schemas . "\n" . $controller;
        }

        $serviceImport = substr($dtoPath, 0, -3) . 'service/' . implode('/', array_merge($folders, [$serviceFileName])) . '.js';
        $header = $this->generateImports($controller, $imports, $dtoPath, [$serviceClass => $serviceImport]);

        $this->controllers[$class] = './' . implode('/', array_merge($folders, [$fileName])) . '.js';

        $this->methods = [];

        return $header . $controller;
    }

    protected function generateFooter(File $file): string
    {
        return '';
    }

    protected function generateArgumentPath(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        $pipe = $this->getPipe($argumentType);
        $name = $this->addParameter('@Param(' . $this->quote($rawName) . ($pipe !== null ? ', ' . $pipe : '') . ')', $variableName, $type);
        $this->addArgument($name, $type, $name);

        return $name;
    }

    protected function generateArgumentQuery(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        if ($argumentType instanceof ReferencePropertyType) {
            return $this->addObjectQuery($variableName, $type, $argumentType);
        }

        $name = $this->addQueryParameter($rawName, $variableName, $type, $argumentType);
        $this->addArgument($name, $type . ' | undefined', $name);

        return $name;
    }

    protected function generateArgumentHeader(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        // a header is always a string
        $name = $this->addParameter('@Headers(' . $this->quote($rawName) . ')', $variableName, 'string | undefined');
        $this->addArgument($name, 'string | undefined', $name);

        return $name;
    }

    protected function generateArgumentBody(string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        if ($argumentType instanceof ContentType) {
            if ($argumentType->getShape() === ContentType::MULTIPART) {
                $this->guard = 'files === undefined';
                $this->addBody('@UploadedFiles()', 'files', 'Express.Multer.File[]');

                return $this->addBody('@Body()', 'fields', 'Record<string, string>');
            }

            $type = $this->getContentTypeName($argumentType);
            if ($type === 'Buffer') {
                $this->guard = '!Buffer.isBuffer(' . $variableName . ')';
            } elseif ($type === 'string') {
                $this->guard = 'typeof ' . $variableName . ' !== \'string\'';
            }
        }

        $schema = $argumentType instanceof PropertyTypeAbstract ? $this->schemas?->build($argumentType) : null;
        $decorator = $schema !== null ? '@Body(new SchemaValidationPipe(' . $schema . '))' : '@Body()';

        return $this->addBody($decorator, $variableName, $type);
    }

    protected function generateMethod(string $operationName, OperationInterface $operation, array $arguments, string $type, PropertyTypeAbstract|ContentType $returnType): string
    {
        $httpMethod = ucfirst(strtolower($operation->getMethod()));
        $path = $operation->getPath();
        $code = $operation->getReturn()->getCode();

        $methodName = ltrim($this->normalizer->method($operationName), '_');
        $actionName = 'handle' . ucfirst($methodName);
        // a method which starts with "handle" could collide with the route method of another operation
        if ($methodName === 'constructor' || preg_match('/^handle[A-Z]/', $methodName) === 1) {
            $methodName.= 'Operation';
        }

        $shape = $returnType instanceof ContentType ? $returnType->getShape() : null;
        if ($returnType instanceof ContentType) {
            $type = $this->getContentTypeName($returnType);
        }

        // these status codes have no response body
        if ($code === 204 || $code === 205) {
            $shape = null;
            $type = 'void';
        }

        $actionParameters = array_map(fn(array $parameter) => $parameter['decorator'] . ' ' . $parameter['name'] . ': ' . $parameter['type'], $this->parameters);
        $hasFiles = in_array('@UploadedFiles()', array_column($this->parameters, 'decorator'), true);

        // the query and header parameters can have a different name on the wire than the argument
        foreach ($operation->getArguments()->getAll() as $argumentName => $argument) {
            $decorator = match ($argument->getIn()) {
                ArgumentInterface::IN_QUERY => '@Query(',
                ArgumentInterface::IN_HEADER => '@Headers(',
                default => null,
            };

            $wireName = $argument->getName();
            if ($decorator !== null && !empty($wireName)) {
                $search = $decorator . $this->quote($argumentName);
                $replace = $decorator . $this->quote($wireName);
                $actionParameters = array_map(fn(string $parameter) => str_replace($search, $replace, $parameter), $actionParameters);
            }
        }

        $parameters = array_map(fn(array $argument) => $argument['name'] . ': ' . $argument['type'], $this->arguments);
        $values = array_column($this->arguments, 'value');

        $call = ['call', 'this.service.' . $methodName . '(', $values];
        $names = array_column($this->parameters, 'name');
        $guard = $this->guard;
        $this->resetMethod();

        $action = '  @' . $httpMethod . '(' . $this->quote($this->convertPath($path)) . ')' . "\n";
        $action.= '  @HttpCode(' . $code . ')' . "\n";
        if ($hasFiles) {
            $action.= '  @UseInterceptors(AnyFilesInterceptor())' . "\n";
        }

        $result = 'Promise<' . $type . '>';
        $modifier = '';
        $prefix = 'return ';
        $transform = null;
        $variable = in_array('result', $names, true) ? 'response' : 'result';
        if (in_array($shape, [ContentType::BINARY, ContentType::MULTIPART, ContentType::FORM], true)) {
            $modifier = 'async ';
            $prefix = 'const ' . $variable . ' = await ';
        }

        if ($shape === ContentType::BINARY) {
            $result = 'Promise<StreamableFile>';
            $transform = 'return new StreamableFile(' . $variable . ');';
        } elseif ($shape === ContentType::MULTIPART) {
            $result = 'Promise<StreamableFile>';
            $transform = 'const body = new Response(' . $variable . ');' . "\n\n";
            $transform.= '    return new StreamableFile(Buffer.from(await body.arrayBuffer()), { type: body.headers.get(\'content-type\') ?? undefined });';
        } elseif ($shape === ContentType::FORM) {
            $action.= '  @Header(\'Content-Type\', \'application/x-www-form-urlencoded\')' . "\n";
            $result = 'Promise<string>';
            $transform = 'return new URLSearchParams(' . $variable . ').toString();';
        } elseif ($shape !== null && $shape !== ContentType::JSON) {
            $action.= '  @Header(\'Content-Type\', ' . $this->quote($shape) . ')' . "\n";
        }

        $action.= $this->generateSignature($modifier . $actionName, $actionParameters, $result) . ' {' . "\n";
        if ($guard !== null) {
            $action.= '    if (' . $guard . ') {' . "\n";
            $action.= '      throw new UnsupportedMediaTypeException();' . "\n";
            $action.= '    }' . "\n\n";
        }

        $action.= '    ' . $prefix . $this->renderExpression($call, 4, strlen($prefix), 1) . ';' . "\n";
        if ($transform !== null) {
            $action.= "\n" . '    ' . $transform . "\n";
        }
        $action.= '  }' . "\n";

        $summary = strtoupper($operation->getMethod()) . ' ' . $path;
        $description = trim($operation->getDescription());
        if ($description !== '') {
            $summary.= "\n\n" . $description;
        }

        $comment = '  /**' . "\n";
        foreach (preg_split('/\R/', $summary) as $line) {
            // the description must not close the comment
            $comment.= rtrim('   * ' . str_replace('*/', '*\\/', $line)) . "\n";
        }
        $comment.= '   */' . "\n";

        $this->methods[] = [
            'name' => $methodName,
            'type' => $type,
            'parameters' => $parameters,
            'action' => $action,
            'comment' => $comment,
        ];

        // the content is collected for the header
        return '';
    }

    private function resetMethod(): void
    {
        $this->parameters = [];
        $this->arguments = [];
        $this->guard = null;
    }

    private function addParameter(string $decorator, string $name, string $type): string
    {
        if (in_array($name, self::RESERVED_NAMES, true)) {
            $name = '_' . $name;
        }

        $this->parameters[] = ['decorator' => $decorator, 'name' => $name, 'type' => $type];

        return $name;
    }

    private function addBody(string $decorator, string $name, string $type): string
    {
        $name = $this->addParameter($decorator, $name, $type);
        $this->addArgument($name, $type, $name);

        return $name;
    }

    private function addArgument(string $name, string $type, string|array $value): void
    {
        $this->arguments[] = ['name' => $name, 'type' => $type, 'value' => $value];
    }

    private function addQueryParameter(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        $pipe = $this->getPipe($argumentType);
        // the boolean pipe accepts a missing value, the pipes of NestJS need to be configured for that
        if ($pipe !== null && $pipe !== 'ParseBooleanPipe') {
            $pipe = 'new ' . $pipe . '({ optional: true })';
        }

        return $this->addParameter('@Query(' . $this->quote($rawName) . ($pipe !== null ? ', ' . $pipe : '') . ')', $variableName, $type . ' | undefined');
    }

    /**
     * An object contains multiple query parameters, every property is converted separately so that the values match the
     * types of the model
     */
    private function addObjectQuery(string $variableName, string $type, ReferencePropertyType $argumentType): string
    {
        $properties = $this->getProperties((string) $argumentType->getTarget());
        if ($properties === null) {
            $name = $this->addParameter('@Query()', $variableName, 'Record<string, unknown>');
            $this->addArgument($name, 'Record<string, unknown>', $name);

            return $name;
        }

        $values = [];
        $partial = false;
        foreach ($properties as $propertyName => $property) {
            // a required property can not be guaranteed by the client
            $partial = $partial || $property->isNullable() === false;

            $propertyType = match (true) {
                $property instanceof IntegerPropertyType, $property instanceof NumberPropertyType => 'number',
                $property instanceof BooleanPropertyType => 'boolean',
                $property instanceof StringPropertyType => 'string',
                default => null,
            };

            // nested structures can not be transported as query parameter
            if ($propertyType === null) {
                $partial = true;
                continue;
            }

            $name = $variableName . ucfirst((string) preg_replace('/\W/', '', (string) $propertyName)) . 'Query';
            $name = $this->addQueryParameter((string) $propertyName, $name, $propertyType, $property);

            $values[] = [preg_match('/^[a-zA-Z_$][\w$]*$/', (string) $propertyName) === 1 ? (string) $propertyName : $this->quote((string) $propertyName), $name];
        }

        $this->addArgument($variableName, $partial ? 'Partial<' . $type . '>' : $type, ['object', $values]);

        return $variableName;
    }

    /**
     * @return array<string, PropertyTypeAbstract>|null all properties of a struct or null if the type is not a struct
     */
    private function getProperties(string $typeName): ?array
    {
        if ($this->definitions === null || !$this->definitions->hasType($typeName)) {
            return null;
        }

        $type = $this->definitions->getType($typeName);
        if (!$type instanceof StructDefinitionType) {
            return null;
        }

        $parent = $type->getParent()?->getTarget();
        $properties = $parent !== null ? $this->getProperties($parent) ?? [] : [];

        return array_merge($properties, $type->getProperties() ?? []);
    }

    /**
     * Renders a method call or an object literal, which is wrapped into multiple lines if it is too long
     */
    private function renderExpression(string|array $expression, int $indent, int $offset, int $suffix): string
    {
        if (is_string($expression)) {
            return $expression;
        }

        if ($expression[0] === 'call') {
            [, $open, $items] = $expression;
            $close = ')';
            $entries = array_map(fn($value) => ['', $value], $items);
        } else {
            $open = '{';
            $close = '}';
            $entries = array_map(fn(array $entry) => [$entry[1] === $entry[0] ? '' : $entry[0] . ': ', $entry[1]], $expression[1]);
        }

        $items = array_map(fn(array $entry) => $entry[0] . $this->renderExpression($entry[1], 0, 0, 0), $entries);
        $inner = implode(', ', $items);
        if ($open === '{' && $inner !== '') {
            $inner = ' ' . $inner . ' ';
        }

        $line = $open . $inner . $close;
        if ($items === [] || (!str_contains($line, "\n") && $indent + $offset + strlen($line) + $suffix <= self::MAX_WIDTH)) {
            return $line;
        }

        $padding = str_repeat(' ', $indent + 2);
        $lines = '';
        foreach ($entries as [$label, $value]) {
            $lines.= $padding . $label . $this->renderExpression($value, $indent + 2, strlen($label), 1) . ',' . "\n";
        }

        return $open . "\n" . $lines . str_repeat(' ', $indent) . $close;
    }

    /**
     * Converts a path into the syntax of NestJS, which does not support regular expressions, i.e. "$year<[0-9]+>"
     * becomes ":year"
     */
    private function convertPath(string $path): string
    {
        return (string) preg_replace('#\$(\w+)(<[^/]*>)?#', ':$1', $path);
    }

    private function appendGeneratedFiles(Chunks $chunks): void
    {
        foreach ($this->generatedFiles as $file) {
            $folder = $chunks;
            foreach ($file['path'] as $name) {
                $child = $folder->getChunk($name);
                if (!$child instanceof Chunks) {
                    $child = new Chunks();
                    $folder->append($name, $child);
                }

                $folder = $child;
            }

            $folder->append($file['name'], $file['content']);
        }

        $controllers = $chunks->findByPath($this->getControllerPath());
        if ($controllers instanceof Chunks) {
            $controllers->append('index.ts', $this->generateIndex('controllers', $this->controllers));
        }

        $services = $chunks->findByPath('src/service');
        if ($services instanceof Chunks) {
            $services->append('index.ts', $this->generateIndex('services', $this->services));
        }
    }

    /**
     * @param array<string, string> $classes
     */
    private function generateIndex(string $name, array $classes): string
    {
        $code = $this->generatedComment('index') . "\n";
        foreach ($classes as $class => $path) {
            $code.= 'import { ' . $class . ' } from ' . $this->quote($path) . ';' . "\n";
        }

        $code.= "\n" . 'export const ' . $name . ' = [' . "\n";
        foreach (array_keys($classes) as $class) {
            $code.= '  ' . $class . ',' . "\n";
        }
        $code.= '];' . "\n";

        return $code;
    }

    private function getPipe(PropertyTypeAbstract|ContentType $type): ?string
    {
        return match (true) {
            $type instanceof IntegerPropertyType => 'ParseIntPipe',
            $type instanceof NumberPropertyType => 'ParseFloatPipe',
            $type instanceof BooleanPropertyType => 'ParseBooleanPipe',
            default => null,
        };
    }

    private function getContentTypeName(ContentType $contentType): string
    {
        return match ($contentType->getShape()) {
            ContentType::BINARY => 'Buffer',
            ContentType::FORM => 'Record<string, string>',
            ContentType::JSON => 'unknown',
            ContentType::MULTIPART => 'FormData',
            default => 'string',
        };
    }

    /**
     * @param list<string> $parameters
     */
    private function generateSignature(string $declaration, array $parameters, string $returnType): string
    {
        $line = '  ' . $declaration . '(' . implode(', ', $parameters) . '): ' . $returnType;
        if ($parameters === [] || strlen($line) <= self::MAX_WIDTH) {
            return $line;
        }

        $lines = implode('', array_map(fn(string $parameter) => '    ' . $parameter . ',' . "\n", $parameters));

        return '  ' . $declaration . '(' . "\n" . $lines . '  ): ' . $returnType;
    }

    /**
     * Returns the imports for all symbols which are used by the code
     *
     * @param array<string, string> $models
     * @param array<string, string> $local
     */
    private function generateImports(string $code, array $models, string $dtoPath, array $local = []): string
    {
        // comments and strings must not lead to an import
        $used = (string) preg_replace(['#/\*.*?\*/#s', "#'(?:[^'\\\\]|\\\\.)*'#"], '', $code);
        $isUsed = fn(string $name) => preg_match('/(?<![\w.])' . $name . '\b/', $used) === 1;

        $common = array_filter([
            'Body', 'Controller', 'Delete', 'Get', 'Header', 'Headers', 'HttpCode', 'Injectable', 'NotImplementedException', 'Param',
            'ParseFloatPipe', 'ParseIntPipe', 'Patch', 'Post', 'Put', 'Query', 'StreamableFile',
            'UnsupportedMediaTypeException', 'UploadedFiles',
            'UseInterceptors',
        ], fn(string $name) => preg_match('/(?:@|new |, )' . $name . '\b/', $used) === 1);

        $result = '';
        if ($common !== []) {
            $line = 'import { ' . implode(', ', $common) . ' } from \'@nestjs/common\';';
            if (strlen($line) > self::MAX_WIDTH) {
                $line = 'import {' . "\n" . implode('', array_map(fn(string $name) => '  ' . $name . ',' . "\n", $common)) . '} from \'@nestjs/common\';';
            }
            $result.= $line . "\n";
        }

        if ($isUsed('AnyFilesInterceptor')) {
            $result.= 'import { AnyFilesInterceptor } from \'@nestjs/platform-express\';' . "\n";
        }

        if ($isUsed('ParseBooleanPipe')) {
            // the pipe is located next to the dto folder
            $result.= 'import { ParseBooleanPipe } from ' . $this->quote(substr($dtoPath, 0, -3) . 'parse-boolean.pipe.js') . ';' . "\n";
        }

        if ($isUsed('SchemaValidationPipe')) {
            $result.= 'import { SchemaValidationPipe } from ' . $this->quote(substr($dtoPath, 0, -3) . 'schema-validation.pipe.js') . ';' . "\n";
        }

        if (preg_match('/(?<![\w.])z\./', $used) === 1) {
            $result.= 'import { z } from \'zod\';' . "\n";
        }

        sort($models);
        foreach (array_unique($models) as $name) {
            if ($isUsed($name)) {
                $result.= 'import type { ' . $name . ' } from \'' . $dtoPath . '/' . $name . '.js\';' . "\n";
            }
        }

        foreach ($local as $name => $path) {
            $result.= 'import { ' . $name . ' } from ' . $this->quote($path) . ';' . "\n";
        }

        return $result . "\n";
    }

    private function quote(string $value): string
    {
        return '\'' . addcslashes($value, "'\\") . '\'';
    }

    private function kebabCase(string $name): string
    {
        return strtolower((string) preg_replace(['/([A-Z]+)([A-Z][a-z])/', '/([a-z\d])([A-Z])/', '/_+/'], ['$1-$2', '$1-$2', '-'], $name));
    }

    private function generatedComment(string $identifier): string
    {
        $comment = '/**' . "\n";
        $comment.= ' * ' . $identifier . ' automatically generated by SDKgen please do not edit this file manually' . "\n";
        $comment.= ' * {@link https://sdkgen.app}' . "\n";
        $comment.= ' */' . "\n";

        return $comment;
    }
}
