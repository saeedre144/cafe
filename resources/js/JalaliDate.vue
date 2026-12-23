<script setup>
import { computed, ref } from "vue";
import { jalaaliMonthLength, toGregorian } from "jalaali-js";
import { CalendarDays, ChevronRight, ChevronLeft } from "lucide-vue-next";
import { fa, digits } from "./shared";
import { jalali, gregorian } from "./campaignDates";
defineProps({ label: String });
const value = defineModel({ required: true });
const months =
  "فروردین اردیبهشت خرداد تیر مرداد شهریور مهر آبان آذر دی بهمن اسفند".split(
    " ",
  );
const open = ref(false),
  cursor = ref(0);
const year = computed(() => Math.floor(cursor.value / 12));
const month = computed(() => (cursor.value % 12) + 1);
const offset = computed(() => {
  const { gy, gm, gd } = toGregorian(year.value, month.value, 1);
  return (new Date(Date.UTC(gy, gm - 1, gd)).getUTCDay() + 1) % 7;
});
const normalized = computed(() => {
  try {
    return jalali(gregorian(digits(value.value)));
  } catch {
    return "";
  }
});
function toggle() {
  open.value = !open.value;
  const [y, m] = (normalized.value || jalali(window.store.today))
    .split("/")
    .map(Number);
  cursor.value = y * 12 + m - 1;
}
const dayText = (d) =>
  [
    year.value,
    String(month.value).padStart(2, "0"),
    String(d).padStart(2, "0"),
  ].join("/");
</script>
<template>
  <div class="min-w-0">
    <label :for="'date-' + label">تاریخ {{ label }}</label>
    <div class="relative">
      <input
        required
        :id="'date-' + label"
        dir="ltr"
        placeholder="1405/10/01"
        v-model="value"
        style="padding-right: 36px"
        @keydown.esc="open = false"
      />
      <button
        type="button"
        class="absolute inset-y-0 right-1 px-1 text-emerald-900"
        :aria-label="'تقویم ' + label"
        :aria-expanded="open"
        @click="toggle"
      >
        <CalendarDays :size="19" />
      </button>
    </div>
    <section
      v-if="open"
      class="picker rounded-xl border border-stone-200 p-2 mt-2 bg-white"
      @keydown.esc="open = false"
    >
      <div class="flex justify-between items-center py-1">
        <button
          type="button"
          aria-label="ماه قبل"
          :disabled="cursor === 1300 * 12"
          @click="cursor--"
        >
          <ChevronRight />
        </button>
        <b
          >{{ months[month - 1] }}
          {{ year.toLocaleString("fa-IR", { useGrouping: false }) }}</b
        >
        <button
          type="button"
          aria-label="ماه بعد"
          :disabled="cursor === 1601 * 12 - 1"
          @click="cursor++"
        >
          <ChevronLeft />
        </button>
      </div>
      <div class="grid grid-cols-7 text-center text-sm gap-y-1">
        <small
          v-for="name in ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']"
          :key="name"
          class="text-stone-500"
          >{{ name }}</small
        >
        <span v-for="i in offset" :key="'off' + i"></span>
        <button
          type="button"
          class="rounded-lg py-2 hover:bg-stone-100"
          v-for="day in jalaaliMonthLength(year, month)"
          :key="day"
          :aria-pressed="normalized === dayText(day)"
          @click="
            value = dayText(day);
            open = false;
          "
        >
          {{ fa(day) }}
        </button>
      </div>
    </section>
  </div>
</template>
<style scoped>
.picker {
  width: min(310px, calc(100vw - 90px));
}
.picker [aria-pressed="true"] {
  background: #145348;
  color: white;
}
</style>
