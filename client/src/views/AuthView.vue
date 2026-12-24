<script setup>
import { computed, reactive, ref, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ErrorNotice from '../components/ErrorNotice.vue'
import { signIn, signUp } from '../session'

const props = defineProps({ mode: { type: String, required: true } })
const route = useRoute()
const router = useRouter()
const form = reactive({ name: '', email: '', password: '' })
const showPassword = ref(false)
const error = ref('')
const busy = ref(false)

const isRegister = computed(() => props.mode === 'register')
const title = computed(() => (isRegister.value ? 'Tạo tài khoản' : 'Đăng nhập'))
watchEffect(() => {
  document.title = `${title.value} | Vé Sự Kiện`
  error.value = ''
})

// Only paths inside this site, so a crafted link cannot send people elsewhere.
const next = computed(() => {
  const target = route.query.next
  return typeof target === 'string' && /^\/(?![/\\])/.test(target) ? target : '/'
})

async function submit() {
  error.value = ''
  busy.value = true
  try {
    await (isRegister.value ? signUp(form) : signIn({ email: form.email, password: form.password }))
    router.replace(next.value)
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-md">
    <h1 class="text-3xl font-bold sm:text-4xl">{{ title }}</h1>
    <p class="muted mt-3">
      {{ isRegister ? 'Lưu vé ở một chỗ và mua nhanh hơn lần sau.' : 'Xem lại vé đã mua của bạn.' }}
    </p>
    <form class="mt-8 grid gap-5 rounded-box bg-base-100 p-5 sm:p-6" @submit.prevent="submit">
      <label v-if="isRegister" class="grid gap-1.5">
        <span class="font-semibold">Họ tên</span>
        <input v-model.trim="form.name" class="input input-lg w-full text-base" required maxlength="100" autocomplete="name" />
      </label>
      <label class="grid gap-1.5">
        <span class="font-semibold">Email</span>
        <input v-model.trim="form.email" class="input input-lg w-full text-base" type="email" required maxlength="150" autocomplete="username" />
      </label>
      <div class="grid gap-1.5">
        <label for="password" class="font-semibold">Mật khẩu</label>
        <input
          id="password"
          v-model="form.password"
          class="input input-lg w-full text-base"
          :type="showPassword ? 'text' : 'password'"
          required
          :minlength="isRegister ? 8 : undefined"
          maxlength="72"
          :autocomplete="isRegister ? 'new-password' : 'current-password'"
          :aria-describedby="isRegister ? 'password-hint' : undefined"
        />
        <span v-if="isRegister" id="password-hint" class="muted text-sm">Ít nhất 8 ký tự.</span>
        <label class="mt-1 flex w-fit cursor-pointer items-center gap-2 py-1">
          <input v-model="showPassword" type="checkbox" class="checkbox checkbox-sm" /> Hiện mật khẩu
        </label>
      </div>
      <ErrorNotice v-if="error" :message="error" />
      <button class="btn btn-primary btn-lg w-full" :disabled="busy">
        <span v-if="busy" class="loading loading-spinner loading-sm" aria-hidden="true"></span>{{ title }}
      </button>
    </form>
    <p class="mt-6 text-center">
      {{ isRegister ? 'Đã có tài khoản?' : 'Chưa có tài khoản?' }}
      <RouterLink :to="{ path: isRegister ? '/login' : '/register', query: route.query }" class="link link-primary font-semibold">
        {{ isRegister ? 'Đăng nhập' : 'Đăng ký' }}
      </RouterLink>
    </p>
  </div>
</template>
