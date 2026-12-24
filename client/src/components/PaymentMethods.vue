<script setup>
const method = defineModel({ type: String, required: true })
const options = [
  { value: 'VNPAYQR', name: 'Quét mã QR', hint: 'Mở app ngân hàng hoặc ví VNPAY rồi quét', icon: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2' },
  { value: 'VNBANK', name: 'Thẻ ATM, tài khoản ngân hàng', hint: 'Các ngân hàng trong nước', icon: 'M3 10l9-6 9 6zM5 10v8M10 10v8M14 10v8M19 10v8M3 20h18' },
  { value: 'INTCARD', name: 'Thẻ quốc tế', hint: 'Visa, Mastercard, JCB', icon: 'M3 6h18v12H3zM3 10h18M7 15h3' },
]
</script>

<template>
  <fieldset>
    <legend class="mb-3 font-display text-xl font-bold">Cách thanh toán</legend>
    <div class="grid gap-3">
      <label
        v-for="option in options"
        :key="option.value"
        class="flex cursor-pointer items-center gap-4 rounded-box border-2 bg-base-100 p-4 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary"
        :class="method === option.value ? 'border-primary' : 'border-transparent hover:border-base-300'"
      >
        <span class="grid size-11 shrink-0 place-content-center rounded-field bg-secondary text-secondary-content">
          <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="option.icon" /></svg>
        </span>
        <span class="flex-1">
          <span class="block font-semibold">{{ option.name }}</span>
          <span class="muted block text-sm">{{ option.hint }}</span>
        </span>
        <input v-model="method" type="radio" name="method" class="radio radio-primary" :value="option.value" />
      </label>
    </div>
  </fieldset>
</template>
