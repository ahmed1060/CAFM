// V7 parts catalog (Dec 23): the parts list under an Industrial machine, the company's catalog,
// and the parts a work order may take. Every value of stock is per site; null means unknown, not 0.
//   GET    /api/v1/assets/{id}/spare-parts           the machine's list (assets.view_details)
//   POST   /api/v1/assets/{id}/spare-parts           add a part under the machine (spare_parts.manage)
//   PATCH  /api/v1/asset-spare-parts/{id}            change a row (spare_parts.manage)
//   DELETE /api/v1/asset-spare-parts/{id}            take a row off the list (spare_parts.manage)
//   GET    /api/v1/parts-catalog                     the catalog (spare_parts.manage or warehouse.view)
//   PUT    /api/v1/parts-catalog/{id}/stock          a count of the shelf, min stock and location at a site (warehouse.count)
//   POST   /api/v1/parts-catalog/{id}/receive        new parts came in at a site (warehouse.move)
//   GET    /api/v1/parts-catalog/{id}/movements      every change of the stock at a site (warehouse.view)
//   POST   /api/v1/parts-catalog/{id}/suppliers      add or change a supplier of the part
//   DELETE /api/v1/parts-catalog/{id}/suppliers/{s}  take a supplier off the part
//   GET    /api/v1/parts-catalog/template, POST /api/v1/parts-catalog/import
//   GET    /api/v1/work-orders/{id}/part-options     an Industrial work order's machine's parts
import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Axios from "@/core/api/API";
import type { StockPayload } from "./stockChange";

export interface PartStock {
  quantity_on_hand: number | null;
  /** Approved for open work orders and not issued yet. */
  reserved: number | null;
  /** On hand less reserved; below zero = approved more than there is. */
  available: number | null;
  location: string | null;
  min_stock: number | null;
  below_min: boolean;
  is_test_data: boolean;
}

export interface PartSupplier {
  id: number;
  name: string | null;
  supplier_part_number: string | null;
  lead_time: string | null;
  is_preferred: boolean;
  is_test_data: boolean;
}

/** One part at one place on a machine, or on one of its units or components. */
export interface MachinePart {
  id: number;
  asset_id: number;
  asset?: { id: number; name: { en?: string; ar?: string }; serial_number: string; industrial_level: number | null } | null;
  spare_part_id: number;
  maker: string | null;
  part_number: string;
  description: string | null;
  description_original: string | null;
  category: string | null;
  spare_class: string | null;
  failure_characteristic: string | null;
  rated_life: string | null;
  assembly_no: string | null;
  assembly_group: string | null;
  position: string | null;
  quantity: number | string | null;
  unit: string | null;
  is_critical: boolean;
  electrical_tag: string | null;
  process_unit: string | null;
  source_document: string | null;
  source_page: string | null;
  note: string | null;
  stock: PartStock;
  suppliers: PartSupplier[];
}

export interface CatalogPart {
  id: number;
  maker: string | null;
  part_number: string;
  description: string | null;
  description_original: string | null;
  category: string | null;
  spare_class: string | null;
  unit: string | null;
  machines_count: number;
  stock: PartStock;
  suppliers: PartSupplier[];
}

/** The form under the machine. Empty strings are sent as null (unknown). */
export interface MachinePartPayload {
  asset_id?: number | null;
  part_number?: string;
  maker?: string | null;
  description?: string | null;
  assembly_no?: string | null;
  assembly_group?: string | null;
  position?: string | null;
  quantity?: number | null;
  unit?: string | null;
  is_critical?: boolean;
  note?: string | null;
  quantity_on_hand?: number | null;
  min_stock?: number | null;
  /** Why the number on hand changed; kept in the part's history. */
  stock_reason?: string | null;
}

/** One line of a part's stock history. */
export interface StockMovement {
  id: number;
  type: number;
  type_label: string;
  quantity: number;
  balance_after: number | null;
  reference: string | null;
  /** A person's words, or one of the system's own (warehouse.reasons). */
  reason: string | null;
  work_order: { id: number; wo_number: string; work_order_type: number } | null;
  created_by: { id: number; name: string } | null;
  created_at: string;
}

export type Pagination = { current_page: number; last_page: number; per_page: number; total: number };

/** A page of a machine's list. A machine can carry thousands of parts, so the server pages and searches. */
export interface PartListParams {
  search?: string;
  page?: number;
  per_page?: number;
}

type MachineList = { data: MachinePart[]; meta: Pagination & { industrial: boolean; can_manage: boolean; can_delete: boolean; can_count: boolean } };

const cleanParams = (params: PartListParams) =>
  Object.fromEntries(Object.entries(params).filter(([, v]) => v !== undefined && v !== null && String(v).trim() !== ""));

export function useGetMachineParts(assetId: string | number, params: PartListParams = {}, enabled = true) {
  const clean = cleanParams(params);
  return useQuery<{ data: MachineList }>({
    enabled: enabled && !!assetId,
    queryKey: ["machine-spare-parts", String(assetId), clean],
    queryFn: () => Axios.get(`/v1/assets/${assetId}/spare-parts`, { params: clean }),
    placeholderData: keepPreviousData,
  });
}

export function useInvalidateParts() {
  const queryClient = useQueryClient();
  return () => {
    queryClient.invalidateQueries({ queryKey: ["machine-spare-parts"] });
    queryClient.invalidateQueries({ queryKey: ["parts-catalog"] });
    queryClient.invalidateQueries({ queryKey: ["work-order-part-options"] });
    queryClient.invalidateQueries({ queryKey: ["part-movements"] });
    queryClient.invalidateQueries({ queryKey: ["warehouse-requests"] });
    queryClient.invalidateQueries({ queryKey: ["work-order-parts"] });
  };
}

export function useAddMachinePart(assetId: string | number) {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: (data: MachinePartPayload) => Axios.post(`/v1/assets/${assetId}/spare-parts`, data),
    onSuccess: invalidate,
  });
}

export function useUpdateMachinePart() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: ({ id, data }: { id: number; data: MachinePartPayload }) => Axios.patch(`/v1/asset-spare-parts/${id}`, data),
    onSuccess: invalidate,
  });
}

export function useRemoveMachinePart() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: (id: number) => Axios.delete(`/v1/asset-spare-parts/${id}`),
    onSuccess: invalidate,
  });
}

export interface CatalogParams {
  site_id?: string | number | null;
  search?: string;
  below_min?: boolean;
  /** Only what the site must order again (needs site_id), the emptiest first. */
  reorder?: boolean;
  page?: number;
  per_page?: number;
}

type CatalogPage = {
  data: CatalogPart[];
  meta: Pagination;
};

export function useGetPartsCatalog(params: CatalogParams, enabled = true) {
  const clean = Object.fromEntries(
    Object.entries({ ...params, below_min: params.below_min ? 1 : undefined, reorder: params.reorder ? 1 : undefined }).filter(([, v]) => v !== undefined && v !== null && v !== ""),
  );
  return useQuery<{ data: CatalogPage }>({
    enabled,
    queryKey: ["parts-catalog", clean],
    queryFn: () => Axios.get("/v1/parts-catalog", { params: clean }),
    placeholderData: keepPreviousData,
  });
}

export function useSaveStock() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: ({ id, ...data }: { id: number; site_id: number | string } & StockPayload) =>
      Axios.put(`/v1/parts-catalog/${id}/stock`, data),
    onSuccess: invalidate,
  });
}

export function useReceiveParts() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: ({ id, ...data }: { id: number; site_id: number | string; quantity: number; reference: string | null; reason: string | null }) =>
      Axios.post(`/v1/parts-catalog/${id}/receive`, data),
    onSuccess: invalidate,
  });
}

export function useGetPartMovements(id: number, params: { site_id: number | string; page: number; per_page: number }) {
  return useQuery<{ data: { data: StockMovement[]; meta: Pagination } }>({
    queryKey: ["part-movements", id, params],
    queryFn: () => Axios.get(`/v1/parts-catalog/${id}/movements`, { params }),
    placeholderData: keepPreviousData,
  });
}

export function useSaveSupplier() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: ({ id, ...data }: { id: number; name: string; supplier_part_number?: string | null; lead_time?: string | null; is_preferred?: boolean }) =>
      Axios.post(`/v1/parts-catalog/${id}/suppliers`, data),
    onSuccess: invalidate,
  });
}

export function useRemoveSupplier() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: ({ id, supplierId }: { id: number; supplierId: number }) => Axios.delete(`/v1/parts-catalog/${id}/suppliers/${supplierId}`),
    onSuccess: invalidate,
  });
}

export function usePartsTemplate() {
  return useMutation({
    mutationFn: () => Axios.get("/v1/parts-catalog/template", { responseType: "blob" }),
  });
}

export type PartsFileSheets = { sheets: { name: string; rows: number }[]; default: string };

/** The parts sheets of a chosen file (read on the server, first rows only) and the one read by default. */
export function usePartsFileSheets() {
  return useMutation({
    mutationFn: (data: FormData) =>
      Axios.post<{ data: PartsFileSheets }>("/v1/parts-catalog/import/sheets", data).then((r) => r.data.data),
  });
}

export function useImportParts() {
  const invalidate = useInvalidateParts();
  return useMutation({
    mutationFn: (data: FormData) => Axios.post("/v1/parts-catalog/import", data),
    onSuccess: invalidate,
  });
}

type Options = { data: MachinePart[]; meta: Pagination & { industrial: boolean; has_machine: boolean } };

/**
 * The parts an Industrial work order may take: only its machine's list, searched on the server
 * (the first 25 matches). Facility gets industrial=false.
 */
export function useGetWorkOrderPartOptions(workOrderId: string | number, params: PartListParams = {}, enabled = true) {
  const clean = cleanParams(params);
  return useQuery<{ data: Options }>({
    enabled: enabled && !!workOrderId,
    queryKey: ["work-order-part-options", String(workOrderId), clean],
    queryFn: () => Axios.get(`/v1/work-orders/${workOrderId}/part-options`, { params: clean }),
    placeholderData: keepPreviousData,
  });
}

/** "12" -> 12, "" -> null (unknown). */
export const numberOrNull = (value: string): number | null => {
  const trimmed = value.trim();
  if (trimmed === "") return null;
  const n = Number(trimmed);
  return Number.isFinite(n) ? n : null;
};

/**
 * The label of a machine's part in a picker: number, description, then where it sits (assembly,
 * group, position). Many places share a number and description, so the group tells them apart.
 */
export const partLabel = (part: MachinePart) =>
  [part.part_number, part.description, [part.assembly_no, part.assembly_group, part.position].filter((v) => v && String(v).trim() !== "").join(" / ")]
    .filter((v) => v && String(v).trim() !== "")
    .join(" · ");

/** The units the forms offer. A part's own unit from the file is kept even when it isn't one of these. */
export const UNITS = ["pcs", "set", "m", "l", "kg"];
