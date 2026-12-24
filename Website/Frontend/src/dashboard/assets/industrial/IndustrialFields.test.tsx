import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen, waitFor } from "@testing-library/react";
import { FormProvider, useForm, useWatch } from "react-hook-form";
import { afterEach, describe, expect, it, vi } from "vitest";
import IndustrialFields from "./IndustrialFields";
import { ASSET_DOMAIN, INDUSTRIAL_LEVEL } from "./industrial.types";

// CC-26 on the v7 asset form (trial merge of v2): a unit needs a parent machine, so the only one fills itself.
vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
afterEach(cleanup);

const mocks = vi.hoisted(() => ({ machines: [] as { id: number; serial_number: string; name: { en: string; ar: string } }[] }));
const none = { data: undefined, isFetching: false };

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("../hooks/assetsQueries", () => ({
  useGetAllAssets: (params: { industrial_level?: number }, { enabled }: { enabled: boolean }) =>
    enabled && params.industrial_level === INDUSTRIAL_LEVEL.MACHINE
      ? { data: { data: { data: mocks.machines } }, isFetching: false }
      : none,
}));
vi.mock("./productionLines.hooks", () => ({ useGetProductionLines: () => none }));

const machine = (id: number, serial: string) => ({ id, serial_number: serial, name: { en: `Press ${id}`, ar: "" } });

function Parent() {
  return <span data-testid="parent">{useWatch({ name: "parent_id" }) ?? ""}</span>;
}

function Form() {
  const form = useForm({
    defaultValues: {
      site_id: "3",
      asset_domain: String(ASSET_DOMAIN.INDUSTRIAL),
      industrial_level: String(INDUSTRIAL_LEVEL.UNIT),
      parent_id: "",
    },
  });
  return (
    <ChakraProvider value={defaultSystem}>
      <FormProvider {...form}>
        <IndustrialFields />
        <Parent />
      </FormProvider>
    </ChakraProvider>
  );
}

const parentInput = () => screen.getByPlaceholderText<HTMLInputElement>("industrial.parent_placeholder");

describe("the parent of a unit", () => {
  it("is the only machine at the site, picked by itself", async () => {
    mocks.machines = [machine(7, "M-7")];
    render(<Form />);
    await waitFor(() => expect(screen.getByTestId("parent").textContent).toBe("7"));
    expect(parentInput().value).toBe("Press 7 (M-7)");
  });

  it("is left for the user when the site has several machines", async () => {
    mocks.machines = [machine(7, "M-7"), machine(8, "M-8")];
    render(<Form />);
    await new Promise((done) => setTimeout(done, 30));
    expect(screen.getByTestId("parent").textContent).toBe("");
    expect(parentInput().disabled).toBe(false);
  });
});
