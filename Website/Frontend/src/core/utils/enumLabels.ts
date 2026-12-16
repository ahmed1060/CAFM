import i18n from "@/core/lib/i18n";

/**
 * The label of an enum value in the current language, keyed by its id
 * (translation.json → enums.<group>.<id>), with the English label as fallback
 * (CLS-11, P1-42).
 */
export function enumLabel(group: string, id: string | number, fallback: string): string {
  return i18n.t(`enums.${group}.${id}`, { defaultValue: fallback });
}

/**
 * The same option list with its label read through enumLabel whenever it is used, so every
 * screen that shows `option.label` (or `status`) follows the language without changes.
 */
export function labelled<T extends { value: string | number }, K extends keyof T & string = "label" & keyof T>(
  group: string,
  items: T[],
  key: K = "label" as K,
): T[] {
  return items.map((item) => {
    const fallback = String(item[key]);
    const copy = { ...item };
    Object.defineProperty(copy, key, {
      get: () => enumLabel(group, item.value, fallback),
      enumerable: true,
      configurable: true,
    });
    return copy;
  });
}
