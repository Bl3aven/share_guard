<?php
declare(strict_types=1);

namespace OCA\ShareGuard\Listener;

use OCA\Files\Event\LoadSidebar;
use OCA\ShareGuard\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

class SidebarListener implements IEventListener {
	public function handle(Event $event): void {
		if (!($event instanceof LoadSidebar)) {
			return;
		}
		Util::addInitScript(Application::APP_ID, Application::APP_ID . '-main');
		Util::addStyle(Application::APP_ID, Application::APP_ID . '-main');
	}
}
