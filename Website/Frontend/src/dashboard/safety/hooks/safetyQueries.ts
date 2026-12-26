import { useQuery } from "@tanstack/react-query";
import { workPermitsApi, incidentsApi } from "../api/safety.api";
import type { AxiosRequestConfig } from "axios";
import type {
  WorkPermitStatsType,
  WorkPermitType,
  IncidentStatsType,
  IncidentType,
} from "../types/safety.types";
import type { GeneralResponseType, MetaType } from "@/core/types/types";

export function useGetWorkPermitsStats(params?: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: WorkPermitStatsType }>>({
    queryKey: ["work-permits-stats", params],
    queryFn: () => workPermitsApi.get("/stats", params),
  });
}

export function useGetWorkPermits(params: AxiosRequestConfig["params"]) {
  return useQuery<
    GeneralResponseType<{ data: WorkPermitType[]; meta: MetaType }>
  >({
    queryKey: ["work-permits", params],
    queryFn: () => workPermitsApi.get("", params),
  });
}

export function useGetWorkPermitDetails(id: string | number) {
  return useQuery<GeneralResponseType<{ data: WorkPermitType }>>({
    queryKey: ["work-permit-details", id],
    queryFn: () => workPermitsApi.get(`/${id}`),
    enabled: !!id,
  });
}


//  Start incident

export function useGetIncidentsStats(params?: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: IncidentStatsType }>>({
    queryKey: ["incidents-stats", params],
    queryFn: () => incidentsApi.get("/stats", params),
  });
}

export function useGetIncidents(params: AxiosRequestConfig["params"]) {
  return useQuery<
    GeneralResponseType<{ data: IncidentType[]; meta: MetaType }>
  >({
    queryKey: ["incidents", params],
    queryFn: () => incidentsApi.get("", params),
  });
}

export function useGetIncidentDetails(id: string | number) {
  return useQuery<GeneralResponseType<{ data: IncidentType }>>({
    queryKey: ["incident-details", id],
    queryFn: () => incidentsApi.get(`/${id}`),
    enabled: !!id,
  });
}

