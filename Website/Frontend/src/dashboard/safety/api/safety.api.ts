import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig } from "axios";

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

  exportWorkPermits(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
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

  exportIncidents(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
    });
  }

  importIncidents(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}

export const workPermitsApi = new WorkPermitsApi();
export const incidentsApi = new IncidentsApi();
export default workPermitsApi;
