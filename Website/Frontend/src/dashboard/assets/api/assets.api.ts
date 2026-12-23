import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig, AxiosResponse } from "axios";
import { asyncExportParams } from "@/core/api/listExport";
import type { ExportInitiateResponse } from "@/core/types/export.types";

class AssetsApi extends HttpClient {
  constructor() {
    super("assets");
  }
  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }
  exportAssets(
    params?: AxiosRequestConfig["params"],
  ): Promise<AxiosResponse<ExportInitiateResponse>> {
    return Axios.get<ExportInitiateResponse>(this.baseUrl("/export"), {
      params: asyncExportParams(params),
    });
  }
  importAssets(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}
const assetsApi = new AssetsApi();
export default assetsApi;
