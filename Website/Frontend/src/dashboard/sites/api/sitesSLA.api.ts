import HttpClient from "@/core/api/HttpClient";

class SitesSLAapi extends HttpClient {
  constructor() {
    super("site-service-slas");
  }
}
const sitesSLAapi = new SitesSLAapi();
export default sitesSLAapi;
