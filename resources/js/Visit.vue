<script setup>
import { pages } from "./routes";
import { ref } from "vue";
import {
  ArrowUpLeft,
  Coffee,
  MapPin,
  Phone,
  Navigation,
  Copy,
  Check,
  Bean,
  BookOpen,
  MessageCircle,
  Store,
} from "lucide-vue-next";
import { phone, displayPhone } from "./sales";
import { menu } from "./shared";
defineProps({ about: Boolean });
const address =
  "شیراز، خیابان طالقانی، در مجاورت بازار وکیل، جنب دیوار حمام وکیل، کافه طاق";
const map =
  "https://www.google.com/maps/search/?api=1&query=" +
  encodeURIComponent(address);
const feedback = ref("");
async function copyPhone() {
  try {
    await navigator.clipboard.writeText(phone);
    feedback.value = "شماره کپی شد";
  } catch {
    feedback.value = "برای کپی، شماره را لمس کنید و نگه دارید.";
  }
  setTimeout(() => (feedback.value = ""), 3000);
}
</script>
<template>
  <div class="visit" :class="{ story: about }">
    <section class="visitHero">
      <div class="visitCopy">
        <span class="visitTag"
          ><Coffee :size="19" />{{ about ? "درباره ما" : "تماس با ما" }}</span
        >
        <template v-if="about">
          <h1>از طاقِ شیراز<br />تا فنجان شما</h1>
          <p>
            کافه طاق در خیابان طالقانی شیراز، در مجاورت محیط بازار وکیل و جنب
            دیوار حمام وکیل قرار دارد. پشت پیشخوان، برای پیشنهاد قهوه از شما
            می‌پرسیم چه طعمی دوست دارید و قهوه را چطور دم می‌کنید.
          </p>
          <p>
            اینجا هم می‌توانید دانه‌ها را با هم مقایسه کنید، سهم عربیکا و
            روبوستا را تغییر بدهید و آسیاب مناسب دستگاهتان را انتخاب کنید.
          </p>
          <a class="visitAction" :href="pages.blend"
            ><Bean :size="19" />ساخت میکس دلخواه<ArrowUpLeft :size="18"
          /></a>
        </template>
        <template v-else>
          <h1>با طاق در تماس باشید</h1>
          <p>
            برای انتخاب قهوه، استعلام موجودی یا پیگیری سفارش، مستقیم با ما تماس
            بگیرید.
          </p>
          <div class="callLine">
            <a :href="'tel:' + phone" dir="ltr">{{ displayPhone }}</a>
            <button
              aria-label="کپی شماره تماس"
              title="کپی شماره"
              @click="copyPhone"
            >
              <Check v-if="feedback === 'شماره کپی شد'" /><Copy v-else />
            </button>
          </div>
          <small role="status">{{ feedback }}</small>
          <a class="visitAction" :href="'tel:' + phone"
            ><Phone :size="18" />تماس با پشتیبانی فروش</a
          >
        </template>
      </div>
      <div class="visitPhoto">
        <img
          src="/media/journal-buy-coffee-shiraz.webp"
          alt="قهوه و حال‌وهوای شیراز"
          fetchpriority="high"
        />
        <span><MapPin :size="16" />شیراز، خیابان طالقانی</span>
      </div>
    </section>
    <section class="visitLinks" aria-label="راه‌های ارتباط و دسترسی">
      <a :href="map" target="_blank" rel="noopener"
        ><Navigation />
        <h2>مسیر کافه</h2>
        <p>{{ address }}</p>
        <strong>نمایش روی نقشه <ArrowUpLeft /></strong
      ></a>
      <a :href="menu"
        ><Store />
        <h2>منوی کافه طاق</h2>
        <p>پیش از آمدن، نوشیدنی‌ها و دسرها را ببینید.</p>
        <strong>مشاهدهٔ منو <ArrowUpLeft /></strong
      ></a>
      <a v-if="about" :href="'tel:' + phone"
        ><MessageCircle />
        <h2>مشاورهٔ خرید</h2>
        <p>برای انتخاب دانه و درجهٔ آسیاب تماس بگیرید.</p>
        <strong
          ><b dir="ltr">{{ displayPhone }}</b
          ><Phone /></strong
      ></a>
      <a v-else :href="pages.blog"
        ><BookOpen />
        <h2>راهنمای خرید قهوه</h2>
        <p>از تفاوت دانه‌ها تا انتخاب ترکیب مناسب.</p>
        <strong>مطالعهٔ مجله <ArrowUpLeft /></strong
      ></a>
    </section>
  </div>
</template>
