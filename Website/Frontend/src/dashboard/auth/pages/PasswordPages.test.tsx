import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { AxiosError, type AxiosResponse } from "axios";
import i18next from "i18next";
import { I18nextProvider } from "react-i18next";
import { createMemoryRouter, RouterProvider } from "react-router";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import ar from "../../../../public/locales/ar/auth.json";
import en from "../../../../public/locales/en/auth.json";

const api = vi.hoisted(() => ({ forgotPassword: vi.fn(), resetPassword: vi.fn() }));
vi.mock("../api/auth.api", () => ({ authApi: api }));
vi.mock("@/core/websocket/echoClient", () => ({ disconnectEcho: vi.fn() }));

const { default: ForgotPasswordPage } = await import("./ForgotPasswordPage");
const { default: ResetPasswordPage } = await import("./ResetPasswordPage");

const LINK = "/reset-password?email=user%2Bone%40cafm.test&token=abc123";

const refused = (status: number, data: unknown) =>
  new AxiosError("refused", undefined, undefined, undefined, { status, data } as AxiosResponse);

async function open(path: string, lng: "en" | "ar" = "en") {
  const i18n = i18next.createInstance();
  await i18n.init({ lng, resources: { en: { auth: en }, ar: { auth: ar } } });
  const router = createMemoryRouter(
    [
      { path: "/forgot-password", element: <ForgotPasswordPage /> },
      { path: "/reset-password", element: <ResetPasswordPage /> },
      { path: "/login", element: <p>login page</p> },
    ],
    { initialEntries: [path] },
  );
  render(
    <I18nextProvider i18n={i18n}>
      <QueryClientProvider client={new QueryClient()}>
        <ChakraProvider value={defaultSystem}>
          <RouterProvider router={router} />
        </ChakraProvider>
      </QueryClientProvider>
    </I18nextProvider>,
  );
}

const type = (label: string, value: string) =>
  fireEvent.change(screen.getByLabelText(label), { target: { value } });
const press = (name: string) => fireEvent.click(screen.getByRole("button", { name }));

function fill(password: string, confirm = password) {
  type(en.reset.password, password);
  type(en.reset.confirm, confirm);
  press(en.reset.submit);
}

beforeEach(() => {
  api.forgotPassword.mockReset().mockResolvedValue({});
  api.resetPassword.mockReset().mockResolvedValue({});
});
afterEach(cleanup);

describe("Set a new password", () => {
  it("sends the link's email and token with the new password, then leads to sign in", async () => {
    await open(LINK);
    fill("new-pass-1");

    await screen.findByText(en.reset.done_title);
    expect(api.resetPassword).toHaveBeenCalledWith({
      email: "user+one@cafm.test",
      reset_token: "abc123",
      password: "new-pass-1",
      password_confirmation: "new-pass-1",
    });
    expect(screen.getByRole("link", { name: en.back_to_login }).getAttribute("href")).toBe("/login");
  });

  it("refuses a short password and two that differ, without asking the server", async () => {
    await open(LINK);
    fill("short", "other-pass");

    await screen.findByText(en.errors.confirm_mismatch);
    expect(screen.getByText(en.errors.password_short)).toBeTruthy();
    expect(api.resetPassword).not.toHaveBeenCalled();
  });

  it("offers a new link when this one was used or expired", async () => {
    api.resetPassword.mockRejectedValue(refused(422, { message: "Invalid or expired reset token." }));
    await open(LINK);
    fill("new-pass-1");

    await screen.findByText(en.reset.dead_title);
    expect(screen.getByRole("link", { name: en.reset.ask_again }).getAttribute("href")).toBe("/forgot-password");
  });

  it("says so at once when the address has no token", async () => {
    await open("/reset-password?email=user%40cafm.test");
    expect(screen.getByText(en.reset.dead_title)).toBeTruthy();
  });

  it("shows the server's own words about the password, and keeps the form", async () => {
    api.resetPassword.mockRejectedValue(refused(422, { errors: { password: ["Pick another password."] } }));
    await open(LINK);
    fill("new-pass-1");

    await screen.findByText("Pick another password.");
    expect(screen.queryByText(en.reset.dead_title)).toBeNull();
  });

  it("is in Arabic too", async () => {
    await open(LINK, "ar");
    expect(screen.getByText(ar.reset.title)).toBeTruthy();
    expect(screen.getByLabelText(ar.reset.password)).toBeTruthy();
  });
});

describe("Forgot your password", () => {
  it("asks for a link and says the same whether or not the account exists", async () => {
    await open("/forgot-password");
    type(en.email, "user@cafm.test");
    press(en.forgot.submit);

    await screen.findByText(en.forgot.sent_text);
    expect(api.forgotPassword.mock.calls[0][0]).toEqual({ email: "user@cafm.test" });
  });

  it("says when too many links were asked for", async () => {
    api.forgotPassword.mockRejectedValue(refused(429, { message: "Too many reset requests." }));
    await open("/forgot-password");
    type(en.email, "user@cafm.test");
    press(en.forgot.submit);

    await screen.findByText(en.errors.too_many);
  });

  it("refuses an address that isn't an email", async () => {
    await open("/forgot-password");
    type(en.email, "user");
    press(en.forgot.submit);

    await waitFor(() => expect(screen.getByText(en.errors.email_invalid)).toBeTruthy());
    expect(api.forgotPassword).not.toHaveBeenCalled();
  });
});

it("has the same texts in both languages", () => {
  const keys = (texts: object): string[] =>
    Object.entries(texts).flatMap(([key, value]) =>
      typeof value === "string" ? key : keys(value).map((k) => `${key}.${k}`),
    );
  expect(keys(ar).sort()).toEqual(keys(en).sort());
});
