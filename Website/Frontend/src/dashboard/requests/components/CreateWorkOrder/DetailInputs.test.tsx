import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen, waitFor } from "@testing-library/react";
import { FormProvider, useForm } from "react-hook-form";
import { afterEach, describe, expect, it, vi } from "vitest";
import DetailInputs from "./DetailInputs";

vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
afterEach(() => {
  cleanup();
  mocks.assets.mockClear();
});

const mocks = vi.hoisted(() => ({ permissions: [] as string[], assets: vi.fn() }));
const none = { data: undefined, isLoading: false, isFetching: false };

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (p: string) => mocks.permissions.includes(p) }),
}));
vi.mock("@/dashboard/auth/hooks/auth.hooks", () => ({ useUserQuery: () => none }));
vi.mock("@/dashboard/assets/hooks/assetsQueries", () => ({
  useGetAllAssets: (...args: unknown[]) => {
    mocks.assets(...args);
    return none;
  },
}));
vi.mock("@/dashboard/sites/hooks/sitesQueries", () => ({
  useGetAllSites: () => ({ ...none, data: { data: { data: [{ id: 3, name: { en: "Site" } }] } } }),
}));
vi.mock("../../hooks/requestsQueries", () => ({
  useGetBuildings: () => none,
  useGetFloors: () => none,
  useGetUnits: () => none,
  useGetUnitsByBuilding: () => none,
}));
vi.mock("../../hooks/departmentOptionsQuery", () => ({
  localizedName: (name: { en: string }) => name.en,
  worksOnAssetsFor: (department?: unknown) => Boolean(department),
  useGetDepartmentOptions: () => ({ ...none, data: departments }),
}));
const departments = [{ id: 1, name: { en: "Maintenance" }, categories: [] }];

function Form() {
  return (
    <ChakraProvider value={defaultSystem}>
      <FormProvider {...useForm()}>
        <DetailInputs />
      </FormProvider>
    </ChakraProvider>
  );
}

const open = (permissions: string[]) => {
  mocks.permissions = permissions;
  render(<Form />);
};
const assetsAsked = () => mocks.assets.mock.lastCall?.[1].enabled;

describe("asset picker on a new corrective request", () => {
  // One department and one site: both are chosen by themselves (CC-26).
  it("is there for a role that can list assets", async () => {
    open(["sites.view_list", "assets.view_list"]);
    await waitFor(() => expect(assetsAsked()).toBe(true));
    expect(screen.getByText("corrective.create.form.asset")).toBeTruthy();
  });

  it("asks for nothing and shows no picker to a client", async () => {
    open(["sites.view_list"]);
    await waitFor(() => expect(screen.getByText("corrective.create.form.building")).toBeTruthy());
    expect(assetsAsked()).toBe(false);
    expect(screen.queryByText("corrective.create.form.asset")).toBeNull();
  });
});
