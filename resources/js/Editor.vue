<script setup>
import { Link2, FolderOpen } from "lucide-vue-next";
import Quill from "quill";
import "quill/dist/quill.snow.css";
import { ref, onMounted } from "vue";
import { url, alertBox } from "./shared";
const model = defineModel();
const props = defineProps(["products", "articles"]);
const emit = defineEmits(["pick"]);
const box = ref(),
  link = ref(""),
  label = ref(""),
  mode = ref("product"),
  linkBox = ref();
function toggleLink() {
  if (!linkBox.value.open) return;
  if (pos?.length) label.value = editor.getText(pos.index, pos.length);
}
const Block = Quill.import("blots/block/embed");
class Movie extends Block {
  static blotName = "movie";
  static tagName = "video";
  static create(src) {
    const el = super.create();
    el.setAttribute("controls", "");
    el.setAttribute("src", src);
    return el;
  }
  static value(el) {
    return el.getAttribute("src");
  }
}
Quill.register(Movie, true);
let editor, pos;
onMounted(() => {
  editor = new Quill(box.value, {
    theme: "snow",
    placeholder: "متن را اینجا بنویسید...",
    formats: [
      "header",
      "bold",
      "italic",
      "underline",
      "strike",
      "list",
      "blockquote",
      "link",
      "image",
      "movie",
    ],
    modules: {
      toolbar: [
        [{ header: [2, 3, 4, false] }],
        ["bold", "italic", "underline", "strike"],
        [{ list: "ordered" }, { list: "bullet" }],
        ["blockquote", "link", "clean"],
      ],
    },
  });
  editor.clipboard.dangerouslyPasteHTML(model.value || "");
  editor.on("selection-change", (s) => {
    if (s) pos = s;
  });
  editor.on("text-change", () => (model.value = editor.getSemanticHTML()));
});
function insert(m) {
  const i = pos?.index ?? editor.getLength() - 1;
  editor.insertEmbed(i, m.type === "video" ? "movie" : "image", m.src);
  if (m.type === "image") {
    editor.formatText(i, 1, "alt", m.alt || "");
    const [leaf] = editor.getLeaf(i + 1);
    if (leaf?.domNode?.tagName === "IMG")
      leaf.domNode.setAttribute("alt", m.alt || "");
  }
  editor.setSelection(i + 1);
  pos = { index: i + 1, length: 0 };
  model.value = editor.getSemanticHTML();
}
function anchor() {
  if (!link.value || !label.value.trim())
    return alertBox("متن و مقصد لینک را وارد کنید", "warning");
  const i = pos?.index ?? editor.getLength() - 1;
  if (!/^(?:https?:\/\/|\/(?!\/)|#)[^\s\\]*$/i.test(link.value))
    return alertBox("لینک را با / یا https:// شروع کنید", "warning");
  if (pos?.length) editor.deleteText(i, pos.length);
  editor.insertText(i, label.value, { link: link.value });
  linkBox.value.open = false;
  editor.setSelection(i + label.value.length);
  pos = { index: i + label.value.length, length: 0 };
  label.value = "";
  link.value = "";
}
defineExpose({ insert });
</script>
<template>
  <section class="editor">
    <div class="editor-heading">
      <b v-if="!articles">محتوای کامل</b>
      <small v-else class="hint"
        >برای بخش‌ها از تیتر ۲ و برای زیرتیترها از تیتر ۳ استفاده کنید.</small
      >
      <button type="button" class="soft" @click="emit('pick')">
        <FolderOpen :size="16" />درج رسانه
      </button>
    </div>
    <div ref="box"></div>
    <details ref="linkBox" class="link-box" @toggle="toggleLink">
      <summary>
        <Link2 :size="18" />درج لینک به محصول، مقاله یا نشانی دیگر
      </summary>
      <div class="form">
        <small class="hint"
          >محل لینک را در متن انتخاب کنید و سپس متن قابل کلیک و مقصد آن را مشخص
          کنید.</small
        >
        <div class="two-fields">
          <label
            >متن لینک<input
              v-model="label"
              placeholder="مثلاً خرید قهوه برزیل"
              @keydown.enter.prevent="anchor"
          /></label>
          <label
            >نوع مقصد<select v-model="mode" @change="link = ''">
              <option value="product">محصول</option>
              <option v-if="articles" value="article">مقاله</option>
              <option value="custom">نشانی دلخواه</option>
            </select></label
          >
        </div>
        <label v-if="mode === 'custom'"
          >نشانی لینک<input
            v-model.trim="link"
            dir="ltr"
            placeholder="https://…"
            @keydown.enter.prevent="anchor"
        /></label>
        <label v-else
          >{{ mode === "product" ? "انتخاب محصول" : "انتخاب مقاله" }}
          <select v-model="link">
            <option value="">انتخاب کنید</option>
            <option
              v-for="p in mode === 'product' ? products : articles"
              :key="p.id"
              :value="url(p)"
            >
              {{ p.name }}
            </option>
          </select></label
        >
        <button type="button" class="btn justify-self-start" @click="anchor">
          درج لینک در متن
        </button>
      </div>
    </details>
  </section>
</template>
