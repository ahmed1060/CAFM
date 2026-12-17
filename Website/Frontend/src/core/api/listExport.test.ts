import { describe, expect, it } from "vitest";
import { asyncExportParams } from "./listExport";

describe("asyncExportParams (P1-39)", () => {
  it("asks for the queued export and keeps the filters", () => {
    expect(asyncExportParams({ site_id: 4, status: "active" })).toEqual({
      site_id: 4,
      status: "active",
      async: 1,
    });
  });

  it("drops paging, so the file covers every matching row", () => {
    expect(asyncExportParams({ page: 3, per_page: 25, search_key: "pump" })).toEqual({
      search_key: "pump",
      async: 1,
    });
  });

  it("works with no filters at all", () => {
    expect(asyncExportParams()).toEqual({ async: 1 });
  });
});
