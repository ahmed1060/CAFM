import axios from "axios";
import { toaster } from "../components/ui/toaster";
import i18n from "../lib/i18n";

const Axios = axios.create({
  baseURL: import.meta.env.VITE_BASE_URL + "/api/",
});

// const licenseKey = import.meta.env.VITE_LICENSE_KEY;

// Add a request interceptor
Axios.interceptors.request.use(
  function (config) {
    const token = localStorage.getItem("token");
    if (token) {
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
      description: error.response.data.message,
      type: "error",
    });
    if (error.response && error.response.status === 401) {
      localStorage.removeItem("token");
      // Optional: Redirect to login or dispatch a global event
      window.location.href = "/login";
    }

    if (error.response && error.response.status === 404) {
      // window.location.href = "/notfound";
    }

    return Promise.reject(error);
  },
);

export default Axios;
