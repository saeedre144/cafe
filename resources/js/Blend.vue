<script setup>
import Grind from "./Grind.vue";
const grind = ref("whole");
import { ask, paused, inquire, sellable, expired } from "./sales";
import Facts from "./Facts.vue";
import { computed, ref, watch, onMounted, onUnmounted } from "vue";
import { Bean, Plus, Minus, RotateCcw, ShoppingBag } from "lucide-vue-next";
import {
  fa,
  amount,
  price,
  cover,
  products,
  add,
  uid,
  alertBox,
  cart,
} from "./shared";
const beans = products.filter((p) => p.species && p.unit === "weight");
const colors = [
  "#ae5d33",
  "#d18a48",
  "#83462b",
  "#52271e",
  "#74412a",
  "#47261d",
];
const q = ref({}),
  canvas = ref(),
  selected = computed(() => beans.filter((p) => q.value[p.id] > 0));
const grams = computed(() =>
  selected.value.reduce((n, p) => n + q.value[p.id], 0),
);
const total = computed(() =>
  selected.value.reduce((n, p) => n + amount(p, q.value[p.id]), 0),
);
const arab = computed(() =>
  grams.value
    ? Math.round(
        (selected.value
          .filter((p) => p.species === "arabica")
          .reduce((n, p) => n + q.value[p.id], 0) *
          10000) /
          grams.value,
      ) / 100
    : 0,
);
const max = (p) =>
  !sellable(p) || (ask(p) && !paused)
    ? 0
    : Math.max(
        0,
        Math.min(
          3000,
          Math.floor(
            (p.stock -
              cart.value
                .filter((x) => x.id === p.id)
                .reduce((a, l) => a + l.qty, 0)) /
              100,
          ) * 100,
        ),
      );
function reset() {
  q.value = Object.fromEntries(beans.map((p) => [p.id, 0]));
}
reset();
function change(p, n) {
  q.value[p.id] = Math.max(0, Math.min(max(p), q.value[p.id] + n));
}
async function submit() {
  const blend = uid();
  if (
    add(
      selected.value.map((p) => ({
        id: p.id,
        qty: q.value[p.id],
        grind: grind.value,
        blend,
      })),
    )
  ) {
    await alertBox("میکس شما به سبد اضافه شد");
    location.href = "/cart";
  }
}
let frame;
const random = (i) => Math.abs(Math.sin(i * 37.47 + 8.8) * 1321) % 1;
function draw() {
  cancelAnimationFrame(frame);
  const ctx = canvas.value.getContext("2d");
  const count = grams.value
    ? Math.min(240, Math.round(35 + Math.sqrt(grams.value) * 3.6))
    : 0;
  let sum = 0;
  const mix = selected.value.map((p) => ({
    limit: (sum += q.value[p.id] / grams.value),
    index: beans.indexOf(p),
    wide: p.species === "robusta",
  }));
  const dots = Array.from({ length: count }, (_, i) => {
    const bean = mix.find((m) => random(i + 177) < m.limit) || mix.at(-1);
    return {
      x: 23 + (i % 13) * 24 + random(i) * 13 - 3,
      y: 359 - Math.floor(i / 13) * 16 - random(i + 45) * 12,
      angle: random(i + 93) * Math.PI,
      ...bean,
    };
  });
  const start = performance.now(),
    reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  function tick(now) {
    ctx.setTransform(2, 0, 0, 2, 0, 0);
    ctx.clearRect(0, 0, 340, 390);
    dots.forEach(({ x, y, angle, index, wide }, i) => {
      const t = reduced
        ? 1
        : Math.min(1, Math.max(0, (now - start - i * 1.6) / 425));
      const pos = -25 + (y + 25) * t * t;
      ctx.save();
      ctx.translate(x, pos);
      ctx.rotate(angle + (1 - t) * 2);
      const g = ctx.createRadialGradient(-5, -5, 1, 1, 0, 18);
      g.addColorStop(0, "#e4b38a");
      g.addColorStop(0.24, colors[index % 6]);
      g.addColorStop(1, "#29140d");
      ctx.fillStyle = g;
      ctx.strokeStyle = "#371a10";
      ctx.lineWidth = 1.2;
      ctx.beginPath();
      ctx.ellipse(0, 0, wide ? 15 : 18, wide ? 12 : 10, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(-14, 0);
      ctx.bezierCurveTo(-3, -8, 3, 7, 14, 0);
      ctx.stroke();
      ctx.restore();
    });
    if (!reduced && now - start < 850) frame = requestAnimationFrame(tick);
  }
  tick(start);
}
watch(q, draw, { deep: true });
onMounted(draw);
onUnmounted(() => cancelAnimationFrame(frame));
</script>
<template>
  <div class="intro text-center">
    <h1>میکس قهوه خودتو بساز!</h1>
    <p class="mt-2">
      با ترکیب دلخواه دانه‌های عربیکا و روبوستا میکس اختصاصی خودت رو بساز. از هر
      دانه ۱۰۰ گرم تا ۳ کیلو انتخاب کن و درصدها رو ببین. برای حذف، وزن رو به صفر
      برگردون.
    </p>
  </div>
  <div class="studio">
    <section class="panel recipe">
      <div class="flex justify-between items-center">
        <h2>میکس من</h2>
        <button class="flex items-center gap-1 text-sm" @click="reset">
          <RotateCcw :size="16" />از نو
        </button>
      </div>
      <div class="mixview">
        <div class="jar">
          <canvas width="680" height="780" ref="canvas"></canvas
          ><span>{{ fa(grams) }} گرم</span>
        </div>
        <div class="flex-1">
          <div class="flex justify-between gap-2 text-sm font-bold">
            <span>عربیکا {{ fa(arab) }}٪</span
            ><span>روبوستا {{ fa(grams ? 100 - arab : 0) }}٪</span>
          </div>
          <div
            class="ratio"
            :style="{ background: grams ? '#553021' : '#ddd6ca' }"
          >
            <i :style="{ width: arab + '%' }"></i>
          </div>
          <p v-if="!grams" class="text-sm text-stone-500">
            برای شروع یک دانه انتخاب کن.
          </p>
          <div
            v-for="p in selected"
            :key="p.id"
            class="flex gap-2 items-center text-sm mt-2"
          >
            <i
              class="size-3 rounded-full"
              :style="{ background: colors[beans.indexOf(p) % 6] }"
            ></i
            >{{ p.name.replace("قهوه ", "")
            }}<b class="mr-auto">{{ fa((q[p.id] * 100) / grams) }}٪</b>
          </div>
        </div>
      </div>
      <div class="flex justify-between border-t border-stone-200 py-3 mt-4">
        <span v-if="paused">فروش اینترنتی موقتاً متوقف است</span
        ><template v-else
          ><span>قیمت میکس</span><b>{{ price(total) }}</b></template
        >
      </div>
      <Grind class="form my-4 text-right" v-model="grind" />
      <button v-if="paused" class="btn w-full" @click="inquire">
        استعلام قیمت</button
      ><button v-else class="btn w-full" :disabled="!grams" @click="submit">
        <ShoppingBag />افزودن میکس به سبد خرید
      </button>
    </section>
    <div>
      <section
        v-for="(label, key) in { arabica: 'عربیکا', robusta: 'روبوستا' }"
        :key="key"
        class="panel mb-5"
      >
        <h2 class="flex items-center gap-2"><Bean />{{ label }}</h2>
        <div
          v-for="p in beans.filter((x) => x.species === key)"
          :key="p.id"
          class="beanrow"
        >
          <img :src="cover(p).src" :alt="cover(p).alt" />
          <div class="grow">
            <div class="flex flex-wrap justify-between gap-2">
              <b>{{ p.name }}</b><button
                v-if="ask(p) && p.available && !expired(p)"
                class="blendQuote"
                @click="inquire"
              >
                استعلام قیمت</button
              ><small v-else>{{
                max(p) ? price(amount(p, 100)) + " / ۱۰۰ گرم" : "ناموجود"
              }}</small>
            </div>
            <div class="flex items-center gap-2 mt-3">
              <button :aria-label="'کاهش ' + p.name" @click="change(p, -100)">
                <Minus :size="17" /></button
              ><input
                :aria-label="p.name"
                type="range"
                min="0"
                :max="max(p)"
                step="100"
                v-model.number="q[p.id]"
                :disabled="!max(p)"
              /><button
                :aria-label="'افزایش ' + p.name"
                @click="change(p, 100)"
              >
                <Plus :size="17" /></button
              ><strong class="text-sm min-w-16">{{ fa(q[p.id]) }} گرم</strong>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>
