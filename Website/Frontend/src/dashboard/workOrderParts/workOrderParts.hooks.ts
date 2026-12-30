// V7 / CAFM Industrial (S3): spare parts on a work order, corrective or PPM.
//   GET  /api/v1/work-orders/{id}/parts
//   POST /api/v1/work-orders/{id}/parts          request a part, or record one already fitted
//   POST /api/v1/work-order-parts/{id}/{action}  approve | reject | issue | use | cancel | return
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

export type PartAction = "approve" | "reject" | "issue" | "use" | "cancel" | "return";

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
  /** What came back to the shelf; null = nobody confirmed yet. */
  quantity_returned: number | null;
  returnable: number;
  /** The warehouse next to a part still waiting; null for a Facility part. `enough` null = never counted. */
  stock: { quantity_on_hand: number | null; available: number | null; location: string | null; enough: boolean | null } | null;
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
  can: Record<PartAction, boolean>;
}

export interface NewPartPayload {
  used?: boolean;
  /** Industrial work orders: the row of the machine's parts list (the server takes number and description from it). */
  asset_spare_part_id?: number | null;
  part_number?: string | null;
  description?: string | null;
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
    // The old readers (PPM list filter, corrective details, asset log) show parts too.
    queryClient.invalidateQueries({ queryKey: ["work-order-spare-parts"] });
    // Approving, issuing and returning change the stock.
    for (const stock of ["parts-catalog", "machine-spare-parts", "work-order-part-options", "part-movements", "warehouse-requests"]) {
      queryClient.invalidateQueries({ queryKey: [stock] });
    }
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
