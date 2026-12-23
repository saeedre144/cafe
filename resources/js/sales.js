export const phone = "09301282363";
export const displayPhone = phone.replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[d]);
export const paused = window.store.paused;
export const expired = (p) => p.expires_on && p.expires_on < window.store.today;
export const near = (p) =>
  p.expires_on &&
  !expired(p) &&
  Date.parse(p.expires_on) - Date.parse(window.store.today) <= 30 * 86400000;
export const sellable = (p) =>
  p && p.available && !expired(p) && p.stock >= (p.unit === "weight" ? 100 : 1);
export const ask = (p) => paused || p?.inquiry;
export async function inquire() {
  const Swal = (await import("./dialog")).default;
  return Swal.fire({
    titleText: "استعلام قیمت روز",
    html: `<p>برای استعلام قیمت با کارشناس فروش طاق تماس بگیرید.</p><a class="btn phoneLink" href="tel:${phone}">تماس با ${displayPhone}</a>`,
    imageUrl: "/media/taaq-latte.svg",
    imageWidth: 76,
    imageHeight: 76,
    showConfirmButton: false,
    showCloseButton: true,
    background: "#fffaf2",
    color: "#174437",
  });
}
