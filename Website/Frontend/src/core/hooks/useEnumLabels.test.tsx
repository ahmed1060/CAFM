import { act, cleanup, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { I18nextProvider } from "react-i18next";

vi.mock("@/core/lib/i18n", async () => {
  const { default: i18next } = await import("i18next");
  const { initReactI18next } = await import("react-i18next");
  const instance = i18next.createInstance();
  await instance.use(initReactI18next).init({
    lng: "en",
    fallbackLng: "en",
    resources: {
      en: { translation: { enums: { site_type: { "1": "Mall" } } } },
      ar: { translation: { enums: { site_type: { "1": "مول" } } } },
    },
  });
  return { default: instance };
});

const { default: i18n } = await import("@/core/lib/i18n");
const { labelled } = await import("@/core/utils/enumLabels");
const { setEnumCatalog } = await import("@/core/utils/enumCatalog");
const { useEnumLabel, useEnumOptions } = await import("./useEnumLabels");

const siteTypes = labelled("site_type", [{ label: "Mall", value: "1" }]);

function Screen() {
  const enumLabel = useEnumLabel();
  const options = useEnumOptions(siteTypes);
  return (
    <>
      <p>{enumLabel("site_type", 1)}</p>
      <ul>
        {options.map((option) => (
          <li key={option.value}>{option.label}</li>
        ))}
      </ul>
    </>
  );
}

const items = () => screen.getAllByRole("listitem").map((item) => item.textContent);

beforeEach(async () => {
  await i18n.changeLanguage("en");
  render(
    <I18nextProvider i18n={i18n}>
      <Screen />
    </I18nextProvider>,
  );
});

afterEach(cleanup);

describe("enum labels on an open screen (CLS-12)", () => {
  it("follow a language switch without a reload", async () => {
    expect(screen.getByText("Mall", { selector: "p" })).toBeTruthy();

    await act(async () => {
      await i18n.changeLanguage("ar");
    });

    expect(screen.getByText("مول", { selector: "p" })).toBeTruthy();
    expect(items()).toEqual(["مول"]);
  });

  it("show a value that arrives from the server while the screen is open", () => {
    act(() => setEnumCatalog({ site_type: [{ id: 8, name: { en: "Airport", ar: "مطار" } }] }));

    expect(items()).toEqual(["Mall", "Airport"]);
  });
});
