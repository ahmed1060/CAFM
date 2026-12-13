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
  /** S5: how far along the interval (1 or more = due), and the state the screens colour by */
  progress: number | null;
  state: "due" | "due_soon" | "ok" | "not_started";
  estimated_due_date: string | null;
  open_work_order: { id: number; wo_number: string; status: number } | null;
}

export interface MeterReadingsData {
  machine: { id: number; serial_number: string; name: TranslatedName };
  current_hours: number | null;
  hours_per_day: number | null;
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

// S5: a line at a glance (GET /api/v1/production-lines/{id}/status) and the readings round.
export interface LineMachine {
  id: number;
  serial_number: string;
  name: TranslatedName;
  status: number | null;
  criticality: string | null;
  line_area: string | null;
  line_position: number | null;
  current_hours: number | null;
  last_read_at: string | null;
  hours_per_day: number | null;
  plans_count: number;
  next_ppm: MeterPlanRow | null;
  open_ppm: number;
  open_corrective: number;
}

export interface LineStatusData {
  line: { id: number; name: TranslatedName; code: string | null; site: { id: number; name: TranslatedName } | null };
  machines: LineMachine[];
  totals: { machines: number; due: number; due_soon: number; under_maintenance: number; open_ppm: number; open_corrective: number };
}

export function useGetLineStatus(lineId?: number | string | null) {
  return useQuery<{ data: { data: LineStatusData } }>({
    enabled: !!lineId,
    queryKey: ["line-status", String(lineId ?? "")],
    queryFn: () => Axios.get(`/v1/production-lines/${lineId}/status`),
  });
}

export function useRecordRound() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: { read_at?: string; readings: { asset_id: number; reading: number; note?: string | null }[] }) =>
      Axios.post<{ data: { asset_id: number; ok: boolean; error?: string }[] }>(`/v1/meter-readings/round`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["line-status"] });
      queryClient.invalidateQueries({ queryKey: ["meter-readings"] });
    },
  });
}
