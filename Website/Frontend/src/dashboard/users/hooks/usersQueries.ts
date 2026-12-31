import { useQuery } from "@tanstack/react-query";
import usersApi from "../api/users.api";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import type {
  UsersFiltersTypes,
  UsersStatsType,
  UsersType,
} from "../types/users.types";
import type { AxiosRequestConfig } from "axios";
import { fetchAllPages, type PageResponse } from "@/core/api/allPages";
import { useTranslation } from "react-i18next";

export function useGetUsersStats(params: UsersFiltersTypes) {
  return useQuery<GeneralResponseType<{ data: UsersStatsType }>>({
    queryKey: ["users-stats", params],
    queryFn: () => usersApi.get("/stats", params),
  });
}

export function useGetUsersList(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: UsersType[]; meta: MetaType }>>({
    queryKey: ["users", params],
    queryFn: () => usersApi.get("", params),
  });
}

export function useGetUser(id: string | number) {
  const { i18n } = useTranslation();
  return useQuery<GeneralResponseType<UsersType>>({
    queryKey: ["user-data", id, i18n.language],
    queryFn: async () => {
      const response = await usersApi.get<{
        data: GeneralResponseType<UsersType>;
      }>(`/${id}`);
      return response.data;
    },
    enabled: !!id,
  });
}

/** Every user matching the filters, for a picker (all pages, not the first 100). */
export function useGetAllUsers(params: AxiosRequestConfig["params"], options = {}) {
  return useQuery<GeneralResponseType<{ data: UsersType[]; meta: MetaType }>>({
    queryKey: ["users", "all", params],
    queryFn: () =>
      fetchAllPages<UsersType>((page) => usersApi.get<PageResponse<UsersType>>("", page), params) as Promise<
        GeneralResponseType<{ data: UsersType[]; meta: MetaType }>
      >,
    ...options,
  });
}

export function useExtraPermissions(id: string | number, enabled = true) {
  return useQuery({
    queryKey: ["user-permissions", String(id)],
    queryFn: () => usersApi.extraPermissions(id),
    enabled: enabled && !!id,
  });
}
