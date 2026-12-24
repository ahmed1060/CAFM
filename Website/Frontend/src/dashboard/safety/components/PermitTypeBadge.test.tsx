import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import PermitTypeBadge from "./PermitTypeBadge";
import ChecklistFrequencies from "@/dashboard/ppms/components/ChecklistFrequencies";

vi.mock("react-i18next", async (importOriginal) => ({
  ...(await importOriginal<typeof import("react-i18next")>()),
  useTranslation: () => ({ t: (key: string) => key, i18n: { language: "en" } }),
}));
afterEach(cleanup);

const show = (ui: React.ReactNode) =>
  render(<ChakraProvider value={defaultSystem}>{ui}</ChakraProvider>);

describe("PermitTypeBadge (CLS-07)", () => {
  it("names the permit's type in the user's language", () => {
    show(<PermitTypeBadge permit={{ work_type: 2, work_type_label: "Confined Space Entry" }} />);
    expect(screen.getByText("Confined Space Entry")).toBeTruthy();
  });

  it("shows the server's words for a type this build does not know", () => {
    show(<PermitTypeBadge permit={{ work_type: 42, work_type_label: "Diving" }} />);
    expect(screen.getByText("Diving")).toBeTruthy();
  });

  it("says when an older permit has no type", () => {
    show(<PermitTypeBadge permit={{ work_type: null }} />);
    expect(screen.getByText("work_permit.permit_type.not_set")).toBeTruthy();
  });
});

describe("ChecklistFrequencies (CLS-06)", () => {
  it("shows every frequency of the plans that use the checklist", () => {
    show(<ChecklistFrequencies frequencies={[1, 3]} />);
    expect(screen.getByText("frequencies.1")).toBeTruthy();
    expect(screen.getByText("frequencies.3")).toBeTruthy();
  });

  it("says when no plan uses it", () => {
    show(<ChecklistFrequencies frequencies={[]} />);
    expect(screen.getByText("checklist_table.not_on_a_plan")).toBeTruthy();
  });
});
