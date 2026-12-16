import i18next from "i18next";

/** A small i18n instance for tests, in place of the app's (which loads files over HTTP). */
export async function i18nStub(lng: "en" | "ar", translation: Record<string, unknown>) {
  const instance = i18next.createInstance();
  await instance.init({ lng, fallbackLng: "en", resources: { [lng]: { translation } } });
  return instance;
}
