// Run with node tests/offline.mjs against a running development server.
import assert from "node:assert/strict";
const origin = process.env.TEST_URL || "http://127.0.0.1:8000";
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
globalThis.fetch = async () => {
    throw Error("offline");
};
for (const p of [
    "/",
    "/home",
    "/about",
    "/menu.json",
    "/manifest.webmanifest",
    ...cache.keys(),
]) {
    const r = await new Promise((done) =>
        events.fetch({ request: new Request(resolve(p)), respondWith: done }),
    );
    assert(r.ok, p);
    if (p === "/menu.json") assert(Array.isArray((await r.json()).products));
}
for (const ext of [".woff2", ".webp", ".js", ".css"])
    assert(
        [...cache.keys()].some((x) => x.includes("/build/") && x.endsWith(ext)),
    );
console.log("Offline cache OK:", cache.size);
