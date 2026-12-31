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

namespace Mozzar\Elasticsearch\Support;

/**
 * Contract for converting model rows to Elasticsearch documents.
 */
interface DocumentSerializerInterface
{
    /**
     * @param array<string, mixed>|object $row
     * @param list<string>                $fields
     *
     * @return array<string, mixed>
     */
    public function serialize(array|object $row, array $fields = []): array;

    /**
     * @param array<string, mixed>|object $row
     */
    public function id(array|object $row, string $primaryKey): string;
}
