<script setup>
import { current as post, articles, cover, url, fa } from "./shared";
import { Clock3, List, ArrowLeft } from "lucide-vue-next";
const published = post.published_at || post.created_at;
const date = (s) =>
  new Date(s).toLocaleDateString("fa-IR", {
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "Asia/Tehran",
  });
const minutes = Math.max(
  1,
  Math.ceil(
    post.body
      .replace(/<[^>]*>/g, " ")
      .trim()
      .split(/\s+/).length / 175,
  ),
);
const more = articles
  .filter((x) => x.id !== post.id)
  .sort(
    (a, b) => Number(b.topic === post.topic) - Number(a.topic === post.topic),
  )
  .slice(0, 2);
</script>
<template>
  <article class="journal">
    <div class="text-center">
      <div
        class="inline-flex items-center gap-2 text-sm text-orange-900 font-bold"
      >
        <span class="w-6 h-px bg-orange-800"></span>{{ post.topic || "مجله طاق"
        }}<span class="w-6 h-px bg-orange-800"></span>
      </div>
      <h1>{{ post.name }}</h1>
      <div
        class="flex flex-wrap justify-center items-center gap-x-4 gap-y-2 text-sm text-stone-600"
      >
        <span>{{ post.author || "قهوه طاق" }}</span>
        <time :datetime="published">{{ date(published) }}</time>
        <time
          v-if="date(published) !== date(post.updated_at)"
          :datetime="post.updated_at"
          >به‌روزرسانی {{ date(post.updated_at) }}</time
        >
        <span class="inline-flex items-center gap-1"
          ><Clock3 :size="15" />{{ fa(minutes) }} دقیقه مطالعه</span
        >
      </div>
    </div>
    <img
      v-if="post.gallery.length"
      class="journal-photo"
      :src="cover(post).src"
      :alt="cover(post).alt"
      fetchpriority="high"
    />
    <div class="reading">
      <details v-if="post.outline?.length > 1">
        <summary><List :size="19" />در این مطلب</summary>
        <a v-for="(h, i) in post.outline" :key="h.id" :href="'#' + h.id"
          >{{ fa(i + 1) }}. {{ h.label }}</a
        >
      </details>
      <div class="rich" v-html="post.body"></div>
      <div v-if="more.length" class="mt-10 border-t border-stone-200 pt-6">
        <h2 class="mb-4">در ادامه بخوانید</h2>
        <a
          v-for="a in more"
          :key="a.id"
          class="panel flex items-center gap-3 mb-3 font-bold"
          :href="url(a)"
        >
          <img
            :src="cover(a).src"
            :alt="cover(a).alt"
            loading="lazy"
            class="size-16 rounded-lg object-cover"
          />{{ a.name }}<ArrowLeft class="shrink-0 mr-auto" :size="17" />
        </a>
      </div>
    </div>
  </article>
</template>
<style scoped>
.journal {
  max-width: 980px;
  margin: 2.2rem auto 4rem;
}

.journal h1 {
  max-width: 790px;
  margin: 12px auto;
  font-size: clamp(1.45rem, 3.7vw, 2.4rem);
  line-height: 1.6;
  text-wrap: balance;
  color: #17493f;
}
.journal-photo {
  width: 100%;
  aspect-ratio: 2.2;
  object-fit: cover;
  border-radius: 22px;
  margin: 1.7rem 0 2rem;
}
.reading {
  max-width: 735px;
  margin: auto;
}
details {
  border: 1px solid #d5e0d6;
  background: #f0f5ee;
  padding: 0.8rem 1rem;
  border-radius: 15px;
  margin-bottom: 1.6rem;
}
summary {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  font-weight: bold;
  color: #17493f;
}
summary:after {
  content: "+";
  margin-right: auto;
  font-size: 20px;
}
details[open] summary:after {
  content: "−";
}
details a {
  display: block;
  color: #175344;
  margin: 0.8rem 0 0;
  font-size: 15px;
}
.rich {
  font-size: clamp(1rem, 1.7vw, 1.12rem);
  color: #403933;
  overflow-wrap: anywhere;
}
.rich :deep(p) {
  margin-bottom: 1.15em;
}
.rich :deep(h2),
.rich :deep(h3) {
  line-height: 1.8;
  scroll-margin-top: 6rem;
}
.rich :deep(h2) {
  font-size: 1.38em;
  color: #17493f;
  margin-top: 1.7em;
  margin-bottom: 0.6em;
}
.rich :deep(h3) {
  font-size: 1.12em;
  margin: 1.3em 0 0.45em;
}
.rich :deep(a) {
  text-underline-offset: 5px;
  text-decoration-thickness: 1px;
}
.rich :deep(blockquote) {
  background: #fff0df;
  border-radius: 12px;
  padding: 1rem;
  margin-block: 1.4em;
}
.rich :deep(blockquote p) {
  margin: 0;
}
.rich :deep(li) {
  margin-bottom: 0.65em;
}
@media (max-width: 640px) {
  .journal-photo {
    aspect-ratio: 1.55;
    border-radius: 15px;
    margin: 1.2rem 0;
  }
  .journal {
    margin-top: 1.6rem;
  }
}
</style>
