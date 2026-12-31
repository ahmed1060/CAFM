import { useMutation, useQueryClient } from "@tanstack/react-query";
import { requestsApi, workOrdersApi } from "../api/requests.api";
import { useNavigate } from "react-router";

export function useAssignTechnician() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      technicianId,
      requestId,
    }: {
      technicianId: number | string;
      requestId: number | string;
    }) => requestsApi.assignTechnician(requestId, technicianId),
    onSuccess: (_, { requestId }) => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });

      navigate("/corrective-requests/" + requestId);
    },
  });
}

// change the department of a request that waits for a technician (CC-25)
export function useChangeRequestDepartment() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      requestId,
      ...data
    }: {
      requestId: number | string;
      department_id: number;
      department_category_id: number | null;
    }) => requestsApi.changeDepartment(requestId, data),
    onSuccess: () => {
      // The user may not work in the new department, so go to the list, not back to the request.
      navigate("/corrective-requests");
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"], refetchType: "none" });
    },
  });
}

// delete a trial or duplicate request (A9)
export function useDeleteRequest(id: number | string) {
  const queryClient = useQueryClient();
  const navigate = useNavigate();
  return useMutation({
    mutationFn: (reason: string) => requestsApi.deleteRequest(id, reason),
    onSuccess: () => {
      navigate("/corrective-requests", { replace: true });
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      // The page that is closing must not ask for a request that is gone.
      queryClient.invalidateQueries({ queryKey: ["corrective-request"], refetchType: "none" });
    },
  });
}

// create work order (corrective request)
export function useCreateWorkOrder() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();
  return useMutation({
    mutationFn: (data: any) => requestsApi.createWorkOrder(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      navigate("/corrective-requests");
    },
  });
}

export function useApproveAndClose() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (requestId: number | string) =>
      requestsApi.closeWorkOrder(requestId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
    },
  });
}

// re-assign work order
export function useReAssignTechnician() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      requestId,
      remarks,
    }: {
      requestId: number | string;
      remarks: string;
    }) => requestsApi.reassignSameTechnician(requestId, remarks),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      navigate("/corrective-requests");
    },
  });
}

// set-on-hold work order
export function useSetOnHoldWorkOrder() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      requestId,
      remarks,
    }: {
      requestId: number | string;
      remarks: {
        reason: string;
        remarks: string;
      };
    }) => requestsApi.setOnHoldWorkOrder(requestId, remarks),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      navigate("/corrective-requests/on_hold");
    },
  });
}

// reopen corrective request
export function useReOpenWorkOrder() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: (requestId: number | string) =>
      workOrdersApi.reopenWorkOrder(requestId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      navigate("/corrective-requests/inprogress");
    },
  });
}

// start work order
export function useStartWorkOrder() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();
  return useMutation({
    mutationFn: (requestId: number | string) =>
      requestsApi.startWorkOrder(requestId),

    onSuccess: (_, requestId) => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      navigate(`/corrective-requests/${requestId}`);
    },
  });
}

// complete work order
export function useCompleteWorkOrder() {
  const queryClient = useQueryClient();
  const navigate = useNavigate();

  return useMutation({
    mutationFn: ({
      requestId,
      data,
    }: {
      requestId: number | string;
      data: any;
    }) => requestsApi.completeWorkOrder(requestId, data),
    onSuccess: (_, { requestId }) => {
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      navigate(`/corrective-requests/${requestId}`);
    },
  });
}
