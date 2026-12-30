import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import WarehouseCounter from "./WarehouseCounter";
import type { CounterState } from "./warehouse.hooks";

afterEach(cleanup);
vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));

vi.mock("@/core/lib/i18n", () => ({ default: { t: (key: string) => key, language: "en", on: () => {} } }));

const mutate = vi.fn();
let rows: unknown[] = [];
vi.mock("./warehouse.hooks", () => ({
  useGetWarehouseRequests: () => ({ data: { data: { data: rows, meta: { total: rows.length } } }, isLoading: false }),
  useHandOut: () => ({ mutate, isPending: false }),
}));

const part = (over: Record<string, unknown> = {}) => ({
  id: 7, part_number: "ROLL-1", description: "Roll", maker: null, reason: null, quantity: 3, unit: "pcs", quantity_used: null,
  returnable: 3, stock: { quantity_on_hand: 5, available: 2, location: "A-1", enough: true }, asset: null,
  approved_by: null, approved_at: null, issued_by: null, issued_at: null,
  can: { issue: true, return: true }, work_order: { id: 1, wo_number: "WO-1", work_order_type: 2, status: 4, assigned_to: null },
  ...over,
});
const show = (state: CounterState, list: unknown[]) => {
  mutate.mockClear();
  rows = list;
  render(<ChakraProvider value={defaultSystem}><WarehouseCounter siteId="4" state={state} /></ChakraProvider>);
};
const button = (name: string) => screen.getByRole<HTMLButtonElement>("button", { name });

describe("the warehouse counter", () => {
  it("issues a part in one click, and not when the shelf can't serve it", () => {
    show("to_issue", [part()]);
    fireEvent.click(button("industrial.parts.actions.issue"));
    expect(mutate.mock.calls[0][0]).toEqual({ id: 7, action: "issue", quantity: undefined });
    cleanup();
    show("to_issue", [part({ stock: { quantity_on_hand: 1, available: -2, location: null, enough: false } })]);
    expect(button("industrial.parts.actions.issue").disabled).toBe(true);
  });

  it("issues a part that was never counted", () => {
    show("to_issue", [part({ stock: { quantity_on_hand: null, available: null, location: null, enough: null } })]);
    expect(button("industrial.parts.actions.issue").disabled).toBe(false);
  });

  it("takes back up to what is left, and nothing at all", () => {
    show("to_return", [part({ returnable: 2 })]);
    fireEvent.click(button("industrial.parts.actions.return"));
    const input = screen.getByLabelText<HTMLInputElement>("industrial.parts.ask.return");
    expect(input.value).toBe("2");
    for (const wrong of ["3", "-1", ""]) {
      fireEvent.change(input, { target: { value: wrong } });
      expect(button("industrial.parts.ok").disabled).toBe(true);
    }
    fireEvent.change(input, { target: { value: "0" } });
    fireEvent.click(button("industrial.parts.ok"));
    expect(mutate.mock.calls[0][0]).toEqual({ id: 7, action: "return", quantity: 0 });
  });

  it("offers no button to who may only look", () => {
    show("to_issue", [part({ can: { issue: false, return: false } })]);
    expect(screen.queryAllByRole("button")).toHaveLength(0);
  });
});
