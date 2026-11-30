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

namespace Vivace\Exporter\Writer;

use Vivace\Exporter\Exception\VivaceExporterException;

/**
 * A writer can be used for several exports, one after the other: open() starts a new
 * export and resets the state of the previous one, close() finishes it.
 */
interface WriterInterface
{
    /**
     * @throws VivaceExporterException
     */
    public function open(): void;

    /**
     * @param mixed[] $data
     *
     * @throws VivaceExporterException
     */
    public function write(array $data): void;

    public function close(): void;
}
