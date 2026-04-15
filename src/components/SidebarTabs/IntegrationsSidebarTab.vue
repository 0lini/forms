<!--
  - SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<template>
	<div class="sidebar-tabs__content">
		<NcNoteCard
			v-if="locked"
			type="info"
			:heading="t('forms', 'Form is locked')"
			:text="t('forms', 'Integrations cannot be modified while the form is locked.')" />

		<NcEmptyContent
			v-if="!isLoading && integrations.length === 0"
			:name="t('forms', 'No integrations yet')"
			:description="
				t(
					'forms',
					'Add an integration to automatically send submission data to external services.',
				)
			">
			<template #icon>
				<IconWebhook />
			</template>
		</NcEmptyContent>

		<ul v-if="integrations.length > 0" class="integrations-list">
			<li v-for="integration in integrations" :key="integration.id">
				<IntegrationRow
					:integration="integration"
					:connectors="connectors"
					:locked="locked"
					@toggle="onToggle"
					@edit="onEdit"
					@delete="onDelete" />
			</li>
		</ul>

		<NcButton
			class="integrations-add-button"
			:disabled="locked"
			wide
			@click="openAddDialog">
			<template #icon>
				<IconPlus :size="20" />
			</template>
			{{ t('forms', 'Add integration') }}
		</NcButton>

		<IntegrationDialog
			v-if="dialogOpen"
			:integration="editingIntegration"
			:connectors="connectors"
			@save="onSave"
			@close="closeDialog" />
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { generateOcsUrl } from '@nextcloud/router'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import IconPlus from 'vue-material-design-icons/Plus.vue'
import IconWebhook from 'vue-material-design-icons/Webhook.vue'
import logger from '../../utils/Logger.js'
import OcsResponse2Data from '../../utils/OcsResponse2Data.js'
import IntegrationDialog from './IntegrationDialog.vue'
import IntegrationRow from './IntegrationRow.vue'

export default {
	name: 'IntegrationsSidebarTab',

	components: {
		IconPlus,
		IconWebhook,
		IntegrationDialog,
		IntegrationRow,
		NcButton,
		NcEmptyContent,
		NcNoteCard,
	},

	props: {
		form: {
			type: Object,
			required: true,
		},
		locked: {
			type: Boolean,
			default: false,
		},
	},

	data() {
		return {
			integrations: [],
			connectors: [],
			isLoading: true,
			dialogOpen: false,
			/** @type {object|null} */
			editingIntegration: null,
		}
	},

	async created() {
		await Promise.all([this.fetchIntegrations(), this.fetchConnectors()])
		this.isLoading = false
	},

	methods: {
		async fetchIntegrations() {
			try {
				const response = await axios.get(
					generateOcsUrl('apps/forms/api/v3/forms/{id}/integrations', {
						id: this.form.id,
					}),
				)
				this.integrations = OcsResponse2Data(response)
			} catch (error) {
				logger.error('Error fetching integrations', { error })
				showError(t('forms', 'Could not load integrations'))
			}
		},

		async fetchConnectors() {
			try {
				const response = await axios.get(
					generateOcsUrl(
						'apps/forms/api/v3/forms/{id}/integrations/connectors',
						{
							id: this.form.id,
						},
					),
				)
				this.connectors = OcsResponse2Data(response)
			} catch (error) {
				logger.error('Error fetching connectors', { error })
			}
		},

		openAddDialog() {
			this.editingIntegration = null
			this.dialogOpen = true
		},

		onEdit(integration) {
			this.editingIntegration = integration
			this.dialogOpen = true
		},

		closeDialog() {
			this.dialogOpen = false
			this.editingIntegration = null
		},

		async onSave(payload) {
			this.closeDialog()

			if (this.editingIntegration === null) {
				// Add mode
				await this.createIntegration(payload)
			} else {
				// Edit mode
				await this.updateIntegration(this.editingIntegration.id, {
					config: payload.config,
				})
			}
		},

		async createIntegration(payload) {
			try {
				const response = await axios.post(
					generateOcsUrl('apps/forms/api/v3/forms/{id}/integrations', {
						id: this.form.id,
					}),
					payload,
				)
				const created = OcsResponse2Data(response)
				this.integrations.push(created)
				showSuccess(t('forms', 'Integration added'))
			} catch (error) {
				logger.error('Error creating integration', { error })
				showError(
					error?.response?.data?.ocs?.meta?.message
						?? t('forms', 'Could not add integration'),
				)
			}
		},

		async updateIntegration(integrationId, keyValuePairs) {
			try {
				await axios.patch(
					generateOcsUrl(
						'apps/forms/api/v3/forms/{formId}/integrations/{integrationId}',
						{
							formId: this.form.id,
							integrationId,
						},
					),
					{ keyValuePairs },
				)
				// Refresh list to reflect updated state
				await this.fetchIntegrations()
			} catch (error) {
				logger.error('Error updating integration', { error })
				showError(
					error?.response?.data?.ocs?.meta?.message
						?? t('forms', 'Could not update integration'),
				)
			}
		},

		async onToggle(integration) {
			await this.updateIntegration(integration.id, {
				enabled: !integration.enabled,
			})
		},

		async onDelete(integration) {
			try {
				await axios.delete(
					generateOcsUrl(
						'apps/forms/api/v3/forms/{formId}/integrations/{integrationId}',
						{
							formId: this.form.id,
							integrationId: integration.id,
						},
					),
				)
				this.integrations = this.integrations.filter(
					(i) => i.id !== integration.id,
				)
				showSuccess(t('forms', 'Integration deleted'))
			} catch (error) {
				logger.error('Error deleting integration', { error })
				showError(t('forms', 'Could not delete integration'))
			}
		},
	},
}
</script>

<style lang="scss" scoped>
.integrations-list {
	list-style: none;
	padding: 0;
	margin-block-end: 8px;
}

.integrations-add-button {
	margin-block-start: 8px;
}
</style>
