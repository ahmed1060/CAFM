import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig } from "axios";

class CompaniesApi extends HttpClient {
  constructor() {
    super("companies");
  }
  exportCompanies(params: any) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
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
