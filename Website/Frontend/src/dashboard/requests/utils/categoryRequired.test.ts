import { describe, expect, it } from "vitest";

import { validateCategory } from "./categoryRequired";

describe("validateCategory", () => {
  it("asks for a category when the department has categories", () => {
    expect(validateCategory(3, undefined, "Category is required")).toBe(
      "Category is required",
    );
    expect(validateCategory(3, null, "Category is required")).toBe(
      "Category is required",
    );
  });

  it("lets a picked category through", () => {
    expect(validateCategory(3, 12, "Category is required")).toBe(true);
  });

  it("needs nothing when the department has no categories", () => {
    expect(validateCategory(0, undefined, "Category is required")).toBe(true);
  });
});
