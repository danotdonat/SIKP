<script setup lang="ts">
import { computed } from 'vue'
import type { StatusUsulan } from '@/api/types'
import { STATUS_USULAN_LABEL, USULAN_STEPS } from '@/utils/format'

const props = defineProps<{ status: StatusUsulan }>()

// PERLU_PERBAIKAN dikembalikan ke tahap "Diajukan" (personel memperbaiki lalu mengajukan ulang),
// sedangkan DITOLAK menandai tahap terakhir yang dicapai sebagai gagal.
const position = computed(() => {
  if (props.status === 'PERLU_PERBAIKAN') return USULAN_STEPS.indexOf('DIAJUKAN')
  if (props.status === 'DITOLAK') return -1
  return USULAN_STEPS.indexOf(props.status)
})

function stepClass(i: number) {
  if (props.status === 'DITOLAK') return 'failed'
  if (i < position.value) return 'done'
  if (i === position.value) return props.status === 'SELESAI' ? 'done' : 'current'
  return ''
}
</script>

<template>
  <div>
    <ol class="tracker">
      <li v-for="(s, i) in USULAN_STEPS" :key="s" class="step" :class="stepClass(i)" :aria-current="stepClass(i) === 'current' ? 'step' : undefined">
        {{ STATUS_USULAN_LABEL[s].replace(' (SK Terbit)', '').replace(' ke Polda', '') }}
      </li>
    </ol>
    <p v-if="status === 'PERLU_PERBAIKAN'" class="alert warn" style="margin: 1rem 0 0">
      Berkas dikembalikan SDM untuk diperbaiki. Perbarui dokumen lalu ajukan ulang.
    </p>
    <p v-if="status === 'DITOLAK'" class="alert error" style="margin: 1rem 0 0">Usulan ditolak.</p>
  </div>
</template>
