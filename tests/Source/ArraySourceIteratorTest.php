<?php

declare(strict_types=1);

/*
 * This file is part of the Vivace project.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 *
 * ---------------------------------------------------------------
 *
 * Originally part of the Sonata Project package.
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 */

namespace Vivace\Exporter\Tests\Source;

use PHPUnit\Framework\TestCase;
use Vivace\Exporter\Source\ArraySourceIterator;

final class ArraySourceIteratorTest extends TestCase
{
    public function testHandler(): void
    {
        $data = [
            ['john 1', 'doe', '1'],
            ['john 2', 'doe', '1'],
            ['john 3', 'doe', '1'],
            ['john 4', 'doe', '1'],
        ];

        $iterator = new ArraySourceIterator($data);

        foreach ($iterator as $value) {
            static::assertCount(3, $value);
        }
    }
}
