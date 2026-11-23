import Axios from "@/core/api/API";
import HttpClient from "@/core/api/HttpClient";
import type { AxiosRequestConfig } from "axios";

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
  exportAssets(params: AxiosRequestConfig["params"]) {
    return Axios.get(this.baseUrl("/export"), {
      params,
      responseType: "blob",
    });
  }
  importAssets(data: FormData) {
    return Axios.post(this.baseUrl("/import"), data);
  }
}
const assetsApi = new AssetsApi();
export default assetsApi;
