export interface SLAType {
  id: number;
  site_id: number;
  service_type: number;
  priority: number;
  response_time_during_minutes: number;
  resolution_time_during_minutes: number;
  response_time_after_minutes: number;
  resolution_time_after_minutes: number;
  created_at: string;
  updated_at: string;
}
