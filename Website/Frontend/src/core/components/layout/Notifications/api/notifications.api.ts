import HttpClient from "@/core/api/HttpClient";

class NotificationsApi extends HttpClient {
  constructor() {
    super("notifications");
  }
}
const notificationsApi = new NotificationsApi();
export default notificationsApi;
