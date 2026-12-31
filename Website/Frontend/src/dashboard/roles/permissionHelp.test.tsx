import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import * as generated from "@/core/permissions/permissions.generated";
import ar from "../../../public/locales/ar/roles.json";
import en from "../../../public/locales/en/roles.json";
import AssignRolePermissionsPage from "./pages/AssignRolePermissionsPage";

vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
const read = (tree: unknown, path: string) =>
  path.split(".").reduce<unknown>((at, key) => (at as Record<string, unknown> | undefined)?.[key], tree);

vi.mock("@/dashboard/activityLog/components/RecordHistory", () => ({ default: () => null }));
vi.mock("react-i18next", () => ({
  useTranslation: () => ({
    t: (key: string, options?: { defaultValue?: string; name?: string }) => {
      const text = read(en, key);
      if (typeof text !== "string") return options?.defaultValue ?? key;
      return text.replace("{{name}}", options?.name ?? "");
    },
    i18n: { language: "en" },
  }),
}));
vi.mock("react-router", () => ({
  useNavigate: () => vi.fn(),
  useParams: () => ({ roleId: "4" }),
  useLocation: () => ({ state: null }),
}));
vi.mock("@/core/hooks/useRoleLabel", () => ({ useRoleLabel: () => (name: string) => name }));
const answer = (rows: unknown[]) => ({ data: { data: { data: rows } }, isFetching: false, dataUpdatedAt: 1 });
const permission = (name: string) => ({ id: name.length, name, guard_name: "web", group: name.split(".")[0] });
vi.mock("./hooks/rolesQueries", () => ({
  useGetRoles: () => answer([{ id: 4, name: "supervisor", can_sync_permissions: true }]),
  useGetPermissions: () => answer([permission("ppm.create_plan"), permission("ppm.brand_new")]),
  useGetRolePermissions: () => answer([]),
}));
vi.mock("./hooks/rolesMutations", () => ({ useAssignRolePermissions: () => ({ mutate: vi.fn(), isPending: false }) }));
afterEach(cleanup);

const names = Object.values(generated).flatMap((value) =>
  Array.isArray(value) ? (value as unknown[]).filter((v): v is string => typeof v === "string") : [],
);

describe("the explanation of a permission", () => {
  it("exists, with a name, in both languages for every permission the server knows", () => {
    expect(names.length).toBeGreaterThan(100);
    const missing = names.flatMap((name) =>
      Object.entries({ ar, en }).flatMap(([lang, file]) =>
        ["permission_names", "permission_help"]
          .filter((part) => typeof read(file, `${part}.${name}`) !== "string")
          .map((part) => `${lang} ${part}.${name}`),
      ),
    );
    expect(missing).toEqual([]);
  });

  it("opens from the ? and does not tick the permission", async () => {
    render(<ChakraProvider value={defaultSystem}><AssignRolePermissionsPage /></ChakraProvider>);
    // One "?" only: a permission with no explanation yet has none.
    const help = screen.getAllByLabelText(/^About the permission/);
    expect(help).toHaveLength(1);
    fireEvent.click(help[0]);
    expect(await screen.findByText(en.permission_help.ppm.create_plan)).toBeTruthy();
    expect([...document.querySelectorAll("input[type=checkbox]")].every((box) => !(box as HTMLInputElement).checked)).toBe(true);
  });
});
