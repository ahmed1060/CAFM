import Axios from "./API";

/** A row that failed, or a note about rows ("merged", "already_imported"). */
export interface ImportRowMessage {
  row: number;
  message: string;
  kind?: string;
  count?: number;
}

export interface ImportResult {
  created_count: number;
  error_count: number;
  already_imported_count?: number;
  errors?: ImportRowMessage[];
  /** The live message carries only the first rows; the status address has them all. */
  errors_truncated?: boolean;
}

export interface ImportBatch {
  uuid: string;
  type: string;
  status: string;
  result?: ImportResult;
}

const importBatchesApi = {
  get: (uuid: string): Promise<ImportBatch> =>
    // The caller carries on without an answer, so a failed check shows no error.
    Axios.get<{ import_batch: ImportBatch }>(`/v1/import-batches/${uuid}`, {
      quietErrors: true,
    }).then((response) => response.data.import_batch),
};

export default importBatchesApi;
