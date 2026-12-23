<script setup>
import { pages } from "./routes";
import { ask, paused, inquire, sellable } from "./sales";

import { ref, computed } from "vue";
import {
  grinding,
  products,
  cart,
  persist,
  amount,
  price,
  fa,
  api,
  alertBox,
  unit,
  digits,
  uid,
  cover,
} from "./shared";
import { Trash2 } from "lucide-vue-next";
const form = ref({ key: uid() }),
  busy = ref(false),
  code = ref("");
const rows = computed(() =>
  cart.value.map((l) => ({ ...l, p: products.find((p) => p.id === l.id) })),
);
const blocked = computed(
  () =>
    paused ||
    rows.value.some((l) => !sellable(l.p) || ask(l.p) || l.qty > l.p.stock),
);
const subtotal = computed(() =>
  rows.value.reduce((s, l) => s + (l.p ? amount(l.p, l.qty) : 0), 0),
);
const campaigns = ref(null);
const campaign = computed(() =>
  campaigns.value?.find((c) => c.minimum <= subtotal.value),
);
const saving = computed(() =>
  Math.round((subtotal.value * (campaign.value?.percent || 0)) / 100),
);
const total = computed(() => subtotal.value - saving.value);
async function loadOffers() {
  try {
    campaigns.value = await api("/campaigns");
  } catch {
    campaigns.value = null;
    await alertBox("دریافت تخفیف‌ها ممکن نیست. اتصال را بررسی کنید.", "error");
  }
}
if (cart.value.length) loadOffers();
function remove(i) {
  const group = cart.value[i].blend;
  if (group) cart.value = cart.value.filter((x) => x.blend !== group);
  else cart.value.splice(i, 1);
  persist();
}
async function send() {
  if (blocked.value || !campaigns.value || busy.value) return;
  busy.value = true;
  try {
    const result = await api("/orders", {
      ...form.value,
      phone: digits(form.value.phone),
      postal: digits(form.value.postal),
      total: total.value,
      lines: cart.value,
    });
    code.value = result.code;
    cart.value = [];
    persist();
    window.scrollTo(0, 0);
  } catch (e) {
    await loadOffers();
    await alertBox(e.message, "error");
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <h1 class="intro">سبد خرید</h1>
  <section v-if="code" class="panel mt-5">
    <h2>سفارش شما ثبت شد</h2>
    <p class="my-4">
      کد پیگیری <b dir="ltr">{{ code }}</b>
    </p>
    پرداختی انجام نشده است. سفارش در انتظار تأیید فروشگاه است.
  </section>
  <div class="panel mt-5" v-else-if="!rows.length">
    سبد شما خالی است. <a :href="pages.products">دیدن محصولات</a>
  </div>
  <div v-else class="grid lg:grid-cols-2 gap-6 my-5 items-start">
    <section class="panel">
      <template v-for="(l, i) in rows" :key="i"
        ><h3
          v-if="l.blend && rows[i - 1]?.blend !== l.blend"
          class="mt-4 text-orange-800"
        >
          ترکیب اختصاصی {{ l.blend.slice(0, 4) }}
        </h3>
        <div
          class="flex flex-wrap gap-3 py-4 border-b border-stone-200 items-center"
        >
          <img class="size-14 rounded-lg" :src="cover(l.p).src" alt="" />
          <div class="grow">
            {{ l.p?.name || "ناموجود"
            }}<small v-if="l.p && ask(l.p)"> · استعلام قیمت</small
            ><small v-else-if="l.p && !sellable(l.p)"> · ناموجود</small
            ><small v-if="l.p" class="block"
              >{{ fa(l.qty) }} {{ unit(l.p)
              }}<span v-if="l.p.grindable">
                · {{ grinding[l.grind || "whole"] }}</span
              ></small
            >
          </div>
          <b v-if="l.p && !ask(l.p)">{{ price(amount(l.p, l.qty)) }}</b><button
            v-if="!l.blend || rows[i - 1]?.blend !== l.blend"
            @click="remove(i)"
            class="text-red-700 flex gap-1"
          >
            <Trash2 :size="18" />{{ l.blend ? "حذف ترکیب" : "حذف" }}
          </button>
        </div></template
      >
      <div v-if="!blocked" class="mt-5 grid gap-3" aria-live="polite">
        <button v-if="!campaigns" class="soft" @click="loadOffers">
          بررسی تخفیف‌ها
        </button>
        <template v-else>
          <p>جمع کالاها {{ price(subtotal) }}</p>
          <p
            class="p-3 bg-emerald-50 rounded-xl text-emerald-900"
            v-if="campaign"
          >
            {{ campaign.name }} · {{ fa(campaign.percent) }}٪ تخفیف
            <b>{{ price(saving) }}</b>
          </p>
          <small
            v-for="c in campaigns.filter(
              (c) =>
                c.minimum > subtotal && c.percent > (campaign?.percent || 0),
            )"
            :key="c.id"
            >{{ c.name }} · {{ price(c.minimum - subtotal) }} تا
            {{ fa(c.percent) }}٪ تخفیف</small
          >
          <h3>مبلغ سفارش {{ price(total) }}</h3>
        </template>
      </div>
      <p class="mt-3 text-sm">
        هزینه ارسال پس از هماهنگی مشخص می‌شود. درگاه پرداخت هنوز فعال نیست.
      </p>
    </section>
    <section class="panel" v-if="blocked">
      <h2>ثبت سفارش در دسترس نیست</h2>
      <p class="my-3">
        {{
          paused
            ? "فروش اینترنتی موقتاً متوقف شده است."
            : "موجودی یا وضعیت قیمت برخی کالاها تغییر کرده است. موارد غیرقابل خرید را حذف کنید."
        }}
      </p>
      <button class="btn" @click="inquire">استعلام قیمت</button>
    </section>
    <form v-else class="panel form" @submit.prevent="send">
      <h2>مشخصات گیرنده</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <label
          v-for="(label, k) in {
            name: 'نام و نام خانوادگی',
            phone: 'شماره موبایل',
            email: 'ایمیل',
            province: 'استان',
            city: 'شهر',
            postal: 'کد پستی ده‌رقمی',
          }"
          :key="k"
          >{{ label
          }}<input
            required
            :type="k === 'email' ? 'email' : 'text'"
            :inputmode="['phone', 'postal'].includes(k) ? 'numeric' : 'text'"
            v-model="form[k]"
        /></label>
      </div>
      <label
        >نشانی کامل<textarea
          required
          minlength="8"
          v-model="form.address"
        ></textarea></label
      ><label
        >توضیحات سفارش (اختیاری)<textarea
          maxlength="500"
          v-model="form.note"
          placeholder="مثلاً از قهوه کلمبیا فقط ۱۰۰ گرم را برای موکاپات آسیاب کنید."
        ></textarea
        ><small>{{ fa(form.note?.length || 0) }} از ۵۰۰</small></label
      >
      <button
        :disabled="busy || !campaigns || rows.some((l) => !l.p)"
        class="btn"
      >
        ثبت سفارش بدون پرداخت
      </button>
    </form>
  </div>
</template>
