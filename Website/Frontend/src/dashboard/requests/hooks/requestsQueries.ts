import { useQuery } from "@tanstack/react-query";
import { buildingsApi, floorsApi, requestsApi } from "../api/requests.api";
import type { AxiosResponse, AxiosRequestConfig } from "axios";
import type { CorrectiveRequestType } from "../types/requests.types";
import type { GeneralResponseType, MetaType } from "@/core/types/types";

export function useGetCorrectiveRequests(params: AxiosRequestConfig["params"]) {
  return useQuery<
    GeneralResponseType<{ data: CorrectiveRequestType[]; meta: MetaType }>
  >({
    queryKey: ["corrective-requests", params],
    queryFn: () => requestsApi.get("", params),
  });
}

export function useGetCorrectiveRequest(id: string | number) {
  return useQuery<GeneralResponseType<CorrectiveRequestType>>({
    queryKey: ["corrective-request", id],
    queryFn: async () => {
      const response = await requestsApi.get<{
        data: GeneralResponseType<CorrectiveRequestType>;
      }>(`/${id}`);
      return response.data;
    },
    enabled: !!id,
  });
}

export function useGetBuildings(params: AxiosRequestConfig["params"]) {
  return useQuery<AxiosResponse<GeneralResponseType<[]>>>({
    queryKey: ["buildings", params],
    queryFn: () => buildingsApi.get("", params),
    enabled: !!params?.site_id,
  });
}

export function useGetFloors(
  buildingId?: string | number,
  options?: { enabled?: boolean },
) {
  return useQuery<AxiosResponse<GeneralResponseType<[]>>>({
    queryKey: ["floors", buildingId],
    queryFn: () => buildingsApi.get(`/${buildingId}/floors`),
    enabled: !!buildingId && (options?.enabled ?? true),
  });
}

export function useGetUnits(
  floorId?: string | number,
  options?: { enabled?: boolean },
) {
  return useQuery<AxiosResponse<GeneralResponseType<[]>>>({
    queryKey: ["units", floorId],
    queryFn: () => floorsApi.get(`/${floorId}/units`),
    enabled: !!floorId && (options?.enabled ?? true),
  });
}

export function useGetUnitsByBuilding(
  buildingId?: string | number,
  options?: { enabled?: boolean },
) {
  return useQuery<AxiosResponse<GeneralResponseType<[]>>>({
    queryKey: ["units-by-building", buildingId],
    queryFn: () => buildingsApi.get(`/${buildingId}/units`),
    enabled: !!buildingId && (options?.enabled ?? true),
  });
}

//
export function useGetAvailableTechnicians(
  params: AxiosRequestConfig["params"],
) {
  return useQuery<GeneralResponseType<{ technicians: []; meta: MetaType }>>({
    queryKey: ["available-technicians", params],
    queryFn: () => requestsApi.get("/technicians", params),
  });
}
