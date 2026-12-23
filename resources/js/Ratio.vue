<script setup>
import { fa } from "./shared";
defineProps({ arabica: Number });
</script>
<template>
  <div class="mixShares">
    <div class="flex rounded-full overflow-hidden h-1.5 bg-[#ad5531] mb-2">
      <div class="bg-[#1e6354]" :style="{ width: arabica + '%' }"></div>
    </div>
    <div class="flex justify-between gap-1 flex-wrap">
      <span class="text-[#175344]">عربیکا {{ fa(arabica) }}٪</span
      ><span class="text-[#923f21]">روبوستا {{ fa(100 - arabica) }}٪</span>
    </div>
  </div>
</template>
<style scoped>
.mixShares {
  padding: 0.8rem clamp(0.1rem, 1vw, 1.05rem) 0;
  font-size: clamp(0.7rem, 2.7vw, 0.8rem);
  font-weight: 600;
}
</style>
