<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Connector;

use OCA\Forms\Db\Form;
use OCA\Forms\Db\Submission;

interface IFormConnector {
	/**
	 * Unique machine-readable identifier for this connector type.
	 * This value is stored in the database to look up the connector at dispatch time.
	 */
	public static function getId(): string;

	/**
	 * Human-readable display name shown in the integrations UI.
	 */
	public static function getDisplayName(): string;

	/**
	 * Called after every successful form submission for each enabled integration
	 * of this connector type.
	 *
	 * Implementations MUST NOT throw exceptions that bubble up — failures should
	 * be caught internally and logged.  A failing connector must never abort or
	 * roll back the submission.
	 *
	 * @param Form       $form       The form that was submitted
	 * @param Submission $submission The newly created submission entity
	 * @param array      $answers    Array of answer data already written to the DB
	 * @param array      $config     Decoded connector-specific config from the integration row
	 */
	public function handle(Form $form, Submission $submission, array $answers, array $config): void;

	/**
	 * Validate connector-specific config before it is persisted.
	 *
	 * @param array $config Decoded config to validate
	 * @throws \InvalidArgumentException with a descriptive message on failure
	 */
	public function validateConfig(array $config): void;
}
