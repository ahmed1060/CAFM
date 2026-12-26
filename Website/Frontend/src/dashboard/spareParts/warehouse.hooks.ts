// V7 warehouse, part 2 (step 5.1): the warehouse page of a site. The stock itself is in spareParts.hooks.
//   GET  /api/v1/warehouse/sites                        the user's sites that can hold a stock
//   GET  /api/v1/warehouse/requests?site_id&state       parts waiting to be issued, or that may come back
//   GET  /api/v1/warehouse/reorder/export?site_id       the reorder list as an Excel file (the list: parts-catalog?reorder=1)
//   POST /api/v1/work-order-parts/{id}/issue | return   the work order part's own steps
import { keepPreviousData, useMutation, useQuery } from "@tanstack/react-query";
import Axios from "@/core/api/API";
import type { WorkOrderPart } from "@/dashboard/workOrderParts/workOrderParts.hooks";
import { type Pagination, useInvalidateParts } from "./spareParts.hooks";

export type CounterState = "to_issue" | "to_return";

export interface CounterPart extends WorkOrderPart {
  maker: string | null;
  work_order: {
    id: number;
    wo_number: string;
    work_order_type: number;
    status: number;
    assigned_to: { id: number; name: string } | null;
  };
}

export function useGetWarehouseSites() {
  return useQuery<{ data: { data: { id: number; name: { en?: string; ar?: string } }[] } }>({
    queryKey: ["warehouse-sites"],
    queryFn: () => Axios.get("/v1/warehouse/sites"),
  });
}

export function useGetWarehouseRequests(params: { site_id: string; state: CounterState; page: number; per_page: number }) {
  return useQuery<{ data: { data: CounterPart[]; meta: Pagination } }>({
    queryKey: ["warehouse-requests", params],
    queryFn: () => Axios.get("/v1/warehouse/requests", { params }),
    placeholderData: keepPreviousData,
  });
}

export function useReorderFile() {
  return useMutation({
    mutationFn: (siteId: string) =>
      Axios.get("/v1/warehouse/reorder/export", { params: { site_id: siteId }, responseType: "blob" }),
  });
}

export function useHandOut() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: ({ id, action, quantity }: { id: number; action: "issue" | "return"; quantity?: number }) =>
      Axios.post(`/v1/work-order-parts/${id}/${action}`, quantity === undefined ? {} : { quantity }),
    // Also when it was refused: someone else may have taken the last piece since the page opened.
    onSettled: invalidate,
  });
}
