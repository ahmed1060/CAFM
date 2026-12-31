import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import CorrectiveDetails from "./CorrectiveDetails";

// CC-36: the pictures a request was raised with are on its page at every status.
const mocks = vi.hoisted(() => ({ request: {} as Record<string, unknown>, permissions: [] as string[] }));
const nothing = vi.hoisted(() => () => null);
const mutation = vi.hoisted(() => () => ({ mutate: vi.fn(), isPending: false }));

vi.mock("../components/CorrectiveDetails/DeleteRequest", () => ({ default: () => null }));
vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("@/core/utils/a11y", () => ({ a11yLabel: (key: string) => key, keyboardClick: {} }));
vi.mock("react-router", () => ({
  useNavigate: () => vi.fn(),
  useParams: () => ({ id: "9" }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (p: string) => mocks.permissions.includes(p) }),
}));
vi.mock("../hooks/requestsQueries", () => ({
  useGetCorrectiveRequest: () => ({ data: { data: mocks.request }, isLoading: false, error: null }),
}));
vi.mock("../hooks/requestsMutations", () => ({
  useApproveAndClose: mutation,
  useStartWorkOrder: mutation,
}));

// The other parts of the page, which this is not about.
vi.mock("@/core/components/ui/Alerts/TechnicianUnavailable", () => ({ TechnicianUnavailableAlert: nothing }));
vi.mock("../components/CompeleteCorrective", () => ({ default: () => <button>complete</button> }));
vi.mock("../components/CorrectiveDetails/CorrectiveDetailsHeader", () => ({ CorrectiveDetailsHeader: nothing }));
vi.mock("../components/CorrectiveDetails/MainInfoSection", () => ({ MainInfoSection: nothing }));
vi.mock("../components/CorrectiveDetails/SLAPerformanceSection", () => ({ SLAPerformanceSection: nothing }));
vi.mock("../components/CorrectiveDetails/TimeTrackingSection", () => ({ TimeTrackingSection: nothing }));
vi.mock("@/dashboard/workOrderParts/WorkOrderPartsPanel", () => ({ default: nothing }));
vi.mock("../components/CorrectiveDetails/StatusHistorySection", () => ({ StatusHistorySection: nothing }));
vi.mock("../components/CorrectiveDetails/CompletionNotes", () => ({ default: nothing }));
vi.mock("../components/CorrectiveDetails/AuditTrail", () => ({ default: nothing }));

const open = (request: Record<string, unknown>, permissions: string[] = []) => {
  mocks.permissions = permissions;
  mocks.request = { id: 9, description: "Leak", ...request };
  render(
    <ChakraProvider value={defaultSystem}>
      <CorrectiveDetails />
    </ChakraProvider>,
  );
};

afterEach(cleanup);

describe("the pictures of a request", () => {
  it.each([1, 2, 3, 4, 5, 6, 7, 8, 9])("are shown at status %i", (status) => {
    open({ status, media: [{ id: 1, file_url: "https://files.test/leak.jpg" }] });

    expect(screen.getByRole("img").getAttribute("src")).toBe("https://files.test/leak.jpg");
  });

  it("take no room when there are none", () => {
    open({ status: 4, media: [] });

    expect(screen.queryByText("corrective.details.related_images")).toBeNull();
  });
});

// A client opens their own request: the server refuses start and complete without
// work_orders.execute, so the page must not offer them.
describe("the start and complete buttons", () => {
  const START = "corrective.details.actions.start_implement";

  it("are hidden from a user who may not carry out the work", () => {
    open({ status: 4 }, ["corrective_requests.view_details"]);
    expect(screen.queryByText("complete")).toBeNull();
    cleanup();
    open({ status: 2 }, ["corrective_requests.view_details"]);
    expect(screen.queryByText(START)).toBeNull();
  });

  it("are shown to a user who may", () => {
    open({ status: 4 }, ["work_orders.execute"]);
    expect(screen.getByText("complete")).toBeTruthy();
    cleanup();
    open({ status: 2 }, ["work_orders.execute"]);
    expect(screen.getByText(START)).toBeTruthy();
  });
});
