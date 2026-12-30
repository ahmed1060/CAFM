/** Arabic (٠-٩) and Persian (۰-۹) digits as 0-9; everything else is left as it is. */
export const toLatinDigits = (value: string): string =>
  value.replace(/[\u0660-\u0669\u06F0-\u06F9]/g, (digit) => String(digit.charCodeAt(0) & 0xf));
