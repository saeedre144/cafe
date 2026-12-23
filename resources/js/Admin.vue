<script setup>
import { pages } from "./routes";
import "../css/admin.css";
import Facts from "./Facts.vue";
import { expired, displayPhone } from "./sales";
import {
  Settings,
  Tag,
  ListOrdered,
  Menu,
  X,
  ArrowRight,
  Search,
} from "lucide-vue-next";
import { ref, computed, onMounted, defineAsyncComponent } from "vue";
import {
  LayoutGrid,
  ShoppingBag,
  Images,
  BookOpen,
  MessagesSquare,
  Package,
  LogOut,
  Plus,
  Pencil,
  Trash2,
  Printer,
  Store,
} from "lucide-vue-next";
import {
  api,
  alertBox,
  fa,
  price,
  cover,
  unit,
  url,
  branch,
  states,
  grinding,
  digits,
} from "./shared";
const Media = defineAsyncComponent(() => import("./Media.vue")),
  Editor = defineAsyncComponent(() => import("./Editor.vue"));
const ArticleForm = defineAsyncComponent(() => import("./ArticleForm.vue"));
const CategoryOrder = defineAsyncComponent(() => import("./CategoryOrder.vue"));
const drawer = ref(false);
function layoutSaved() {
  return run(refresh);
}
const Campaigns = defineAsyncComponent(() => import("./Campaigns.vue"));
const links = {
  orders: ["سفارش‌ها", Package],
  products: ["محصولات", ShoppingBag, "محصول"],
  categories: ["دسته‌بندی‌ها", LayoutGrid, "دسته"],
  "category-order": ["چیدمان دسته‌ها", ListOrdered],
  campaigns: ["کمپین‌های تخفیف", Tag],
  blog: ["مقالات", BookOpen, "مقاله"],
  banners: ["پوسترها", Images, "پوستر"],
  comments: ["دیدگاه‌ها", MessagesSquare],
  settings: ["تنظیمات کلی", Settings],
};
const [, , page = "orders", action, id] = location.pathname
  .replace(/\/$/, "")
  .split("/");
const auth = ref(null),
  data = ref(),
  form = ref({}),
  login = ref({}),
  busy = ref(false),
  loading = ref(false),
  query = ref(""),
  filter = ref(""),
  custom = ref(false),
  media = ref(),
  editor = ref();
const product = page === "products",
  banner = page === "banners",
  category = page === "categories";
const entries = (k) => data.value.items.filter((x) => x.kind === k);
const isOrigin = computed(() =>
  ["arabica", "robusta"].includes(
    entries("categories").find((c) => c.id === form.value.parent_id)?.slug,
  ),
);
const tree = computed(() => branch(entries("categories")));
const rows = computed(() => {
  const source = data.value[page] || (category ? tree.value : entries(page));
  return source.filter(
    (r) =>
      [r.name, r.code, r.phone, r.email, r.text, r.slug].some((x) =>
        x?.includes(query.value),
      ) &&
      (!filter.value ||
        r.status === filter.value ||
        String(+r.approved) === filter.value),
  );
});
const slug = computed(() => {
  const base =
    form.value.name
      ?.trim()
      .toLowerCase()
      .replace(/[^\p{L}\p{N}]+/gu, "-")
      .replace(/^-|-$/g, "") || "";
  let s = base,
    i = 2;
  while (entries(page).some((x) => x.id != id && x.slug === s))
    s = base + "-" + i++;
  return s;
});
const now = (s) => new Date(s.replace(" ", "T") + "Z").toLocaleString("fa-IR");
const print = () => window.print();
const listUrl = "/admin/" + page;
async function run(fn) {
  if (busy.value) return;
  busy.value = true;
  try {
    await fn();
  } catch (e) {
    await alertBox(e.message, "error");
  } finally {
    busy.value = false;
  }
}
async function toggle() {
  const v = !data.value.paused;
  if (
    !(await alertBox(
      v
        ? "همه قیمت‌ها پنهان و ثبت سفارش متوقف شود؟"
        : "فروش با تنظیم جداگانه هر محصول دوباره فعال شود؟",
      "warning",
      true,
    ))
  )
    return;
  run(async () => {
    const r = await api("/manage/settings", { inquiry: v });
    data.value.paused = r.paused;
    alertBox("تنظیمات ذخیره شد");
  });
}
const refresh = async () => (data.value = await api("/manage"));
onMounted(() =>
  run(async () => {
    auth.value = (await api("/session")).admin;
    if (!auth.value) return;
    if (!links[page]) return location.replace("/admin");
    await refresh();
    if (!action) return;
    const old = (data.value[page] || entries(page)).find((x) => x.id == id);
    if (!old && action !== "create") return location.replace(listUrl);
    form.value = old
      ? {
          ...old,
          initialStock: old.stock,
          stock: old.unit === "weight" ? old.stock / 1000 : old.stock,
          approved: !!old.approved,
        }
      : {
          name: "",
          gallery: [],
          body: "",
          active: true,
          available: true,
          inquiry: false,
          intensity: null,
          powder: false,
          arabica: null,
          grindable: false,
          produced_on: null,
          expires_on: null,
          priority: category
            ? Math.max(0, ...entries("categories").map((c) => c.priority)) + 1
            : 0,
          parent_id: null,
          unit: "piece",
          species: null,
          stock: 0,
          discount: 0,
          link: "/",
        };
    custom.value = !!old;
  }),
);
function signIn() {
  run(async () => {
    await api("/login", login.value);
    location.reload();
  });
}
function logout() {
  run(async () => {
    await api("/manage/logout", {});
    location.href = "/admin";
  });
}
async function remove(x) {
  if (
    await alertBox("«" + x.name + "» و نظرات مرتبط حذف شوند؟", "warning", true)
  )
    run(async () => {
      await api("/manage/entry/" + x.id, {}, "DELETE");
      await refresh();
      alertBox("حذف شد");
    });
}
function save() {
  run(async () => {
    if (
      page === "orders" &&
      form.value.status === "cancelled" &&
      !(await alertBox("سفارش لغو و موجودی برگردانده شود؟", "warning", true))
    )
      return;
    const d = { ...form.value };
    if (!data.value[page]) {
      if (product && !isOrigin.value) d.aroma = null;
      d.slug = custom.value ? d.slug : slug.value;
      if (product && d.unit === "weight")
        d.stock = Math.round(Number(d.stock) * 1000);
    }
    await api("/manage/" + page + (id ? "/" + id : ""), d);
    await alertBox("تغییرات ذخیره شد");
    location.href = listUrl;
  });
}
</script>
<template>
  <div class="min-h-screen grid place-items-center px-4" v-if="auth === false">
    <form class="panel form w-full max-w-sm" @submit.prevent="signIn">
      <img
        src="/media/icon-192.png"
        class="size-16 mx-auto rounded-xl"
        alt=""
      />
      <h2 class="text-center">مدیریت فروشگاه طاق</h2>
      <label
        >ایمیل<input
          type="email"
          required
          autocomplete="username"
          dir="ltr"
          v-model="login.email" /></label
      ><label
        >رمز عبور<input
          required
          type="password"
          dir="ltr"
          autocomplete="current-password"
          v-model="login.password"
      /></label>
      <button class="btn" :disabled="busy">ورود</button
      ><a :href="pages.home">بازگشت به فروشگاه</a>
    </form>
  </div>
  <div class="md:flex min-h-screen admin" v-else-if="data && links[page]">
    <aside :class="{ expanded: drawer }">
      <section class="side-head">
        <a class="brand" :href="pages.home"
          ><img src="/media/icon-192.png" alt="" />فروشگاه طاق</a
        >
        <button
          class="drawer-switch"
          :aria-expanded="drawer"
          @click="drawer = !drawer"
          aria-label="منوی مدیریت"
        >
          <component :is="drawer ? X : Menu" :size="21" />
        </button>
      </section>
      <div @click="drawer = false">
        <template v-for="([label, icon], k) in links" :key="k">
          <strong
            v-if="k === 'orders' || k === 'blog' || k === 'settings'"
            class="nav-group"
            >{{
              k === "orders"
                ? "فروش و کالا"
                : k === "blog"
                  ? "محتوا و ارتباط"
                  : "مدیریت"
            }}</strong
          >
          <a :class="{ current: k === page }" :href="'/admin/' + k"
            ><component :is="icon" :size="19" />{{ label
            }}<small v-if="k === 'orders'">{{
              fa(data.orders.filter((o) => o.status === "pending").length)
            }}</small></a
          > </template
        ><button @click="logout"><LogOut :size="18" />خروج</button>
      </div>
    </aside>
    <main class="admin-main min-w-0 grow mx-auto">
      <div class="admin-heading noPrint">
        <div>
          <small>مدیریت طاق <span> / </span>{{ links[page][0] }}</small>
          <h1>
            {{
              action && links[page][2]
                ? (id ? "ویرایش " : "افزودن ") + links[page][2]
                : links[page][0]
            }}
          </h1>
        </div>
        <a class="soft" v-if="action" :href="listUrl"
          ><ArrowRight :size="17" />بازگشت</a
        ><a v-else-if="links[page][2]" class="btn" :href="listUrl + '/create'"
          ><Plus />افزودن {{ links[page][2] }}</a
        >
      </div>
      <CategoryOrder
        v-if="page === 'category-order'"
        :categories="entries('categories')"
        :initial="data.homeCategory"
        @saved="layoutSaved"
      />
      <Campaigns
        v-else-if="page === 'campaigns'"
        :rows="data.campaigns"
        @refresh="refresh"
      />
      <section v-else-if="page === 'settings'" class="panel">
        <div class="flex justify-between items-center gap-4">
          <h2>استعلام سراسری قیمت‌ها</h2>
          <button
            role="switch"
            aria-label="استعلام سراسری"
            :aria-checked="data.paused"
            class="toggle"
            :disabled="busy"
            @click="toggle"
          >
            <span></span>
          </button>
        </div>
        <p class="mt-4 font-bold">
          {{
            data.paused
              ? "روشن · فروش اینترنتی متوقف است"
              : "خاموش · فروش اینترنتی فعال است"
          }}
        </p>
        <p class="mt-3 leading-8">
          با روشن کردن این گزینه، قیمت‌ها در سایت مخفی می‌شوند و ثبت سفارش، حتی
          از سبدهای قبلی، متوقف می‌شود. مشتریان می‌توانند با
          {{ displayPhone }} تماس بگیرند. قیمت‌ها و تنظیمات هر محصول حفظ
          می‌شوند.
        </p>
      </section>
      <section v-else-if="!action" class="panel">
        <div class="form list-filter">
          <label class="relative"
            ><Search
              class="absolute right-3 top-1/2 -translate-y-1/2"
              :size="18" /><input
              type="search"
              v-model="query"
              :placeholder="'جستجو در ' + links[page][0]"
          /></label>
          <select v-if="page === 'orders'" v-model="filter">
            <option value="">همه وضعیت‌ها</option>
            <option v-for="(v, k) in states" :value="k">{{ v }}</option>
          </select>
          <select v-if="page === 'comments'" v-model="filter">
            <option value="">همه دیدگاه‌ها</option>
            <option value="0">در انتظار تأیید</option>
            <option value="1">منتشر شده</option>
          </select>
          <a v-if="category" href="/admin/category-order" class="soft"
            ><ListOrdered :size="16" />چیدمان دسته‌ها</a
          ><small>{{ fa(rows.length) }} مورد</small>
        </div>
        <p v-if="!rows.length">موردی پیدا نشد.</p>
        <div
          v-for="x in rows"
          :key="x.id"
          class="adminrow"
          :style="{ paddingRight: Math.min(x.level || 0, 5) * 14 + 'px' }"
        >
          <img
            v-if="x.gallery"
            class="size-14 rounded-lg object-cover"
            :src="cover(x).src"
            alt=""
          />
          <div class="grow min-w-0">
            <b>{{ category && x.level ? "↳ " : "" }}{{ x.name }}</b>
            <div v-if="product">
              {{ x.inquiry ? "استعلام قیمت" : price(x.price) }} ·
              {{ fa(x.stock) }} {{ unit(x) }}
              <b
                v-if="
                  !x.available ||
                  expired(x) ||
                  (!x.inquiry && x.stock < (x.unit === 'weight' ? 100 : 1))
                "
                class="danger"
                >ناموجود</b
              ><Facts :p="x" />
            </div>
            <p v-if="banner">اولویت {{ fa(x.priority) }}</p>
            <p v-if="page === 'orders'">
              {{ x.code }} · {{ states[x.status] }} · {{ price(x.total) }} ·
              {{ now(x.created_at) }}
            </p>
            <p v-if="page === 'comments'">
              {{ x.approved ? "منتشر شده" : "در انتظار تأیید" }} ·
              {{ x.text.slice(0, 90) }}
            </p>
            <p v-if="page === 'blog'">
              {{ x.topic || "مجله طاق" }} · {{ x.author || "قهوه طاق" }}
            </p>
            <span
              v-if="x.gallery"
              class="status-pill"
              :class="{ draft: !x.active }"
              >{{ x.active ? "منتشر شده" : "پیش‌نویس" }}</span
            >
          </div>
          <a :aria-label="'ویرایش ' + x.name" :href="listUrl + '/edit/' + x.id"
            ><Pencil :size="19"
          /></a>
          <button
            v-if="x.gallery"
            class="danger"
            @click="remove(x)"
            aria-label="حذف"
          >
            <Trash2 :size="19" />
          </button>
        </div>
      </section>
      <ArticleForm
        v-else-if="page === 'blog' && form.name !== undefined"
        v-model="form"
        :slug="custom ? form.slug : slug"
        :articles="entries('blog').filter((a) => a.active && a.id != id)"
        :products="entries('products')"
        :library="data.media"
        :busy="busy"
        @slug="
          form.slug = $event;
          custom = true;
        "
        @automatic="custom = false"
        @save="save"
      />
      <form
        v-else-if="form.name !== undefined"
        class="panel form"
        @submit.prevent="save"
      >
        <template v-if="page === 'orders'">
          <div class="invoice">
            <h2>فاکتور فروشگاه قهوه طاق</h2>
            <p>شیراز، خیابان طالقانی، کافه طاق · ۰۹۱۷۷۳۶۵۱۰۸</p>
            <p>
              {{ form.code }} · {{ now(form.created_at) }} ·
              {{ states[form.status] }}
            </p>
            <hr class="my-4" />
            <b>گیرنده {{ form.name }}</b>
            <p>{{ form.phone }} · {{ form.email }}</p>
            <p>
              {{ form.province }}، {{ form.city }}، {{ form.address }} · کد پستی
              {{ form.postal }}
            </p>
            <p v-if="form.note" class="whitespace-pre-wrap break-words">
              <b>توضیحات مشتری</b> · {{ form.note }}
            </p>
            <table>
              <thead>
                <tr>
                  <th>کالا</th>
                  <th>مقدار</th>
                  <th>فی (عدد / کیلو)</th>
                  <th>تخفیف</th>
                  <th>جمع</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="l in form.lines">
                  <td>
                    {{ l.name
                    }}<small class="block" v-if="l.grind">{{
                      grinding[l.grind]
                    }}</small
                    ><small v-if="l.blend" class="block"
                      >ترکیب {{ l.blend.slice(0, 4) }} ·
                      {{
                        fa(
                          (100 * l.qty) /
                            form.lines
                              .filter((m) => m.blend === l.blend)
                              .reduce((a, m) => a + m.qty, 0),
                        )
                      }}٪</small
                    >
                  </td>
                  <td>{{ fa(l.qty) }} {{ unit(l) }}</td>
                  <td>{{ fa(l.price) }}</td>
                  <td>{{ fa(l.discount) }}٪</td>
                  <td>{{ fa(l.amount) }}</td>
                </tr>
              </tbody>
            </table>
            <div v-if="form.campaign">
              <p>جمع کالاها {{ price(+form.total + +form.saving) }}</p>
              <p>
                تخفیف {{ form.campaign }} · {{ fa(form.percent) }}٪ معادل
                {{ price(form.saving) }}
              </p>
            </div>
            <h3>مبلغ سفارش {{ price(form.total) }}</h3>
            <p>
              هزینه ارسال جداگانه محاسبه می‌شود. این فاکتور رسید پرداخت نیست.
            </p>
            <p v-if="form.tracking">کد مرسوله {{ form.tracking }}</p>
          </div>
          <button type="button" class="soft noPrint" @click="print">
            <Printer />چاپ فاکتور
          </button>
          <label class="noPrint"
            >وضعیت سفارش<select v-model="form.status">
              <option v-for="(v, k) in states" :value="k">{{ v }}</option>
            </select></label
          >
          <label class="noPrint"
            >کد رهگیری مرسوله<input v-model="form.tracking"
          /></label>
        </template>
        <template v-else-if="page === 'comments'">
          <h2>{{ data.items.find((x) => x.id === form.entry_id)?.name }}</h2>
          <p>{{ form.name }} · {{ form.email }} · {{ now(form.created_at) }}</p>
          <p>{{ form.text }}</p>
          <label>پاسخ طاق<textarea v-model="form.reply"></textarea></label
          ><label
            ><input type="checkbox" v-model="form.approved" /> نمایش عمومی نظر و
            پاسخ</label
          >
        </template>
        <template v-else>
          <h2 class="group-heading">مشخصات {{ links[page][2] }}</h2>
          <label v-if="category || product"
            >{{ product ? "دسته‌بندی" : "دسته والد"
            }}<select v-model="form.parent_id" :required="product">
              <option :value="null">
                {{ category ? "بدون والد" : "انتخاب کنید" }}
              </option>
              <option v-for="c in tree.filter((c) => c.id != id)" :value="c.id">
                {{ "—".repeat(c.level) }} {{ c.name }}
              </option>
            </select></label
          >
          <label
            >عنوان<input v-model="form.name" required maxlength="150"
          /></label>
          <template v-if="!banner"
            ><label
              >نامک (Slug)<input
                maxlength="160"
                :value="custom ? form.slug : slug"
                @input="
                  form.slug = $event.target.value;
                  custom = true;
                "
            /></label>
            <button
              type="button"
              class="text-right text-sm text-orange-800"
              @click="custom = false"
            >
              ساخت خودکار از عنوان
            </button></template
          >
          <label v-else
            >لینک مقصد<input
              v-model="form.link"
              dir="ltr"
              required
              placeholder="/blend"
          /></label>
          <label
            >{{ banner ? "متن پوستر" : "توضیح کوتاه و متای صفحه"
            }}<textarea v-model="form.meta" maxlength="320" rows="2"></textarea>
          </label>
          <Media
            ref="media"
            v-model="form.gallery"
            :title="form.name"
            :kind="page"
            :library="data.media"
            @insert="editor.insert($event)"
            @busy="loading = $event"
          />
          <div v-if="product" class="grid sm:grid-cols-2 gap-4">
            <h2 class="group-heading sm:col-span-2">وضعیت کالا و تاریخ‌ها</h2>
            <label
              ><input type="checkbox" v-model="form.available" /> موجود در
              فروشگاه</label
            >
            <label
              ><input type="checkbox" v-model="form.inquiry" /> استعلام
              قیمت</label
            >
            <small class="sm:col-span-2"
              >برای خرید آنلاین، موجودی کافی و قیمت لازم است. با استعلام، فقط
              امکان تماس فعال می‌شود. برداشتن تیک موجودی، محصول را ناموجود نشان
              می‌دهد.</small
            >
            <label
              >تاریخ تولید (میلادی)<input
                type="date"
                dir="ltr"
                lang="en"
                v-model="form.produced_on"
                :max="form.expires_on || undefined"
            /></label>
            <label
              >تاریخ انقضا (میلادی)<input
                type="date"
                dir="ltr"
                lang="en"
                v-model="form.expires_on"
                :min="form.produced_on || undefined"
            /></label>
            <h2 class="group-heading sm:col-span-2">ویژگی‌ها و روش فروش</h2>
            <label v-if="isOrigin"
              >رایحه و یادداشت طعمی<input
                maxlength="120"
                v-model="form.aroma"
                placeholder="مثلاً شکلات تلخ و گردو" /></label
            ><label
              >شدت طعم پیشنهادی طاق<select v-model="form.intensity">
                <option :value="null">بدون نمایش</option>
                <option v-for="n in 10" :value="n / 2">
                  {{ fa(n / 2) }} از ۵
                </option>
              </select></label
            >
            <div><Facts :p="form" /></div>
            <label
              >نوع فروش<select v-model="form.unit" @change="form.stock = 0">
                <option value="piece">عددی</option>
                <option value="weight">وزنی</option>
              </select></label
            >
            <label v-if="form.unit === 'weight'"
              ><input
                type="checkbox"
                v-model="form.powder"
                @change="
                  form.species = null;
                  form.grindable = false;
                "
              />
              پودریجات (۱۰۰ تا ۳۰۰۰ گرم)</label
            >
            <label v-if="!form.powder || form.unit !== 'weight'"
              ><input
                type="checkbox"
                v-model="form.grindable"
                :disabled="!!form.species && form.unit === 'weight'"
              />
              انتخاب آسیاب قهوه</label
            >
            <label v-if="form.grindable && !form.species"
              >درصد عربیکا (فقط برای میکس)<input
                type="number"
                min="0"
                max="100"
                v-model.number="form.arabica"
                placeholder="خالی برای مخفی کردن نسبت"
            /></label>
            <label v-if="form.unit === 'weight' && !form.powder"
              >نمایش در ترکیب‌ساز<select
                v-model="form.species"
                @change="form.grindable = !!form.species"
              >
                <option :value="null">نمایش نده</option>
                <option value="arabica">عربیکا</option>
                <option value="robusta">روبوستا</option>
              </select></label
            >
            <h2 class="group-heading sm:col-span-2">قیمت، موجودی و تخفیف</h2>
            <label
              >قیمت هر
              {{ form.unit === "weight" ? "کیلوگرم" : "عدد" }} (تومان)<input
                :required="!form.inquiry"
                type="number"
                :min="form.inquiry ? 0 : 1"
                v-model.number="form.price"
            /></label>
            <label
              >موجودی ({{ form.unit === "weight" ? "کیلوگرم" : "عدد" }})<input
                required
                type="number"
                min="0"
                :step="form.unit === 'weight' ? 0.001 : 1"
                v-model.number="form.stock"
            /></label>
            <label
              >درصد تخفیف<input
                required
                type="number"
                min="0"
                max="100"
                v-model.number="form.discount"
            /></label>
            <b v-if="!form.inquiry" class="self-end"
              >قیمت نهایی
              {{
                price(
                  Math.round(((form.price || 0) * (100 - form.discount)) / 100),
                )
              }}</b
            >
          </div>
          <Editor
            v-if="!banner"
            ref="editor"
            v-model="form.body"
            :products="entries('products')"
            @pick="media.open('editor')"
          />
          <h2 class="group-heading">انتشار</h2>
          <a class="inline-action" v-if="category" href="/admin/category-order"
            >مدیریت ترتیب نمایش دسته‌ها</a
          >
          <label v-if="!category"
            >اولویت نمایش (عدد کوچک‌تر اول است)<input
              type="number"
              required
              min="0"
              v-model.number="form.priority"
          /></label>
          <label
            ><input type="checkbox" v-model="form.active" /> انتشار در
            سایت</label
          >
        </template>
        <button class="btn noPrint" :disabled="busy || loading">
          {{ loading ? "در حال آپلود…" : "ذخیره تغییرات" }}
        </button>
      </form>
    </main>
  </div>
</template>
