// Run with node tests/offline.mjs against a running development server.
import assert from "node:assert/strict";
const origin = process.env.TEST_URL || "http://127.0.0.1:8001";
const events = {},
  cache = new Map(),
  resolve = (x) => new URL(x.url || x, origin).href;
globalThis.location = new URL(origin);
globalThis.self = {
  location,
  clients: { claim: async () => {} },
  addEventListener: (n, cb) => (events[n] = cb),
};
const online = fetch;
globalThis.fetch = async (x) => online(resolve(x));
globalThis.caches = {
  keys: async () => [],
  open: async () => ({
    match: async (x) => cache.get(resolve(x))?.clone(),
    put: async (x, r) => cache.set(resolve(x), r),
    add: async (x) => {
      let r = await fetch(x);
      assert(r.ok);
      cache.set(resolve(x), r);
    },
  }),
};
await import("../public/sw.js");
await new Promise((done) => events.activate({ waitUntil: done }));
const load = async (path) =>
  new Promise((done) =>
    events.fetch({ request: new Request(resolve(path)), respondWith: done }),
  );
const paths = ["/", "/products", "/blog", "/blend", "/media/icon-192.png"];
for (const path of paths) assert((await load(path)).ok, path);
globalThis.fetch = async () => {
  throw Error("offline");
};
for (const path of paths) assert((await load(path)).ok, path);
for (const path of ["/manage", "/admin", "/session", "/cart", "/captcha"]) {
  let handled = false;
  events.fetch({
    request: new Request(resolve(path)),
    respondWith: () => {
      handled = true;
    },
  });
  assert(!handled);
}
console.log("Offline cache OK:", cache.size);
