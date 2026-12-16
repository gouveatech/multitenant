<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use PHPUnit\Framework\TestCase;

final class ExamplesTest extends TestCase
{
    public function testSaasExamplesExecuteWithSyntheticData(): void
    {
        foreach (['shared-column-saas.php', 'path-and-company-column-saas.php', 'separate-database-saas.php'] as $example) {
            ob_start();
            try {
                require dirname(__DIR__) . '/examples/' . $example;
                $captured = ob_get_contents();
                $output = $captured === false ? '' : $captured;
            } finally {
                ob_end_clean();
            }

            self::assertNotSame('', trim($output));
        }
    }
}
