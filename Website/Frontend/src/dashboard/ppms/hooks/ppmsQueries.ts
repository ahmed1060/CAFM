import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import {
  openPpmsApi,
  ppmsApi,
  checklistApi,
  openWorkOrdersApi,
} from "../api/ppms.api";
import type { AxiosRequestConfig } from "axios";
import type {
  PPMPlansStatsType,
  PPMPlanType,
  PPMsStatsType,
  OpenPPMType,
  OpenPPMDetailsType,
  ChecklistStatsType,
  ChecklistType,
  WorkOrderTasksType,
  OpenPPMSparePartType,
} from "../types/ppms.types";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import { fetchAllPages, type PageResponse } from "@/core/api/allPages";
import { useParams } from "react-router";

// Open PPMs

export function useGetOpenPpms(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: OpenPPMType[]; meta: MetaType }>>(
    {
      queryKey: ["open-ppms", params],
      queryFn: () => openPpmsApi.get("", params),
    },
  );
}

export function useGetOpenPpmsStats(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: PPMsStatsType }>>({
    queryKey: ["open-ppms-stats", params],
    queryFn: () => openPpmsApi.get("/stats", params),
  });
}
export function useGetOpenPPM(id: string | number) {
  return useQuery<GeneralResponseType<{ data: OpenPPMDetailsType }>>({
    queryKey: ["open-ppm", id],
    queryFn: () => openPpmsApi.get(`/${id}`),
    enabled: !!id,
  });
}

export function useGetOpenPPMWorkeOrders(id: string | number) {
  return useQuery<GeneralResponseType<{ data: WorkOrderTasksType[] }>>({
    queryKey: ["work-orders", id],
    queryFn: () => openWorkOrdersApi.get(`/${id}/tasks`),
    enabled: !!id,
  });
}

export function useGetWorkOrderSpareParts(workOrderId: string | number) {
  return useQuery<GeneralResponseType<{ data: OpenPPMSparePartType[] }>>({
    queryKey: ["work-order-spare-parts", workOrderId],
    queryFn: () => openWorkOrdersApi.get(`/${workOrderId}/spare-parts`),
    enabled: !!workOrderId,
  });
}

//  get avilabel technictians ( Open PPMS assign )
export function useGetAvailableTechnicians(
  params: AxiosRequestConfig["params"],
) {
  const { id } = useParams<{ id: string }>();
  return useQuery<GeneralResponseType<{ data: []; meta: MetaType }>>({
    queryKey: ["available-technicians", params],
    queryFn: () => openPpmsApi.get(`/${id}/technicians`, params),
  });
}

// PPM Plans

export function useGetPpms(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: PPMPlanType[]; meta: MetaType }>>(
    {
      queryKey: ["ppm_plans", params],
      queryFn: () => ppmsApi.get("", params),
    },
  );
}

export function useGetPpmsStats(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: PPMPlansStatsType }>>({
    queryKey: ["ppm_plans-stats", params],
    queryFn: () => ppmsApi.get("/stats", params),
  });
}

export function useGetPpmPlan(id: string | number) {
  return useQuery<GeneralResponseType<{ data: PPMPlanType }>>({
    queryKey: ["ppm_plans", id],
    queryFn: () => ppmsApi.get(`/${id}`),
    enabled: !!id,
  });
}

export function useRenewPpmPlan() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string | number) => ppmsApi.renew(id),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["ppm_plans", id] });
      queryClient.invalidateQueries({ queryKey: ["ppm_plans"] });
    },
  });
}

// PPM Checklists

export function useGetChecklistStats(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: ChecklistStatsType }>>({
    queryKey: ["checklists-stats", params],
    queryFn: () => checklistApi.get("/stats", params),
  });
}

export function useGetChecklists(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: any[]; meta: MetaType }>>({
    queryKey: ["checklists", params],
    queryFn: () => checklistApi.get("", params),
  });
}

/** Every checklist matching the filters, for a picker (all pages, not the first 100). */
export function useGetAllChecklists(params: AxiosRequestConfig["params"], options = {}) {
  return useQuery<GeneralResponseType<{ data: any[]; meta: MetaType }>>({
    queryKey: ["checklists", "all", params],
    queryFn: () =>
      fetchAllPages<any>((page) => checklistApi.get<PageResponse<any>>("", page), params) as Promise<
        GeneralResponseType<{ data: any[]; meta: MetaType }>
      >,
    ...options,
  });
}

export function useGetChecklist(id: string | number) {
  return useQuery<GeneralResponseType<{ data: ChecklistType }>>({
    queryKey: ["checklists", id],
    queryFn: () => checklistApi.get(`/${id}`),
    enabled: !!id,
  });
}
