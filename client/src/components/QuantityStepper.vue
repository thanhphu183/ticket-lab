<script setup>
const props = defineProps({ label: { type: String, required: true }, max: { type: Number, required: true } })
const quantity = defineModel({ type: Number, required: true })
const change = (by) => (quantity.value = Math.min(props.max, Math.max(0, quantity.value + by)))
</script>

<template>
  <div class="flex items-center gap-1" role="group" :aria-label="`Số lượng vé ${label}`">
    <button type="button" class="btn btn-square btn-outline size-11 text-xl" :disabled="quantity <= 0" :aria-label="`Bớt một vé ${label}`" @click="change(-1)">−</button>
    <output class="w-9 text-center text-lg font-semibold tabular-nums" aria-live="polite">{{ quantity }}</output>
    <button type="button" class="btn btn-square btn-outline size-11 text-xl" :disabled="quantity >= max" :aria-label="`Thêm một vé ${label}`" @click="change(1)">+</button>
  </div>
</template>
