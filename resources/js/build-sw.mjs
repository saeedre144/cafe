import { readFile, writeFile } from "node:fs/promises";
import { createHash } from "node:crypto";
import { minify } from "terser";
const source = await readFile("resources/js/sw.js", "utf8");
const manifest = await readFile("public/build/manifest.json", "utf8");
const version = createHash("sha256")
    .update(manifest + source)
    .digest("hex")
    .slice(0, 12);
const { code } = await minify(source.replace("taaq-v1", "taaq-" + version));
await writeFile("public/sw.js", code);
