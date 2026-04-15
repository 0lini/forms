<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Connector;

use OCA\Forms\Db\Form;
use OCA\Forms\Db\Submission;
use OCP\Http\Client\IClientService;
use Psr\Log\LoggerInterface;

/**
 * Built-in connector that sends form submission data as an HTTP POST request
 * to a user-configured URL.
 *
 * Config fields:
 *   - url    (string, required) — destination URL
 *   - secret (string, optional) — if set, an X-Forms-Signature header is added
 *                                  containing "sha256=<hmac-sha256(payload, secret)>"
 */
class HttpWebhookConnector implements IFormConnector {
	public function __construct(
		private IClientService $clientService,
		private LoggerInterface $logger,
	) {
	}

	public static function getId(): string {
		return 'http_webhook';
	}

	public static function getDisplayName(): string {
		return 'HTTP Webhook';
	}

	public function handle(Form $form, Submission $submission, array $answers, array $config): void {
		$url = $config['url'] ?? '';
		$secret = $config['secret'] ?? '';

		$payload = json_encode([
			'event' => 'form.submitted',
			'form' => $form->read(),
			'submission' => $submission->read(),
			'answers' => $answers,
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

		$headers = ['Content-Type' => 'application/json'];
		if ($secret !== '') {
			$headers['X-Forms-Signature'] = 'sha256=' . hash_hmac('sha256', $payload, $secret);
		}

		try {
			$client = $this->clientService->newClient();
			$client->post($url, [
				'body' => $payload,
				'headers' => $headers,
				'timeout' => 10,
				'connect_timeout' => 5,
			]);
		} catch (\Exception $e) {
			// Log but never bubble up — a failing webhook must not break the submission
			$this->logger->warning(
				'HttpWebhookConnector failed to deliver to {url}: {message}',
				['url' => $url, 'message' => $e->getMessage()]
			);
		}
	}

	public function validateConfig(array $config): void {
		if (empty($config['url'])) {
			throw new \InvalidArgumentException('Webhook URL is required');
		}
		if (!filter_var($config['url'], FILTER_VALIDATE_URL)) {
			throw new \InvalidArgumentException('Webhook URL is not a valid URL');
		}
		// Only allow http/https schemes
		$scheme = strtolower(parse_url($config['url'], PHP_URL_SCHEME) ?? '');
		if (!in_array($scheme, ['http', 'https'], true)) {
			throw new \InvalidArgumentException('Webhook URL must use http or https');
		}
	}
}
