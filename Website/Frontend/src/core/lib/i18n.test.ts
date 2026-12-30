import { expect, it } from "vitest";
import i18n from "./i18n";

// The sign-in pages have no language menu, so the page's direction is set with the language.
it("turns the page with the language", () => {
  i18n.emit("languageChanged", "ar");
  expect(document.documentElement.dir).toBe("rtl");
  expect(document.documentElement.lang).toBe("ar");
  expect(document.body.classList.contains("rtl")).toBe(true);

  i18n.emit("languageChanged", "en");
  expect(document.documentElement.dir).toBe("ltr");
  expect(document.documentElement.lang).toBe("en");
  expect(document.body.classList.contains("rtl")).toBe(false);
});
