const key = "store-v1";
self.addEventListener("install", (e) => e.waitUntil(self.skipWaiting()));
self.addEventListener("activate", (e) =>
  e.waitUntil(
    (async () => {
      for (const k of await caches.keys())
        if (k.startsWith("store-") && k !== key) await caches.delete(k);
      await self.clients.claim();
    })(),
  ),
);
self.addEventListener("fetch", (e) => {
  const u = new URL(e.request.url);
  if (
    u.origin !== location.origin ||
    e.request.method !== "GET" ||
    e.request.headers.has("range")
  )
    return;
  const asset = /^\/(media|build)\//.test(u.pathname);
  if (
    !asset &&
    !/^\/(|products|categories|blog|blend|about|contact)(\/[^/]+)?$/.test(
      u.pathname,
    )
  )
    return;
  e.respondWith(
    (async () => {
      const c = await caches.open(key),
        old = await c.match(e.request);
      if (asset && old) return old;
      try {
        const r = await fetch(e.request);
        if (r.ok && r.status === 200) await c.put(e.request, r.clone());
        return r;
      } catch {
        return old || Response.error();
      }
    })(),
  );
});
