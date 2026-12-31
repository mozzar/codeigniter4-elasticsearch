<?php

declare(strict_types=1);

/**
 * This file is part of the unofficial mozzar/codeigniter4-elasticsearch package.
 *
 * (c) moZZar
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Mozzar\Elasticsearch\Exceptions;

/**
 * Thrown when an index or index template does not exist.
 */
class IndexNotFoundException extends ElasticsearchException
{
    public static function forIndex(string $index): self
    {
        return new self(sprintf('Elasticsearch index "%s" was not found.', $index));
    }

    public static function forTemplate(string $name): self
    {
        return new self(sprintf('Elasticsearch index template "%s" was not found.', $name));
    }
}
