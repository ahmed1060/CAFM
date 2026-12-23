import { describe, expect, it } from "vitest";
import {
  checklistSiteIdsPayload,
  checklistSiteNames,
  checklistSitesLabel,
} from "./checklistSites";

const sites = [
  { id: 1, name: { en: "Palm Hills", ar: "بالم هيلز" } },
  { id: 2, name: { en: "Zayed", ar: null } },
  { id: 3, name: { en: "October", ar: "أكتوبر" } },
];

// P1-33: a checklist can be offered at one or more compounds.
describe("checklistSiteNames", () => {
  it("uses the reader's language and falls back to English", () => {
    expect(checklistSiteNames(sites, "ar")).toEqual(["بالم هيلز", "Zayed", "أكتوبر"]);
  });

  it("returns nothing when the checklist has no sites", () => {
    expect(checklistSiteNames(undefined, "en")).toEqual([]);
    expect(checklistSiteNames([], "en")).toEqual([]);
  });
});

describe("checklistSitesLabel", () => {
  it("shows the first two and counts the rest", () => {
    expect(checklistSitesLabel(sites, "en")).toBe("Palm Hills, Zayed +1");
  });

  it("shows all when they fit", () => {
    expect(checklistSitesLabel(sites.slice(0, 2), "en")).toBe("Palm Hills, Zayed");
    expect(checklistSitesLabel([], "en")).toBe("");
  });
});

describe("checklistSiteIdsPayload", () => {
  it("sends the picked compounds as numbers, once each", () => {
    expect(
      checklistSiteIdsPayload({ site_ids: ["3", "1", "3"], asset_id: null, canPickSites: true }),
    ).toEqual([3, 1]);
  });

  it("sends none for an asset checklist", () => {
    expect(
      checklistSiteIdsPayload({ site_ids: ["1"], asset_id: 7, canPickSites: true }),
    ).toBeUndefined();
  });

  it("sends none when the user can't list compounds or picked none", () => {
    expect(
      checklistSiteIdsPayload({ site_ids: ["1"], asset_id: null, canPickSites: false }),
    ).toBeUndefined();
    expect(
      checklistSiteIdsPayload({ site_ids: [], asset_id: null, canPickSites: true }),
    ).toBeUndefined();
  });
});
