import type { BaseSelectOptionsType } from "./BaseSelect";

/** What a form holds, or turns into text, while nothing is chosen. */
const BLANK = ["", "null", "undefined", "NaN"];

export const isBlankValue = (value: unknown) => BLANK.includes(String(value));

/** The list's one real choice (a "Select..." row doesn't count), or null when there are none or many. */
export const onlyChoice = (options: BaseSelectOptionsType[]) => {
  const real = options.filter((option) => !isBlankValue(option.value));
  return real.length === 1 ? real[0] : null;
};
