<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Db;

use OCA\Forms\ResponseDefinitions;
use OCP\AppFramework\Db\Entity;

/**
 * @psalm-import-type FormsIntegration from ResponseDefinitions
 * @method int    getId()
 * @method int    getFormId()
 * @method void   setFormId(int $value)
 * @method string getConnectorClass()
 * @method void   setConnectorClass(string $value)
 * @method string getConfigJson()
 * @method void   setConfigJson(string $value)
 * @method bool   getEnabled()
 * @method void   setEnabled(bool $value)
 * @method int    getCreated()
 * @method void   setCreated(int $value)
 */
class FormIntegration extends Entity {
	/** @var int */
	protected $formId;
	/** @var string */
	protected $connectorClass;
	/** @var string */
	protected $configJson;
	/** @var bool */
	protected $enabled;
	/** @var int */
	protected $created;

	public function __construct() {
		$this->addType('formId', 'integer');
		$this->addType('enabled', 'boolean');
		$this->addType('created', 'integer');
	}

	/**
	 * Decode and return the connector config as an array.
	 *
	 * @return array<string, mixed>
	 */
	public function getConfig(): array {
		return json_decode($this->configJson ?? '{}', true) ?? [];
	}

	/**
	 * Encode and store the connector config.
	 *
	 * @param array<string, mixed> $config
	 */
	public function setConfig(array $config): void {
		$this->setConfigJson(json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	}

	/**
	 * @return FormsIntegration
	 */
	public function read(): array {
		return [
			'id' => $this->getId(),
			'formId' => $this->getFormId(),
			'connectorClass' => $this->getConnectorClass(),
			'config' => $this->getConfig(),
			'enabled' => (bool)$this->getEnabled(),
			'created' => $this->getCreated(),
		];
	}
}
