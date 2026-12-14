import axios from "axios";
import { toaster } from "../components/ui/toaster";
import i18n from "../lib/i18n";
import { clearPendingToken, getPendingToken } from "@/dashboard/auth/pendingToken";

const Axios = axios.create({
  baseURL: import.meta.env.VITE_BASE_URL + "/api/",
});

// const licenseKey = import.meta.env.VITE_LICENSE_KEY;

// Add a request interceptor
Axios.interceptors.request.use(
  function (config) {
    const token = localStorage.getItem("token");
    if (token && !config.headers.Authorization) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    // config.headers["X-License-Key"] = licenseKey;
    if (i18n.language) {
      config.headers["accept-language"] = i18n.language;
    }
    if (config.data instanceof FormData) {
      config.headers["Content-Type"] = "multipart/form-data";
    }
    return config;
  },
  function (error) {
    return Promise.reject(error);
  },
);

// Add a response interceptor
Axios.interceptors.response.use(
  function onFulfilled(response) {
    if (response.data.message && response.config.method !== "get") {
      toaster.create({
        title: "Success",
        description: response.data.message,
        type: "success",
      });
    }
    return response;
  },
  function onRejected(error) {
    toaster.create({
      title: "Error",
      description: error.response?.data?.message ?? error.message,
      type: "error",
    });
    if (error.response && error.response.status === 401) {
      const pending = getPendingToken();
      if (pending && error.config?.headers?.Authorization === `Bearer ${pending}`) {
        clearPendingToken();
      } else if (error.config?.headers?.Authorization === `Bearer ${localStorage.getItem("token")}`) {
        localStorage.removeItem("token");
      }
      window.location.href = getPendingToken() ? "/verify-2fa" : "/login";
    }

    if (error.response && error.response.status === 404) {
      // window.location.href = "/notfound";
    }

    return Promise.reject(error);
  },
);

export default Axios;
