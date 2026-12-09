<template>
  <nav class="admin-section-nav" aria-label="Sections de l’administration">
    <RouterLink v-for="item in items" :key="item.to" :to="item.to" :class="{ active: isActive(item.to) }" :aria-current="isActive(item.to) ? 'page' : undefined">
      <AppIcon :name="item.icon" aria-hidden="true" />{{ item.label }}
    </RouterLink>
  </nav>
</template>
<script setup lang="ts">
import { useRoute } from 'vue-router'
import AppIcon from './AppIcon.vue'
const route = useRoute()
const items = [
  { to: '/admin/dashboard', label: 'Vue d’ensemble', icon: 'chart' },
  { to: '/admin/users', label: 'Utilisateurs', icon: 'users' },
  { to: '/admin/fiscal-config', label: 'Fiscalité', icon: 'settings' },
  { to: '/admin/bareme-kilometrique', label: 'Barèmes km', icon: 'car' },
]
// La fiche d'un utilisateur (/admin/users/:id) garde « Utilisateurs » comme section courante.
const isActive = (to: string) => route.path === to || route.path.startsWith(to + '/')
</script>
