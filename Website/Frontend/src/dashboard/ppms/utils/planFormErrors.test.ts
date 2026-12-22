import { AxiosError, AxiosHeaders } from "axios";
import { describe, expect, it } from "vitest";
import { planFormFieldErrors, planNeedsStartDate } from "./planFormErrors";

function error422(errors: Record<string, unknown>, status = 422) {
  const err = new AxiosError("Request failed");
  err.response = {
    status,
    statusText: "",
    headers: {},
    config: { headers: new AxiosHeaders() },
    data: { message: "Invalid", errors },
  };
  return err;
}

describe("planFormFieldErrors", () => {
  it("maps start_date to the start date field", () => {
    expect(
      planFormFieldErrors(error422({ start_date: ["An active plan needs a start date."] })),
    ).toEqual({ next_due: "An active plan needs a start date." });
  });

  it("maps asset_ids and asset_ids.N to the assets field", () => {
    expect(
      planFormFieldErrors(error422({ "asset_ids.2": ["Bad asset."] })),
    ).toEqual({ asset_ids: "Bad asset." });
    expect(
      planFormFieldErrors(error422({ asset_ids: "Every asset needs a checklist." })),
    ).toEqual({ asset_ids: "Every asset needs a checklist." });
  });

  it("maps checklist_ids to the checklist field", () => {
    expect(
      planFormFieldErrors(error422({ checklist_ids: ["A running-hours schedule needs a checklist."] })),
    ).toEqual({ checklist_ids: "A running-hours schedule needs a checklist." });
  });

  it("keeps the site error and drops fields the form doesn't show", () => {
    expect(
      planFormFieldErrors(error422({ site_id: ["This site is inactive."], name: ["x"] })),
    ).toEqual({ site_id: "This site is inactive." });
  });

  it("returns nothing for other statuses and non-axios errors", () => {
    expect(planFormFieldErrors(error422({ site_id: ["x"] }, 500))).toEqual({});
    expect(planFormFieldErrors(new Error("boom"))).toEqual({});
  });
});

describe("planNeedsStartDate", () => {
  it("is true only for an Active plan", () => {
    expect(planNeedsStartDate(1)).toBe(true);
    expect(planNeedsStartDate("1")).toBe(true);
    expect(planNeedsStartDate(2)).toBe(false);
    expect(planNeedsStartDate(4)).toBe(false);
    expect(planNeedsStartDate(undefined)).toBe(false);
  });
});
