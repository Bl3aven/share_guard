<?php
declare(strict_types=1);

namespace OCA\ShareGuard\Listener;

use OCA\Files_Sharing\Event\ShareLinkAccessedEvent;
use OCA\ShareGuard\Db\GuardMapper;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Share\IManager;
use OCP\Share\IShare;
use Psr\Log\LoggerInterface;

class ShareAuthListener implements IEventListener {
	public function __construct(
		private GuardMapper $mapper,
		private IManager $shareManager,
		private LoggerInterface $logger,
	) {
	}

	public function handle(Event $event): void {
		if (!($event instanceof ShareLinkAccessedEvent)) {
			return;
		}
		$share = $event->getShare();
		if ($share->getShareType() !== IShare::TYPE_LINK || $share->getToken() === null) {
			return;
		}
		$shareId = (int)$share->getId();
		$token = (string)$share->getToken();

		if ($event->getStep() === 'auth' && $event->getErrorCode() === 403) {
			try {
				$attempts = $this->mapper->increment($shareId, $token);
				$state = $this->mapper->getState($shareId);
				$max = $state['max'] ?? GuardMapper::DEFAULT_MAX;
				if ($attempts > $max && ($state['enabled'] ?? false)) {
					$this->logger->warning('share_guard: deleting share ' . $shareId . ' after ' . $attempts . ' failed password attempts (max ' . $max . ')', ['app' => 'share_guard']);
					$this->mapper->deleteByShareId($shareId);
					$this->shareManager->deleteShare($share);
				}
			} catch (\Throwable $e) {
				$this->logger->error('share_guard: ' . $e->getMessage(), ['app' => 'share_guard', 'exception' => $e]);
			}
		} elseif ($event->getErrorCode() === 200) {
			try {
				$this->mapper->resetAttempts($shareId);
			} catch (\Throwable $e) {
				// ignore
			}
		}
	}
}
