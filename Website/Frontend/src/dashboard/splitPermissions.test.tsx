import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import ActionButtons from "./sites/components/Buildings_Floors/ActionButtons";

const mocks = vi.hoisted(() => ({ permissions: [] as string[] }));

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (p: string) => mocks.permissions.includes(p) }),
}));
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
});
