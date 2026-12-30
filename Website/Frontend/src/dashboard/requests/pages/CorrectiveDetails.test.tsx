import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import CorrectiveDetails from "./CorrectiveDetails";

const mocks = vi.hoisted(() => ({ permissions: [] as string[], status: 4 }));

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("react-router", () => ({ useNavigate: () => vi.fn(), useParams: () => ({ id: "11" }) }));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: (p: string) => mocks.permissions.includes(p) }),
}));
vi.mock("../hooks/requestsQueries", () => ({
  useGetCorrectiveRequest: () => ({ data: { data: { id: 11, status: mocks.status } }, isLoading: false, error: null }),
}));
vi.mock("../hooks/requestsMutations", () => ({
  useApproveAndClose: () => ({ mutate: vi.fn(), isPending: false }),
  useStartWorkOrder: () => ({ mutate: vi.fn(), isPending: false }),
}));
vi.mock("../components/CompeleteCorrective", () => ({ default: () => <button>complete</button> }));
vi.mock("../components/CorrectiveDetails/CorrectiveDetailsHeader", () => ({ CorrectiveDetailsHeader: () => null }));
vi.mock("../components/CorrectiveDetails/MainInfoSection", () => ({ MainInfoSection: () => null }));
vi.mock("../components/CorrectiveDetails/SLAPerformanceSection", () => ({ SLAPerformanceSection: () => null }));
vi.mock("../components/CorrectiveDetails/TimeTrackingSection", () => ({ TimeTrackingSection: () => null }));
vi.mock("../components/CorrectiveDetails/AfterImagesSection", () => ({ AfterImagesSection: () => null }));
vi.mock("../components/CorrectiveDetails/StatusHistorySection", () => ({ StatusHistorySection: () => null }));
vi.mock("../components/CorrectiveDetails/CompletionNotes", () => ({ default: () => null }));
vi.mock("../components/CorrectiveDetails/AuditTrail", () => ({ default: () => null }));
vi.mock("@/dashboard/workOrderParts/WorkOrderPartsPanel", () => ({ default: () => null }));

const START = "corrective.details.actions.start_implement";
const show = (status: number, permissions: string[]) => {
  mocks.status = status;
  mocks.permissions = permissions;
  render(<ChakraProvider value={defaultSystem}><CorrectiveDetails /></ChakraProvider>);
};
afterEach(cleanup);

// A client opens their own request: the server refuses start and complete without
// work_orders.execute, so the page must not offer them.
describe("the start and complete buttons", () => {
  it("are hidden from a user who may not carry out the work", () => {
    show(4, ["corrective_requests.view_details"]);
    expect(screen.queryByText("complete")).toBeNull();
    cleanup();
    show(2, ["corrective_requests.view_details"]);
    expect(screen.queryByText(START)).toBeNull();
  });

  it("are shown to a user who may", () => {
    show(4, ["work_orders.execute"]);
    expect(screen.getByText("complete")).toBeTruthy();
    cleanup();
    show(2, ["work_orders.execute"]);
    expect(screen.getByText(START)).toBeTruthy();
  });
});
