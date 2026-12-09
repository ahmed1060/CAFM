// V7 / CAFM Industrial (S1): /api/v1/production-lines
import HttpClient from "@/core/api/HttpClient";

class ProductionLinesApi extends HttpClient {
  constructor() {
    super("production-lines");
  }
}

const productionLinesApi = new ProductionLinesApi();
export default productionLinesApi;
