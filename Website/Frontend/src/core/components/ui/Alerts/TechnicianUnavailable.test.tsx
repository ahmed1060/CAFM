import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { renderToStaticMarkup } from "react-dom/server";
import { describe, expect, it, vi } from "vitest";
import ar from "../../../../../public/locales/ar/translation.json";
import en from "../../../../../public/locales/en/translation.json";
import { TechnicianUnavailableAlert, type TechnicianUnavailableType } from "./TechnicianUnavailable";

vi.mock("react-i18next", async (importOriginal) => ({
  ...(await importOriginal<typeof import("react-i18next")>()),
  useTranslation: () => ({ t: (key: string) => key }),
}));

const html = (value: TechnicianUnavailableType | null, onHold = false) =>
  renderToStaticMarkup(
    <ChakraProvider value={defaultSystem}>
      <TechnicianUnavailableAlert value={value} onHold={onHold} />
    </ChakraProvider>,
  );

const left: TechnicianUnavailableType = {
  reason: "technician_left_site",
  since: "2026-12-24 10:00:00",
  technician_name: "Ali Hassan",
};

describe("TechnicianUnavailableAlert", () => {
  it("shows nothing when the work has its technician", () => {
    expect(html(null)).not.toContain("technician_unavailable");
  });

  it("says who had the work, why, and what to do next", () => {
    const out = html(left);
    expect(out).toContain("Ali Hassan");
    expect(out).toContain("technician_unavailable.reasons.technician_left_site");
    expect(out).toContain("technician_unavailable.assign");
    expect(html(left, true)).toContain("technician_unavailable.on_hold");
  });

  // The keys are WorkOrderService::QUEUE_REASONS on the server.
  it("has a text for every reason in both languages", () => {
    const reasons = [
      "technician_left_site",
      "technician_not_active",
      "technician_deleted",
      "technician_role_changed",
      "plan_moved_department",
      "other",
    ];
    for (const texts of [en, ar]) {
      expect(Object.keys(texts.technician_unavailable.reasons).sort()).toEqual([...reasons].sort());
    }
  });
});
