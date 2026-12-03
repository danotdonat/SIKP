<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { useRegisterSW } from 'virtual:pwa-register/vue'

interface BeforeInstallPromptEvent extends Event {
  prompt: () => Promise<void>
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>
}

const { needRefresh, updateServiceWorker } = useRegisterSW()
const installEvent = ref<BeforeInstallPromptEvent | null>(null)
const online = ref(navigator.onLine)

function onBeforeInstall(e: Event) {
  e.preventDefault()
  installEvent.value = e as BeforeInstallPromptEvent
}
const setOnline = () => (online.value = true)
const setOffline = () => (online.value = false)

onMounted(() => {
  window.addEventListener('beforeinstallprompt', onBeforeInstall)
  window.addEventListener('online', setOnline)
  window.addEventListener('offline', setOffline)
})
onUnmounted(() => {
  window.removeEventListener('beforeinstallprompt', onBeforeInstall)
  window.removeEventListener('online', setOnline)
  window.removeEventListener('offline', setOffline)
})

async function install() {
  if (!installEvent.value) return
  await installEvent.value.prompt()
  installEvent.value = null
}
</script>

<template>
  <div v-if="!online" class="pwa-bar offline">Anda sedang offline. Data terbaru tidak dapat dimuat sampai koneksi kembali.</div>
  <div v-else-if="needRefresh" class="pwa-bar">
    Versi baru SIKP tersedia.
    <button class="btn sm" @click="updateServiceWorker(true)">Muat ulang</button>
    <button class="btn ghost sm" style="color: #fff" @click="needRefresh = false">Nanti</button>
  </div>
  <div v-else-if="installEvent" class="pwa-bar">
    Pasang SIKP di layar utama ponsel Anda.
    <button class="btn sm" @click="install">Pasang</button>
    <button class="btn ghost sm" style="color: #fff" @click="installEvent = null">Tutup</button>
  </div>
</template>

<style scoped>
.pwa-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 70;
  background: var(--navy);
  color: #fff;
  font-size: 0.85rem;
  padding: 0.5rem 0.75rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  align-items: center;
  justify-content: center;
}
.pwa-bar .btn { background: var(--gold); color: var(--navy); min-height: 30px; }
.pwa-bar.offline { background: var(--bad); }
</style>
