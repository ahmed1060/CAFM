import { useQuery } from "@tanstack/react-query";
import analyticsApi from "../api/analytics.api";
import type { AnalyticsResponse } from "../types/analytics.types";

export interface AnalyticsFiltersParams {
  company_id?: number;
  site_id?: number;
  department_id?: number;
  work_order_type?: number;
  start_date?: string;
  end_date?: string;
}

type AnalyticsApiResponse = AnalyticsResponse | { data: AnalyticsResponse };

export function useGetAnalytics(
  params: AnalyticsFiltersParams,
  options?: { enabled?: boolean },
) {
  return useQuery<AnalyticsApiResponse, Error, AnalyticsResponse>({
    queryKey: ["reports-analytics", params],
    queryFn: () => analyticsApi.get("", params),
    select: (response) =>
      "data" in response && response.data?.permissions
        ? response.data
        : (response as AnalyticsResponse),
    enabled: options?.enabled ?? true,
  });
}
