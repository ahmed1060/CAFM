import { useQuery } from "@tanstack/react-query";
import companiesApi from "../api/companies.api";
import type { AxiosRequestConfig } from "axios";
import type { CompanyStatsType, CompanyType } from "../types/companies.types";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import { fetchAllPages, type PageResponse } from "@/core/api/allPages";

export function useGetCompanies(params: AxiosRequestConfig["params"], options = {}) {
  return useQuery<GeneralResponseType<{ data: CompanyType[]; meta: MetaType }>>(
    {
      queryKey: ["companies", params],
      queryFn: () => companiesApi.get("", params),
      ...options,
    },
  );
}
export function useGetCompanyById(
  id: string | number,
  options: { enabled?: boolean; [key: string]: any } = {},
) {
  // Extract custom enabled from options, defaulting to true if not provided
  const { enabled: customEnabled, ...restOptions } = options;

  return useQuery<GeneralResponseType<{ data: CompanyType }>>({
    queryKey: ["companies", id],
    queryFn: () => companiesApi.get("/" + id),
    // The query only runs if both an ID exists AND the custom/permission check is true
    enabled: !!id && (customEnabled ?? true),
    ...restOptions, // Spread any other TanStack Query options (e.g., staleTime, onSuccess, etc.)
  });
}

export function useGetCompaniesStats(
  params: AxiosRequestConfig["params"],
  options = {},
) {
  return useQuery<GeneralResponseType<{ data: CompanyStatsType }>>({
    queryKey: ["companies-stats", params],
    queryFn: () => companiesApi.get("/stats", params),
    ...options,
  });
}

/** Every company the user can see, for a picker or a filter (all pages, not the first 100). */
export function useGetAllCompanies(params: AxiosRequestConfig["params"], options = {}) {
  return useQuery<GeneralResponseType<{ data: CompanyType[]; meta: MetaType }>>({
    queryKey: ["companies", "all", params],
    queryFn: () =>
      fetchAllPages<CompanyType>((page) => companiesApi.get<PageResponse<CompanyType>>("", page), params) as Promise<
        GeneralResponseType<{ data: CompanyType[]; meta: MetaType }>
      >,
    ...options,
  });
}
