<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { dateTime, getMyOrders, money } from '../api'
import ErrorNotice from '../components/ErrorNotice.vue'

const router = useRouter()
const orders = ref(null)
const error = ref('')
const labels = { pending: 'Chờ thanh toán', paid: 'Đã thanh toán', expired: 'Hết hạn', refund_needed: 'Chờ hoàn tiền' }
const colors = { pending: 'badge-warning', paid: 'badge-success', expired: 'badge-outline', refund_needed: 'badge-error' }

async function load() {
  error.value = ''
  try {
    orders.value = await getMyOrders()
  } catch (e) {
    if (e.status === 401) router.replace('/login?next=/my-orders')
    else error.value = e.message
  }
}
onMounted(() => {
  document.title = 'Vé của tôi | Vé Sự Kiện'
  load()
})
</script>

<template>
  <h1 class="mb-6 text-3xl font-bold sm:text-4xl">Vé của tôi</h1>
  <ErrorNotice v-if="error" :message="error" :retry="load" />
  <div v-else-if="!orders" class="skeleton h-40" aria-busy="true" aria-label="Đang tải đơn hàng"></div>
  <div v-else-if="!orders.length" class="rounded-box bg-base-100 p-8 text-center">
    <p>Bạn chưa mua vé nào bằng tài khoản này.</p>
    <RouterLink to="/" class="btn btn-primary mt-4">Xem sự kiện</RouterLink>
  </div>
  <ul v-else class="divide-y divide-base-300 rounded-box bg-base-100">
    <li v-for="order in orders" :key="order.code">
      <RouterLink :to="`/orders/${order.code}`" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 p-5 hover:text-primary">
        <span>
          <strong class="block">{{ order.event.title }}</strong>
          <span class="muted text-sm">{{ dateTime(order.event.starts_at) }}</span>
        </span>
        <span class="flex items-center gap-3">
          <span class="tabular-nums">{{ money(order.total) }}</span>
          <span class="badge" :class="colors[order.status]">{{ labels[order.status] }}</span>
        </span>
      </RouterLink>
    </li>
  </ul>
</template>
