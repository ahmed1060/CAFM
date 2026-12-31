// Spare parts on a work order, corrective or PPM (CC-46).
//   GET  /api/v1/work-orders/{id}/parts
//   POST /api/v1/work-orders/{id}/parts          request a part, or record one already fitted
//   POST /api/v1/work-order-parts/{id}/{action}  approve | reject | issue | use | cancel
//   DELETE /api/v1/spare-parts/{id}              a part recorded by mistake
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Axios from "@/core/api/API";

export const PART_STATUS = {
  REQUESTED: 1,
  APPROVED: 2,
  ISSUED: 3,
  USED: 4,
  REJECTED: 5,
  CANCELLED: 6,
} as const;

export type PartAction = "approve" | "reject" | "issue" | "use" | "cancel";

type Person = { id: number; name: string } | null;

export interface WorkOrderPart {
  id: number;
  work_order_id: number;
  asset_id: number | null;
  asset: { id: number; name: { en?: string; ar?: string }; serial_number: string } | null;
  part_number: string | null;
  description: string;
  quantity: number;
  unit: string;
  quantity_used: number | null;
  status: number;
  status_label: string;
  reason: string | null;
  po_number: string | null;
  estimated_delivery: string | null;
  decision_note: string | null;
  requested_by: Person;
  requested_at: string | null;
  approved_by: Person;
  approved_at: string | null;
  issued_by: Person;
  issued_at: string | null;
  used_by: Person;
  used_at: string | null;
  created_at: string;
  /** `remove`: a part recorded without a request, to correct a mistake. */
  can: Record<PartAction | "remove", boolean>;
}

export interface NewPartPayload {
  used?: boolean;
  part_number?: string | null;
  description: string;
  quantity: number;
  unit?: string;
  reason?: string | null;
  po_number?: string | null;
}

const key = (workOrderId: string | number) => ["work-order-parts", String(workOrderId)];

export function useGetWorkOrderParts(workOrderId: string | number, enabled = true) {
  return useQuery<{ data: { data: WorkOrderPart[] } }>({
    enabled: enabled && !!workOrderId,
    queryKey: key(workOrderId),
    queryFn: () => Axios.get(`/v1/work-orders/${workOrderId}/parts`),
  });
}

function useInvalidate(workOrderId: string | number) {
  const queryClient = useQueryClient();
  return () => {
    queryClient.invalidateQueries({ queryKey: key(workOrderId) });
  };
}

export function useAddWorkOrderPart(workOrderId: string | number) {
  const invalidate = useInvalidate(workOrderId);
  return useMutation({
    mutationFn: (data: NewPartPayload) => Axios.post(`/v1/work-orders/${workOrderId}/parts`, data),
    onSuccess: invalidate,
  });
}

export function useMoveWorkOrderPart(workOrderId: string | number) {
  const invalidate = useInvalidate(workOrderId);
  return useMutation({
    mutationFn: ({ id, action, data }: { id: number; action: PartAction; data?: Record<string, unknown> }) =>
      Axios.post(`/v1/work-order-parts/${id}/${action}`, data ?? {}),
    onSuccess: invalidate,
  });
}

export function useRemoveWorkOrderPart(workOrderId: string | number) {
  const invalidate = useInvalidate(workOrderId);
  return useMutation({
    mutationFn: (id: number) => Axios.delete(`/v1/spare-parts/${id}`),
    onSuccess: invalidate,
  });
}
