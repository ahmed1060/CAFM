import { keepPreviousData, useMutation, useQuery } from "@tanstack/react-query";
import type { AxiosRequestConfig } from "axios";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import activityLogApi from "../api/activityLog.api";
import type { ActivityLine } from "../types";

export function useGetActivityLog(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: ActivityLine[]; meta: MetaType }>>({
    queryKey: ["activity-log", params],
    queryFn: () => activityLogApi.get("", params),
    placeholderData: keepPreviousData,
  });
}

export function useExportActivityLog() {
  return useMutation({
    mutationFn: async (params: AxiosRequestConfig["params"]) => {
      const { data } = await activityLogApi.exportFile(params);
      const url = URL.createObjectURL(data);
      const link = document.createElement("a");
      link.href = url;
      link.download = `activity_log_${Date.now()}.xlsx`;
      link.click();
      URL.revokeObjectURL(url);
    },
  });
}
