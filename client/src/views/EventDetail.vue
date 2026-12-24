<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { createOrder, dateTime, getEvent, money } from '../api'
import ErrorNotice from '../components/ErrorNotice.vue'
import OrderSteps from '../components/OrderSteps.vue'
import QuantityStepper from '../components/QuantityStepper.vue'
import { rememberOrder } from '../lastOrder'
import { loadSession, session } from '../session'

const props = defineProps({ slug: { type: String, required: true } })
const router = useRouter()
const event = ref(null)
const loadError = ref('')
const submitError = ref('')
const errorBox = ref(null)
const submitting = ref(false)
const quantities = reactive({})
const buyer = reactive({ name: '', email: '' })

const limit = (type) => Math.min(type.available, type.max_per_order)
const chosen = computed(() => (event.value?.ticket_types ?? []).filter((t) => quantities[t.id] > 0))
const total = computed(() => chosen.value.reduce((sum, t) => sum + t.price * quantities[t.id], 0))
const soldOut = computed(() => event.value?.ticket_types.every((t) => !t.available))

async function load() {
  loadError.value = ''
  try {
    event.value = await getEvent(props.slug)
    document.title = `${event.value.title} | Vé Sự Kiện`
    for (const type of event.value.ticket_types) {
      quantities[type.id] = Math.min(quantities[type.id] ?? 0, limit(type))
    }
  } catch (e) {
    loadError.value = e.message
  }
}
onMounted(async () => {
  load()
  await loadSession()
  buyer.name ||= session.user?.name ?? ''
  buyer.email ||= session.user?.email ?? ''
})

async function submit() {
  submitError.value = ''
  submitting.value = true
  try {
    const order = await createOrder({
      event: props.slug,
      ...buyer,
      items: chosen.value.map((t) => ({ ticket_type_id: t.id, quantity: quantities[t.id] })),
    })
    rememberOrder(order.code)
    router.push(`/orders/${order.code}`)
  } catch (e) {
    submitError.value = e.message
    await load() // someone else may have taken the tickets: show what is really left
    await nextTick()
    errorBox.value?.scrollIntoView({ block: 'center' })
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <ErrorNotice v-if="loadError && !event" :message="loadError" :retry="load" />
  <div v-else-if="!event" class="grid gap-4" aria-busy="true" aria-label="Đang tải sự kiện">
    <div class="skeleton h-10 w-2/3"></div>
    <div class="skeleton h-64"></div>
  </div>
  <template v-else>
    <OrderSteps :current="1" />
    <h1 class="text-3xl font-bold sm:text-4xl">{{ event.title }}</h1>
    <p class="mt-3 first-letter:uppercase">{{ dateTime(event.starts_at) }}</p>
    <p class="muted">{{ event.venue }}</p>
    <p v-if="event.description" class="mt-4 max-w-prose whitespace-pre-line">{{ event.description }}</p>

    <p v-if="soldOut" class="mt-8 rounded-box bg-warning p-6 text-warning-content">
      Đã hết vé. Vé đang được người khác giữ có thể trả lại sau vài phút, bạn thử tải lại trang nhé.
    </p>
    <form v-else class="mt-8 grid items-start gap-6 pb-28 lg:grid-cols-[1fr_20rem] lg:pb-0" @submit.prevent="submit">
      <div class="grid gap-6">
        <section class="rounded-box bg-base-100 p-5 sm:p-6">
          <h2 class="text-xl font-bold">Loại vé</h2>
          <ul class="divide-y divide-base-300">
            <li v-for="type in event.ticket_types" :key="type.id" class="flex items-center justify-between gap-4 py-4 last:pb-0">
              <div>
                <p class="font-semibold">{{ type.name }}</p>
                <p>{{ money(type.price) }}</p>
                <p class="text-sm" :class="type.available > 0 && type.available <= 10 ? 'font-semibold text-error' : 'muted'">
                  {{ type.available ? `Còn ${type.available} vé, tối đa ${type.max_per_order} vé mỗi đơn` : 'Hết vé' }}
                </p>
              </div>
              <QuantityStepper v-if="type.available" v-model="quantities[type.id]" :label="type.name" :max="limit(type)" />
            </li>
          </ul>
        </section>

        <section class="grid gap-4 rounded-box bg-base-100 p-5 sm:p-6">
          <h2 class="text-xl font-bold">Người nhận vé</h2>
          <label class="grid gap-1.5">
            <span class="font-semibold">Họ tên</span>
            <input v-model.trim="buyer.name" class="input input-lg w-full text-base" required maxlength="100" autocomplete="name" />
          </label>
          <label class="grid gap-1.5">
            <span class="font-semibold">Email</span>
            <input v-model.trim="buyer.email" class="input input-lg w-full text-base" type="email" required maxlength="150" autocomplete="email" />
            <span class="muted text-sm">Vé có mã QR sẽ được gửi vào email này.</span>
          </label>
        </section>
        <div v-if="submitError" ref="errorBox"><ErrorNotice :message="submitError" /></div>
      </div>

      <aside
        class="fixed inset-x-0 bottom-0 z-10 border-t border-base-300 bg-base-100 p-4 lg:sticky lg:top-6 lg:rounded-box lg:border-0 lg:p-6"
        aria-label="Tóm tắt đơn"
      >
        <ul class="mb-4 hidden gap-2 lg:grid">
          <li v-for="type in chosen" :key="type.id" class="flex justify-between gap-3">
            <span>{{ quantities[type.id] }} × {{ type.name }}</span>
            <span class="tabular-nums">{{ money(type.price * quantities[type.id]) }}</span>
          </li>
          <li v-if="!chosen.length" class="muted">Chưa chọn vé nào.</li>
        </ul>
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 lg:block">
          <p class="lg:mb-4 lg:flex lg:items-baseline lg:justify-between">
            <span class="muted block text-sm lg:text-base">Tổng</span>
            <strong class="text-xl tabular-nums">{{ money(total) }}</strong>
          </p>
          <button class="btn btn-primary btn-lg lg:w-full" :disabled="submitting || !chosen.length">
            <span v-if="submitting" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
            {{ chosen.length ? 'Giữ vé' : 'Chọn vé' }}
          </button>
        </div>
        <p class="muted mt-3 hidden text-sm lg:block">Vé được giữ {{ event.hold_minutes }} phút để bạn thanh toán.</p>
      </aside>
    </form>
  </template>
</template>
