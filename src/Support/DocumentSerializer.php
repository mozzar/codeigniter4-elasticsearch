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

use Mozzar\Elasticsearch\Exceptions\SynchronizationException;

/**
 * Converts model rows to Elasticsearch documents.
 */
class DocumentSerializer implements DocumentSerializerInterface
{
    /**
     * @param array<string, mixed>|object $row
     * @param list<string>                $fields
     *
     * @return array<string, mixed>
     */
    public function serialize(array|object $row, array $fields = []): array
    {
        $data = $this->toArray($row);

        if ($fields === []) {
            return $data;
        }

        $document = [];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $document[$field] = $data[$field];
            }
        }

        return $document;
    }

    /**
     * @param array<string, mixed>|object $row
     */
    public function id(array|object $row, string $primaryKey): string
    {
        $data = $this->toArray($row);

        if (! array_key_exists($primaryKey, $data) || $data[$primaryKey] === null || $data[$primaryKey] === '') {
            throw new SynchronizationException(sprintf('Document is missing primary key "%s".', $primaryKey));
        }

        return (string) $data[$primaryKey];
    }

    /**
     * @param array<string, mixed>|object $row
     *
     * @return array<string, mixed>
     */
    private function toArray(array|object $row): array
    {
        if (is_array($row)) {
            return $row;
        }

        if (method_exists($row, 'toArray')) {
            /** @var array<string, mixed> $data */
            $data = $row->toArray();

            return $data;
        }

        return get_object_vars($row);
    }
}
