import { useQuery } from "@tanstack/react-query";
import dashboardApi from "../api/dashboard.api";
import type {
  DashboardFiltersParams,
  DashboardResponse,
} from "../types/dashboard.types";

type DashboardApiResponse = DashboardResponse | { data: DashboardResponse };

export function useGetDashboard(params: DashboardFiltersParams) {
  return useQuery<DashboardApiResponse, Error, DashboardResponse>({
    queryKey: ["reports-dashboard", params],
    queryFn: () => dashboardApi.get("", params),
    select: (response) =>
      "data" in response && response.data?.permissions
        ? response.data
        : (response as DashboardResponse),
  });
}
