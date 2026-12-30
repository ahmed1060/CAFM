import i18n from "./i18n";

/**
 * A validation message for a zod rule that lives outside a component. zod asks for it when the
 * rule fails, so it follows the language on the screen, not the one the file was loaded in.
 */
export const message = (key: string) => ({ error: () => i18n.t(key) });
