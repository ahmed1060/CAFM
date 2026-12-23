import i18n from "i18next";
import { initReactI18next } from "react-i18next";
import Backend from "i18next-http-backend";
import LanguageDetector from "i18next-browser-languagedetector";

i18n.use(Backend).use(LanguageDetector).use(initReactI18next).init({
  fallbackLng: "en",
  // Only the app's two languages, without region (P1-24, API-07): a browser in "en-US" or "fr"
  // resolves to "en", so the Accept-Language the API gets is always "en" or "ar".
  supportedLngs: ["en", "ar"],
  load: "languageOnly",
  debug: false,
});

export default i18n;
