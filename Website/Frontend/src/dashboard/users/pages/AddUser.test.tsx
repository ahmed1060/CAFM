import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import AddUser from "./AddUser";

vi.mock("react-i18next", async (original) => ({
  ...(await original<typeof import("react-i18next")>()),
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("react-router", () => ({ useNavigate: () => vi.fn() }));
vi.mock("@/core/hooks/usePermissions", () => ({ usePermissions: () => ({ checkPermission: () => true }) }));
vi.mock("../hooks/usersMutations", () => ({ useCreateUser: () => ({ mutate: vi.fn(), isPending: false }) }));
vi.mock("../components/PersonalInformation", () => ({ default: () => null }));
vi.mock("../components/AccountSettings", () => ({ default: () => null }));
vi.mock("../components/CompanyAndSiteAssignment", () => ({ default: () => null }));
vi.mock("../components/RoleSelection", async () => {
  const { useController } = await import("react-hook-form");
  function Roles({ control }: { control: never }) {
    const { field } = useController({ name: "role", control });
    return ["technician", "client_user", "site_manager"].map((role) => (
      <button key={role} type="button" onClick={() => field.onChange(role)}>
        {role}
      </button>
    ));
  }
  return { default: Roles };
});

afterEach(cleanup);

const box = (name: string) => screen.getByRole("checkbox", { name: `platform.${name}` }) as HTMLInputElement;
const expectBoxes = (web: boolean, mobile: boolean) =>
  waitFor(() => expect([box("web").checked, box("mobile").checked]).toEqual([web, mobile]));

describe("AddUser", () => {
  it("starts a technician and a client on the app only, and leaves a box ticked by hand", async () => {
    render(
      <ChakraProvider value={defaultSystem}>
        <AddUser />
      </ChakraProvider>,
    );
    await expectBoxes(true, true);

    fireEvent.click(screen.getByText("technician"));
    await expectBoxes(false, true);
    fireEvent.click(box("web"));
    await expectBoxes(true, true);

    // Another role brings its own boxes.
    fireEvent.click(screen.getByText("client_user"));
    await expectBoxes(false, true);
    fireEvent.click(screen.getByText("site_manager"));
    await expectBoxes(true, true);
  });
});
