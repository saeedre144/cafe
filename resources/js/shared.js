import { sellable, ask } from "./sales";
import { ref } from "vue";
export const { items, comments, menu } = window.store;
export const list = (k) => items.filter((x) => x.kind === k);
export const cats = list("categories"),
  products = list("products"),
  articles = list("blog").sort(
    (a, b) => a.priority - b.priority || b.id - a.id,
  ),
  banners = list("banners");
export const current = items.find((x) => x.id === window.store.current);
export const path = location.pathname.split("/")[1];
export const url = (p) =>
  p.url || window.pageRoutes[p.kind] + "/" + encodeURIComponent(p.slug);
export const fa = (n) =>
  Number(n).toLocaleString("fa-IR", { maximumFractionDigits: 2 });
export const price = (n) => fa(n) + " تومان";
export const amount = (p, q) =>
  Math.round(
    (p.price * q * (100 - p.discount)) / (p.unit === "weight" ? 100000 : 100),
  );
export const cover = (p) =>
  p?.gallery.find((m) => m.type === "image") || {
    src: "/media/icon-512.png",
    alt: p?.name,
  };
export const unit = (p) => (p.unit === "weight" ? "گرم" : "عدد");
export const weights = [100, 250, 500, 1000, 1500, 2000, 3000];
export const digits = (s) =>
  s.replace(/[۰-۹٠-٩]/g, (x) => String(x.charCodeAt(0) & 15));
export const states = {
  pending: "در انتظار تأیید",
  confirmed: "تأیید شده",
  packing: "در حال آماده‌سازی",
  sent: "ارسال شده",
  delivered: "تحویل شده",
  cancelled: "لغو شده",
};
export function branch(all, id = null, level = 0) {
  return all
    .filter((x) => x.parent_id === id)
    .flatMap((x) => [{ ...x, level }, ...branch(all, x.id, level + 1)]);
}
export async function alertBox(title, icon = "success", ask = false) {
  const Swal = (await import("./dialog")).default;
  return (
    await Swal.fire({
      titleText: title,
      icon,
      showCancelButton: ask,
      confirmButtonText: ask ? "تأیید" : "باشه",
      cancelButtonText: "انصراف",
      confirmButtonColor: ask ? "#af4931" : "#145348",
      background: "#fffcf6",
      color: "#203f36",
      timer: icon === "success" ? 1350 : undefined,
    })
  ).isConfirmed;
}
export async function api(route, body, method = body ? "POST" : "GET") {
  const headers = { Accept: "application/json" };
  if (method !== "GET") {
    headers["X-CSRF-TOKEN"] = (await (await fetch("/session")).json()).token;
    headers["Content-Type"] = "application/json";
  }
  const r = await fetch(route, { headers, method, body: JSON.stringify(body) });
  const json = await r.json().catch(() => ({}));
  if (!r.ok && json.errors) {
    const field = Object.keys(json.errors)[0].split(".")[0];
    const hints = {
      name: "نام معتبر وارد کنید.",
      phone: "شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.",
      email:
        route === "/login"
          ? "ایمیل یا رمز عبور اشتباه است."
          : "ایمیل معتبر وارد کنید.",
      postal: "کد پستی باید ده رقم باشد.",
      address: "نشانی کامل را بنویسید.",
      stock: "موجودی معتبر وارد کنید.",
      price: "قیمت باید عدد صحیح و مثبت باشد.",
      captcha: "چهار حرف انگلیسی تصویر را وارد کنید.",
      gallery: "فایل یا تصویر انتخاب‌شده را بررسی کنید.",
      parent_id: "دسته‌بندی را انتخاب کنید.",
      body: "حجم محتوا زیاد است. تصاویر را از فایل‌منیجر درج کنید.",
    };
    throw Error(hints[field] || "اطلاعات واردشده را بررسی کنید.");
  }
  if (!r.ok)
    throw Error(
      {
        429: "کمی بعد دوباره تلاش کنید",
        403: "لطفاً دوباره وارد شوید",
        419: "صفحه را تازه کنید",
      }[r.status] ||
        Object.values(json.errors || {})[0]?.[0] ||
        json.message ||
        "خطای ارتباط با سرور",
    );
  return json;
}
export const cart = ref(JSON.parse(localStorage.getItem("taaq-cart") || "[]"));
export function persist() {
  localStorage.setItem("taaq-cart", JSON.stringify(cart.value));
}
export function add(lines) {
  const all = [...cart.value, ...lines];
  for (const id of new Set(all.map((x) => x.id))) {
    const p = products.find((x) => x.id === id);
    if (
      !sellable(p) ||
      ask(p) ||
      all.filter((x) => x.id === id).reduce((a, l) => a + l.qty, 0) > p.stock
    ) {
      alertBox("موجودی کافی نیست. سبد خرید را بررسی کنید.", "warning");
      return false;
    }
  }
  cart.value = all;
  persist();
  return true;
}
export const uid = () =>
  crypto.randomUUID?.() ||
  "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) =>
    (c === "x"
      ? (Math.random() * 16) | 0
      : (8 + Math.random() * 4) | 0
    ).toString(16),
  );

export const grinding = {
  whole: "دانه کامل",
  home: "آسیاب برای دستگاه خانگی",
  moka: "آسیاب برای موکاپات",
};
