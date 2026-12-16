<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class SecurityBoundaryTest extends TestCase
{
    public function testCoreDoesNotReadHttpSuperglobals(): void
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src'));
        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            foreach (['$_SERVER', '$_GET', '$_POST', '$_REQUEST', '$_COOKIE'] as $superglobal) {
                self::assertStringNotContainsString($superglobal, $source, $file->getPathname());
            }
        }
    }
}
