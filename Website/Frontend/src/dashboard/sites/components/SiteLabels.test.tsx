import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { cleanup, render, screen } from "@testing-library/react";
import i18next from "i18next";
import { I18nextProvider } from "react-i18next";
import { afterEach, describe, expect, it, vi } from "vitest";
import sites from "../../../../public/locales/ar/sites.json";
import translation from "../../../../public/locales/ar/translation.json";

// The option lists are already in the current language. Building a translation key from their
// label showed "status.نشط" in Arabic.
vi.mock("@/core/lib/i18n", async () => {
  const { i18nStub } = await import("@/test/i18nStub");
  return { default: await i18nStub("ar", translation) };
});
vi.mock("@/dashboard/companies/hooks/companiesQueries", () => ({
  useGetAllCompanies: () => ({ data: undefined, isFetching: false }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({ usePermissions: () => ({ checkPermission: () => false }) }));
vi.mock("@/core/components/ui/PermissionGuard", () => ({ PermissionGuard: () => null }));
vi.mock("@/core/components/ui/filters/FiltersContainer", () => ({
  default: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
vi.mock("@/core/components/ui/form/BaseSelect", () => ({
  default: ({ options }: { options: { label: string }[] }) => (
    <ul>{options.map((option) => <li key={option.label}>{option.label}</li>)}</ul>
  ),
}));

const { default: SiteStatus } = await import("./SiteStatus");
const { default: SitesFilters } = await import("./SitesFilters");
const { default: SLAModal } = await import("./overview/SLAModal");

const show = (ui: React.ReactNode) => render(<ChakraProvider value={defaultSystem}>{ui}</ChakraProvider>);

describe("site labels in Arabic", () => {
  afterEach(cleanup);

  it("shows the status of a site", () => {
    show(<SiteStatus status={1} />);

    expect(screen.getByText("نشط")).toBeTruthy();
  });

  it("shows the statuses and types in the filters", () => {
    show(<SitesFilters count={0} total={0} onFiltersChange={() => {}} />);

    for (const label of ["نشط", "تحت الصيانة", "مول", "سكني"]) expect(screen.getByText(label)).toBeTruthy();
    expect(document.body.textContent).not.toMatch(/(status|type)\.[\u0600-\u06ff]/);
  });

  it("shows the SLA dialog without English labels", async () => {
    const i18n = i18next.createInstance();
    await i18n.init({ lng: "ar", resources: { ar: { sites, translation } } });
    show(
      <I18nextProvider i18n={i18n}>
        <QueryClientProvider client={new QueryClient()}>
          <SLAModal open onOpenChange={() => {}} siteId={3} departmentOptions={[]} />
        </QueryClientProvider>
      </I18nextProvider>,
    );

    expect(await screen.findByText("أثناء ساعات العمل")).toBeTruthy();
    expect(screen.getByRole("dialog").textContent?.replace(/SLA/g, "")).not.toMatch(/[A-Za-z]{3,}/);
  });
});
