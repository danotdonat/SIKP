<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { authService } from '@/api/authService'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { useAsync, zodErrors } from '@/composables/useAsync'
import { changePasswordSchema } from '@/utils/schemas'

const props = defineProps<{ embedded?: boolean }>()
const auth = useAuthStore()
const toast = useToastStore()
const router = useRouter()
const form = reactive({ current_password: '', new_password: '', new_password_confirmation: '' })
const errors = ref<Record<string, string>>({})
const { loading, error, fieldErrors, run } = useAsync(authService.changePassword)

async function submit() {
  const parsed = changePasswordSchema.safeParse(form)
  errors.value = parsed.success ? {} : zodErrors(parsed.error.issues)
  if (!parsed.success) return
  const res = await run({ ...form })
  if (!res) return
  auth.markPasswordChanged()
  toast.success('Kata sandi berhasil diperbarui.')
  Object.assign(form, { current_password: '', new_password: '', new_password_confirmation: '' })
  if (!props.embedded) router.replace('/')
}

async function logout() {
  await auth.logout()
  router.replace({ name: 'login' })
}
</script>

<template>
  <div :class="embedded ? '' : 'cp-wrap'">
    <form class="card" :class="{ 'cp-card': !embedded }" novalidate @submit.prevent="submit">
      <h2>Ganti Kata Sandi</h2>
      <p v-if="auth.user?.must_change_password" class="alert warn">
        Demi keamanan, Anda wajib mengganti kata sandi awal sebelum menggunakan SIKP.
      </p>
      <div v-if="error" class="alert error">{{ error }}</div>
      <div class="field">
        <label for="cur">Kata sandi saat ini</label>
        <input id="cur" v-model="form.current_password" type="password" autocomplete="current-password" />
        <span v-if="errors.current_password || fieldErrors.current_password" class="err">{{ errors.current_password || fieldErrors.current_password }}</span>
      </div>
      <div class="field">
        <label for="new">Kata sandi baru</label>
        <input id="new" v-model="form.new_password" type="password" autocomplete="new-password" />
        <span class="hint">Minimal 12 karakter, kombinasi huruf besar, huruf kecil, dan angka.</span>
        <span v-if="errors.new_password || fieldErrors.new_password" class="err">{{ errors.new_password || fieldErrors.new_password }}</span>
      </div>
      <div class="field">
        <label for="conf">Ulangi kata sandi baru</label>
        <input id="conf" v-model="form.new_password_confirmation" type="password" autocomplete="new-password" />
        <span v-if="errors.new_password_confirmation" class="err">{{ errors.new_password_confirmation }}</span>
      </div>
      <div class="form-actions">
        <button class="btn" type="submit" :disabled="loading">{{ loading ? 'Menyimpan…' : 'Simpan Kata Sandi' }}</button>
        <button v-if="!embedded" class="btn secondary" type="button" @click="logout">Keluar</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.cp-wrap { min-height: 100vh; display: grid; place-items: center; padding: 1rem; border-top: 3px solid var(--gold); }
.cp-card { width: 100%; max-width: 440px; }
</style>
