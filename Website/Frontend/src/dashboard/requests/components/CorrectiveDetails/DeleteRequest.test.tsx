import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import DeleteRequest from "./DeleteRequest";

// A9: only a super admin sees the button, and nothing is sent without a reason.
const mocks = vi.hoisted(() => ({ superAdmin: false, remove: vi.fn() }));

vi.mock("react-i18next", () => ({ useTranslation: () => ({ t: (key: string) => key }) }));
vi.mock("@/dashboard/sites/hooks/archivedSites", () => ({ useIsSuperAdmin: () => mocks.superAdmin }));
vi.mock("../../hooks/requestsMutations", () => ({ useDeleteRequest: () => ({ mutate: mocks.remove, isPending: false }) }));

const open = (superAdmin: boolean) => {
  mocks.superAdmin = superAdmin;
  render(
    <ChakraProvider value={defaultSystem}>
      <DeleteRequest id={7} number="WO-7" />
    </ChakraProvider>,
  );
};

afterEach(() => {
  cleanup();
  mocks.remove.mockClear();
});

describe("delete a request", () => {
  it("is not there for anyone but a super admin", () => {
    open(false);
    expect(screen.queryByRole("button")).toBeNull();
  });

  it("asks for a reason first", async () => {
    open(true);
    fireEvent.click(screen.getByText("corrective.delete.button"));
    const confirm = (await screen.findByText("corrective.delete.confirm")) as HTMLButtonElement;
    const reason = screen.getByPlaceholderText("corrective.delete.placeholder");
    fireEvent.change(reason, { target: { value: "   " } });
    expect(confirm.disabled).toBe(true);

    fireEvent.change(reason, { target: { value: " A duplicate " } });
    fireEvent.click(confirm);
    expect(mocks.remove).toHaveBeenCalledExactlyOnceWith("A duplicate");
  });
});
