import { describe, expect, it } from "vitest";
import { worksOnAssetsFor } from "./departmentOptionsQuery";

// The request form read `class === "hard"`, but the API sends service_class as a number, so the
// asset picker never showed.
describe("asset picker on a request", () => {
  it("shows for Hard departments and ones with no class, not for Soft ones", () => {
    expect(worksOnAssetsFor({ service_class: 2 })).toBe(true);
    expect(worksOnAssetsFor({ service_class: null })).toBe(true);
    expect(worksOnAssetsFor({})).toBe(true);
    expect(worksOnAssetsFor({ service_class: 1 })).toBe(false);
  });

  it("stays hidden until a department is picked", () => {
    expect(worksOnAssetsFor(undefined)).toBe(false);
    expect(worksOnAssetsFor(null)).toBe(false);
  });
});
