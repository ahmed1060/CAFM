import { describe, expect, it } from "vitest";
import { pickerNotice, unitForPickedPart } from "./partsPicker";

describe("work order parts picker", () => {
  it("takes the picked part's unit, and the default for a part with none (laptop finding 1)", () => {
    expect(unitForPickedPart({ unit: "m" })).toBe("m");
    // Before: a part in metres, then a part with no unit, kept "m".
    expect(unitForPickedPart({ unit: null })).toBe("pcs");
    expect(unitForPickedPart({ unit: "" })).toBe("pcs");
    expect(unitForPickedPart(null)).toBe("pcs");
  });

  it("says a search found nothing instead of saying the machine has no list (laptop finding 2)", () => {
    expect(pickerNotice("zzz", 0, true)).toBe("no_match");
    expect(pickerNotice("", 0, true)).toBe("no_list");
    expect(pickerNotice("", 0, false)).toBe("no_machine");
    expect(pickerNotice("seal", 3, true)).toBeNull();
    expect(pickerNotice("", 25, true)).toBeNull();
  });
});
