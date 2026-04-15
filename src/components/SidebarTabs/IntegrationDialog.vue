<!--
  - SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<template>
	<NcDialog
		v-model:open="open"
		:name="isEditMode ? t('forms', 'Edit integration') : t('forms', 'Add integration')"
		outTransition
		@close="$emit('close')">
		<template #default>
			<div class="integration-dialog__content">
				<!-- Connector type selector (only in add mode) -->
				<div v-if="!isEditMode" class="integration-dialog__field">
					<label class="integration-dialog__label">
						{{ t('forms', 'Connector type') }}
					</label>
					<NcSelect
						v-model="selectedConnector"
						:options="connectorOptions"
						:placeholder="t('forms', 'Select a connector')"
						label="displayName"
						track-by="id" />
				</div>
				<p v-else class="integration-dialog__connector-name">
					{{ connectorDisplayName }}
				</p>

				<!-- Config fields for http_webhook -->
				<template v-if="activeConnectorId === 'http_webhook'">
					<div class="integration-dialog__field">
						<NcTextField
							v-model="config.url"
							:label="t('forms', 'Webhook URL')"
							:placeholder="t('forms', 'https://example.com/webhook')"
							type="url"
							required />
					</div>
					<div class="integration-dialog__field">
						<NcTextField
							v-model="config.secret"
							:label="t('forms', 'HMAC Secret (optional)')"
							:placeholder="t('forms', 'Leave empty to skip signature header')"
							type="password" />
						<p class="integration-dialog__hint">
							{{
								t(
									'forms',
									'If set, an X-Forms-Signature header with a sha256 HMAC of the payload is added to each request.',
								)
							}}
						</p>
					</div>
				</template>

				<!-- Fallback for unknown connector types -->
				<template v-else-if="activeConnectorId && activeConnectorId !== 'http_webhook'">
					<NcNoteCard type="info">
						{{
							t(
								'forms',
								'This connector type does not have a configuration UI. Please configure it via the API.',
							)
						}}
					</NcNoteCard>
				</template>
			</div>
		</template>

		<template #actions>
			<NcButton variant="tertiary" @click="$emit('close')">
				{{ t('forms', 'Cancel') }}
			</NcButton>
			<NcButton
				:disabled="!canSave"
				variant="primary"
				@click="onSave">
				{{ t('forms', 'Save') }}
			</NcButton>
		</template>
	</NcDialog>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'

export default {
	name: 'IntegrationDialog',

	components: {
		NcButton,
		NcDialog,
		NcNoteCard,
		NcSelect,
		NcTextField,
	},

	props: {
		/** The integration to edit (null = add mode) */
		integration: {
			type: Object,
			default: null,
		},
		/** List of available connector descriptors {id, displayName} */
		connectors: {
			type: Array,
			required: true,
		},
	},

	emits: ['save', 'close'],

	data() {
		return {
			open: true,
			selectedConnector: null,
			config: {
				url: '',
				secret: '',
			},
		}
	},

	computed: {
		isEditMode() {
			return this.integration !== null
		},

		connectorOptions() {
			return this.connectors.map((c) => ({ id: c.id, displayName: c.displayName }))
		},

		activeConnectorId() {
			if (this.isEditMode) {
				return this.integration.connectorClass
			}
			return this.selectedConnector?.id ?? null
		},

		connectorDisplayName() {
			const found = this.connectors.find((c) => c.id === this.activeConnectorId)
			return found?.displayName ?? this.activeConnectorId
		},

		canSave() {
			if (!this.activeConnectorId) {
				return false
			}
			if (this.activeConnectorId === 'http_webhook') {
				return (this.config.url ?? '').trim().length > 0
			}
			return true
		},
	},

	created() {
		if (this.isEditMode) {
			// Pre-populate config from existing integration
			this.config = Object.assign(
				{ url: '', secret: '' },
				this.integration.config ?? {},
			)
		}
	},

	methods: {
		onSave() {
			if (this.isEditMode) {
				this.$emit('save', {
					config: { ...this.config },
				})
			} else {
				this.$emit('save', {
					connectorClass: this.activeConnectorId,
					config: { ...this.config },
				})
			}
		},
	},
}
</script>

<style lang="scss" scoped>
.integration-dialog {
	&__content {
		display: flex;
		flex-direction: column;
		gap: 12px;
		padding-block: 8px;
	}

	&__field {
		display: flex;
		flex-direction: column;
		gap: 4px;
	}

	&__label {
		font-weight: bold;
		font-size: 13px;
	}

	&__hint {
		color: var(--color-text-maxcontrast);
		font-size: 12px;
		margin: 0;
	}

	&__connector-name {
		font-weight: bold;
		color: var(--color-text-maxcontrast);
		font-size: 13px;
		margin: 0;
	}
}
</style>
