import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { act, cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import ImportMaintenanceTasksModal from "./ImportMaintenanceTasksModal";
import ImportPpmPlansModal from "./ImportPpmPlansModal";

// A8: the site comes first; the template and the upload are for that site.
vi.stubGlobal("ResizeObserver", class {
  observe() {}
  unobserve() {}
  disconnect() {}
});
const site = (id: number) => ({ id, name: { en: `Site ${id}`, ar: `موقع ${id}` } });
const mocks = vi.hoisted(() => ({ canList: true, sites: [] as unknown[], template: vi.fn(), upload: vi.fn() }));

vi.mock("react-i18next", () => ({ useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }) }));
vi.mock("react-router", () => ({ useParams: () => ({}) }));
vi.mock("@/core/hooks/usePermissions", () => ({ usePermissions: () => ({ checkPermission: () => mocks.canList }) }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({ useAuth: () => ({ user: { data: { current_site: site(9) } } }) }));
vi.mock("@/dashboard/sites/hooks/sitesQueries", () => ({
  useGetAllSites: () => ({ data: { data: { data: mocks.sites } }, isLoading: false }),
}));
// The file box of the library needs a real browser.
vi.mock("@/core/components/ui/form/BaseFileUpload", () => ({
  default: ({ onFileChange }: { onFileChange: (e: { acceptedFiles: File[] }) => void }) => (
    <button onClick={() => onFileChange({ acceptedFiles: [new File(["x"], "plans.xlsx")] })}>choose file</button>
  ),
}));
vi.mock("../hooks/ppmsMutations", () => {
  const template = () => ({ mutate: mocks.template, isPending: false });
  const upload = () => ({ mutate: mocks.upload, isPending: false });
  return {
    useGetPpmPlansTemplateMutation: template,
    useGetMaintenanceTasksTemplateMutation: template,
    useImportPpmPlans: upload,
    useImportMaintenanceTasks: upload,
  };
});

const show = async (dialog: React.ReactNode, button: string) => {
  render(<ChakraProvider value={defaultSystem}>{dialog}</ChakraProvider>);
  await act(async () => void fireEvent.click(screen.getByText(button)));
  // The only choice of a list is picked by itself, a moment later.
  await act(() => new Promise((done) => setTimeout(done, 20)));
};
const button = (label: string) => screen.getByText(label).closest("button")!;

afterEach(() => {
  cleanup();
  mocks.template.mockClear();
  mocks.upload.mockClear();
  mocks.canList = true;
  mocks.sites = [];
});

describe("importing for one site", () => {
  it("gives no template until a site is chosen", async () => {
    mocks.sites = [site(1), site(2)];
    await show(<ImportPpmPlansModal params={{}} />, "ppm_plans.actions.import");
    expect(button("ppm_plans.import_ppm_plans.download_template").disabled).toBe(true);
  });

  it("asks for the template of the site the page is filtered by, and sends the file under it", async () => {
    mocks.sites = [site(1), site(2)];
    await show(<ImportPpmPlansModal params={{ site_id: 2 }} />, "ppm_plans.actions.import");
    fireEvent.click(button("ppm_plans.import_ppm_plans.download_template"));
    expect(mocks.template.mock.calls[0][0]).toEqual({ site_id: "2" });

    await act(async () => void fireEvent.click(screen.getByText("choose file")));
    fireEvent.click(button("ppm_plans.import_ppm_plans.import_button"));
    expect((mocks.upload.mock.calls[0][0] as FormData).get("site_id")).toBe("2");
  });

  it("uses the person's own site when they may not see the list of sites", async () => {
    mocks.canList = false;
    await show(<ImportMaintenanceTasksModal />, "tasks.import_tasks.title");
    fireEvent.click(button("tasks.import_tasks.download_template"));
    expect(mocks.template.mock.calls[0][0]).toEqual({ site_id: "9" });
  });
});
