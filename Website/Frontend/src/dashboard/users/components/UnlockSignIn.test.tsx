import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import UnlockSignIn from "./UnlockSignIn";

// CC-37: only a super admin sees the button, and nothing is sent before the question is answered.
const mocks = vi.hoisted(() => ({ superAdmin: false, unlock: vi.fn() }));

vi.mock("react-i18next", () => ({ useTranslation: () => ({ t: (key: string) => key }) }));
vi.mock("@/dashboard/sites/hooks/archivedSites", () => ({ useIsSuperAdmin: () => mocks.superAdmin }));
vi.mock("../hooks/usersMutations", () => ({ useUnlockSignIn: () => ({ mutate: mocks.unlock, isPending: false }) }));
vi.mock("@/core/components/ui/dialogs/BaseConfirm", () => ({
  default: ({ onConfirm }: { onConfirm: () => void }) => <button onClick={onConfirm}>yes</button>,
}));

const open = (superAdmin: boolean) => {
  mocks.superAdmin = superAdmin;
  render(
    <ChakraProvider value={defaultSystem}>
      <UnlockSignIn userId={7} />
    </ChakraProvider>,
  );
};

afterEach(() => {
  cleanup();
  mocks.unlock.mockClear();
});

describe("unlock sign-in", () => {
  it("is not there for anyone but a super admin", () => {
    open(false);
    expect(screen.queryByRole("button")).toBeNull();
  });

  it("asks first", () => {
    open(true);
    fireEvent.click(screen.getByText("view_user.actions.unlock_sign_in"));
    expect(mocks.unlock).not.toHaveBeenCalled();

    fireEvent.click(screen.getByText("yes"));
    expect(mocks.unlock).toHaveBeenCalledOnce();
  });
});
