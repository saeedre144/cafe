<script setup>
import JalaliDate from "./JalaliDate.vue";
import { ref } from "vue";
import { api, alertBox, price, fa, digits } from "./shared";
import { jalali, gregorian } from "./campaignDates";
import { Plus, Pencil, Trash2 } from "lucide-vue-next";
defineProps({ rows: Array });
const emit = defineEmits(["refresh"]);
const form = ref(),
  busy = ref(false);
const periods = { starts: "شروع", ends: "پایان" };
function edit(row) {
  const today = window.store.today;
  const f = row
    ? { ...row, active: !!row.active }
    : {
        name: "",
        minimum: 0,
        percent: 10,
        active: false,
        starts: today + " 00:00",
        ends: today + " 23:59",
      };
  for (const k in periods) {
    f[k + "Time"] = f[k].slice(11, 16);
    f[k] = jalali(f[k]);
  }
  form.value = f;
}
async function submit(row, remove = false) {
  if (busy.value) return;
  if (remove && !(await alertBox("کمپین حذف شود؟", "warning", true))) return;
  busy.value = true;
  try {
    const payload = { ...row };
    if (row === form.value) {
      for (const k in periods)
        payload[k] = gregorian(digits(row[k])) + " " + row[k + "Time"];
      if (payload.ends <= payload.starts)
        throw Error("زمان پایان باید بعد از شروع باشد.");
    } else for (const k in periods) payload[k] = row[k].slice(0, 16);
    await api(
      "/manage/campaigns" + (row.id ? "/" + row.id : ""),
      payload,
      remove ? "DELETE" : "POST",
    );
    form.value = null;
    emit("refresh");
    alertBox(remove ? "کمپین حذف شد" : "تغییرات ذخیره شد");
  } catch (e) {
    await alertBox(e.message, "error");
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <div class="grid gap-4">
    <section class="panel">
      <p class="text-sm leading-7">
        مبنای محاسبه، جمع کالاها پس از تخفیف محصول و بدون هزینه ارسال است. از
        بین کمپین‌های هم‌زمان فقط بالاترین درصد واجد شرایط اعمال می‌شود.
      </p>
      <button v-if="!form" class="btn mt-4" @click="edit()">
        <Plus />کمپین جدید
      </button>
      <form v-else @submit.prevent="submit(form)" class="form mt-5">
        <label
          >نام کمپین<input
            required
            maxlength="120"
            placeholder="مثلاً جشنواره یلدا"
            v-model="form.name"
        /></label>
        <div class="grid sm:grid-cols-2 gap-3">
          <label
            >درصد تخفیف<input
              required
              type="number"
              min="1"
              max="100"
              v-model.number="form.percent"
          /></label>
          <label
            >حداقل سبد خرید (تومان)<input
              required
              type="number"
              min="0"
              max="1000000000000"
              v-model.number="form.minimum"
          /></label>
        </div>
        <small
          >تاریخ شمسی و ساعت تهران • تخفیف در لحظه پایان متوقف می‌شود.</small
        >
        <div
          v-for="(label, k) in periods"
          :key="k"
          class="grid grid-cols-[minmax(0,1fr)_minmax(0,0.8fr)] gap-3"
        >
          <JalaliDate :label="label" v-model="form[k]" />
          <label
            >ساعت {{ label
            }}<input required dir="ltr" type="time" v-model="form[k + 'Time']"
          /></label>
        </div>
        <label><input type="checkbox" v-model="form.active" /> فعال باشد</label>
        <div class="flex gap-3">
          <button class="btn" :disabled="busy">ذخیره کمپین</button
          ><button type="button" class="soft" @click="form = null">
            انصراف
          </button>
        </div>
      </form>
    </section>
    <article
      v-for="r in rows"
      :key="r.id"
      class="panel flex justify-between items-center flex-wrap gap-4"
    >
      <div>
        <h3>{{ r.name }} · {{ fa(r.percent) }}٪</h3>
        <p class="my-2">حداقل خرید {{ price(r.minimum) }}</p>
        <small v-for="(label, k) in periods" :key="k" class="block"
          >{{ label }} ·
          <bdi dir="ltr"
            >{{ jalali(r[k]) }} {{ r[k].slice(11, 16) }}</bdi
          ></small
        >
      </div>
      <div class="flex items-center gap-3">
        <button
          class="soft"
          :class="{ '!bg-emerald-800 !text-white': r.active }"
          role="switch"
          :aria-checked="!!r.active"
          :disabled="busy || !!form"
          @click="submit({ ...r, active: !r.active })"
        >
          {{ r.active ? "فعال" : "غیرفعال" }}
        </button>
        <button aria-label="ویرایش" :disabled="busy || !!form" @click="edit(r)">
          <Pencil :size="19" />
        </button>
        <button
          class="text-red-700"
          aria-label="حذف"
          :disabled="busy || !!form"
          @click="submit(r, true)"
        >
          <Trash2 :size="19" />
        </button>
      </div>
    </article>
  </div>
</template>
