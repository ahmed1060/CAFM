import { useMutation, useQueryClient } from "@tanstack/react-query";
import openPpmsApi, {
  checklistApi,
  maintenanceTasksApi,
  openWorkOrdersApi,
  ppmsApi,
  sparePartsApi,
} from "../api/ppms.api";
import type { GeneralResponseType } from "@/core/types/types";
import type {
  OpenPPMSparePartPayload,
  OpenPPMSparePartType,
  PPMPlanType,
} from "../types/ppms.types";
import { useNavigate } from "react-router";
import i18n from "@/core/lib/i18n";
import { toaster } from "@/core/components/ui/toaster";
import { bulkFailureCounts, type BulkFailure } from "../utils/bulkResult";

// Open PPMs

export function useAssignPPMTechnician() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      technicianId,
      requestId,
    }: {
      technicianId: number | string;
      requestId: number | string;
    }) => openWorkOrdersApi.assignTechnician(requestId, technicianId),
    onSuccess: (_, { requestId }) => {
      queryClient.invalidateQueries({ queryKey: ["open-ppms"] });
      queryClient.invalidateQueries({ queryKey: ["open-ppm"] });
      navigate("/open-ppms/" + requestId);
    },
  });
}
export function useUpdateOpenPPM(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<PPMPlanType>, Error, any>({
    mutationFn: (data) =>
      openWorkOrdersApi.put(`/${id}/work-orders/${data.taskId}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["open-ppm", id] });
      queryClient.invalidateQueries({ queryKey: ["open-ppms-stats"] });
    },
  });
}

export function useCreateWorkOrderSparePart(workOrderId: string | number) {
  const queryClient = useQueryClient();
  return useMutation<
    GeneralResponseType<{ data: OpenPPMSparePartType }>,
    Error,
    OpenPPMSparePartPayload
  >({
    mutationFn: (data) => {
      return openWorkOrdersApi.post(`/${workOrderId}/spare-parts`, data);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({
        queryKey: ["work-order-spare-parts", workOrderId],
      });
    },
  });
}

export function useUpdateWorkOrderSparePart(workOrderId: string | number) {
  const queryClient = useQueryClient();
  return useMutation<
    GeneralResponseType<{ data: OpenPPMSparePartType }>,
    Error,
    { id: number } & OpenPPMSparePartPayload
  >({
    mutationFn: ({ id, ...data }) => sparePartsApi.patch(`/${id}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({
        queryKey: ["work-order-spare-parts", workOrderId],
      });
    },
  });
}

export function useDeleteWorkOrderSparePart(workOrderId: string | number) {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<unknown>, Error, number>({
    mutationFn: (sparePartId) => sparePartsApi.delete(`/${sparePartId}`),
    onSuccess: () => {
      queryClient.invalidateQueries({
        queryKey: ["work-order-spare-parts", workOrderId],
      });
    },
  });
}

export function useOpenPPMsBulkActions() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({
      ids,
      action,
      assigned_to,
    }: {
      ids: (number | string)[];
      action: string;
      assigned_to?: number;
    }) => openPpmsApi.post("/bulk", { ids, action, assigned_to }),
    onSuccess: (response, { ids }) => {
      // P1-32: say which orders were left as they were, and why.
      const failed = (response as { data?: { failed?: BulkFailure[] } } | undefined)?.data?.failed;
      const counts = bulkFailureCounts(failed);
      if (counts.length > 0) {
        toaster.create({
          title: i18n.t("bulk_result.title", {
            ns: "ppms",
            count: failed?.length ?? 0,
            total: ids.length,
          }),
          description: counts
            .map(({ reason, count }) =>
              i18n.t(`bulk_result.reasons.${reason}`, { ns: "ppms", count }),
            )
            .join("\n"),
          type: "warning",
        });
      }
      queryClient.invalidateQueries({ queryKey: ["open-ppms"] });
      queryClient.invalidateQueries({ queryKey: ["open-ppms-stats"] });
    },
  });
}

// Export Open PPMS
export function useExportOpenPpms() {
  return useMutation({
    mutationFn: (params?: any) => openPpmsApi.exportOpenPpms(params),
  });
}

// complete ppm tasks
export function useCompletePPMTasks() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      ppmId,
      data,
    }: {
      ppmId: number | string;
      data: {
        tasks: {
          maintenance_task_id: number;
          completed: boolean;
          notes: string;
        }[];
      };
    }) => openWorkOrdersApi.completeTasks(ppmId, data),
    onSuccess: (_, { ppmId }) => {
      queryClient.invalidateQueries({ queryKey: ["open-ppm"] });
      queryClient.invalidateQueries({ queryKey: ["work-orders"] });
      navigate(`/open-ppms/${ppmId}`);
    },
  });
}

// PPM hold rules (CC-23): put on hold, resume, decide, ask for more time.
export type PpmHoldAction =
  | { action: "hold"; data: { reason_code: string; expected_until: string; remarks: string } }
  | { action: "resume" }
  | { action: "decide"; data: { approve: boolean; note?: string; expected_until?: string } }
  | { action: "extend"; data: { expected_until: string; note: string } }
  | { action: "decide_extension"; data: { approve: boolean; note?: string } };

export function usePpmHoldAction(ppmId: number | string) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (input: PpmHoldAction) => {
      switch (input.action) {
        case "hold":
          return openPpmsApi.setOnHold(ppmId, input.data);
        case "resume":
          return openPpmsApi.resume(ppmId);
        case "decide":
          return openPpmsApi.decideHold(ppmId, input.data);
        case "extend":
          return openPpmsApi.extendHold(ppmId, input.data);
        case "decide_extension":
          return openPpmsApi.decideHoldExtension(ppmId, input.data);
      }
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["open-ppm"] });
      queryClient.invalidateQueries({ queryKey: ["open-ppms"] });
      queryClient.invalidateQueries({ queryKey: ["open-ppms-stats"] });
      toaster.create({ title: i18n.t("hold.saved", { ns: "ppms" }), type: "success" });
    },
  });
}

// finsh work order
export function useFinishPPMTasks() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      ppmId,
      data,
    }: {
      ppmId: number | string;
      data: {
        notes?: string;
        photos?: string[];
      };
    }) => openPpmsApi.finishOpenPPM(ppmId, data),
    onSuccess: (_, { ppmId }) => {
      queryClient.invalidateQueries({ queryKey: ["open-ppm"] });
      queryClient.invalidateQueries({ queryKey: ["work-orders"] });
      navigate(`/open-ppms/${ppmId}`);
    },
  });
}

// PPM Plans

export function useAddPPMPlan() {
  const queryClient = useQueryClient();

  return useMutation<GeneralResponseType<PPMPlanType>, Error, any>({
    mutationFn: (data) => ppmsApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["ppm_plans"] });
      queryClient.invalidateQueries({ queryKey: ["ppm_plans-stats"] });
    },
  });
}

export function useUpdatePPMPlan(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<PPMPlanType>, Error, any>({
    mutationFn: (data) => ppmsApi.put(`/${id}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["ppm_plans"] });
      queryClient.invalidateQueries({ queryKey: ["ppm_plans", id] });
      queryClient.invalidateQueries({ queryKey: ["ppm_plans-stats"] });
    },
  });
}

export function useDeletePPMPlan() {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<PPMPlanType>, Error, string | number>({
    mutationFn: (id: string | number) => ppmsApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["ppm_plans"] });
      queryClient.invalidateQueries({ queryKey: ["ppm_plans-stats"] });
    },
  });
}

export function useGetPpmPlansTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => ppmsApi.getTemplate(params),
  });
}

export function useImportPpmPlans() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => ppmsApi.importPpmPlans(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["ppm_plans"] });
    },
  });
}
export function useExportPpmPlans() {
  return useMutation({
    mutationFn: (params: any) => ppmsApi.exportPpmPlans(params),
  });
}

// PPMs Checklists

export function useAddChecklist() {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<any>, Error, any>({
    mutationFn: (data) => checklistApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklists"] });
      queryClient.invalidateQueries({ queryKey: ["checklists-stats"] });
    },
  });
}

export function useDeletePPMChecklist() {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<PPMPlanType>, Error, string | number>({
    mutationFn: (id: string | number) => checklistApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklists"] });
      queryClient.invalidateQueries({ queryKey: ["checklists-stats"] });
    },
  });
}

export function useUpdateChecklist(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation<GeneralResponseType<any>, Error, any>({
    mutationFn: (data) => checklistApi.put(`/${id}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklists"] });
      queryClient.invalidateQueries({ queryKey: ["checklists", id] });
      queryClient.invalidateQueries({ queryKey: ["checklists-stats"] });
    },
  });
}

export function useGetPpmChecklistsTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => checklistApi.getTemplate(params),
  });
}

export function useImportPpmChecklists() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => checklistApi.importChecklist(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklists"] });
    },
  });
}

export function useExportPpmChecklists() {
  return useMutation({
    mutationFn: (params: any) => checklistApi.exportChecklists(params),
  });
}

// Maintenance Tasks

export function useGetMaintenanceTasksTemplateMutation() {
  return useMutation({
    mutationFn: (params?: any) => maintenanceTasksApi.getTemplate(params),
  });
}

export function useImportMaintenanceTasks(checklistId?: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => maintenanceTasksApi.importTasks(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklists"] });
      if (checklistId) {
        queryClient.invalidateQueries({ queryKey: ["checklists", checklistId] });
      }
    },
  });
}
