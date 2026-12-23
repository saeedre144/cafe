<script setup>
import { pages } from "./routes";
import Sortable from "sortablejs";
import { ref, onMounted, onUnmounted, computed } from "vue";
import {
  GripVertical,
  ChevronUp,
  ChevronDown,
  Save,
  Undo2,
} from "lucide-vue-next";
import { fa, api, alertBox, cover } from "./shared";
const props = defineProps(["categories", "initial"]);
const emit = defineEmits(["saved"]);
const list = ref(),
  items = ref([...props.categories]),
  busy = ref(false);
const parent = (id) => props.categories.find((x) => x.id === id);
function visible(c) {
  while (c) {
    if (!c.active) return false;
    c = parent(c.parent_id);
  }
  return true;
}
const selected = ref(props.initial || null);
const changed = computed(
  () =>
    selected.value !== (props.initial || null) ||
    items.value.some((c, i) => c.id !== props.categories[i]?.id),
);
function move(from, to) {
  if (busy.value || from === to || to < 0 || to >= items.value.length) return;
  const copy = items.value.slice();
  copy.splice(to, 0, copy.splice(from, 1)[0]);
  items.value = copy;
}
let sorter;
onMounted(() => {
  sorter = Sortable.create(list.value, {
    animation: 160,
    handle: ".handle",
    ghostClass: "moving",
    fallbackTolerance: 4,
    onEnd({ item, oldIndex, newIndex }) {
      if (oldIndex === newIndex) return;
      item.remove();
      list.value.insertBefore(item, list.value.children[oldIndex] || null);
      move(oldIndex, newIndex);
    },
  });
});
onUnmounted(() => sorter?.destroy());
async function save() {
  if (busy.value) return;
  busy.value = true;
  try {
    await api("/manage/category-order", {
      ids: items.value.map((x) => x.id),
      default: selected.value,
    });
    emit("saved", selected.value);
    await alertBox("چیدمان فروشگاه ذخیره شد");
  } catch (e) {
    await alertBox(e.message, "error");
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <form class="order-layout" @submit.prevent="save">
    <section class="panel">
      <h2>ترتیب تب‌های محصولات</h2>
      <p class="hint">
        دسته را از دستگیره بکشید یا از فلش‌ها استفاده کنید. گروه‌بندی والد و
        فرزند حفظ می‌شود.
      </p>
      <div ref="list" class="sort-list">
        <div class="sort-item" v-for="(c, i) in items" :key="c.id">
          <span class="handle" title="برای جابه‌جایی بکشید"
            ><GripVertical :size="20"
          /></span>
          <small>{{ fa(i + 1) }}</small>
          <img
            class="size-11 rounded-xl object-cover"
            :src="cover(c).src"
            alt=""
          />
          <div class="grow min-w-0">
            <b>{{ c.name }}</b>
            <div class="text-xs mt-1 text-stone-500">
              {{ parent(c.parent_id)?.name || "دسته اصلی" }}
              <span v-if="!visible(c)"> · پنهان</span
              ><strong
                class="text-emerald-800"
                v-if="selected === c.id && visible(c)"
              >
                · پیش‌فرض</strong
              >
            </div>
          </div>
          <div class="move-arrows">
            <button
              type="button"
              :aria-label="'بالا بردن ' + c.name"
              :disabled="!i || busy"
              @click="move(i, i - 1)"
            >
              <ChevronUp :size="17" />
            </button>
            <button
              type="button"
              :aria-label="'پایین بردن ' + c.name"
              :disabled="i === items.length - 1 || busy"
              @click="move(i, i + 1)"
            >
              <ChevronDown :size="17" />
            </button>
          </div>
        </div>
      </div>
    </section>
    <section class="panel form">
      <label
        >نمایش اولیه در صفحه خانه
        <select v-model="selected" :disabled="busy">
          <option :value="null">همه محصولات</option>
          <option v-for="c in items.filter(visible)" :key="c.id" :value="c.id">
            {{ c.name }}
          </option>
        </select>
      </label>
      <p class="hint">
        با باز شدن فروشگاه، محصولات این دسته نمایش داده می‌شوند. صفحه «محصولات»
        همچنان همه کالاها را نشان می‌دهد.
      </p>
      <div class="flex flex-wrap gap-2">
        <button class="btn" :disabled="!changed || busy">
          <Save :size="17" />ذخیره چیدمان
        </button>
        <button
          type="button"
          class="soft"
          :disabled="!changed || busy"
          @click="
            items = [...categories];
            selected = initial || null;
          "
        >
          <Undo2 :size="17" />بازنشانی
        </button>
      </div>
      <a
        :href="pages.home"
        target="_blank"
        rel="noopener"
        class="text-sm text-emerald-800"
        >مشاهده صفحه خانه ↗</a
      >
    </section>
  </form>
</template>
<style scoped>
.order-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.65fr) minmax(270px, 1fr);
  gap: 20px;
  align-items: start;
}
.sort-list {
  display: grid;
  gap: 8px;
  margin-top: 20px;
}
.sort-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px;
  border: 1px solid #e8e5de;
  border-radius: 14px;
  background: white;
  font-size: 14px;
}
.sort-item small {
  font-variant-numeric: tabular-nums;
  color: #827969;
}
.handle {
  padding: 10px 4px;
  cursor: grab;
  color: #627971;
  touch-action: none;
}
.moving {
  background: #e2f0e9;
  border-color: #629d8c;
}
.move-arrows {
  display: flex;
  gap: 4px;
}
.move-arrows button {
  padding: 8px;
  background: #f3f5f2;
  border-radius: 8px;
}
.move-arrows button:disabled {
  opacity: 0.3;
}
@media (max-width: 1020px) {
  .order-layout {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 600px) {
  .sort-item {
    gap: 6px;
    padding: 6px;
    font-size: 13px;
  }
  .sort-item small {
    display: none;
  }
  .move-arrows {
    flex-direction: column;
  }
  .sort-item img {
    width: 34px;
    height: 34px;
  }
}
</style>
