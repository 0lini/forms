<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Connector;

/**
 * Registry of all available IFormConnector implementations.
 *
 * Built-in connectors are registered during Application::boot().
 * Third-party apps can register their own connectors by getting this service
 * from the server container in their own boot() method:
 *
 *   $registry = $serverContainer->get(ConnectorRegistry::class);
 *   $registry->register(new MyCustomConnector(...));
 */
class ConnectorRegistry {
	/** @var array<string, IFormConnector> keyed by connector ID */
	private array $connectors = [];

	/**
	 * Register a connector. A later registration with the same ID overwrites the earlier one.
	 */
	public function register(IFormConnector $connector): void {
		$this->connectors[$connector::getId()] = $connector;
	}

	/**
	 * Look up a connector by its string ID (as stored in the DB).
	 * Returns null if no connector with that ID has been registered.
	 */
	public function get(string $id): ?IFormConnector {
		return $this->connectors[$id] ?? null;
	}

	/**
	 * Return all registered connectors, keyed by ID.
	 *
	 * @return array<string, IFormConnector>
	 */
	public function getAll(): array {
		return $this->connectors;
	}
}
