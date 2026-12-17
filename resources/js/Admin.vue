<script setup>
import { ref, computed, onMounted } from "vue";
import {
    Settings,
    LayoutGrid,
    Coffee,
    MessagesSquare,
    LogOut,
    Trash2,
    Pencil,
    Plus,
    UploadCloud,
    Star,
    X,
    ArrowRight,
} from "lucide-vue-next";
import CategoryIcon from "./CategoryIcon.vue";
import { menu, load, api, alertBox, fa, final, icons, number } from "./shared";
const links = [
    ["", "تنظیمات کافه", Settings],
    ["products", "محصولات", Coffee],
    ["categories", "دسته‌بندی‌ها", LayoutGrid],
    ["feedback", "نظر مشتریان", MessagesSquare],
];
const [, , page = "", action, id] = location.pathname.split("/");
const title = links.find((l) => l[0] === page)?.[1];
const auth = ref(null),
    busy = ref(false),
    login = ref({}),
    reviews = ref([]),
    form = ref({}),
    gallery = ref([]),
    query = ref(""),
    missing = ref(""),
    filter = ref(""),
    custom = ref(false),
    branding = ref({ ...menu.brand }),
    dragging = ref(false);
const list = computed(() =>
    menu[page]?.filter(
        (x) =>
            x.name.includes(query.value) &&
            (!missing.value ||
                (missing.value === "price"
                    ? x.price == null
                    : !x.images.length)) &&
            (!filter.value || x.category_id === filter.value),
    ),
);
const slug = computed(() => {
    const base =
        form.value.name
            ?.trim()
            .toLowerCase()
            .replace(/[^\p{L}\p{N}]+/gu, "-")
            .replace(/^-|-$/g, "") || "";
    let value = base,
        i = 2;
    while (menu.products.some((p) => p.id != id && p.slug === value))
        value = base + "-" + i++;
    return value;
});
onMounted(async () => {
    auth.value = (await api("/session")).admin;
    if (!auth.value) return;
    if (page === "feedback") reviews.value = await api("/manage/feedback");
    if (action) {
        const item = menu[page]?.find((x) => x.id == id);
        if (!item && action !== "create") return location.replace("/admin");
        form.value = item
            ? { ...item }
            : {
                  category_id: "",
                  discount: 0,
                  icon: "coffee",
                  name: "",
                  price: "",
                  slug: "",
              };
        custom.value = Boolean(item);
        gallery.value = (item?.images || []).map((src) => ({ src }));
    }
});
async function run(work) {
    if (busy.value) return;
    busy.value = true;
    try {
        await work();
    } catch (e) {
        await alertBox(e.message, "error");
    } finally {
        busy.value = false;
    }
}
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
async function remove(item) {
    if (await alertBox("«" + item.name + "» حذف شود؟", "warning", true))
        run(async () => {
            await api("/manage/" + page + "/" + item.id, {}, "DELETE");
            await load();
            alertBox("حذف شد");
        });
}
function files(input) {
    for (const file of input) {
        if (
            gallery.value.length >= 8 ||
            file.size > 4194304 ||
            !["image/jpeg", "image/png", "image/webp"].includes(file.type)
        )
            return alertBox(
                "حداکثر ۸ عکس JPG، PNG یا WebP، هرکدام تا ۴ مگابایت",
                "warning",
            );
        gallery.value.push({ src: URL.createObjectURL(file), file });
    }
}
function save() {
    run(async () => {
        const data = new FormData();
        const fields =
            page === "products"
                ? ["name", "category_id", "description", "price", "discount"]
                : ["name", "icon"];
        fields.forEach((k) => data.append(k, form.value[k] ?? ""));
        if (page === "products") {
            data.append(
                "slug",
                custom.value ? form.value.slug || "" : slug.value,
            );
            gallery.value.forEach((img, i) => {
                data.append("gallery[]", img.file ? "f" + i : img.src);
                if (img.file) data.append("photos[f" + i + "]", img.file);
            });
        }
        await api("/manage/" + page + (id ? "/" + id : ""), data);
        await alertBox("ذخیره شد");
        location.href = "/admin/" + page;
    });
}
function brandSave(e) {
    const data = new FormData(e.target);
    for (const k of ["logo", "favicon"]) if (!data.get(k)?.size) data.delete(k);
    run(async () => {
        await api("/manage/brand", data);
        await alertBox("تنظیمات ذخیره شد");
        location.reload();
    });
}
</script>
<template>
    <div
        v-if="auth === false"
        class="min-h-screen grid place-items-center px-4"
    >
        <form class="form panel w-full max-w-sm" @submit.prevent="signIn">
            <img
                class="size-16 mx-auto rounded-xl"
                :src="menu.brand.logo || '/media/icon-192.png'"
                alt=""
            />
            <h2 class="text-center">ورود به مدیریت کافه {{ menu.brand.fa }}</h2>
            <label
                >ایمیل<input
                    v-model="login.email"
                    required
                    type="email"
                    autocomplete="username"
                    dir="ltr"
            /></label>
            <label
                >رمز عبور<input
                    v-model="login.password"
                    required
                    type="password"
                    autocomplete="current-password"
                    dir="ltr"
            /></label>
            <button class="btn" :disabled="busy">ورود</button
            ><a href="/" class="text-center">بازگشت به منو</a>
        </form>
    </div>
    <div v-else-if="auth" class="md:flex min-h-screen">
        <aside>
            <a class="flex items-center gap-3 text-xl font-bold" href="/"
                ><img
                    class="size-11 rounded-lg"
                    :src="menu.brand.logo || '/media/icon-192.png'"
                    alt=""
                />کافه {{ menu.brand.fa }}</a
            >
            <div>
                <a
                    v-for="[key, label, icon] in links"
                    :key="key"
                    :class="{ current: page === key }"
                    :href="'/admin' + (key ? '/' + key : '')"
                    ><component :is="icon" :size="20" />{{ label }}</a
                >
                <button @click="logout"><LogOut :size="20" />خروج</button>
            </div>
        </aside>
        <main class="admin min-w-0 grow max-w-5xl mx-auto p-4 lg:p-10">
            <div class="flex items-center justify-between mb-6">
                <h1 class="font-black text-2xl">{{ title }}</h1>
                <a v-if="action" :href="'/admin/' + page" class="flex gap-2"
                    ><ArrowRight />بازگشت</a
                >
                <a
                    v-else-if="['products', 'categories'].includes(page)"
                    :href="'/admin/' + page + '/create'"
                    class="btn"
                    ><Plus /> افزودن
                    {{ page === "products" ? "محصول" : "دسته" }}</a
                >
            </div>
            <form v-if="!page" class="panel form" @submit.prevent="brandSave">
                <label
                    >نام فارسی کافه<input
                        name="fa"
                        maxlength="60"
                        required
                        v-model="branding.fa"
                /></label>
                <label
                    >نام انگلیسی کافه<input
                        name="en"
                        maxlength="60"
                        required
                        v-model="branding.en"
                        dir="ltr"
                /></label>
                <div
                    v-for="key in ['logo', 'favicon']"
                    :key="key"
                    class="flex items-center gap-4 flex-wrap"
                >
                    <img
                        class="size-16 object-contain rounded-xl"
                        :src="branding[key] || '/media/icon-192.png'"
                        alt=""
                    />
                    <label class="min-w-0 flex-1"
                        >{{ key === "logo" ? "لوگو" : "آیکون مرورگر (Favicon)"
                        }}<input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            :name="key"
                    /></label>
                    <label v-if="branding[key]"
                        ><input
                            type="checkbox"
                            :name="'remove_' + key"
                            value="1"
                        />
                        حذف</label
                    >
                </div>
                <small>فرمت JPG، PNG یا WebP، حداکثر ۴ مگابایت</small>
                <button class="btn" :disabled="busy">ذخیره تنظیمات</button>
            </form>
            <template v-else-if="page === 'feedback'"
                ><p v-if="!reviews.length">هنوز نظری ثبت نشده است.</p>
                <div
                    v-for="r in reviews"
                    :key="r.id"
                    class="panel mb-4 break-words"
                >
                    <div class="flex flex-wrap gap-4 text-sm">
                        <a :href="'tel:' + r.phone">{{ r.phone }}</a
                        ><a :href="'mailto:' + r.email">{{ r.email }}</a
                        ><time>{{
                            new Date(
                                r.created_at.replace(" ", "T") + "Z",
                            ).toLocaleString("fa-IR")
                        }}</time>
                    </div>
                    <p class="mt-4 whitespace-pre-wrap">{{ r.message }}</p>
                </div></template
            >
            <form v-else-if="action" class="panel form" @submit.prevent="save">
                <h2>
                    {{ id ? "ویرایش" : "افزودن" }}
                    {{ page === "products" ? "محصول" : "دسته‌بندی" }}
                </h2>
                <template v-if="page === 'products'">
                    <label
                        >دسته‌بندی<select required v-model="form.category_id">
                            <option value="" disabled>انتخاب دسته‌بندی</option>
                            <option
                                v-for="c in menu.categories"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select></label
                    >
                    <label
                        class="drop"
                        :class="{ 'bg-green-100': dragging }"
                        @dragover.prevent="dragging = true"
                        @dragleave="dragging = false"
                        @drop.prevent="
                            dragging = false;
                            files($event.dataTransfer.files);
                        "
                        ><UploadCloud /> تصاویر را اینجا رها کنید یا برای انتخاب
                        بزنید
                        <small>تا ۸ تصویر، هر تصویر حداکثر ۴ مگابایت</small>
                        <input
                            class="sr-only"
                            type="file"
                            multiple
                            accept="image/png,image/jpeg,image/webp"
                            @change="
                                files($event.target.files);
                                $event.target.value = '';
                            "
                    /></label>
                    <div v-if="gallery.length" class="flex flex-wrap gap-3">
                        <div v-for="(img, i) in gallery" :key="img.src">
                            <img
                                :src="img.src"
                                class="size-24 rounded-xl object-cover"
                                alt=""
                            />
                            <div class="flex justify-between mt-2">
                                <button
                                    type="button"
                                    class="flex items-center gap-1 text-xs"
                                    @click="
                                        gallery.unshift(...gallery.splice(i, 1))
                                    "
                                >
                                    <Star
                                        :size="17"
                                        :fill="!i ? '#eba931' : 'none'"
                                    />{{ !i ? "اصلی" : "اول شود" }}</button
                                ><button
                                    aria-label="حذف عکس"
                                    type="button"
                                    @click="gallery.splice(i, 1)"
                                >
                                    <X :size="18" />
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
                <label
                    >نام<input required maxlength="70" v-model="form.name"
                /></label>
                <template v-if="page === 'products'">
                    <label
                        >نامک یکتا (slug)<input
                            maxlength="160"
                            :value="custom ? form.slug : slug"
                            @input="
                                custom = true;
                                form.slug = $event.target.value;
                            "
                    /></label>
                    <button
                        type="button"
                        class="text-sm text-right text-orange-800"
                        @click="custom = false"
                    >
                        ساخت مجدد نامک از روی نام
                    </button>
                    <label
                        >توضیحات و ترکیبات<textarea
                            v-model="form.description"
                            maxlength="3000"
                            rows="4"
                        ></textarea>
                    </label>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <label
                            >قیمت (هزار تومان)<input
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9۰-۹٠-٩]*"
                                placeholder="مثلاً ۱۰۰"
                                :value="form.price"
                                @input="
                                    form.price = number($event.target.value)
                                "
                        /></label>
                        <label
                            >درصد تخفیف<input
                                type="number"
                                min="0"
                                max="100"
                                v-model="form.discount"
                                required
                        /></label>
                    </div>
                    <p>
                        قیمت نهایی‌
                        {{
                            form.price == null || form.price === ""
                                ? "استعلام قیمت"
                                : fa(final(form) * 1000) + " تومان"
                        }}
                    </p></template
                >
                <div v-else class="flex gap-2 flex-wrap">
                    <button
                        v-for="icon in icons"
                        :key="icon"
                        :aria-label="icon"
                        type="button"
                        class="rounded-xl border p-2"
                        :class="
                            form.icon === icon
                                ? 'bg-green-100'
                                : 'border-stone-200'
                        "
                        @click="form.icon = icon"
                    >
                        <CategoryIcon :icon="icon" />
                    </button>
                </div>
                <button class="btn" :disabled="busy">ذخیره</button>
            </form>
            <div v-else class="panel">
                <div class="form mb-4">
                    <input
                        placeholder="جستجو بر اساس نام"
                        v-model="query"
                    /><select v-if="page === 'products'" v-model="filter">
                        <option value="">همه دسته‌ها</option>
                        <option
                            v-for="c in menu.categories"
                            :key="c.id"
                            :value="c.id"
                        >
                            {{ c.name }}
                        </option></select
                    ><select v-if="page === 'products'" v-model="missing">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="price">بدون قیمت</option>
                        <option value="photo">بدون عکس</option>
                    </select>
                </div>
                <div
                    v-for="item in list"
                    :key="item.id"
                    class="flex gap-3 items-center border-b border-stone-200 py-4 text-sm"
                >
                    <img
                        v-if="item.images?.length"
                        :src="item.images[0]"
                        class="size-12 object-cover rounded-xl"
                        alt=""
                    /><CategoryIcon
                        v-else
                        :icon="
                            item.icon ||
                            menu.categories.find(
                                (c) => c.id === item.category_id,
                            )?.icon
                        "
                    />
                    <div class="grow">
                        {{ item.name
                        }}<small
                            v-if="page === 'products'"
                            class="block text-stone-500"
                            >{{
                                menu.categories.find(
                                    (c) => c.id === item.category_id,
                                )?.name
                            }}
                            ·
                            {{
                                item.price == null
                                    ? "بدون قیمت"
                                    : fa(final(item) * 1000) + " تومان"
                            }}</small
                        >
                    </div>
                    <a
                        :aria-label="'ویرایش ' + item.name"
                        :href="'/admin/' + page + '/edit/' + item.id"
                        ><Pencil :size="20" /></a
                    ><button
                        :aria-label="'حذف ' + item.name"
                        class="text-red-700 p-2"
                        @click="remove(item)"
                    >
                        <Trash2 :size="20" />
                    </button>
                </div>
                <p v-if="!list?.length">موردی یافت نشد.</p>
            </div>
        </main>
    </div>
</template>
