import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig, AxiosResponse } from "axios";
import type { ExportInitiateResponse } from "@/core/types/export.types";
import { asyncExportParams } from "@/core/api/listExport";

class SitesApi extends HttpClient {
  constructor() {
    super("sites");
  }
  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }
  exportSites(
    params?: AxiosRequestConfig["params"],
  ): Promise<AxiosResponse<ExportInitiateResponse>> {
    return Axios.get<ExportInitiateResponse>(this.baseUrl("/export"), {
      params: asyncExportParams(params),
    });
  }
  exportFull(
    params?: AxiosRequestConfig["params"],
  ): Promise<AxiosResponse<ExportInitiateResponse>> {
    return Axios.get<ExportInitiateResponse>(this.baseUrl("/export-full"), {
      params,
    });
  }
  importSites(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}
const sitesApi = new SitesApi();
export default sitesApi;
