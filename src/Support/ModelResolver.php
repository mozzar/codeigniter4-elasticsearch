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

use CodeIgniter\Model;
use Mozzar\Elasticsearch\Exceptions\SynchronizationException;

/**
 * Resolves a model instance from a class name or existing object.
 */
class ModelResolver
{
    public function resolve(Model|string $model): Model
    {
        if ($model instanceof Model) {
            return $model;
        }

        if (! class_exists($model)) {
            throw new SynchronizationException(sprintf('Model class "%s" was not found.', $model));
        }

        $instance = function_exists('model') ? model($model) : new $model();

        if (! $instance instanceof Model) {
            throw new SynchronizationException(sprintf('Class "%s" is not a CodeIgniter model.', $model));
        }

        return $instance;
    }
}
