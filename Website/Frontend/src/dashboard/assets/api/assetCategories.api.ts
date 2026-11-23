import HttpClient from "@/core/api/HttpClient";

class AssetCategoriesApi extends HttpClient {
  constructor() {
    super("asset-categories");
  }
}
const assetCategoriesApi = new AssetCategoriesApi();
export default assetCategoriesApi;
