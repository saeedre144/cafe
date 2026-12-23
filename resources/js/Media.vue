<script setup>
import { ref, computed } from "vue";
import { api, alertBox, fa } from "./shared";
const props = defineProps(["library", "kind", "title"]);
const gallery = defineModel();
const emit = defineEmits(["insert", "busy"]);
const dialog = ref(),
  target = ref("gallery"),
  queue = ref([]),
  drag = ref(false),
  term = ref("");
const multi = computed(() => props.kind === "products");
const accepts = computed(() =>
  multi.value || target.value === "editor"
    ? "image/webp,image/jpeg,image/png,video/mp4,video/webm"
    : "image/jpeg,image/png,image/webp",
);
function open(mode = "gallery") {
  target.value = mode;
  dialog.value.showModal();
}
defineExpose({ open });
function choose(file) {
  if (target.value === "editor") {
    emit("insert", file);
    dialog.value.close();
    return;
  }
  if (!multi.value) gallery.value = [];
  if (
    gallery.value.length >= 16 ||
    gallery.value.some((m) => m.src === file.src)
  )
    return;
  gallery.value.push({ ...file, alt: file.alt || props.title });
  dialog.value.close();
}
async function remove(file) {
  if (!(await alertBox("فایل از کتابخانه حذف شود؟", "warning", true))) return;
  try {
    await api("/manage/media/" + file.id, {}, "DELETE");
    props.library.splice(props.library.indexOf(file), 1);
  } catch (e) {
    alertBox(e.message, "error");
  }
}
async function upload(input, inside = false) {
  if (!input.length || queue.value.some((x) => x.busy)) return;
  if (!inside) target.value = "gallery";
  const files = Array.from(input);
  if (
    !inside &&
    ((!multi.value && files.length > 1) ||
      (multi.value && files.length + gallery.value.length > 16))
  )
    return alertBox("تعداد فایل بیش از ظرفیت است.", "warning");
  queue.value = files.map((f) => ({ name: f.name, p: 0, busy: true }));
  emit("busy", true);
  try {
    const { token } = await api("/session");
    for (const [i, file] of files.entries()) {
      const row = queue.value[i];
      try {
        if (!accepts.value.split(",").includes(file.type))
          throw Error("فرمت نامعتبر");
        const media = await new Promise((ok, fail) => {
          const x = new XMLHttpRequest(),
            body = new FormData();
          body.append("file", file);
          x.open("POST", "/manage/media");
          x.setRequestHeader("X-CSRF-TOKEN", token);
          x.setRequestHeader("Accept", "application/json");
          x.responseType = "json";
          x.upload.onprogress = (e) => {
            if (e.lengthComputable)
              row.p = Math.min(98, Math.floor((100 * e.loaded) / e.total));
          };
          x.onload = () =>
            x.status === 200
              ? ok(x.response)
              : fail(Error(x.response?.message || "خطای آپلود"));
          x.onerror = () => fail(Error("ارتباط قطع شد"));
          x.send(body);
        });
        props.library.unshift(media);
        row.p = 100;
        if (!inside) choose(media);
      } catch (e) {
        row.error = e.message;
      } finally {
        row.busy = false;
      }
    }
  } catch (e) {
    alertBox(e.message, "error");
  } finally {
    queue.value.forEach((x) => (x.busy = false));
    emit("busy", false);
  }
}
</script>
<template>
  <div>
    <div class="flex items-center justify-between mb-2">
      <b>{{ multi ? "گالری تصاویر و ویدیو" : "تصویر" }}</b><button
        type="button"
        class="soft"
        @click="open()"
      >
        کتابخانه فایل‌ها
      </button>
    </div>
    <label
      class="drop"
      :class="{ over: drag }"
      @dragover.prevent="drag = true"
      @dragleave="drag = false"
      @drop.prevent="
        drag = false;
        upload($event.dataTransfer.files);
      "
    >
      فایل را رها کنید یا برای انتخاب بزنید
      <small
        >{{
          kind === "banners"
            ? "پوستر ۱۸۰۰ × ۶۰۰، سوژه سمت چپ"
            : kind === "blog"
              ? "جلد ۱۲۰۰ × ۸۰۰"
              : "عکس مربعی ۱۲۰۰ × ۱۲۰۰"
        }}
        · JPG، PNG یا WebP تا ۸ مگابایت · تبدیل خودکار به WebP</small
      >
      <small v-if="multi">تا ۱۶ فایل · ویدیو MP4 یا WebM تا ۳۲ مگابایت</small>
      <input
        hidden
        type="file"
        :multiple="multi"
        :accept="multi ? 'image/*,video/mp4,video/webm' : 'image/*'"
        @change="
          upload($event.target.files);
          $event.target.value = '';
        "
    /></label>
    <div v-for="row in queue" class="text-sm">
      {{ row.name }} <progress max="100" :value="row.p"></progress>
      {{ row.error || (row.p === 100 ? "تکمیل شد" : fa(row.p) + "٪") }}
    </div>
    <div
      class="flex gap-3 items-center my-3"
      v-for="(m, i) in gallery"
      :key="m.src"
    >
      <img
        v-if="m.type === 'image'"
        class="size-16 rounded-lg object-cover"
        :src="m.src"
        alt=""
      /><video v-else class="w-20" :src="m.src" controls></video>
      <label class="grow"
        >متن جایگزین (Alt)<input
          v-model="m.alt"
          :placeholder="title"
          maxlength="220"
      /></label>
      <button
        type="button"
        v-if="multi"
        @click="gallery.unshift(...gallery.splice(i, 1))"
      >
        {{ i ? "اول شود" : "اصلی" }}
      </button>
      <button type="button" class="danger" @click="gallery.splice(i, 1)">
        حذف
      </button>
    </div>
    <dialog ref="dialog">
      <div class="flex justify-between">
        <h2>مدیریت فایل‌ها</h2>
        <button type="button" @click="dialog.close()">بستن ×</button>
      </div>
      <input placeholder="جستجوی فایل" v-model="term" />
      <label
        class="drop my-4"
        @dragover.prevent
        @drop.prevent="upload($event.dataTransfer.files, true)"
        >آپلود فایل جدید · عکس تا ۸ و ویدیو تا ۳۲ مگابایت<input
          type="file"
          :accept="accepts"
          multiple
          hidden
          @change="
            upload($event.target.files, true);
            $event.target.value = '';
          "
      /></label>
      <div v-for="row in queue">
        {{ row.name }} <progress max="100" :value="row.p"></progress
        >{{ row.error || fa(row.p) + "٪" }}
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div
          v-for="m in library.filter(
            (m) =>
              m.alt.includes(term) &&
              (target === 'editor' || multi || m.type === 'image'),
          )"
          :key="m.id"
        >
          <button type="button" class="w-full" @click="choose(m)">
            <img
              v-if="m.type === 'image'"
              class="aspect-square object-cover rounded-xl w-full"
              :src="m.src"
              :alt="m.alt"
            /><video v-else :src="m.src" class="aspect-square"></video
            >انتخاب</button
          ><input v-model="m.alt" aria-label="متن جایگزین" /><button
            type="button"
            class="danger text-xs"
            @click="remove(m)"
          >
            حذف از کتابخانه
          </button>
        </div>
      </div>
    </dialog>
  </div>
</template>
