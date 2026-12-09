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

/**
 * Filter CSV output to replace the default terminator while supporting active streams.
 *
 * NEXT_MAJOR: Remove this class.
 *
 * @deprecated since vivace-project/exporter 1.1, to be removed in 2.0. Use the $eol argument of fputcsv() instead.
 */
final class CsvWriterTerminate extends \php_user_filter
{
    /**
     * @param resource $in
     * @param resource $out
     * @param int      $consumed
     * @param bool     $closing
     */
    public function filter($in, $out, &$consumed, $closing): int
    {
        $bucket = stream_bucket_make_writeable($in);
        while (null !== $bucket) {
            if (isset($this->params['terminate'])) {
                $newData = preg_replace('/([^\r])\n/', '$1'.$this->params['terminate'], $bucket->data);
                if (null !== $newData) {
                    $bucket->data = $newData;
                }
            }
            $consumed += $bucket->datalen;
            stream_bucket_append($out, $bucket);
            $bucket = stream_bucket_make_writeable($in);
        }

        return \PSFS_PASS_ON;
    }
}
