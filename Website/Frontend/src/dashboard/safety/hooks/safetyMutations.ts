import { useMutation, useQueryClient } from "@tanstack/react-query";
import { workPermitsApi, incidentsApi } from "../api/safety.api";

export function useAddWorkPermit() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => workPermitsApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["work-permits"] });
      queryClient.invalidateQueries({ queryKey: ["work-permits-stats"] });
    },
  });
}

export function useDeleteWorkPermit() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => workPermitsApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["work-permits"] });
    },
  });
}

export function useUpdateWorkPermit(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => workPermitsApi.patch(`/${id}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["work-permits"] });
      queryClient.invalidateQueries({ queryKey: ["work-permit-details", id] });
    },
  });
}

// start incident

export function useReportIncident() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => incidentsApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["incidents"] });
      queryClient.invalidateQueries({ queryKey: ["incidents-stats"] });
    },
  });
}

export function useDeleteIncident() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => incidentsApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["incidents"] });
    },
  });
}

export function useUpdateIncident(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => incidentsApi.patch(`/${id}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["incidents"] });
      queryClient.invalidateQueries({ queryKey: ["incident-details", id] });
    },
  });
}
export function useExportWorkPermits() {
  return useMutation({
    mutationFn: (params: any) => workPermitsApi.exportWorkPermits(params),
  });
}

export function useGetWorkPermitsTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => workPermitsApi.getTemplate(params),
  });
}

export function useImportWorkPermits() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => workPermitsApi.importWorkPermits(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["work-permits"] });
    },
  });
}

export function useExportIncidents() {
  return useMutation({
    mutationFn: (params: any) => incidentsApi.exportIncidents(params),
  });
}

export function useGetIncidentsTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => incidentsApi.getTemplate(params),
  });
}

export function useImportIncidents() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => incidentsApi.importIncidents(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["incidents"] });
    },
  });
}
