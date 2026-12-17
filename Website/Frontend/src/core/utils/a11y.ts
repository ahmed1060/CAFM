import type { KeyboardEvent } from "react";
import i18n from "@/core/lib/i18n";

/**
 * For an element that is clickable but not a button (a card, a row, a chip): it can be
 * reached with Tab and pressed with Enter or Space, which clicks it (A11Y-01, P1-41).
 * Spread it before onClick: <Box {...keyboardClick} onClick={...}>.
 */
export const keyboardClick = {
  role: "button",
  tabIndex: 0,
  onKeyDown: (event: KeyboardEvent<Element>) => {
    if (event.target !== event.currentTarget) return;
    if (event.key === "Enter" || event.key === " ") {
      event.preventDefault();
      // dispatchEvent, not click(): an SVG icon has no click() method.
      event.currentTarget.dispatchEvent(new MouseEvent("click", { bubbles: true, cancelable: true }));
    }
  },
} as const;

/** The spoken name of an icon-only button (A11Y-02), from translation.json's "a11y". */
export function a11yLabel(key: string): string {
  return i18n.t(`a11y.${key}`);
}
