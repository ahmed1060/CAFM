export type ExportStatus = "pending" | "processing" | "completed" | "failed";

export interface ExportProgress {
  percent: number;
  sheet_index?: number;
  sheet_total?: number;
  current_sheet?: string;
}

export interface ExportBatch {
  id?: number;
  uuid: string;
  type?: string;
  status: ExportStatus;
  status_url?: string;
  download_url?: string;
  download_filename?: string | null;
  rows_written?: number;
  progress?: ExportProgress | null;
  started_at?: string | null;
  finished_at?: string | null;
  created_at?: string;
  updated_at?: string;
  message?: string;
  error?: string;
  /** Why a failed export failed, as the status endpoint sends it (ExportBatch::toStatusPayload). */
  error_message?: string | null;
}

export interface ExportInitiateResponse {
  message?: string;
  export_batch?: ExportBatch;
  data?: ExportBatch;
  id?: number;
  uuid?: string;
  status?: ExportStatus;
  status_url?: string;
  download_url?: string;
}

export interface ExportStatusResponse extends Partial<ExportBatch> {
  message?: string;
  export_batch?: ExportBatch;
  data?: ExportBatch;
}
