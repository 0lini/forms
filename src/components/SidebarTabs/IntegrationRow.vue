<!--
  - SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<template>
	<div class="integration-row">
		<span class="integration-row__name">{{ displayName }}</span>
		<NcCheckboxRadioSwitch
			class="integration-row__toggle"
			type="switch"
			:modelValue="integration.enabled"
			:disabled="locked"
			@update:modelValue="$emit('toggle', integration)" />
		<NcActions>
			<NcActionButton :disabled="locked" @click="$emit('edit', integration)">
				<template #icon>
					<IconPencil :size="20" />
				</template>
				{{ t('forms', 'Edit') }}
			</NcActionButton>
			<NcActionButton @click="$emit('delete', integration)">
				<template #icon>
					<IconDelete :size="20" />
				</template>
				{{ t('forms', 'Delete') }}
			</NcActionButton>
		</NcActions>
	</div>
</template>

<script>
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcActions from '@nextcloud/vue/components/NcActions'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import IconDelete from 'vue-material-design-icons/TrashCanOutline.vue'
import IconPencil from 'vue-material-design-icons/PencilOutline.vue'

export default {
	name: 'IntegrationRow',

	components: {
		IconDelete,
		IconPencil,
		NcActionButton,
		NcActions,
		NcCheckboxRadioSwitch,
	},

	props: {
		integration: {
			type: Object,
			required: true,
		},
		connectors: {
			type: Array,
			default: () => [],
		},
		locked: {
			type: Boolean,
			default: false,
		},
	},

	emits: ['toggle', 'edit', 'delete'],

	computed: {
		displayName() {
			const found = this.connectors.find(
				(c) => c.id === this.integration.connectorClass,
			)
			if (found) {
				return found.displayName
			}
			// Fall back to the raw connector ID if not in registry
			return this.integration.connectorClass
		},
	},
}
</script>

<style lang="scss" scoped>
.integration-row {
	display: flex;
	align-items: center;
	gap: 8px;
	padding-block: 4px;

	&__name {
		flex: 1;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	&__toggle {
		flex-shrink: 0;
	}
}
</style>
