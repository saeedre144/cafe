<script setup>
import { computed } from "vue";
import { ListChecks, CircleCheck, Circle } from "lucide-vue-next";
import { fa } from "./shared";
const post = defineModel();
const props = defineProps({ slug: String });
const title = computed(
  () => post.value.seo_title?.trim() || post.value.name || "",
);
const doc = computed(() =>
  new DOMParser().parseFromString(post.value.body || "", "text/html"),
);
const checks = computed(() => {
  const content = doc.value;
  const links = Array.from(content.links).filter(
    (x) => x.textContent.trim().length > 2,
  );
  return [
    [!!title.value && !!props.slug, "عنوان و نامک مقاله"],
    [!!post.value.meta?.trim(), "توضیح متای اختصاصی برای این صفحه"],
    [
      !!content.querySelector("h2") && !content.querySelector("h1"),
      "تیتر بخش‌ها با H2",
    ],
    [
      !!post.value.gallery[0]?.alt?.trim() &&
        Array.from(content.images).every((i) => i.alt.trim()),
      "تصویر شاخص و متن جایگزین برای تصاویر",
    ],
    [
      links.some(
        (a) =>
          a.pathname.startsWith("/products/") && a.origin === location.origin,
      ),
      "لینک با متن توصیفی به محصول مرتبط",
    ],
    [
      links.some(
        (a) =>
          a.pathname.startsWith("/blog/") &&
          a.origin === location.origin &&
          a.pathname !== "/blog/" + props.slug,
      ),
      "ارجاع به مقاله‌ای دیگر در مجله",
    ],
    [
      links.some(
        (a) => a.protocol === "https:" && a.origin !== location.origin,
      ),
      "لینک به منبع خارجی در صورت نیاز",
    ],
  ];
});
const done = computed(() => checks.value.filter(([ok]) => ok).length);
</script>
<template>
  <section class="panel seo-check">
    <h2 class="group-heading"><ListChecks />بررسی سئو</h2>
    <div class="flex items-center justify-between text-sm mt-4 mb-2">
      <span>موارد تکمیل‌شده</span
      ><b>{{ fa(done) }} از {{ fa(checks.length) }}</b>
    </div>
    <div class="h-1.5 rounded-full bg-stone-100 mb-4">
      <div
        class="h-full rounded-full bg-emerald-700"
        :style="{ width: (100 * done) / checks.length + '%' }"
      ></div>
    </div>
    <ul>
      <li v-for="[ok, label] in checks" :key="label" :class="{ complete: ok }">
        <component :is="ok ? CircleCheck : Circle" :size="16" />{{ label }}
      </li>
    </ul>
    <p class="hint mt-4">
      این فهرست راهنماست. تاریخ‌ها، آدرس اصلی و اسکیماهای مقاله و مسیر صفحه
      خودکار ساخته می‌شوند.
    </p>
  </section>
</template>
