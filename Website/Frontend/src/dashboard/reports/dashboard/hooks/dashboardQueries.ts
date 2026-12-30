import { useQuery } from "@tanstack/react-query";
import dashboardApi from "../api/dashboard.api";
import type {
  DashboardFiltersParams,
  DashboardResponse,
} from "../types/dashboard.types";

type DashboardApiResponse = { data: { data: DashboardResponse } };

export function useGetDashboard(params: DashboardFiltersParams) {
  return useQuery<DashboardApiResponse, Error, DashboardResponse>({
    queryKey: ["reports-dashboard", params],
    queryFn: () => dashboardApi.get("", params),
    select: (response) => response.data.data,
  });
}
