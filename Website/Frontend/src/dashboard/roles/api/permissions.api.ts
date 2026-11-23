import HttpClient from "@/core/api/HttpClient";

class PermissionsApi extends HttpClient {
  constructor() {
    super("permissions");
  }

  listPermissions() {
    return this.get("");
  }
}

const permissionsApi = new PermissionsApi();
export default permissionsApi;
