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

namespace Mozzar\Elasticsearch\Sync;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Config as DatabaseConfig;
use Mozzar\Elasticsearch\Exceptions\SynchronizationException;

/**
 * Database outbox for pending Elasticsearch operations.
 */
class OutboxRepository implements OutboxRepositoryInterface
{
    public function __construct(
        private readonly BaseConnection $db,
        private readonly string $table = 'elasticsearch_outbox',
    ) {
    }

    public function ensureTable(): void
    {
        if ($this->db->tableExists($this->table)) {
            return;
        }

        $forge = DatabaseConfig::forge($this->db);
        $forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'type' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'connection' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'index_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
            ],
            'document_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
            ],
            'payload' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'model' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
            ],
            'attempts' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'default'    => SyncOperation::STATUS_PENDING,
            ],
            'last_error' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $forge->addKey('id', true);
        $forge->addKey('status');
        $forge->createTable($this->table, true);
    }

    public function push(SyncOperation $operation): SyncOperation
    {
        $this->ensureTable();

        $now = date('Y-m-d H:i:s');
        $this->db->table($this->table)->insert([
            'type'        => $operation->type,
            'connection'  => $operation->connection,
            'index_name'  => $operation->index,
            'document_id' => $operation->documentId,
            'payload'     => json_encode($operation->payload, JSON_THROW_ON_ERROR),
            'model'       => $operation->model,
            'attempts'    => $operation->attempts,
            'status'      => SyncOperation::STATUS_PENDING,
            'last_error'  => $operation->lastError,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $id = (int) $this->db->insertID();

        return new SyncOperation(
            $operation->type,
            $operation->connection,
            $operation->index,
            $operation->documentId,
            $operation->payload,
            $operation->model,
            $operation->attempts,
            SyncOperation::STATUS_PENDING,
            $operation->lastError,
            $id,
        );
    }

    public function pending(int $limit = 100): array
    {
        return $this->byStatus(SyncOperation::STATUS_PENDING, $limit);
    }

    public function failed(int $limit = 100): array
    {
        return $this->byStatus(SyncOperation::STATUS_FAILED, $limit);
    }

    public function markPending(SyncOperation $operation): void
    {
        $this->updateStatus($operation, SyncOperation::STATUS_PENDING, $operation->attempts, $operation->lastError);
    }

    public function markProcessing(SyncOperation $operation): void
    {
        $this->updateStatus($operation, SyncOperation::STATUS_PROCESSING, $operation->attempts, $operation->lastError);
    }

    public function markDone(SyncOperation $operation): void
    {
        $this->updateStatus($operation, SyncOperation::STATUS_DONE, $operation->attempts, null);
    }

    public function markFailed(SyncOperation $operation, string $error): void
    {
        $this->updateStatus($operation, SyncOperation::STATUS_FAILED, $operation->attempts, $error);
    }

    public function requeueProcessing(): int
    {
        $this->ensureTable();

        $this->db->table($this->table)
            ->where('status', SyncOperation::STATUS_PROCESSING)
            ->update([
                'status'     => SyncOperation::STATUS_PENDING,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows();
    }

    public function countByStatus(string $status): int
    {
        $this->ensureTable();

        return $this->db->table($this->table)->where('status', $status)->countAllResults();
    }

    /**
     * @return list<SyncOperation>
     */
    private function byStatus(string $status, int $limit): array
    {
        $this->ensureTable();

        $rows = $this->db->table($this->table)
            ->where('status', $status)
            ->orderBy('id', 'ASC')
            ->get($limit)
            ->getResultArray();

        $operations = [];

        foreach ($rows as $row) {
            $operations[] = $this->hydrate($row);
        }

        return $operations;
    }

    private function updateStatus(SyncOperation $operation, string $status, int $attempts, ?string $error): void
    {
        if ($operation->id === null) {
            throw new SynchronizationException('Cannot update an outbox operation without an id.');
        }

        $this->ensureTable();
        $this->db->table($this->table)->where('id', $operation->id)->update([
            'status'     => $status,
            'attempts'   => $attempts,
            'last_error' => $error,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $operation->status    = $status;
        $operation->attempts  = $attempts;
        $operation->lastError = $error;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): SyncOperation
    {
        $payload = [];

        if (isset($row['payload']) && is_string($row['payload']) && $row['payload'] !== '') {
            $decoded = json_decode($row['payload'], true);
            $payload = is_array($decoded) ? $decoded : [];
        }

        return new SyncOperation(
            (string) $row['type'],
            (string) $row['connection'],
            (string) $row['index_name'],
            (string) $row['document_id'],
            $payload,
            isset($row['model']) ? (string) $row['model'] : null,
            (int) $row['attempts'],
            (string) $row['status'],
            isset($row['last_error']) ? (string) $row['last_error'] : null,
            (int) $row['id'],
        );
    }
}
