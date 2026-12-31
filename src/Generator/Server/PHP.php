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

use PSX\Api\Generator\Server\Dto\Context;
use PSX\Api\Generator\Server\Dto\File;
use PSX\Api\Generator\Server\Dto\Folder;
use PSX\Api\OperationInterface;
use PSX\Api\SpecificationInterface;
use PSX\Api\Util\Inflection;
use PSX\Schema\ContentType;
use PSX\Schema\DefinitionsInterface;
use PSX\Schema\Generator;
use PSX\Schema\Generator\Code\Chunks;
use PSX\Schema\GeneratorInterface as SchemaGeneratorInterface;
use PSX\Schema\Type\PropertyTypeAbstract;
use PSX\Schema\Type\ReferencePropertyType;

/**
 * PHP
 *
 * The generated controllers use Symfony and the psx/api-bundle. Every controller is always generated and contains the
 * routes and the mapping of all arguments, it gets a service injected and delegates every operation to a method of it.
 * The service lives in the "Service" folder beside the "Controller" folder, it is only scaffolded and contains your
 * business logic.
 *
 * The result is a complete Symfony application, after "composer install" the "public" folder can be served.
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://phpsx.org
 */
class PHP extends ServerAbstract
{
    private const DEFAULT_NAMESPACE = 'App';

    private const MAX_WIDTH = 120;

    /**
     * Files of the Symfony application which you probably want to adjust
     */
    private const PROJECT_FILES = [
        '.env',
        '.gitignore',
        'bin/console',
        'composer.json',
        'config/bundles.php',
        'config/packages/framework.yaml',
        'config/packages/monolog.yaml',
        'config/packages/psx_api.yaml',
        'config/routes.yaml',
        'config/services.yaml',
        'phpunit.xml.dist',
        'public/index.php',
        'src/Kernel.php',
        'tests/ApplicationTest.php',
        'tests/bootstrap.php',
    ];

    /**
     * @var list<array{attribute: string, type: string, name: string}> arguments of the current method
     */
    private array $arguments = [];

    /**
     * @var list<string> route actions of the current controller
     */
    private array $actions = [];

    /**
     * @var list<array{comment: string, implementation: string}> methods of the service of the current controller
     */
    private array $stubs = [];

    /**
     * @var list<array{path: list<string>, name: string, content: string}> generated files, which are added next to the controller files
     */
    private array $generatedFiles = [];

    /**
     * @var list<string> files which contain user code
     */
    private array $scaffoldFiles = [];

    /**
     * @var array<int, string> operation id of every operation object
     */
    private array $operationIds = [];

    private bool $generatesModels = false;

    public function generate(SpecificationInterface $specification): Chunks|string
    {
        $this->arguments = [];
        $this->actions = [];
        $this->stubs = [];
        $this->generatedFiles = [];
        $this->scaffoldFiles = [];
        $this->operationIds = [];

        foreach ($specification->getOperations()->getAll() as $operationId => $operation) {
            $this->operationIds[spl_object_id($operation)] = $operationId;
        }

        $chunks = parent::generate($specification);
        if (!$chunks instanceof Chunks) {
            return $chunks;
        }

        $this->appendGeneratedFiles($chunks);

        $chunks->append('composer.json', $this->generateComposerJson());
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
    }

    protected function buildContext(SpecificationInterface $specification, Folder $folder): Context
    {
        $context = parent::buildContext($specification, $folder);
        $context['namespace'] = $this->getNamespace();
        // escaped for a single quoted YAML string
        $context['base_url'] = str_replace("'", "''", $this->baseUrl ?? 'http://127.0.0.1:8000');

        return $context;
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
        $config = new Generator\Config();
        $config->put(Generator\Config::NAMESPACE_NAME, $this->getNamespace() . '\\Model');

        return new Generator\Php($config);
    }

    protected function getControllerPath(): string
    {
        return 'src/Controller';
    }

    protected function getModelPath(): string
    {
        return 'src/Model';
    }

    protected function getFileExtension(): string
    {
        return 'php';
    }

    protected function getFileContent(string $code, string $identifier): string
    {
        if ($this->generatesModels) {
            return '<?php' . "\n" . $this->generatedComment($identifier) . "\n" . 'declare(strict_types=1);' . "\n\n" . $code . "\n";
        }

        return '<?php' . "\n" . $this->generatedComment($identifier) . "\n" . $code;
    }

    private function scaffoldComment(string $identifier): string
    {
        $comment = '/**' . "\n";
        $comment.= ' * ' . $identifier . ' was scaffolded by SDKgen, add your business logic to the methods.' . "\n";
        $comment.= ' * A regeneration must not overwrite this file.' . "\n";
        $comment.= ' * @see https://sdkgen.app' . "\n";
        $comment.= ' */' . "\n";

        return $comment;
    }

    protected function buildControllerFileName(string $name): string
    {
        return $this->normalizer->class($name) . 'Controller';
    }

    protected function buildFolderName(string $name): string
    {
        return $this->normalizer->class($name);
    }

    protected function generateHeader(File $file, array $imports): string
    {
        $folders = [];
        $folder = $file->getFolder();
        while ($folder !== null && $folder->getName() !== '.') {
            array_unshift($folders, $this->buildFolderName($folder->getName()));
            $folder = $folder->getParent();
        }

        $namespace = implode('\\', array_merge([$this->getNamespace(), 'Controller'], $folders));
        $serviceNamespace = implode('\\', array_merge([$this->getNamespace(), 'Service'], $folders));

        $class = $this->buildControllerFileName($file->getName());
        $service = $this->normalizer->class($file->getName()) . 'Service';
        $servicePath = array_merge(['src/Service'], $folders);

        $serviceBody = implode("\n", array_map(fn(array $stub) => $stub['comment'] . $stub['implementation'], $this->stubs));

        $this->generatedFiles[] = [
            'path' => $servicePath,
            'name' => $service . '.' . $this->getFileExtension(),
            'content' => '<?php' . "\n" . $this->scaffoldComment($service) . "\n" . $this->generateClass($serviceNamespace, 'class ' . $service, $serviceBody),
        ];

        $this->scaffoldFiles[] = implode('/', $servicePath) . '/' . $service . '.' . $this->getFileExtension();

        $body = '    public function __construct(private readonly \\' . $serviceNamespace . '\\' . $service . ' $service)' . "\n";
        $body.= '    {' . "\n";
        $body.= '    }' . "\n\n";
        $body.= implode("\n", $this->actions);

        $this->actions = [];
        $this->stubs = [];

        return $this->generateClass($namespace, '#[AsController]' . "\n" . 'class ' . $class, $body);
    }

    protected function generateFooter(File $file): string
    {
        return '';
    }

    protected function generateArgumentPath(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        return $this->addArgument('Param', $rawName, $variableName, $type, $argumentType, false);
    }

    protected function generateArgumentQuery(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        return $this->addArgument('Query', $rawName, $variableName, $type, $argumentType, true);
    }

    protected function generateArgumentHeader(string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        return $this->addArgument('Header', $rawName, $variableName, $type, $argumentType, true);
    }

    protected function generateArgumentBody(string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType): string
    {
        return $this->addArgument('Body', $variableName, $variableName, $type, $argumentType, false);
    }

    protected function generateMethod(string $operationName, OperationInterface $operation, array $arguments, string $type, PropertyTypeAbstract|ContentType $returnType): string
    {
        $type = $this->buildTypeName($type, $returnType);
        $path = Inflection::convertPlaceholderToCurly($operation->getPath());

        $methodName = ltrim($this->normalizer->method($operationName), '_');
        $actionName = 'handle' . ucfirst($methodName);

        $parameters = array_map(fn(array $argument) => $argument['type'] . ' $' . $argument['name'], $this->arguments);
        $actionParameters = array_map(fn(array $argument) => $argument['attribute'] . ' ' . $argument['type'] . ' $' . $argument['name'], $this->arguments);
        $names = array_map(fn(array $argument) => '$' . $argument['name'], $this->arguments);
        $this->arguments = [];

        // the operation id keeps the specification stable, independent of the class and method names
        $operationId = var_export($this->operationIds[spl_object_id($operation)], true);
        $action = '    #[Route(' . var_export($path, true) . ', name: ' . $operationId . ', methods: [' . var_export($operation->getMethod(), true) . '])]' . "\n";
        $action.= '    #[OperationId(' . $operationId . ')]' . "\n";
        $action.= '    #[StatusCode(' . $operation->getReturn()->getCode() . ')]' . "\n";
        // these status codes have no response body, the return type of the route only describes the schema for the
        // specification
        $empty = in_array($operation->getReturn()->getCode(), [204, 205], true);
        // a string or stream is described by the return type as text or binary, every other content type i.e. XML needs to
        // be declared
        if (!$empty && $returnType instanceof ContentType) {
            $default = match (true) {
                $type === 'string' => ContentType::TEXT,
                str_ends_with($type, 'StreamInterface') => ContentType::BINARY,
                default => null,
            };
            if ($default !== null && (string) $returnType !== $default) {
                $action.= '    #[Outgoing(' . $operation->getReturn()->getCode() . ', ' . var_export((string) $returnType, true) . ')]' . "\n";
            }
        }
        $actionType = $empty && $type !== 'mixed' ? '?' . ltrim($type, '?') : $type;
        if ($empty) {
            $type = 'void';
        }

        $action.= $this->generateSignature('public function ' . $actionName, $actionParameters, $actionType) . "\n";
        $action.= $this->generateCall(($empty ? '' : 'return ') . '$this->service->' . $methodName, $names);
        if ($empty) {
            $action.= "\n" . '        // the response has no body' . "\n";
            $action.= '        return null;' . "\n";
        }
        $action.= '    }' . "\n";
        $this->actions[] = $action;

        $summary = strtoupper($operation->getMethod()) . ' ' . $path;
        $description = trim($operation->getDescription());
        if ($description !== '') {
            $summary.= "\n\n" . $description;
        }

        $comment = '    /**' . "\n";
        foreach (preg_split('/\R/', $summary) as $line) {
            // the description must not close the comment
            $comment.= rtrim('     * ' . str_replace('*/', '* /', $line)) . "\n";
        }
        $comment.= '     */' . "\n";

        $implementation = $this->generateSignature('public function ' . $methodName, $parameters, $type) . "\n";
        $implementation.= '        // @TODO implement business logic' . "\n";
        $implementation.= '        throw new NotImplementedException(\'Not implemented\');' . "\n";
        $implementation.= '    }' . "\n";

        $this->stubs[] = [
            'comment' => $comment,
            'implementation' => $implementation,
        ];

        // the content is collected for the header
        return '';
    }

    private function addArgument(string $attribute, string $rawName, string $variableName, string $type, PropertyTypeAbstract|ContentType $argumentType, bool $optional): string
    {
        $type = $this->buildTypeName($type, $argumentType);
        if ($optional && $type !== 'mixed') {
            // the specification does not require query and header arguments
            $type = '?' . $type;
        }

        $result = '#[' . $attribute . ($rawName !== $variableName ? '(' . var_export($rawName, true) . ')' : '') . ']';

        $this->arguments[] = ['attribute' => $result, 'type' => $type, 'name' => $variableName];

        return $variableName;
    }

    private function buildTypeName(string $type, PropertyTypeAbstract|ContentType $schema): string
    {
        return $schema instanceof ReferencePropertyType ? '\\' . $this->getNamespace() . '\\Model\\' . $type : $type;
    }

    /**
     * Ends with the opening brace of the body, or with a semicolon in case the method has no body
     *
     * @param list<string> $parameters
     */
    private function generateSignature(string $declaration, array $parameters, string $returnType, bool $hasBody = true): string
    {
        $start = '    ' . $declaration . '(';
        $end = '): ' . $returnType;

        // the length is measured with the short class names which are used after the import
        $line = $start . implode(', ', $parameters) . $end;
        if ($parameters === [] || strlen((string) preg_replace('#\\\\(\w+\\\\)+#', '', $line)) <= self::MAX_WIDTH) {
            return $start . implode(', ', $parameters) . $end . ($hasBody ? "\n" . '    {' : ';');
        }

        $lines = implode('', array_map(fn(string $parameter) => '        ' . $parameter . ',' . "\n", $parameters));

        return $start . "\n" . $lines . '    ' . $end . ($hasBody ? ' {' : ';');
    }

    /**
     * @param list<string> $arguments
     */
    private function generateCall(string $call, array $arguments): string
    {
        $line = '        ' . $call . '(' . implode(', ', $arguments) . ');';
        if (strlen($line) <= self::MAX_WIDTH) {
            return $line . "\n";
        }

        $lines = implode('', array_map(fn(string $argument) => '            ' . $argument . ',' . "\n", $arguments));

        return '        ' . $call . '(' . "\n" . $lines . '        );' . "\n";
    }

    private function generateClass(string $namespace, string $class, string $body): string
    {
        // comments and strings must not lead to an import
        $ignore = '(?:/\*.*?\*/|\'(?:[^\'\\\\]|\\\\.)*\')(*SKIP)(*FAIL)|';
        $used = (string) preg_replace(['#/\*.*?\*/#s', "#'(?:[^'\\\\]|\\\\.)*'#"], '', $class . $body);

        $types = [
            '#[Body' => 'PSX\Api\Attribute\Body',
            '#[Header' => 'PSX\Api\Attribute\Header',
            '#[OperationId' => 'PSX\Api\Attribute\OperationId',
            '#[Outgoing' => 'PSX\Api\Attribute\Outgoing',
            '#[Param' => 'PSX\Api\Attribute\Param',
            '#[Query' => 'PSX\Api\Attribute\Query',
            '#[StatusCode' => 'PSX\Api\Attribute\StatusCode',
            'new NotImplementedException' => 'PSX\Http\Exception\NotImplementedException',
            '#[AsController]' => 'Symfony\Component\HttpKernel\Attribute\AsController',
            '#[Route' => 'Symfony\Component\Routing\Attribute\Route',
        ];

        $imports = [];
        foreach ($types as $usage => $import) {
            if (str_contains($used, $usage)) {
                $imports[$this->getShortName($import)] = $import;
            }
        }

        // the own class names can not be imported
        preg_match_all('#(?:class|extends) (\w+)#', $class, $matches);
        $reserved = array_flip($matches[1]);

        // imports every fully qualified type, only in case two classes have the same name it stays fully qualified
        $body = (string) preg_replace_callback('#' . $ignore . '(?<![\w\\\\])\\\\((?:\w+\\\\)+\w+)#s', function (array $match) use (&$imports, $reserved): string {
            $name = $this->getShortName($match[1]);
            if (isset($reserved[$name]) || (isset($imports[$name]) && $imports[$name] !== $match[1])) {
                return $match[0];
            }

            $imports[$name] = $match[1];

            return $name;
        }, $body);

        sort($imports);

        $code = 'declare(strict_types=1);' . "\n\n";
        $code.= 'namespace ' . $namespace . ';' . "\n\n";
        $code.= implode('', array_map(fn(string $import) => 'use ' . $import . ';' . "\n", $imports)) . "\n";
        $code.= $class . "\n" . '{' . "\n" . $body . '}' . "\n";

        return $code;
    }

    private function getShortName(string $class): string
    {
        $parts = explode('\\', $class);

        return end($parts);
    }

    private function generateComposerJson(): string
    {
        return json_encode([
            'type' => 'project',
            'require' => [
                'php' => '>=8.2',
                'psx/api-bundle' => '^0.2.0',
                'symfony/console' => '^7.0|^8.0',
                'symfony/dotenv' => '^7.0|^8.0',
                'symfony/framework-bundle' => '^7.0|^8.0',
                'symfony/monolog-bundle' => '^3.10|^4.0',
                'symfony/runtime' => '^7.0|^8.0',
                'symfony/yaml' => '^7.0|^8.0',
            ],
            'require-dev' => [
                'phpunit/phpunit' => '^11.5|^12.0',
                'symfony/browser-kit' => '^7.0|^8.0',
            ],
            'config' => [
                'allow-plugins' => [
                    'symfony/runtime' => true,
                ],
            ],
            'autoload' => [
                'psr-4' => [
                    $this->getNamespace() . '\\' => 'src/',
                ],
            ],
            'autoload-dev' => [
                'psr-4' => [
                    $this->getNamespace() . '\\Tests\\' => 'tests/',
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    private function getNamespace(): string
    {
        return !empty($this->namespace) ? $this->namespace : self::DEFAULT_NAMESPACE;
    }

    private function generatedComment(string $identifier): string
    {
        $comment = '/**' . "\n";
        $comment.= ' * ' . $identifier . ' automatically generated by SDKgen please do not edit this file manually' . "\n";
        $comment.= ' * @see https://sdkgen.app' . "\n";
        $comment.= ' */' . "\n";

        return $comment;
    }
}
