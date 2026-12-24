<script setup>
defineProps({ current: { type: Number, required: true } })
const steps = ['Chọn vé', 'Thanh toán', 'Nhận vé']
</script>

<template>
  <ol class="steps mb-8 w-full max-w-md text-sm" aria-label="Các bước mua vé">
    <li
      v-for="(step, i) in steps"
      :key="step"
      class="step"
      :class="{ 'step-primary': i + 1 <= current }"
      :aria-current="i + 1 === current ? 'step' : undefined"
    >
      {{ step }}
    </li>
  </ol>
</template>
