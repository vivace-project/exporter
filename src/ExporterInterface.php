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

namespace Vivace\Exporter;

use Symfony\Component\HttpFoundation\StreamedResponse;

interface ExporterInterface
{
    /**
     * @return string[]
     */
    public function getAvailableFormats(): array;

    /**
     * @param \Iterator<array<mixed>> $source
     */
    public function getResponse(string $format, string $filename, \Iterator $source): StreamedResponse;
}
