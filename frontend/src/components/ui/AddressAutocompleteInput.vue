<template>
  <!-- Combobox à liste (modèle APG « combobox with listbox popup ») : flèches pour parcourir,
       Entrée pour choisir, Échap pour fermer la liste sans fermer la fenêtre qui l'entoure. -->
  <div class="relative">
    <input
      v-bind="$attrs"
      :value="modelValue"
      :placeholder="placeholder"
      type="text"
      role="combobox"
      autocomplete="off"
      aria-autocomplete="list"
      :aria-expanded="expanded"
      :aria-controls="listId"
      :aria-activedescendant="activeIndex >= 0 ? optionId(activeIndex) : undefined"
      class="w-full rounded-lg border-gray-300 shadow-sm text-sm"
      @input="onInput"
      @blur="onBlur"
      @keydown="onKeydown"
    />
    <ul
      v-show="expanded"
      :id="listId"
      role="listbox"
      :aria-label="listLabel"
      class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-48 overflow-y-auto"
    >
      <li
        v-for="(s, index) in suggestions"
        :id="optionId(index)"
        :key="s.label"
        role="option"
        :aria-selected="index === activeIndex"
        :class="['px-3 py-2 text-sm text-gray-800 border-b border-gray-100 last:border-0 truncate cursor-pointer', index === activeIndex ? 'bg-indigo-50' : 'hover:bg-indigo-50']"
        @mousedown.prevent="select(s)"
      >
        {{ s.label }}
      </li>
    </ul>
    <span class="sr-only" role="status">{{ statusMessage }}</span>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue'
import { useAddressAutocomplete } from '@/composables/useAddressAutocomplete'
import type { AddressSuggestion } from '@/composables/useAddressAutocomplete'

defineOptions({ inheritAttrs: false })

const props = defineProps<{ modelValue: string; placeholder?: string; listLabel?: string }>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
  'select': [suggestion: AddressSuggestion]
}>()

const { suggestions, search, reset } = useAddressAutocomplete()
const open = ref(false)
const activeIndex = ref(-1)
const listId = useId()
const listLabel = computed(() => props.listLabel ?? 'Adresses proposées')

const expanded = computed(() => open.value && suggestions.value.length > 0)
const statusMessage = computed(() => {
  if (!expanded.value) return ''
  const n = suggestions.value.length
  return `${n} adresse${n > 1 ? 's' : ''} proposée${n > 1 ? 's' : ''}, flèches haut et bas pour parcourir.`
})

watch(suggestions, () => { activeIndex.value = -1 })

function optionId(index: number) {
  return `${listId}-option-${index}`
}

function onInput(e: Event) {
  const val = (e.target as HTMLInputElement).value
  emit('update:modelValue', val)
  search(val)
  open.value = true
}

function select(s: AddressSuggestion) {
  emit('update:modelValue', s.label)
  emit('select', s)
  close()
}

function close() {
  reset()
  open.value = false
  activeIndex.value = -1
}

function onKeydown(e: KeyboardEvent) {
  const count = suggestions.value.length
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    if (!count) return
    e.preventDefault()
    open.value = true
    const step = e.key === 'ArrowDown' ? 1 : -1
    activeIndex.value = activeIndex.value < 0
      ? (step === 1 ? 0 : count - 1)
      : (activeIndex.value + step + count) % count
    document.getElementById(optionId(activeIndex.value))?.scrollIntoView({ block: 'nearest' })
  } else if (e.key === 'Enter' && expanded.value && activeIndex.value >= 0) {
    // Choisit l'adresse au lieu de soumettre le formulaire.
    e.preventDefault()
    select(suggestions.value[activeIndex.value])
  } else if (e.key === 'Escape' && expanded.value) {
    // Ferme seulement la liste : preventDefault indique à BaseModal de rester ouverte.
    e.preventDefault()
    open.value = false
    activeIndex.value = -1
  }
}

function onBlur() {
  // Le clic sur une option utilise mousedown.prevent : le champ garde le focus.
  open.value = false
  activeIndex.value = -1
}
</script>
