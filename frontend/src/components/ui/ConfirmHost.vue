<template>
  <ConfirmModal
    v-if="pending"
    :title="pending.title"
    :message="pending.message"
    :confirm-label="pending.confirmLabel"
    :cancel-label="pending.cancelLabel"
    :variant="pending.variant ?? 'danger'"
    icon
    @confirm="settle(true)"
    @cancel="settle(false)"
  />
</template>

<script setup lang="ts">
import ConfirmModal from './ConfirmModal.vue'
import { useConfirm } from '@/composables/useConfirm'

const { pending, settle } = useConfirm()
</script>
