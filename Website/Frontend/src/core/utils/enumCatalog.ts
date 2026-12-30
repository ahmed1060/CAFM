/**
 * The server's fixed lists (statuses, types, priorities …) from GET /meta/enums (CLS-12, IC-15).
 * The last answer is kept in the browser, so the lists are complete from the first screen of the
 * next visit, and an older server or a failed request only means the app's own lists are shown.
 */
export interface EnumValue {
  id: string | number;
  name: { en: string; ar: string };
}

export type EnumCatalog = Record<string, EnumValue[]>;

const STORAGE_KEY = "enum-catalog";

const isEnumValue = (value: unknown): value is EnumValue => {
  const item = value as EnumValue | null;
  return (
    (typeof item?.id === "string" || typeof item?.id === "number") &&
    typeof item.name?.en === "string" &&
    typeof item.name?.ar === "string"
  );
};

/** Keeps only what has the expected shape: a bad answer must never break a screen. */
function clean(data: unknown): EnumCatalog {
  if (!data || typeof data !== "object") return {};
  return Object.fromEntries(
    Object.entries(data)
      .filter((entry): entry is [string, unknown[]] => Array.isArray(entry[1]))
      .map(([group, values]) => [group, values.filter(isEnumValue)]),
  );
}

function readSaved(): EnumCatalog {
  try {
    return clean(JSON.parse(localStorage.getItem(STORAGE_KEY) ?? "{}"));
  } catch {
    return {};
  }
}

let catalog = readSaved();
let version = 0;
const listeners = new Set<() => void>();

export function setEnumCatalog(data: unknown): void {
  catalog = clean(data);
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(catalog));
  } catch {
    // Storage full or blocked: the lists still work until the page is closed.
  }
  version += 1;
  listeners.forEach((listener) => listener());
}

/** Returns the function that stops listening. */
export function onEnumCatalogChange(listener: () => void): () => void {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

/** Changes every time the lists do. */
export function enumCatalogVersion(): number {
  return version;
}

export function enumValues(group: string): EnumValue[] {
  return catalog[group] ?? [];
}
