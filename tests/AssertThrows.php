<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use PHPUnit\Framework\Assert;
use RuntimeException;
use Throwable;

trait AssertThrows
{
    /**
     * @param class-string<Throwable> $expectedClass
     * @param callable(): mixed $operation
     */
    private function assertThrows(string $expectedClass, callable $operation): Throwable
    {
        try {
            $operation();
        } catch (Throwable $exception) {
            Assert::assertInstanceOf($expectedClass, $exception);

            return $exception;
        }

        throw new RuntimeException('Expected exception ' . $expectedClass . ' was not thrown.');
    }
}
