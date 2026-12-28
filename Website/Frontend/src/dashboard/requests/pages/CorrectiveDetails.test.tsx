import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import CorrectiveDetails from "./CorrectiveDetails";

// CC-36: the pictures a request was raised with are on its page at every status.
const mocks = vi.hoisted(() => ({ request: {} as Record<string, unknown> }));
const nothing = vi.hoisted(() => () => null);
const mutation = vi.hoisted(() => () => ({ mutate: vi.fn(), isPending: false }));

vi.mock("react-i18next", () => ({
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
vi.mock("@/core/utils/a11y", () => ({ a11yLabel: (key: string) => key, keyboardClick: {} }));
vi.mock("react-router", () => ({
  useNavigate: () => vi.fn(),
  useParams: () => ({ id: "9" }),
}));
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: () => false }),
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
vi.mock("../components/CompeleteCorrective", () => ({ default: nothing }));
vi.mock("../components/CorrectiveDetails/CorrectiveDetailsHeader", () => ({ CorrectiveDetailsHeader: nothing }));
vi.mock("../components/CorrectiveDetails/MainInfoSection", () => ({ MainInfoSection: nothing }));
vi.mock("../components/CorrectiveDetails/SLAPerformanceSection", () => ({ SLAPerformanceSection: nothing }));
vi.mock("../components/CorrectiveDetails/TimeTrackingSection", () => ({ TimeTrackingSection: nothing }));
vi.mock("../components/CorrectiveDetails/SparePartsSection", () => ({ SparePartsSection: nothing }));
vi.mock("../components/CorrectiveDetails/StatusHistorySection", () => ({ StatusHistorySection: nothing }));
vi.mock("../components/CorrectiveDetails/CompletionNotes", () => ({ default: nothing }));
vi.mock("../components/CorrectiveDetails/AuditTrail", () => ({ default: nothing }));

const open = (request: Record<string, unknown>) => {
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
