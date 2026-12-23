import type { AxiosRequestConfig } from "axios";

/**
 * P1-39 (PERF-09): the assets, incidents, sites, companies and work permits exports build the
 * file on the server's exports queue when asked with `?async=1`. The answer is 202 with
 * `export_batch { uuid, status, status_url, download_url }`; useAsyncExport polls and downloads.
 * Paging keys never reach an export: it always covers every matching row.
 */
export function asyncExportParams(
  params?: AxiosRequestConfig["params"],
): Record<string, unknown> {
  const filters: Record<string, unknown> = { ...(params ?? {}) };
  delete filters.page;
  delete filters.per_page;
  return { ...filters, async: 1 };
}
