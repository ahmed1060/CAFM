import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { act, cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import ExtraPermissionsPage from "./ExtraPermissionsPage";

// Step 5.4: what the role gives cannot be changed here, and an extra needs a reason.
vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
const mocks = vi.hoisted(() => ({ superAdmin: true, save: vi.fn() }));
const permission = (name: string) => ({ id: name.length, name, guard_name: "web", group: name.split(".")[0] });

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string, options?: { defaultValue?: string }) => options?.defaultValue ?? key, i18n: { language: "en" } }),
}));
vi.mock("react-router", () => ({
  useNavigate: () => vi.fn(),
  useParams: () => ({ id: "7" }),
  useLocation: () => ({ state: null }),
}));
vi.mock("@/dashboard/activityLog/components/RecordHistory", () => ({ default: () => null }));
vi.mock("@/core/components/ui/emptyStats/LoadErrorState", () => ({ default: () => null }));
vi.mock("@/core/hooks/useRoleLabel", () => ({ useRoleLabel: () => (name: string) => name }));
vi.mock("@/dashboard/sites/hooks/archivedSites", () => ({ useIsSuperAdmin: () => mocks.superAdmin }));
vi.mock("@/dashboard/roles/hooks/rolesQueries", () => ({
  useGetPermissions: () => ({ data: { data: { data: [permission("assets.create"), permission("assets.edit"), permission("assets.delete")] } } }),
  useGetRoles: () => ({}),
  useGetRolePermissions: () => ({}),
}));
vi.mock("@/dashboard/roles/hooks/rolesMutations", () => ({ useAssignRolePermissions: () => ({}) }));
vi.mock("../hooks/usersMutations", () => ({ useSaveExtraPermissions: () => ({ mutate: mocks.save, isPending: false }) }));
vi.mock("../hooks/usersQueries", () => ({
  useExtraPermissions: () => ({
    dataUpdatedAt: 1,
    data: { data: { data: { full_name: "Sara", role: "technician", role_permissions: ["assets.edit", "work_orders.view"], extra_permissions: ["assets.create"] } } },
  }),
}));

const open = () => render(<ChakraProvider value={defaultSystem}><ExtraPermissionsPage /></ChakraProvider>);
const box = (label: string) => screen.getByText(label).closest("label")!.querySelector("input")!;
// The box tells its parent a moment after the click.
const click = (box: HTMLElement) => act(async () => void fireEvent.click(box));
const saveButton = () => screen.getByText("assign.save").closest("button")!;

afterEach(() => {
  cleanup();
  mocks.save.mockClear();
  mocks.superAdmin = true;
});

describe("extra permissions of one person", () => {
  it("shows the role's as ticked and fixed, and the person's own as open", () => {
    open();
    expect([box("Edit").checked, box("Edit").disabled]).toEqual([true, true]);
    expect([box("Create").checked, box("Create").disabled]).toEqual([true, false]);
    expect([box("Delete").checked, box("Delete").disabled]).toEqual([false, false]);
    expect(screen.getAllByText("user.from_role")).toHaveLength(1);
  });

  it("sends the extras alone, once something changed and there is a reason", async () => {
    open();
    const reason = screen.getByPlaceholderText("user.reason_placeholder");
    fireEvent.change(reason, { target: { value: " Covers for a colleague " } });
    expect(saveButton().disabled).toBe(true);

    await click(box("Delete"));
    expect(saveButton().disabled).toBe(false);
    fireEvent.change(reason, { target: { value: "  " } });
    expect(saveButton().disabled).toBe(true);

    fireEvent.change(reason, { target: { value: " Covers for a colleague " } });
    fireEvent.click(saveButton());
    expect(mocks.save).toHaveBeenCalledWith({ names: ["assets.create", "assets.delete"], reason: "Covers for a colleague" });
  });

  it("never takes the role's away with the box of a whole group", async () => {
    open();
    const group = screen.getByText("assign.toggle_group").closest("label")!.querySelector("input")!;
    await click(group);
    await click(group);
    expect(box("Edit").checked).toBe(true);
    expect(box("Create").checked).toBe(false);
  });

  it("is closed for anyone but a super admin", () => {
    mocks.superAdmin = false;
    open();
    expect(screen.getByText("user.not_allowed")).toBeTruthy();
    expect(screen.queryByText("assign.save")).toBeNull();
  });
});
