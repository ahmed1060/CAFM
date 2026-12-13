// V7 / CAFM Industrial (S4): a machine's running-hours counter.
//   GET  /api/v1/assets/{id}/meter-readings   the machine, its readings and where each plan stands
//   POST /api/v1/assets/{id}/meter-readings   record a reading (a unit or component records its machine's)
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Axios from "@/core/api/API";
import type { TranslatedName } from "./industrial.types";

export interface MeterPlanRow {
  schedule_id: number;
  plan: { id: number; plan_number: string; name: TranslatedName; status: number };
  asset: { id: number; serial_number: string; name: TranslatedName };
  trigger: "Running hours" | "Calendar" | "Whichever first" | null;
  hours_interval: number | null;
  calendar_every: number | null;
  frequency: number;
  last_done_at: string | null;
  last_done_hours: number | null;
  due_hours: number | null;
  due_date: string | null;
  hours_left: number | null;
  open_work_order: { id: number; wo_number: string; status: number } | null;
}

export interface MeterReadingsData {
  machine: { id: number; serial_number: string; name: TranslatedName };
  current_hours: number | null;
  readings: {
    id: number;
    reading: number;
    read_at: string;
    source: number;
    source_label: string;
    work_order: { id: number; wo_number: string } | null;
    recorded_by: { id: number; name: string } | null;
    note: string | null;
  }[];
  plans: MeterPlanRow[];
}

export function useGetMeterReadings(assetId?: number | string | null, enabled = true) {
  return useQuery<{ data: { data: MeterReadingsData } }>({
    enabled: enabled && !!assetId,
    queryKey: ["meter-readings", String(assetId ?? "")],
    queryFn: () => Axios.get(`/v1/assets/${assetId}/meter-readings`),
  });
}

export interface ReadingPayload {
  reading: number;
  read_at?: string;
  note?: string | null;
  meter_replaced?: boolean;
  work_order_id?: number | string;
}

export function useRecordMeterReading() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ assetId, ...data }: ReadingPayload & { assetId: number | string }) =>
      Axios.post(`/v1/assets/${assetId}/meter-readings`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["meter-readings"] });
    },
  });
}

/**
 * Finishing a PPM of a plan counted by running hours needs the machine's counter (decision Q4).
 * `needed` is true when the PPM's plan, for this asset, has an hours interval.
 */
export function usePpmCounter(assetId?: number | null, planId?: number | null) {
  const { data, isLoading } = useGetMeterReadings(assetId, !!assetId && !!planId);
  const info = data?.data?.data;
  const row = info?.plans.find((p) => p.plan.id === planId && p.asset.id === assetId);
  return {
    isLoading,
    needed: !!row && row.hours_interval !== null,
    lastHours: info?.current_hours ?? null,
    machine: info?.machine ?? null,
  };
}
