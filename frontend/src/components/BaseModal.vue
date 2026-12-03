<script setup lang="ts">
import { X } from 'lucide-vue-next'
defineProps<{ title: string }>()
const emit = defineEmits<{ close: [] }>()
</script>

<template>
  <Teleport to="body">
    <div class="modal-backdrop" @click.self="emit('close')">
      <div class="modal" role="dialog" aria-modal="true" :aria-label="title">
        <div class="modal-head">
          <h2>{{ title }}</h2>
          <button class="btn ghost icon" type="button" aria-label="Tutup" @click="emit('close')"><X :size="20" /></button>
        </div>
        <slot />
      </div>
    </div>
  </Teleport>
</template>
