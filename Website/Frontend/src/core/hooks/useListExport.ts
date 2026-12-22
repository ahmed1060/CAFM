import { useMemo } from "react";
import type { AxiosRequestConfig, AxiosResponse } from "axios";
import { useTranslation } from "react-i18next";
import { useAsyncExport } from "@/core/hooks/useAsyncExport";
import type { ExportInitiateResponse } from "@/core/types/export.types";

type ListExportParams = AxiosRequestConfig["params"];

/**
 * P1-39 (PERF-09): a list export that runs on the server's exports queue. The button stays busy
 * while the file is built, then the file downloads by itself.
 */
export function useListExport(
  exportFn: (params?: ListExportParams) => Promise<AxiosResponse<ExportInitiateResponse>>,
  fileBase: string,
) {
  const { t } = useTranslation();
  const defaultFileName = useMemo(
    () => () => `${fileBase}_${new Date().getTime()}.xlsx`,
    [fileBase],
  );

  return useAsyncExport<ListExportParams>({
    exportFn,
    defaultFileName,
    preparingMessage: t("list_export.preparing"),
    successMessage: t("list_export.done"),
  });
}

export default useListExport;
