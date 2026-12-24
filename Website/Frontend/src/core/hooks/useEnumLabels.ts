import { useSyncExternalStore } from "react";
import { useTranslation } from "react-i18next";
import { enumCatalogVersion, onEnumCatalogChange } from "../utils/enumCatalog";
import { enumLabel } from "../utils/enumLabels";

/**
 * Changes with the language and with the server's lists. Enum labels are read from outside React,
 * so the React Compiler would otherwise keep the old text on screen after a language switch.
 */
function useLabelsVersion(): string {
  const { i18n } = useTranslation();
  const version = useSyncExternalStore(onEnumCatalogChange, enumCatalogVersion);
  return `${i18n?.language}:${version}`;
}

// The version isn't read: it is an argument so that a new one gives a new result.
const labelFor =
  (_version: string, label: typeof enumLabel): typeof enumLabel =>
  (group, id, fallback) =>
    label(group, id, fallback);

const copyOf = <T extends object>(_version: string, options: T[]): T[] => options.map((option) => ({ ...option }));

/** enumLabel for the text a component shows. Table column renderers can call enumLabel directly. */
export function useEnumLabel(): typeof enumLabel {
  return labelFor(useLabelsVersion(), enumLabel);
}

/** An option list built with labelled(), current for the language and the server's values. */
export function useEnumOptions<T extends object>(options: T[]): T[] {
  return copyOf(useLabelsVersion(), options);
}
