<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version050400Date20260415000000 extends SimpleMigrationStep {

	/**
	 * @param IOutput $output
	 * @param Closure $schemaClosure The `\Closure` returns a `ISchemaWrapper`
	 * @param array $options
	 * @return null|ISchemaWrapper
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('forms_v2_form_integrations')) {
			$table = $schema->createTable('forms_v2_form_integrations');

			$table->addColumn('id', Types::INTEGER, [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('form_id', Types::INTEGER, [
				'notnull' => true,
				'comment' => 'ID of the form this integration belongs to',
			]);
			$table->addColumn('connector_class', Types::STRING, [
				'notnull' => true,
				'length' => 256,
				'comment' => 'Registered connector ID, e.g. http_webhook',
			]);
			$table->addColumn('config_json', Types::TEXT, [
				'notnull' => true,
				'default' => '{}',
				'comment' => 'JSON-encoded connector-specific configuration',
			]);
			$table->addColumn('enabled', Types::BOOLEAN, [
				'notnull' => true,
				'default' => true,
				'comment' => 'Whether this integration fires on submission',
			]);
			$table->addColumn('created', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
				'comment' => 'Unix timestamp of creation',
			]);

			$table->setPrimaryKey(['id'], 'forms_integrations_pk');
			$table->addIndex(['form_id'], 'forms_integrations_form');
		}

		return $schema;
	}
}
