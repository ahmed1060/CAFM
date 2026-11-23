import HttpClient from "@/core/api/HttpClient";

class DepartmentApi extends HttpClient {
  constructor() {
    super("departments");
  }
}
const departmentApi = new DepartmentApi();
export default departmentApi;
