<script setup>
import { onMounted, ref } from 'vue'
import { day, getEvents, getOrder, money, month, time } from '../api'
import ErrorNotice from '../components/ErrorNotice.vue'
import { forgetOrder, lastOrder } from '../lastOrder'

const events = ref(null)
const error = ref('')
const pendingOrder = ref(null)

async function load() {
  error.value = ''
  try {
    events.value = await getEvents()
  } catch (e) {
    error.value = e.message
  }
}

async function findPendingOrder() {
  const code = lastOrder()
  if (!code) return
  try {
    const order = await getOrder(code)
    if (order.status === 'pending' && new Date(order.expires_at) > new Date()) pendingOrder.value = order
    else forgetOrder()
  } catch {
    // Only a reminder: the page works without it.
  }
}

onMounted(() => {
  document.title = 'Vé Sự Kiện'
  load()
  findPendingOrder()
})
</script>

<template>
  <div v-if="pendingOrder" class="mb-8 flex flex-wrap items-center gap-3 rounded-box bg-warning p-4 text-warning-content">
    <p class="flex-1">Bạn đang giữ vé <strong>{{ pendingOrder.event.title }}</strong> đến {{ time(pendingOrder.expires_at) }}.</p>
    <RouterLink :to="`/orders/${pendingOrder.code}`" class="btn btn-neutral btn-sm">Thanh toán tiếp</RouterLink>
  </div>

  <h1 class="mb-6 text-3xl font-bold sm:text-4xl">Sự kiện sắp diễn ra</h1>

  <ErrorNotice v-if="error" :message="error" :retry="load" />
  <div v-else-if="!events" class="grid gap-4 md:grid-cols-2" aria-busy="true" aria-label="Đang tải sự kiện">
    <div v-for="n in 4" :key="n" class="skeleton h-36"></div>
  </div>
  <p v-else-if="!events.length" class="rounded-box bg-base-100 p-8 text-center">Hiện chưa có sự kiện nào mở bán. Bạn quay lại sau nhé.</p>
  <ul v-else class="grid gap-4 md:grid-cols-2">
    <li v-for="event in events" :key="event.slug">
      <RouterLink
        :to="`/events/${event.slug}`"
        class="ticket group h-full min-h-36 focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-primary"
      >
        <div class="ticket-stub">
          <span class="font-display text-4xl leading-none font-bold">{{ day(event.starts_at) }}</span>
          <span class="mt-1 text-sm">{{ month(event.starts_at) }}</span>
        </div>
        <div class="flex flex-col p-5">
          <h2 class="text-xl leading-snug font-bold group-hover:text-primary">{{ event.title }}</h2>
          <p class="muted mt-1 text-sm">{{ time(event.starts_at) }}, {{ event.venue }}</p>
          <p class="mt-auto pt-3 font-semibold">
            {{ event.price_from === null ? 'Sắp mở bán' : `Từ ${money(event.price_from)}` }}
          </p>
        </div>
      </RouterLink>
    </li>
  </ul>
</template>
