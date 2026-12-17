import { describe, expect, it } from "vitest";
import { companySiteManagersParams } from "./companySiteManagers";

describe("companySiteManagersParams", () => {
  it("asks for the active site managers of one company", () => {
    expect(companySiteManagersParams(7)).toEqual({
      role: "site_manager",
      status: 1,
      company_id: 7,
      per_page: 100,
    });
  });
});
