import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const airport = { id: 8, name: { en: "Airport", ar: "مطار" } };

/** A fresh copy of the module, as when the page is opened. */
async function open() {
  vi.resetModules();
  return import("./enumCatalog");
}

beforeEach(() => localStorage.clear());
afterEach(() => vi.restoreAllMocks());

describe("the server's lists (CLS-12)", () => {
  it("are there from the start of the next visit", async () => {
    (await open()).setEnumCatalog({ site_type: [airport] });

    expect((await open()).enumValues("site_type")).toEqual([airport]);
  });

  it("are empty when nothing was saved or the saved copy is broken", async () => {
    expect((await open()).enumValues("site_type")).toEqual([]);

    localStorage.setItem("enum-catalog", "{not json");
    expect((await open()).enumValues("site_type")).toEqual([]);
  });

  it("drop anything that doesn't have the expected shape", async () => {
    const { enumValues, setEnumCatalog } = await open();

    setEnumCatalog({ site_type: [airport, { id: 9 }, null], company_type: "nope" });
    expect(enumValues("site_type")).toEqual([airport]);
    expect(enumValues("company_type")).toEqual([]);

    setEnumCatalog(undefined);
    expect(enumValues("site_type")).toEqual([]);
  });

  it("still work when the browser won't save them", async () => {
    const { enumValues, setEnumCatalog } = await open();
    vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
      throw new Error("full");
    });

    setEnumCatalog({ site_type: [airport] });
    expect(enumValues("site_type")).toEqual([airport]);
  });

  it("tell whoever listens, until they stop", async () => {
    const { enumCatalogVersion, onEnumCatalogChange, setEnumCatalog } = await open();
    const listener = vi.fn();
    const stop = onEnumCatalogChange(listener);
    const before = enumCatalogVersion();

    setEnumCatalog({});
    stop();
    setEnumCatalog({});

    expect(listener).toHaveBeenCalledTimes(1);
    expect(enumCatalogVersion()).toBe(before + 2);
  });
});
