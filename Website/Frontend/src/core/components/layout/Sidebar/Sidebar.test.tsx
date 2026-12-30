import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { act, cleanup, fireEvent, render, screen } from "@testing-library/react";
import { I18nextProvider } from "react-i18next";
import { MemoryRouter } from "react-router";
import { afterEach, expect, it, vi } from "vitest";
import { i18nStub } from "@/test/i18nStub";
import Sidebar from "./Sidebar";

vi.mock("@/core/hooks/useSidebarItems", () => ({
  default: () => ({ itemsList: [{ id: "sites", path: "sites", label: "Sites", icon: null }] }),
}));
vi.mock("@/dashboard/auth/hooks/auth.hooks", () => ({
  useUserQuery: () => ({ data: undefined }),
  useLogoutMutation: () => ({ mutate: vi.fn(), isPending: false }),
}));
vi.mock("../../ui/LanguageSwitcher", () => ({ default: () => null }));
vi.mock("@chakra-ui/react", async (original) => ({
  ...(await original<typeof import("@chakra-ui/react")>()),
  useBreakpointValue: () => true, // a phone
}));
afterEach(cleanup);

// A11Y-04: the open menu takes the focus, the page behind it waits, and Escape gives both back.
it("moves the focus into the mobile menu and back", async () => {
  const i18n = await i18nStub("en", {});
  render(
    <I18nextProvider i18n={i18n}>
      <ChakraProvider value={defaultSystem}>
        <MemoryRouter>
          <Sidebar />
          <main id="main" />
        </MemoryRouter>
      </ChakraProvider>
    </I18nextProvider>,
  );
  const opener = document.querySelector<HTMLButtonElement>("[aria-controls=sidebar]")!;
  const page = screen.getByRole("main", { hidden: true });
  expect(opener.getAttribute("aria-expanded")).toBe("false");

  act(() => opener.click());
  expect(opener.getAttribute("aria-expanded")).toBe("true");
  expect(document.activeElement?.closest("#sidebar")).not.toBeNull();
  expect(page.hasAttribute("inert")).toBe(true);

  fireEvent.keyDown(document, { key: "Escape" });
  expect(opener.getAttribute("aria-expanded")).toBe("false");
  expect(document.activeElement).toBe(opener);
  expect(page.hasAttribute("inert")).toBe(false);
});
