<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Controller;

use OCA\Forms\Connector\ConnectorRegistry;
use OCA\Forms\Db\FormIntegration;
use OCA\Forms\Db\FormIntegrationMapper;
use OCA\Forms\Exception\NoSuchFormException;
use OCA\Forms\ResponseDefinitions;
use OCA\Forms\Service\FormsService;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\IMapperException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\CORS;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * @psalm-import-type FormsIntegration from ResponseDefinitions
 * @psalm-import-type FormsConnectorInfo from ResponseDefinitions
 */
class IntegrationApiController extends OCSController {
	private IUser $currentUser;

	public function __construct(
		string $appName,
		IRequest $request,
		IUserSession $userSession,
		private FormIntegrationMapper $integrationMapper,
		private ConnectorRegistry $connectorRegistry,
		private FormsService $formsService,
		private LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
		$this->currentUser = $userSession->getUser();
	}

	/**
	 * List all integrations for a form
	 *
	 * @param int $formId The form ID
	 * @return DataResponse<Http::STATUS_OK, list<FormsIntegration>, array{}>
	 * @throws NoSuchFormException if the form is not found or the user is not the owner
	 *
	 * 200: Array of integrations
	 */
	#[CORS()]
	#[NoAdminRequired()]
	#[ApiRoute(verb: 'GET', url: '/api/v3/forms/{formId}/integrations')]
	public function getIntegrations(int $formId): DataResponse {
		$this->logger->debug('Getting integrations for form {formId}', ['formId' => $formId]);

		$this->formsService->getFormIfAllowed($formId);

		$integrations = $this->integrationMapper->findByForm($formId);

		return new DataResponse(array_map(fn (FormIntegration $i) => $i->read(), $integrations));
	}

	/**
	 * List all registered connector types available for use
	 *
	 * @param int $formId The form ID (used to verify ownership)
	 * @return DataResponse<Http::STATUS_OK, list<FormsConnectorInfo>, array{}>
	 * @throws NoSuchFormException if the form is not found or the user is not the owner
	 *
	 * 200: Array of available connector descriptors
	 */
	#[CORS()]
	#[NoAdminRequired()]
	#[ApiRoute(verb: 'GET', url: '/api/v3/forms/{formId}/integrations/connectors')]
	public function getConnectors(int $formId): DataResponse {
		$this->logger->debug('Getting available connectors for form {formId}', ['formId' => $formId]);

		$this->formsService->getFormIfAllowed($formId);

		$result = [];
		foreach ($this->connectorRegistry->getAll() as $connector) {
			$result[] = [
				'id' => $connector::getId(),
				'displayName' => $connector::getDisplayName(),
			];
		}

		return new DataResponse($result);
	}

	/**
	 * Create a new integration for a form
	 *
	 * @param int    $formId         The form ID
	 * @param string $connectorClass The registered connector ID (e.g. "http_webhook")
	 * @param array  $config         Connector-specific config object
	 * @return DataResponse<Http::STATUS_CREATED, FormsIntegration, array{}>
	 * @throws NoSuchFormException   if the form is not found or the user is not the owner
	 * @throws OCSBadRequestException if the connector ID is unknown or the config is invalid
	 *
	 * 201: The created integration
	 */
	#[CORS()]
	#[NoAdminRequired()]
	#[ApiRoute(verb: 'POST', url: '/api/v3/forms/{formId}/integrations')]
	public function newIntegration(int $formId, string $connectorClass, array $config = []): DataResponse {
		$this->logger->debug('Creating integration for form {formId}, connector {connector}', [
			'formId' => $formId,
			'connector' => $connectorClass,
		]);

		$this->formsService->getFormIfAllowed($formId);

		$connector = $this->connectorRegistry->get($connectorClass);
		if ($connector === null) {
			throw new OCSBadRequestException('Unknown connector: ' . $connectorClass);
		}

		try {
			$connector->validateConfig($config);
		} catch (\InvalidArgumentException $e) {
			throw new OCSBadRequestException($e->getMessage());
		}

		$integration = new FormIntegration();
		$integration->setFormId($formId);
		$integration->setConnectorClass($connectorClass);
		$integration->setConfig($config);
		$integration->setEnabled(true);
		$integration->setCreated(time());

		$integration = $this->integrationMapper->insert($integration);

		return new DataResponse($integration->read(), Http::STATUS_CREATED);
	}

	/**
	 * Update an existing integration
	 *
	 * Accepted keys in $keyValuePairs: `enabled` (bool), `config` (array).
	 *
	 * @param int   $formId        The form ID
	 * @param int   $integrationId The integration ID
	 * @param array $keyValuePairs Key-value pairs to update
	 * @return DataResponse<Http::STATUS_OK, int, array{}>
	 * @throws NoSuchFormException   if the form is not found or the user is not the owner
	 * @throws OCSNotFoundException  if the integration is not found or does not belong to the form
	 * @throws OCSBadRequestException if the updated config is invalid
	 *
	 * 200: The updated integration ID
	 */
	#[CORS()]
	#[NoAdminRequired()]
	#[ApiRoute(verb: 'PATCH', url: '/api/v3/forms/{formId}/integrations/{integrationId}')]
	public function updateIntegration(int $formId, int $integrationId, array $keyValuePairs = []): DataResponse {
		$this->logger->debug('Updating integration {integrationId} for form {formId}', [
			'formId' => $formId,
			'integrationId' => $integrationId,
		]);

		$this->formsService->getFormIfAllowed($formId);

		try {
			$integration = $this->integrationMapper->findById($integrationId);
		} catch (IMapperException $e) {
			throw new OCSNotFoundException('Integration not found');
		}

		if ($integration->getFormId() !== $formId) {
			throw new OCSNotFoundException('Integration does not belong to this form');
		}

		foreach ($keyValuePairs as $key => $value) {
			switch ($key) {
				case 'enabled':
					$integration->setEnabled((bool)$value);
					break;
				case 'config':
					$connector = $this->connectorRegistry->get($integration->getConnectorClass());
					if ($connector !== null) {
						try {
							$connector->validateConfig((array)$value);
						} catch (\InvalidArgumentException $e) {
							throw new OCSBadRequestException($e->getMessage());
						}
					}
					$integration->setConfig((array)$value);
					break;
				default:
					$this->logger->warning('Unknown key {key} in integration update, ignoring', ['key' => $key]);
			}
		}

		$this->integrationMapper->update($integration);

		return new DataResponse($integrationId);
	}

	/**
	 * Delete an integration
	 *
	 * @param int $formId        The form ID
	 * @param int $integrationId The integration ID
	 * @return DataResponse<Http::STATUS_OK, int, array{}>
	 * @throws NoSuchFormException  if the form is not found or the user is not the owner
	 * @throws OCSNotFoundException if the integration is not found or does not belong to the form
	 *
	 * 200: The deleted integration ID
	 */
	#[CORS()]
	#[NoAdminRequired()]
	#[ApiRoute(verb: 'DELETE', url: '/api/v3/forms/{formId}/integrations/{integrationId}')]
	public function deleteIntegration(int $formId, int $integrationId): DataResponse {
		$this->logger->debug('Deleting integration {integrationId} for form {formId}', [
			'formId' => $formId,
			'integrationId' => $integrationId,
		]);

		$this->formsService->getFormIfAllowed($formId);

		try {
			$integration = $this->integrationMapper->findById($integrationId);
		} catch (IMapperException $e) {
			throw new OCSNotFoundException('Integration not found');
		}

		if ($integration->getFormId() !== $formId) {
			throw new OCSNotFoundException('Integration does not belong to this form');
		}

		$this->integrationMapper->delete($integration);

		return new DataResponse($integrationId);
	}
}
