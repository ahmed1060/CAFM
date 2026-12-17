import type { AxiosRequestConfig } from "axios";
import type { MetaType } from "@/core/types/types";

/** The server's largest page (`BaseQueryBuilder::MAX_PER_PAGE`). */
export const ALL_PAGES_PER_PAGE = 100;

/**
 * Most pages a picker reads (5,000 rows). A list longer than that needs a search box,
 * not a dropdown, so the picker stops there instead of loading a whole table.
 */
export const ALL_PAGES_MAX_PAGES = 50;

export type PageResponse<T> = { data: { data: T[]; meta?: MetaType } };

/**
 * Reads every page of a list for a picker or a filter. The server pages every list and
 * sends at most 100 rows a page (P1-39), so a dropdown that asked once saw only the first
 * 100 compounds, companies, assets or users. This asks page after page until the last one
 * and answers in the same shape as one page, so callers read `data.data.data` as before.
 */
export async function fetchAllPages<T>(
  getPage: (params: Record<string, unknown>) => Promise<PageResponse<T>>,
  params?: AxiosRequestConfig["params"],
  maxPages: number = ALL_PAGES_MAX_PAGES,
): Promise<PageResponse<T>> {
  const filters: Record<string, unknown> = { ...(params ?? {}) };
  delete filters.page;
  delete filters.per_page;

  const rows: T[] = [];
  let meta: MetaType | undefined;
  for (let page = 1; page <= maxPages; page += 1) {
    const response = await getPage({ ...filters, page, per_page: ALL_PAGES_PER_PAGE });
    const body = response?.data;
    rows.push(...(body?.data ?? []));
    meta = body?.meta;
    const lastPage = meta?.last_page ?? page;
    if (!meta || page >= lastPage) break;
  }

  return {
    data: {
      data: rows,
      meta: meta
        ? { ...meta, current_page: 1, from: rows.length ? 1 : 0, to: rows.length, per_page: rows.length, last_page: 1 }
        : undefined,
    },
  };
}
