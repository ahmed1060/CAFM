import { describe, expect, it } from "vitest";
import { isSingleSiteRole } from "./singleSiteRole";

describe("isSingleSiteRole", () => {
  it("is true for a technician and a client user", () => {
    expect(isSingleSiteRole("technician")).toBe(true);
    expect(isSingleSiteRole("client_user")).toBe(true);
  });

  it("is false for other roles and an empty role", () => {
    expect(isSingleSiteRole("site_manager")).toBe(false);
    expect(isSingleSiteRole("supervisor")).toBe(false);
    expect(isSingleSiteRole("admin")).toBe(false);
    expect(isSingleSiteRole(undefined)).toBe(false);
    expect(isSingleSiteRole("")).toBe(false);
  });
});
