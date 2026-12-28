import type { AxiosRequestConfig } from "axios";
import Axios from "./API";

class HttpClient {
  resource: string;
  version: string;
  constructor(resource: string, version: string = "v1") {
    this.resource = resource;
    this.version = version;
  }
  baseUrl(path: string = "") {
    return `/${this.version}/${this.resource}${path}`;
  }
  get<R>(path: string = "", params?: AxiosRequestConfig["params"], config?: AxiosRequestConfig): Promise<R> {
    return Axios.get(this.baseUrl(path), { ...config, params }) as Promise<R>;
  }
  post<T, R>(path: string = "", data?: T, config?: AxiosRequestConfig): Promise<R> {
    return Axios.post(this.baseUrl(path), data, config) as Promise<R>;
  }
  put<T, R>(path: string = "", data?: T, config?: AxiosRequestConfig): Promise<R> {
    return Axios.put(this.baseUrl(path), data, config) as Promise<R>;
  }
  patch<T, R>(path: string = "", data?: T): Promise<R> {
    return Axios.patch(this.baseUrl(path), data) as Promise<R>;
  }
  delete<R>(path: string = "", config?: AxiosRequestConfig): Promise<R> {
    return Axios.delete(this.baseUrl(path), config) as Promise<R>;
  }
}

export default HttpClient;
