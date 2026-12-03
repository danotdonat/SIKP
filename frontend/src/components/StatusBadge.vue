<script setup lang="ts">
import { computed } from 'vue'
import { labelStatus, statusTone } from '@/utils/format'

const props = defineProps<{ status?: string | null; label?: string }>()
const tone = computed(() => statusTone(props.status))
</script>

<template>
  <span class="badge" :class="tone">{{ label ?? labelStatus(status) }}</span>
</template>
