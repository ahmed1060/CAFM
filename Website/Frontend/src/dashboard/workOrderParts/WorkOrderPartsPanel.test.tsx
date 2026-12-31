// CC-46: the parts panel shows only what the server says this user may do with each part.
import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import WorkOrderPartsPanel from "./WorkOrderPartsPanel";

const mocks = vi.hoisted(() => ({
  parts: [] as Record<string, unknown>[],
  permissions: [] as string[],
  add: vi.fn(),
  move: vi.fn(),
}));

vi.mock("react-i18next", () => ({ useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }) }));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (name: string) => mocks.permissions.includes(name) }),
}));
vi.mock("@/core/api/API", () => ({ default: {} }));
vi.mock("./workOrderParts.hooks", async (original) => ({
  ...(await original<typeof import("./workOrderParts.hooks")>()),
  useGetWorkOrderParts: () => ({ data: { data: { data: mocks.parts } }, isLoading: false }),
  useAddWorkOrderPart: () => ({ mutate: mocks.add, isPending: false }),
  useMoveWorkOrderPart: () => ({ mutate: mocks.move, isPending: false }),
  useRemoveWorkOrderPart: () => ({ mutate: vi.fn(), isPending: false }),
}));

const none = { approve: false, reject: false, issue: false, use: false, cancel: false, remove: false };
const part = (can: Partial<typeof none>) => ({
  id: 5, description: "Belt", part_number: null, quantity: 2, unit: "pcs", quantity_used: null, status: 1,
  status_label: "Requested", asset: null, can: { ...none, ...can },
});
const open = (status: number) =>
  render(
    <ChakraProvider value={defaultSystem}>
      <WorkOrderPartsPanel workOrderId={9} workOrderStatus={status} />
    </ChakraProvider>,
  );

const REQUEST = "industrial.parts.request";

describe("the spare parts of a work order", () => {
  afterEach(() => {
    cleanup();
    vi.clearAllMocks();
  });

  it("offers a request to who may execute, and not once the order is closed", () => {
    mocks.parts = [];
    mocks.permissions = ["work_orders.execute"];
    open(4);
    expect(screen.queryByText(REQUEST)).not.toBeNull();
    cleanup();
    open(8);
    expect(screen.queryByText(REQUEST)).toBeNull();
    cleanup();
    mocks.permissions = [];
    open(4);
    expect(screen.queryByText(REQUEST)).toBeNull();
  });

  it("shows the steps the server allows, and asks why before rejecting", () => {
    mocks.parts = [part({ approve: true, reject: true })];
    open(4);
    expect(screen.queryByText("industrial.parts.actions.issue")).toBeNull();

    fireEvent.click(screen.getByText("industrial.parts.actions.approve"));
    expect(mocks.move).toHaveBeenCalledWith({ id: 5, action: "approve" });

    fireEvent.click(screen.getByText("industrial.parts.actions.reject"));
    const ok = screen.getByText("industrial.parts.ok") as HTMLButtonElement;
    expect(ok.disabled).toBe(true);
    fireEvent.change(screen.getByPlaceholderText("industrial.parts.ask.reject"), { target: { value: "In stock" } });
    fireEvent.click(ok);
    expect(mocks.move.mock.calls[1][0]).toEqual({ id: 5, action: "reject", data: { note: "In stock" } });
  });

  it("sends a part in the user's own words", () => {
    mocks.parts = [];
    mocks.permissions = ["work_orders.execute"];
    open(4);
    fireEvent.click(screen.getByText(REQUEST));
    fireEvent.change(screen.getByPlaceholderText("industrial.parts.description"), { target: { value: " Belt " } });
    fireEvent.click(screen.getByText("industrial.parts.save"));
    expect(mocks.add.mock.calls[0][0]).toMatchObject({ used: false, description: "Belt", quantity: 1, unit: "pcs" });
  });
});
