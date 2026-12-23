import { describe, expect, it, vi } from "vitest";
import { ALL_PAGES_PER_PAGE, fetchAllPages } from "./allPages";

function pager(total: number) {
  const lastPage = Math.max(1, Math.ceil(total / ALL_PAGES_PER_PAGE));
  return vi.fn(async (params: Record<string, unknown>) => {
    const page = Number(params.page);
    const start = (page - 1) * ALL_PAGES_PER_PAGE;
    const rows = Array.from(
      { length: Math.max(0, Math.min(ALL_PAGES_PER_PAGE, total - start)) },
      (_, i) => ({ id: start + i + 1 }),
    );
    return {
      data: {
        data: rows,
        meta: {
          current_page: page,
          from: start + 1,
          to: start + rows.length,
          last_page: lastPage,
          per_page: ALL_PAGES_PER_PAGE,
          total,
        },
      },
    };
  });
}

describe("fetchAllPages (P1-39)", () => {
  it("reads every page past the first 100 rows", async () => {
    const getPage = pager(250);
    const result = await fetchAllPages(getPage, { company_id: 3 });

    expect(getPage).toHaveBeenCalledTimes(3);
    expect(result.data.data).toHaveLength(250);
    expect(result.data.data[249]).toEqual({ id: 250 });
    expect(result.data.meta?.total).toBe(250);
  });

  it("keeps the filters and sets its own paging", async () => {
    const getPage = pager(5);
    await fetchAllPages(getPage, { site_id: 7, page: 4, per_page: 10 });

    expect(getPage).toHaveBeenCalledWith({ site_id: 7, page: 1, per_page: ALL_PAGES_PER_PAGE });
  });

  it("asks once for a short list", async () => {
    const getPage = pager(12);
    const result = await fetchAllPages(getPage);

    expect(getPage).toHaveBeenCalledTimes(1);
    expect(result.data.data).toHaveLength(12);
  });

  it("stops at the page limit", async () => {
    const getPage = pager(1000);
    const result = await fetchAllPages(getPage, {}, 2);

    expect(getPage).toHaveBeenCalledTimes(2);
    expect(result.data.data).toHaveLength(200);
    expect(result.data.meta?.total).toBe(1000);
  });
});
