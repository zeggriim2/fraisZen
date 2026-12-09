<template>
  <Teleport to="body">
    <div class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[100] flex flex-col gap-2 items-center pointer-events-none w-[calc(100vw-2rem)] max-w-sm">
      <!-- Deux régions toujours présentes : les messages qui y apparaissent sont annoncés (WCAG 4.1.3).
           Erreurs : assertive ; confirmations et informations : polite. -->
      <div v-for="region in regions" :key="region.politeness" :role="region.role" :aria-live="region.politeness" class="flex flex-col gap-2 items-center w-full">
        <TransitionGroup
          enter-active-class="transition duration-300 ease-out"
          enter-from-class="opacity-0 translate-y-2 scale-95"
          enter-to-class="opacity-100 translate-y-0 scale-100"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="opacity-100 translate-y-0 scale-100"
          leave-to-class="opacity-0 translate-y-2 scale-95"
        >
          <div
            v-for="toast in region.toasts"
            :key="toast.id"
            :class="[
              'flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg text-sm font-medium pointer-events-auto w-full sm:w-auto sm:min-w-[200px]',
              toast.variant === 'success' && 'bg-gray-900 text-white',
              toast.variant === 'error'   && 'bg-red-600 text-white',
              toast.variant === 'info'    && 'bg-indigo-600 text-white',
            ]"
          >
            <span aria-hidden="true" class="text-base leading-none">{{ glyph[toast.variant] }}</span>
            <span class="flex-1">{{ toast.message }}</span>
            <button
              v-if="toast.action"
              type="button"
              class="toast-action"
              @click="runAction(toast.id)"
            >{{ toast.action.label }}</button>
          </div>
        </TransitionGroup>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useToast } from '@/composables/useToast'

const { toasts, runAction } = useToast()

const glyph = { success: '✓', error: '✕', info: 'ℹ' } as const

const regions = computed(() => [
  { role: 'alert', politeness: 'assertive' as const, toasts: toasts.value.filter(t => t.variant === 'error') },
  { role: 'status', politeness: 'polite' as const, toasts: toasts.value.filter(t => t.variant !== 'error') },
])
</script>
