<script setup>
const grind = defineModel({ default: "whole" });
</script>
<template>
  <div
    class="grid gap-3 [grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr))]"
  >
    <label
      >آماده‌سازی قهوه
      <select
        :value="grind === 'whole' ? 'whole' : 'ground'"
        @change="grind = $event.target.value === 'whole' ? 'whole' : 'home'"
      >
        <option value="whole">دانه کامل</option>
        <option value="ground">آسیاب شود</option>
      </select></label
    >
    <label v-if="grind !== 'whole'"
      >نوع آسیاب
      <select v-model="grind">
        <option value="home">دستگاه اسپرسوی خانگی</option>
        <option value="moka">موکاپات</option>
      </select></label
    >
  </div>
</template>
