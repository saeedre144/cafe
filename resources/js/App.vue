<script setup>
import { ref, computed, defineAsyncComponent, onMounted } from "vue";
import {
    Search,
    Heart,
    ChevronDown,
    MapPin,
    Phone,
    Menu as Bars,
    X,
    RefreshCw,
    ArrowUp,
    ChevronLeft,
} from "lucide-vue-next";
import CategoryIcon from "./CategoryIcon.vue";
import { menu, load, api, alertBox, fa, final, number } from "./shared";
const Admin = defineAsyncComponent(() => import("./Admin.vue"));
const path = location.pathname.replace(/\/$/, "");
const admin = path.startsWith("/admin"),
    home = !path || path === "/home";
const selected = ref(),
    query = ref(""),
    opened = ref(),
    mobile = ref(false),
    error = ref(false),
    favorites = ref(false),
    busy = ref(false),
    captcha = ref(Date.now()),
    nav = ref(),
    zoom = ref(),
    viewer = ref(),
    index = ref(0);
const saved = ref(JSON.parse(localStorage.getItem("taaq.likes") || "[]"));
function like(id) {
    saved.value = saved.value.includes(id)
        ? saved.value.filter((v) => v !== id)
        : [...saved.value, id];
    localStorage.setItem("taaq.likes", JSON.stringify(saved.value));
}
const active = computed(() =>
    menu.categories.find((c) => c.id === selected.value),
);
const normalize = (s) =>
    number(
        s
            .toLowerCase()
            .replace(/ك/g, "ک")
            .replace(/ي/g, "ی")
            .replace(/[\s‌]/g, ""),
    );
const rows = computed(() =>
    menu.products.filter(
        (p) =>
            (!favorites.value || saved.value.includes(p.id)) &&
            (query.value.trim()
                ? normalize(p.name + (p.description || "")).includes(
                      normalize(query.value),
                  )
                : favorites.value || p.category_id === selected.value),
    ),
);
function go(c, e) {
    selected.value = c.id;
    query.value = "";
    favorites.value = false;
    opened.value = null;
    const bar = nav.value,
        btn = e.currentTarget;
    bar.scrollBy({
        left:
            btn.getBoundingClientRect().left -
            bar.getBoundingClientRect().left -
            (bar.clientWidth - btn.offsetWidth) / 2,
        behavior: "smooth",
    });
    if (bar.getBoundingClientRect().top <= 1)
        window.scrollTo({
            top:
                bar.previousElementSibling.getBoundingClientRect().bottom +
                window.scrollY,
            behavior: "smooth",
        });
}
function show(p) {
    if (!p.images.length) return;
    zoom.value = p;
    index.value = 0;
    viewer.value.showModal();
}
function find() {
    if (nav.value.getBoundingClientRect().top < 0) nav.value.scrollIntoView();
}
const form = ref({});
async function send() {
    busy.value = true;
    try {
        await api("/feedback", {
            ...form.value,
            phone: number(form.value.phone),
        });
        form.value = {};
        await alertBox("سپاس از شما، پیامتان ثبت شد.");
    } catch (e) {
        await alertBox(e.message, "error");
    } finally {
        busy.value = false;
        captcha.value = Date.now();
        form.value.captcha = "";
    }
}
onMounted(async () => {
    try {
        await load();
        selected.value = menu.categories[0]?.id;
    } catch {
        error.value = true;
    }
});
</script>
<template>
    <div v-if="error" class="p-12 text-center">
        منو در دسترس نیست. <a href="/" class="text-orange-800">تلاش دوباره</a>
    </div>
    <template v-else-if="menu.brand.fa">
        <Admin v-if="admin" />
        <template v-else>
            <header class="bg-white border-b border-stone-200/70">
                <div class="wrap top">
                    <a href="/" class="flex items-center gap-2.5">
                        <img
                            class="size-12 object-contain rounded-xl"
                            :src="menu.brand.logo || '/media/icon-192.png'"
                            alt=""
                        />
                        <div>
                            <strong
                                class="block text-[22px] leading-7 font-black"
                                >کافه {{ menu.brand.fa }}</strong
                            ><small
                                class="block tracking-[.23em] uppercase text-[10px] font-bold text-[#a45539]"
                                dir="ltr"
                                >{{ menu.brand.en }} Café</small
                            >
                        </div>
                    </a>
                    <nav :class="{ visibleMenu: mobile }">
                        <a href="/" :class="{ here: home }">منوی کافه</a
                        ><a href="/about" :class="{ here: path === '/about' }"
                            >درباره ما</a
                        ><a
                            href="/contact"
                            :class="{ here: path === '/contact' }"
                            >تماس با ما</a
                        >
                    </nav>
                    <div class="ml-0 mr-auto flex gap-3 items-center">
                        <label v-if="home" class="search"
                            ><Search :size="20" /><input
                                v-model="query"
                                type="search"
                                @input="find"
                                placeholder="جستجو در منو..."
                                aria-label="جستجو در منو"
                        /></label>
                        <button
                            v-if="home"
                            class="round"
                            aria-label="علاقه‌مندی‌ها"
                            :aria-pressed="favorites"
                            @click="
                                favorites = !favorites;
                                query = '';
                                find();
                            "
                        >
                            <Heart
                                :size="21"
                                :fill="favorites ? 'currentColor' : 'none'"
                            />
                        </button>
                        <button
                            class="md:hidden round"
                            aria-label="ناوبری"
                            @click="mobile = !mobile"
                        >
                            <component :is="mobile ? X : Bars" :size="21" />
                        </button>
                    </div>
                </div>
            </header>
            <main class="wrap min-h-[70vh]">
                <section class="hero">
                    <div>
                        <div class="eyebrow" dir="ltr">
                            {{ menu.brand.en }} CAFÉ
                        </div>
                        <h1>
                            {{
                                home
                                    ? "منوی کافه " + menu.brand.fa
                                    : path === "/about"
                                      ? "درباره ما"
                                      : "تماس با ما"
                            }}
                        </h1>
                        <p>لحظه‌های خوب با طعم خوب ...</p>
                    </div>
                </section>
                <template v-if="home">
                    <div class="cats" ref="nav">
                        <button
                            v-for="c in menu.categories"
                            :key="c.id"
                            @click="go(c, $event)"
                            :aria-pressed="
                                !favorites && !query && c.id === selected
                            "
                        >
                            <CategoryIcon :icon="c.icon" />{{ c.name }}
                        </button>
                    </div>
                    <section class="flex items-center gap-3 mb-4 mt-3">
                        <span
                            class="w-1.5 h-6 rounded-full bg-[#b95132]"
                        ></span>
                        <h2 class="text-[22px] font-black">
                            {{
                                query
                                    ? "نتیجه جستجو"
                                    : favorites
                                      ? "علاقه‌مندی‌ها"
                                      : active?.name
                            }}
                        </h2>
                        <span class="text-sm text-stone-500"
                            >{{ fa(rows.length) }} مورد</span
                        >
                        <div
                            class="grow border-t border-dashed border-[#dcd4c6]"
                        ></div>
                        <button
                            v-if="query || favorites"
                            @click="
                                query = '';
                                favorites = false;
                            "
                            class="text-sm text-orange-800"
                        >
                            بازگشت به منو
                        </button>
                        <span
                            v-else
                            class="text-[12px] md:text-sm text-stone-500"
                            >قیمت‌ها به هزار تومان</span
                        >
                    </section>
                    <div class="grid md:grid-cols-2 gap-3 lg:gap-5 items-start">
                        <article v-for="p in rows" :key="p.id" class="product">
                            <button
                                class="photo"
                                :disabled="!p.images.length"
                                @click="show(p)"
                                :aria-label="'تصویر ' + p.name"
                            >
                                <img
                                    v-if="p.images.length"
                                    :src="p.images[0]"
                                    :alt="p.name"
                                    loading="lazy"
                                />
                                <CategoryIcon
                                    v-else
                                    :icon="
                                        menu.categories.find(
                                            (c) => c.id === p.category_id,
                                        )?.icon
                                    "
                                />
                                <small v-if="p.discount && p.price != null"
                                    >{{ fa(p.discount) }}٪</small
                                >
                            </button>
                            <button
                                class="detail"
                                @click="opened = opened === p.id ? null : p.id"
                                :aria-expanded="opened === p.id"
                            >
                                <strong>{{ p.name }}</strong>
                                <span class="summary" v-if="opened !== p.id">{{
                                    p.description ||
                                    menu.categories.find(
                                        (c) => c.id === p.category_id,
                                    )?.name
                                }}</span>
                                <span class="price"
                                    ><template v-if="p.price != null"
                                        ><del v-if="p.discount">{{
                                            fa(p.price)
                                        }}</del>
                                        {{ fa(final(p)) }}
                                        <small>هزار تومان</small></template
                                    ><small v-else>استعلام قیمت</small></span
                                >
                                <ChevronDown
                                    class="down"
                                    :class="{ 'rotate-180': opened === p.id }"
                                    :size="20"
                                />
                            </button>
                            <button
                                class="like"
                                :aria-label="'پسندیدن ' + p.name"
                                :aria-pressed="saved.includes(p.id)"
                                @click="like(p.id)"
                            >
                                <Heart
                                    :size="20"
                                    :fill="
                                        saved.includes(p.id)
                                            ? 'currentColor'
                                            : 'none'
                                    "
                                />
                            </button>
                            <div
                                v-if="opened === p.id"
                                class="extra whitespace-pre-line leading-7"
                            >
                                <span>{{
                                    p.description ||
                                    "برای اطلاع از ترکیبات، از باریستا بپرسید."
                                }}</span>
                                <div
                                    v-if="p.images.length"
                                    class="flex gap-2 mt-2"
                                >
                                    <button
                                        v-for="(src, i) in p.images"
                                        :key="src"
                                        @click="
                                            show(p);
                                            index = i;
                                        "
                                    >
                                        <img
                                            class="size-14 rounded-lg object-cover"
                                            :src="src"
                                            :alt="p.name"
                                        />
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                    <p
                        v-if="!rows.length"
                        class="text-center p-12 text-stone-500"
                    >
                        {{
                            query
                                ? "محصولی پیدا نشد."
                                : favorites
                                  ? "با لمس قلب کنار محصول، آن را اینجا ذخیره کنید."
                                  : "هنوز محصولی در این دسته ثبت نشده است."
                        }}
                    </p>
                    <dialog ref="viewer" @click.self="viewer.close()">
                        <div v-if="zoom" class="p-4">
                            <div class="flex justify-between mb-4">
                                {{ zoom.name
                                }}<button
                                    aria-label="بستن"
                                    @click="viewer.close()"
                                >
                                    <X />
                                </button>
                            </div>
                            <img
                                :src="zoom.images[index]"
                                :alt="zoom.name"
                                class="max-h-[68vh] w-full rounded-xl object-contain"
                            /><button
                                v-if="zoom.images.length > 1"
                                class="btn mt-3"
                                @click="
                                    index = (index + 1) % zoom.images.length
                                "
                            >
                                عکس بعدی <ChevronLeft />
                            </button>
                        </div>
                    </dialog>
                </template>
                <section
                    v-else-if="path === '/about'"
                    class="panel my-6 leading-9"
                >
                    <h2>کافه {{ menu.brand.fa }} در شیراز</h2>
                    <p>
                        در خیابان طالقانی شیراز، در کافه
                        {{ menu.brand.fa }} میزبان شماییم. از یک فنجان اسپرسو تا
                        فالوده شیرازی، در منوی ما برای هر سلیقه‌ای انتخابی هست.
                        اگر دمنوش دوست دارید، می‌تونید ترکیب دلخواه خودتون رو هم
                        سفارش بدید.
                    </p>
                    <a class="btn mt-4" href="/">دیدن منو</a>
                </section>
                <form
                    v-else
                    class="panel form max-w-2xl mx-auto my-6"
                    @submit.prevent="send"
                >
                    <h2>نظرتان را برایمان بنویسید</h2>
                    <label
                        >شماره تماس<input
                            v-model="form.phone"
                            type="tel"
                            dir="ltr"
                            required
                            maxlength="16"
                    /></label>
                    <label
                        >ایمیل<input
                            v-model="form.email"
                            type="email"
                            dir="ltr"
                            required
                    /></label>
                    <label
                        >پیام<textarea
                            v-model="form.message"
                            required
                            maxlength="3000"
                            rows="4"
                        ></textarea>
                    </label>
                    <div class="flex gap-3 items-center">
                        <img
                            width="165"
                            height="56"
                            :src="'/captcha?t=' + captcha"
                            alt="کد امنیتی"
                        /><button
                            type="button"
                            aria-label="کد جدید"
                            @click="captcha = Date.now()"
                        >
                            <RefreshCw />
                        </button>
                    </div>
                    <label
                        >چهار حرف انگلیسی تصویر<input
                            dir="ltr"
                            required
                            v-model="form.captcha"
                            pattern="[a-zA-Z]{4}"
                            maxlength="4"
                            autocomplete="off"
                    /></label>
                    <button class="btn" :disabled="busy">ارسال نظر</button>
                </form>
            </main>
            <footer>
                <div
                    class="wrap flex items-center justify-between flex-wrap gap-6"
                >
                    <div>
                        <strong class="text-xl"
                            >کافه {{ menu.brand.fa }}</strong
                        >
                        <p class="flex gap-2 mt-3">
                            <MapPin :size="18" />شیراز، خیابان طالقانی - کافه
                            {{ menu.brand.fa }}
                        </p>
                    </div>
                    <div>
                        تماس با مدیریت
                        <div class="flex gap-3 mt-3">
                            <Phone :size="17" /><a href="tel:09177365108"
                                >۰۹۱۷۷۳۶۵۱۰۸</a
                            ><a href="tel:09043809717">۰۹۰۴۳۸۰۹۷۱۷</a>
                        </div>
                    </div>
                    <a href="/about">درباره ما</a
                    ><a href="/contact">تماس با ما</a
                    ><a href="#" aria-label="بالای صفحه"><ArrowUp /></a>
                </div>
            </footer> </template
    ></template>
</template>
