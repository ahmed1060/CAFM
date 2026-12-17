import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig, AxiosResponse } from "axios";
import { asyncExportParams } from "@/core/api/listExport";
import type { ExportInitiateResponse } from "@/core/types/export.types";

class CompaniesApi extends HttpClient {
  constructor() {
    super("companies");
  }
  exportCompanies(
    params?: AxiosRequestConfig["params"],
  ): Promise<AxiosResponse<ExportInitiateResponse>> {
    return Axios.get<ExportInitiateResponse>(this.baseUrl("/export"), {
      params: asyncExportParams(params),
    });
  }

  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }

  importCompanies(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}
const companiesApi = new CompaniesApi();
export default companiesApi;
