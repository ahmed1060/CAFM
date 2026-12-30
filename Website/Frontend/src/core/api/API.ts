import axios, { isAxiosError } from "axios";
import { toaster } from "../components/ui/toaster";
import { isServerUnavailable } from "../utils/loadError";
import i18n from "../lib/i18n";
import { clearPendingToken, getPendingToken } from "@/dashboard/auth/pendingToken";

declare module "axios" {
  interface AxiosRequestConfig {
    /** Skip the success toast: one action sends several requests and shows one message. */
    quiet?: boolean;
    /** Skip the error toast: the page says what went wrong itself. */
    showsErrors?: boolean;
    /** The page itself says when the server is down (ServerUnavailable), so no toast for that. */
    showsOutage?: boolean;
    /** Skip the error toast: the app carries on without the answer. */
    quietErrors?: boolean;
  }
}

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
    // The API standards (D22): the web gets every time as ISO 8601 with its offset.
    config.headers["X-Client"] = "web";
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
    if (response.data?.message && response.config.method !== "get" && !response.config.quiet) {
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
      // Laravel's own text in maintenance mode, always in English.
      if (response.status === 503 && message === "Service Unavailable") {
        message = i18n.t("errors.maintenance_title");
      }
    }

    // One toast per distinct error: a retried query doesn't show it twice.
    const shownByPage =
      error?.config?.quietErrors ||
      error?.config?.showsErrors ||
      (error?.config?.showsOutage && isServerUnavailable(error));
    if (!shownByPage) {
      toaster.create({
        id: `api-error:${response?.status ?? "network"}:${message}`,
        title: i18n.t("toast.error"),
        description: message,
        type: "error",
      });
    }
    if (response && response.status === 401) {
      const pending = getPendingToken();
      if (pending && error.config?.headers?.Authorization === `Bearer ${pending}`) {
        clearPendingToken();
      } else if (error.config?.headers?.Authorization === `Bearer ${localStorage.getItem("token")}`) {
        localStorage.removeItem("token");
      }
      window.location.href = getPendingToken() ? "/verify-2fa" : "/login";
    }

    // The user's Web box was closed while signed in (IC-23): end this session and say why.
    if (response?.status === 403 && response.data?.code === "web_access_denied" && error.config?.headers?.Authorization) {
      clearPendingToken();
      localStorage.removeItem("token");
      window.location.href = "/login?reason=web_access";
    }

    if (error.response && error.response.status === 404) {
      // window.location.href = "/notfound";
    }

    return Promise.reject(error);
  },
);

export default Axios;
