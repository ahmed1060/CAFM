import axios, { isAxiosError } from "axios";
import { toaster } from "../components/ui/toaster";
import i18n from "../lib/i18n";
import { clearPendingToken, getPendingToken } from "@/dashboard/auth/pendingToken";
import { asksForReason, bodyWithReason, requestOnBehalfReason } from "../workOrders/onBehalfReason";

const Axios = axios.create({
  // Empty VITE_BASE_URL: the API on the same origin, not "undefined/api/" (P1-22, FE-07).
  baseURL: `${import.meta.env.VITE_BASE_URL ?? ""}/api/`,
  timeout: 30_000,
});

// Uploads get longer (files up to 20 MB).
const UPLOAD_TIMEOUT = 120_000;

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
      config.timeout = Math.max(config.timeout ?? 0, UPLOAD_TIMEOUT);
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
        title: i18n.t("toast.success"),
        description: response.data.message,
        type: "success",
      });
    }
    return response;
  },
  async function onRejected(error) {
    // A request the app cancelled isn't an error to show.
    if (axios.isCancel(error)) {
      return Promise.reject(error);
    }

    // No response at all (network down, CORS, timeout): don't read response.data (FE-07).
    const response = isAxiosError(error) ? error.response : undefined;
    let message: string;
    if (!response) {
      message = error?.code === "ECONNABORTED" || error?.code === "ETIMEDOUT" ? i18n.t("errors.timeout") : i18n.t("errors.network");
    } else {
      // A failed file download arrives as a Blob: read the JSON inside (API-12).
      if (response.data instanceof Blob) {
        try {
          response.data = JSON.parse(await response.data.text());
        } catch {
          response.data = undefined;
        }
      }
      message = response.data?.message ?? response.data?.error_message ?? i18n.t("errors.something_went_wrong");

      // Acting on someone else's work order: ask for the reason and send the same request
      // again with it (P1-18, contract C1). Cancelled: no error toast.
      const config = error.config;
      if (
        response.status === 422 &&
        asksForReason(response.data) &&
        config &&
        !config._onBehalfRetried &&
        config.method !== "get"
      ) {
        const reason = await requestOnBehalfReason();
        if (reason) {
          return Axios.request({
            ...config,
            _onBehalfRetried: true,
            data: bodyWithReason(config.data, reason),
          });
        }
        if (reason === null) {
          return Promise.reject(error);
        }
      }
    }

    // One toast per distinct error: a retried query doesn't show it twice.
    toaster.create({
      id: `api-error:${response?.status ?? "network"}:${message}`,
      title: i18n.t("toast.error"),
      description: message,
      type: "error",
    });
    if (response && response.status === 401) {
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
