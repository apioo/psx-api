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

namespace PSX\Api\Tests\Generator\Server;

use PSX\Api\Generator\Server\PHP;
use PSX\Api\Tests\Generator\GeneratorTestCase;
use PSX\Schema\Generator\Config;

/**
 * PHPTest
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://phpsx.org
 */
class PHPTest extends GeneratorTestCase
{
    public function testGenerate()
    {
        $generator = new PHP();

        $result = $generator->generate($this->getSpecification());
        $target = __DIR__ . '/resource/php';

        $this->writeChunksToFolder($result, $target);

        $this->assertFileExists($target . '/src/Controller/AppController.php');
        $this->assertFileExists($target . '/src/Service/AppService.php');
        $this->assertFileDoesNotExist($target . '/src/Controller/AppControllerBase.php');
        $this->assertFileExists($target . '/src/Model/Entry.php');
        $this->assertFileExists($target . '/composer.json');
        $this->assertFileExists($target . '/bin/console');
        $this->assertFileExists($target . '/config/routes.yaml');
        $this->assertFileExists($target . '/public/index.php');
        $this->assertFileExists($target . '/src/Kernel.php');
        $this->assertFileExists($target . '/.env');
        $this->assertFileExists($target . '/phpunit.xml.dist');
        $this->assertFileExists($target . '/tests/ApplicationTest.php');

        foreach ($generator->getScaffoldFiles() as $file) {
            $this->assertFileExists($target . '/' . $file);
        }
    }

    public function testGenerateCollection()
    {
        $generator = new PHP(config: Config::of('My\\App'));

        $result = $generator->generate($this->getSpecificationCollection());
        $target = __DIR__ . '/resource/php_complex';

        $this->writeChunksToFolder($result, $target);

        $this->assertFileExists($target . '/src/Controller/Foo/BarController.php');
        $this->assertFileExists($target . '/src/Controller/Foo/BazController.php');
        $this->assertFileExists($target . '/src/Controller/BarController.php');
        $this->assertFileExists($target . '/src/Service/Foo/BarService.php');
        $this->assertFileExists($target . '/src/Service/BarService.php');
        $this->assertFileExists($target . '/src/Model/Entry.php');
    }

    public function testGenerateContentType()
    {
        $generator = new PHP();

        $result = $generator->generate($this->getSpecificationContentType());
        $target = __DIR__ . '/resource/php_content_type';

        $this->writeChunksToFolder($result, $target);

        $this->assertFileExists($target . '/src/Controller/AppController.php');
    }
}
