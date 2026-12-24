<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { dateTime, getOrder, money, payOrder } from '../api'
import ErrorNotice from '../components/ErrorNotice.vue'
import OrderSteps from '../components/OrderSteps.vue'
import PaymentMethods from '../components/PaymentMethods.vue'

const props = defineProps({ code: { type: String, required: true } })
const route = useRoute()
const order = ref(null)
const loadError = ref('')
const payError = ref('')
const paying = ref(false)
const method = ref('VNPAYQR')
const now = ref(Date.now())
let clock
let poll

// Only a hint for the message. Whether the order is paid always comes from the API.
const returnCode = computed(() => route.query.vnp_ResponseCode)

const secondsLeft = computed(() =>
  order.value ? Math.max(0, Math.floor((new Date(order.value.expires_at) - now.value) / 1000)) : 0,
)
const countdown = computed(
  () => `${Math.floor(secondsLeft.value / 60)}:${String(secondsLeft.value % 60).padStart(2, '0')}`,
)
const state = computed(() => {
  if (order.value.status !== 'pending') return order.value.status
  if (returnCode.value === '00') return 'confirming'
  return secondsLeft.value ? 'pending' : 'expired'
})

async function refresh() {
  try {
    order.value = await getOrder(props.code)
    loadError.value = ''
    document.title = `${order.value.event.title} | Vé Sự Kiện`
    if (order.value.status !== 'pending') clearInterval(poll)
  } catch (e) {
    loadError.value = e.status === 404 ? 'Không tìm thấy đơn hàng này. Kiểm tra lại đường dẫn nhé.' : e.message
    if (e.status === 404) clearInterval(poll)
  }
}

async function pay() {
  payError.value = ''
  paying.value = true
  try {
    window.location.href = await payOrder(props.code, method.value)
  } catch (e) {
    payError.value = e.message
    paying.value = false
    refresh()
  }
}

// Coming back with the browser's Back button restores the page with the spinner still on.
const onPageShow = () => (paying.value = false)

onMounted(() => {
  refresh()
  clock = setInterval(() => (now.value = Date.now()), 1000)
  poll = setInterval(refresh, 3000)
  window.addEventListener('pageshow', onPageShow)
})
onUnmounted(() => {
  clearInterval(clock)
  clearInterval(poll)
  window.removeEventListener('pageshow', onPageShow)
})
</script>

<template>
  <template v-if="loadError && !order">
    <h1 class="mb-6 text-3xl font-bold">Chưa mở được đơn hàng</h1>
    <ErrorNotice :message="loadError" :retry="refresh" />
    <RouterLink to="/" class="btn btn-outline mt-6">Xem sự kiện</RouterLink>
  </template>
  <div v-else-if="!order" class="skeleton h-72" aria-busy="true" aria-label="Đang tải đơn hàng"></div>
  <div v-else class="mx-auto max-w-2xl">
    <OrderSteps :current="state === 'paid' ? 3 : 2" />

    <div aria-live="polite">
      <template v-if="state === 'paid'">
        <h1 class="text-3xl font-bold sm:text-4xl">Vé của bạn đã sẵn sàng</h1>
        <p class="mt-3">Đưa mã QR này ở cổng vào. Vé cũng đã được gửi tới email của bạn.</p>
      </template>
      <template v-else-if="state === 'confirming'">
        <h1 class="text-3xl font-bold sm:text-4xl">Đang xác nhận thanh toán</h1>
        <p class="mt-3 flex items-center gap-3">
          <span class="loading loading-spinner" aria-hidden="true"></span>
          Thường mất vài giây. Trang này tự cập nhật, bạn không cần trả tiền lại.
        </p>
      </template>
      <template v-else-if="state === 'refund_needed'">
        <h1 class="text-3xl font-bold sm:text-4xl">Đơn này sẽ được hoàn tiền</h1>
        <p class="mt-3">Tiền đến sau khi hết giờ giữ vé và vé đã bán hết. Bạn giữ lại mã đơn bên dưới để đối chiếu.</p>
      </template>
      <template v-else-if="state === 'expired'">
        <h1 class="text-3xl font-bold sm:text-4xl">Đã hết giờ giữ vé</h1>
        <p class="mt-3">Nếu còn vé, bạn đặt lại được ngay. Nếu bạn đã bị trừ tiền, giữ lại mã đơn bên dưới để đối chiếu.</p>
      </template>
      <h1 v-else class="text-3xl font-bold sm:text-4xl">Hoàn tất thanh toán</h1>
    </div>
    <p v-if="state === 'pending'" class="mt-3" :class="{ 'font-semibold text-error': secondsLeft < 60 }">
      Vé được giữ cho bạn thêm <strong class="tabular-nums">{{ countdown }}</strong>
    </p>

    <p v-if="state === 'pending' && returnCode" role="alert" class="mt-6 rounded-box bg-warning p-4 text-warning-content">
      Lần thanh toán vừa rồi chưa thành công. Vé vẫn được giữ, bạn thử lại nhé.
    </p>

    <ul v-if="state === 'paid'" class="mt-8 grid gap-4">
      <li v-for="ticket in order.tickets" :key="ticket.code" class="ticket [--stub:9.5rem]">
        <div class="ticket-stub p-3">
          <img :src="ticket.qr" width="128" height="128" class="rounded bg-white" :alt="`Mã QR vé ${ticket.type}`" />
        </div>
        <div class="p-5">
          <p class="font-display text-xl font-bold">{{ order.event.title }}</p>
          <p class="mt-1 font-semibold">{{ ticket.type }}</p>
          <p class="muted mt-2 font-mono text-xs break-all">{{ ticket.code }}</p>
        </div>
      </li>
    </ul>

    <section class="mt-8 rounded-box bg-base-100 p-5 sm:p-6">
      <h2 class="text-xl font-bold">{{ order.event.title }}</h2>
      <p class="muted mt-1 first-letter:uppercase">{{ dateTime(order.event.starts_at) }}, {{ order.event.venue }}</p>
      <ul class="mt-4 grid gap-2 border-t border-base-300 pt-4">
        <li v-for="item in order.items" :key="item.name" class="flex justify-between gap-3">
          <span>{{ item.quantity }} × {{ item.name }}</span>
          <span class="tabular-nums">{{ money(item.unit_price * item.quantity) }}</span>
        </li>
      </ul>
      <p class="mt-4 flex items-baseline justify-between border-t border-base-300 pt-4">
        <span>Tổng</span><strong class="text-2xl tabular-nums">{{ money(order.total) }}</strong>
      </p>
      <p class="muted mt-4 text-sm">Mã đơn <span class="font-mono break-all">{{ order.code }}</span></p>
    </section>

    <template v-if="state === 'pending'">
      <PaymentMethods v-model="method" class="mt-6" />
      <button class="btn btn-primary btn-lg mt-6 w-full" :disabled="paying" @click="pay">
        <span v-if="paying" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
        Thanh toán {{ money(order.total) }}
      </button>
      <p class="muted mt-3 text-center text-sm">Bạn sẽ được chuyển sang cổng VNPAY để hoàn tất.</p>
      <div v-if="payError" class="mt-4"><ErrorNotice :message="payError" /></div>
    </template>
    <RouterLink v-else-if="state === 'expired'" :to="`/events/${order.event.slug}`" class="btn btn-primary btn-lg mt-6 w-full">
      Đặt lại vé
    </RouterLink>
    <RouterLink v-else-if="state !== 'confirming'" to="/" class="btn btn-outline mt-6">Xem sự kiện khác</RouterLink>
  </div>
</template>
