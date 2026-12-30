import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { cleanup, render, screen } from "@testing-library/react";
import { AxiosError, type AxiosResponse } from "axios";
import type { ComponentType } from "react";
import { I18nextProvider } from "react-i18next";
import { MemoryRouter, Route, Routes } from "react-router";
import { afterEach, describe, expect, it, vi } from "vitest";
import { i18nStub } from "@/test/i18nStub";
import EditAsset from "./assets/pages/EditAsset";
import CompanyDetails from "./companies/pages/CompanyDetails";
import EditCompany from "./companies/pages/EditCompany";
import PPMAssign from "./ppms/pages/PPMAssign";
import CorrectiveAssign from "./requests/pages/CorrectiveAssign";
import ReAssign from "./requests/pages/ReAssign";
import WorkPermitDetails from "./safety/pages/WorkPermitDetails";
import EditSite from "./sites/pages/EditSite";
import SiteDetails from "./sites/pages/siteDetails/SiteDetails";
import EditUser from "./users/pages/EditUser";
import ViewUser from "./users/pages/ViewUser";

const answer = vi.hoisted(() => ({ status: 404 }));
vi.mock("@/core/api/API", () => {
  const refuse = () =>
    Promise.reject(
      new AxiosError("refused", undefined, undefined, undefined, { status: answer.status } as AxiosResponse),
    );
  const api = { get: refuse, post: refuse, put: refuse, patch: refuse, delete: refuse };
  return { default: api, api, API: api };
});
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({
  useAuth: () => ({ user: undefined, permissions: { includes: () => true } }),
}));
// The two names of the router are one router in the browser; here they would load twice.
vi.mock("react-router-dom", () => import("react-router"));
afterEach(cleanup);

const pages: Record<string, ComponentType> = {
  EditAsset, CompanyDetails, EditCompany, PPMAssign, CorrectiveAssign, ReAssign,
  WorkPermitDetails, EditSite, SiteDetails, EditUser, ViewUser,
};

async function open(Page: ComponentType) {
  const i18n = await i18nStub("en", {});
  render(
    <I18nextProvider i18n={i18n}>
      <ChakraProvider value={defaultSystem}>
        <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
          <MemoryRouter initialEntries={["/record/9999"]}>
            <Routes>
              <Route path="/record/:id" element={<Page />} />
            </Routes>
          </MemoryRouter>
        </QueryClientProvider>
      </ChakraProvider>
    </I18nextProvider>,
  );
  return (await screen.findByRole("alert")).textContent;
}

// A link to a record that was deleted, or that isn't yours, used to open an empty page.
describe("a page whose record doesn't load says so", () => {
  it.each(Object.keys(pages))("%s", async (name) => {
    answer.status = 404;
    expect(await open(pages[name])).toContain("errors.record_not_found");
    cleanup();
    answer.status = 403;
    expect(await open(pages[name])).toContain("errors.no_access_");
  });
});
