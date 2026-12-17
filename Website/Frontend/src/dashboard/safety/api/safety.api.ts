import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig, AxiosResponse } from "axios";
import { asyncExportParams } from "@/core/api/listExport";
import type { ExportInitiateResponse } from "@/core/types/export.types";

class WorkPermitsApi extends HttpClient {
  constructor() {
    super("work-permits");
  }

  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }

  exportWorkPermits(
    params?: AxiosRequestConfig["params"],
  ): Promise<AxiosResponse<ExportInitiateResponse>> {
    return Axios.get<ExportInitiateResponse>(this.baseUrl("/export"), {
      params: asyncExportParams(params),
    });
  }

  importWorkPermits(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}

class IncidentsApi extends HttpClient {
  constructor() {
    super("incidents");
  }

  getTemplate(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/template"), {
      params,
      responseType: "blob",
    });
  }

  exportIncidents(
    params?: AxiosRequestConfig["params"],
  ): Promise<AxiosResponse<ExportInitiateResponse>> {
    return Axios.get<ExportInitiateResponse>(this.baseUrl("/export"), {
      params: asyncExportParams(params),
    });
  }

  importIncidents(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}

export const workPermitsApi = new WorkPermitsApi();
export const incidentsApi = new IncidentsApi();
export default workPermitsApi;
