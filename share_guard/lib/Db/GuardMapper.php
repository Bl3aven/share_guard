<?php
declare(strict_types=1);

namespace OCA\ShareGuard\Db;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class GuardMapper {
	public const DEFAULT_MAX = 10;

	public function __construct(private IDBConnection $db) {
	}

	public function ensureRow(int $shareId, string $token): void {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id')->from('share_guard')
			->where($qb->expr()->eq('share_id', $qb->createNamedParameter($shareId, IQueryBuilder::PARAM_INT)));
		if ($qb->executeQuery()->fetchOne() === false) {
			$ins = $this->db->getQueryBuilder();
			$ins->insert('share_guard')->values([
				'share_id' => $ins->createNamedParameter($shareId, IQueryBuilder::PARAM_INT),
				'token' => $ins->createNamedParameter($token),
				'attempts' => $ins->createNamedParameter(0, IQueryBuilder::PARAM_INT),
				'enabled' => $ins->createNamedParameter(0, IQueryBuilder::PARAM_INT),
				'max_attempts' => $ins->createNamedParameter(self::DEFAULT_MAX, IQueryBuilder::PARAM_INT),
				'updated_at' => $ins->createNamedParameter(time(), IQueryBuilder::PARAM_INT),
			]);
			try {
				$ins->executeStatement();
			} catch (\Throwable $e) {
				// concurrent insert, ignore
			}
		}
	}

	public function getState(int $shareId): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('attempts', 'enabled', 'max_attempts')->from('share_guard')
			->where($qb->expr()->eq('share_id', $qb->createNamedParameter($shareId, IQueryBuilder::PARAM_INT)));
		$row = $qb->executeQuery()->fetch();
		if ($row === false) {
			return null;
		}
		$max = (int)($row['max_attempts'] ?? self::DEFAULT_MAX);
		if ($max < 1) {
			$max = self::DEFAULT_MAX;
		}
		return ['attempts' => (int)$row['attempts'], 'enabled' => (bool)$row['enabled'], 'max' => $max];
	}

	public function increment(int $shareId, string $token): int {
		$this->ensureRow($shareId, $token);
		$state = $this->getState($shareId);
		$attempts = ($state['attempts'] ?? 0) + 1;
		$qb = $this->db->getQueryBuilder();
		$qb->update('share_guard')
			->set('attempts', $qb->createNamedParameter($attempts, IQueryBuilder::PARAM_INT))
			->set('updated_at', $qb->createNamedParameter(time(), IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('share_id', $qb->createNamedParameter($shareId, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
		return $attempts;
	}

	public function isEnabled(int $shareId): bool {
		$state = $this->getState($shareId);
		return $state !== null && $state['enabled'];
	}

	public function setEnabled(int $shareId, string $token, bool $enabled, ?int $max = null): array {
		$this->ensureRow($shareId, $token);
		$qb = $this->db->getQueryBuilder();
		$qb->update('share_guard')
			->set('enabled', $qb->createNamedParameter($enabled ? 1 : 0, IQueryBuilder::PARAM_INT))
			->set('updated_at', $qb->createNamedParameter(time(), IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('share_id', $qb->createNamedParameter($shareId, IQueryBuilder::PARAM_INT)));
		if ($max !== null) {
			$qb->set('max_attempts', $qb->createNamedParameter(max(1, min(1000, $max)), IQueryBuilder::PARAM_INT));
		}
		$qb->executeStatement();
		return $this->getState($shareId) ?? ['attempts' => 0, 'enabled' => $enabled, 'max' => $max ?? self::DEFAULT_MAX];
	}

	public function resetAttempts(int $shareId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update('share_guard')
			->set('attempts', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT))
			->set('updated_at', $qb->createNamedParameter(time(), IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('share_id', $qb->createNamedParameter($shareId, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}

	public function deleteByShareId(int $shareId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete('share_guard')
			->where($qb->expr()->eq('share_id', $qb->createNamedParameter($shareId, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}
}
