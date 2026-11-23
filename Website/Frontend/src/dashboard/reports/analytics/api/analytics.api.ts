import HttpClient from "@/core/api/HttpClient";

class AnalyticsApi extends HttpClient {
  constructor() {
    super("reports/analytics");
  }
}

const analyticsApi = new AnalyticsApi();
export default analyticsApi;
