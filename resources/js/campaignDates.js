import { toGregorian, toJalaali, isValidJalaaliDate } from "jalaali-js";
const pad = (n) => String(n).padStart(2, "0");
export function jalali(s) {
  const { jy, jm, jd } = toJalaali(...s.slice(0, 10).split("-").map(Number));
  return [jy, pad(jm), pad(jd)].join("/");
}
export function gregorian(s) {
  const [y, m, d] = s.trim().split(/[/-]/).map(Number);
  if (
    !/^\d{4}[/-]\d{1,2}[/-]\d{1,2}$/.test(s.trim()) ||
    y < 1300 ||
    y > 1600 ||
    !isValidJalaaliDate(y, m, d)
  )
    throw Error("تاریخ شمسی معتبر وارد کنید، مثل ۱۴۰۵/۱۰/۰۱");
  const { gy, gm, gd } = toGregorian(y, m, d);
  return [gy, pad(gm), pad(gd)].join("-");
}
