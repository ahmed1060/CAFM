import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { useForm, useWatch } from "react-hook-form";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { UpdateUserPayload } from "../types/users.types";
import CompanyAndSiteAssignment from "./CompanyAndSiteAssignment";

vi.mock("react-i18next", async (original) => ({
  ...(await original<typeof import("react-i18next")>()),
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({ usePermissions: () => ({ checkPermission: () => true }) }));
vi.mock("@/dashboard/sites/hooks/sitesQueries", () => ({
  useGetAllSites: () => ({
    data: { data: { data: [{ id: 10, name: { en: "Site 10" } }, { id: 11, name: { en: "Site 11" } }] } },
  }),
}));
vi.mock("@/dashboard/companies/hooks/companiesQueries", () => ({ useGetAllCompanies: () => ({ data: undefined }) }));
// Departments 1 and 2 are offered at site 10, department 3 at site 11 only.
vi.mock("../hooks/departmentsQueries", () => ({
  useGetDepartments: () => ({
    data: [
      { id: 1, company_id: 1, active: true, site_ids: [10, 11], name: { en: "D1" } },
      { id: 2, company_id: 1, active: true, site_ids: [10], name: { en: "D2" } },
      { id: 3, company_id: 1, active: true, site_ids: [11], name: { en: "D3" } },
    ],
  }),
}));

afterEach(cleanup);

function Form({ sites }: { sites: number[] }) {
  const { control, setValue, formState } = useForm<UpdateUserPayload>({
    defaultValues: { role: "supervisor", site_ids: sites, current_site_id: sites[0], department_ids: [] } as never,
  });
  const chosen = useWatch({ control, name: "department_ids" });
  return (
    <ChakraProvider value={defaultSystem}>
      <CompanyAndSiteAssignment control={control} setValue={setValue} errors={formState.errors} isEditMode />
      <output>{JSON.stringify(chosen)}</output>
    </ChakraProvider>
  );
}

const all = "add_user.company_site.select_all_departments";
const none = "add_user.company_site.clear_departments";

describe("the departments of a user", () => {
  it("picks every department of the chosen sites with one press, and clears them with another", async () => {
    render(<Form sites={[10]} />);
    fireEvent.click(screen.getByText(all));
    await waitFor(() => expect(screen.getByRole("status").textContent).toBe("[1,2]"));

    fireEvent.click(screen.getByText(none));
    await waitFor(() => expect(screen.getByRole("status").textContent).toBe("[]"));
    expect(screen.getByText(all)).toBeTruthy();
  });

  it("does not offer it before a site is chosen", () => {
    render(<Form sites={[]} />);
    expect(screen.queryByText(all)).toBeNull();
  });
});
