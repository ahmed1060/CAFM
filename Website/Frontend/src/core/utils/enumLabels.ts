import i18n from "@/core/lib/i18n";
import { enumValues, onEnumCatalogChange } from "./enumCatalog";

/** The server's own name for a value, in the current language. */
function serverLabel(group: string, id: string | number): string | undefined {
  const value = enumValues(group).find((item) => String(item.id) === String(id));
  return i18n.language?.startsWith("ar") ? value?.name.ar : value?.name.en;
}

/**
 * The label of an enum value in the current language, keyed by its id: the app's translation
 * (translation.json → enums.<group>.<id>), then the server's label for a value this build
 * doesn't know, then the fallback (CLS-11, CLS-12, P1-42).
 */
export function enumLabel(group: string, id: string | number | null | undefined, fallback = ""): string {
  if (id === null || id === undefined || id === "") return fallback;
  return i18n.t(`enums.${group}.${id}`, { defaultValue: serverLabel(group, id) ?? fallback });
}

interface LabelledOptions {
  /** Values this list leaves out on purpose, so the server's list doesn't bring them back. */
  leaveOut?: (string | number)[];
  /** What a value known only to the server gets besides its value and label (an icon …). */
  extra?: Record<string, unknown>;
}

/**
 * The same option list with its label read through enumLabel whenever it is used, so every
 * screen that shows `option.label` (or `status`) follows the language without changes.
 *
 * Values the server has and this build doesn't are added at the end, in gray where the list has
 * colours. The array itself never changes, so importing it once is enough.
 */
export function labelled<T extends { value: string | number }, K extends keyof T & string = "label" & keyof T>(
  group: string,
  items: T[],
  key: K = "label" as K,
  { leaveOut = [], extra = {} }: LabelledOptions = {},
): T[] {
  const withLabel = (item: T): T => {
    const fallback = String(item[key]);
    const copy = { ...item };
    Object.defineProperty(copy, key, {
      get: () => enumLabel(group, item.value, fallback),
      enumerable: true,
      configurable: true,
    });
    return copy;
  };

  const list = items.map(withLabel);
  const known = new Set([...items.map((item) => item.value), ...leaveOut].map(String));
  const valuesAreText = typeof items[0]?.value === "string";
  const base = { ...(items.some((item) => "color" in item) ? { color: "gray" } : {}), ...extra };

  const addServerValues = () => {
    for (const { id } of enumValues(group)) {
      if (known.has(String(id))) continue;
      known.add(String(id));
      list.push(withLabel({ ...base, value: valuesAreText ? String(id) : id, [key]: String(id) } as unknown as T));
    }
  };

  addServerValues();
  onEnumCatalogChange(addServerValues);

  return list;
}
