import i18n from "i18next";
import { initReactI18next } from "react-i18next";
import Backend from "i18next-http-backend";
import LanguageDetector from "i18next-browser-languagedetector";

// Set here and not in the language menu, which the sign-in pages do not have.
i18n.on("languageChanged", (language) => {
  const dir = i18n.dir(language);
  document.documentElement.lang = language;
  document.documentElement.dir = dir;
  document.body.classList.remove("rtl", "ltr");
  document.body.classList.add(dir);
});

i18n.use(Backend).use(LanguageDetector).use(initReactI18next).init({
  fallbackLng: "en",
  // Only the app's two languages, without region (P1-24, API-07): a browser in "en-US" or "fr"
  // resolves to "en", so the Accept-Language the API gets is always "en" or "ar".
  supportedLngs: ["en", "ar"],
  load: "languageOnly",
  debug: false,
});

export default i18n;
