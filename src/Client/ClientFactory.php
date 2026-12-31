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

namespace Mozzar\Elasticsearch\Client;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Mozzar\Elasticsearch\Exceptions\ConnectionException;
use Throwable;

/**
 * Creates the official Elasticsearch PHP client from a connection array.
 */
class ClientFactory
{
    /**
     * @param array<string, mixed> $connection
     */
    public function create(array $connection): Client
    {
        $hosts = $connection['hosts'] ?? [];

        if (! is_array($hosts) || $hosts === []) {
            throw new ConnectionException('Elasticsearch connection requires at least one host.');
        }

        try {
            $builder = ClientBuilder::create()->setHosts(array_values($hosts));

            $username = trim((string) ($connection['username'] ?? ''));
            $password = (string) ($connection['password'] ?? '');
            $apiKey   = trim((string) ($connection['apiKey'] ?? ''));

            if ($apiKey !== '') {
                $builder->setApiKey($apiKey);
            } elseif ($username !== '') {
                $builder->setBasicAuthentication($username, $password);
            }

            $caBundle = trim((string) ($connection['caBundle'] ?? ''));
            if ($caBundle !== '') {
                $builder->setCABundle($caBundle);
            }

            $sslCert = trim((string) ($connection['sslCert'] ?? ''));
            $sslKey  = trim((string) ($connection['sslKey'] ?? ''));
            if ($sslCert !== '') {
                $builder->setSSLCert($sslCert);
            }
            if ($sslCert !== '' && $sslKey !== '') {
                $builder->setSSLKey($sslKey);
            }

            if (array_key_exists('sslVerification', $connection)) {
                $builder->setSSLVerification($this->sslVerification($connection['sslVerification']));
            }

            if (isset($connection['retries'])) {
                $builder->setRetries((int) $connection['retries']);
            }

            if (isset($connection['timeout'])) {
                $timeout = (int) $connection['timeout'];
                $builder->setHttpClientOptions([
                    'timeout'         => $timeout,
                    'connect_timeout' => $timeout,
                ]);
            }

            return $builder->build();
        } catch (ConnectionException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ConnectionException(
                'Unable to create the Elasticsearch client: ' . $exception->getMessage(),
                (int) $exception->getCode(),
                $exception,
            );
        }
    }

    private function sslVerification(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (bool) $value;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['', '1', 'true', 'on', 'yes'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'off', 'no'], true)) {
                return false;
            }
        }

        return (bool) $value;
    }
}
