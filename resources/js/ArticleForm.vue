<script setup>
const siteHost = window.location.host;
import { ref, computed } from "vue";
import {
  FilePenLine,
  Image,
  Search,
  Save,
  Eye,
  Send,
  NotebookPen,
} from "lucide-vue-next";
import Editor from "./Editor.vue";
import Media from "./Media.vue";
import JournalSeo from "./JournalSeo.vue";
import { fa, url } from "./shared";
const post = defineModel({ required: true });
defineProps(["slug", "products", "articles", "library", "busy"]);
const emit = defineEmits(["save", "slug", "automatic"]);
const loading = ref(false),
  media = ref(),
  editor = ref();
const original = post.value.id && post.value.active ? url(post.value) : null;
const words = computed(() =>
  fa(
    (post.value.body || "")
      .replace(/<[^>]*>|&nbsp;/g, " ")
      .trim()
      .split(/\s+/)
      .filter(Boolean).length,
  ),
);
</script>
<template>
  <form
    class="article-form form"
    @submit.prevent="!loading && !busy && emit('save')"
  >
    <div class="article-column">
      <section class="panel form">
        <h2 class="group-heading"><FilePenLine />اطلاعات مقاله</h2>
        <label
          >عنوان اصلی مقاله <span class="hint">· H1</span>
          <input
            required
            maxlength="150"
            v-model="post.name"
            placeholder="عنوانی روشن و کوتاه برای خواننده"
        /></label>
        <div class="two-fields">
          <label
            >موضوع<input
              maxlength="80"
              v-model="post.topic"
              placeholder="مثلاً راهنمای خرید"
          /></label>
          <label
            >نویسنده <span class="hint">· اختیاری</span
            ><input
              maxlength="100"
              v-model="post.author"
              placeholder="قهوه طاق"
          /></label>
        </div>
      </section>
      <section class="panel form">
        <h2 class="group-heading">
          <NotebookPen />متن مقاله
          <small class="mr-auto hint">{{ words }} واژه</small>
        </h2>
        <Editor
          v-model="post.body"
          ref="editor"
          :products="products"
          :articles="articles"
          @pick="media.open('editor')"
        />
      </section>
      <section class="panel form">
        <h2 class="group-heading"><Image />تصویر شاخص</h2>
        <Media
          v-model="post.gallery"
          ref="media"
          kind="blog"
          :title="post.name"
          :library="library"
          @insert="editor.insert($event)"
          @busy="loading = $event"
        />
      </section>
      <section class="panel form">
        <h2 class="group-heading"><Search />نمایش در جست‌وجو</h2>
        <div>
          <div class="flex items-center justify-between gap-2">
            <label for="articleSlug">نامک صفحه</label>
            <button
              type="button"
              class="inline-action"
              @click="emit('automatic')"
            >
              ساخت از عنوان
            </button>
          </div>
          <input
            id="articleSlug"
            maxlength="160"
            dir="ltr"
            :value="slug"
            @input="emit('slug', $event.target.value)"
            placeholder="article-name"
          />
          <small class="hint" v-if="original"
            >تغییر نامک، لینک قبلی را از دسترس خارج می‌کند.</small
          >
        </div>
        <label
          >عنوان جست‌وجو
          <span class="hint"
            >· در صورت خالی بودن، عنوان اصلی استفاده می‌شود</span
          >
          <input
            v-model="post.seo_title"
            maxlength="150"
            :placeholder="post.name || 'عنوان مقاله'"
        /></label>
        <label
          >توضیحات متا و خلاصه مقاله
          <span class="hint">· {{ fa(post.meta?.length || 0) }} نویسه</span>
          <textarea
            v-model="post.meta"
            maxlength="320"
            rows="3"
            placeholder="خلاصه مقاله را در یک یا دو جمله بنویسید."
          ></textarea>
        </label>
        <div class="preview-box">
          <b>پیش‌نمایش تقریبی نتیجه گوگل</b>
          <small dir="ltr" class="block text-left mt-3"
            >{{ siteHost }}/blog/{{ slug }}</small
          >
          <p class="text-blue-800 text-lg mt-1">
            {{ post.seo_title?.trim() || post.name || "عنوان مقاله" }} | مجله
            طاق
          </p>
          <p class="text-sm leading-7 text-stone-600">
            {{ post.meta || "توضیحات متا اینجا دیده می‌شود." }}
          </p>
        </div>
      </section>
    </div>
    <div class="article-controls">
      <section class="panel form">
        <h2 class="group-heading"><Send />انتشار</h2>
        <label
          >وضعیت مقاله<select v-model="post.active">
            <option :value="true">منتشر شده</option>
            <option :value="false">پیش‌نویس</option>
          </select></label
        >
        <label
          >اولویت نمایش<input
            required
            type="number"
            v-model.number="post.priority"
            min="0"
            max="100000"
          /><small class="hint"
            >عدد کوچک‌تر زودتر نمایش داده می‌شود.</small
          ></label
        >
        <a
          v-if="original"
          :href="original"
          class="flex items-center gap-2 inline-action"
          target="_blank"
          rel="noopener"
          ><Eye :size="17" />دیدن نسخه منتشرشده</a
        >
        <div class="submit-strip">
          <button class="btn w-full" :disabled="busy || loading">
            <Save :size="18" />{{
              loading
                ? "در حال آپلود…"
                : busy
                  ? "در حال ذخیره…"
                  : !post.active
                    ? "ذخیره پیش‌نویس"
                    : original
                      ? "ذخیره تغییرات"
                      : "انتشار مقاله"
            }}
          </button>
        </div>
      </section>
      <JournalSeo v-model="post" :slug="slug" />
    </div>
  </form>
</template>
