<script setup>
defineProps({ message: { type: String, required: true }, retry: { type: Function, default: null } })
</script>

<template>
  <div role="alert" class="flex flex-wrap items-center gap-3 rounded-box border border-error bg-base-100 p-4 text-error">
    <p class="flex-1">{{ message }}</p>
    <button v-if="retry" type="button" class="btn btn-outline btn-error btn-sm" @click="retry">Thử lại</button>
  </div>
</template>
