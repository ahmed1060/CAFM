import { describe, expect, it } from "vitest";
import { notificationPath } from "./notificationLink";

// P1-35 (FRM-22, FRM-23): a notification opens the record it is about.
describe("notificationPath", () => {
  it("opens each kind's page", () => {
    expect(notificationPath({ reference_kind: "corrective_work_order", reference_id: 4 })).toBe("/corrective-requests/4");
    expect(notificationPath({ reference_kind: "open_ppm_work_order", reference_id: 5 })).toBe("/open-ppms/5");
    expect(notificationPath({ reference_kind: "incident", reference_id: 6 })).toBe("/safety/incidents/6");
    expect(notificationPath({ reference_kind: "user", reference_id: 7 })).toBe("/users/7");
  });

  it("opens nothing for kinds without a page, or without an id", () => {
    expect(notificationPath({ reference_kind: "other", reference_id: 1 })).toBeNull();
    expect(notificationPath({ reference_kind: "work_order", reference_id: 1 })).toBeNull();
    expect(notificationPath({ reference_kind: "incident", reference_id: 0 })).toBeNull();
  });

  // P1-32: the "New PPM work orders" notice opens the site's orders waiting to be assigned.
  it("opens the site's open PPM orders for the New PPM work orders notice", () => {
    expect(
      notificationPath({
        reference_kind: "site",
        reference_id: 9,
        title: { en: "New PPM work orders", ar: "New PPM work orders" },
      }),
    ).toBe("/open-ppms?site_id=9&status=1");
  });

  it("opens the site's reorder list for the reorder notice", () => {
    expect(
      notificationPath({ reference_kind: "site", reference_id: 9, title: { en: "Spare parts to reorder", ar: "" } }),
    ).toBe("/warehouse?site_id=9&tab=reorder");
  });

  it("opens the site page for any other notice about a site", () => {
    expect(notificationPath({ reference_kind: "site", reference_id: 9 })).toBe("/sites/9");
    expect(
      notificationPath({ reference_kind: "site", reference_id: 9, title: { en: "Site archived", ar: "" } }),
    ).toBe("/sites/9");
  });
});
