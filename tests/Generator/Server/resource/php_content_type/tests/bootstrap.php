<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\ErrorHandler\ErrorHandler;

require dirname(__DIR__) . '/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');

// registers the handler once before the tests, otherwise PHPUnit reports every test which boots the kernel as risky
set_exception_handler([new ErrorHandler(), 'handleException']);
