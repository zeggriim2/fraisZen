<script setup lang="ts">
// Boutons de l'accueil vers l'application (/pricing, /register…).
// VitePress préfixerait ces liens par la base `/aide/` et les ouvrirait dans son
// propre routeur : on les rend en liens bruts, avec `target="_self"` pour que le
// routeur les laisse au navigateur. `internal: true` garde un lien du guide.
import { computed } from 'vue'
import { useData, withBase } from 'vitepress'

interface AppAction {
  text: string
  href: string
  theme?: 'brand' | 'alt'
  internal?: boolean
}

const { frontmatter } = useData()
const actions = computed(() => (frontmatter.value.appActions ?? []) as AppAction[])
</script>

<template>
  <div v-if="actions.length" class="app-actions">
    <a
      v-for="action in actions"
      :key="action.href"
      :class="['app-action', action.theme ?? 'brand']"
      :href="action.internal ? withBase(action.href) : action.href"
      :target="action.internal ? undefined : '_self'"
    >{{ action.text }}</a>
  </div>
</template>
