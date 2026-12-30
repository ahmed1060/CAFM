// @vitest-environment node
import { describe, expect, it } from "vitest";

// A key the code asks for and the files do not have shows on the screen as "actions.delete", or in
// English on an Arabic screen. Both used to happen; these two checks keep them out.
const localeFiles = import.meta.glob<string>("/public/locales/*/*.json", {
  query: "?raw",
  import: "default",
  eager: true,
});
const sources = import.meta.glob<string>(["/src/**/*.{ts,tsx}", "!/src/**/*.test.*"], {
  query: "?raw",
  import: "default",
  eager: true,
});
const PLURAL = /_(zero|one|two|few|many|other)$/;

type Tree = { [key: string]: string | Tree };
const keysOf = (tree: Tree, prefix = ""): string[] =>
  Object.entries(tree).flatMap(([key, value]) =>
    typeof value === "string"
      ? [prefix + key]
      : [prefix + key, ...keysOf(value, `${prefix}${key}.`)],
  );
const load = (lang: string) =>
  Object.fromEntries(
    Object.entries(localeFiles)
      .filter(([path]) => path.includes(`/${lang}/`))
      .map(([path, text]) => [
        path.split("/").pop()!.replace(".json", ""),
        new Set(keysOf(JSON.parse(text.replace(/^\uFEFF/, ""))).map((k) => k.replace(PLURAL, ""))),
      ]),
  );
const en = load("en");
const ar = load("ar");

/** Static keys only: a key built from a value (`t(\`status.${id}\`)`) cannot be read here. */
function askedFor(source: string): string[] {
  const code = source.replace(/\/\*[\s\S]*?\*\/|^\s*\/\/.*$/gm, "");
  const hooks = new Map<string, string>();
  for (const [, names, args] of code.matchAll(/const\s*\{([^}]*)\}\s*=\s*useTranslation\(([^)]*)\)/g)) {
    const name = /\bt\s*:\s*(\w+)/.exec(names)?.[1] ?? (/\bt\b/.test(names) ? "t" : null);
    if (!name) continue;
    const ns = /^\s*\[?\s*"(\w+)"/.exec(args)?.[1] ?? "translation";
    const prefix = /keyPrefix:\s*"([\w.]+)"/.exec(args)?.[1];
    // Two components in one file may each have their own `t`; those are left out.
    const at = `${ns}:${prefix ? `${prefix}.` : ""}`;
    hooks.set(name, hooks.has(name) && hooks.get(name) !== at ? "" : at);
  }
  const calls = /(i18n\.t|\bt\w*)\(\s*"([\w.:-]+)"(?:,\s*\{\s*ns:\s*"(\w+)")?/g;
  return [...code.matchAll(calls)].flatMap(([, fn, key, ns]) => {
    if (ns) return [`${ns}:${key}`];
    if (key.includes(":")) return [key];
    const at = fn === "i18n.t" ? "translation:" : hooks.get(fn);
    return at ? [at + key] : [];
  });
}

describe("translations", () => {
  it("has the same keys in English and Arabic", () => {
    const only = (a: typeof en, b: typeof en) =>
      Object.entries(a).flatMap(([ns, keys]) => [...keys].filter((k) => !b[ns]?.has(k)).map((k) => `${ns}:${k}`));
    expect({ onlyEnglish: only(en, ar), onlyArabic: only(ar, en) }).toEqual({ onlyEnglish: [], onlyArabic: [] });
  });

  it("has every key the screens ask for", () => {
    // So an empty glob can never pass for "nothing is missing".
    expect(Object.keys(sources).length).toBeGreaterThan(300);
    expect(en.translation.size).toBeGreaterThan(100);
    const missing = Object.entries(sources).flatMap(([file, source]) =>
      askedFor(source)
        .filter((full) => {
          const [ns, key] = full.split(/:(.*)/);
          return !en[ns]?.has(key);
        })
        .map((full) => `${file} ${full}`),
    );
    expect(missing).toEqual([]);
  });
});
