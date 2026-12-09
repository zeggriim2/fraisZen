<template>
  <!-- Région toujours présente : un message qui y apparaît est annoncé (WCAG 4.1.3).
       Les attributs (marges…) vont sur le message, pour ne rien réserver quand il est vide. -->
  <div role="alert">
    <p v-if="message" v-bind="$attrs" class="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ message }}</p>
  </div>
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false })
defineProps<{ message?: string | null }>()
</script>
