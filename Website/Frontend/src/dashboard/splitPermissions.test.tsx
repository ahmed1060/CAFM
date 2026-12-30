import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import ProductionLinesCard from "./assets/industrial/ProductionLinesCard";
import ActionButtons from "./sites/components/Buildings_Floors/ActionButtons";

const mocks = vi.hoisted(() => ({ permissions: [] as string[] }));

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("react-router", () => ({ Link: ({ children }: { children: React.ReactNode }) => <a>{children}</a> }));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (p: string) => mocks.permissions.includes(p) }),
}));
vi.mock("./assets/industrial/productionLines.hooks", () => {
  const change = () => ({ mutate: vi.fn(), isPending: false });
  return {
    useGetProductionLines: () => ({
      data: { data: { data: [{ id: 1, name: { en: "Line 1", ar: "خط 1" }, code: "L1", sort_order: 1, machines_count: 0 }] } },
      isFetching: false,
    }),
    useAddProductionLine: change,
    useUpdateProductionLine: change,
    useDeleteProductionLine: change,
  };
});

const show = (page: React.ReactNode, ...permissions: string[]) => {
  cleanup();
  mocks.permissions = permissions;
  render(<ChakraProvider value={defaultSystem}>{page}</ChakraProvider>);
};
const button = (name: string) => screen.queryByRole("button", { name });
afterEach(cleanup);

// IC-20: the server asks for these on their own, so the screens must too.
describe("the permissions that came out of a wider one", () => {
  it("editing a site shows no delete button without its own permission", () => {
    show(<ActionButtons />, "sites.edit");
    expect(button("a11y.edit")).toBeTruthy();
    expect(button("actions.delete")).toBeNull();
    show(<ActionButtons />, "sites.edit", "sites.delete_locations");
    expect(button("actions.delete")).toBeTruthy();
    show(<ActionButtons />, "sites.delete_locations");
    expect(button("actions.delete")).toBeNull();
  });

  it("production lines follow their own permission, not the asset's", () => {
    show(<ProductionLinesCard siteId={1} />, "assets.view_list", "assets.edit");
    expect(screen.getByText("Line 1")).toBeTruthy();
    expect(button("industrial.edit")).toBeNull();
    show(<ProductionLinesCard siteId={1} />, "assets.view_list", "assets.manage_lines");
    expect(button("industrial.edit")).toBeTruthy();
    expect(button("industrial.delete")).toBeTruthy();
  });
});
