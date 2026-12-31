import type { AxiosRequestConfig } from "axios";
import HttpClient from "@/core/api/HttpClient";
import Axios from "@/core/api/API";

class ActivityLogApi extends HttpClient {
  constructor() {
    super("system-logs");
  }

  /** The lines the screen shows, as one Excel file. */
  exportFile(params: AxiosRequestConfig["params"]) {
    return Axios.get<Blob>(this.baseUrl("/export"), { params, responseType: "blob" });
  }
}

const activityLogApi = new ActivityLogApi();
export default activityLogApi;
