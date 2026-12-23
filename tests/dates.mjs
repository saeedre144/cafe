import assert from "node:assert/strict";
import { jalali, gregorian } from "../resources/js/campaignDates.js";
assert.equal(jalali("2026-12-22 12:00:00"), "1405/10/01");
assert.equal(gregorian("1405/10/01"), "2026-12-22");
assert.equal(gregorian("1403/12/30"), "2025-03-20");
assert.throws(() => gregorian("1404/12/30"));
assert.throws(() => gregorian("1405/07/31"));
console.log("Jalali dates OK");
