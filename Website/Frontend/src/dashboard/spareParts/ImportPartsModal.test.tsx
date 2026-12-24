import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import ImportPartsModal from "./ImportPartsModal";

// CC-26 on the parts file (trial merge of v2): the file needs a site, so the only one fills itself.
vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
afterEach(cleanup);

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
const idle = { mutate: vi.fn(), mutateAsync: vi.fn(), isPending: false };
vi.mock("./spareParts.hooks", () => ({
  usePartsTemplate: () => idle,
  useImportParts: () => idle,
  usePartsFileSheets: () => idle,
}));

const open = (siteOptions: { label: string; value: string }[]) => {
  render(
    <ChakraProvider value={defaultSystem}>
      <ImportPartsModal siteOptions={siteOptions} siteId={null} />
    </ChakraProvider>,
  );
  fireEvent.click(screen.getAllByRole("button")[0]);
};
const siteInput = () => screen.getByPlaceholderText<HTMLInputElement>("spare_parts.pick_site");

describe("the site of a parts file", () => {
  it("is the only site, picked by itself", async () => {
    open([{ label: "Plant", value: "4" }]);
    await waitFor(() => expect(siteInput().value).toBe("Plant"));
  });

  it("is left for the user with several sites", async () => {
    open([{ label: "Plant", value: "4" }, { label: "Office", value: "5" }]);
    await waitFor(() => expect(siteInput()).toBeTruthy());
    await new Promise((done) => setTimeout(done, 30));
    expect(siteInput().value).toBe("");
  });
});
