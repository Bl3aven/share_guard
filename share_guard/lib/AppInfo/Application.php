<?php
declare(strict_types=1);

namespace OCA\ShareGuard\AppInfo;

use OCA\Files\Event\LoadSidebar;
use OCA\Files_Sharing\Event\ShareLinkAccessedEvent;
use OCA\ShareGuard\Listener\ShareAuthListener;
use OCA\ShareGuard\Listener\SidebarListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'share_guard';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(ShareLinkAccessedEvent::class, ShareAuthListener::class);
		$context->registerEventListener(LoadSidebar::class, SidebarListener::class);
	}

	public function boot(IBootContext $context): void {
	}
}
