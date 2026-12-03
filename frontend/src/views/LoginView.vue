<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useAsync, zodErrors } from '@/composables/useAsync'
import { loginSchema } from '@/utils/schemas'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = reactive({ nrp: '', password: '', remember: false })
const errors = ref<Record<string, string>>({})
const showPass = ref(false)
const { loading, error, run } = useAsync((nrp: string, pw: string, rem: boolean) => auth.login(nrp, pw, rem))

async function submit() {
  const parsed = loginSchema.safeParse(form)
  errors.value = parsed.success ? {} : zodErrors(parsed.error.issues)
  if (!parsed.success) return
  const user = await run(form.nrp.trim(), form.password, form.remember)
  if (!user) return
  if (user.must_change_password) return router.replace({ name: 'change-password' })
  const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') ? route.query.redirect : '/'
  router.replace(redirect)
}
</script>

<template>
  <div class="login-wrap">
    <aside class="identity">
      <div class="crest">
        <img :src="'/logo-polri.svg'" alt="Logo Polri" width="56" height="56" @error="(e) => ((e.target as HTMLImageElement).src = '/logo.svg')" />
        <div>
          <strong>SIKP Polres</strong>
          <span>Sistem Informasi Kenaikan Pangkat Personel</span>
        </div>
      </div>
      <p class="identity-foot">Bagian SDM dan TIK Polres</p>
    </aside>

    <main class="form-side">
      <form class="login-form" novalidate @submit.prevent="submit">
        <h1>Masuk</h1>
        <p class="muted lead">Gunakan NRP dan kata sandi akun SIKP Anda.</p>

        <div v-if="error" class="alert error" role="alert">{{ error }}</div>

        <div class="field">
          <label for="nrp">NRP / Username</label>
          <input id="nrp" v-model="form.nrp" autocomplete="username" inputmode="text" placeholder="Contoh: 95010234" />
          <span v-if="errors.nrp" class="err">{{ errors.nrp }}</span>
        </div>
        <div class="field">
          <label for="password">Kata sandi</label>
          <input id="password" v-model="form.password" :type="showPass ? 'text' : 'password'" autocomplete="current-password" />
          <span v-if="errors.password" class="err">{{ errors.password }}</span>
        </div>
        <div class="options">
          <label class="check"><input v-model="form.remember" type="checkbox" /> Ingat saya di perangkat ini</label>
          <label class="check"><input v-model="showPass" type="checkbox" /> Tampilkan sandi</label>
        </div>
        <button class="btn block" type="submit" :disabled="loading">{{ loading ? 'Memproses…' : 'Masuk' }}</button>
        <p class="help">Akses hanya melalui jaringan Tailscale Polres. Lupa kata sandi? Hubungi Bagian SDM atau TIK.</p>
      </form>
    </main>
  </div>
</template>

<style scoped>
.login-wrap { min-height: 100vh; display: grid; grid-template-columns: 1fr; grid-template-rows: auto 1fr; background: #fff; }

.identity { position: relative; background: var(--navy-ink); color: #fff; padding: 1.5rem 1.25rem 1.25rem; border-bottom: 3px solid var(--gold); }
.crest { display: flex; align-items: center; gap: 0.85rem; }
.crest img { object-fit: contain; width: 44px; height: 44px; flex-shrink: 0; }
.crest strong { display: block; font-size: 1.125rem; letter-spacing: -0.01em; }
.crest span { display: block; color: #c3cfe0; font-size: var(--fs-sm); }
.identity-foot { display: none; }

.form-side { display: flex; justify-content: center; padding: 2rem 1.25rem 2.5rem; }
.login-form { width: 100%; max-width: 380px; }
.login-form h1 { font-size: var(--fs-xl); margin-bottom: 0.25rem; }
.lead { font-size: var(--fs-sm); margin-bottom: 1.5rem; }
.options { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.25rem 1rem; margin: -0.25rem 0 1.25rem; }
.help { font-size: var(--fs-xs); color: var(--muted); margin: 1.25rem 0 0; padding-top: 1rem; border-top: 1px solid var(--border); }

@media (min-width: 900px) {
  .login-wrap { grid-template-columns: minmax(380px, 44%) 1fr; grid-template-rows: 1fr; }
  .identity { display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 3rem; border-bottom: 0; border-right: 3px solid var(--gold); }
  .identity .crest { flex-direction: column; gap: 1.25rem; }
  .crest img { width: 96px; height: 96px; }
  .crest strong { font-size: 1.5rem; }
  .crest span { margin-top: 0.25rem; }
  .identity-foot { display: block; position: absolute; bottom: 2rem; left: 0; right: 0; margin: 0; font-size: var(--fs-xs); color: #9fb0c8; }
  .form-side { align-items: center; padding: 3rem; }
}
</style>
