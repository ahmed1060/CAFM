import "axios";

declare module "axios" {
  interface AxiosRequestConfig {
    /** Set when a request was sent again with an on-behalf reason (P1-18). */
    _onBehalfRetried?: boolean;
  }
}
