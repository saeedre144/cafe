const key = "taaq-v1";
self.addEventListener("install", (event) =>
    event.waitUntil(self.skipWaiting()),
);
self.addEventListener("activate", (event) =>
    event.waitUntil(
        (async () => {
            for (const name of await caches.keys())
                if (name.startsWith("taaq-") && name !== key)
                    await caches.delete(name);
            await self.clients.claim();
            await warm().catch(() => {});
        })(),
    ),
);
async function warm() {
    const cache = await caches.open(key);
    const doc = await fetch("/");
    const html = await doc.clone().text();
    await cache.put("/", doc);
    const assets = [
        ...html.matchAll(/(?:href|src)="([^"]*\/build\/[^"]+)"/g),
    ].map((m) => m[1]);
    await Promise.allSettled(
        [
            ...assets,
            "/about",
            "/manifest.webmanifest",

            "/media/icon-192.png",
            "/media/icon-512.png",
            "/menu.json",
        ].map((path) => cache.add(path)),
    );
    const menu = await (await cache.match("/menu.json")).json();
    const local = [
        ...new Set(
            [
                ...menu.products.flatMap((p) => p.images),
                menu.brand.logo,
                menu.brand.favicon,
            ].filter((src) => src?.startsWith("/media/")),
        ),
    ];
    await Promise.allSettled(local.map((src) => cache.add(src)));
    for (const url of assets.filter((url) => url.includes(".css"))) {
        const css = await (await cache.match(url)).text();
        for (const m of css.matchAll(/url\(["']?([^"')]+\.(?:woff2|webp))/g))
            await cache.add(new URL(m[1], new URL(url, self.location.origin)));
    }
}
self.addEventListener("fetch", (event) => {
    const req = event.request,
        url = new URL(req.url),
        path = url.pathname;
    if (
        req.method !== "GET" ||
        url.origin !== location.origin ||
        !(
            [
                "/",
                "/home",
                "/about",
                "/menu.json",
                "/manifest.webmanifest",
            ].includes(path) || /^\/(media|build)\//.test(path)
        )
    )
        return;
    event.respondWith(
        (async () => {
            const cache = await caches.open(key),
                saved = await cache.match(req);
            if (saved && /^\/(media|build)\//.test(path)) return saved;
            try {
                const res = await fetch(req);
                if (res.ok) await cache.put(req, res.clone());
                return res;
            } catch (e) {
                return (
                    saved ||
                    (path === "/home"
                        ? await cache.match("/")
                        : Response.error())
                );
            }
        })(),
    );
});
