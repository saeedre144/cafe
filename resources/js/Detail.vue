<script setup>
import { pages } from "./routes";
import Journal from "./Journal.vue";
import Grind from "./Grind.vue";
import Ratio from "./Ratio.vue";
import { ask, paused, inquire, sellable, expired } from "./sales";
import Facts from "./Facts.vue";
import { ref } from "vue";
import {
  current as p,
  comments,
  api,
  alertBox,
  fa,
  price,
  weights,
  amount,
  add,
  cats,
  url,
  cart,
} from "./shared";
import { ShoppingBag, RefreshCw } from "lucide-vue-next";
const product = p.kind === "products",
  weight = p.unit === "weight",
  qty = ref(weight ? (!p.powder && p.stock >= 250 ? 250 : 100) : 1),
  media = ref(p.gallery[0]),
  form = ref({}),
  busy = ref(false),
  captcha = ref(Date.now());
const grind = ref("whole");
const sizes = p.powder
  ? [...Array.from({ length: 30 }, (_, i) => (i + 1) * 100), 250].sort(
      (a, b) => a - b,
    )
  : weights;
const parent = cats.find((x) => x.id === p.parent_id);
async function buy() {
  if (
    add([{ id: p.id, qty: qty.value, grind: p.grindable ? grind.value : null }])
  )
    await alertBox("به سبد خرید اضافه شد");
}
async function submit() {
  busy.value = true;
  try {
    await api("/comments", { ...form.value, entry_id: p.id });
    form.value = {};
    await alertBox("نظر شما پس از تأیید منتشر می‌شود");
  } catch (e) {
    await alertBox(e.message, "error");
  } finally {
    captcha.value = Date.now();
    form.value.captcha = "";
    busy.value = false;
  }
}
</script>
<template>
  <div class="intro">
    <a :href="pages.home">خانه</a> /
    <a :href="product ? '/products' : '/blog'">{{
      product ? "محصولات" : "مجله طاق"
    }}</a><template v-if="parent">
      / <a :href="url(parent)">{{ parent.name }}</a></template
    >
    / {{ p.name }}
  </div>
  <Journal v-if="!product" />
  <article v-else class="panel grid gap-7 md:grid-cols-[40%_1fr] mt-5">
    <div v-if="media">
      <video
        v-if="media.type === 'video'"
        controls
        :src="media.src"
        class="w-full rounded-2xl"
      ></video>
      <img
        v-else
        :src="media.src"
        :alt="media.alt"
        class="rounded-2xl w-full max-h-[460px] object-contain"
      />
      <Ratio v-if="p.arabica != null" :arabica="p.arabica" />
      <div class="flex gap-2 flex-wrap mt-3" v-if="p.gallery.length > 1">
        <button v-for="m in p.gallery" :key="m.src" @click="media = m">
          <img
            v-if="m.type === 'image'"
            :src="m.src"
            :alt="m.alt"
            class="size-16 rounded-lg object-cover"
          /><span v-else>▶ ویدیو</span>
        </button>
      </div>
    </div>
    <div :class="{ 'col-span-full': !media }">
      <h1>{{ p.name }}</h1>
      <div class="rich mt-4" v-html="p.body"></div>
      <p v-if="p.aroma" class="mt-4">رایحه و طعم · {{ p.aroma }}</p>
      <Facts v-if="product" :p="p" />
      <p v-if="p.intensity" class="mt-2 text-sm text-stone-600">
        <span v-if="p.aroma"
          >رایحه‌ها بر اساس نمونه‌های مشابه این خاستگاه نوشته شده‌اند و با
          فرآوری و برشته‌کاری تغییر می‌کنند. </span
        >شدت طعم از ۵ برآورد طاق است و میزان کافئین را نشان نمی‌دهد.
      </p>
      <div v-if="product && (weight || p.grindable)" class="form mt-5">
        <label v-if="weight"
          >وزن بسته<select v-model="qty">
            <option
              v-for="w in sizes"
              :key="w"
              :value="w"
              :disabled="!ask(p) && p.stock < w"
            >
              {{ fa(w) }} گرم
            </option>
          </select></label
        >
        <Grind v-if="p.grindable" v-model="grind" />
      </div>
      <p v-if="product && (!p.available || expired(p))" class="mt-4">ناموجود</p>
      <button v-else-if="product && ask(p)" @click="inquire" class="btn mt-4">
        استعلام قیمت
      </button>
      <form v-else-if="product" @submit.prevent="buy" class="mt-6 form">
        <label v-if="!weight"
          >تعداد<input
            type="number"
            min="1"
            :max="Math.min(p.stock, 100000)"
            required
            v-model.number="qty"
        /></label>
        <div class="flex flex-wrap gap-3">
          <template v-if="p.discount"
            ><span class="text-orange-800">{{ fa(p.discount) }}٪ تخفیف</span
            ><del>{{
              fa((qty * p.price) / (weight ? 1000 : 1))
            }}</del></template
          ><b class="text-xl">{{ price(amount(p, qty)) }}</b>
        </div>
        <button class="btn" :disabled="qty > p.stock || !qty">
          <ShoppingBag />{{ qty > p.stock ? "ناموجود" : "افزودن به سبد خرید" }}
        </button>
        <a v-if="cart.length" :href="pages.cart" class="text-center"
          >مشاهده سبد خرید</a
        >
      </form>
    </div>
  </article>
  <section class="panel my-6">
    <h2>دیدگاه‌ها</h2>
    <div v-for="c in comments" class="py-4 border-b border-stone-200">
      <b>{{ c.name }}</b>
      <p>{{ c.text }}</p>
      <p v-if="c.reply" class="p-3 bg-stone-50">پاسخ طاق — {{ c.reply }}</p>
    </div>
    <form class="form mt-5" @submit.prevent="submit">
      <div class="grid md:grid-cols-2 gap-3">
        <label>نام<input required v-model="form.name" /></label
        ><label
          >ایمیل<input type="email" required v-model="form.email"
        /></label>
      </div>
      <label
        >نظر شما<textarea
          v-model="form.text"
          maxlength="3000"
          required
        ></textarea>
      </label>
      <div class="flex flex-wrap gap-3 items-center">
        <img :src="'/captcha?' + captcha" alt="کد تصویر" /><button
          type="button"
          aria-label="تازه‌سازی"
          @click="captcha = Date.now()"
        >
          <RefreshCw /></button
        ><label
          >چهار حرف تصویر<input
            dir="ltr"
            pattern="[A-Za-z]{4}"
            required
            v-model="form.captcha"
            maxlength="4"
        /></label>
      </div>
      <button class="btn justify-self-start" :disabled="busy">
        ثبت دیدگاه
      </button>
    </form>
  </section>
</template>
