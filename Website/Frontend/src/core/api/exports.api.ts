import Axios from "./API";
import HttpClient from "./HttpClient";
import type { ExportStatusResponse } from "../types/export.types";
import type { AxiosResponse } from "axios";

class ExportsApi extends HttpClient {
  constructor() {
    super("exports");
  }

  /**
   * Resolves an absolute or relative URL to a path compatible with Axios baseURL
   * to avoid mixed-content issues (e.g. http backend url when app is https) or origin mismatches.
   */
  resolveUrl(urlOrPath?: string, fallbackPath: string = ""): string {
    if (!urlOrPath) {
      return this.baseUrl(fallbackPath);
    }
    try {
      if (urlOrPath.startsWith("http://") || urlOrPath.startsWith("https://")) {
        const parsed = new URL(urlOrPath);
        if (parsed.pathname.startsWith("/api/")) {
          return parsed.pathname.replace(/^\/api/, "") + parsed.search;
        }
      }
    } catch {
      // Fallback to urlOrPath if URL constructor fails
    }
    return urlOrPath;
  }

  getStatus(
    uuid: string,
    statusUrl?: string,
  ): Promise<AxiosResponse<ExportStatusResponse>> {
    const url = this.resolveUrl(statusUrl, `/${uuid}`);
    return Axios.get<ExportStatusResponse>(url);
  }

  downloadExport(
    downloadUrl?: string,
    uuid?: string,
  ): Promise<AxiosResponse<Blob>> {
    const url = this.resolveUrl(downloadUrl, `/${uuid}/download`);
    return Axios.get<Blob>(url, {
      responseType: "blob",
    });
  }
}

const exportsApi = new ExportsApi();
export default exportsApi;

