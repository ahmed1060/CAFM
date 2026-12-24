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
  mocks.meta = undefined;
});

const mocks = vi.hoisted(() => ({
  permissions: [] as string[],
  assets: vi.fn(),
  // What /assets/options says about the site and the user (site_domain 1 Facility, 2 Industrial, 3 Both).
  meta: undefined as undefined | { site_domain?: number; industrial_only?: boolean },
}));
const none = { data: undefined, isLoading: false, isFetching: false };

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (p: string) => mocks.permissions.includes(p) }),
}));
vi.mock("@/dashboard/auth/hooks/auth.hooks", () => ({ useUserQuery: () => none }));
// After the v7 merge the picker reads /assets/options (V7 S2), never the asset list.
vi.mock("@/dashboard/assets/hooks/assetsQueries", () => ({
  useGetAllAssets: () => {
    throw new Error("the request form must not read the asset list");
  },
}));
vi.mock("@/dashboard/assets/industrial/assetOptions.hooks", () => ({
  assetOptionLabel: (a: { serial_number: string }) => a.serial_number,
  useGetAssetOptions: (...args: unknown[]) => {
    mocks.assets(...args);
    return mocks.meta ? { ...none, data: { data: { data: [], meta: mocks.meta } } } : none;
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
const assetsAsked = () => mocks.assets.mock.lastCall?.[1];

describe("asset picker on a new corrective request", () => {
  // One department and one site: both are chosen by themselves (CC-26).
  it("is there for a role that can list assets", async () => {
    open(["sites.view_list", "assets.view_list"]);
    await waitFor(() => expect(assetsAsked()).toBe(true));
    expect(screen.getByText("corrective.create.form.asset")).toBeTruthy();
  });

  // IC-11 (owner, 24 Dec): the server lists only Industrial machines for a client user
  // (industrial_only), so a client gets the picker on an Industrial or Both site only.
  it("is there for a client on an Industrial site", async () => {
    mocks.meta = { site_domain: 2, industrial_only: true };
    open(["sites.view_list"]);
    await waitFor(() => expect(assetsAsked()).toBe(true));
    expect(screen.getByText("corrective.create.form.asset")).toBeTruthy();
  });

  it("is there for a client on a mixed site", async () => {
    mocks.meta = { site_domain: 3, industrial_only: true };
    open(["sites.view_list"]);
    await waitFor(() => expect(assetsAsked()).toBe(true));
    expect(screen.getByText("corrective.create.form.asset")).toBeTruthy();
  });

  it("is hidden from a client on a Facility site, as in v2", async () => {
    mocks.meta = { site_domain: 1, industrial_only: true };
    open(["sites.view_list"]);
    await waitFor(() => expect(assetsAsked()).toBe(true));
    await waitFor(() => expect(screen.getByText("corrective.create.form.building")).toBeTruthy());
    expect(screen.queryByText("corrective.create.form.asset")).toBeNull();
  });

  it("stays for staff on a Facility site", async () => {
    mocks.meta = { site_domain: 1, industrial_only: false };
    open(["sites.view_list", "assets.view_list"]);
    await waitFor(() => expect(assetsAsked()).toBe(true));
    expect(screen.getByText("corrective.create.form.asset")).toBeTruthy();
  });
});
