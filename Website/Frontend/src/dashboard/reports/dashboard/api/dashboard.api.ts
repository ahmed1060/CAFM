import HttpClient from "@/core/api/HttpClient";

class DashboardApi extends HttpClient {
  constructor() {
    super("reports/dashboard");
  }
}

const dashboardApi = new DashboardApi();
export default dashboardApi;
