import type { AxiosResponse } from "axios";
import Axios from "./API";
import HttpClient from "./HttpClient";
import type { EnumCatalog } from "../utils/enumCatalog";

class EnumsApi extends HttpClient {
  constructor() {
    super("meta/enums");
  }

  /** Quiet: when it fails the app shows its own lists, so there is nothing to tell the user. */
  getAll(): Promise<AxiosResponse<{ data: EnumCatalog }>> {
    return Axios.get(this.baseUrl(), { quietErrors: true });
  }
}

export default new EnumsApi();
