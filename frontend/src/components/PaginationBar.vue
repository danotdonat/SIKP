<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { computed } from 'vue'
import type { ApiMeta } from '@/api/http'

const props = defineProps<{ meta?: ApiMeta | null }>()
const emit = defineEmits<{ change: [page: number] }>()
const page = computed(() => props.meta?.page ?? 1)
const pages = computed(() => props.meta?.total_pages ?? props.meta?.last_page ?? 1)
</script>

<template>
  <div v-if="meta && pages > 1" class="pagination">
    <button class="btn secondary sm" :disabled="page <= 1" @click="emit('change', page - 1)"><ChevronLeft :size="16" /> Sebelumnya</button>
    <span>Hal. {{ page }} / {{ pages }} · {{ meta.total }} data</span>
    <button class="btn secondary sm" :disabled="page >= pages" @click="emit('change', page + 1)">Berikutnya <ChevronRight :size="16" /></button>
  </div>
  <div v-else-if="meta" class="pagination"><span>{{ meta.total ?? 0 }} data</span></div>
</template>
