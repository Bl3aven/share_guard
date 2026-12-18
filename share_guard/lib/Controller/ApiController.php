<?php
declare(strict_types=1);

namespace OCA\ShareGuard\Controller;

use OCA\ShareGuard\Db\GuardMapper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\Share\Exceptions\ShareNotFound;
use OCP\Share\IManager;
use OCP\Share\IShare;

class ApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private GuardMapper $mapper,
		private IManager $shareManager,
	) {
		parent::__construct($appName, $request);
	}

	private function shareByToken(string $token): ?IShare {
		try {
			$share = $this->shareManager->getShareByToken($token);
		} catch (ShareNotFound $e) {
			return null;
		}
		if ($share->getShareType() !== IShare::TYPE_LINK) {
			return null;
		}
		return $share;
	}

	private function stateArray(int $shareId, ?array $state, ?bool $enabled = null, ?int $max = null): array {
		return [
			'enabled' => $state['enabled'] ?? $enabled ?? false,
			'attempts' => $state['attempts'] ?? 0,
			'max' => $state['max'] ?? $max ?? GuardMapper::DEFAULT_MAX,
		];
	}

	#[NoAdminRequired]
	public function get(string $token): JSONResponse {
		$share = $this->shareByToken($token);
		if ($share === null) {
			return new JSONResponse(['error' => 'not found'], 404);
		}
		return new JSONResponse($this->stateArray((int)$share->getId(), $this->mapper->getState((int)$share->getId())));
	}

	#[NoAdminRequired]
	public function set(string $token, $enabled = false, $max = null): JSONResponse {
		$share = $this->shareByToken($token);
		if ($share === null) {
			return new JSONResponse(['error' => 'not found'], 404);
		}
		$enabledBool = filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
		$maxInt = null;
		if ($max !== null && $max !== '') {
			$maxInt = (int)$max;
			if ($maxInt < 1) {
				$maxInt = 1;
			} elseif ($maxInt > 1000) {
				$maxInt = 1000;
			}
		}
		$state = $this->mapper->setEnabled((int)$share->getId(), $token, $enabledBool, $maxInt);
		return new JSONResponse($this->stateArray((int)$share->getId(), $state, $enabledBool, $maxInt));
	}
}
