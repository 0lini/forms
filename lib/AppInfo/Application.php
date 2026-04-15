<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2017 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\AppInfo;

use OCA\Analytics\Datasource\DatasourceEvent;
use OCA\Forms\Capabilities;
use OCA\Forms\Connector\ConnectorRegistry;
use OCA\Forms\Connector\HttpWebhookConnector;
use OCA\Forms\FormsMigrator;
use OCA\Forms\Listener\AnalyticsDatasourceListener;
use OCA\Forms\Listener\UserDeletedListener;
use OCA\Forms\Middleware\ThrottleFormAccessMiddleware;
use OCA\Forms\Search\SearchProvider;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\User\Events\UserDeletedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'forms';

	/**
	 * Application constructor.
	 * @param array $urlParams
	 */
	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	/**
	 * Registration Logic
	 * @param IRegistrationContext $context
	 */
	public function register(IRegistrationContext $context): void {
		// Register composer autoloader
		include_once __DIR__ . '/../../vendor/autoload.php';

		$context->registerCapability(Capabilities::class);
		$context->registerEventListener(UserDeletedEvent::class, UserDeletedListener::class);
		$context->registerEventListener(DatasourceEvent::class, AnalyticsDatasourceListener::class);
		$context->registerMiddleware(ThrottleFormAccessMiddleware::class);
		$context->registerSearchProvider(SearchProvider::class);
		$context->registerUserMigrator(FormsMigrator::class);

		// Register ConnectorRegistry as a singleton so it is shared across the request
		$context->registerService(ConnectorRegistry::class, function () {
			return new ConnectorRegistry();
		});
	}

	/**
	 * Boot Logic
	 * @param IBootContext $context
	 */
	public function boot(IBootContext $context): void {
		$container = $context->getAppContainer();

		// Register built-in connectors into the registry.
		// Third-party apps can do the same in their own boot() via:
		//   $serverContainer->get(ConnectorRegistry::class)->register(new MyConnector(...));
		$registry = $container->get(ConnectorRegistry::class);
		$registry->register($container->get(HttpWebhookConnector::class));
	}
}
