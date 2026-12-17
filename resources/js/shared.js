import { reactive } from "vue";
export const menu = reactive({ categories: [], products: [], brand: {} });
export const fa = (n) => Number(n).toLocaleString("fa-IR");
export const final = (p) => (p.price * (100 - p.discount)) / 100;
export const number = (s) =>
    s.replace(/[۰-۹٠-٩]/g, (x) => String(x.charCodeAt(0) & 15));
export const icons = [
    "coffee",
    "cold",
    "leaf",
    "tea",
    "shake",
    "cake",
    "ice",
    "more",
    "bean",
    "fruit",
    "cookie",
    "juice",
];
export async function load() {
    const r = await fetch("/menu.json");
    if (!r.ok) throw Error("بارگذاری منو انجام نشد");
    Object.assign(menu, await r.json());
}
export async function api(url, data, method = data ? "POST" : "GET") {
    const headers = { Accept: "application/json" };
    if (method !== "GET") {
        const s = await (await fetch("/session")).json();
        headers["X-CSRF-TOKEN"] = s.token;
        if (!(data instanceof FormData)) {
            headers["Content-Type"] = "application/json";
            data = JSON.stringify(data);
        }
    }
    const r = await fetch(url, { method, headers, body: data });
    const res = await r.json().catch(() => ({}));
    if (res.errors) {
        const key = Object.keys(res.errors)[0]?.split(".")[0];
        const msg = {
            name: "نام را بررسی کنید. نام دسته باید یکتا باشد.",
            price: "قیمت را به صورت عدد صحیح و مثبت وارد کنید.",
            discount: "تخفیف باید عدد صحیح بین صفر و صد باشد.",
            category_id: "یک دسته‌بندی معتبر انتخاب کنید.",
            phone: "شماره تماس معتبر وارد کنید.",
            captcha: "چهار حرف انگلیسی تصویر را وارد کنید.",
            message: "پیام را وارد کنید.",
            photos: "تصویر معتبر تا ۴ مگابایت و حداکثر ۵۰۰۰ پیکسل انتخاب کنید.",
            email:
                url === "/login"
                    ? "ایمیل یا رمز عبور اشتباه است."
                    : "نشانی ایمیل صحیح وارد کنید.",
        };
        throw Error(
            msg[key] || "اطلاعات وارد شده یا اندازه تصویر را بررسی کنید.",
        );
    }
    if (!r.ok)
        throw Error(
            {
                403: "لطفاً دوباره وارد شوید.",
                419: "نشست منقضی شده، صفحه را تازه کنید.",
                429: "کمی بعد دوباره تلاش کنید.",
            }[r.status] ||
                Object.values(res.errors || {})[0]?.[0] ||
                res.message ||
                "ارتباط با سرور برقرار نشد",
        );
    return res;
}
export async function alertBox(title, icon = "success", confirm = false) {
    const Swal = (await import("./dialog.js")).default;
    return (
        await Swal.fire({
            titleText: title,
            icon,
            showCancelButton: confirm,
            confirmButtonText: confirm ? "حذف شود" : "باشه",
            cancelButtonText: "انصراف",
            confirmButtonColor: confirm ? "#af4931" : "#145348",
            cancelButtonColor: "#82695c",
            background: "#fffdf8",
            color: "#203f36",
            timer: icon === "success" ? 1500 : undefined,
        })
    ).isConfirmed;
}
