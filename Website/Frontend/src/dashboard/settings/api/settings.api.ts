import HttpClient from "@/core/api/HttpClient";

class CategoriesApi extends HttpClient {
  constructor() {
    super("asset-categories");
  }
}
const categoriesApi = new CategoriesApi();
export default categoriesApi;
