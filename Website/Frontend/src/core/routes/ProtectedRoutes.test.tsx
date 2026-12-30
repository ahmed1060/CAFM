import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { AxiosError, type AxiosResponse } from "axios";
import { I18nextProvider } from "react-i18next";
import { createMemoryRouter, RouterProvider } from "react-router";
import { afterEach, describe, expect, it, vi } from "vitest";
import { i18nStub } from "@/test/i18nStub";
import en from "../../../public/locales/en/translation.json";

// P1-37: while the server is being updated a signed-in user sees that, not the sign-in page.
const auth = vi.hoisted(() => ({ value: {} as Record<string, unknown> }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({ useAuth: () => auth.value }));
vi.mock("../hooks/useImportStatus", () => ({ useImportStatus: () => ({ importStatusModal: null }) }));
vi.mock("../hooks/useUserNotification", () => ({ useUserNotification: () => undefined }));

const { default: ProtectedRoute } = await import("./ProtectedRoutes");

async function open(userError: Error | null, isAuthenticated = false) {
  auth.value = { permissions: [], isAuthenticated, isLoading: false, userError };
  const i18n = await i18nStub("en", en);
  const pages = [{ path: "/sites", element: <p>sites page</p> }];
  const router = createMemoryRouter(
    [
      { path: "/login", element: <p>sign-in page</p> },
      { element: <ProtectedRoute routes={pages} />, children: pages },
    ],
    { initialEntries: ["/sites"] },
  );
  render(
    <I18nextProvider i18n={i18n}>
      <ChakraProvider value={defaultSystem}>
        <RouterProvider router={router} />
      </ChakraProvider>
    </I18nextProvider>,
  );
}

const answer = (status: number) =>
  new AxiosError("failed", undefined, undefined, undefined, { status, data: {} } as AxiosResponse);

describe("ProtectedRoute", () => {
  afterEach(cleanup);

  it("says the system is being updated on a 503", async () => {
    await open(answer(503));
    expect(screen.getByRole("alert").textContent).toContain(en.errors.maintenance_title);
    expect(screen.queryByText("sign-in page")).toBeNull();
  });

  it("says the system can't be reached when there is no answer", async () => {
    await open(new AxiosError("Network Error", "ERR_NETWORK"));
    expect(screen.getByRole("alert").textContent).toContain(en.errors.unavailable_title);
  });

  it("sends a user the server refuses, or one with no sign-in, to the sign-in page", async () => {
    await open(answer(401));
    expect(screen.getByText("sign-in page")).toBeTruthy();
  });

  it("opens the page once the user is known", async () => {
    await open(null, true);
    expect(screen.getByText("sites page")).toBeTruthy();
  });
});
