import HttpClient from "@/core/api/HttpClient";

class MediaApi extends HttpClient {
  constructor() {
    super("media");
  }
}
const mediaApi = new MediaApi();
export default mediaApi;
