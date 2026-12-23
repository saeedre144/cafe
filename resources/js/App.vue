<script setup>
import { pages } from "./routes";
import Visit from "./Visit.vue";
import { phone, displayPhone } from "./sales";
import Ratio from "./Ratio.vue";
import { ask, paused, inquire, sellable, expired } from "./sales";
import Facts from "./Facts.vue";
import { defineAsyncComponent, ref, computed } from "vue";
import {
  ShoppingBag,
  Search,
  LayoutGrid,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Menu,
  X,
  Bean,
  Phone,
  MapPin,
  Sparkles,
  ArrowLeft,
  BookOpen,
  Coffee,
  Store,
  Plus,
  Heart,
  Headphones,
  Check,
} from "lucide-vue-next";
import {
  items,
  cats,
  products,
  articles,
  banners,
  branch,
  menu,
  path,
  url,
  fa,
  price,
  cover,
  current,
  cart,
  amount,
} from "./shared";
const Admin = defineAsyncComponent(() => import("./Admin.vue")),
  Blend = defineAsyncComponent(() => import("./Blend.vue")),
  Detail = defineAsyncComponent(() => import("./Detail.vue")),
  Cart = defineAsyncComponent(() => import("./Cart.vue"));
const notice = ref(true);
if (path !== "admin") {
  async function checkSales() {
    if (document.hidden || !navigator.onLine) return;
    try {
      const r = await fetch("/sales-status", { cache: "no-store" });
      if (r.ok && (await r.json()).paused !== paused) location.reload();
    } catch {}
  }
  window.addEventListener("pageshow", (e) => {
    if (e.persisted) checkSales();
  });
  document.addEventListener("visibilitychange", checkSales);
  setInterval(checkSales, 30000);
}
const mega = ref(false),
  mobile = ref(false),
  q = ref(""),
  slide = ref(0),
  cat = ref(
    current?.kind === "categories"
      ? current.id
      : !path
        ? window.store.homeCategory || 0
        : 0,
  ),
  liked = ref(JSON.parse(localStorage.getItem("store-favs") || "[]")),
  fav = ref(false);
const poster = computed(() => banners[slide.value]);
function like(id) {
  liked.value = liked.value.includes(id)
    ? liked.value.filter((x) => x !== id)
    : [...liked.value, id];
  localStorage.setItem("store-favs", JSON.stringify(liked.value));
}
const shown = computed(() => {
  const ids = cat.value
    ? [cat.value, ...branch(cats, cat.value).map((x) => x.id)]
    : [];
  return products.filter(
    (p) =>
      (!ids.length || ids.includes(p.parent_id)) &&
      (!fav.value || liked.value.includes(p.id)),
  );
});
const suggestions = computed(() =>
  [...products, ...cats, ...articles]
    .filter((x) =>
      [x.name, x.meta, x.aroma, x.slug]
        .join(" ")
        .toLowerCase()
        .includes(q.value.trim().toLowerCase()),
    )
    .slice(0, 8),
);
const heroNext = (dir) =>
  (slide.value = (slide.value + dir + banners.length) % banners.length);
</script>
<template>
  <Admin v-if="path === 'admin'" />
  <template v-else>
    <div class="market" v-if="paused && notice">
      <span
        >به علت نوسانات بازار ارز آخرین قیمت‌های فروش محصولات را استعلام
        بگیرید.</span
      ><button @click="notice = false" aria-label="بستن اطلاعیه">
        <X :size="17" />
      </button>
    </div>
    <header
      @keydown.esc="
        mega = mobile = false;
        q = '';
      "
    >
      <div class="wrap top flex items-center gap-5">
        <button class="mobile" aria-label="منو" @click="mobile = !mobile">
          <component :is="mobile ? X : Menu" />
        </button>
        <a class="brand" :href="pages.home"
          ><img src="/media/icon-192.png" alt="" /><span
            >قهوه طاق<small>TAAQ COFFEE</small></span
          ></a
        >
        <div class="search">
          <Search :size="20" /><input
            type="search"
            v-model="q"
            placeholder="جستجو در محصولات و مقالات..."
            @focus="mega = false"
          />
          <div v-if="q.trim()" class="results">
            <a v-for="p in suggestions" :key="p.id" :href="url(p)"
              ><img :src="cover(p).src" alt="" />{{ p.name }}</a
            >
            <p v-if="!suggestions.length">چیزی پیدا نشد</p>
          </div>
        </div>
        <a class="support desktop" :href="'tel:' + phone" dir="ltr"
          ><Headphones /><span dir="rtl"
            >پشتیبانی فروش<small>{{ displayPhone }}</small></span
          ></a
        >
        <button
          aria-label="علاقه‌مندی‌ها"
          class="heart"
          @click="
            fav = !fav;
            cat = fav
              ? 0
              : current?.kind === 'categories'
                ? current.id
                : !path
                  ? window.store.homeCategory || 0
                  : 0;
            mega = false;
          "
        >
          <Heart :fill="fav ? '#b65338' : 'none'" />
        </button>
        <a class="btn bag" aria-label="سبد خرید" :href="pages.cart"
          ><ShoppingBag :size="20" /><span class="desktop">سبد خرید</span
          ><b>{{ fa(new Set(cart.map((l, i) => l.blend || i)).size) }}</b></a
        >
      </div>
      <nav :class="['wrap', { open: mobile }]">
        <button
          class="flex items-center gap-2 font-bold"
          @click="mega = !mega"
          :aria-expanded="mega"
        >
          <LayoutGrid :size="19" />دسته‌بندی‌ها <ChevronDown :size="15" />
        </button>
        <a :href="pages.home" :class="{ active: !path }">خانه</a
        ><a :href="pages.products">محصولات</a><a :href="pages.blog">مجله طاق</a
        ><a :href="menu">منوی کافه</a
        ><a :href="pages.about" :class="{ active: path === 'about' }"
          >درباره ما</a
        ><a :href="pages.contact" :class="{ active: path === 'contact' }"
          >تماس با ما</a
        >
        <a class="mobileSales" :href="'tel:' + phone"
          ><Phone :size="17" /> پشتیبانی فروش
          <b dir="ltr">{{ displayPhone }}</b></a
        >
        <a class="blendLink" :href="pages.blend"
          ><Bean :size="18" />میکس قهوه خودتو بساز!<ArrowLeft :size="16"
        /></a>
        <div class="mega" v-if="mega">
          <div v-for="(c, i) in cats.filter((x) => !x.parent_id)" :key="c.id">
            <a :href="url(c)" class="flex items-center gap-3 font-black"
              ><span
                class="icon"
                :style="{
                  background: ['#fbe3c6', '#f4dddb', '#dceadf'][i % 3],
                }"
                ><component :is="[Bean, Store, Coffee][i % 3]" /></span
              >{{ c.name }}</a
            >
            <a
              v-for="s in branch(cats, c.id)"
              :key="s.id"
              class="block mt-4"
              :style="{ paddingRight: (s.level + 1) * 16 + 'px' }"
              :href="url(s)"
              >‹ {{ s.name }}</a
            >
          </div>
          <a
            class="promo"
            style="--promo-bg: url(/media/blend.webp)"
            :href="pages.blend"
            >میکس اختصاصی من <ArrowLeft
          /></a>
        </div>
      </nav>
    </header>
    <main
      class="wrap"
      @click="
        mega = mobile = false;
        q = '';
      "
    >
      <template
        v-if="
          fav ||
          !path ||
          path === 'categories' ||
          (path === 'products' && !current)
        "
      >
        <section v-if="!path && !fav && poster" class="hero">
          <img
            :src="cover(poster).src"
            :alt="cover(poster).alt"
            fetchpriority="high"
          />
          <div :key="poster.id" class="copy">
            <div class="kicker">
              <Sparkles :size="18" />
              {{
                poster.link === "/blend" ? "میکس اختصاصی طاق" : "پیشنهاد طاق"
              }}
            </div>
            <h1
              v-if="
                poster.link === '/blend' &&
                ['ترکیب قهوه خودتو بساز!', 'میکس قهوه خودتو بساز!'].includes(
                  poster.name,
                )
              "
            >
              میکس قهوه <em>خودتو بساز!</em>
            </h1>
            <h1 v-else>{{ poster.name }}</h1>
            <p>{{ poster.meta }}</p>
            <a :href="poster.link" class="btn orange"
              >{{
                poster.link === "/blend" ? "شروع ساخت میکس" : "مشاهده بیشتر"
              }}
              <ArrowLeft :size="20"
            /></a>
          </div>
          <div class="slides" v-if="banners.length > 1">
            <button @click="heroNext(-1)" aria-label="قبلی">
              <ChevronRight /></button
            >{{ fa(slide + 1) }} / {{ fa(banners.length)
            }}<button @click="heroNext(1)" aria-label="بعدی">
              <ChevronLeft />
            </button>
          </div>
        </section>
        <section
          v-if="current && !fav"
          class="panel intro flex items-center gap-5"
        >
          <img
            class="size-24 rounded-xl"
            :src="cover(current).src"
            :alt="cover(current).alt"
          />
          <div>
            <h1>{{ current.name }}</h1>
            <div class="rich" v-html="current.body" />
          </div>
        </section>
        <div class="sectionHead">
          <h2>
            <img class="latte" src="/media/taaq-latte.svg" alt="" />{{
              fav ? "علاقه‌مندی‌ها" : current?.name || "محصولات طاق"
            }}
          </h2>
          <a v-if="!path && !fav" :href="pages.products" class="more"
            >مشاهده همه <ChevronLeft :size="18"
          /></a>
          <button v-if="fav" @click="fav = false">بازگشت</button>
          <select v-if="path === 'products' && !fav" v-model="cat">
            <option :value="0">همه دسته‌ها</option>
            <option v-for="c in branch(cats)" :value="c.id" :key="c.id">
              {{ "—".repeat(c.level) }} {{ c.name }}
            </option>
          </select>
          <div v-if="!fav && !current" class="tabs">
            <button
              v-for="c in [{ id: 0, name: 'همه' }, ...cats]"
              :key="c.id"
              :class="{ chosen: cat === c.id }"
              :aria-pressed="cat === c.id"
              @click="cat = c.id"
            >
              {{ c.name }}
            </button>
          </div>
        </div>
        <div class="cards">
          <article class="card" v-for="p in shown" :key="p.id">
            <a
              :href="url(p)"
              class="cardpic"
              :class="{ retail: cover(p).src.startsWith('/media/retail-') }"
              ><img :src="cover(p).src" :alt="cover(p).alt" loading="lazy" /><b
                v-if="p.discount && !ask(p) && sellable(p)"
                >{{ fa(p.discount) }}٪</b
              ></a
            >
            <Ratio v-if="p.arabica != null" :arabica="p.arabica" />
            <button
              class="like"
              :aria-label="'پسندیدن ' + p.name"
              @click="like(p.id)"
            >
              <Heart
                :size="18"
                :fill="liked.includes(p.id) ? '#bd593b' : 'none'"
              />
            </button>
            <div class="pad">
              <a :href="url(p)"
                ><h3>{{ p.name }}</h3></a
              >
              <p v-if="p.arabica == null" class="note">
                <svg
                  v-if="p.aroma"
                  viewBox="0 0 24 24"
                  width="18"
                  height="18"
                  fill="none"
                  aria-label="رایحه"
                >
                  <path
                    d="M3 14Q8 11 12 17Q16 11 21 14Q21 22 12 21Q3 22 3 14Z"
                    fill="#94af72"
                    stroke="#436441"
                    stroke-width="1.4"
                  />
                  <path
                    d="M7 11Q4 8 7 6M12 13C6 7 16 7 12 2M17 11Q14 8 17 5"
                    stroke="#b35c30"
                    stroke-width="1.8"
                    stroke-linecap="round"
                  /></svg
                >{{
                  p.aroma ||
                  p.meta ||
                  cats.find((c) => c.id === p.parent_id)?.name
                }}
              </p>
              <Facts :p="p" />
              <div class="buyline">
                <strong
                  v-if="!p.available || expired(p) || (!ask(p) && !sellable(p))"
                  class="muted"
                  >ناموجود</strong
                >
                <button v-else-if="ask(p)" class="quote" @click="inquire">
                  <Phone :size="16" />استعلام قیمت
                </button>
                <template v-else
                  ><div>
                    <small v-if="p.unit === 'weight'">هر کیلوگرم </small
                    ><del v-if="p.discount">{{ fa(p.price) }}</del
                    ><strong>{{
                      price(amount(p, p.unit === "weight" ? 1000 : 1))
                    }}</strong>
                  </div>
                  <a class="add" :aria-label="'انتخاب ' + p.name" :href="url(p)"
                    ><Plus :size="20" /></a
                ></template>
              </div>
            </div>
          </article>
        </div>
        <p class="p-8" v-if="!shown.length">محصولی برای نمایش وجود ندارد.</p>
      </template>
      <Blend v-else-if="path === 'blend'" /><Cart
        v-else-if="path === 'cart'"
      /><Detail v-else-if="current" />
      <Visit
        v-else-if="path === 'about' || path === 'contact'"
        :about="path === 'about'"
      />
      <section v-if="(!path || (path === 'blog' && !current)) && !fav">
        <div class="sectionHead">
          <h1 v-if="path === 'blog'" class="flex items-center gap-2">
            <BookOpen />مجله طاق
          </h1>
          <h2 v-else><BookOpen />مجله طاق</h2>
          <a v-if="!path" class="more" :href="pages.blog"
            >همه مقالات <ChevronLeft :size="18"
          /></a>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
          <a
            v-for="a in path === 'blog' ? articles : articles.slice(0, 4)"
            :key="a.id"
            class="panel flex items-center gap-5"
            :href="url(a)"
            ><img
              class="size-20 sm:size-28 rounded-xl object-cover shrink-0"
              loading="lazy"
              :src="cover(a).src"
              :alt="cover(a).alt"
            />
            <div>
              <small class="block text-orange-800 mb-1">{{
                a.topic || "مجله طاق"
              }}</small>
              <component :is="path === 'blog' ? 'h2' : 'h3'" class="!text-lg">{{
                a.name
              }}</component>
              <p class="text-sm mt-2 line-clamp-3 leading-6">{{ a.meta }}</p>
            </div></a
          >
        </div>
      </section>
    </main>
    <footer class="taaq-footer">
      <div class="wrap footer-top">
        <div class="footer-brand">
          <a :href="pages.home"
            ><img
              src="/media/icon-192.png"
              alt="کافه طاق"
              width="64"
              height="64"
            /><span>کافه طاق<small>TAAQ CAFÉ</small></span></a
          >
          <p>از یک فنجان در کنار بازار وکیل<br />تا عطر قهوه در خانهٔ شما.</p>
        </div>
        <div class="footer-links">
          <h2>همراه طاق</h2>
          <a :href="pages.about">درباره ما</a
          ><a :href="pages.contact">تماس با ما</a
          ><a :href="pages.blog">مجله طاق</a><a :href="menu">منوی کافه</a>
        </div>
        <div class="footer-location">
          <h2>در قلب شیراز</h2>
          <p>
            خیابان طالقانی، در مجاورت بازار وکیل،<br />جنب دیوار حمام وکیل، کافه
            طاق
          </p>
          <a
            href="https://www.google.com/maps/search/?api=1&amp;query=کافه%20طاق%20شیراز%20خیابان%20طالقانی%20جنب%20دیوار%20حمام%20وکیل"
            target="_blank"
            rel="noopener"
            >مسیریابی روی نقشه ↗</a
          >
        </div>
      </div>
      <div class="wrap footer-contact">
        <div>
          <span>برای انتخاب قهوه و پیگیری سفارش</span
          ><a href="tel:09301282363" dir="ltr">۰۹۳۰۱۲۸۲۳۶۳</a>
        </div>
        <a class="footer-cta" :href="pages.blend"
          >میکس قهوه خودتو بساز! <ChevronLeft :size="18"
        /></a>
      </div>
      <div class="wrap footer-credit">
        <p>تمامی حقوق مادی و معنوی این وب‌سایت برای کافه طاق محفوظ است.</p>
        <p>
          طراحی و توسعه توسط
          <a href="tel:09301282363"
            ><strong>وبسا</strong><span dir="ltr">۰۹۳۰۱۲۸۲۳۶۳</span></a
          >
        </p>
      </div>
    </footer>
  </template>
</template>
