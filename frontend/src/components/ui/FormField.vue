<template>
  <div :class="$attrs.class">
    <label :for="id" :class="labelClass">
      {{ label }}<span v-if="required" aria-hidden="true"> *</span><span v-if="optional" class="font-normal text-gray-500"> (facultatif)</span>
    </label>
    <slot :id="id" :describedBy="describedBy" :invalid="!!error" />
    <p v-if="hint" :id="hintId" class="mt-1 text-xs text-gray-500">{{ hint }}</p>
    <p v-if="error" :id="errorId" class="mt-1 text-xs text-red-600">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
// Libellé, champ, aide et erreur reliés (WCAG 1.3.1, 3.3.2) : le slot reçoit
// `id` à poser sur le champ et `describedBy` pour `aria-describedby`.
import { computed, useId } from 'vue'

defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<{
  label: string
  hint?: string
  error?: string
  optional?: boolean
  /** Affiche un astérisque visuel ; poser aussi `required` sur le champ. */
  required?: boolean
  labelClass?: string
  fieldId?: string
}>(), {
  labelClass: 'block text-sm font-medium text-gray-700 mb-1',
})

const generatedId = useId()
const id = computed(() => props.fieldId ?? generatedId)
const hintId = computed(() => `${id.value}-aide`)
const errorId = computed(() => `${id.value}-erreur`)
const describedBy = computed(() => [props.hint ? hintId.value : '', props.error ? errorId.value : ''].filter(Boolean).join(' ') || undefined)
</script>
