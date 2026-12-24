<script setup>
import { useRouter } from 'vue-router'
import { session, signOut } from './session'

const router = useRouter()
async function leave() {
  await signOut().catch(() => {})
  if (!session.user) router.push('/')
}
</script>

<template>
  <div class="min-h-dvh bg-base-200 text-base-content">
    <header class="border-b border-base-300 bg-base-100">
      <div class="mx-auto flex min-h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
        <RouterLink to="/" class="font-display text-xl font-bold">Vé Sự Kiện</RouterLink>
        <nav v-if="session.ready" class="flex items-center gap-1" aria-label="Tài khoản">
          <template v-if="session.user">
            <RouterLink to="/my-orders" class="btn btn-ghost px-3">Vé của tôi</RouterLink>
            <button type="button" class="btn btn-ghost px-3" @click="leave">Đăng xuất</button>
          </template>
          <template v-else>
            <RouterLink to="/login" class="btn btn-ghost px-3">Đăng nhập</RouterLink>
            <RouterLink to="/register" class="btn btn-outline px-3">Đăng ký</RouterLink>
          </template>
        </nav>
      </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12"><RouterView /></main>
  </div>
</template>
